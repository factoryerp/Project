@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">Information: 🖐 Edit order!</h3>
        <nav aria-label="breadcrumb">
            <!-- <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">DataTable</li>
            </ol> -->
            @if((float) $order->soldweight <= 0)
                <form action="{{ route('delete.order', $order->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this order?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete Order</button>
                </form>
            @endif
        </nav>
    </div>
    <div class="row">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Update Order!</h4>
                    <p class="card-description">Dispatched: {{ number_format($order->soldweight, 2) }} kg in {{ $order->soldquantity }} bags. Rate: Rs {{ number_format($order->final_rate, 2) }}/kg.</p>
                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <form action="{{ route('update.order', $order->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row">

                            <div class="col-md-3">
                                <div class="form-group">
                                    @if((float) $order->soldweight > 0)
                                        <input type="hidden" name="product_id" value="{{ $order->product_id }}">
                                        <input class="form-control" value="{{ $order->product->quality }} {{ $order->product->size }} {{ $order->product->gauge }}" disabled>
                                    @else
                                        <select name="product_id" class="js-example-basic-single" style="width:100%" required>
                                            @foreach($products as $product)
                                                <option value="{{ $product->id }}" @selected(old('product_id', $order->product_id) == $product->id)>
                                                    {{ $product->quality }} {{ $product->size }} {{ $product->gauge }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @endif
                                    @error('product_id')
                                    <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <input type="number" value="{{ old('remainingweight', $order->remainingweight) }}" min="0" step="0.01" name="remainingweight" placeholder="Pending weight in kg" class="form-control" required />
                                    @error('remainingweight')
                                    <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <input type="text" name="notes" value="{{ old('notes', $order->notes) }}" placeholder="Record notes if applicable" class="form-control" />
                                    @error('notes')
                                    <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <select name="status" class="form-select" required>
                                        <option value="">Select Status</option>
                                        <option value="pending" {{ old('status', $order->status) === 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="inprogress" {{ old('status', $order->status) === 'inprogress' ? 'selected' : '' }}>In Progress</option>
                                        <option value="completed" {{ old('status', $order->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                                        <option value="cancelled" {{ old('status', $order->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                    @error('status')
                                    <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <input type="submit" value="Submit" class="btn btn-md btn-gradient-primary" />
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