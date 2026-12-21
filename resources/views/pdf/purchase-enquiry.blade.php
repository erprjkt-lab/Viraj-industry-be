<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $enquiry->enquiry_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @include('pdf.partials.header', [
        'docTitle' => 'Request for Quotation',
        'docNumber' => $enquiry->enquiry_number,
        'docDate' => optional($enquiry->enquiry_date)->toFormattedDateString(),
        'status' => $enquiry->status,
        'metaRows' => array_filter([
            $enquiry->enquiry_due_date ? ['Quote By', $enquiry->enquiry_due_date->toFormattedDateString()] : null,
            $enquiry->priority ? ['Priority', $enquiry->priority] : null,
        ]),
    ])

    @include('pdf.partials.party', [
        'party' => $enquirySupplier->supplier,
        'gstin' => $enquirySupplier->supplier?->gst_number,
        'stateCode' => null,
        'gstType' => null,
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 32%;">Item</th>
                <th class="text-right" style="width: 12%;">Required Qty</th>
                <th style="width: 8%;">UOM</th>
                <th style="width: 14%;">Required Date</th>
                <th style="width: 14%;">Preferred Delivery</th>
                <th style="width: 16%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach($enquiry->items as $index => $item)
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
                    <td>{{ $item->uom?->code }}</td>
                    <td>{{ optional($item->required_date)->toFormattedDateString() }}</td>
                    <td>{{ optional($item->preferred_delivery_date)->toFormattedDateString() }}</td>
                    <td>{{ $item->remarks }}</td>
                </tr>
            @endforeach
            @include('pdf.partials.filler-row', ['cols' => 7])
        </tbody>
    </table>

    @include('pdf.partials.footer', ['remarks' => $enquiry->remarks])
</body>
</html>
