{{--
    Shared shop-floor tag shell — one partial drives all 10 tag kinds.
    Expects:
      $kindLabel   string   e.g. "GRN Batch", "Travel", "Rejected"
      $stripeColor string   hex, e.g. "#1f3a5f"
      $title       string   headline (item name / process move / etc.)
      $sub         string   one-line context under the title
      $fields      array    up to 4 of ['label' => ..., 'value' => ...]
      $performedBy array|null  ['type' => 'inhouse'|'outsource', 'name' => ..., 'role' => ...]
      $docNo       string   bottom-left identifier
      $status      array|null ['label' => ..., 'tone' => 'ok'|'warn']
      $qrValue     string   payload encoded into the QR (a URL or doc reference)
--}}
@php($company = \App\Models\CompanyInfo::current())
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    {{-- The label stock is physically 90x56mm — that can't change. dompdf's
    page-break calculation for this layout is sensitive right at that
    boundary (a few mm of slack that "should" fit can still spill onto a
    blank second page), so every block below is kept deliberately tight
    rather than sized to exactly fill the page. --}}
    @page { margin: 2mm; size: 90mm 56mm; }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body {
        font-family: Arial, "Helvetica Neue", "DejaVu Sans", sans-serif;
        color: #1c1c1c;
        line-height: 1;
    }

    .tag {
        position: relative;
        width: 100%;
        border: 1px solid #1c1c1c;
        padding: 5px 6px 4px 8px;
    }
    .stripe {
        position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
        background: {{ $stripeColor }};
    }
    .top-row { width: 100%; }
    .co-logo { width: 14px; vertical-align: middle; padding-right: 3px !important; }
    .co-logo img { max-width: 12px; max-height: 12px; display: block; }
    .co {
        font-family: "DejaVu Sans", Arial, sans-serif;
        font-size: 8.5px; font-weight: bold; color: #15306b;
        vertical-align: middle;
    }
    .kind {
        font-size: 7.5px; font-weight: bold; letter-spacing: 0.5px; text-transform: uppercase; color: #fff;
        background: {{ $stripeColor }}; padding: 1.5px 5px; border-radius: 2px;
    }
    .title { font-size: 11.5px; font-weight: bold; margin-top: 2px; }
    .sub { font-size: 7px; color: #8a8575; text-transform: uppercase; letter-spacing: 0.3px; margin-top: 1px; }

    .fields { width: 100%; margin-top: 3px; }
    .fields td { width: 50%; padding: 1px 6px 1px 0; vertical-align: top; }
    .f-k { font-size: 6px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; color: #a39b8a; }
    .f-v { font-size: 9px; font-weight: bold; }

    .perf { margin-top: 3px; border-top: 1px solid #e3ded0; padding-top: 3px; }
    .perf-pill {
        font-size: 6.5px; font-weight: bold; letter-spacing: 0.3px; text-transform: uppercase;
        color: #fff; padding: 2px 5px; border-radius: 2px;
    }
    .perf-pill.inhouse { background: #1f3a5f; }
    .perf-pill.outsource { background: #9c5a2e; }
    .perf-name { font-size: 8.5px; font-weight: bold; }
    .perf-role { font-weight: normal; color: #8a8575; font-size: 7px; text-transform: uppercase; }

    .bottom-row { width: 100%; margin-top: 3px; }
    .doc-no { font-size: 6.3px; color: #a39b8a; }
    .status-stamp {
        font-size: 7.5px; font-weight: bold; letter-spacing: 0.3px; text-transform: uppercase;
        padding: 1.5px 5px; border-radius: 2px; border: 1.2px solid;
    }
    .status-stamp.ok { color: #2f6b4f; border-color: #2f6b4f; }
    .status-stamp.warn { color: #9c5a2e; border-color: #9c5a2e; }
</style>
</head>
<body>
    <div class="tag">
        <div class="stripe"></div>
        <table class="top-row"><tr>
            @if($company->logoDataUri())
                <td class="co-logo"><img src="{{ $company->logoDataUri() }}"></td>
            @endif
            <td class="co">{{ $company->name }}</td>
            <td style="text-align: right;"><span class="kind">{{ $kindLabel }}</span></td>
        </tr></table>

        <div class="title">{{ $title }}</div>
        <div class="sub">{{ $sub }}</div>

        <table class="fields">
            @foreach(array_chunk($fields, 2) as $row)
                <tr>
                    @foreach($row as $field)
                        <td>
                            <div class="f-k">{{ $field['label'] }}</div>
                            <div class="f-v">{{ $field['value'] }}</div>
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </table>

        @if($performedBy)
            <table class="perf"><tr>
                <td style="width: 1%; white-space: nowrap;">
                    <span class="perf-pill {{ $performedBy['type'] }}">{{ $performedBy['type'] === 'inhouse' ? 'In-house' : 'Outsource' }}</span>
                </td>
                <td style="padding-left: 6px;">
                    <span class="perf-name">{{ $performedBy['name'] }}</span>
                    @if(!empty($performedBy['role']))
                        <span class="perf-role"> {{ $performedBy['role'] }}</span>
                    @endif
                </td>
            </tr></table>
        @endif

        <table class="bottom-row"><tr>
            <td style="vertical-align: bottom;">
                <div class="doc-no">{{ $docNo }}</div>
                @if($status)
                    <span class="status-stamp {{ $status['tone'] }}">{{ $status['label'] }}</span>
                @endif
            </td>
            <td style="width: 1%; text-align: right; vertical-align: bottom;">
                <img src="{{ $qrDataUri }}" width="34" height="34" style="display: block;">
            </td>
        </tr></table>
    </div>
</body>
</html>
