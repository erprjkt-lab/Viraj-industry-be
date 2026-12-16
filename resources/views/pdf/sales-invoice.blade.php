<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @php
        $company = \App\Models\CompanyInfo::current();
        $halfTax = round((float) $invoice->tax_amount / 2, 2);
        $party = $invoice->party;
        $taxGroups = $invoice->items->groupBy(fn ($i) => number_format((float) $i->tax_percent, 2));
    @endphp

    <table class="classic-header-table">
        <tr>
            <td style="width: 55%;">
                <table class="company-block">
                    <tr>
                        @if($company->logoUrl())
                            <td class="classic-logo-cell">
                                <img src="{{ $company->logoUrl() }}" class="classic-logo">
                            </td>
                        @endif
                        <td>
                            <div class="classic-company-name">{{ $company->name }}</div>
                            <div class="classic-company-sub">Foundry &amp; Engineers</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 45%;">
                @if($company->gstin)
                    <div class="classic-gstin">GSTIN : {{ $company->gstin }}</div>
                @endif
                <div class="classic-company-meta">
                    {{ $company->address_line1 }}<br>
                    {{ $company->address_line2 }}
                    @if($company->phone)
                        <br><strong>Mob.:</strong> {{ $company->phone }}
                    @endif
                </div>
            </td>
        </tr>
    </table>
    <hr class="classic-rule">

    <div class="classic-doc-title">Tax Invoice</div>

    <table class="classic-meta-table" style="width: 100%;">
        <tr>
            <td style="width: 60%; vertical-align: top;" rowspan="5">
                <div class="label">M/s.</div>
                <div class="value" style="margin-top: 4px;">{{ $party->party_name ?? '-' }}</div>
                <div style="margin-top: 4px; font-weight: normal;">
                    @if($party?->address)
                        {{ $party->address }}<br>
                    @endif
                    {{ collect([$party->city ?? null, $party->pincode ?? null])->filter()->implode(' - ') }}
                </div>
                <div style="margin-top: 4px;">GSTIN No. : {{ $invoice->gstin ?: '-' }}</div>
                <div>Place of Supply : {{ $invoice->party_state_code ?: '-' }}</div>
            </td>
            <td class="label">Invoice No.</td>
            <td class="value">{{ $invoice->invoice_number }}</td>
        </tr>
        <tr>
            <td class="label">Date</td>
            <td class="value">{{ optional($invoice->invoice_date)->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="label">Transport</td>
            <td class="value">{{ $invoice->transport_mode ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Vehicle</td>
            <td class="value">{{ $invoice->vehicle_no ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">E-Way Bill No.</td>
            <td class="value">{{ $invoice->eway_bill_no ?: '-' }}</td>
        </tr>
    </table>

    <table class="classic-items">
        <thead>
            <tr>
                <th style="width: 4%;">SrNo</th>
                <th style="width: 24%;">Product Name</th>
                <th style="width: 9%;">HSN/SAC</th>
                <th class="text-right" style="width: 8%;">Qty</th>
                <th style="width: 7%;">UOM</th>
                <th class="text-right" style="width: 9%;">Rate</th>
                <th class="text-right" style="width: 8%;">Discount</th>
                <th class="text-right" style="width: 7%;">Tax %</th>
                <th class="text-right" style="width: 11%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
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
                    <td class="text-right">{{ number_format($item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="classic-summary-wrap">
        <tr>
            <td class="classic-summary-left">
                <table class="classic-gst-summary">
                    <thead>
                        <tr>
                            <th>GST %</th>
                            <th class="text-right">Taxable Amt</th>
                            <th class="text-right">Tax Amt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($taxGroups as $rate => $group)
                            <tr>
                                <td>{{ $rate }}%</td>
                                <td class="text-right">{{ number_format($group->sum('line_total'), 2) }}</td>
                                <td class="text-right">{{ number_format($group->sum('tax_amount'), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
            <td class="classic-summary-right">
                <table class="classic-totals">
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
                    <tr class="classic-grand">
                        <td class="label">Grand Total</td>
                        <td class="value">{{ number_format($invoice->net_amount, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="classic-words">
        <strong>Bill Amount:</strong> {{ $invoice->amountInWords() }}
    </div>

    @if($company->bank_name)
        <div class="classic-bank-box">
            <span class="label">Bank Details</span>
            Bank Name: {{ $company->bank_name }} &nbsp;|&nbsp;
            A/c No.: {{ $company->bank_account_no }} &nbsp;|&nbsp;
            IFSC: {{ $company->bank_ifsc }}
        </div>
    @endif

    <table style="margin-top: 10px; width: 100%;">
        <tr>
            <td style="width: 55%; vertical-align: top; padding: 0;">
                <div class="classic-terms">
                    <span class="label">Terms &amp; Condition</span>
                    <ol>
                        <li>Goods once sold will not be taken back.</li>
                        <li>Interest @18% p.a. will be charged if payment is not made within due date.</li>
                        <li>Our risk and responsibility ceases as soon as the goods leave our premises.</li>
                        <li>Cheque Returned Charges will be Rs 350/=</li>
                        @if($company->city)
                            <li>Subject to '{{ $company->city }}' Jurisdiction only. E.&amp;O.E</li>
                        @endif
                    </ol>
                </div>
            </td>
            <td style="width: 45%; vertical-align: bottom; padding: 0;">
                <div class="classic-signatory">
                    For, {{ $company->name }}<br><br><br>
                    (Authorised Signatory)
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">This is a system-generated document.</div>
</body>
</html>
