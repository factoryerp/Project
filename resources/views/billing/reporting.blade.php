@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">Success Billings Reporting!</h3>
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
                        Dispatched Items Reporting
                        <button onclick="printReceipt()" class="btn btn-sm btn-success float-end">Print</button>
                    </h4>

                    <form method="GET" action="{{ route('billing.report') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <label for="startDate">Start Date</label>
                                <input type="date" name="startDate" id="startDate" class="form-control" value="{{ request('startDate') }}">
                            </div>
                            <div class="col-md-3">
                                <label for="endDate">End Date</label>
                                <input type="date" name="endDate" id="endDate" class="form-control" value="{{ request('endDate') }}">
                            </div>
                            <div class="col-md-3">
                                <label for="party">Party</label>
                                <input type="text" name="party" id="party" class="form-control" placeholder="Enter Party Name" value="{{ request('party') }}">
                            </div>
                            <div class="col-md-3">
                                <label for="bill_no">Bill Number</label>
                                <input type="text" name="bill_no" id="bill_no" class="form-control" placeholder="Enter Bill Number" value="{{ request('bill_no') }}">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">Search</button>
                    </form>

                    {{-- Search Form --}}
                    <!-- <form method="GET" action="{{ route('billing.report') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-4">
                                <label for="billingDate">Billing Date</label>
                                <input type="date" name="billingDate" id="billingDate" class="form-control" value="{{ request('billingDate') }}">
                            </div>
                            <div class="col-md-4">
                                <label for="party">Party</label>
                                <input type="text" name="party" id="party" class="form-control" placeholder="Enter Party Name" value="{{ request('party') }}">
                            </div>
                            <div class="col-md-4">
                                <label for="bill_no">Bill Number</label>
                                <input type="text" name="bill_no" id="bill_no" class="form-control" placeholder="Enter Bill Number" value="{{ request('bill_no') }}">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">Search</button>
                    </form> -->

                    {{-- Billing Reports Table --}}
                    <div class="table-responsive">
                        <table id="myTable" class="print-content table table-bordered">
                            <thead>
                                <tr>
                                    <th>Bill Date</th>
                                    <th>Bill No.</th>
                                    <th>Party</th>
                                    <th>Quality</th>
                                    <th>Size</th>
                                    <th>Gauge</th>
                                    <th>Quantity</th>
                                    <th>Weight</th>
                                    <th>Unit Weight</th>
                                    <th>Rate / kg</th>
                                    <th>Amount</th>
                                    <th>Tax</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($bills as $bill)
                                <tr>
                                    <td>{{ $bill->billing_date }}</td>
                                    <td>{{ $bill->bill_no }}</td>
                                    <td>{{ $bill->party->name }}</td>
                                    <td>{{ $bill->quality }}</td>
                                    <td>{{ $bill->size }}</td>
                                    <td>{{ $bill->gauge }}</td>
                                    <td>{{ $bill->quantity }}</td>
                                    <td>{{ $bill->weight }}</td>
                                    <td>{{ is_array($bill->stock_weights) ? implode(', ', $bill->stock_weights) : $bill->stock_weights }}</td>
                                    <td>{{ number_format($bill->rate, 2) }}</td>
                                    <td>{{ number_format($bill->amount, 2) }}</td>
                                    <td>{{ number_format($bill->tax_amount, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="6" class="text-end">Grand Total</th>
                                    <th id="grand-total">{{ $bills->sum('quantity') }}</th>
                                    <th>{{ $bills->sum('weight') }}</th>
                                    <th></th>
                                    <th></th>
                                    <th>{{ number_format($bills->sum('amount'), 2) }}</th>
                                    <th>{{ number_format($bills->sum('tax_amount'), 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function printReceipt() {
        var content = document.querySelector('.print-content').outerHTML;
        var originalContents = document.body.innerHTML;

        document.body.innerHTML = content;
        window.print();

        document.body.innerHTML = originalContents;
    }
</script>

@endsection
