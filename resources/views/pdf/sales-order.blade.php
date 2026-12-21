<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $order->order_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @include('pdf.partials.header', [
        'docTitle' => 'Sales Order',
        'docNumber' => $order->order_number,
        'docDate' => optional($order->order_date)->toFormattedDateString(),
        'status' => $order->status,
        'metaRows' => array_filter([
            $order->customer_po_no ? ['Customer PO No', $order->customer_po_no] : null,
            $order->customer_po_date ? ['Customer PO Date', $order->customer_po_date->toFormattedDateString()] : null,
        ]),
    ])

    @include('pdf.partials.party', [
        'party' => $order->party,
        'gstin' => $order->gstin,
        'stateCode' => $order->party_state_code,
        'gstType' => $order->gst_type,
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 24%;">Item</th>
                <th class="text-right" style="width: 8%;">Qty</th>
                <th class="text-right" style="width: 9%;">Dispatched</th>
                <th style="width: 7%;">UOM</th>
                <th class="text-right" style="width: 9%;">Rate</th>
                <th class="text-right" style="width: 8%;">Discount</th>
                <th class="text-right" style="width: 7%;">Tax %</th>
                <th class="text-right" style="width: 9%;">Tax Amt</th>
                <th class="text-right" style="width: 12%;">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        {{ $item->item?->item_name }}
                        <div class="stock-breakdown">{{ $item->item?->item_code }}</div>
                    </td>
                    <td class="text-right">{{ number_format($item->qty, 2) }}</td>
                    <td class="text-right">{{ number_format($item->dispatch_qty, 2) }}</td>
                    <td>{{ $item->uom?->code }}</td>
                    <td class="text-right">{{ number_format($item->rate, 2) }}</td>
                    <td class="text-right">{{ number_format($item->discount_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_percent, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($item->line_total, 2) }}</td>
                </tr>
            @endforeach
            @include('pdf.partials.filler-row', ['cols' => 10])
        </tbody>
    </table>

    @php
        $taxable = $order->items->sum(fn ($i) => (float) $i->line_total - (float) $i->tax_amount);
        $tax = $order->items->sum(fn ($i) => (float) $i->tax_amount);
        $grand = $order->items->sum(fn ($i) => (float) $i->line_total);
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

    @include('pdf.partials.footer', ['remarks' => $order->remarks])
</body>
</html>
