@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Information: Checkout pending orders! </h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">DataTable</li>
            </ol>
        </nav>
    </div>
    <div class="row">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">{{ $partyOrders[0]->party->name }} Orders List 
                        <button onclick="exportTableToCSV('parties-pending-orders.csv')" class="btn btn-sm btn-success">Export Data</button>
                    </h4>

                    <form action="{{ route('place.orders.bulk') }}" method="post">
                        @method('PUT')
                        @csrf
                        <table id="myTable" class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Quality</th>
                                    <th>Weight in KG</th>
                                    <th>Sold in KG</th>
                                    <th>Sold Quantity</th>
                                    <th>Left in KG</th>
                                    <th>KG in Stock</th>
                                    <th>Select Weights</th>
                                    <th>Status</th>
                                    <th>Since</th>
                                    <th>Notes</th>
                                    <th>Edit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($partyOrders as $order)
                                <tr>
                                    <td>{{ $order->id }}</td>
                                    <td>{{ $order->product->quality }} {{ $order->product->size }} {{ $order->product->gauge }}</td>
                                    <td>{{ $order->weight }}</td>
                                    <td>{{ $order->soldweight }}</td>
                                    <td class="text-wrap">{{ $order->soldquantity }} ➡ {{ is_array($order->soldedstock_weights) ? implode(', ', $order->soldedstock_weights) : $order->soldedstock_weights }}</td>
                                    <td>{{ $order->remainingweight }}</td>
                                    <td>{{ $order->stockWeight }}</td>
                                    <td>
                                        <!-- Hidden input for order ID -->
                                        <input type="hidden" name="orders[{{ $loop->index }}][id]" value="{{ $order->id }}" />
                                        <!-- Select for weight IDs -->
                                        <select name="orders[{{ $loop->index }}][weight_ids][]" class="js-example-basic-multiple" multiple="multiple" style="width:100%">
                                            @foreach($order->product->stocks as $stock)
                                            <option value="{{ $stock->id }}">{{ $stock->weight }} KG</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <label class="text-capitalize text-dark fw-bold badge {{ $order->status === 'pending' ? 'badge-danger' : ($order->status === 'inprogress' ? 'badge-warning' : 'badge-success') }}">
                                            {{ $order->status }}
                                        </label>
                                    </td>
                                    <td>{{ $order->created_at->diffForHumans() }}</td>
                                    <td>{{ $order->notes }}</td>
                                    <td><a href="/edit/order/{{ $order->id }}">Edit</a></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button type="submit" class="btn btn-sm btn-primary">Submit All Orders</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
