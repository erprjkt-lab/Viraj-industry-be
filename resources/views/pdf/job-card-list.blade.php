<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Job Card List</title>
    @include('pdf.partials.style')
</head>
<body>
    <div class="doc-title" style="text-align: left;">Job Card List</div>
    <div style="font-size: 9px; color: #555; margin-top: 2px;">Generated {{ now()->format('d-M-Y H:i') }}</div>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 12%;">Job Card No</th>
                <th style="width: 8%;">Date</th>
                <th style="width: 8%;">Target</th>
                <th style="width: 20%;">Item</th>
                <th style="width: 15%;">Party</th>
                <th class="text-right" style="width: 8%;">Ordered Qty</th>
                <th style="width: 14%;">Output Location</th>
                <th style="width: 10%;">Status</th>
                <th style="width: 5%;">Route</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($jobCards as $jobCard)
                <tr>
                    <td>{{ $jobCard->job_card_number }}</td>
                    <td>{{ optional($jobCard->job_card_date)->format('d-m-Y') }}</td>
                    <td>{{ optional($jobCard->target_date)->format('d-m-Y') }}</td>
                    <td>{{ $jobCard->item?->item_name ?? '-' }}</td>
                    <td>{{ $jobCard->party?->party_name ?? '-' }}</td>
                    <td class="text-right">{{ rtrim(rtrim(number_format((float) $jobCard->ordered_qty, 3), '0'), '.') }}</td>
                    <td>{{ $jobCard->outputLocation?->name ?? '-' }}</td>
                    <td>{{ $statusLabels[$jobCard->status] ?? $jobCard->status }}</td>
                    <td>{{ $routeLabels[$jobCard->manufacturing_route] ?? $jobCard->manufacturing_route }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">No job cards match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
