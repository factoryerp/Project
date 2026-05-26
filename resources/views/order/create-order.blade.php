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
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <select name="product_id" class="js-example-basic-single" style="width:100%" required>
                                        <option>Select Product</option>
                                        @forelse($products as $product)
                                            <option value="{{$product->id}}">{{$product->quality}} {{$product->size}} {{$product->gauge }}</option>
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
                                    <input inputmode="decimal" name="weight" pattern="[0-9]*[.,]?[0-9]*" type="float" min="1" placeholder="Enter weight in KG" class="form-control" required />
                                    @error('weight')<span>{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <select name="party_id" class="js-example-basic-single" style="width:100%" required>
                                        <option value="">Select Party</option>
                                        @foreach($parties as $party)
                                            <option value="{{ $party->id }}" {{ old('party_id') == $party->id ? 'selected' : '' }}>{{ $party->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('party_id')
                                        <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <input type="text" name="notes" placeholder="Notes if applicable" class="form-control" />
                                    @error('notes')<span>{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <input type="submit" value="Submit" class="btn btn-md btn-gradient-primary" />
                                </div>
                            </div>
                        </div>
                    </form>

                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Party Name</th>
                                <th>Quality Detail</th>
                                <th>Weight</th>
                                <th>Order Date
                                    <button onclick="exportTableToCSV('OrderCreated '+new Date().toDateString())" class="btn btn-sm btn-light text-dark">Download</button>
                                </th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('orderForm').addEventListener('submit', async function (event) {
        event.preventDefault();

        const formData = new FormData(this);
        const submitButton = this.querySelector('input[type="submit"]');
        submitButton.disabled = true;

        try {
            const response = await fetch('{{ route('store.order') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                },
                body: formData,
            });

            let result;

            try {
                result = await response.json();
            } catch (error) {
                throw new Error("Invalid JSON response");
            }

            if (response.ok) {
                alert(result.message);

                const newRow = document.createElement('tr');
                newRow.innerHTML = `
                    <td>${document.querySelector(`[name="party_id"] option[value="${result.order.party_id}"]`).textContent}</td>
                    <td>${document.querySelector(`[name="product_id"] option[value="${result.order.product_id}"]`).textContent}</td>
                    <td>${result.order.weight}</td>
                    <td>${new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(new Date())}</td>
                    <td>${result.order.notes || ''}</td>
                `;

                document.querySelector('.table tbody').appendChild(newRow);

                // document.getElementById('orderForm').reset();
                document.querySelector('input[name="weight"]').value = '';
                document.querySelector('input[name="notes"]').value = '';
            } else {
                alert(result.message || 'Failed to create order');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
        } finally {
            submitButton.disabled = false;
        }
    });
</script>

@endsection
