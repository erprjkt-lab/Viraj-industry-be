{{-- Expects: $remarks --}}
@php($company = \App\Models\CompanyInfo::current())
@if($remarks)
    <div class="remarks-box">
        <div class="label">Remarks</div>
        <div class="value">{{ $remarks }}</div>
    </div>
@endif

<table class="signature-table">
    <tr>
        <td>Prepared By</td>
        <td>Checked By</td>
        <td>
            @if($company->footerImageDataUri())
                <img src="{{ $company->footerImageDataUri() }}" class="footer-signature-image"><br>
            @endif
            Authorized Signatory
        </td>
    </tr>
</table>

<div class="footer-note">This is a system-generated document.</div>
