@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
    <h3 class="page-title">Information:
        @if (session('message'))
            {{ session('message') }}
        @else
            Todays qualitywise total stock! 📋
        @endif
   </h3>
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
                    <h4 class="card-title">Todays Qualitywise Available Stock</h4>
                    <p class="card-description"> <button onclick="exportTableToCSV('<?php echo 'TodaysAddedStocks ' . date('d-M-Y'); ?>.csv')" class="btn btn-sm btn-dark">Export Data</button>
                    </p>
                    <table id="myTable" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Quality</th>
                                <th>Size</th>
                                <th>Gauge</th>
                                <th>Quantity</th>
                                <th>Weight</th>
                                <th>ExploreData</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($products as $product)
                            <tr>
                                <td>{{ $product->quality }}</td>
                                <td>{{ $product->size }}</td>
                                <td>{{ $product->gauge }}</td>
                                <td>{{ $product->stocks_sum_quantity }}</td>
                                <td>{{ $product->stocks_sum_weight }}</td>
                                <td>
                                    <a href="{{ route('explore.product', $product->id) }}" class="btn btn-sm btn-light">Display</a>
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