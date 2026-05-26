@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Display Unique Product Data</h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/inward/index">Inward</a></li>
                <li class="breadcrumb-item active" aria-current="page">DataTable</li>
            </ol>
        </nav>
    </div>
    <div class="row">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title"> Selected Product Information</h4>
                    <p class="card-description">
                        <button onclick="exportTableToCSV('filter-order.csv')" class="btn btn-sm btn-light">Export Data</button>
                        <a href="{{ url()->previous() }}" class="btn btn-sm btn-dark">Go Back 🔙</a>
                    </p>
                    <table id="myTable" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Party</th>
                                <th>Quality</th>
                                <th>Gauge</th>
                                <th>Size</th>
                                <th>Quality</th>
                                <th>Weight</th>
                                <th>status</th>
                                <th>Created At</th>
                                <th>Placed At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($orders as $order)
                            <tr>
                                <td>{{ $order->id }}</td>
                                <td>{{ $order->party->name }}</td>
                                <td>{{ $order->product->quality }}</td>
                                <td>{{ $order->product->gauge }}</td>
                                <td>{{ $order->product->size }}</td>
                                <td>{{ $order->quantity }}</td>
                                <td>{{ $order->weight }}</td>
                                <td>{{ $order->status }}</td>
                                <td>
                                    <label class="badge badge-dark">
                                        {{ $order->created_at }}
                                    </label>
                                </td>
                                <td>
                                    <label class="badge badge-dark">
                                        {{ $order->updated_at }}
                                    </label>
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
@endsection