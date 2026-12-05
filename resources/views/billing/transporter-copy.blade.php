<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dummy Bill {{ $billNo }}</title>
    @vite('resources/js/dispatch-documents.js')
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #e9ecef; color: #222; font: 15px/1.45 Arial, sans-serif; }
        .paper { width: min(760px, 100%); margin: 0 auto; padding: 32px; border: 1px solid #4f5c64; background: #fff; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; border-bottom: 2px solid #343f45; padding-bottom: 14px; }
        .brand { color: #246653; font-size: 25px; font-weight: 700; }
        h1 { margin: 0; font-size: 22px; text-align: right; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 20px; margin: 18px 0; }
        .meta strong { display: inline-block; min-width: 125px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #555; padding: 11px 8px; text-align: left; }
        th { background: #e4eee9; }
        td.number, th.number { text-align: right; }
        .totals { max-width: 420px; margin-left: auto; }
        .grand { font-size: 18px; font-weight: 700; background: #e4eee9; }
        .notice { margin-top: 20px; padding-top: 10px; border-top: 1px solid #b5bdc1; color: #49545a; }
        .document-actions { width: min(760px, 100%); margin: 14px auto; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .document-actions button, .document-actions a { border: 0; padding: 10px 14px; background: #246653; color: white; text-decoration: none; cursor: pointer; }
        .document-actions a { background: #343f45; }
        @media print { body { padding: 0; background: white; } .paper { width: 100%; } .document-actions { display: none; } }
        @media (max-width: 560px) { body { padding: 10px; } .paper { padding: 16px; } .header { flex-direction: column; } h1 { text-align: left; } .meta { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <main id="dispatch-document" class="paper" data-save-url="{{ route('billings.documents.store', ['bill_no' => $billNo, 'type' => 'transporter-copy']) }}">
        <header class="header"><div><div class="brand">KISAN</div><div>TRANSPORTER COPY</div></div><h1>Dummy Bill</h1></header>
        <section class="meta">
            <div><strong>Party</strong> {{ $party->name }}</div>
            <div><strong>Date</strong> {{ $billingDate->format('d/m/Y') }}</div>
            <div><strong>City</strong> {{ $party->city ?: '—' }}</div>
            <div><strong>Memo no.</strong> {{ $billNo }}</div>
            <div><strong>Freight paid by</strong> {{ $freightPaidBy === 'us' ? 'Us (door delivery)' : 'Party' }}</div>
            <div><strong>Copy preference</strong> {{ $transporterCopyRequested ? 'Requested' : 'Not requested' }}</div>
        </section>
        <table>
            <thead><tr><th>Summary</th><th class="number">Bags</th><th class="number">Weight kg</th><th class="number">Rate / kg</th><th class="number">Amount Rs</th></tr></thead>
            <tbody><tr><td>Goods as per memo {{ $billNo }}</td><td class="number">{{ $totalQuantity }}</td><td class="number">{{ number_format($totalWeight, 2) }}</td><td class="number">{{ number_format($averageRate, 2) }}</td><td class="number">{{ number_format($totalAmount, 2) }}</td></tr></tbody>
        </table>
        <table class="totals"><tbody>
            <tr><td>Amount</td><td class="number">Rs {{ number_format($totalAmount, 2) }}</td></tr>
            <tr><td>Tax</td><td class="number">Rs {{ number_format($taxAmount, 2) }}</td></tr>
            <tr class="grand"><td>Grand total</td><td class="number">Rs {{ number_format($grandTotal, 2) }}</td></tr>
        </tbody></table>
        <p class="notice">Product details are intentionally omitted from this transporter summary.</p>
    </main>
    <div class="document-actions">
        <button type="button" data-print-document>Print transporter copy</button>
        <button type="button" data-save-document>Save JPEG</button>
        <a href="#" data-download-link hidden>Download saved JPEG</a>
        <span data-document-status role="status" aria-live="polite"></span>
    </div>
</body>
</html>