@php
    $toRows = static fn ($values) => collect($values)->map(function ($amount, $key) {
        return is_array($amount) ? $amount : ['key' => $key, 'amount' => $amount];
    })->values();
    $sizeRows = $toRows($sizeRateAdjustments ?? []);
    $gaugeRows = $toRows($gaugeRateAdjustments ?? []);
    $sizeRows = $sizeRows->isEmpty() ? collect([['key' => '', 'amount' => '']]) : $sizeRows;
    $gaugeRows = $gaugeRows->isEmpty() ? collect([['key' => '', 'amount' => '']]) : $gaugeRows;
@endphp

<div class="row">
    <div class="col-md-6">
        <h5>Size rate adjustments (Rs/kg)</h5>
        <p class="text-muted">Default examples: 2.5 = 25, 3 = 16, 4 = 12.</p>
        <div data-rate-rows="size_rate_adjustments">
            @foreach($sizeRows as $index => $row)
                <div class="row mb-2" data-adjustment-row>
                    <div class="col-6"><input class="form-control" name="size_rate_adjustments[{{ $index }}][key]" value="{{ $row['key'] ?? '' }}" placeholder="Size" aria-label="Size"></div>
                    <div class="col-6"><input class="form-control" type="number" step="0.01" name="size_rate_adjustments[{{ $index }}][amount]" value="{{ $row['amount'] ?? '' }}" placeholder="Rs/kg adjustment" aria-label="Size rate adjustment"></div>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-light" data-add-rate-row="size_rate_adjustments">Add size rate</button>
    </div>
    <div class="col-md-6">
        <h5>Gauge rate adjustments (Rs/kg)</h5>
        <p class="text-muted">Configure each gauge adjustment; unspecified gauges use zero.</p>
        <div data-rate-rows="gauge_rate_adjustments">
            @foreach($gaugeRows as $index => $row)
                <div class="row mb-2" data-adjustment-row>
                    <div class="col-6"><input class="form-control" name="gauge_rate_adjustments[{{ $index }}][key]" value="{{ $row['key'] ?? '' }}" placeholder="Gauge" aria-label="Gauge"></div>
                    <div class="col-6"><input class="form-control" type="number" step="0.01" name="gauge_rate_adjustments[{{ $index }}][amount]" value="{{ $row['amount'] ?? '' }}" placeholder="Rs/kg adjustment" aria-label="Gauge rate adjustment"></div>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-light" data-add-rate-row="gauge_rate_adjustments">Add gauge rate</button>
    </div>
</div>

<script>
    document.querySelectorAll('[data-add-rate-row]').forEach((button) => {
        button.addEventListener('click', () => {
            const type = button.dataset.addRateRow;
            const rows = document.querySelector(`[data-rate-rows="${type}"]`);
            const index = rows.querySelectorAll('[data-adjustment-row]').length;
            rows.insertAdjacentHTML('beforeend', `
                <div class="row mb-2" data-adjustment-row>
                    <div class="col-6"><input class="form-control" name="${type}[${index}][key]" placeholder="Size or gauge" aria-label="Size or gauge"></div>
                    <div class="col-6"><input class="form-control" type="number" step="0.01" name="${type}[${index}][amount]" placeholder="Rs/kg adjustment" aria-label="Rate adjustment"></div>
                </div>
            `);
        });
    });
</script>