<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>डिलिव्हरी मेमो</title>
    <link href="https://fonts.googleapis.com/css2?family=Khand:wght@400&display=swap" rel="stylesheet"> <!-- Add this line -->
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Khand', sans-serif;
            /* Use Khand font */
            background-color: #f8f9fa;
            /* Light background for better contrast */
            color: #333;
            /* Dark text for readability */
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 20px;
        }

        .container {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .memo {
            border: 2px solid #000;
            /* Black border for memos */
            width: 10cm;
            /* Fixed width */
            height: auto;
            /* Allow height to adjust based on content */
            padding: 15px;
            /* Padding inside the memo */
            overflow: hidden;
            /* Prevent overflow */
            background-color: #fff;
            /* White background for memos */
        }

        .header {
            text-align: center;
            margin-bottom: 10px;
            font-weight: bold;
            font-size: 1em;
            /* Increased font size */
            color: black;
            /* Black color for header */
        }

        .content {
            font-size: 0.9em;
        }

        .item-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            page-break-inside: auto;
            /* Allow page break inside */
        }

        .item-table th,
        .item-table td {
            border: 1px solid #000;
            /* Black borders for table */
            text-align: center;
            padding: 5px 0;
            /* Only vertical padding */
        }

        .item-table th {
            background-color: #e9ecef;
            /* Light gray background for headers */
            font-weight: bold;
            /* Bold font for headers */
        }

        .item-table td {
            padding-top: 0;
            /* No padding on top */
            padding-bottom: 0;
            /* No padding on bottom */
        }

        /* Add a serial number column */
        .item-table th:nth-child(1),
        .item-table td:nth-child(1) {
            width: 10%;
            /* Set width for Sr. No. */
        }

        /* Print Styles */
        @media print {
            body {
                display: flex;
                flex-direction: row;
                justify-content: center;
                margin: 0;
                width: auto;
                /* Let width adjust to content */
            }

            .container {
                display: flex;
                flex-direction: row;
                /* Keep memos side by side */
            }

            .memo {
                height: auto;
                /* Allow height to adjust for printing */
                width: 10cm;
                /* Maintain width for printing */
                page-break-after: always;
                /* Start each pair on a new page */
            }

            .print-button {
                display: none;
                /* Hide print button during printing */
            }
        }

        .signatures {
            margin-top: 20px;
            /* Space above signatures */
            display: flex;
            /* Use flex to align items */
            justify-content: space-between;
            /* Space out items */
            font-size: 0.9em;
            /* Slightly smaller font for signatures */
        }

        .signature-line {
            border-top: 1px solid #000;
            /* Line for signature */
            width: 40%;
            /* Width of the signature line */
            margin-top: 5px;
            /* Space above the line */
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Original Memo -->
        <div class="memo">
            <div class="header">डिलिव्हरी मेमो {{ $billsWithTotalWeight[0]->bill_no ?? 'N/A' }} - मूळ</div>
            <div class="content">
                <p><strong>तारीख:</strong> {{ \Carbon\Carbon::parse($billsWithTotalWeight[0]->billing_date ?? now())->format('d-m-Y') }}</p>
                <p><strong>पठवणारा:</strong> श्री स्वामी समर्थ प्लास्टिक</p>
                <p><strong>प्राप्तकर्ता:</strong> {{ $billsWithTotalWeight[0]->party->name }}</p>
                <p><strong>परिवहन:</strong> {{ $billsWithTotalWeight[0]->notes }}</p>
                <table class="item-table">
                    <tr>
                        <th>क्रमांक</th>
                        <th>आयटम</th>
                        <th>संख्या</th>
                        <th>वजन</th>
                    </tr>
                    @foreach ($billsWithTotalWeight as $bill)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td style="text-align: left; word-wrap: break-word;">{{ $bill->quality }} ({{ $bill->size }}) {{ implode(', ', $bill->stock_weights) }}</td>
                        <td>{{ $bill->quantity }}</td>
                        <td>{{ $bill->weight }}</td>
                    </tr>
                    @endforeach
                    <tr>
                        <td></td>
                        <td>एकूण</td>
                        <td>{{ $billsWithTotalWeight->sum('quantity') }}</td>
                        <td>{{ $billsWithTotalWeight->sum('weight') }}</td>
                    </tr>
                </table>
                <br>
                <p><strong>नोट्स:</strong> वरील प्रमाणे माल सुस्थितीत मिळाला तक्रार नाही</p>

                <!-- Signatures -->
                <div class="signatures">
                    <div>
                        <p class="signature-line"></p>
                        <p>माल घेणाऱ्याची सही</p>
                    </div>
                    <div>
                        <p class="signature-line"></p>
                        <p>माल देणाऱ्याची सही</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Duplicate Memo -->
        <div class="memo">
            <div class="header">डिलिव्हरी मेमो {{ $billsWithTotalWeight[0]->bill_no ?? 'N/A' }} - डुप्लिकेट</div>
            <div class="content">
                <p><strong>तारीख:</strong> {{ \Carbon\Carbon::parse($billsWithTotalWeight[0]->billing_date ?? now())->format('d-m-Y') }}</p>
                <p><strong>प्राप्तकर्ता:</strong> {{ $billsWithTotalWeight[0]->party->name }}</p>
                <p><strong>परिवहन:</strong> {{ $billsWithTotalWeight[0]->notes }}</p>
                <table class="item-table">
                    <tr>
                        <th>क्रमांक</th>
                        <th>आयटम</th>
                        <th>संख्या</th>
                        <th>वजन</th>
                    </tr>
                    @foreach ($billsWithTotalWeight as $bill)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td style="text-align: left; word-wrap: break-word;">{{ $bill->quality }} ({{ $bill->size }}) {{ implode(', ', $bill->stock_weights) }}</td>
                        <td>{{ $bill->quantity }}</td>
                        <td>{{ $bill->weight }}</td>
                    </tr>
                    @endforeach
                    <tr>
                        <td></td>
                        <td>एकूण</td>
                        <td>{{ $billsWithTotalWeight->sum('quantity') }}</td>
                        <td>{{ $billsWithTotalWeight->sum('weight') }}</td>
                    </tr>
                </table>
                <br>
                <p><strong>नोट्स:</strong> वरील प्रमाणे माल सुस्थितीत मिळाला तक्रार नाही</p>

                <!-- Signatures -->
                <div class="signatures">
                    <div>
                        <p class="signature-line"></p>
                        <p>माल घेणाऱ्याची सही</p>
                    </div>
                    <div>
                        <p class="signature-line"></p>
                        <p>माल देणाऱ्याची सही</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Duplicate Memo -->
        <div class="memo">
            <div class="header">डिलिव्हरी मेमो {{ $billsWithTotalWeight[0]->bill_no ?? 'N/A' }} - डुप्लिकेट</div>
            <div class="content">
                <p><strong>तारीख:</strong> {{ \Carbon\Carbon::parse($billsWithTotalWeight[0]->billing_date ?? now())->format('d-m-Y') }}</p>
                <p><strong>प्राप्तकर्ता:</strong> {{ $billsWithTotalWeight[0]->party->name }}</p>
                <p><strong>परिवहन:</strong> {{ $billsWithTotalWeight[0]->notes }}</p>
                <table class="item-table">
                    <tr>
                        <th>क्रमांक</th>
                        <th>आयटम</th>
                        <th>संख्या</th>
                        <th>वजन</th>
                    </tr>
                    @foreach ($billsWithTotalWeight as $bill)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td style="text-align: left; word-wrap: break-word;">{{ $bill->quality }} ({{ $bill->size }}) {{ implode(', ', $bill->stock_weights) }}</td>
                        <td>{{ $bill->quantity }}</td>
                        <td>{{ $bill->weight }}</td>
                    </tr>
                    @endforeach
                    <tr>
                        <td></td>
                        <td>एकूण</td>
                        <td>{{ $billsWithTotalWeight->sum('quantity') }}</td>
                        <td>{{ $billsWithTotalWeight->sum('weight') }}</td>
                    </tr>
                </table>
                <br>
                <p><strong>नोट्स:</strong> वरील प्रमाणे माल सुस्थितीत मिळाला तक्रार नाही</p>

                <!-- Signatures -->
                <div class="signatures">
                    <div>
                        <p class="signature-line"></p>
                        <p>माल घेणाऱ्याची सही</p>
                    </div>
                    <div>
                        <p class="signature-line"></p>
                        <p>माल देणाऱ्याची सही</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="screen-actions print-button">
        <h2>Dispatch documents</h2>
        <a href="{{ route('billings.estimate', $billsWithTotalWeight[0]->bill_no) }}" target="_blank">Open detailed estimate</a>
        <a href="{{ route('billings.transporter-copy', $billsWithTotalWeight[0]->bill_no) }}" target="_blank">Open transporter copy</a>
        <button id="printButton" type="button">Print delivery memo</button>
        <h3>Cancel a billed item</h3>
        @foreach($billsWithTotalWeight as $bill)
            <form action="{{ route('billing.cancel', $bill->id) }}" method="POST" onsubmit="return confirm('Cancel this billed item and return its bags to stock?');">
                @csrf
                <span>{{ $bill->quality }} / {{ $bill->size }} / {{ $bill->gauge }} · {{ $bill->quantity }} bags · {{ number_format($bill->weight, 2) }} kg</span>
                <button type="submit">Cancel item</button>
            </form>
        @endforeach
    </section>
    <script>
    async function updateToDispatched() {
        const bill_no = {{ $billsWithTotalWeight[0]->bill_no ?? 'null' }};
        if (!bill_no) {
            alert('Bill number is not available.');
            return;
        }

        try {
            const response = await fetch(`/api/billings/${bill_no}/complete-all`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    status: 'completed'
                }),
            });

            if (!response.ok) {
                throw new Error('Failed to update billing status');
            }

            // The alert now moved to the event listener.
        } catch (error) {
            console.error('Error:', error);
            alert('Failed to update billing status. Please try again.');
        }
    }

    document.getElementById('printButton').addEventListener('click', async function() {
        await updateToDispatched(); // Call the function
        alert('Billing status updated successfully.'); // Alert the user
        window.print(); // Then print the document
    });
</script>
<style>
    .screen-actions { max-width: 760px; margin: 20px auto; padding: 16px; background: #fff; border: 1px solid #adb5bd; font: 14px Arial, sans-serif; }
    .screen-actions a, .screen-actions button { display: inline-block; margin: 4px; padding: 8px 12px; border: 0; background: #315a70; color: #fff; text-decoration: none; cursor: pointer; }
    .screen-actions form { display: flex; justify-content: space-between; align-items: center; gap: 12px; border-top: 1px solid #ddd; padding: 8px 0; }
    @media print { .screen-actions { display: none; } }
</style>

</body>

</html>