{{-- Expects: $docTitle, $docNumber, $docDate, $status, $metaRows (array of [label, value]) --}}
@php($company = \App\Models\CompanyInfo::current())
<table class="doc-header-table">
    <tr>
        <td style="width: 55%;">
            <table class="company-block">
                <tr>
                    @if($company->logoUrl())
                        <td class="company-logo-cell">
                            <img src="{{ $company->logoUrl() }}" class="company-logo">
                        </td>
                    @endif
                    <td>
                        <div class="company-name">{{ $company->name }}</div>
                        <div class="company-meta">
                            {{ $company->address_line1 }}<br>
                            {{ $company->address_line2 }}
                            @if($company->gstin)
                                <br>GSTIN: {{ $company->gstin }}
                            @endif
                            @if($company->phone || $company->email)
                                <br>{{ collect([$company->phone, $company->email])->filter()->implode(' | ') }}
                            @endif
                        </div>
                    </td>
                </tr>
            </table>
        </td>
        <td style="width: 45%;">
            <div class="doc-title">{{ $docTitle }}</div>
            <table class="doc-meta-table">
                <tr>
                    <td class="label">No.</td>
                    <td class="value">{{ $docNumber }}</td>
                </tr>
                <tr>
                    <td class="label">Date</td>
                    <td class="value">{{ $docDate }}</td>
                </tr>
                @foreach($metaRows ?? [] as $row)
                    <tr>
                        <td class="label">{{ $row[0] }}</td>
                        <td class="value">{{ $row[1] }}</td>
                    </tr>
                @endforeach
            </table>
            <div style="text-align: right;">
                <span class="doc-status">{{ $status }}</span>
            </div>
        </td>
    </tr>
</table>
<hr class="rule">
