<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $requisition->requisition_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @include('pdf.partials.header', [
        'docTitle' => 'Purchase Requisition',
        'docNumber' => $requisition->requisition_number,
        'docDate' => optional($requisition->requisition_date)->toFormattedDateString(),
        'status' => $requisition->status,
        'metaRows' => array_filter([
            $requisition->department?->name ? ['Department', $requisition->department->name] : null,
            $requisition->priority ? ['Priority', $requisition->priority] : null,
            $requisition->approvedBy?->name ? ['Approved By', $requisition->approvedBy->name] : null,
        ]),
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 32%;">Item</th>
                <th class="text-right" style="width: 12%;">Required Qty</th>
                <th class="text-right" style="width: 12%;">Pending Qty</th>
                <th style="width: 8%;">UOM</th>
                <th style="width: 12%;">Required Date</th>
                <th style="width: 20%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach($requisition->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        {{ $item->item?->item_name }}
                        <div class="stock-breakdown">{{ $item->item?->item_code }}</div>
                        @if($item->item_description)
                            <div class="stock-breakdown">{{ $item->item_description }}</div>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format($item->required_qty, 2) }}</td>
                    <td class="text-right">{{ number_format($item->pending_qty, 2) }}</td>
                    <td>{{ $item->uom?->code }}</td>
                    <td>{{ optional($item->required_date)->toFormattedDateString() }}</td>
                    <td>{{ $item->remarks }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @include('pdf.partials.footer', ['remarks' => $requisition->remarks])
</body>
</html>
