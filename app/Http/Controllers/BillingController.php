<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Stock;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;
use PHPUnit\Event\TestSuite\Sorted;

use function PHPSTORM_META\map;
use Carbon\Carbon;

class BillingController extends Controller
{
    //
    public function allBillings()
    {

        $allBillings = Billing::all()->unique('bill_no');

        $bills = $allBillings->each(function($bill) {
            $count = Billing::where('bill_no', $bill->bill_no)->count();
            $bill->orders = $count;
            return $bill;
        });

        $bills = $bills->sortByDesc('bill_no');
        return view('billing.management', compact('bills'));
    }

    public function billingsMemo($bill_no)
    {
        $bills = Billing::where('bill_no', $bill_no)->get();

        $billsWithTotalWeight = $bills->map(function ($bill) {
            $weights = json_decode($bill->weight, true); // Decode JSON to array
            $totalWeight = is_array($weights) ? array_sum($weights) : 0; // Calculate total weight

            // Add the total weight to each bill
            $bill->total_weight = $totalWeight;
            return $bill;
        });

        // return $billsWithTotalWeight;
        return view('billing.memo', compact('billsWithTotalWeight'));
    }

    public function updateBills_status($bill_no)
    {
        // Update all billing records with the given bill_no
        $updatedCount = Billing::where('bill_no', $bill_no)->update(['status' => 'completed']);

        if ($updatedCount > 0) {
            return response()->json(['message' => "{$updatedCount} billing records updated to completed status successfully."]);
        } else {
            return response()->json(['message' => 'No billing records found for the given bill number.'], 404);
        }
    }

    public function addNotes(Request $request)
    {
        // Validate incoming request
        $request->validate([
            'billing_id' => 'required|integer|exists:billings,id',
            'notes' => 'nullable|string|max:255', // Adjust the max length as needed
        ]);

        // Find the specific billing record to get its bill_no
        $billing = Billing::findOrFail($request->billing_id);

        // Retrieve all billings with the same bill_no
        $billingsToUpdate = Billing::where('bill_no', $billing->bill_no)->get();

        // Update notes for all records with the same bill_no
        foreach ($billingsToUpdate as $bill) {
            $bill->notes = $request->notes === '' ? null : $request->notes; // Set notes to null if empty
            $bill->save(); // Save changes for each billing record
        }

        // Redirect back with a success message
        return redirect()->back()->with('success', 'Notes updated successfully!');
    }

    public function successBillingsReporting(Request $request)
    {
        // Retrieve parameters from the request
        $startDate = $request->input('startDate');
        $endDate = $request->input('endDate');
        $party = $request->input('party');
        $bill_no = $request->input('bill_no');
    
        // Start a new query
        $bills = Billing::query();
    
        // Filter by billing date range if provided
        if ($startDate && $endDate) {
            // Ensure both dates are in the correct format (e.g., 'Y-m-d')
            $bills->whereBetween('billing_date', [$startDate, $endDate]);
        }
    
        // Filter by party if provided
        if ($party) {
            $bills->whereHas('party', function ($query) use ($party) {
                $query->where('name', 'LIKE', '%' . $party . '%'); // Assuming 'name' is a column in the parties table
            });
        }
    
        // Filter by bill number if provided
        if ($bill_no) {
            $bills->where('bill_no', $bill_no);
        }
    
        // Add condition to filter by billing status
        $bills->where('status', 'completed');
    
        // Execute the query and get the results
        $bills = $bills->get();
    
        // Optionally, sort the results if needed (e.g., by billing_date)
        $bills = $bills->sortByDesc('billing_date');
    
        // Return the view with the bills data
        return view('billing.reporting', compact('bills'));
    }
    
    public function cancelOrder($id)
    {
        // Retrieve the billing record by ID
        $bill = Billing::findOrFail($id); // Use findOrFail for better error handling

        // Check if the bill's status is 'completed'
        // if ($bill->status === 'completed') {
        //     // Abort the request with a 403 Forbidden response
        //     abort(403, 'Already completed; you cannot cancel.');
        // }

        // Get stock IDs and weights associated with the bill
        $billstock_ids = is_array($bill->stock_ids) ? $bill->stock_ids : json_decode($bill->stock_ids, true);
        $billstock_weights = is_array($bill->stock_weights) ? $bill->stock_weights : json_decode($bill->stock_weights, true);

        // Get the order associated with the bill and retrieve its sold stock IDs and weights
        $billsOrder = $bill->order;
        $soldedstock_ids = is_array($billsOrder->soldedstock_ids) ? $billsOrder->soldedstock_ids : json_decode($billsOrder->soldedstock_ids, true);
        $soldedstock_weights = is_array($billsOrder->soldedstock_weights) ? $billsOrder->soldedstock_weights : json_decode($billsOrder->soldedstock_weights, true);

        // Prepare an array to store the filtered weights and total sold weight to subtract
        $filteredWeights = [];
        $totalSoldWeight = 0;

        // Loop through the sold stock IDs and filter out those that are in the bill's stock IDs
        foreach ($soldedstock_ids as $index => $soldedstock_id) {
            // Check if the sold stock ID exists in the bill's stock IDs
            if (in_array($soldedstock_id, $billstock_ids)) {
                // Get the corresponding weight
                $weight = $soldedstock_weights[$index]; // Use the same index to get the weight
                $filteredWeights[] = [
                    'id' => $soldedstock_id,
                    'weight' => $weight,
                ];

                // Accumulate total sold weight to subtract
                $totalSoldWeight += $weight;
            }
        }

        // Update the order table by removing the filtered weights and IDs
        $remainingStockIds = array_diff($soldedstock_ids, array_column($filteredWeights, 'id'));

        // Update soldedstock_ids and weights accordingly
        $remainingWeights = [];
        foreach ($remainingStockIds as $remainingId) {
            $originalIndex = array_search($remainingId, $soldedstock_ids);
            if ($originalIndex !== false) {
                $remainingWeights[] = $soldedstock_weights[$originalIndex]; // Get the weight corresponding to the remaining stock ID
            }
        }

        // Update the order's soldedstock_ids and soldedstock_weights directly as arrays
        $billsOrder->soldedstock_ids = $remainingStockIds; // Laravel will handle conversion to JSON
        $billsOrder->soldedstock_weights = $remainingWeights; // Laravel will handle conversion to JSON

        // Update soldweight and remainingweight
        $billsOrder->soldweight -= $totalSoldWeight; // Subtract total sold weight
        $billsOrder->remainingweight += $totalSoldWeight; // Add to remaining weight (assumed logic)
        $billsOrder->soldquantity -= count($filteredWeights); // Assuming 1 quantity per stock item sold

        // Save the changes to the order
        $billsOrder->status = "inprogress";
        $billsOrder->save();

        // Update the stock table
        foreach ($filteredWeights as $weight) {
            $stock = Stock::withTrashed()->find($weight['id']); // Assuming you're using Soft Deletes

            if ($stock) {
                $stock->assign_party = 0; // Set assign_party to 0
                $stock->deleted_at = null; // Restore the record (nullify deleted_at)

                // Save the stock record
                $stock->save();
            }
        }

        // Optionally, you may want to delete the billing record or mark it as canceled
        $bill->delete(); // Or $bill->status = 'canceled'; to mark it

        return to_route('billings');
    }

}
