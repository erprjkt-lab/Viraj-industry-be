{{--
    Combined Furnace Log Sheet for heats picked on the list: one row per heat,
    across days and furnaces, under the same fixed headings as the screen.
    Expects $heats: FurnaceLogItem collection with lines.item and furnaceLog.furnace
    loaded, already in print order.
--}}
@php
    $num = fn ($value) => $value === null || $value === ''
        ? '—'
        : rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    $time = fn ($value) => $value ? substr((string) $value, 0, 5) : '—';
    $text = fn ($value) => filled($value) ? $value : '—';

    $dates = $heats->map(fn ($heat) => $heat->furnaceLog->log_date)->filter();
    $from = $dates->min();
    $to = $dates->max();
    $period = $from
        ? ($from->equalTo($to) ? $from->format('d-m-Y') : $from->format('d-m-Y') . ' to ' . $to->format('d-m-Y'))
        : '-';

    $furnaces = $heats->map(fn ($heat) => $heat->furnaceLog->furnace?->item_name)->filter()->unique()->values();
    $furnaceLabel = $furnaces->count() > 3 ? $furnaces->count() . ' furnaces' : ($furnaces->implode(', ') ?: '-');
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Furnace Log Sheet - Selected Heats</title>
    @include('pdf.partials.style')
    <style>
        @page { size: A4 landscape; margin: 22px 24px; }

        table.heats { margin-top: 10px; border: 1px solid #000; table-layout: fixed; }
        table.heats th,
        table.heats td { border: 0.75px solid #000; padding: 3px 3px; font-size: 8.5px; word-wrap: break-word; }
        table.heats thead th { font-size: 8px; font-weight: bold; text-align: center; vertical-align: middle; background: #f3f3f3; }
        table.heats tbody td { vertical-align: top; }
        table.heats tbody tr { page-break-inside: avoid; }
        table.heats .num { text-align: right; }
        table.heats .center { text-align: center; }
    </style>
</head>
<body>
    @include('pdf.partials.header', [
        'docTitle' => 'Furnace Log Sheet',
        'numberLabel' => 'Heats',
        'docNumber' => $heats->count(),
        'dateLabel' => 'Printed',
        'docDate' => now()->format('d-m-Y H:i'),
        'status' => null,
        'metaRows' => [
            ['Period', $period],
            ['Furnaces', $furnaceLabel],
        ],
    ])

    <table class="heats">
        <thead>
            <tr>
                <th rowspan="2" style="width: 6%;">Date</th>
                <th rowspan="2" style="width: 8%;">Furnace</th>
                <th rowspan="2" style="width: 2.5%;">Sr.</th>
                <th rowspan="2" style="width: 13%;">Item Name / No.</th>
                <th rowspan="2" style="width: 4.5%;">Heat Code</th>
                <th colspan="6">Melting Quantity, %</th>
                <th rowspan="2" style="width: 4.5%;">Furnace Temp °C</th>
                <th colspan="4">CE Meter</th>
                <th rowspan="2" style="width: 6%;">Mould Box Nos</th>
                <th colspan="3">Time</th>
                <th rowspan="2">Remarks</th>
            </tr>
            <tr>
                <th style="width: 3.8%;">Scrap</th>
                <th style="width: 4%;">Foundry Return</th>
                <th style="width: 4%;">MS (kg)</th>
                <th style="width: 3.5%;">C</th>
                <th style="width: 3.5%;">Si</th>
                <th style="width: 3.5%;">Mn</th>
                <th style="width: 3.5%;">CE</th>
                <th style="width: 3.5%;">C</th>
                <th style="width: 3.5%;">Si</th>
                <th style="width: 3.5%;">H</th>
                <th style="width: 4%;">Loading</th>
                <th style="width: 4%;">Heating</th>
                <th style="width: 4%;">Pouring</th>
            </tr>
        </thead>
        <tbody>
            @foreach($heats as $heat)
                {{-- A heat poured into several items gets one sub-row per item:
                     Item, Heat Code and Mould Box sit on that sub-row, and the
                     heat's own cells span all of them. --}}
                @php
                    $lines = $heat->lines->isNotEmpty() ? $heat->lines->values() : collect([null]);
                    $span = $lines->count();
                @endphp
                @foreach($lines as $index => $line)
                    <tr>
                        @if($index === 0)
                            <td rowspan="{{ $span }}">{{ optional($heat->furnaceLog->log_date)->format('d-m-Y') }}</td>
                            <td rowspan="{{ $span }}">{{ $text($heat->furnaceLog->furnace?->item_name) }}</td>
                            <td rowspan="{{ $span }}" class="center">{{ $heat->sr_no }}</td>
                        @endif
                        <td>{{ $text($line?->item?->item_name) }}</td>
                        <td>{{ $text($line?->heat_code) }}</td>
                        @if($index === 0)
                            <td rowspan="{{ $span }}" class="num">{{ $num($heat->melting_scrap_pct) }}</td>
                            <td rowspan="{{ $span }}" class="num">{{ $num($heat->melting_foundry_return_pct) }}</td>
                            <td rowspan="{{ $span }}" class="num">{{ $num($heat->melting_ms_kg) }}</td>
                            <td rowspan="{{ $span }}" class="num">{{ $num($heat->melting_c) }}</td>
                            <td rowspan="{{ $span }}" class="num">{{ $num($heat->melting_si) }}</td>
                            <td rowspan="{{ $span }}" class="num">{{ $num($heat->melting_mn) }}</td>
                            <td rowspan="{{ $span }}" class="num">{{ $num($heat->furnace_temp) }}</td>
                            <td rowspan="{{ $span }}" class="num">{{ $num($heat->ce_meter) }}</td>
                            <td rowspan="{{ $span }}" class="num">{{ $num($heat->ce_c) }}</td>
                            <td rowspan="{{ $span }}" class="num">{{ $num($heat->ce_si) }}</td>
                            <td rowspan="{{ $span }}" class="num">{{ $num($heat->ce_h) }}</td>
                        @endif
                        <td>{{ $text($line?->mould_box_nos) }}</td>
                        @if($index === 0)
                            <td rowspan="{{ $span }}" class="center">{{ $time($heat->loading_time) }}</td>
                            <td rowspan="{{ $span }}" class="center">{{ $time($heat->heating_time) }}</td>
                            <td rowspan="{{ $span }}" class="center">{{ $time($heat->pouring_time) }}</td>
                            <td rowspan="{{ $span }}">{{ $heat->remarks }}</td>
                        @endif
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    {{-- Left blank to sign by hand: a mixed selection has no single supervisor. --}}
    <table class="signature-table">
        <tr>
            <td>Supervisor</td>
            <td>Prepared By</td>
            <td>Reviewed By</td>
        </tr>
    </table>

    <div class="footer-note">This is a system-generated document.</div>
</body>
</html>
