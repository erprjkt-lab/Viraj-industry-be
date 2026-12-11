<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $challan->challan_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @php
        $statusLabel = match ((int) $challan->status) {
            \App\Models\JobCardChallan::STATUS_OPEN => 'Open',
            \App\Models\JobCardChallan::STATUS_RECEIVED => 'Received',
            \App\Models\JobCardChallan::STATUS_CLOSED => 'Closed',
            default => '—',
        };
    @endphp

    @include('pdf.partials.header', [
        'docTitle' => 'Outsource Challan',
        'docNumber' => $challan->challan_number,
        'docDate' => optional($challan->challan_date)->toFormattedDateString(),
        'status' => $statusLabel,
        'metaRows' => array_filter([
            $challan->vehicle_no ? ['Vehicle No.', $challan->vehicle_no] : null,
            $challan->transport_mode ? ['Transport', $challan->transport_mode] : null,
        ]),
    ])

    @include('pdf.partials.party', [
        'party' => $challan->destinationParty,
        'gstin' => $challan->destinationParty?->gst_number,
        'stateCode' => null,
        'gstType' => $challan->destinationParty?->gst_type,
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 11%;">Job Card</th>
                <th style="width: 23%;">Item</th>
                <th style="width: 15%;">Process</th>
                <th style="width: 7%;">Type</th>
                <th class="text-right" style="width: 10%;">Dispatched Qty</th>
                <th class="text-right" style="width: 9%;">Received Qty</th>
                <th class="text-right" style="width: 10%;">Weight</th>
                <th class="text-right" style="width: 9%;">Rate</th>
            </tr>
        </thead>
        <tbody>
            @foreach($challan->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->jobCard?->job_card_number }}</td>
                    <td>
                        {{ $item->jobCard?->item?->item_name }}
                        <div class="stock-breakdown">{{ $item->jobCard?->item?->item_code }}</div>
                    </td>
                    <td>{{ $item->process?->process_name }}</td>
                    <td>{{ $item->is_rework ? 'Rework' : 'Regular' }}</td>
                    <td class="text-right">{{ number_format($item->dispatched_qty, 3) }}</td>
                    <td class="text-right">{{ number_format($item->received_qty, 3) }}</td>
                    <td class="text-right">{{ $item->weight !== null ? number_format($item->weight, 3) : '-' }}</td>
                    <td class="text-right">{{ $item->rate !== null ? number_format($item->rate, 2) : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @php
        $totalDispatched = $challan->items->sum(fn ($i) => (float) $i->dispatched_qty);
        $totalReceived = $challan->items->sum(fn ($i) => (float) $i->received_qty);
        $totalWeight = $challan->items->sum(fn ($i) => (float) $i->weight);
    @endphp
    <table class="totals">
        <tr>
            <td class="label">Total Dispatched Qty</td>
            <td class="value">{{ number_format($totalDispatched, 3) }}</td>
        </tr>
        <tr>
            <td class="label">Total Received Qty</td>
            <td class="value">{{ number_format($totalReceived, 3) }}</td>
        </tr>
        <tr class="grand-total">
            <td class="label">Total Weight</td>
            <td class="value">{{ number_format($totalWeight, 3) }}</td>
        </tr>
    </table>

    <table class="signature-table" style="margin-top: 20px;">
        <tr>
            <td>Vehicle No.: {{ $challan->vehicle_no ?: '-' }}</td>
            <td>Receiver's Signature</td>
        </tr>
    </table>

    @include('pdf.partials.footer', ['remarks' => null])
</body>
</html>
