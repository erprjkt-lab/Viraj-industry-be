<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $order->po_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @include('pdf.partials.header', [
        'docTitle' => 'Purchase Order',
        'docNumber' => $order->po_number,
        'docDate' => optional($order->po_date)->toFormattedDateString(),
        'status' => $order->status,
        'metaRows' => array_filter([
            $order->payment_terms ? ['Payment Terms', $order->payment_terms] : null,
            $order->delivery_terms ? ['Delivery Terms', $order->delivery_terms] : null,
        ]),
    ])

    @include('pdf.partials.party', [
        'party' => $order->supplier,
        'gstin' => $order->supplier?->gst_number,
        'stateCode' => null,
        'gstType' => null,
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 27%;">Item</th>
                <th class="text-right" style="width: 10%;">Qty</th>
                <th style="width: 7%;">UOM</th>
                <th class="text-right" style="width: 10%;">Rate</th>
                <th class="text-right" style="width: 8%;">Disc %</th>
                <th class="text-right" style="width: 8%;">Tax %</th>
                <th class="text-right" style="width: 11%;">Tax Amt</th>
                <th class="text-right" style="width: 10%;">Delivery Date</th>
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
                    <td class="text-right">{{ number_format($item->ordered_qty, 2) }}</td>
                    <td>{{ $item->uom?->code }}</td>
                    <td class="text-right">{{ number_format($item->rate, 2) }}</td>
                    <td class="text-right">{{ number_format($item->discount_percent, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_percent, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_amount, 2) }}</td>
                    <td class="text-right">{{ optional($item->delivery_date)->toFormattedDateString() }}</td>
                </tr>
            @endforeach
            @include('pdf.partials.filler-row', ['cols' => 9])
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="label">Taxable Amount</td>
            <td class="value">{{ number_format($order->taxable_amount, 2) }}</td>
        </tr>
        <tr>
            <td class="label">Tax Amount</td>
            <td class="value">{{ number_format($order->tax_amount, 2) }}</td>
        </tr>
        @if($order->freight_amount > 0)
            <tr>
                <td class="label">Freight</td>
                <td class="value">{{ number_format($order->freight_amount, 2) }}</td>
            </tr>
        @endif
        @if($order->other_charges > 0)
            <tr>
                <td class="label">Other Charges</td>
                <td class="value">{{ number_format($order->other_charges, 2) }}</td>
            </tr>
        @endif
        <tr class="grand-total">
            <td class="label">Net Amount</td>
            <td class="value">{{ number_format($order->net_amount, 2) }}</td>
        </tr>
    </table>

    @include('pdf.partials.footer', ['remarks' => $order->remarks])
</body>
</html>
