<style>
    @page { size: A4; margin: 28px 32px; }

    body {
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 11.5px;
        color: #000;
    }

    table { width: 100%; border-collapse: collapse; }

    .doc-header-table td { vertical-align: top; padding: 0; }

    .company-block td { vertical-align: top; padding: 0; }
    .company-logo-cell { width: 46px; padding-right: 8px !important; }
    .company-logo { max-width: 42px; max-height: 42px; }
    .company-name { font-size: 16px; font-weight: bold; color: #1a1a1a; }
    .company-meta { font-size: 9px; color: #444; line-height: 1.5; margin-top: 2px; }
    .footer-signature-image { max-height: 30px; max-width: 90px; }

    .doc-title { font-size: 15px; font-weight: bold; text-align: right; text-transform: uppercase; letter-spacing: 0.5px; }
    .doc-status {
        display: inline-block;
        font-size: 9px;
        font-weight: bold;
        padding: 2px 8px;
        border: 1px solid #1a1a1a;
        border-radius: 3px;
        margin-top: 4px;
    }

    .doc-meta-table { margin-top: 4px; }
    .doc-meta-table td { font-size: 9px; padding: 1px 0; text-align: right; }
    .doc-meta-table .label { color: #555; padding-right: 6px; }
    .doc-meta-table .value { font-weight: bold; }

    hr.rule { border: none; border-top: 1.5px solid #1a1a1a; margin: 10px 0; }
    hr.rule-light { border: none; border-top: 0.75px solid #ccc; margin: 10px 0; }

    .parties-table { border-collapse: collapse; border: 1.25px solid #000; }
    .parties-table td { vertical-align: top; width: 50%; padding: 8px; border: 0.75px solid #000; }
    .party-label { font-size: 9px; font-weight: bold; text-transform: uppercase; color: #222; letter-spacing: 0.5px; }
    .party-name { font-size: 12px; font-weight: bold; margin-top: 3px; }
    .party-detail { font-size: 10px; color: #111; line-height: 1.5; margin-top: 2px; }

    .extra-meta-table { margin-top: 10px; }
    .extra-meta-table td { font-size: 10px; padding: 3px 8px; border: 0.75px solid #000; }
    .extra-meta-table .label { color: #222; width: 30%; }

    table.items {
        margin-top: 12px;
        border: 1px solid #000;
    }
    table.items thead th {
        background: #fff;
        color: #000;
        font-size: 10px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 5px 6px;
        border: 0.75px solid #000;
        text-align: left;
    }
    table.items tbody td {
        font-size: 10.5px;
        padding: 5px 6px;
        border: 0.75px solid #000;
        vertical-align: top;
    }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .stock-breakdown { font-size: 9px; color: #333; margin-top: 2px; }

    table.totals { margin-top: 8px; width: 45%; margin-left: 55%; border: 1.25px solid #000; }
    table.totals td { font-size: 10.5px; padding: 4px 6px; border-bottom: 0.75px solid #ccc; }
    table.totals .label { color: #111; }
    table.totals .value { text-align: right; }
    table.totals .grand-total td { border-top: 1.25px solid #000; border-bottom: none; font-weight: bold; font-size: 12.5px; padding-top: 6px; }

    .amount-words { margin-top: 10px; font-size: 10.5px; }
    .amount-words .label { font-weight: bold; text-transform: uppercase; font-size: 9px; color: #222; margin-right: 4px; }

    .bank-details { margin-top: 8px; font-size: 10px; border: 0.75px solid #000; padding: 6px 8px; }
    .bank-details .label { font-weight: bold; text-transform: uppercase; font-size: 9px; color: #222; display: block; margin-bottom: 2px; }

    .remarks-box { margin-top: 16px; font-size: 10px; }
    .remarks-box .label { font-weight: bold; text-transform: uppercase; font-size: 9px; color: #222; }
    .remarks-box .value { margin-top: 3px; color: #111; }

    .signature-table { margin-top: 36px; }
    .signature-table td { font-size: 10px; padding-top: 28px; border-top: 0.75px solid #777; width: 33%; text-align: center; color: #222; }

    .footer-note { position: fixed; bottom: -14px; left: 0; right: 0; font-size: 7.5px; color: #999; text-align: center; }

    /* ---- Classic bordered theme (tax invoice / weight-slip style) ---- */
    .classic-box { border: 1.25px solid {{ $themeColor ?? '#15306b' }}; }
    .classic-header-table td { vertical-align: top; padding: 0; }
    .classic-logo-cell { width: 54px; padding-right: 8px !important; }
    .classic-logo { max-width: 50px; max-height: 50px; }
    .classic-company-name { font-size: 17px; font-weight: bold; color: {{ $themeColor ?? '#15306b' }}; letter-spacing: 0.2px; white-space: nowrap; }
    .classic-company-sub { font-size: 10px; font-weight: bold; color: #222; text-transform: uppercase; letter-spacing: 1px; }
    .classic-gstin { font-size: 10px; font-weight: bold; color: {{ $themeColor ?? '#15306b' }}; text-align: right; }
    .classic-company-meta { font-size: 9px; color: #111; line-height: 1.4; margin-top: 0; text-align: right; }
    hr.classic-rule { border: none; border-top: 1.5px solid {{ $themeColor ?? '#15306b' }}; margin: 4px 0; }

    .classic-doc-title { text-align: center; font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; padding: 4px 0; border-bottom: 1px solid #000; margin-bottom: 8px; }
    .classic-doc-kind { text-align: left; font-size: 10px; font-weight: bold; text-transform: uppercase; color: #222; }
    .classic-copy-label { text-align: right; font-size: 10px; font-style: italic; color: #222; }

    .classic-meta-table { border-collapse: collapse; border: 1.25px solid #000; }
    .classic-meta-table td { font-size: 10.5px; padding: 4px 8px; }
    .classic-meta-table .ms-cell { border-right: 1.25px solid #000; vertical-align: top; padding: 6px 8px; }
    .classic-meta-table .label { color: #222; width: 32%; }
    .classic-meta-table .value { font-weight: bold; }

    table.classic-items { margin-top: 10px; border: 1px solid #000; }
    table.classic-items thead th { background: #fff; color: #000; font-size: 10px; font-weight: bold; text-transform: uppercase; padding: 5px 6px; border: 0.75px solid #000; text-align: left; }
    table.classic-items tbody td { font-size: 10.5px; padding: 5px 6px; border: 0.75px solid #000; vertical-align: top; }

    table.classic-summary-wrap { margin-top: 8px; border: 1.25px solid #000; border-collapse: collapse; }
    table.classic-summary-wrap td { vertical-align: top; padding: 0; }
    .classic-summary-left { width: 58%; border-right: 1.25px solid #000; }
    .classic-summary-right { width: 42%; }

    table.classic-gst-summary { width: 100%; }
    table.classic-gst-summary td, table.classic-gst-summary th { border-bottom: 0.75px solid #ccc; font-size: 10px; padding: 4px 6px; }
    table.classic-gst-summary th { background: #f3f3f3; font-weight: bold; text-transform: uppercase; border-bottom: 0.75px solid #000; }

    table.classic-totals { width: 100%; }
    table.classic-totals td { font-size: 11px; padding: 4px 6px; border-bottom: 0.75px solid #ccc; }
    table.classic-totals .label { color: #111; }
    table.classic-totals .value { text-align: right; font-weight: bold; }
    table.classic-totals .classic-grand td { border-top: 1.25px solid #000; border-bottom: none; font-size: 12.5px; font-weight: bold; padding-top: 6px; }

    .classic-words { margin-top: 8px; font-size: 10.5px; font-style: italic; }

    .classic-bank-box { margin-top: 10px; font-size: 10px; border: 0.75px solid #000; padding: 6px 8px; width: 100%; }
    .classic-bank-box .label { font-weight: bold; text-transform: uppercase; font-size: 9px; color: #222; display: block; margin-bottom: 2px; }

    .classic-terms { margin-top: 10px; font-size: 9.5px; color: #111; width: 55%; }
    .classic-terms .label { font-weight: bold; text-transform: uppercase; font-size: 9.5px; margin-bottom: 3px; display: block; }
    .classic-terms ol { margin: 0; padding-left: 14px; }
    .classic-terms li { margin-bottom: 2px; }

    .classic-signatory { margin-top: 10px; text-align: right; font-size: 10.5px; font-weight: bold; color: {{ $themeColor ?? '#15306b' }}; }

    /* ---- Weight-slip / gate-pass theme ---- */
    .slip-title-block { text-align: center; }
    .slip-company-name { font-size: 19px; font-weight: bold; color: {{ $themeColor ?? '#15306b' }}; letter-spacing: 0.3px; white-space: nowrap; }
    .slip-company-sub { font-size: 10.5px; font-weight: bold; color: #222; letter-spacing: 1.5px; }
    .slip-company-meta { font-size: 10.5px; color: #111; margin-top: 4px; line-height: 1.6; }

    table.slip-meta-table { margin-top: 8px; }
    table.slip-meta-table td { border: 1.25px solid #000; padding: 6px 8px; vertical-align: middle; }
    .slip-ms-cell { width: 65%; }
    .slip-ms-label { font-size: 10.5px; font-weight: bold; }
    .slip-ms-value { font-size: 13px; font-weight: bold; margin-top: 10px; border-bottom: 0.75px solid #777; padding-bottom: 14px; }
    .slip-no-date-cell { width: 35%; }
    .slip-no-date-cell table td { border: none; padding: 3px 0; font-size: 11.5px; }
    .slip-no-date-cell .label { font-weight: bold; width: 40%; }
    .slip-no-date-cell .value { font-weight: bold; border-bottom: 0.75px solid #777; }

    table.slip-items { margin-top: 0; border: 1.25px solid #000; border-top: none; }
    table.slip-items thead th { background: #fff; border: 1.25px solid #000; border-top: none; font-size: 10.5px; font-weight: bold; text-transform: uppercase; padding: 6px; text-align: center; }
    table.slip-items .slip-no-col { width: 8%; text-align: center; }
    table.slip-items .slip-particulars-col { width: 62%; }
    table.slip-items .slip-weight-col { width: 30%; text-align: center; }
    table.slip-items tbody td { border-left: 1.25px solid #000; border-right: 1.25px solid #000; font-size: 11px; padding: 8px 10px; vertical-align: top; }
    table.slip-items tbody tr:last-child td { border-bottom: 1.25px solid #000; }
    table.slip-items .slip-total-row td { font-weight: bold; border-top: 1.25px solid #000; }

    table.slip-footer-table { margin-top: 0; }
    table.slip-footer-table td { border: 1.25px solid #000; border-top: none; font-size: 10.5px; padding: 8px; vertical-align: top; }
    .slip-footer-left { width: 60%; }
    .slip-footer-left div { margin-bottom: 14px; border-bottom: 0.75px solid #777; padding-bottom: 2px; }
    .slip-footer-right { width: 40%; text-align: right; font-weight: bold; color: {{ $themeColor ?? '#15306b' }}; }
</style>
