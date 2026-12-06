<style>
    .doc-page { max-width: 880px; margin: 0 auto; padding: 4px 0 40px; }
    .doc-toolbar { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
    .doc-back { display: inline-block; font-size: 13px; color: var(--mahad-muted); text-decoration: none; margin-bottom: 6px; }
    .doc-back:hover { color: var(--mahad-primary); }
    .doc-title { font-size: var(--mahad-font-size-page-title); margin: 0 0 4px; line-height: 1.2; }
    .doc-sub { color: var(--mahad-muted); font-size: 13.5px; margin: 0; max-width: 560px; }
    .doc-actions { display: flex; gap: 10px; flex-wrap: wrap; }

    .doc-callout { display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap; background: var(--mahad-primary-soft); border: 1px solid #b7e1c4; color: #065f46; border-radius: var(--radius-md); padding: 14px 18px; margin-bottom: 18px; font-size: 13.5px; }
    .doc-callout strong { display: block; margin-bottom: 2px; }

    .doc-paper { background: #fff; border: 1px solid var(--mahad-border); border-radius: var(--radius-md); box-shadow: var(--shadow-md); padding: 40px 48px; color: var(--mahad-text); font-size: 13.5px; line-height: 1.6; }
    .doc-kop { display: flex; align-items: center; gap: 14px; padding-bottom: 14px; border-bottom: 3px double var(--mahad-primary); margin-bottom: 22px; }
    .doc-kop img { width: 56px; height: 56px; object-fit: contain; border-radius: 50%; }
    .doc-kop-title { font-weight: 700; font-size: 16px; letter-spacing: .3px; color: var(--mahad-primary); }
    .doc-kop-sub { font-size: 12.5px; color: var(--mahad-muted); }
    .doc-heading { text-align: center; margin: 0 0 6px; font-size: 17px; letter-spacing: .4px; text-transform: uppercase; line-height: 1.35; }
    .doc-meta { display: flex; justify-content: center; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 13px; color: var(--mahad-muted); margin-bottom: 22px; }
    .doc-chip { display: inline-block; padding: 3px 11px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #ecfdf5; color: #047857; }
    .doc-chip.is-info { background: var(--mahad-info-soft); color: #0369a1; }
    .doc-chip.is-warn { background: var(--mahad-warning-soft); color: #b45309; }
    .doc-chip.is-bad { background: var(--mahad-danger-soft); color: #b91c1c; }

    .doc-section-title { font-size: 12.5px; text-transform: uppercase; letter-spacing: .7px; color: var(--mahad-primary); font-weight: 700; margin: 24px 0 8px; }
    .doc-grid { display: grid; grid-template-columns: 210px 1fr; margin: 0; border: 1px solid var(--mahad-border); border-radius: 10px; overflow: hidden; }
    .doc-grid dt, .doc-grid dd { margin: 0; padding: 9px 14px; border-bottom: 1px solid var(--mahad-border); }
    .doc-grid dt { background: #f8fafc; color: var(--mahad-muted); font-weight: 600; }
    .doc-grid dt:nth-last-of-type(1), .doc-grid dd:nth-last-of-type(1) { border-bottom: 0; }

    .doc-table { width: 100%; border-collapse: collapse; border: 1px solid var(--mahad-border); border-radius: 10px; overflow: hidden; font-size: 13px; }
    .doc-table th { background: #f8fafc; color: var(--mahad-muted); text-align: left; font-weight: 600; padding: 9px 14px; border-bottom: 1px solid var(--mahad-border); }
    .doc-table td { padding: 9px 14px; border-bottom: 1px solid var(--mahad-border); word-break: break-word; }
    .doc-table tbody tr:nth-child(even) td { background: #fafcfd; }
    .doc-table tr:last-child td { border-bottom: 0; }

    .doc-list { margin: 8px 0 18px 20px; padding: 0; }
    .doc-list li { margin-bottom: 8px; text-align: justify; }
    .doc-ttd { display: flex; justify-content: space-between; gap: 24px; margin-top: 26px; page-break-inside: avoid; }
    .doc-ttd > div { width: 46%; text-align: center; }
    .doc-ttd-space { height: 78px; }
    .doc-meterai { width: 130px; height: 76px; border: 1px dashed #94a3b8; margin: 10px auto; display: flex; align-items: center; justify-content: center; font-size: 11px; color: #94a3b8; text-align: center; line-height: 1.3; }
    .doc-foot { margin-top: 26px; padding-top: 10px; border-top: 1px dashed var(--mahad-border-strong); font-size: 12px; color: var(--mahad-muted); display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; }

    @media (max-width: 640px) {
        .doc-paper { padding: 22px 18px; }
        .doc-grid { grid-template-columns: 1fr; }
        .doc-grid dt { border-bottom: 0; padding-bottom: 2px; }
        .doc-ttd { flex-direction: column; align-items: center; }
        .doc-ttd > div { width: 100%; }
        .doc-table { display: block; overflow-x: auto; }
    }
    @media print {
        .public-header, .site-footer, .no-print, .banner-demo, .alert-box { display: none !important; }
        body { background: #fff !important; }
        .container-main { padding: 0 !important; max-width: none !important; margin: 0 !important; }
        .doc-page { max-width: none; padding: 0; }
        .doc-paper { border: 0; box-shadow: none; border-radius: 0; padding: 0; }
        .doc-grid, .doc-table { break-inside: avoid; }
        @page { size: A4; margin: 15mm; }
    }
</style>
