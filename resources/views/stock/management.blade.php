@extends('layouts.purple.app')
@section('content')
<div class="content-wrapper">
  <div class="page-header">
    <h3 class="page-title"> Information: Qualities available stock 📋  </h3>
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
          <h4 class="card-title">Total Bags ➡ {{$availableStock->sum('availableQuantity')}} & Total Bags Weight ➡ {{$availableStock->sum('availableWeight')}}</h4> 
          <p class="card-description">Total<code>.Counts</code><button onclick="exportTableToCSV('<?php echo 'AvailableStocks ' . date('d-M-Y'); ?>.csv')" class="btn btn-sm btn-light">Download</button></p>
          
          <table id="myTable" class="table table-bordered">
            <thead>
              <tr>
                <th>ID</th>
                <th>Quality</th>
                <th>size</th>
                <th>Guage</th>
                <th>Quantity</th>
                <th>weight</th>
                <th>Explore Product</th>
              </tr>
            </thead>
            <tbody>
              @foreach($availableStock as $stock)
              <tr>
                <td>{{ $stock['id'] }}</td>
                <td>{{ $stock['quality'] }}</td>
                <td>{{ $stock['size'] }}</td>
                <td>{{ $stock['gauge'] }}</td>

                <td>{{ $stock['availableQuantity'] }}</td>
                <td>{{ $stock['availableWeight'] }}</td>
                <td><a href="{{ route('explore.product', $stock['id'])}}" class="btn btn-sm btn-light">Display</a></td>
    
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