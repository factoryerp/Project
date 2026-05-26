@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">Information: Edit product details !</h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Product</li>
            </ol>
        </nav>
    </div>
    <div class="row">
        <div class="col-12 grid-margin">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Edit Product</h4>
                    <p class="card-description">Update Product Information</p>
                    <form action="{{ route('update.product', $product->id) }}" method="post" class="form-sample">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Enter Quality</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="quality" class="form-control" value="{{ old('quality', $product->quality) }}" required />
                                        @error('quality')<span>{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Enter Gauge</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="gauge" class="form-control" value="{{ old('gauge', $product->gauge) }}" required />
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
                                        <input type="text" name="size" class="form-control" value="{{ old('size', $product->size) }}" required />
                                        @error('size')<span>{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">To Database</label>
                                    <div class="col-sm-9">
                                        <button type="submit" class="btn btn-gradient-primary me-2">Update</button>
                                        <a href="{{ route('create.product') }}" class="btn btn-light">Cancel</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
