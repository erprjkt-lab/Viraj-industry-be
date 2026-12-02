{{-- Expects: $party, $gstin, $stateCode, $gstType --}}
<table class="parties-table">
    <tr>
        <td>
            <div class="party-label">Bill To / Ship To</div>
            <div class="party-name">{{ $party->party_name ?? '-' }}</div>
            <div class="party-detail">
                @if($party?->address)
                    {{ $party->address }}<br>
                @endif
                {{ collect([$party->city ?? null, $party->pincode ?? null])->filter()->implode(' - ') }}
                @if($party?->mobile)
                    <br>Phone: {{ $party->mobile }}
                @endif
                @if($party?->email)
                    <br>Email: {{ $party->email }}
                @endif
            </div>
        </td>
        <td>
            <div class="party-label">Tax Details</div>
            <div class="party-detail" style="margin-top: 10px;">
                GSTIN: {{ $gstin ?: '-' }}<br>
                Place of Supply (State Code): {{ $stateCode ?: '-' }}<br>
                GST Type: {{ $gstType ?: '-' }}
            </div>
        </td>
    </tr>
</table>
