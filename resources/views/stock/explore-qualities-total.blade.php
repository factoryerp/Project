
@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Information: Explore distinct quality sizes! </h3>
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
                    <h4 class="card-title">{{ $qualityBySize[0]['quality'] }} quality available stock</h4>
                    <p class="card-description"> 
                        <button onclick="exportTableToCSV('<?php echo $qualityBySize[0]['quality'].'All '. date('d-M-Y'); ?>.csv')" class="btn btn-sm btn-dark">Export Data</button>
                        <a href="{{ url()->previous() }}" class="btn btn-sm btn-dark">Go Back 🔙</a>
                    </p>
                    <table id="myTable" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Quality</th>
                                <th>Size</th>
                                <th>Quantity</th>
                                <th>Weight</th>
                                <th>ExploreData</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($qualityBySize as $data)
                            <tr>
                                <td>{{ $data['quality'] }}</td>
                                <td>{{ $data['size'] }}</td>
                                <td>{{ $data['quantity'] }}</td>
                                <td>{{ $data['weight'] }}</td>
                                <td><a href="{{ route('explore.product', $data['id'])}}" class="btn btn-sm btn-light">Display</a></td>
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