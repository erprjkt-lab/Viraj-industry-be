{{--
    Blank row that stretches an items table so the totals and signatures sit
    at the bottom of the page. FullPagePdf picks $fillerHeight; $cols is the
    table's column count.
--}}
@if(($fillerHeight ?? 0) > 0)
    <tr class="filler-row">
        @for($c = 0; $c < $cols; $c++)
            <td @if($c === 0) style="height: {{ $fillerHeight }}px;" @endif></td>
        @endfor
    </tr>
@endif
