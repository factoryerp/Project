@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Information ✋➡ @if (session('message')){{ session('message') }}@endif </h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Create new Product</li>
            </ol>
        </nav>
    </div>
    <div class="row">
        <div class="col-12 grid-margin">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Add Product</h4>
                    <p class="card-description">
                        Fill Product Information <button onclick="exportTableToCSV('{{ 'qualitiesList-' . date('d-M-Y') }}.csv')" class="btn btn-sm btn-light btn-sm">Export Data</button>
                    </p>
                    <form action="{{ route('store.product') }}" method="post" class="form-sample">
                        @csrf
                        <!-- Form fields for product creation -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Enter Quality</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="quality" class="form-control" value="{{ old('quality') }}" required/>
                                        @error('quality')<span>{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Enter Gauge</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="gauge" class="form-control" value="{{ old('gauge') }}" required/>
                                        @error('gauge')<span>{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Enter Size</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="size" class="form-control" value="{{ old('size') }}" required/>
                                        @error('size')<span>{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">To Database</label>
                                    <div class="col-sm-9">
                                        <button type="submit" class="btn btn-gradient-primary me-2">Submit</button>
                                        <button type="reset" class="btn btn-light">Cancel</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                    <table id="myTable" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Quality</th>
                                <th>Size</th>
                                <th>Gauge</th>
                                <th>Created At</th>
                                <th>Updated At</th>
                                <th>Edit Product</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($products as $product)
                            <tr id="product-{{ $product->id }}">
                                <td>{{ $product->quality }}</td>
                                <td>{{ $product->size }}</td>
                                <td>{{ $product->gauge }}</td>
                                
                                <td>{{ $product->created_at->diffForHumans() }}</td>
                                <td>{{ $product->updated_at->diffForHumans() }}</td>
                                <td>
                                <a href="{{ route('edit.product', $product->id) }}" class="btn btn-sm btn-dark">Edit</a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function deleteProduct(productId) {
        if (confirm('Are you sure you want to delete this product?')) {
            fetch(`/product/${productId}`, { // Fixing the route URL
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value, // CSRF token for Laravel
                }
            })
            .then(response => {
                if (!response.ok) {
                    return response.json().then(errorData => {
                        throw new Error(errorData.message || 'Failed to delete product');
                    });
                }
                return response.json(); // Assuming JSON response
            })
            .then(data => {
                alert('Product deleted successfully');
                // Remove the deleted product row from the UI
                const productRow = document.getElementById(`product-${productId}`);
                if (productRow) {
                    productRow.remove();
                }
            })
            .catch(error => {
                console.error('Error deleting product:', error);
            });
        }
    }
</script>
@endsection
