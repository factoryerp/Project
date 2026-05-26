@extends('layouts.purple.app')
@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Todays Inward Management</h3>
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
                    <h4 class="card-title">Add Quantity to Stock</h4>
                    <p class="card-description"> 
                        Get todays added product <a href="{{ route('todays.added') }}" class="btn btn-sm btn-light">from Database</a> 
                        <button onclick="exportTableToCSV('<?php echo 'TodaysAddedInward ' . date('d-M-Y'); ?>.csv')" class="btn btn-sm btn-dark fw-bold"> Download</button>
                    </p>
                    <form id="stockForm">
                        @csrf
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Select Product</label>
                                    <select name="product_id" class="js-example-basic-single" style="width:100%" required>
                                    <option>Select Product</option>
                                        @forelse($products as $product)
                                        <option value="{{$product->id}}">{{$product->quality}} {{$product->size}} {{$product->gauge }}</option>
                                        @empty
                                        <option>Please Add Qualities!</option>
                                        @endforelse
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Enter Weight</label>
                                    <input type="text" name="weight" value="30" class="form-control" required />
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Enter Quantity</label>
                                    <input type="number" name="quantity" value="1" min="1" class="form-control" required />
                                </div>
                            </div>

                            <div class="col-md-4 my-md-4">
                                <div class="form-group">
                                    <button type="submit" class="btn btn-gradient-danger fw-bold text-dark">Submit</button>
                                    <button type="reset" class="btn btn-gradient-danger fw-bold text-dark">Reset</button>
                                </div>
                            </div>

                        </div>
                    </form>

                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Quality</th>
                                <th>Size</th>
                                <th>Gauge</th>
                                <th>Quantity</th>
                                <th>Weight</th>
                                <th>unitWeights</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data will be injected here dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('stockForm').addEventListener('submit', async function(event) {
        event.preventDefault(); // Prevent the default form submission

        const submitButton = this.querySelector('button[type="submit"]');
        const resetButton = this.querySelector('button[type="reset"]');
        
        // Disable the submit and reset buttons to prevent multiple clicks
        submitButton.disabled = true;
        resetButton.disabled = true;
        submitButton.textContent = "Submitting..."; // Optional: change button text

        // Get form data
        const formData = new FormData(this);
        const quantity = parseInt(formData.get('quantity'));
        const weight = parseFloat(formData.get('weight'));
        const totalWeight = quantity * weight; // Calculate total weight

        // Create unit weights as a string with repeated values of the weight
        const unitWeights = Array(quantity).fill(weight).join(', ');

        try {
            // Use Fetch API to send data to the server
            const response = await fetch("{{ route('add.stock') }}", {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": document.querySelector('input[name="_token"]').value
                },
                body: formData
            });

            const data = await response.json(); // Get JSON response

            if (response.ok) {
                const table = document.querySelector('.table tbody');
                let rowExists = false;

                // Check if a row with matching quality, size, and gauge exists
                table.querySelectorAll('tr').forEach(row => {
                    const cells = row.querySelectorAll('td');
                    if (cells[0].textContent === data.quality &&
                        cells[1].textContent === data.size &&
                        cells[2].textContent === data.gauge) {

                        const rowIndex = Array.from(table.rows).indexOf(row); // Get row index

                        table.rows[rowIndex].cells[3].textContent = parseInt(table.rows[rowIndex].cells[3].textContent) + quantity;
                        table.rows[rowIndex].cells[4].textContent = parseInt(table.rows[rowIndex].cells[4].textContent) + totalWeight;
                        table.rows[rowIndex].cells[5].textContent = table.rows[rowIndex].cells[5].textContent + ', ' + unitWeights;

                        let alert = data.quality + ' ' + data.size + ' ' + data.gauge + ' Q:' + quantity + ' W: ' + totalWeight + ' added successfully!';
                        window.alert(alert);

                        rowExists = true;
                    }
                });

                if (!rowExists) {
                    // Add new row to the table
                    const newRow = `<tr>
                    <td>${data.quality}</td>
                    <td>${data.size}</td>
                    <td>${data.gauge}</td>
                    <td>${quantity}</td>
                    <td>${totalWeight}</td>
                    <td class="text-wrap">${unitWeights}</td>
                </tr>`;
                    table.insertAdjacentHTML('beforeend', newRow);

                    let alert = data.quality + ' ' + data.size + ' ' + data.gauge + ' Q:' + quantity + ' W: ' + totalWeight + ' added successfully!';
                    window.alert(alert);
                }
            } else {
                console.error("Failed to submit data", data);
            }

        } catch (error) {
            console.error("Error submitting form", error);

        } finally {
            // Re-enable the submit and reset buttons after response is received
            submitButton.disabled = false;
            resetButton.disabled = false;
            submitButton.textContent = "Submit"; // Reset button text back to original
        }
    });
</script>

@endsection