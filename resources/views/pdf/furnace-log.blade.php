<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Furnace Log FL-{{ $furnaceLog->id }}</title>
    @include('pdf.partials.style')
</head>
<body>
    @include('pdf.partials.header', [
        'docTitle' => 'Furnace Log Sheet',
        'docNumber' => 'FL-' . $furnaceLog->id,
        'docDate' => optional($furnaceLog->log_date)->toFormattedDateString(),
        'status' => $furnaceLog->furnace?->item_name ?? '—',
        'metaRows' => array_filter([
            ['Grade', $furnaceLog->grade?->name ?? '-'],
            ['Supervisor', $furnaceLog->supervisor?->name ?? '-'],
        ]),
    ])

    <table class="items">
        <thead>
            <tr>
                <th style="width: 3%;">Sr</th>
                <th style="width: 10%;">Item / Heat</th>
                <th class="text-right" style="width: 6%;">Scrap %</th>
                <th class="text-right" style="width: 6%;">Return %</th>
                <th class="text-right" style="width: 6%;">MS (kg)</th>
                <th class="text-right" style="width: 5%;">C</th>
                <th class="text-right" style="width: 5%;">SI</th>
                <th class="text-right" style="width: 5%;">Mn</th>
                <th class="text-right" style="width: 7%;">Temp °C</th>
                <th class="text-right" style="width: 5%;">CE</th>
                <th class="text-right" style="width: 5%;">CE-C</th>
                <th class="text-right" style="width: 5%;">CE-SI</th>
                <th class="text-right" style="width: 5%;">CE-H</th>
                <th style="width: 8%;">Mould Box</th>
                <th style="width: 6%;">Load</th>
                <th style="width: 6%;">Heat</th>
                <th style="width: 6%;">Pour</th>
                <th style="width: 8%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach($furnaceLog->items as $item)
                <tr>
                    <td>{{ $item->sr_no }}</td>
                    <td>
                        {{-- One line per item the heat was poured into. --}}
                        @foreach($item->lines as $line)
                            <div>
                                {{ $line->item?->item_name }}
                                <div class="stock-breakdown">{{ $line->heat_code }}</div>
                            </div>
                        @endforeach
                    </td>
                    <td class="text-right">{{ $item->melting_scrap_pct }}</td>
                    <td class="text-right">{{ $item->melting_foundry_return_pct }}</td>
                    <td class="text-right">{{ $item->melting_ms_kg }}</td>
                    <td class="text-right">{{ $item->melting_c }}</td>
                    <td class="text-right">{{ $item->melting_si }}</td>
                    <td class="text-right">{{ $item->melting_mn }}</td>
                    <td class="text-right">{{ $item->furnace_temp }}</td>
                    <td class="text-right">{{ $item->ce_meter }}</td>
                    <td class="text-right">{{ $item->ce_c }}</td>
                    <td class="text-right">{{ $item->ce_si }}</td>
                    <td class="text-right">{{ $item->ce_h }}</td>
                    <td>
                        @foreach($item->lines as $line)
                            <div>{{ $line->mould_box_nos }}</div>
                        @endforeach
                    </td>
                    <td>{{ $item->loading_time }}</td>
                    <td>{{ $item->heating_time }}</td>
                    <td>{{ $item->pouring_time }}</td>
                    <td>{{ $item->remarks }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="signature-table">
        <tr>
            <td>Supervisor<br>{{ $furnaceLog->supervisor?->name ?? '' }}</td>
            <td>Prepared By<br>{{ $furnaceLog->preparer?->name ?? '' }}</td>
            <td>Reviewed By<br>{{ $furnaceLog->reviewer?->name ?? '' }}</td>
        </tr>
    </table>

    <div class="footer-note">This is a system-generated document.</div>
</body>
</html>
