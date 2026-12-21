<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $quotation->quotation_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @include('pdf.partials.header', [
        'docTitle' => 'Quotation',
        'docNumber' => $quotation->quotation_number,
        'docDate' => optional($quotation->quotation_date)->toFormattedDateString(),
        'status' => $quotation->status,
        'metaRows' => array_filter([
            $quotation->valid_until ? ['Valid Until', $quotation->valid_until->toFormattedDateString()] : null,
            $quotation->revision_no > 0 ? ['Revision', '#' . $quotation->revision_no] : null,
        ]),
    ])

    @include('pdf.partials.party', [
        'party' => $quotation->party,
        'gstin' => $quotation->gstin,
        'stateCode' => $quotation->party_state_code,
        'gstType' => $quotation->gst_type,
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 26%;">Item</th>
                <th class="text-right" style="width: 8%;">Qty</th>
                <th style="width: 8%;">UOM</th>
                <th class="text-right" style="width: 10%;">Rate</th>
                <th class="text-right" style="width: 9%;">Discount</th>
                <th class="text-right" style="width: 8%;">Tax %</th>
                <th class="text-right" style="width: 10%;">Tax Amt</th>
                <th class="text-right" style="width: 12%;">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotation->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        {{ $item->item?->item_name }}
                        <div class="stock-breakdown">{{ $item->item?->item_code }}</div>
                        @if($item->delivery_time)
                            <div class="stock-breakdown">Delivery: {{ $item->delivery_time }}</div>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format($item->qty, 2) }}</td>
                    <td>{{ $item->uom?->code }}</td>
                    <td class="text-right">{{ number_format($item->rate, 2) }}</td>
                    <td class="text-right">{{ number_format($item->discount_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_percent, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($item->line_total, 2) }}</td>
                </tr>
            @endforeach
            @include('pdf.partials.filler-row', ['cols' => 9])
        </tbody>
    </table>

    @php
        $taxable = $quotation->items->sum(fn ($i) => (float) $i->line_total - (float) $i->tax_amount);
        $tax = $quotation->items->sum(fn ($i) => (float) $i->tax_amount);
        $grand = $quotation->items->sum(fn ($i) => (float) $i->line_total);
    @endphp
    <table class="totals">
        <tr>
            <td class="label">Taxable Amount</td>
            <td class="value">{{ number_format($taxable, 2) }}</td>
        </tr>
        <tr>
            <td class="label">Tax Amount</td>
            <td class="value">{{ number_format($tax, 2) }}</td>
        </tr>
        <tr class="grand-total">
            <td class="label">Grand Total</td>
            <td class="value">{{ number_format($grand, 2) }}</td>
        </tr>
    </table>

    @include('pdf.partials.footer', ['remarks' => $quotation->remarks])
</body>
</html>
