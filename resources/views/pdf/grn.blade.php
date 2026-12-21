<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $grn->grn_no }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @php
        $statusLabel = match ((int) $grn->status) {
            \App\Models\Grn::STATUS_RECEIVED => 'Received',
            \App\Models\Grn::STATUS_QC_PENDING => 'QC Pending',
            \App\Models\Grn::STATUS_COMPLETED => 'Completed',
            \App\Models\Grn::STATUS_CANCELLED => 'Cancelled',
            default => '—',
        };
    @endphp

    @include('pdf.partials.header', [
        'docTitle' => 'Goods Receipt Note',
        'docNumber' => $grn->grn_no,
        'docDate' => optional($grn->grn_date)->toFormattedDateString(),
        'status' => $statusLabel,
        'metaRows' => array_filter([
            $grn->supplier_doc_no ? ['Supplier Doc No', $grn->supplier_doc_no] : null,
            $grn->supplier_doc_date ? ['Supplier Doc Date', $grn->supplier_doc_date->toFormattedDateString()] : null,
        ]),
    ])

    @include('pdf.partials.party', [
        'party' => $grn->supplier,
        'gstin' => $grn->supplier?->gst_number,
        'stateCode' => null,
        'gstType' => null,
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 22%;">Item</th>
                <th style="width: 12%;">Batch / Heat</th>
                <th class="text-right" style="width: 9%;">Received Qty</th>
                <th class="text-right" style="width: 9%;">Accepted</th>
                <th class="text-right" style="width: 9%;">Rejected</th>
                <th class="text-right" style="width: 8%;">Short</th>
                <th class="text-right" style="width: 9%;">Rate</th>
                <th style="width: 18%;">Location</th>
            </tr>
        </thead>
        <tbody>
            @foreach($grn->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        {{ $item->item?->item_name }}
                        <div class="stock-breakdown">{{ $item->item?->item_code }}</div>
                    </td>
                    <td>
                        {{ $item->batch_no }}
                        @if($item->heat_no)
                            <div class="stock-breakdown">Heat: {{ $item->heat_no }}</div>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format($item->received_qty, 3) }}</td>
                    <td class="text-right">{{ number_format($item->accepted_qty, 3) }}</td>
                    <td class="text-right">{{ number_format($item->rejected_qty, 3) }}</td>
                    <td class="text-right">{{ number_format($item->short_qty, 3) }}</td>
                    <td class="text-right">{{ $item->rate !== null ? number_format($item->rate, 2) : '-' }}</td>
                    <td>{{ $item->location?->name }}</td>
                </tr>
            @endforeach
            @include('pdf.partials.filler-row', ['cols' => 9])
        </tbody>
    </table>

    @include('pdf.partials.footer', ['remarks' => $grn->remark])
</body>
</html>
