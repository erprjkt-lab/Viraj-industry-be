<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $challan->challan_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @include('pdf.partials.header', [
        'docTitle' => 'Delivery Challan',
        'docNumber' => $challan->challan_number,
        'docDate' => optional($challan->challan_date)->toFormattedDateString(),
        'status' => $challan->status,
        'metaRows' => array_filter([
            $challan->vehicle_no ? ['Vehicle No', $challan->vehicle_no] : null,
            $challan->lr_no ? ['LR No', $challan->lr_no] : null,
            $challan->lr_date ? ['LR Date', $challan->lr_date->toFormattedDateString()] : null,
            $challan->transporter_name ? ['Transporter', $challan->transporter_name] : null,
        ]),
    ])

    @include('pdf.partials.party', [
        'party' => $challan->party,
        'gstin' => $challan->gstin,
        'stateCode' => $challan->party_state_code,
        'gstType' => $challan->gst_type,
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 26%;">Item</th>
                <th class="text-right" style="width: 9%;">Qty</th>
                <th style="width: 7%;">UOM</th>
                <th class="text-right" style="width: 9%;">Rate</th>
                <th class="text-right" style="width: 8%;">Tax %</th>
                <th class="text-right" style="width: 9%;">Tax Amt</th>
                <th class="text-right" style="width: 11%;">Line Total</th>
                <th style="width: 17%;">Order Ref / Batch-Location</th>
            </tr>
        </thead>
        <tbody>
            @foreach($challan->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        {{ $item->item?->item_name }}
                        <div class="stock-breakdown">{{ $item->item?->item_code }}</div>
                    </td>
                    <td class="text-right">{{ number_format($item->dispatch_qty, 2) }}</td>
                    <td>{{ $item->uom?->code }}</td>
                    <td class="text-right">{{ number_format($item->rate, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_percent, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($item->line_total, 2) }}</td>
                    <td>
                        @if($item->salesOrderItem?->salesOrder)
                            <div class="stock-breakdown">SO: {{ $item->salesOrderItem->salesOrder->order_number }}</div>
                        @endif
                        @foreach($item->stocks as $stock)
                            <div class="stock-breakdown">
                                {{ $stock->location?->name }} · {{ $stock->batch_no }} · {{ number_format($stock->qty, 2) }}
                            </div>
                        @endforeach
                    </td>
                </tr>
            @endforeach
            @include('pdf.partials.filler-row', ['cols' => 9])
        </tbody>
    </table>

    @php
        $taxable = $challan->items->sum(fn ($i) => (float) $i->line_total - (float) $i->tax_amount);
        $tax = $challan->items->sum(fn ($i) => (float) $i->tax_amount);
        $grand = $challan->items->sum(fn ($i) => (float) $i->line_total);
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

    @include('pdf.partials.footer', ['remarks' => $challan->remarks])
</body>
</html>
