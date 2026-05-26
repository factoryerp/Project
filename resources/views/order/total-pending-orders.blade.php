@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Information: Explore pending orders! </h3>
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
                    <h4 class="card-title">Summarized by Party <button onclick="exportTableToCSV('parties-pending-orders.csv')" class="btn btn-sm btn-success">Export Data</button></h4>
                    <!-- <p class="card-description"> 
                        <button onclick="exportTableToCSV('parties-pending-order.csv')" class="btn btn-sm btn-dark">Export Data</button>
                    </p> -->
                    <table id="myTable" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Party Name</th>
                                <th>Orders</th>
                                <th>Total Ordered Weights</th>
                                <th>Total Sold Weights</th>
                                <th>Total Remaining Weights</th>
                                <th>Total Sold Quantity</th>
                                <th>DaysAgo</th>
                                <!-- <th>Created At (Date - Time) UTC</th> -->
                                <th>ExploreData</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($parties as $party)
                            <tr>
                                <td>{{ $party->name }}</td>
                                <td>{{ $party->totalorders }}</td>
                                <td>{{ $party->orderWeights }}</td>
                                <td>{{ $party->soldweights }}</td>
                                <td>{{ $party->remainingweights }}</td>
                                <td>{{ $party->soldquantity }}</td>
                                <td>{{ $party->orders[0]->created_at->diffForHumans() }}</td>
                                <!-- <td>{{ $party->orders[0]->created_at }}</td> -->
                                <td>
                                    <form action="{{ route('explore_total.pending.orders') }}" method="GET">
                                        <input type="hidden" name="party_id" value="{{ $party['id'] }}">
                                        <button type="submit" class="btn btn-sm btn-light">Display</button>
                                    </form>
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