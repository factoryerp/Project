@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
  <div class="page-header">
    <h3 class="page-title">  Summarized by parties 📋 </h3>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">Dashboard</a></li>
        <li class="breadcrumb-item active" aria-current="page">DataTable</li>
      </ol>
    </nav>
  </div>
  <div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <h4 class="card-title"><button onclick="exportTableToCSV('totalSold.csv')" class="btn btn-sm btn-gradient-danger">Export Data</button> Solded quantities summarized  by party</h4>
          <!-- <p class="card-description"> <button onclick="exportTableToCSV('totalSold.csv')" class="btn btn-sm btn-dark">Export Data</button>
          </p> -->
          <table id="myTable" class="table table-bordered">
            <thead>
              <tr>
                <th>Party Name</th>
                <th>Order Quantity</th>
                <th>Order Weight</th>
                <th>Sold Quantity</th>  
                <th>Sold Weight</th>  
                <th>Pending Quantity</th>  
                <th>Pending Weight</th>  
              </tr>
            </thead>
            <tbody>
              @foreach($parties as $party)
              <tr>
                <td>{{ $party->name }}</td>
                <td>{{ $party->orderQuantity }}</td>
                <td>{{ $party->orderWeight }} </td>
                <td>{{ $party->soldQuantity }}</td>
                <td>{{ $party->soldWeight }}</td>
                <td>{{ $party->remainingQuantity }}</td>
                <td>{{ $party->remainingWeight }}</td>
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