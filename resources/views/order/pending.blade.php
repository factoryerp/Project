@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
  <div class="page-header">
    <h3 class="page-title"> Information: @if (session('message')){{ session('message') }}@endif </h3>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/outward/completed">Completed</a></li>
        <li class="breadcrumb-item active" aria-current="page">DataTable</li>
      </ol>
    </nav>
  </div>
  <div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <h4 class="card-title">Pending Orders List</h4>
          <p class="card-description"> <button onclick="exportTableToCSV('pendingorders.csv')" class="btn btn-sm btn-dark">Export Data</button>
          </p>
          <table id="myTable" class="table table-bordered">
            <thead>
              <tr>
                <th>ID</th>
                <th>Party</th>
                <th>Quality</th>
                <th>Size</th>
                <th>Gauge</th>
                <th>Quantity</th>
                <th>Weight</th>
                <th>Created Date</th>
                <th>Updated Date</th>
              </tr>
            </thead>
            <tbody>
              @foreach($pendingOrders as $order)
              <tr>
                <td>{{ $order->id }}</td>
                <td>{{ $order->party->name }}</td>
                <td>{{ $order->product->quality }}</td>
                <td>{{ $order->product->size }}</td>
                <td>{{ $order->product->gauge }}</td>
                <td>{{ $order->remainingquantity }}</td>
                <td>{{ $order->remainingweight }}</td>
                <td><label class="badge badge-dark">{{ $order->created_at }}</label></td>
                <td><label class="badge badge-dark">{{ $order->updated_at }}</label></td>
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