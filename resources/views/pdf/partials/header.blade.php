{{-- Expects: $docTitle, $docNumber, $docDate, $status, $metaRows (array of [label, value]).
     Optional: $numberLabel (default "No."), $dateLabel (default "Date"). --}}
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
            @if($company->phone || $company->email)
                <div class="classic-company-sub">{{ collect([$company->phone, $company->email])->filter()->implode(' | ') }}</div>
            @endif
        </td>
        <td style="width: 280px; vertical-align: top; padding: 0; text-align: right;">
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

<div class="classic-doc-title">{{ $docTitle }}</div>

<table class="classic-meta-table" style="width: 100%;">
    <tr>
        <td class="label" style="width: 18%;">{{ $numberLabel ?? 'No.' }}</td>
        <td class="value" style="width: 32%;">{{ $docNumber }}</td>
        <td class="label" style="width: 18%;">{{ $dateLabel ?? 'Date' }}</td>
        <td class="value" style="width: 32%;">{{ $docDate }}</td>
    </tr>
    @if(!empty($metaRows))
        @foreach(array_chunk($metaRows, 2) as $pair)
            <tr>
                <td class="label">{{ $pair[0][0] }}</td>
                <td class="value">{{ $pair[0][1] }}</td>
                @if(isset($pair[1]))
                    <td class="label">{{ $pair[1][0] }}</td>
                    <td class="value">{{ $pair[1][1] }}</td>
                @else
                    <td class="label"></td>
                    <td class="value"></td>
                @endif
            </tr>
        @endforeach
    @endif
</table>

@if($status)
    <div style="text-align: right; margin-top: 4px;">
        <span class="doc-status">{{ $status }}</span>
    </div>
@endif
