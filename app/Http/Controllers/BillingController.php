<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Order;
use App\Models\Stock;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
{
    public function allBillings()
    {
        $billGroups = Billing::with('party')
            ->orderByDesc('billing_date')
            ->orderByDesc('bill_no')
            ->get()
            ->groupBy('bill_no');

        $bills = $billGroups->map(function ($rows) {
            $bill = $rows->first();
            $activeRows = $rows->where('status', '!=', 'canceled');
            $bill->orders = $rows->count();
            $bill->quantity = $activeRows->sum('quantity');
            $bill->weight = $activeRows->sum('weight');
            $bill->status = $activeRows->isEmpty()
                ? 'canceled'
                : ($activeRows->contains(fn ($row) => $row->status !== 'completed') ? 'sorted' : 'completed');

            return $bill;
        })->values();

        return view('billing.management', compact('bills'));
    }

    public function billingsMemo($billNo)
    {
        $billsWithTotalWeight = $this->activeBillings($billNo);

        return view('billing.memo', compact('billsWithTotalWeight'));
    }

    public function updateBills_status($billNo)
    {
        $updatedCount = Billing::where('bill_no', $billNo)
            ->where('status', 'sorted')
            ->update(['status' => 'completed']);

        if ($updatedCount > 0) {
            return response()->json(['message' => "{$updatedCount} billing records completed."]);
        }

        return response()->json(['message' => 'No sorted billing records found.'], 404);
    }

    public function addNotes(Request $request)
    {
        $validated = $request->validate([
            'billing_id' => 'required|integer|exists:billings,id',
            'notes' => 'nullable|string|max:255',
        ]);

        $billing = Billing::findOrFail($validated['billing_id']);
        Billing::where('bill_no', $billing->bill_no)->update(['notes' => $validated['notes'] ?? null]);

        return back()->with('success', 'Memo notes updated.');
    }

    public function successBillingsReporting(Request $request)
    {
        $validated = $request->validate([
            'startDate' => 'nullable|date_format:Y-m-d',
            'endDate' => 'nullable|date_format:Y-m-d|after_or_equal:startDate',
            'party' => 'nullable|string|max:255',
            'bill_no' => 'nullable|integer|min:1',
        ]);

        $bills = Billing::query()->where('status', 'completed');
        if (!empty($validated['startDate']) && !empty($validated['endDate'])) {
            $bills->whereBetween('billing_date', [$validated['startDate'], $validated['endDate']]);
        } elseif (!empty($validated['startDate'])) {
            $bills->whereDate('billing_date', '>=', $validated['startDate']);
        } elseif (!empty($validated['endDate'])) {
            $bills->whereDate('billing_date', '<=', $validated['endDate']);
        }

        if (!empty($validated['party'])) {
            $partyName = $validated['party'];
            $bills->whereHas('party', fn ($query) => $query->where('name', 'like', "%{$partyName}%"));
        }

        if (!empty($validated['bill_no'])) {
            $bills->where('bill_no', $validated['bill_no']);
        }

        $bills = $bills->with('party')->orderByDesc('billing_date')->get();

        return view('billing.reporting', compact('bills'));
    }

    public function estimate($billNo)
    {
        $bills = $this->activeBillings($billNo);

        return view('billing.estimate', $this->documentData($bills));
    }

    public function transporterCopy($billNo)
    {
        $bills = $this->activeBillings($billNo);

        return view('billing.transporter-copy', $this->documentData($bills));
    }

    public function saveDocumentImage(Request $request, $billNo, string $type)
    {
        abort_unless(in_array($type, ['estimate', 'transporter-copy'], true), 404);
        $validated = $request->validate(['image_data' => 'required|string|max:7500000']);
        if (!preg_match('/^data:image\/jpeg;base64,/', $validated['image_data'])) {
            throw ValidationException::withMessages(['image_data' => 'Upload a JPEG document image.']);
        }

        $image = base64_decode(substr($validated['image_data'], strpos($validated['image_data'], ',') + 1), true);
        if ($image === false || strlen($image) > 5 * 1024 * 1024 || (new \finfo(FILEINFO_MIME_TYPE))->buffer($image) !== 'image/jpeg') {
            throw ValidationException::withMessages(['image_data' => 'The generated JPEG is invalid or too large.']);
        }

        $bill = $this->activeBillings($billNo)->first();
        $billingDate = Carbon::parse($bill->billing_date);
        $year = $billingDate->format('Y');
        $month = $billingDate->format('m');
        $day = $billingDate->format('d');
        $filename = Str::slug($bill->party->name).'-'.$billingDate->format('Y-m-d').'-memo-'.$billNo.'-'.$type.'.jpg';
        $path = "dispatch-documents/{$year}/{$month}/{$day}/{$filename}";
        Storage::disk('local')->put($path, $image);

        return response()->json([
            'filename' => $filename,
            'download_url' => route('billing.documents.download', compact('year', 'month', 'day', 'filename')),
        ]);
    }

    public function downloadDocument(string $year, string $month, string $day, string $filename)
    {
        abort_unless(
            preg_match('/^\d{4}$/', $year)
            && preg_match('/^(0[1-9]|1[0-2])$/', $month)
            && preg_match('/^(0[1-9]|[12]\d|3[01])$/', $day)
            && preg_match('/^[a-z0-9-]+\.jpg$/', $filename),
            404
        );

        $path = "dispatch-documents/{$year}/{$month}/{$day}/{$filename}";
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $filename, ['Content-Type' => 'image/jpeg']);
    }

    public function cancelOrder($id)
    {
        DB::transaction(function () use ($id) {
            $bill = Billing::lockForUpdate()->findOrFail($id);
            if ($bill->status === 'canceled') {
                throw ValidationException::withMessages(['billing' => 'This billing item has already been canceled.']);
            }

            $order = Order::lockForUpdate()->findOrFail($bill->order_id);
            $billStockIds = array_map('intval', $bill->stock_ids ?? []);
            $soldStockIds = array_map('intval', $order->soldedstock_ids ?? []);
            $soldStockWeights = $order->soldedstock_weights ?? [];

            if (empty($billStockIds) || count($billStockIds) !== count(array_unique($billStockIds))) {
                throw ValidationException::withMessages(['billing' => 'The billing item does not contain a valid bag list.']);
            }

            $remainingIds = [];
            $remainingWeights = [];
            $restoredWeight = 0.0;
            $restoredIds = [];

            foreach ($soldStockIds as $index => $stockId) {
                if (in_array($stockId, $billStockIds, true)) {
                    $restoredIds[] = $stockId;
                    $restoredWeight += (float) ($soldStockWeights[$index] ?? 0);
                } else {
                    $remainingIds[] = $stockId;
                    $remainingWeights[] = $soldStockWeights[$index] ?? 0;
                }
            }

            if (count($restoredIds) !== count($billStockIds) || abs($restoredWeight - (float) $bill->weight) > 0.02) {
                throw ValidationException::withMessages(['billing' => 'The bags on this billing item no longer match the order dispatch history.']);
            }

            $stocks = Stock::withTrashed()->whereIn('id', $billStockIds)->lockForUpdate()->get();
            if ($stocks->count() !== count($billStockIds)) {
                throw ValidationException::withMessages(['billing' => 'One or more dispatched bags can no longer be restored.']);
            }

            foreach ($stocks as $stock) {
                if ($stock->trashed()) {
                    $stock->restore();
                }
                $stock->assign_party = '0';
                $stock->save();
            }

            $order->soldedstock_ids = $remainingIds;
            $order->soldedstock_weights = $remainingWeights;
            $order->soldweight = max((float) $order->soldweight - $restoredWeight, 0);
            $order->remainingweight = max((float) $order->weight - (float) $order->soldweight, 0);
            $order->soldquantity = max((int) $order->soldquantity - count($billStockIds), 0);
            $order->status = $order->remainingweight > 0.00001 ? 'inprogress' : 'completed';
            $order->save();

            $bill->status = 'canceled';
            $bill->save();
        });

        return to_route('billings')->with('success', 'Billing item canceled; bags and pending weight were restored.');
    }

    private function activeBillings($billNo)
    {
        $bills = Billing::with('party')
            ->where('bill_no', $billNo)
            ->where('status', '!=', 'canceled')
            ->orderBy('id')
            ->get();

        abort_if($bills->isEmpty(), 404);

        return $bills;
    }

    private function documentData($bills): array
    {
        $firstBill = $bills->first();
        $totalWeight = (float) $bills->sum('weight');
        $totalAmount = (float) $bills->sum('amount');
        $taxAmount = (float) $bills->sum('tax_amount');

        return [
            'bills' => $bills,
            'party' => $firstBill->party,
            'billingDate' => Carbon::parse($firstBill->billing_date),
            'billNo' => $firstBill->bill_no,
            'totalQuantity' => (int) $bills->sum('quantity'),
            'totalWeight' => $totalWeight,
            'totalAmount' => $totalAmount,
            'taxAmount' => $taxAmount,
            'grandTotal' => $totalAmount + $taxAmount,
            'averageRate' => $totalWeight > 0 ? $totalAmount / $totalWeight : 0,
            'freightPaidBy' => $firstBill->freight_paid_by,
            'transporterCopyRequested' => $firstBill->transporter_copy,
        ];
    }
}