@extends('layouts.purple.app')
@section('content')
<div class="content-wrapper">
  <div class="page-header">
    <h3 class="page-title"> Information: Lists of qualities quantities required! </h3>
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
          <h4 class="card-title">Needed for Production</h4>
          <p class="card-description">
          <button onclick="exportTableToCSV('forProduction-{{ date('d-M-Y') }}.csv')" class="btn btn-gradient-dark btn-sm">Export Data</button>
              
          </p>
          <table id="myTable" class="table table-bordered">
            <thead>
              <tr>
                <th>Quality</th>
                <th>size</th>
                <th>Guage</th>
                <th>Production kg</th>
              </tr>
            </thead>
            <tbody>
              @foreach($availableStock as $product)
              <tr>
                <td>{{ $product['quality'] }}</td>
                <td>{{ $product['size'] }}</td>
                <td>{{ $product['gauge'] }}</td>
                <td>{{ $product['production'] }}</td>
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