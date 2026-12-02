<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @include('pdf.partials.header', [
        'docTitle' => 'Tax Invoice',
        'docNumber' => $invoice->invoice_number,
        'docDate' => optional($invoice->invoice_date)->toFormattedDateString(),
        'status' => $invoice->status,
        'metaRows' => [],
    ])

    @include('pdf.partials.party', [
        'party' => $invoice->party,
        'gstin' => $invoice->gstin,
        'stateCode' => $invoice->party_state_code,
        'gstType' => $invoice->gst_type,
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 26%;">Item</th>
                <th class="text-right" style="width: 9%;">Qty</th>
                <th style="width: 7%;">UOM</th>
                <th class="text-right" style="width: 10%;">Rate</th>
                <th class="text-right" style="width: 9%;">Discount</th>
                <th class="text-right" style="width: 8%;">Tax %</th>
                <th class="text-right" style="width: 10%;">Tax Amt</th>
                <th class="text-right" style="width: 12%;">Line Total</th>
                <th style="width: 5%;">Ref</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        {{ $item->item?->item_name }}
                        <div class="stock-breakdown">{{ $item->item?->item_code }}</div>
                    </td>
                    <td class="text-right">{{ number_format($item->qty, 2) }}</td>
                    <td>{{ $item->uom?->code }}</td>
                    <td class="text-right">{{ number_format($item->rate, 2) }}</td>
                    <td class="text-right">{{ number_format($item->discount_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_percent, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($item->line_total, 2) }}</td>
                    <td>
                        @if($item->deliveryChallanItem)
                            <div class="stock-breakdown">DC #{{ $item->delivery_challan_item_id }}</div>
                        @else
                            <div class="stock-breakdown">Direct</div>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="label">Taxable Amount</td>
            <td class="value">{{ number_format($invoice->taxable_amount, 2) }}</td>
        </tr>
        <tr>
            <td class="label">Tax Amount</td>
            <td class="value">{{ number_format($invoice->tax_amount, 2) }}</td>
        </tr>
        <tr class="grand-total">
            <td class="label">Net Amount</td>
            <td class="value">{{ number_format($invoice->net_amount, 2) }}</td>
        </tr>
    </table>

    @include('pdf.partials.footer', ['remarks' => $invoice->remarks])
</body>
</html>
