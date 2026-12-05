<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>KISAN Estimate {{ $billNo }}</title>
    @vite('resources/js/dispatch-documents.js')
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #e8ebee; color: #24292f; font: 15px/1.45 Georgia, 'Times New Roman', serif; }
        .paper { width: min(860px, 100%); margin: 0 auto; padding: 34px; background: #fff6f8; border: 2px solid #d88da2; }
        .masthead { display: flex; justify-content: space-between; gap: 24px; align-items: flex-start; border-bottom: 2px solid #d88da2; padding-bottom: 16px; }
        .brand { color: #8e304d; font: 700 28px/1.1 Georgia, serif; }
        .kind { margin-top: 5px; color: #8e304d; font: 700 12px/1.2 Arial, sans-serif; letter-spacing: 1px; }
        h1 { margin: 0; color: #8e304d; font-size: 24px; text-align: right; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px; margin: 20px 0; }
        .meta strong { display: inline-block; min-width: 115px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 9px 8px; border: 1px solid #cb9aa7; text-align: left; }
        th { background: #f1d5dd; color: #572333; }
        td.number, th.number { text-align: right; white-space: nowrap; }
        tfoot th { background: #f7e6eb; }
        .totals { width: min(360px, 100%); margin: 16px 0 0 auto; }
        .totals td:last-child { text-align: right; }
        .grand { color: #7a2841; font-weight: 700; font-size: 18px; }
        .footnote { margin-top: 24px; border-top: 1px solid #d88da2; padding-top: 12px; color: #5d4a4f; }
        .document-actions { width: min(860px, 100%); margin: 14px auto; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; font: 14px Arial, sans-serif; }
        .document-actions button, .document-actions a { border: 0; padding: 10px 14px; background: #8e304d; color: white; text-decoration: none; cursor: pointer; }
        .document-actions a { background: #356b56; }
        @media print { body { padding: 0; background: white; } .paper { width: 100%; border: 2px solid #d88da2; } .document-actions { display: none; } }
        @media (max-width: 600px) { body { padding: 10px; } .paper { padding: 16px; } .masthead { flex-direction: column; } h1 { text-align: left; } .meta { grid-template-columns: 1fr; } table { font-size: 12px; } th, td { padding: 6px 4px; white-space: normal; } }
    </style>
</head>
<body>
    <main id="dispatch-document" class="paper" data-save-url="{{ route('billings.documents.store', ['bill_no' => $billNo, 'type' => 'estimate']) }}">
        <header class="masthead">
            <div><div class="brand">KISAN</div><div class="kind">DETAILED ESTIMATE</div></div>
            <h1>Estimate / Quotation</h1>
        </header>
        <section class="meta">
            <div><strong>Party</strong> {{ $party->name }}</div>
            <div><strong>Date</strong> {{ $billingDate->format('d/m/Y') }}</div>
            <div><strong>City</strong> {{ $party->city ?: '—' }}</div>
            <div><strong>Memo no.</strong> {{ $billNo }}</div>
            <div><strong>Mobile</strong> {{ $party->contact }}</div>
            <div><strong>Freight</strong> {{ $freightPaidBy === 'us' ? 'Paid by us (door delivery)' : 'Paid by party' }}</div>
        </section>
        <table>
            <thead><tr><th>#</th><th>Product</th><th class="number">Bags</th><th class="number">Weight kg</th><th class="number">Rate / kg</th><th class="number">Amount Rs</th></tr></thead>
            <tbody>
                @foreach($bills as $bill)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $bill->quality }} / {{ $bill->size }} / {{ $bill->gauge }}</td>
                        <td class="number">{{ $bill->quantity }}</td>
                        <td class="number">{{ number_format($bill->weight, 2) }}</td>
                        <td class="number">{{ number_format($bill->rate, 2) }}</td>
                        <td class="number">{{ number_format($bill->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <table class="totals">
            <tbody>
                <tr><td>Total bags</td><td>{{ $totalQuantity }}</td></tr>
                <tr><td>Total weight</td><td>{{ number_format($totalWeight, 2) }} kg</td></tr>
                <tr><td>Subtotal</td><td>Rs {{ number_format($totalAmount, 2) }}</td></tr>
                <tr><td>Tax</td><td>Rs {{ number_format($taxAmount, 2) }}</td></tr>
                <tr class="grand"><td>Grand total</td><td>Rs {{ number_format($grandTotal, 2) }}</td></tr>
            </tbody>
        </table>
        <p class="footnote">Transporter copy preference: {{ $transporterCopyRequested ? 'Requested' : 'Not requested' }}</p>
    </main>
    <div class="document-actions">
        <button type="button" data-print-document>Print estimate</button>
        <button type="button" data-save-document>Save JPEG</button>
        <a href="#" data-download-link hidden>Download saved JPEG</a>
        <span data-document-status role="status" aria-live="polite"></span>
    </div>
</body>
</html>