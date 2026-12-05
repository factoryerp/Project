@extends('layouts.purple.app')
@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Information: 🖐 Create new orders! </h3>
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
                    <h4 class="card-title">Create new order!</h4>
                    <p class="card-description">Fill data to raise order</p>

                    <form id="orderForm">
                        @csrf
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <select name="product_id" class="js-example-basic-single" style="width:100%" required>
                                        <option value="" selected disabled>Select Product</option>
                                        @forelse($products as $product)
                                            <option value="{{$product->id}}" data-size="{{ $product->size }}" data-gauge="{{ $product->gauge }}">{{$product->quality}} {{$product->size}} {{$product->gauge }}</option>
                                        @empty
                                            <option>Please Add Qualities!</option>
                                        @endforelse
                                    </select>
                                    @error('product_id')
                                        <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <input inputmode="decimal" name="weight" type="number" step="0.01" min="0.01" placeholder="Weight in kg" class="form-control" required />
                                    @error('weight')<span>{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <select name="party_id" class="js-example-basic-single" style="width:100%" required>
                                            <option value="" selected disabled>Select Party</option>
                                        @foreach($parties as $party)
                                            <option value="{{ $party->id }}" data-size-adjustments="{{ json_encode($party->size_rate_adjustments ?? []) }}" data-gauge-adjustments="{{ json_encode($party->gauge_rate_adjustments ?? []) }}" {{ old('party_id') == $party->id ? 'selected' : '' }}>{{ $party->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('party_id')
                                        <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="form-group">
                                    <input type="number" name="basic_rate" min="0" step="0.01" placeholder="Base rate / kg" class="form-control" required />
                                    @error('basic_rate')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <input type="number" name="tax_percent" min="0" max="100" step="0.01" value="0" placeholder="Tax %" class="form-control" />
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <input type="text" name="notes" placeholder="Notes if applicable" class="form-control" maxlength="500" />
                                    @error('notes')<span>{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="col-md-10"><p id="ratePreview" class="text-muted" aria-live="polite">Select a party and product to preview the final rate.</p></div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <button type="submit" class="btn btn-md btn-gradient-primary">Save order</button>
                                </div>
                            </div>
                        </div>
                    </form>

                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Party</th>
                                <th>Product</th>
                                <th>Ordered kg</th>
                                <th>Final rate / kg</th>
                                <th>Order Date
                                    <button onclick="exportTableToCSV('OrderCreated '+new Date().toDateString())" class="btn btn-sm btn-light text-dark">Download</button>
                                </th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentOrders as $order)
                                <tr>
                                    <td>{{ $order->party->name }}</td>
                                    <td>{{ $order->product->quality }} {{ $order->product->size }} {{ $order->product->gauge }}</td>
                                    <td>{{ number_format($order->weight, 2) }}</td>
                                    <td>{{ number_format($order->final_rate, 2) }}</td>
                                    <td>{{ $order->created_at->format('d/m/Y') }}</td>
                                    <td>{{ $order->notes }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const orderForm = document.getElementById('orderForm');
    const productSelect = orderForm.querySelector('[name="product_id"]');
    const partySelect = orderForm.querySelector('[name="party_id"]');
    const rateInput = orderForm.querySelector('[name="basic_rate"]');
    const ratePreview = document.getElementById('ratePreview');

    function normalizeRateKey(value) {
        const normalized = value.trim().replaceAll('½', '.5').replaceAll('¼', '.25').replaceAll('¾', '.75');
        return Number.isNaN(Number(normalized)) ? normalized.toLowerCase() : String(Number(normalized));
    }

    function findAdjustment(adjustments, key, matchLeadingDimension = false) {
        const normalizedKey = normalizeRateKey(key);
        const entries = Object.entries(adjustments);
        const exactMatch = entries.find(([configuredKey]) => normalizeRateKey(configuredKey) === normalizedKey);
        if (exactMatch) return Number(exactMatch[1]);

        if (matchLeadingDimension) {
            const leadingDimension = key.trim().split(/\s*(?:\*|x|×)\s*/i)[0];
            const dimensionMatch = entries.find(([configuredKey]) => normalizeRateKey(configuredKey) === normalizeRateKey(leadingDimension));
            if (dimensionMatch) return Number(dimensionMatch[1]);
        }

        return 0;
    }

    function updateRatePreview() {
        const partyOption = partySelect.selectedOptions[0];
        const productOption = productSelect.selectedOptions[0];
        if (!partyOption?.value || !productOption?.value || rateInput.value === '') {
            ratePreview.textContent = 'Select a party, product, and base rate to preview the final rate.';
            return;
        }

        const sizeAdjustment = findAdjustment(JSON.parse(partyOption.dataset.sizeAdjustments || '{}'), productOption.dataset.size || '', true);
        const gaugeAdjustment = findAdjustment(JSON.parse(partyOption.dataset.gaugeAdjustments || '{}'), productOption.dataset.gauge || '');
        const baseRate = Number(rateInput.value);
        ratePreview.textContent = `Rate: Rs ${baseRate.toFixed(2)} base + Rs ${sizeAdjustment.toFixed(2)} size + Rs ${gaugeAdjustment.toFixed(2)} gauge = Rs ${(baseRate + sizeAdjustment + gaugeAdjustment).toFixed(2)} per kg`;
    }

    productSelect.addEventListener('change', updateRatePreview);
    partySelect.addEventListener('change', updateRatePreview);
    rateInput.addEventListener('input', updateRatePreview);

    orderForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        const formData = new FormData(this);
        const submitButton = this.querySelector('button[type="submit"]');
        submitButton.disabled = true;

        try {
            const response = await fetch('{{ route('store.order') }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': orderForm.querySelector('input[name="_token"]').value,
                },
                body: formData,
            });

            const result = await response.json();

            if (response.ok) {
                alert(result.message);
                const newRow = document.createElement('tr');
                const cells = [
                    result.order.party.name,
                    `${result.order.product.quality} ${result.order.product.size} ${result.order.product.gauge}`,
                    Number(result.order.weight).toFixed(2),
                    Number(result.order.final_rate).toFixed(2),
                    new Intl.DateTimeFormat('en-GB').format(new Date(result.order.created_at)),
                    result.order.notes || '',
                ];
                cells.forEach((value) => {
                    const cell = document.createElement('td');
                    cell.textContent = value;
                    newRow.appendChild(cell);
                });

                document.querySelector('.table tbody').appendChild(newRow);
                document.querySelector('input[name="weight"]').value = '';
                document.querySelector('input[name="notes"]').value = '';
            } else {
                alert(Object.values(result.errors || {}).flat().join('\n') || result.message || 'Failed to create order');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('An error occurred while saving the order. Please try again.');
        } finally {
            submitButton.disabled = false;
        }
    });

    updateRatePreview();
</script>

@endsection
