<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Party;
use App\Models\Product;
use App\Models\Order;
use App\Models\Stock;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;

use function PHPSTORM_META\map;

class OrderController extends Controller
{
    //
    public function createOrder()
    {
        $parties = Party::all(); $products = Product::all();

        // Return the view with the retrieved data
        return view('order.create-order', compact('parties', 'products'));
    }

    public function storeOrder(Request $request)
    {
        // Validate input with specific rules
        $validated = $request->validate([
            'party_id' => 'required|integer|exists:parties,id',
            'product_id' => 'required|integer|exists:products,id',
            'weight' => 'required|numeric|min:0', // Ensure each weight is a positive number
            'notes' => 'nullable|string|max:255', // Optional notes field with a max length of 255 characters
        ]);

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
            $order->notes = $request->notes ?? null;
            $order->save();

            // Return success response
            return response()->json(['message' => 'Order created successfully', 'order' => $order], 201);
        } else {
            // Handle case where there is an existing order that is not completed
            return response()->json(['message' => 'Previous order found for this product that is not completed.'], 400);
        }
    }

    public function totalPendingOrders()
    {

        $parties = Party::whereHas('orders', function ($query) {
            $query->where('status', '!=', 'completed');
        })
            ->with(['orders' => function ($query) {
                $query->where('status', '!=', 'completed'); // Eager load only non-completed orders
            }])
            ->get();

        $parties = $parties->each(function ($party) {
            $party->totalorders = $party->orders->count();
            $party->orderWeights = $party->orders->sum('weight');
            $party->soldweights = $party->orders->sum('soldweight');
            $party->remainingweights = $party->orders->sum('weight') - $party->orders->sum('soldweight');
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

        // Fetch party and associated orders
        $orders = Party::with(['orders' => function ($query) {
            $query->where('status', '!=', 'completed');
        }])->find($request->party_id);

        // Check if the party exists
        if (!$orders) {
            return redirect()->back()->withErrors(['party_id' => 'Party not found.']);
        }

        // Check if there are any pending orders
        if ($orders->orders->isEmpty()) {
            return view('order.explore-total-pending-orders', ['partyOrders' => collect()]);
        }

        // Map through the orders and calculate stock weight
        $partyOrders = $orders->orders->map(function ($order) {

            if (!$order->product) {
                $order->stockWeight = 0;  // If product not found, set stockWeight to 0
            } else {
                $stockWeight = $order->product->stocks()->sum('weight');
                $order->stockWeight = $stockWeight;
            }

            return $order;
        });

        // Return the view with partyOrders
        return view('order.explore-total-pending-orders', compact(['partyOrders']));
    }

    public function placeOrdersBulk(Request $request)
    {
        // Validate the incoming request
        // $request->validate([
        //     'orders' => 'required|array',
        //     'orders.*.id' => 'required|integer|exists:orders,id', // Ensure order IDs are valid
        //     'orders.*.weight_ids' => 'required|array', // Ensure weight_ids is provided
        //     'orders.*.weight_ids.*' => 'exists:stocks,id', // Ensure each weight ID exists in stocks
        // ]);

        
        $request->validate([
            'orders' => 'required|array',
            'orders.*.id' => 'required|integer|exists:orders,id', // Ensure order IDs are valid
            'orders.*.weight_ids' => 'nullable|array', // Only validate weight_ids if provided
            'orders.*.weight_ids.*' => 'exists:stocks,id', // Ensure each weight ID exists in stocks if weight_ids is provided
        ]);

        // Collect and filter orders
        // $eachOrders = collect($request->input('orders'));
        // Collect and filter orders to ignore those with empty weight_ids
        $eachOrders = collect($request->input('orders'))->filter(function ($order) {
            return !empty($order['weight_ids']);
        });

        $validateOrders = $eachOrders;

        $validateOrders->each(function($order) {
            // Find the order in the database
            $dborder = Order::find($order['id']);

            // Get the total weight from the stock table based on weight_ids
            $gotWeight = Stock::whereIn('id', $order['weight_ids'])->sum('weight');

            // Check if the total weight exceeds the remaining weight of the order
            if($gotWeight > $dborder->remainingweight) {
                // Send validation error
                abort(403, 'Total weight exceeds the remaining allowed weight for order ID: ' . $dborder->id);
            }

            return $gotWeight; // Return the calculated weight for further processing if needed
        });

        // Get the last billing number
        $lastBill = Billing::orderBy('id', 'desc')->first();
        $lastBillNo = $lastBill ? $lastBill->bill_no + 1 : 1; // Start from 1 if there is no previous bill

        // Process each order
        foreach ($eachOrders as $inputOrder) {
            // Find the order by ID
            $order = Order::find($inputOrder['id']);

            // Fetch stocks based on the provided weight_ids
            $stocks = Stock::whereIn('id', $inputOrder['weight_ids'])->get();

            // Initialize merged weights and IDs outside of the loop
            $mergedWeights = $order->soldedstock_weights ?? [];
            $mergedIDs = $order->soldedstock_ids ?? [];
            $newWeights = [];
            $newQuantity = 0;

            $stocks->each(function ($stock) use (&$mergedWeights, &$mergedIDs, &$newWeights, &$newQuantity, $order) {
                // Pluck the stock weight and ID
                $stockWeight = $stock->weight;
                $stockID = $stock->id;

                // Merge weights and IDs
                $mergedWeights[] = $stockWeight; // Store as an array
                $mergedIDs[] = $stockID;

                // Accumulate new weights
                $newWeights[] = $stockWeight; // Store the weight in an array
                $newQuantity++;

                // Assign party and delete stock
                $stock->assign_party = $order->party_id;
                $stock->save();
                $stock->delete();
            });

            // Update the order with the merged weights and IDs
            $order->update([
                'soldedstock_weights' => $mergedWeights,
                'soldedstock_ids' => $mergedIDs,
                'soldweight' => $order->soldweight + array_sum($newWeights), // Update soldweight
                'remainingweight' => $order->weight - ($order->soldweight + array_sum($newWeights)),
                'soldquantity' => $order->soldquantity + $newQuantity,
            ]);

            // Create billing record for the current order
            $billingWeight = array_sum($newWeights); // Calculate total weight for billing
            Billing::create([
                'bill_no' => $lastBillNo,
                'party_id' => $order->party_id,
                'order_id' => $order->id,
                'quality' => $order->product->quality,
                'size' => $order->product->size,
                'quantity' => $newQuantity,
                'weight' => $billingWeight, // Assign the calculated weight
                'stock_ids' => array_map('intval', $inputOrder['weight_ids']), // Ensure IDs are integers
                'stock_weights' => array_map('floatval', $newWeights), // Ensure weights are floats
                'billing_date' => now()->toDateString()
            ]);

            $order->refresh();

            // Check if the order is complete
            if ($order->weight === $order->soldweight) {
                $order->status = 'completed';
                $order->save(); // Save the updated status
            }
            else{
                $order->status = 'inprogress';
                $order->save(); // Save the updated status
            }
        }

        return to_route('billings')->with('message', 'Operation Executed Successfully!');
    }

    public function editOrder($id)
    {
        $order = Order::findOrFail($id); $products = Product::all();
        return view('order.edit', compact('order', 'products'));
    }

    public function updateOrder(Request $request, $id)
    {
        // Validate the incoming request
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'remainingweight' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
            'status' => 'required|String',
        ]);

        // Find the order by ID or fail if it doesn't exist
        $order = Order::findOrFail($id);

        // Check if order exist with the same product_id & order_id and not completed
        $previousOrder = Order::where('product_id', $validated['product_id'])
        ->where('status', '!=', 'completed')
        ->where('id', '=', $id)
        ->exists(); // Use exists() to get a boolean
        
        if ($previousOrder) {
            // Adjust remaining weight and total weight based on the new value

            $weightDifference = $request->remainingweight - $order->remainingweight;

            if ($weightDifference > 0) {
                // Increase remaining weight and add the difference to the weight
                $order->remainingweight = $request->remainingweight;
                $order->weight += $weightDifference;
            } elseif ($weightDifference < 0) {
                // Decrease remaining weight and subtract the difference from the weight
                $order->remainingweight = $request->remainingweight;
                $order->weight += $weightDifference; // Since $weightDifference is negative, this will subtract
            }

            // Update product_id and notes
            // $order->product_id = $request->product_id; // Fixed the typo here
            $order->notes = $request->notes; // No need for ternary, nullable is handled by the request validation
            $order->status = $request->status;

            // Save the changes
            $order->save();

            // Use session flash message for success feedback
            session()->flash('success', 'Order updated successfully.');

            // Redirect to the pending orders page for the party
            $url = route('explore_total.pending.orders', ['party_id' => $order->party_id]);
            return redirect($url);
        }
       
        // Handle case when the previous order exists
        return redirect()->back()->withErrors('There is an active order with this product already.');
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

        $products = Product::all();

        $availableStock = $products->map(function ($product) {
            // Calculate available quantity and weight
            $availableQuantity = Stock::where('product_id', $product->id)->count(); // Count of matching items
            $availableWeight = Stock::where('product_id', $product->id)->pluck('weight')->toArray();

            $orderWeight = $product->orders()->pluck('weight')->toArray();
            $orderWeight = array_sum($orderWeight);

            if ($availableWeight >= $orderWeight) {
                # code...
                $production = 0;
            } else {
                # code...
                $production = $orderWeight - $availableQuantity;
            }


            // Merge additional data into the order array
            return array_merge($product->toArray(), [
                "availableQuantity" => $availableQuantity,
                "availableWeight" => array_sum($availableWeight),
                "production" => $production,
                "orderQuantity" => $orderWeight
            ]);
        });

        return view('order.productwise', compact('availableStock'));
    }

    public function forProduction()
    {

        $products = Product::all();

        $availableStock = $products->map(function ($product) {
            // Calculate available quantity and weight
            $availableQuantity = Stock::where('product_id', $product->id)->count(); // Count of matching items
            $availableWeight = Stock::where('product_id', $product->id)->pluck('weight')->toArray();

            $orderWeight = $product->orders()->pluck('remainingweight')->toArray();
            $orderWeight = array_sum($orderWeight);

            if ($availableWeight >= $orderWeight) {
                # code...
                $production = 0;
            } else {
                # code...
                $production = $orderWeight - $availableWeight;
            }


            // Merge additional data into the order array
            return array_merge($product->toArray(), [
                "availableQuantity" => $availableQuantity,
                "availableWeight" => array_sum($availableWeight),
                "production" => $production,
                "orderWeight" => $orderWeight
            ]);
        });

        $availableStock = $availableStock->where('production', '>', 0);

        return view('order.forProduction', compact('availableStock'));
    }
}
