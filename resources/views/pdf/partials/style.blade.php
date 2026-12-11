<style>
    @page { margin: 28px 32px; }

    body {
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 10px;
        color: #1a1a1a;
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

    .parties-table td { vertical-align: top; width: 50%; padding: 8px; border: 0.75px solid #ddd; }
    .party-label { font-size: 8px; font-weight: bold; text-transform: uppercase; color: #666; letter-spacing: 0.5px; }
    .party-name { font-size: 11px; font-weight: bold; margin-top: 3px; }
    .party-detail { font-size: 9px; color: #333; line-height: 1.5; margin-top: 2px; }

    .extra-meta-table { margin-top: 10px; }
    .extra-meta-table td { font-size: 9px; padding: 3px 8px; border: 0.75px solid #ddd; }
    .extra-meta-table .label { color: #666; width: 30%; }

    table.items {
        margin-top: 12px;
        border: 0.75px solid #1a1a1a;
    }
    table.items thead th {
        background: #1a1a1a;
        color: #fff;
        font-size: 8.5px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 5px 6px;
        text-align: left;
    }
    table.items tbody td {
        font-size: 9px;
        padding: 5px 6px;
        border-bottom: 0.75px solid #ddd;
        vertical-align: top;
    }
    table.items tbody tr:nth-child(even) { background: #f8f8f8; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .stock-breakdown { font-size: 8px; color: #666; margin-top: 2px; }

    table.totals { margin-top: 8px; width: 45%; margin-left: 55%; }
    table.totals td { font-size: 9.5px; padding: 3px 6px; }
    table.totals .label { color: #444; }
    table.totals .value { text-align: right; }
    table.totals .grand-total td { border-top: 1.5px solid #1a1a1a; font-weight: bold; font-size: 11px; padding-top: 6px; }

    .amount-words { margin-top: 10px; font-size: 9px; }
    .amount-words .label { font-weight: bold; text-transform: uppercase; font-size: 8px; color: #666; margin-right: 4px; }

    .bank-details { margin-top: 8px; font-size: 9px; border: 0.75px solid #ddd; padding: 6px 8px; }
    .bank-details .label { font-weight: bold; text-transform: uppercase; font-size: 8px; color: #666; display: block; margin-bottom: 2px; }

    .remarks-box { margin-top: 16px; font-size: 9px; }
    .remarks-box .label { font-weight: bold; text-transform: uppercase; font-size: 8px; color: #666; }
    .remarks-box .value { margin-top: 3px; color: #333; }

    .signature-table { margin-top: 36px; }
    .signature-table td { font-size: 9px; padding-top: 28px; border-top: 0.75px solid #999; width: 33%; text-align: center; color: #555; }

    .footer-note { position: fixed; bottom: -14px; left: 0; right: 0; font-size: 7.5px; color: #999; text-align: center; }
</style>
