@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Information: Billing management!
            @if (session('success'))
            <span class="text-success">{{ session('success') }}</span>
            @endif
            @if ($errors->any())
            <ul class="list-unstyled text-danger">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
            @endif
        </h3>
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
                    <h4 class="card-title">
                        Sorted Orders Bills
                        <button onclick="exportTableToCSV('billings.csv')" class="btn btn-sm btn-success">Export Data</button>
                    </h4>
                    <table id="" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Bill Date</th>
                                <th>Bill No.</th>
                                <th>Party</th>
                                <th>Orders</th>
                                <th>Status</th>
                                <th>Notes</th>
                                <th>Generate</th>
                                <th>orderCancelation</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bills as $bill)
                            <tr>
                                <td>{{ $bill->billing_date }}</td>
                                <td>{{ $bill->bill_no }}</td>
                                <td>{{ $bill->party->name }}</td>
                                <td>{{ $bill->orders }}</td>
                                <td>{{ $bill->status }}</td>
                                <td>
                                    <form action="{{ route('billings.notes') }}" method="POST" class="d-flex align-items-center">
                                        @method('PUT')
                                        @csrf
                                        <input type="hidden" name="billing_id" value="{{ $bill->id }}" required>
                                        <div class="input-group me-2" style="flex: 1;">
                                            <input type="text" class="form-control" name="notes" value="{{ old('notes', $bill->notes) }}" placeholder="Add notes..." required>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                    </form>
                                </td>
                                <td>
                                    <a href="{{ route('billings.memo', $bill->bill_no) }}" class="btn btn-sm btn-light" target="_blank">Display</a>
                                </td>

                                <td>
                                    <a href="{{ route('billing.cancel', $bill->id) }}" 
                                    onclick="return confirm('Are you sure you want to cancel this order?');"
                                    class="btn btn-sm btn-danger">Cancel</a>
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