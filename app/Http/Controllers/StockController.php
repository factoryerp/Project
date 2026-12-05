<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Product;
use Illuminate\Http\Request;
use LDAP\Result;

use function Pest\Laravel\json;
use function PHPSTORM_META\map;

class StockController extends Controller
{
    public function inward() {
        $products = Product::all();
        return view('stock.inward', compact('products'));
    }

    public function addStock(Request $request) {
        // Validate the input
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id', // Ensure the product exists
            'weight' => 'required|numeric|min:0.01',
            'quantity' => 'required|integer|min:1',
        ]);
    
        // Find the product
        $product = Product::find($request->product_id);
    
        // If the product does not exist, return an error response
        if (!$product) { return response()->json(['success' => false, 'message' => 'Product not found.',], 404);}
    
        // Loop to add stock based on the quantity
        $i = 1; $j = $request->quantity;
    
        while ($i <= $j) { $product->stocks()->create([ 'weight' => $request->weight]); $i++;}
    
        // Return a success response after stock creation
        return response()->json([
            'success' => true,
            'quality' => $product->quality,
            'size' => $product->size,
            'gauge' => $product->gauge,
            'quantity' => $request->quantity,
            'weight' => $request->weight,
            'message' => 'Stock items added successfully.'
        ], 201);
        
    }
    
    public function todaysAdded() {
        // $products = Product::whereHas('stocks' )->withSum('stocks', 'quantity')->withSum('stocks', 'weight')->get();

        $products = Product::whereHas('stocks', function ($query) {
            $query->whereDate('created_at', now()->toDateString());
        })
        ->withSum(['stocks as stocks_sum_quantity' => function ($query) {
            $query->whereDate('created_at', now()->toDateString());
        }], 'quantity')
        ->withSum(['stocks as stocks_sum_weight' => function ($query) {
            $query->whereDate('created_at', now()->toDateString());
        }], 'weight')
        ->get();

        
        return view('stock.today-added', compact('products'));
    }
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $products = Product::all();

        $availableStock = $products->map(function ($product) {
            // Calculate available quantity and weight
            $availableQuantity = Stock::where('product_id', $product->id)->count(); // Count of matching items
            $availableWeight = Stock::where('product_id', $product->id)->pluck('weight')->toArray();
        
            // Merge additional data into the order array
            return array_merge($product->toArray(), [
                "availableQuantity" => $availableQuantity,
                "availableWeight" => array_sum($availableWeight)
            ]);
        });
    
        return view('stock.management', compact(['products','availableStock']));        
    }

    function exploreProduct($id) {
        $products = Stock::where('product_id', '=', $id) ->orderBy('id', 'desc') ->get();
        return view('stock.explore-product')->with('products', $products);
        
    }

    function qualitiesTotal() {
        
        $qualities = Product::distinct()->pluck('quality');

        $qualityData = []; // Array to store quality, quantity, and weight

        foreach ($qualities as $quality) {
            // Fetch the stocks for products with the current quality in one go
            $productStocks = Stock::whereIn('product_id', Product::where('quality', $quality)->pluck('id'))->get();

            // Sum the quantities and weights of the stocks
            $sumTotalQuantity = $productStocks->sum('quantity');
            $sumTotalWeight = $productStocks->sum('weight');

            // Store the result as an array of objects with quality, quantity, and weight
            $qualityData[] = [
                "quality" => $quality,
                "quantity" => $sumTotalQuantity,
                "weight" => $sumTotalWeight
            ];
        }

        return view('stock.qualities-total')->with('qualityData', $qualityData);
    }

    function exploreQualitiesTotal(Request $request) {

        $validated = $request->validate([
            'quality' => 'required',
        ]);

        $products = Product::where('quality', $validated['quality'])
            ->with(['stocks' => fn ($query) => $query->orderBy('id')])
            ->orderBy('size')
            ->get();

        $qualityBySize = $products->groupBy('size')->map(function ($sizeProducts, $size) use ($validated) {
            $stocks = $sizeProducts->flatMap->stocks;

            return [
                'quality' => $validated['quality'],
                'size' => (string) $size,
                'quantity' => $stocks->sum('quantity'),
                'weight' => (float) $stocks->sum('weight'),
            ];
        })->values();

        // Return the data to the Blade view
        return view('stock.explore-qualities-total', compact('qualityBySize'));
    }

    function deleteStock($id) {

        $product = Stock::findOrFail($id); // Find the product by ID, or fail if not found
        $product->delete(); // Delete the product
        
        return to_route('todays.added')->with('message', 'From stock selected stock removed successfully!');
    }
}
