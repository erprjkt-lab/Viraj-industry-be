<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @include('pdf.partials.header', [
        'docTitle' => 'Purchase Invoice',
        'docNumber' => $invoice->invoice_number,
        'docDate' => optional($invoice->invoice_date)->toFormattedDateString(),
        'status' => $invoice->status,
        'metaRows' => array_filter([
            $invoice->supplier_invoice_no ? ['Supplier Invoice No', $invoice->supplier_invoice_no] : null,
            $invoice->supplier_invoice_date ? ['Supplier Invoice Date', $invoice->supplier_invoice_date->toFormattedDateString()] : null,
        ]),
    ])

    @include('pdf.partials.party', [
        'party' => $invoice->supplier,
        'gstin' => $invoice->supplier?->gst_number,
        'stateCode' => null,
        'gstType' => null,
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 27%;">Item</th>
                <th class="text-right" style="width: 9%;">Qty</th>
                <th style="width: 7%;">UOM</th>
                <th class="text-right" style="width: 10%;">Rate</th>
                <th class="text-right" style="width: 8%;">Disc %</th>
                <th class="text-right" style="width: 8%;">Tax %</th>
                <th class="text-right" style="width: 9%;">Tax Amt</th>
                <th class="text-right" style="width: 10%;">Line Total</th>
                <th style="width: 8%;">Remark</th>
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
                    <td class="text-right">{{ number_format($item->discount_percent, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_percent, 2) }}</td>
                    <td class="text-right">{{ number_format($item->tax_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($item->line_total, 2) }}</td>
                    <td>{{ $item->item_remark }}</td>
                </tr>
            @endforeach
            @include('pdf.partials.filler-row', ['cols' => 10])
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
