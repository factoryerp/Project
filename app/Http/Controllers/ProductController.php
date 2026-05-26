<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    //
    function createProduct() {

        $products = Product::orderBy('created_at', 'desc')->get();
        
        return view('stock.add-product', compact('products'));
    }

    function storeProduct(Request $request) {
        $validated = $request->validate([
            'quality' => 'required',
            'gauge'   => 'required',
            'size'    => 'required',
        ]);
        
        $exists = Product::where([
            ['quality', '=', $request->quality],
            ['gauge', '=', $request->gauge],
            ['size', '=', $request->size]
        ])->exists(); // Use exists() instead of get()
        
        if ($exists) { 
            return to_route('create.product')->with('message', 'The combination of quality, gauge, and size must be unique.')->withInput();
        } else {
            $product = Product::create($validated);

            return to_route('create.product')->with('message', $product->quality. " " .$product->size. " " .$product->gauge. ' Product created successfully!')->withInput();
            // return to_route('create.product')->with('message', 'Product created successfully!');
        }
    }

    public function edit($id) {
        $product = Product::find($id);
        if (!$product) {
            return redirect()->route('create.product')->with('message', 'Product not found.');
        }
        return view('stock.edit-product', compact('product'));
    }
    
    public function update(Request $request, $id) {
        $validated = $request->validate([
            'quality' => 'required',
            'gauge'   => 'required',
            'size'    => 'required',
        ]);
    
        $exists = Product::where([
            ['quality', '=', $request->quality],
            ['gauge', '=', $request->gauge],
            ['size', '=', $request->size],
        ])->where('id', '!=', $id) // Exclude the current product
        ->exists();
    
        if ($exists) {
            return redirect()->route('create.product')->with('message', 'The combination of quality, gauge, and size must be unique.')->withInput();
        }
    
        $product = Product::find($id);
        if (!$product) {
            return redirect()->route('create.product')->with('message', 'Product not found.');
        }
    
        $product->update($validated);
        
        return redirect()->route('create.product')->with('message', 'Product updated successfully!');
    }    
    

    public function destroy($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $product->delete();

        return response()->json(['message' => 'Product deleted successfully'], 200);
    }

}
