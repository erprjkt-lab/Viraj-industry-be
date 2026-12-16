<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $challan->challan_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @php
        $company = \App\Models\CompanyInfo::current();
        $party = $challan->destinationParty;
        $totalDispatched = $challan->items->sum(fn ($i) => (float) $i->dispatched_qty);
        $totalReceived = $challan->items->sum(fn ($i) => (float) $i->received_qty);
        $totalWeight = $challan->items->sum(fn ($i) => (float) $i->weight);
    @endphp

    <table>
        <tr>
            <td style="width: 54px; vertical-align: top; padding: 0;">
                @if($company->logoUrl())
                    <img src="{{ $company->logoUrl() }}" class="classic-logo">
                @endif
            </td>
            <td class="slip-title-block" style="vertical-align: top; padding: 0;">
                <div class="slip-company-name">{{ $company->name }}</div>
                <div class="slip-company-sub">OUTSOURCE CHALLAN</div>
            </td>
            <td style="width: 150px; vertical-align: top; padding: 0; text-align: right;">
                @if($company->gstin)
                    <div style="font-size: 9px; font-weight: bold;">GSTIN : {{ $company->gstin }}</div>
                @endif
            </td>
        </tr>
    </table>
    <div class="slip-company-meta" style="text-align: center;">
        {{ $company->address_line1 }}@if($company->address_line2), {{ $company->address_line2 }}@endif
        @if($company->phone)
            <br>Mob.: {{ $company->phone }}
        @endif
    </div>
    <hr class="classic-rule">

    <table class="slip-meta-table">
        <tr>
            <td class="slip-ms-cell">
                <div class="slip-ms-label">M/s.</div>
                <div class="slip-ms-value">{{ $party->party_name ?? '-' }}</div>
            </td>
            <td class="slip-no-date-cell">
                <table>
                    <tr>
                        <td class="label">No. :</td>
                        <td class="value">{{ $challan->challan_number }}</td>
                    </tr>
                    <tr>
                        <td class="label">Date :</td>
                        <td class="value">{{ optional($challan->challan_date)->format('d-m-y') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="slip-items">
        <thead>
            <tr>
                <th class="slip-no-col">NO.</th>
                <th class="slip-particulars-col">PARTICULARS</th>
                <th class="slip-weight-col">WEIGHT</th>
            </tr>
        </thead>
        <tbody>
            @foreach($challan->items as $index => $item)
                <tr>
                    <td class="slip-no-col">{{ $index + 1 }}</td>
                    <td class="slip-particulars-col">
                        {{ $item->jobCard?->item?->item_name }}
                        @if($item->jobCard?->item?->item_code)
                            <div class="stock-breakdown">{{ $item->jobCard?->item?->item_code }}</div>
                        @endif
                        <div class="stock-breakdown">
                            {{ $item->jobCard?->job_card_number }}
                            @if($item->process?->process_name)
                                &nbsp;|&nbsp;{{ $item->process?->process_name }}
                            @endif
                            {{ $item->is_rework ? ' (Rework)' : '' }}
                        </div>
                        <div class="stock-breakdown">
                            Dispatched: {{ number_format($item->dispatched_qty, 3) }}
                            &nbsp;|&nbsp;Received: {{ number_format($item->received_qty, 3) }}
                            Pcs
                        </div>
                    </td>
                    <td class="slip-weight-col">{{ $item->weight !== null ? number_format($item->weight, 3) : '-' }}</td>
                </tr>
            @endforeach
            @for($i = $challan->items->count(); $i < 3; $i++)
                <tr>
                    <td class="slip-no-col">&nbsp;</td>
                    <td class="slip-particulars-col">&nbsp;</td>
                    <td class="slip-weight-col">&nbsp;</td>
                </tr>
            @endfor
            <tr class="slip-total-row">
                <td class="slip-no-col"></td>
                <td class="slip-particulars-col text-right">Total Weight</td>
                <td class="slip-weight-col">{{ number_format($totalWeight, 3) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="slip-footer-table">
        <tr>
            <td class="slip-footer-left">
                <div>Vehicle No. : {{ $challan->vehicle_no ?: '' }}</div>
                <div>Customer Name : {{ $party->party_name ?? '' }}</div>
                <div>Customer Mo. : {{ $party->mobile ?? '' }}</div>
                <div>Receiver's Signature :</div>
            </td>
            <td class="slip-footer-right">
                For, {{ $company->name }}
                <br><br><br>
                (Authorised Signatory)
            </td>
        </tr>
    </table>

    <div class="footer-note">This is a system-generated document.</div>
</body>
</html>
