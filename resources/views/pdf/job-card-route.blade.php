{{--
    Job Card — Process Route Report.
    Expects: $jobCard (with item, party, currentProcess, outputLocation loaded),
             $summary (= JobCardMovementService::getProcessSummary() result)
--}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $jobCard->job_card_number }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @php($company = \App\Models\CompanyInfo::current())

    <table class="classic-header-table">
        <tr>
            <td style="width: 54px; vertical-align: top; padding: 0;">
                @if($company->logoDataUri())
                    <img src="{{ $company->logoDataUri() }}" class="classic-logo">
                @endif
            </td>
            <td style="vertical-align: top; padding: 0;">
                <div class="classic-company-name">{{ $company->name }}</div>
            </td>
            <td style="width: 240px; vertical-align: top; padding: 0; text-align: right;">
                @if($company->gstin)
                    <div class="classic-gstin">GSTIN : {{ $company->gstin }}</div>
                @endif
                <div class="classic-company-meta">
                    {{ $company->address_line1 }}<br>
                    {{ $company->address_line2 }}
                </div>
            </td>
        </tr>
    </table>
    <hr class="classic-rule">

    <div class="classic-doc-title">Process Route Report</div>

    <table class="classic-meta-table" style="width: 100%;">
        <tr>
            <td class="label" style="width: 18%;">Job Card No.</td>
            <td class="value" style="width: 32%;">{{ $jobCard->job_card_number }}</td>
            <td class="label" style="width: 18%;">Date</td>
            <td class="value" style="width: 32%;">{{ now()->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="label">Item</td>
            <td class="value">{{ $jobCard->item?->item_name ?? '-' }}</td>
            <td class="label">Ordered Qty</td>
            <td class="value">{{ rtrim(rtrim((string) $jobCard->ordered_qty, '0'), '.') }}</td>
        </tr>
        <tr>
            <td class="label">Target Date</td>
            <td class="value">{{ $jobCard->target_date?->format('d/m/Y') ?? '-' }}</td>
            <td class="label">Status</td>
            <td class="value">{{ $statusLabel }}</td>
        </tr>
        <tr>
            <td class="label">Party</td>
            <td class="value">{{ $jobCard->party?->party_name ?? '-' }}</td>
            <td class="label">Output Store</td>
            <td class="value">{{ $jobCard->outputLocation?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Current Process</td>
            <td class="value" colspan="3">{{ $jobCard->currentProcess?->process_name ?? '-' }}</td>
        </tr>
    </table>

    @foreach(['regular' => 'Regular', 'rework' => 'Rework'] as $bucket => $label)
        @if(!empty($summary[$bucket]))
            <div class="classic-doc-kind" style="margin-top: 12px; margin-bottom: 4px;">{{ $label }}</div>
            <table class="classic-items">
                <thead>
                    <tr>
                        <th style="width: 34%;">Process</th>
                        <th class="text-right" style="width: 11%;">Unaccepted</th>
                        <th class="text-right" style="width: 11%;">In</th>
                        <th class="text-right" style="width: 11%;">OK</th>
                        <th class="text-right" style="width: 11%;">Rejected</th>
                        <th class="text-right" style="width: 11%;">Pending</th>
                        <th class="text-right" style="width: 11%;">To Move</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($summary[$bucket] as $row)
                        <tr>
                            <td>
                                {{ $row['sequence_no'] }} · {{ $row['process_name'] }}
                                @if($row['current'])
                                    <strong>&nbsp;(current)</strong>
                                @endif
                            </td>
                            <td class="text-right">{{ $row['unaccepted'] }}</td>
                            <td class="text-right">{{ $row['in'] }}</td>
                            <td class="text-right">{{ $row['ok'] }}</td>
                            <td class="text-right">{{ $row['rejected'] }}</td>
                            <td class="text-right">{{ $row['pending'] }}</td>
                            <td class="text-right">{{ $row['to_move'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach

    <table class="signature-table">
        <tr>
            <td>Prepared By</td>
            <td>Checked By</td>
            <td>Authorized Signatory</td>
        </tr>
    </table>

    <div class="footer-note">This is a system-generated document.</div>
</body>
</html>
