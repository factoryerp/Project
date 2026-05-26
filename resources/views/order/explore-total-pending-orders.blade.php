@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Information: Checkout pending orders! </h3>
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
                <div class="card-body overflow-auto">
                    <h4 class="card-title">{{ $partyOrders[0]->party->name }} Orders List 
                        <button onclick="exportTableToCSV('parties-pending-orders.csv')" class="btn btn-sm btn-success">Export Data</button>
                    </h4>

                    <form action="{{ route('place.orders.bulk') }}" method="post" onsubmit="disableSubmitButtonUntilLoad()">
                        @method('PUT')
                        @csrf
                        <table id="myTable" class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Quality</th>
                                    <th>Weight in KG</th>
                                    <th>Sold in KG</th>
                                    <th>Sold Quantity</th>
                                    <th>Left in KG</th>
                                    <th>KG in Stock</th>
                                    <th>Select Weights</th>
                                    <th>wCalc</th>
                                    <th>Q</th>
                                    <th>Status</th>
                                    <th>Since</th>
                                    <th>Notes</th>
                                    <th>Edit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($partyOrders as $order)
                                <tr>
                                    <td>{{ $order->id }}</td>
                                    <td>{{ $order->product->quality }} {{ $order->product->size }} {{ $order->product->gauge }}</td>
                                    <td>{{ $order->weight }}</td>
                                    <td>{{ $order->soldweight }}</td>
                                    <td class="text-wrap">{{ $order->soldquantity }} ➡ {{ is_array($order->soldedstock_weights) ? implode(', ', $order->soldedstock_weights) : $order->soldedstock_weights }}</td>
                                    <td>{{ $order->remainingweight }}</td>
                                    <td>{{ $order->stockWeight }}</td>
                                    <td>
                                        <!-- Hidden input for order ID -->
                                        <input type="hidden" name="orders[{{ $loop->index }}][id]" value="{{ $order->id }}" />
                                        <!-- Select for weight IDs -->
                                        <select onchange="calculateTotalWeight(this)" name="orders[{{ $loop->index }}][weight_ids][]" class="js-example-basic-multiple" multiple="multiple" style="width:100%">
                                            @foreach($order->product->stocks as $stock)
                                            <option value="{{ $stock->id }}">{{ $stock->weight }} KG</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="total-weight-cell">0 KG</td>
                                    <td class="total-quantity-cell">0</td>
                                    <td>
                                        <label class="text-capitalize text-dark fw-bold badge {{ $order->status === 'pending' ? 'badge-danger' : ($order->status === 'inprogress' ? 'badge-warning' : 'badge-success') }}">
                                            {{ $order->status }}
                                        </label>
                                    </td>
                                    <td>{{ $order->created_at->diffForHumans() }}</td>
                                    <td>{{ $order->notes }}</td>
                                    <td><a href="/edit/order/{{ $order->id }}">Edit</a></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button id="submitBtn" type="submit" class="btn btn-sm btn-primary">Submit All Orders</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    function calculateTotalWeight(selectElement) {
    const selectedOptions = Array.from(selectElement.selectedOptions);
    const totalWeight = selectedOptions.reduce((total, option) => total + parseFloat(option.innerText), 0);
    const weightCell = selectElement.closest('tr').querySelector('.total-weight-cell');
    weightCell.innerText = totalWeight + ' KG'; // Adjust to the relevant column class or ID

    const quantityCell = selectElement.closest('tr').querySelector('.total-quantity-cell');
    quantityCell.innerText = selectedOptions.length + ' Quantity'; // Adjust to the relevant column class or ID
}

// Attach the event listener to all select elements
document.querySelectorAll('select[name*="weight_ids"]').forEach(select => {
    select.addEventListener('change', () => calculateTotalWeight(select));
});


  // Disable the submit button and change its text on form submission
  function disableSubmitButtonUntilLoad() {
        const submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true;
        submitButton.innerText = 'Processing...';
    }

    window.addEventListener('pageshow', function(event) {
        const submitButton = document.getElementById('submitBtn');
        if (event.persisted) {  // Check if the page is loaded from cache
            submitButton.disabled = false;
            submitButton.innerText = 'Submit All Orders';
        }
    });

</script>
@endsection
