<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $report->report_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @php
        $typeLabels = [
            \App\Models\InspectionReport::REPORT_TYPE_IN_PROCESS => 'In-Process Inspection Report (IPR)',
            \App\Models\InspectionReport::REPORT_TYPE_FINAL => 'Final Inspection Report (FIR)',
            \App\Models\InspectionReport::REPORT_TYPE_INCOMING => 'Incoming Inspection Report (IIR)',
        ];
        $statusLabels = [
            \App\Models\InspectionReport::STATUS_SUBMITTED => 'SUBMITTED',
            \App\Models\InspectionReport::STATUS_APPROVED => 'APPROVED',
        ];
    @endphp

    @include('pdf.partials.header', [
        'docTitle' => $typeLabels[$report->report_type] ?? 'Inspection Report',
        'docNumber' => $report->report_number,
        'docDate' => optional($report->report_date)->toFormattedDateString(),
        'status' => $statusLabels[$report->status] ?? $report->status,
        'metaRows' => array_filter([
            ['Item', $report->item?->item_name],
            $report->item_revision ? ['Revision', $report->item_revision] : null,
            $report->jobCard ? ['Job Card', $report->jobCard->job_card_number] : null,
            $report->process ? ['Process', $report->process->process_name] : null,
            $report->grnItem?->grn ? ['GRN No.', $report->grnItem->grn->grn_no] : null,
            $report->grnItem?->grn?->supplier ? ['Vendor', $report->grnItem->grn->supplier->party_name] : null,
            $report->sampling_qty ? ['Sampling Qty', $report->sampling_qty] : null,
        ]),
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 26%;">Parameter</th>
                <th style="width: 20%;">Specification</th>
                <th class="text-right" style="width: 15%;">Measured Value</th>
                <th class="text-right" style="width: 12%;">Tolerance Min</th>
                <th class="text-right" style="width: 12%;">Tolerance Max</th>
                <th class="text-center" style="width: 11%;">Result</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report->readings as $index => $reading)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $reading->parameter?->parameter }}</td>
                    <td>{{ $reading->parameter?->specification }}</td>
                    <td class="text-right">{{ number_format($reading->measured_value, 4) }}</td>
                    <td class="text-right">{{ $reading->tolerance_min !== null ? number_format($reading->tolerance_min, 4) : '-' }}</td>
                    <td class="text-right">{{ $reading->tolerance_max !== null ? number_format($reading->tolerance_max, 4) : '-' }}</td>
                    <td class="text-center">{{ $reading->result == \App\Models\InspectionReading::RESULT_PASS ? 'PASS' : 'FAIL' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="label">OK Qty</td>
            <td class="value">{{ number_format($report->ok_qty, 3) }}</td>
        </tr>
        <tr>
            <td class="label">Rejected Qty</td>
            <td class="value">{{ number_format($report->rejected_qty, 3) }}</td>
        </tr>
    </table>

    @include('pdf.partials.footer', ['remarks' => null])
</body>
</html>
