@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Information: Explore Selected Product Stock! </h3>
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
                    <p class="card-description">
                        <button onclick="exportTableToCSV('{{ optional($products[0]->product ?? null)->quality ?? 'DefaultQuality' }}-<?php echo 'AllStock ' . date('d-M-Y'); ?>.csv')" class="btn btn-sm btn-light">Export Data</button>
                        <a href="{{ url()->previous() }}" class="btn btn-sm btn-dark">Go Back 🔙</a>
                    </p>
                    <table id="myTable" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Quality</th>
                                <th>Size</th>
                                <th>Gauge</th>
                                <th>Weight</th>
                                <th>Created At</th>
                                <th>Eliminate</th>
                                <th>Date of Creation</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($products as $inward)
                                <tr>
                                    <td>{{ $inward->product->quality }}</td>
                                    <td>{{ $inward->product->size }}</td>
                                    <td>{{ $inward->product->gauge }}</td>
                                    <td>{{ $inward->weight }}</td>
                                    <td>{{ $inward->created_at->diffForHumans() }}</td>
                                    <td>
                                        <form action="{{ route('delete.stock', $inward->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light">Delete</button>
                                        </form>    
                                    </td>
                                    <td><label class="badge badge-light text-dark fw-bold">{{ $inward->created_at->format('d-m-Y H:i') }}</label></td>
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
