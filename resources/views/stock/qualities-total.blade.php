@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Information: Qualitywise total stock! </h3>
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
                    <h4 class="card-title">Qualitywise Available Stock</h4>
                    <p class="card-description"> 
                        <button onclick="exportTableToCSV('<?php echo 'QualitiesTotalAll ' . date('d-M-Y'); ?>.csv')" class="btn btn-sm btn-dark">Export Data</button>
                    </p>
                    <table id="myTable" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Quality</th>
                                <th>Quantity</th>
                                <th>Weight</th>
                                <th>ExploreData</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($qualityData as $data)
                            <tr>
                                <td>{{ $data['quality'] }}</td>
                                <td>{{ $data['quantity'] }}</td>
                                <td>{{ $data['weight'] }}</td>
                                <td>
                                    <form action="{{ route('explore.qualities.total') }}" method="get">
                                        <input type="hidden" name="quality" value="{{ $data['quality'] }}" required>
                                        <button type="submit" class="btn btn-sm btn-light">Display</button></td>
                                    </form>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>Total Calculation</th>
                                <th>{{ array_sum(array_column($qualityData, 'quantity')) }}</th>
                                <th>{{ array_sum(array_column($qualityData, 'weight')) }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection