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
    @page { margin: 6mm; size: 90mm 56mm; }
    body { margin: 0; font-family: Arial, "Helvetica Neue", "DejaVu Sans", sans-serif; color: #1c1c1c; }

    .tag {
        position: relative;
        width: 100%;
        border: 1px solid #1c1c1c;
        padding: 10px 10px 7px 14px;
    }
    .stripe {
        position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
        background: {{ $stripeColor }};
    }
    .top-row { width: 100%; }
    .co {
        font-family: "Georgia", "Times New Roman", "DejaVu Serif", serif;
        font-size: 9px; font-style: italic; color: #5c5850;
    }
    .kind {
        font-size: 8px; font-weight: bold; letter-spacing: 0.5px; text-transform: uppercase; color: #fff;
        background: {{ $stripeColor }}; padding: 2px 6px; border-radius: 2px;
    }
    .title { font-size: 12.5px; font-weight: bold; margin-top: 5px; }
    .sub { font-size: 7.5px; color: #8a8575; text-transform: uppercase; letter-spacing: 0.3px; margin-top: 1px; }

    .fields { width: 100%; margin-top: 8px; }
    .fields td { width: 50%; padding: 3px 6px 3px 0; vertical-align: top; }
    .f-k { font-size: 6.3px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; color: #a39b8a; }
    .f-v { font-size: 10px; font-weight: bold; margin-top: 1px; }

    .perf { margin-top: 7px; border-top: 1px solid #e3ded0; padding-top: 6px; }
    .perf-pill {
        font-size: 6.8px; font-weight: bold; letter-spacing: 0.3px; text-transform: uppercase;
        color: #fff; padding: 2.5px 6px; border-radius: 2px;
    }
    .perf-pill.inhouse { background: #1f3a5f; }
    .perf-pill.outsource { background: #9c5a2e; }
    .perf-name { font-size: 9px; font-weight: bold; }
    .perf-role { font-weight: normal; color: #8a8575; font-size: 7.4px; text-transform: uppercase; }

    .bottom-row { width: 100%; margin-top: 7px; }
    .doc-no { font-size: 6.6px; color: #a39b8a; }
    .status-stamp {
        font-size: 8px; font-weight: bold; letter-spacing: 0.3px; text-transform: uppercase;
        padding: 2px 6px; border-radius: 2px; border: 1.2px solid;
    }
    .status-stamp.ok { color: #2f6b4f; border-color: #2f6b4f; }
    .status-stamp.warn { color: #9c5a2e; border-color: #9c5a2e; }
</style>
</head>
<body>
    <div class="tag">
        <div class="stripe"></div>
        <table class="top-row"><tr>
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
                <img src="{{ $qrDataUri }}" width="38" height="38">
            </td>
        </tr></table>
    </div>
</body>
</html>
