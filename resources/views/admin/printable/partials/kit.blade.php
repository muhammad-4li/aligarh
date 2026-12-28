{{--
  The print kit for every printed page: A4 paper, colours kept, headers repeated on each page,
  rows never split, and a Print / Close bar on screen only. Reports that use the new letterhead
  also set the "pk" body class, which restyles their headings and tables for easy reading.
--}}
<style>
    /* Paper size only for reports in the new style, so fee vouchers and ID cards keep their own layout. */
    @page pk { size: A4; margin: 10mm 10mm 14mm; }
    @page pk-wide { size: A4 landscape; margin: 8mm 8mm 12mm; }
    body.pk { page: pk; }
    body.pk.pk-wide { page: pk-wide; }
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    @media print {
        thead { display: table-header-group; }
        tfoot { display: table-footer-group; }
        tr, img { page-break-inside: avoid; break-inside: avoid; }
        a[href]:after { content: none !important; }
        .pk-toolbar { display: none !important; }
    }

    .pk-toolbar { position: fixed; top: 12px; right: 12px; z-index: 1000; display: flex; gap: 8px; font-family: Inter, 'Segoe UI', Arial, sans-serif; }
    .pk-toolbar button { border: 1px solid #0B2A4A; border-radius: 6px; padding: 6px 14px; font-size: 13px; font-weight: 600; cursor: pointer; background: #fff; color: #0B2A4A; }
    .pk-toolbar button.pk-primary { background: #0B2A4A; color: #fff; }
    .pk-toolbar button:focus-visible { outline: 2px solid #E3A83B; outline-offset: 2px; }

    body.pk { font-family: Inter, 'Segoe UI', Arial, sans-serif; color: #111827; font-size: 12px; background: #fff; }
    .pk .container-fluid { max-width: 1100px; margin: 0 auto; padding: 16px 16px 40px; }
    .pk .row { margin: 0; }
    .pk-letterhead { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; padding-bottom: 8px; margin-bottom: 10px; border-bottom: 2px solid #0B2A4A; }
    .pk-school { display: flex; align-items: center; gap: 12px; }
    .pk-logo { width: 54px; height: 54px; object-fit: contain; }
    .pk-name { font-size: 18px; font-weight: 700; color: #0B2A4A; line-height: 1.2; }
    .pk-branch { font-size: 13px; font-weight: 600; color: #7a5310; }
    .pk-small { font-size: 11px; color: #4b5563; line-height: 1.35; }
    .pk-printed { text-align: right; white-space: nowrap; }

    /* The report's title lines. The first one is the report's name. */
    .pk h4 { font-size: 13px; font-weight: 600; margin: 4px 0; color: #111827; }
    .pk .pk-letterhead + h4, .pk .pk-letterhead ~ h4.text-center:first-of-type { font-size: 15px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #0B2A4A; }
    .pk hr { border: 0; border-top: 1px solid #cbd5e1; margin: 12px 0 6px; }

    .pk .table { width: 100%; margin-bottom: 12px; border-collapse: collapse; }
    .pk .table-bordered, .pk .table-bordered > thead > tr > th, .pk .table-bordered > tbody > tr > td, .pk .table-bordered > tbody > tr > th, .pk .table-bordered > tfoot > tr > td, .pk .table-bordered > tfoot > tr > th { border: 1px solid #94a3b8 !important; }
    .pk .table > thead > tr > th, .pk .table > tbody > tr > td, .pk .table > tbody > tr > th, .pk .table > tfoot > tr > td, .pk .table > tfoot > tr > th { padding: 4px 6px !important; vertical-align: middle; line-height: 1.35; }
    .pk table > thead, .pk .table-bordered > thead > tr > th { background: #e8edf3 !important; color: #0B2A4A !important; font-weight: 600; }
    .pk .table-bordered > tbody > tr:nth-child(even) > td { background: #f6f8fa; }
    .pk .table-bordered > tfoot > tr > td, .pk .table-bordered > tfoot > tr > th { font-weight: 700; background: #f1f5f9; }

    .pk-footer { margin-top: 16px; padding-top: 4px; border-top: 1px solid #cbd5e1; display: flex; justify-content: space-between; font-size: 9px; color: #6b7280; font-family: Inter, 'Segoe UI', Arial, sans-serif; }
    .pk-footer strong { color: #0B2A4A; }
    @media print {
        body.pk { font-size: 10.5px; }
        .pk .container-fluid { max-width: none; padding: 0 0 10mm; }
        .pk-footer { position: fixed; bottom: 0; left: 0; right: 0; background: #fff; }
    }
</style>
