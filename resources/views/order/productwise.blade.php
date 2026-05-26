@extends('layouts.purple.app')
@section('content')
<div class="content-wrapper">
  <div class="page-header">
    <h3 class="page-title"> Information: @if (session('message')){{ session('message') }}@endif </h3>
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
          <h4 class="card-title">Productwise Data For Production Needed</h4>
          <p class="card-description">
            <button onclick="exportTableToCSV('availablestock.csv')" class="btn btn-gradient-dark btn-sm">Export Data</button>
            <a href="{{ route('production') }}" class="btn btn-gradient-light btn-sm">For Workshop</a>
          </p>
          <table id="myTable" class="table table-bordered">
            <thead>
              <tr>
                <th>ID</th>
                <th>Quality</th>
                <th>size</th>
                <th>Guage</th>
                <th>Quantity</th>
                <th>weight</th>
                <th>Order Weight</th>
                <th>Production</th>
                <th>Under Stocks</th>
              </tr>
            </thead>
            <tbody>
              @foreach($availableStock as $product)
              <tr>
                <td>{{ $product['id'] }}</td>
                <td>{{ $product['quality'] }}</td>
                <td>{{ $product['size'] }}</td>
                <td>{{ $product['gauge'] }}</td>
                <td>{{ $product['availableQuantity'] }}</td>
                <td>{{ $product['availableWeight'] }}</td>
                <td>{{ $product['orderQuantity'] }}</td>
                <td>{{ $product['production'] }}</td>
                <td><a href="{{ route('explore.product', $product['id'])}}" class="btn btn-sm btn-light">Display</a></td>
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