<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @php
        $halfTax = round((float) $invoice->tax_amount / 2, 2);
    @endphp

    @include('pdf.partials.header', [
        'docTitle' => 'Tax Invoice',
        'docNumber' => $invoice->invoice_number,
        'docDate' => optional($invoice->invoice_date)->toFormattedDateString(),
        'status' => $invoice->status,
        'metaRows' => array_filter([
            $invoice->vehicle_no ? ['Vehicle No.', $invoice->vehicle_no] : null,
            $invoice->transport_mode ? ['Transport', $invoice->transport_mode] : null,
            $invoice->eway_bill_no ? ['E-Way Bill No.', $invoice->eway_bill_no] : null,
        ]),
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
                <th style="width: 22%;">Item</th>
                <th style="width: 9%;">HSN/SAC</th>
                <th class="text-right" style="width: 8%;">Qty</th>
                <th style="width: 6%;">UOM</th>
                <th class="text-right" style="width: 9%;">Rate</th>
                <th class="text-right" style="width: 8%;">Discount</th>
                <th class="text-right" style="width: 7%;">Tax %</th>
                <th class="text-right" style="width: 9%;">Tax Amt</th>
                <th class="text-right" style="width: 11%;">Line Total</th>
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
                    <td>{{ $item->item?->hsn_code }}</td>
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
            <td class="label">CGST</td>
            <td class="value">{{ number_format($halfTax, 2) }}</td>
        </tr>
        <tr>
            <td class="label">SGST</td>
            <td class="value">{{ number_format($halfTax, 2) }}</td>
        </tr>
        <tr>
            <td class="label">Round Off</td>
            <td class="value">{{ number_format($invoice->round_off, 2) }}</td>
        </tr>
        <tr class="grand-total">
            <td class="label">Grand Total</td>
            <td class="value">{{ number_format($invoice->net_amount, 2) }}</td>
        </tr>
    </table>

    <div class="amount-words">
        <span class="label">Amount in Words:</span> {{ $invoice->amountInWords() }}
    </div>

    @php($company = \App\Models\CompanyInfo::current())
    @if($company->bank_name)
        <div class="bank-details">
            <div class="label">Bank Details</div>
            Bank Name: {{ $company->bank_name }} &nbsp;|&nbsp;
            A/c No.: {{ $company->bank_account_no }} &nbsp;|&nbsp;
            IFSC: {{ $company->bank_ifsc }}
        </div>
    @endif

    @include('pdf.partials.footer', ['remarks' => $invoice->remarks])
</body>
</html>
