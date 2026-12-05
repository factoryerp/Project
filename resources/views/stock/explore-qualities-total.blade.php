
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
                    <h4 class="card-title">{{ $qualityBySize->first()['quality'] ?? request('quality') }} quality available stock by size</h4>
                    <p class="card-description"> 
                        <button onclick="exportTableToCSV('{{ request('quality') }}-size-totals-{{ date('d-M-Y') }}.csv')" class="btn btn-sm btn-dark">Export Data</button>
                        <a href="{{ url()->previous() }}" class="btn btn-sm btn-dark">Go Back 🔙</a>
                    </p>
                    <table id="myTable" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Quality</th>
                                <th>Size</th>
                                <th>Quantity</th>
                                <th>Weight</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($qualityBySize as $data)
                            <tr>
                                <td>{{ $data['quality'] }}</td>
                                <td>{{ $data['size'] }}</td>
                                <td>{{ $data['quantity'] }}</td>
                                <td>{{ $data['weight'] }}</td>
                            </tr>
                            @endforeach
                            @if($qualityBySize->isEmpty())
                                <tr><td colspan="4">No products found for this quality.</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection