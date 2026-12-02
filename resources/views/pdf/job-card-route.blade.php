{{--
    Job Card — Process Route Report.
    Expects: $jobCard (with item, party, currentProcess, outputLocation loaded),
             $summary (= JobCardMovementService::getProcessSummary() result)
--}}
@php($company = \App\Models\CompanyInfo::current())
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 28px 32px; }
    body { font-family: "DejaVu Serif", "Georgia", serif; color: #1c1c1c; font-size: 10px; }
    table { width: 100%; border-collapse: collapse; }

    .letterhead td { vertical-align: top; padding: 0; }
    .brand-word { font-size: 18px; }
    .brand-sub { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 8px; letter-spacing: 2px; text-transform: uppercase; color: #a9803f; margin-top: 2px; }
    .addr-block { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 8.5px; color: #5c5850; line-height: 1.6; margin-top: 8px; }

    .doc-id-block { text-align: right; }
    .doc-kind { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 9.5px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; }
    .doc-no { font-size: 17px; color: #1f3a5f; margin-top: 2px; }
    .doc-date { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 8.5px; color: #767167; margin-top: 3px; }

    .rule-thick { border-top: 1.4px solid #1c1c1c; margin: 16px 0 2px; }
    .rule-thin { border-top: 0.6px solid #1c1c1c; margin: 0 0 16px; }

    .jc-strip { font-family: "DejaVu Sans", Arial, sans-serif; margin-bottom: 18px; }
    .jc-strip td { padding: 0 20px 10px 0; vertical-align: top; }
    .meta-k { font-size: 7.3px; letter-spacing: 1px; text-transform: uppercase; color: #a39b8a; margin-bottom: 3px; }
    .meta-v { font-size: 10px; font-weight: bold; }
    .meta-v.quiet { font-weight: normal; color: #5c5850; }

    .section-tag {
        font-family: "DejaVu Sans", Arial, sans-serif;
        font-size: 7.8px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase;
        color: #1f3a5f; margin: 18px 0 8px; border-bottom: 0.6px solid #d8d3c7; padding-bottom: 4px;
    }
    .section-tag.rework { color: #a9803f; }

    table.route { font-family: "DejaVu Sans", Arial, sans-serif; margin-bottom: 4px; }
    table.route thead th {
        font-size: 7.2px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;
        color: #a39b8a; text-align: left; padding: 0 8px 6px 0; border-bottom: 1.2px solid #1c1c1c;
    }
    table.route thead th.num { text-align: right; }
    table.route tbody td { font-size: 9px; padding: 6px 8px 6px 0; border-bottom: 0.5px solid #ebe7dd; }
    table.route tbody td.num { text-align: right; }
    table.route tbody tr.current td { font-weight: bold; }

    table.sig { margin-top: 32px; }
    table.sig td {
        font-family: "DejaVu Sans", Arial, sans-serif; font-size: 8px; color: #767167;
        text-transform: uppercase; letter-spacing: 0.5px; border-top: 0.6px solid #1c1c1c;
        padding-top: 6px; width: 33.33%; text-align: center;
    }
    .footer-line { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 7.5px; color: #c2bcab; margin-top: 12px; text-align: center; }
</style>
</head>
<body>
    <table class="letterhead">
        <tr>
            <td style="width: 58%;">
                <div class="brand-word">{{ $company->name }}</div>
                <div class="addr-block">
                    {{ $company->address_line1 }}@if($company->address_line2), {{ $company->address_line2 }}@endif
                    @if($company->gstin)<br>GSTIN: {{ $company->gstin }}@endif
                </div>
            </td>
            <td style="width: 42%;" class="doc-id-block">
                <div class="doc-kind">Process Route Report</div>
                <div class="doc-no">{{ $jobCard->job_card_number }}</div>
                <div class="doc-date">{{ now()->format('d F Y') }}</div>
            </td>
        </tr>
    </table>
    <div class="rule-thick"></div>
    <div class="rule-thin"></div>

    <table class="jc-strip">
        <tr>
            <td><div class="meta-k">Item</div><div class="meta-v">{{ $jobCard->item?->item_name ?? '—' }}</div></td>
            <td><div class="meta-k">Ordered Qty</div><div class="meta-v">{{ rtrim(rtrim((string) $jobCard->ordered_qty, '0'), '.') }}</div></td>
            <td><div class="meta-k">Target Date</div><div class="meta-v quiet">{{ $jobCard->target_date?->format('d M Y') ?? '—' }}</div></td>
            <td><div class="meta-k">Status</div><div class="meta-v quiet">{{ $statusLabel }}</div></td>
        </tr>
        <tr>
            <td><div class="meta-k">Party</div><div class="meta-v quiet">{{ $jobCard->party?->party_name ?? '—' }}</div></td>
            <td><div class="meta-k">Output Store</div><div class="meta-v quiet">{{ $jobCard->outputLocation?->name ?? '—' }}</div></td>
            <td colspan="2"><div class="meta-k">Current Process</div><div class="meta-v quiet">{{ $jobCard->currentProcess?->process_name ?? '—' }}</div></td>
        </tr>
    </table>

    @foreach(['regular' => 'Regular', 'rework' => 'Rework'] as $bucket => $label)
        @if(!empty($summary[$bucket]))
            <div class="section-tag {{ $bucket === 'rework' ? 'rework' : '' }}">{{ $label }}</div>
            <table class="route">
                <thead>
                    <tr>
                        <th>Process</th>
                        <th class="num">Unaccepted</th>
                        <th class="num">In</th>
                        <th class="num">OK</th>
                        <th class="num">Rejected</th>
                        <th class="num">Pending</th>
                        <th class="num">To Move</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($summary[$bucket] as $row)
                        <tr class="{{ $row['current'] ? 'current' : '' }}">
                            <td>{{ $row['sequence_no'] }} · {{ $row['process_name'] }}@if($row['current']) &nbsp;(current)@endif</td>
                            <td class="num">{{ $row['unaccepted'] }}</td>
                            <td class="num">{{ $row['in'] }}</td>
                            <td class="num">{{ $row['ok'] }}</td>
                            <td class="num">{{ $row['rejected'] }}</td>
                            <td class="num">{{ $row['pending'] }}</td>
                            <td class="num">{{ $row['to_move'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach

    <table class="sig">
        <tr><td>Prepared By</td><td>Checked By</td><td>Authorized Signatory</td></tr>
    </table>
    <div class="footer-line">This is a system-generated document · {{ $company->name }}</div>
</body>
</html>
