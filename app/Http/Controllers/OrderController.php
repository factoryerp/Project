<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Party;
use App\Models\Product;
use App\Models\Order;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    //
    public function createOrder()
    {
        $parties = Party::orderBy('name')->get();
        $products = Product::orderBy('quality')->orderBy('size')->orderBy('gauge')->get();
        $recentOrders = Order::with(['party', 'product'])
            ->whereDate('created_at', today())
            ->latest()
            ->get();

        return view('order.create-order', compact('parties', 'products', 'recentOrders'));
    }

    public function storeOrder(Request $request)
    {
        // Validate input with specific rules
        $validated = $request->validate([
            'party_id' => 'required|integer|exists:parties,id',
            'product_id' => 'required|integer|exists:products,id',
            'weight' => 'required|numeric|min:0.01',
            'basic_rate' => 'required|numeric|min:0|max:999999.99',
            'tax_percent' => 'nullable|numeric|between:0,100',
            'notes' => 'nullable|string|max:500',
        ]);

        $party = Party::findOrFail($validated['party_id']);
        $product = Product::findOrFail($validated['product_id']);
        $sizeAdjustment = $party->sizeRateAdjustment($product->size);
        $gaugeAdjustment = $party->gaugeRateAdjustment($product->gauge);
        $finalRate = round((float) $validated['basic_rate'] + $sizeAdjustment + $gaugeAdjustment, 2);

        if ($finalRate < 0) {
            throw ValidationException::withMessages([
                'basic_rate' => 'The configured adjustments cannot produce a negative final rate.',
            ]);
        }

        // Check for previous orders that are not completed
        $previousOrder = Order::where('product_id', $validated['product_id'])
        ->where('party_id', $validated['party_id'])
        ->where('status', '!=', 'completed')
        ->exists(); // Use exists() to get a boolean

        if (!$previousOrder) {
            // Create the order using the validated data
            $order = new Order();
            $order->party_id = $validated['party_id'];
            $order->product_id = $validated['product_id'];
            $order->weight = $validated['weight'];
            $order->remainingweight = $validated['weight'];
            $order->basic_rate = $validated['basic_rate'];
            $order->size_rate_adjustment = $sizeAdjustment;
            $order->gauge_rate_adjustment = $gaugeAdjustment;
            $order->final_rate = $finalRate;
            $order->tax_percent = $validated['tax_percent'] ?? 0;
            $order->notes = $validated['notes'] ?? null;
            $order->save();
            $order->load(['party', 'product']);

            return response()->json([
                'message' => 'Order created successfully',
                'order' => $order,
                'rate_breakdown' => [
                    'basic_rate' => (float) $order->basic_rate,
                    'size_adjustment' => (float) $order->size_rate_adjustment,
                    'gauge_adjustment' => (float) $order->gauge_rate_adjustment,
                    'final_rate' => (float) $order->final_rate,
                ],
            ], 201);
        } else {
            // Handle case where there is an existing order that is not completed
            return response()->json(['message' => 'Previous order found for this product that is not completed.'], 400);
        }
    }

    public function totalPendingOrders()
    {

        $parties = Party::whereHas('orders', function ($query) {
            $query->whereIn('status', ['pending', 'inprogress']);
        })
            ->with(['orders' => function ($query) {
                $query->whereIn('status', ['pending', 'inprogress'])->latest();
            }])
            ->get();

        $parties = $parties->each(function ($party) {
            $party->totalorders = $party->orders->count();
            $party->orderWeights = $party->orders->sum('weight');
            $party->soldweights = $party->orders->sum('soldweight');
            $party->remainingweights = $party->orders->sum('remainingweight');
            $party->soldquantity = $party->orders->sum('soldquantity');
        });

        // Return the view with the parties data
        return view('order.total-pending-orders', compact('parties'));
    }

    public function explore_totalPendingOrders(Request $request)
    {
        // Validate the request
        $validated = $request->validate([
            'party_id' => 'required|integer|exists:parties,id',
        ]);

        $party = Party::with(['orders' => function ($query) {
            $query->whereIn('status', ['pending', 'inprogress'])
                ->with(['product.stocks'])
                ->latest();
        }])->findOrFail($validated['party_id']);

        $partyOrders = $party->orders->map(function ($order) {
            $order->stockWeight = (float) ($order->product?->stocks->sum('weight') ?? 0);
            return $order;
        });

        return view('order.explore-total-pending-orders', compact('partyOrders', 'party'));
    }

    public function placeOrdersBulk(Request $request)
    {
        $validated = $request->validate([
            'orders' => 'required|array|min:1',
            'orders.*.id' => 'required|integer|distinct|exists:orders,id',
            'orders.*.weight_ids' => 'nullable|array',
            'orders.*.weight_ids.*' => 'required|integer|distinct|exists:stocks,id',
        ]);

        $selectedOrders = collect($validated['orders'])->filter(fn ($row) => !empty($row['weight_ids']));
        if ($selectedOrders->isEmpty()) {
            throw ValidationException::withMessages(['orders' => 'Select at least one stock bag to dispatch.']);
        }

        $allStockIds = $selectedOrders->flatMap(fn ($row) => $row['weight_ids'])->map(fn ($id) => (int) $id);
        if ($allStockIds->count() !== $allStockIds->unique()->count()) {
            throw ValidationException::withMessages(['orders' => 'A stock bag can only be selected once per dispatch.']);
        }

        $billNo = DB::transaction(function () use ($selectedOrders) {
            $orders = Order::with(['party', 'product'])
                ->whereIn('id', $selectedOrders->pluck('id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($orders->pluck('party_id')->unique()->count() !== 1) {
                throw ValidationException::withMessages(['orders' => 'A memo can only contain orders for one party.']);
            }

            $billNo = ((int) Billing::max('bill_no')) + 1;

            foreach ($selectedOrders as $inputOrder) {
                $order = $orders->get($inputOrder['id']);
                if (!$order || !in_array($order->status, ['pending', 'inprogress'], true)) {
                    throw ValidationException::withMessages(['orders' => 'One of the selected orders is no longer pending.']);
                }

                $stockIds = array_map('intval', $inputOrder['weight_ids']);
                $stocks = Stock::whereIn('id', $stockIds)
                    ->where('product_id', $order->product_id)
                    ->lockForUpdate()
                    ->get();

                if ($stocks->count() !== count($stockIds)) {
                    throw ValidationException::withMessages(['orders' => 'A selected bag is unavailable or belongs to a different product.']);
                }

                $weights = $stocks->map(fn ($stock) => (float) $stock->weight)->all();
                $dispatchWeight = round(array_sum($weights), 3);
                if ($dispatchWeight > (float) $order->remainingweight + 0.00001) {
                    throw ValidationException::withMessages(['orders' => "Selected bags exceed the pending weight for order {$order->id}."]);
                }

                foreach ($stocks as $stock) {
                    $stock->assign_party = (string) $order->party_id;
                    $stock->save();
                    $stock->delete();
                }

                $soldWeight = (float) $order->soldweight + $dispatchWeight;
                $remainingWeight = max(round((float) $order->remainingweight - $dispatchWeight, 3), 0);
                $order->soldedstock_ids = array_merge($order->soldedstock_ids ?? [], $stockIds);
                $order->soldedstock_weights = array_merge($order->soldedstock_weights ?? [], $weights);
                $order->soldweight = $soldWeight;
                $order->remainingweight = $remainingWeight;
                $order->soldquantity = (int) $order->soldquantity + count($stockIds);
                $order->status = $remainingWeight <= 0.00001 ? 'completed' : 'inprogress';
                $order->save();

                $rate = (float) $order->final_rate;
                $amount = round($dispatchWeight * $rate, 2);
                $taxPercent = (float) $order->tax_percent;
                $taxAmount = round($amount * $taxPercent / 100, 2);

                Billing::create([
                    'bill_no' => $billNo,
                    'party_id' => $order->party_id,
                    'order_id' => $order->id,
                    'quality' => $order->product->quality,
                    'size' => $order->product->size,
                    'gauge' => $order->product->gauge,
                    'quantity' => count($stockIds),
                    'weight' => $dispatchWeight,
                    'stock_ids' => $stockIds,
                    'stock_weights' => $weights,
                    'billing_date' => now()->toDateString(),
                    'rate' => $rate,
                    'amount' => $amount,
                    'tax_percent' => $taxPercent,
                    'tax_amount' => $taxAmount,
                    'grand_total' => $amount + $taxAmount,
                    'freight_paid_by' => $order->party->freight_paid_by,
                    'transporter_copy' => $order->party->transporter_copy,
                ]);
            }

            return $billNo;
        });

        return to_route('billings.memo', $billNo)->with('message', 'Dispatch saved successfully.');
    }

    public function editOrder($id)
    {
        $order = Order::findOrFail($id); $products = Product::all();
        return view('order.edit', compact('order', 'products'));
    }

    public function updateOrder(Request $request, $id)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'remainingweight' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
            'status' => 'required|in:pending,inprogress,completed,cancelled',
        ]);

        $order = Order::findOrFail($id);
        $remainingWeight = (float) $validated['remainingweight'];

        if ((float) $order->soldweight > 0 && (int) $validated['product_id'] !== (int) $order->product_id) {
            throw ValidationException::withMessages([
                'product_id' => 'Product cannot be changed after bags have been dispatched.',
            ]);
        }

        $product = Product::findOrFail($validated['product_id']);
        $sizeAdjustment = $order->party->sizeRateAdjustment($product->size);
        $gaugeAdjustment = $order->party->gaugeRateAdjustment($product->gauge);
        $finalRate = round((float) $order->basic_rate + $sizeAdjustment + $gaugeAdjustment, 2);
        if ($finalRate < 0) {
            throw ValidationException::withMessages(['product_id' => 'The configured adjustments cannot produce a negative rate.']);
        }

        if ($validated['status'] === 'completed' && $remainingWeight > 0.00001) {
            throw ValidationException::withMessages([
                'status' => 'An order can only be completed when its pending weight is zero.',
            ]);
        }

        $order->update([
            'product_id' => $validated['product_id'],
            'size_rate_adjustment' => $sizeAdjustment,
            'gauge_rate_adjustment' => $gaugeAdjustment,
            'final_rate' => $finalRate,
            'remainingweight' => $remainingWeight,
            'weight' => (float) $order->soldweight + $remainingWeight,
            'notes' => $validated['notes'] ?? null,
            'status' => $remainingWeight <= 0.00001 && $validated['status'] !== 'cancelled'
                ? 'completed'
                : $validated['status'],
        ]);

        return to_route('explore_total.pending.orders', ['party_id' => $order->party_id])
            ->with('success', 'Order updated successfully.');
    }

    // In your OrderController.php
    public function deleteOrder($id)
    {
        // Find the order by its ID
        $order = Order::find($id);

        // Check if the order exists
        if ($order) {
            // Check if soldweight is empty or not greater than 0
            if (is_null($order->soldweight) || $order->soldweight <= 0) {
                // Delete the order
                $order->delete();

                // Flash a success message
                session()->flash('success', 'Order deleted successfully due to invalid soldweight.');

                // Redirect to 'explore-total-pending-orders' with the relevant query parameter
                return redirect()->route('total.pending.orders');
            } else {
                // If soldweight is valid, return an error message
                session()->flash('error', 'Order cannot be deleted because soldweight is valid.');

                // Redirect back or to another page
                return redirect()->back();
            }
        }

        // If the order doesn't exist
        session()->flash('error', 'Order not found.');
        return redirect()->back();
    }

    public function productWise()
    {

        $availableStock = $this->productionData();

        return view('order.productwise', compact('availableStock'));
    }

    public function forProduction()
    {
        $availableStock = $this->productionData()->where('production', '>', 0);

        return view('order.forProduction', compact('availableStock'));
    }

    private function productionData()
    {
        return Product::query()
            ->withCount('stocks')
            ->withSum('stocks', 'weight')
            ->withSum(['orders as pending_weight_sum' => function ($query) {
                $query->whereIn('status', ['pending', 'inprogress']);
            }], 'remainingweight')
            ->orderBy('quality')
            ->orderBy('size')
            ->orderBy('gauge')
            ->get()
            ->map(function (Product $product) {
                $availableWeight = (float) ($product->stocks_sum_weight ?? 0);
                $orderWeight = (float) ($product->pending_weight_sum ?? 0);

                return array_merge($product->toArray(), [
                    'availableQuantity' => (int) $product->stocks_count,
                    'availableWeight' => $availableWeight,
                    'production' => max($orderWeight - $availableWeight, 0),
                    'orderWeight' => $orderWeight,
                    'orderQuantity' => $orderWeight,
                ]);
            });
    }
}
