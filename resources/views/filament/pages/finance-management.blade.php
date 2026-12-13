<x-filament-panels::page>
    @php
        $tabs = [
            'overview' => 'Overview',
            'fiscal-years' => 'Fiscal Years',
            'accounts' => 'Chart of Accounts',
            'journal-entries' => 'Journal Entries',
            'general-ledger' => 'General Ledger',
            'trial-balance' => 'Trial Balance',
            'income-statement' => 'Income Statement',
            'balance-sheet' => 'Balance Sheet',
            'cash-flow' => 'Cash Flow',
            'financial-reports' => 'Financial Reports',
        ];

        $can = fn (string $permission): bool => auth()->user()?->can($permission) ?? false;
        $money = fn ($amount): string => number_format((float) ($amount ?? 0), 2);
    @endphp

    <style>
        .fm-wrap { display:grid; gap:1.25rem; }
        .fm-tabs { display:flex; flex-wrap:wrap; gap:.5rem; border-bottom:1px solid rgb(148 163 184 / .25); padding-bottom:1rem; }
        .fm-tab { padding:.6rem .9rem; border-radius:.6rem; font-size:.85rem; font-weight:600; background:rgb(148 163 184 / .10); color:inherit; }
        .fm-tab.active { background:#1d4ed8; color:white; }
        .fm-panel { border:1px solid rgb(148 163 184 / .25); border-radius:.85rem; padding:1rem; background:var(--fi-section-bg, transparent); }
        .fm-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:1rem; }
        .fm-field { display:grid; gap:.35rem; min-width:0; }
        .fm-field label { font-size:.82rem; font-weight:600; }
        .fm-input { width:100%; border:1px solid rgb(148 163 184 / .45); border-radius:.5rem; padding:.6rem .7rem; background:transparent; color:inherit; }
        .fm-button { display:inline-flex; align-items:center; justify-content:center; gap:.4rem; border-radius:.5rem; padding:.55rem .85rem; font-size:.82rem; font-weight:600; background:#1d4ed8; color:white; cursor:pointer; }
        .fm-button.secondary { background:rgb(148 163 184 / .18); color:inherit; }
        .fm-button.success { background:#15803d; color:white; }
        .fm-button.warning { background:#b45309; color:white; }
        .fm-button.danger { background:#b91c1c; color:white; }
        .fm-actions { display:flex; flex-wrap:wrap; gap:.45rem; }
        .fm-table-wrap { overflow-x:auto; }
        .fm-table { width:100%; border-collapse:collapse; font-size:.83rem; }
        .fm-table th,.fm-table td { padding:.7rem .65rem; border-bottom:1px solid rgb(148 163 184 / .2); text-align:left; vertical-align:top; white-space:nowrap; }
        .fm-table th { font-weight:700; background:rgb(148 163 184 / .08); }
        .fm-muted { color:rgb(148 163 184); font-size:.78rem; }
        .fm-stat { border:1px solid rgb(148 163 184 / .25); border-radius:.8rem; padding:1rem; }
        .fm-stat strong { display:block; font-size:1.55rem; margin-top:.3rem; }
        .fm-title { font-size:1.05rem; font-weight:750; margin-bottom:.9rem; }
        .fm-error { color:#dc2626; font-size:.78rem; }
        .fm-status { display:inline-block; border-radius:999px; padding:.2rem .55rem; font-size:.72rem; font-weight:700; background:rgb(148 163 184 / .18); }
        .fm-form-actions { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:1rem; }

        .fm-coa-hero { background:linear-gradient(120deg, rgb(30 64 175 / .10), rgb(14 116 144 / .06)); }
        .fm-coa-brand { display:flex; align-items:center; gap:1rem; }
        .fm-coa-brand img { width:64px; height:64px; object-fit:contain; border-radius:.75rem; background:white; padding:.25rem; }
        .fm-coa-brand .fm-title { margin:.15rem 0; }
        .fm-coa-summary,.fm-coa-section-heading { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.75rem; }
        .fm-coa-summary { margin-top:1rem; }
        .fm-coa-filters { margin:1rem 0; padding:1rem; border-radius:.7rem; background:rgb(148 163 184 / .07); }
        .fm-coa-table th { position:sticky; top:0; z-index:1; }
        .fm-coa-detail { border-color:rgb(37 99 235 / .45); }
        .fm-coa-detail .fm-stat strong { font-size:1rem; overflow-wrap:anywhere; }
        @media (max-width:640px) { .fm-coa-brand { align-items:flex-start; } .fm-coa-brand img { width:48px; height:48px; } .fm-coa-summary { align-items:flex-start; } }

        @media (max-width:640px) { .fm-panel { padding:.75rem; } .fm-tab { padding:.5rem .65rem; } }
    
    /* FINANCE MANAGEMENT PROFESSIONAL UI */
    .fm-wrap {
        gap: 1.5rem;
        max-width: 100%;
    }

    .fm-tabs {
        position: sticky;
        top: 0;
        z-index: 20;
        padding: .75rem;
        border: 1px solid rgb(148 163 184 / .22);
        border-radius: .9rem;
        background: var(--fi-body-bg, var(--bg, white));
        box-shadow: 0 4px 18px rgb(15 23 42 / .05);
    }

    .fm-tab {
        border: 1px solid transparent;
        transition: background .18s ease, border-color .18s ease,
                    transform .18s ease;
    }

    .fm-tab:hover {
        border-color: rgb(59 130 246 / .35);
        transform: translateY(-1px);
    }

    .fm-tab.active {
        background: #1d4ed8;
        border-color: #1d4ed8;
        box-shadow: 0 3px 10px rgb(29 78 216 / .2);
    }

    .fm-panel {
        padding: 1.25rem;
        border-radius: 1rem;
        box-shadow: 0 3px 14px rgb(15 23 42 / .035);
        min-width: 0;
    }

    .fm-title {
        letter-spacing: -.025em;
        line-height: 1.35;
    }

    .fm-muted {
        line-height: 1.55;
    }

    .fm-grid {
        gap: 1rem;
    }

    .fm-field {
        align-content: start;
    }

    .fm-field label {
        line-height: 1.4;
        letter-spacing: .01em;
    }

    .fm-input {
        min-height: 42px;
        border-radius: .65rem;
        transition: border-color .15s ease, box-shadow .15s ease;
    }

    .fm-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgb(37 99 235 / .13);
    }

    textarea.fm-input {
        min-height: 90px;
        resize: vertical;
    }

    .fm-button {
        min-height: 38px;
        border: 1px solid transparent;
        border-radius: .65rem;
        padding: .58rem .9rem;
        transition: filter .15s ease, transform .15s ease,
                    box-shadow .15s ease;
    }

    .fm-button:hover {
        filter: brightness(1.06);
        transform: translateY(-1px);
        box-shadow: 0 3px 9px rgb(15 23 42 / .12);
    }

    .fm-button:focus-visible,
    .fm-tab:focus-visible {
        outline: 3px solid rgb(59 130 246 / .4);
        outline-offset: 2px;
    }

    .fm-button:disabled {
        opacity: .55;
        cursor: not-allowed;
        transform: none;
    }

    .fm-actions {
        align-items: center;
    }

    .fm-form-actions {
        padding-top: .9rem;
        border-top: 1px solid rgb(148 163 184 / .18);
    }

    .fm-table-wrap {
        width: 100%;
        border: 1px solid rgb(148 163 184 / .2);
        border-radius: .8rem;
        background: var(--fi-section-bg, transparent);
    }

    .fm-table {
        min-width: 720px;
    }

    .fm-table th {
        padding: .85rem .75rem;
        color: inherit;
        font-size: .75rem;
        letter-spacing: .045em;
        text-transform: uppercase;
    }

    .fm-table td {
        padding: .8rem .75rem;
        line-height: 1.5;
    }

    .fm-table tbody tr {
        transition: background .12s ease;
    }

    .fm-table tbody tr:hover {
        background: rgb(148 163 184 / .07);
    }

    .fm-table td strong {
        font-weight: 700;
    }

    .fm-stat {
        min-width: 0;
        padding: 1.1rem;
        border-radius: .85rem;
        background: linear-gradient(
            145deg,
            rgb(148 163 184 / .07),
            transparent
        );
    }

    .fm-stat strong {
        font-size: clamp(1.15rem, 2vw, 1.65rem);
        font-weight: 750;
        letter-spacing: -.035em;
        overflow-wrap: anywhere;
        font-variant-numeric: tabular-nums;
    }

    .fm-status {
        padding: .3rem .65rem;
        border: 1px solid rgb(148 163 184 / .2);
        letter-spacing: .025em;
        white-space: nowrap;
    }

    /* Chart of Accounts */
    .fm-coa-hero {
        position: relative;
        overflow: hidden;
        border-color: rgb(37 99 235 / .2);
        background:
            radial-gradient(circle at 95% 5%, rgb(14 116 144 / .13), transparent 35%),
            linear-gradient(120deg, rgb(30 64 175 / .09), rgb(14 116 144 / .045));
    }

    .fm-coa-brand img {
        box-shadow: 0 4px 15px rgb(15 23 42 / .1);
    }

    .fm-coa-summary {
        gap: .65rem;
    }

    .fm-coa-filters {
        border: 1px solid rgb(148 163 184 / .16);
        border-radius: .85rem;
    }

    .fm-coa-table td:first-child {
        color: #2563eb;
        font-variant-numeric: tabular-nums;
    }

    .fm-coa-detail {
        background: linear-gradient(145deg, rgb(37 99 235 / .055), transparent);
    }

    /* Journal entry editor */
    .fm-panel .fm-panel {
        background: rgb(148 163 184 / .045);
        border-style: dashed;
        box-shadow: none;
    }

    /* Financial report result sections */
    .fm-panel > .fm-grid + .fm-table-wrap,
    .fm-panel > .fm-grid + .fm-grid {
        margin-top: 1.15rem;
    }

    .fm-error {
        display: block;
        line-height: 1.45;
    }

    @media (max-width: 768px) {
        .fm-tabs {
            position: static;
        }

        .fm-panel {
            padding: .9rem;
        }

        .fm-table {
            min-width: 680px;
        }

        .fm-coa-summary {
            align-items: flex-start;
        }

        .fm-form-actions .fm-button {
            flex: 1 1 auto;
        }
    }

    @media (max-width: 480px) {
        .fm-coa-brand {
            gap: .7rem;
        }

        .fm-coa-brand img {
            width: 44px;
            height: 44px;
        }

        .fm-button {
            padding: .5rem .65rem;
            font-size: .78rem;
        }

        .fm-stat {
            padding: .85rem;
        }
    }


    /* CHART OF ACCOUNTS TABLE LAYOUT FIX */
    .fm-coa-table {
        width: 100%;
        min-width: 1120px;
        table-layout: fixed;
        border-collapse: separate;
        border-spacing: 0;
    }

    .fm-coa-table th,
    .fm-coa-table td {
        padding: .7rem .65rem;
        vertical-align: middle;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .fm-coa-table th:nth-child(1),
    .fm-coa-table td:nth-child(1) {
        width: 90px;
    }

    .fm-coa-table th:nth-child(2),
    .fm-coa-table td:nth-child(2) {
        width: 205px;
    }

    .fm-coa-table th:nth-child(3),
    .fm-coa-table td:nth-child(3) {
        width: 145px;
    }

    .fm-coa-table th:nth-child(4),
    .fm-coa-table td:nth-child(4) {
        width: 180px;
    }

    .fm-coa-table th:nth-child(5),
    .fm-coa-table td:nth-child(5) {
        width: 90px;
    }

    .fm-coa-table th:nth-child(6),
    .fm-coa-table td:nth-child(6) {
        width: 100px;
    }

    .fm-coa-table th:nth-child(7),
    .fm-coa-table td:nth-child(7) {
        width: 100px;
        text-align: center;
    }

    .fm-coa-table th:nth-child(8),
    .fm-coa-table td:nth-child(8) {
        width: 210px;
    }

    .fm-coa-table td:nth-child(2) strong {
        display: block;
        line-height: 1.4;
    }

    .fm-coa-table td:nth-child(2) .fm-muted,
    .fm-coa-table td:nth-child(3) .fm-muted {
        display: block;
        margin-top: .2rem;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .fm-coa-table td:nth-child(8) {
        white-space: nowrap;
    }

    .fm-coa-table .fm-actions {
        display: flex;
        flex-flow: row nowrap;
        align-items: center;
        justify-content: flex-start;
        gap: .35rem;
        white-space: nowrap;
    }

    .fm-coa-table .fm-actions .fm-button {
        flex: 0 0 auto;
        min-height: 34px;
        padding: .42rem .62rem;
        font-size: .75rem;
        white-space: nowrap;
    }

    .fm-coa-table tbody tr:hover {
        background: rgb(59 130 246 / .045);
    }

    .fm-coa-table tbody td {
        height: auto;
    }

    .fm-coa-table .fm-status {
        white-space: nowrap;
    }

    .fm-coa-table-wrap {
        overflow-x: auto;
        max-width: 100%;
        scrollbar-width: thin;
    }

    @media (max-width: 768px) {
        .fm-coa-table {
            min-width: 1120px;
        }

        .fm-coa-table .fm-actions {
            flex-wrap: nowrap;
        }
    }


    /* CHART OF ACCOUNTS HEADER BORDER WIDTH AND ACTION COLORS */

    .fm-coa-table {
        min-width: 1180px;
        table-layout: fixed;
        border: 1px solid #cbd5e1;
        border-radius: .75rem;
        overflow: hidden;
    }

    /* Header appearance and clear column separators */
    .fm-coa-table thead th {
        background: #e2e8f0;
        color: #1e293b;
        font-size: .73rem;
        font-weight: 800;
        letter-spacing: .045em;
        line-height: 1.4;
        text-align: left;
        vertical-align: middle;
        padding: .95rem .7rem;
        border: 1px solid #cbd5e1;
        border-bottom: 2px solid #94a3b8;
        white-space: normal;
    }

    /* Visible vertical and horizontal cell borders */
    .fm-coa-table tbody td {
        border-right: 1px solid #e2e8f0;
        border-bottom: 1px solid #cbd5e1;
        padding: .8rem .7rem;
        vertical-align: middle;
        line-height: 1.45;
    }

    .fm-coa-table tbody td:last-child,
    .fm-coa-table thead th:last-child {
        border-right: 0;
    }

    .fm-coa-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .fm-coa-table tbody tr:nth-child(even) {
        background: rgb(148 163 184 / .045);
    }

    .fm-coa-table tbody tr:hover {
        background: rgb(59 130 246 / .075);
    }

    /* Balanced column widths */
    .fm-coa-table th:nth-child(1),
    .fm-coa-table td:nth-child(1) {
        width: 105px;
    }

    .fm-coa-table th:nth-child(2),
    .fm-coa-table td:nth-child(2) {
        width: 210px;
    }

    .fm-coa-table th:nth-child(3),
    .fm-coa-table td:nth-child(3) {
        width: 155px;
    }

    .fm-coa-table th:nth-child(4),
    .fm-coa-table td:nth-child(4) {
        width: 185px;
    }

    .fm-coa-table th:nth-child(5),
    .fm-coa-table td:nth-child(5) {
        width: 95px;
    }

    .fm-coa-table th:nth-child(6),
    .fm-coa-table td:nth-child(6) {
        width: 105px;
    }

    .fm-coa-table th:nth-child(7),
    .fm-coa-table td:nth-child(7) {
        width: 110px;
        text-align: center;
    }

    .fm-coa-table th:nth-child(8),
    .fm-coa-table td:nth-child(8) {
        width: 215px;
    }

    /* Account code */
    .fm-coa-table tbody td:first-child strong {
        color: #1d4ed8;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
    }

    /* COA action buttons: explicit classes, independent of button order */
    .fm-coa-table .fm-actions {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
        align-items: center;
        gap: .4rem;
    }

    .fm-coa-table .fm-actions .fm-button {
        flex: 0 0 auto;
        min-width: 48px;
        min-height: 35px;
        padding: .42rem .62rem;
        border: 1px solid transparent;
        border-radius: .5rem;
        font-size: .74rem;
        font-weight: 750;
        white-space: nowrap;
        box-shadow: none;
    }

    .fm-coa-table .fm-coa-view-btn {
        background: #2563eb;
        color: #fff;
        border-color: #1d4ed8;
    }

    .fm-coa-table .fm-coa-view-btn:hover {
        background: #1e40af;
    }

    .fm-coa-table .fm-coa-edit-btn {
        background: #d97706;
        color: #fff;
        border-color: #b45309;
    }

    .fm-coa-table .fm-coa-edit-btn:hover {
        background: #b45309;
    }

    .fm-coa-table .fm-coa-delete-btn {
        background: #dc2626;
        color: #fff;
        border-color: #b91c1c;
    }

    .fm-coa-table .fm-coa-delete-btn:hover {
        background: #991b1b;
    }

    .fm-coa-table-wrap {
        border: 1px solid #cbd5e1;
        border-radius: .8rem;
        overflow-x: auto;
    }

    @media (max-width: 768px) {
        .fm-coa-table {
            min-width: 1180px;
        }
    }


    /* CHART OF ACCOUNTS VIEW MODAL */
    .fm-coa-modal-backdrop {
        position: fixed !important;
        inset: 0 !important;
        z-index: 99999 !important;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
        overflow-y: auto;
        background: rgb(15 23 42 / .72);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }

    .fm-coa-modal {
        position: relative;
        width: min(820px, 100%);
        max-height: 85vh;
        overflow-y: auto;
        padding: 1.5rem;
        border: 1px solid rgb(148 163 184 / .3);
        border-top: 4px solid #2563eb;
        border-radius: 1rem;
        background: #fff;
        color: #0f172a;
        box-shadow: 0 24px 70px rgb(0 0 0 / .35);
        animation: fm-coa-modal-in .18s ease-out;
    }

    .fm-coa-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        padding-bottom: 1rem;
        margin-bottom: 1.1rem;
        border-bottom: 1px solid rgb(148 163 184 / .3);
    }

    .fm-coa-modal-close {
        flex-shrink: 0;
        background: #dc2626 !important;
        color: #fff !important;
        border-color: #dc2626 !important;
    }

    .fm-coa-modal-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .85rem;
    }

    .fm-coa-modal-grid .fm-stat {
        min-width: 0;
        padding: .9rem;
        border: 1px solid rgb(148 163 184 / .2);
        border-radius: .7rem;
        background: #f8fafc;
    }

    .fm-coa-modal-grid .fm-stat strong {
        display: block;
        margin-top: .4rem;
        font-size: .95rem;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    @keyframes fm-coa-modal-in {
        from { opacity: 0; transform: translateY(10px) scale(.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    @media (max-width: 640px) {
        .fm-coa-modal-backdrop {
            align-items: flex-start;
            padding: .65rem;
        }

        .fm-coa-modal {
            max-height: 92vh;
            padding: 1rem;
        }

        .fm-coa-modal-header {
            flex-direction: column;
        }

        .fm-coa-modal-grid {
            grid-template-columns: 1fr;
        }
    }

    /* CHART OF ACCOUNTS PAGINATION */
    .fm-coa-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .8rem;
        padding-top: 1rem;
        margin-top: .9rem;
        border-top: 1px solid #cbd5e1;
    }

    .fm-coa-pagination-links {
        min-width: 0;
    }

    .fm-coa-pagination-links nav {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .35rem;
    }

    @media (max-width: 640px) {
        .fm-coa-pagination {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    /* JOURNAL ENTRIES - PROFESSIONAL UI */
    .fm-journal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 1.25rem;
    }

    .fm-journal-intro {
        max-width: 850px;
        line-height: 1.65;
    }

    .fm-journal-section {
        display: grid;
        gap: 1.15rem;
    }

    .fm-journal-lines {
        display: grid;
        gap: .85rem;
    }

    .fm-journal-line {
        position: relative;
        padding: 1rem;
        border: 1px solid rgb(148 163 184 / .24);
        border-radius: .85rem;
        background: rgb(148 163 184 / .035);
    }

    .fm-journal-line-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .5rem;
        margin-bottom: .9rem;
    }

    .fm-journal-line-number {
        font-size: .82rem;
        font-weight: 750;
        letter-spacing: .01em;
    }

    .fm-journal-amount-debit .fm-input {
        border-color: rgb(37 99 235 / .35);
    }

    .fm-journal-amount-credit .fm-input {
        border-color: rgb(22 163 74 / .35);
    }

    .fm-journal-register-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .75rem;
        margin-bottom: 1rem;
    }

    .fm-journal-register-heading .fm-title {
        margin-bottom: 0;
    }

    .fm-journal-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 5.5rem;
        border-radius: 999px;
        padding: .3rem .65rem;
        font-size: .7rem;
        font-weight: 750;
        text-transform: capitalize;
        background: rgb(148 163 184 / .15);
        border: 1px solid rgb(148 163 184 / .25);
    }

    .fm-journal-status.draft {
        color: #64748b;
    }

    .fm-journal-status.submitted {
        color: #1d4ed8;
        background: rgb(37 99 235 / .08);
    }

    .fm-journal-status.approved {
        color: #15803d;
        background: rgb(22 163 74 / .08);
    }

    .fm-journal-status.posted {
        color: #047857;
        background: rgb(16 185 129 / .10);
    }

    .fm-journal-status.rejected,
    .fm-journal-status.cancelled {
        color: #b91c1c;
        background: rgb(220 38 38 / .08);
    }

    .fm-journal-reversal {
        border-color: rgb(217 119 6 / .45);
        background: rgb(217 119 6 / .035);
    }

    @media (max-width: 640px) {
        .fm-journal-line {
            padding: .8rem;
        }

        .fm-journal-header {
            display: grid;
        }
    }


    /* JOURNAL REGISTER FILTERS AND TABLE */
    .fm-journal-filters {
        display: grid;
        grid-template-columns: minmax(220px, 2fr) minmax(180px, 1fr) auto;
        align-items: end;
        gap: .9rem;
        margin: 1rem 0;
        padding: 1rem;
        border: 1px solid rgb(148 163 184 / .25);
        border-radius: .85rem;
        background: rgb(148 163 184 / .055);
    }

    .fm-filter-actions {
        display: flex;
        align-items: end;
        min-height: 42px;
    }

    .fm-journal-table-wrap {
        border: 1px solid rgb(100 116 139 / .42);
        border-radius: .8rem;
        overflow: auto;
    }

    .fm-journal-table {
        min-width: 980px;
        border-collapse: separate;
        border-spacing: 0;
    }

    .fm-journal-table thead th {
        color: #fff;
        background: #1e3a8a;
        border-right: 1px solid rgb(255 255 255 / .18);
        border-bottom: 2px solid #1d4ed8;
        padding: .9rem .75rem;
    }

    .fm-journal-table thead th:last-child,
    .fm-journal-table tbody td:last-child {
        border-right: 0;
    }

    .fm-journal-table tbody td {
        border-right: 1px solid rgb(148 163 184 / .28);
        border-bottom: 1px solid rgb(148 163 184 / .32);
    }

    .fm-journal-table tbody tr:last-child td {
        border-bottom: 0;
    }


    .fm-journal-table tbody tr:nth-child(even) {
        background: rgb(148 163 184 / .035);
    }

    .fm-journal-table tbody tr:hover {
        background: rgb(59 130 246 / .075);
    }

    .fm-journal-table th,
    .fm-journal-table td {
        padding: .8rem .75rem;
        vertical-align: middle;
    }

    .fm-journal-table th:nth-child(1) { min-width: 125px; }
    .fm-journal-table th:nth-child(2) { min-width: 105px; }
    .fm-journal-table th:nth-child(3) { min-width: 190px; }
    .fm-journal-table th:nth-child(4) { min-width: 125px; }
    .fm-journal-table th:nth-child(5),
    .fm-journal-table th:nth-child(6) { min-width: 125px; }
    .fm-journal-table th:nth-child(7) { min-width: 110px; }
    .fm-journal-table th:nth-child(8) { min-width: 150px; }

    .fm-journal-empty {
        padding: 1.5rem !important;
        text-align: center;
        color: #64748b;
    }

    .fm-journal-pagination {
        margin-top: 1rem;
    }

    .fm-journal-pagination-links nav a,
    .fm-journal-pagination-links nav span[aria-current],
    .fm-journal-pagination-links nav span[aria-disabled] {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2.2rem;
        min-height: 2.2rem;
        padding: .35rem .65rem;
        border: 1px solid #cbd5e1;
        border-radius: .5rem;
        text-decoration: none;
        font-size: .85rem;
    }

    .fm-journal-pagination-links nav a:hover {
        background: #eff6ff;
        border-color: #3b82f6;
    }

    .fm-journal-pagination-links nav span[aria-current] {
        color: #fff;
        background: #1e3a8a;
        border-color: #1e3a8a;
    }

    .fm-journal-pagination-links nav span[aria-disabled] {
        opacity: .5;
    }

    @media (max-width: 700px) {
        .fm-journal-filters {
            grid-template-columns: 1fr;
        }

        .fm-filter-actions .fm-button {
            width: 100%;
        }
    }

</style>

    <div class="fm-wrap">
        <nav class="fm-tabs" aria-label="Finance Management sections">
            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    class="fm-tab {{ $activeTab === $key ? 'active' : '' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </nav>

        {{-- OVERVIEW --}}
        @if ($activeTab === 'overview')
            @if ($can('ViewAny:FinanceManagement'))
                @php
                    $overview = $this->overviewData();
                @endphp
                <section class="fm-grid">
                    @foreach ([
                        'Fiscal Years' => $overview['fiscal_years'],
                        'Open Fiscal Years' => $overview['open_fiscal_years'],
                        'Active Postable Accounts' => $overview['accounts'],
                        'Draft Journals' => $overview['draft_entries'],
                        'Awaiting Approval' => $overview['pending_approval'],
                        'Posted Journals' => $overview['posted_entries'],
                    ] as $label => $value)
                        <div class="fm-stat">
                            <span class="fm-muted">{{ $label }}</span>
                            <strong>{{ number_format($value) }}</strong>
                        </div>
                    @endforeach
                </section>
                <section class="fm-panel">
                    <h2 class="fm-title">Finance Management</h2>
                    <p class="fm-muted">
                        Manage fiscal years, chart of accounts, journal entries and financial statements.
                        Ledger balances and financial reports are calculated from posted journal entries only.
                    </p>
                </section>

                <section class="fm-panel">
                    <h2 class="fm-title">Cash and Bank</h2>
                    <p class="fm-muted">
                        Each Cash, Bank and Mobile Money account has its own balance.
                        The total combines these balances. Only posted journal entries affect these figures.
                    </p>

                    <div class="fm-grid">
                        @forelse ($overview['cash_bank_balances'] as $cashAccount)
                            <div class="fm-stat">
                                <span class="fm-muted">
                                    {{ $cashAccount['code'] }} — {{ $cashAccount['name'] }}
                                </span>
                                <strong>ETB {{ number_format($cashAccount['balance'], 2) }}</strong>
                            </div>
                        @empty
                            <div class="fm-stat">
                                <span class="fm-muted">Cash and Bank Accounts</span>
                                <strong>No active accounts found</strong>
                            </div>
                        @endforelse

                        <div class="fm-stat">
                            <span class="fm-muted">Total Cash &amp; Bank</span>
                            <strong>ETB {{ number_format($overview['cash_bank_total'], 2) }}</strong>
                        </div>
                    </div>
                </section>

                @if ($can('Create:JournalEntry'))
<section class="fm-panel" style="margin-bottom:1rem" x-data="{ transferOpen: false }">
                        <div class="fm-journal-header">
                            <div>
                                <h2 class="fm-title">Simple Transfer</h2>
                                <p class="fm-muted">
                                    Transfer money between two accounts. The system automatically
                                    creates the matching debit and credit journal lines.
                                    Saving creates a Draft only; it does not update ledger balances.
                                </p>
                            </div>

                            <button
                                type="button"
                                class="fm-button"
                                @click="transferOpen = !transferOpen"
                                :aria-expanded="transferOpen.toString()"
                            >
                                <span x-text="transferOpen ? 'Hide Form' : 'Open Transfer'"></span>
                            </button>
                        </div>

                        <div x-show="transferOpen" x-collapse>
                        <div class="fm-grid">
                            <div class="fm-field">
                                <label>Fiscal Year</label>
                                <select class="fm-input" wire:model="transferData.fiscal_year_id">
                                    <option value="">Select Fiscal Year</option>
                                    @foreach ($this->openFiscalYears() as $year)
                                        <option value="{{ $year->id }}">
                                            {{ $year->name }}
                                            ({{ $year->starts_on->format('Y-m-d') }} — {{ $year->ends_on->format('Y-m-d') }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('transferData.fiscal_year_id')
                                    <span class="fm-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="fm-field">
                                <label>Transfer Date</label>
                                <input
                                    type="date"
                                    class="fm-input"
                                    wire:model="transferData.entry_date"
                                >
                                @error('transferData.entry_date')
                                    <span class="fm-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="fm-field">
                                <label>From Account</label>
                                <select class="fm-input" wire:model="transferData.from_account_id">
                                    <option value="">Select Source Account</option>
                                    @foreach ($this->cashBankAccounts() as $account)
                                        <option value="{{ $account->id }}">
                                            {{ $account->code }} — {{ $account->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('transferData.from_account_id')
                                    <span class="fm-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="fm-field">
                                <label>To Account</label>
                                <select class="fm-input" wire:model="transferData.to_account_id">
                                    <option value="">Select Destination Account</option>
                                    @foreach ($this->cashBankAccounts() as $account)
                                        <option value="{{ $account->id }}">
                                            {{ $account->code }} — {{ $account->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('transferData.to_account_id')
                                    <span class="fm-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="fm-field">
                                <label>Amount</label>
                                <input
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    class="fm-input"
                                    wire:model="transferData.amount"
                                    placeholder="0.00"
                                >
                                @error('transferData.amount')
                                    <span class="fm-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="fm-field">
                                <label>Description</label>
                                <input
                                    type="text"
                                    class="fm-input"
                                    wire:model="transferData.description"
                                    placeholder="e.g. Transfer from cash to bank"
                                >
                                @error('transferData.description')
                                    <span class="fm-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="fm-stat" style="margin-top:1rem">
                            <span class="fm-muted">Reference</span>
                            <strong style="font-size:.95rem">Automatically generated</strong>
                            <span class="fm-muted">
                                Example: TR-{{ now()->format('Y') }}-0001.
                                You do not need to enter a reference or debit/credit amounts.
                            </span>
                        </div>

                        <div class="fm-form-actions">
                            <button
                                type="button"
                                class="fm-button"
                                wire:click="saveTransferDraft"
                                wire:loading.attr="disabled"
                                wire:target="saveTransferDraft"
                            >
                                <span wire:loading.remove wire:target="saveTransferDraft">
                                    Save Transfer Draft
                                </span>
                                <span wire:loading wire:target="saveTransferDraft">
                                    Saving...
                                </span>
                            </button>
                        </div>

                        </div>
                    </section>
                @endif

            @else
                <div class="fm-panel">You do not have permission to view the finance overview.</div>
            @endif
        @endif

        {{-- FISCAL YEARS --}}
        @if ($activeTab === 'fiscal-years')
            @if ($can('ViewAny:FiscalYear'))
                <section class="fm-panel">
                    <h2 class="fm-title">{{ $editingFiscalYearId ? 'Edit Fiscal Year' : 'Create Fiscal Year' }}</h2>
                    <p class="fm-muted">Define the accounting period used for journal entries and financial reports. Fiscal-year date ranges must not overlap. The end date must be on or after the start date.</p>

                    @if ($can('Create:FiscalYear') || ($editingFiscalYearId && $can('Update:FiscalYear')))
                        <div class="fm-grid">
                            <div class="fm-field">
                                <label>Fiscal Year Name</label>
                                <input class="fm-input" wire:model="fiscalYearData.name" placeholder="e.g. 2026/2027">
                                <span class="fm-muted">Use a clear academic/accounting year label, such as 2026/2027.</span>
                                @error('fiscalYearData.name') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>Start Date</label>
                                <input type="date" class="fm-input" wire:model="fiscalYearData.starts_on">
                                <span class="fm-muted">First date included in this accounting period.</span>
                                @error('fiscalYearData.starts_on') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>End Date</label>
                                <input type="date" class="fm-input" wire:model="fiscalYearData.ends_on">
                                <span class="fm-muted">Last date included in this accounting period.</span>
                                @error('fiscalYearData.ends_on') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>Notes</label>
                                <input class="fm-input" wire:model="fiscalYearData.notes" placeholder="Optional notes">
                                @error('fiscalYearData.notes') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div class="fm-form-actions">
                            <button type="button" class="fm-button" wire:click="saveFiscalYear">
                                {{ $editingFiscalYearId ? 'Update Fiscal Year' : 'Create Fiscal Year' }}
                            </button>
                            @if ($editingFiscalYearId)
                                <button type="button" class="fm-button secondary" wire:click="resetFiscalYearForm">Cancel Edit</button>
                            @endif
                        </div>
                    @endif
                </section>

                <section class="fm-panel">
                    <h2 class="fm-title">Fiscal Year Register</h2>
                    <div class="fm-table-wrap">
                        <table class="fm-table">
                            <thead>
                                <tr>
                                    <th>Name</th><th>Start</th><th>End</th><th>Status</th>
                                    <th>Journal Entries</th><th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->fiscalYears() as $year)
                                    <tr>
                                        <td>{{ $year->name }}</td>
                                        <td>{{ $year->starts_on?->format('Y-m-d') }}</td>
                                        <td>{{ $year->ends_on?->format('Y-m-d') }}</td>
                                        <td><span class="fm-status">{{ ucfirst($year->status) }}</span></td>
                                        <td>{{ $year->journal_entries_count }}</td>
                                        <td>
                                            <div class="fm-actions">
                                                @if ($year->isOpen() && $can('Update:FiscalYear'))
                                                    <button class="fm-button secondary" wire:click="editFiscalYear({{ $year->id }})">Edit</button>
                                                @endif
                                                @if ($year->isOpen() && $can('Close:FiscalYear'))
                                                    <button class="fm-button warning" wire:click="closeFiscalYear({{ $year->id }})" wire:confirm="Close this fiscal year? New journal entries cannot be posted to it.">Close</button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6">No fiscal years have been created.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @else
                <div class="fm-panel">You do not have permission to view fiscal years.</div>
            @endif
        @endif

        {{-- CHART OF ACCOUNTS --}}
        @if ($activeTab === 'accounts')
            @if ($can('ViewAny:ChartOfAccount'))
                @php
                    $accounts = $this->accounts();
                @endphp
                <section class="fm-panel fm-coa-hero">
                    <div class="fm-coa-brand">
                        <img src="{{ asset('images/logo.jpg') }}" alt="Madrasa Ifaa Islaamaa" onerror="this.style.display='none'">
                        <div>
                            <span class="fm-muted">MADRASA IFAA ISLAAMAA</span>
                            <h2 class="fm-title">Chart of Accounts</h2>
                            <p class="fm-muted">Professional account register and financial classification.</p>
                        </div>
                    </div>
                    <div class="fm-coa-summary">
                        <span class="fm-status">Accounts: {{ $accounts->total() }}</span>
                        @if ($can('Create:ChartOfAccount'))
                            <button type="button" class="fm-button" wire:click="openNewAccountForm">
                                + New Account
                            </button>
                        @endif
                    </div>
                </section>

                @if ($accountFormOpen && ($can('Create:ChartOfAccount') || ($editingAccountId && $can('Update:ChartOfAccount'))))
                    <section class="fm-panel fm-coa-form">
                        <div class="fm-coa-section-heading">
                            <div>
                                <h2 class="fm-title">{{ $editingAccountId ? 'Edit Account' : 'Create New Account' }}</h2>
                                <p class="fm-muted">Account codes are assigned automatically and existing codes cannot be changed.</p>
                            </div>
                            <button type="button" class="fm-button secondary" wire:click="resetAccountForm">Hide Form ✕</button>
                        </div>

                        <div class="fm-grid">
                            <div class="fm-field">
                                <label>Account Code</label>
                                <input class="fm-input" value="{{ $editingAccountId ? $accountData['code'] : 'Generated automatically when saved' }}" readonly>
                                <small class="fm-muted">{{ $editingAccountId ? 'Permanent account code.' : 'Generated sequentially according to account type.' }}</small>
                            </div>
                            <div class="fm-field">
                                <label>Account Name *</label>
                                <input class="fm-input" wire:model="accountData.name" placeholder="Enter account name">
                                @error('accountData.name') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>Account Type *</label>
                                <select class="fm-input" wire:model.live="accountData.account_type">
                                    <option value="asset">Asset</option>
                                    <option value="liability">Liability</option>
                                    <option value="equity">Equity</option>
                                    <option value="revenue">Revenue</option>
                                    <option value="expense">Expense</option>
                                </select>
                                @error('accountData.account_type') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>Account Subtype</label>
                                <select class="fm-input" wire:model="accountData.account_subtype">
                                    <option value="">Select subtype</option>
                                    @foreach ($this->accountSubtypeOptions() as $subtype => $label)
                                        <option value="{{ $subtype }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('accountData.account_subtype') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>Parent Group Account</label>
                                <select class="fm-input" wire:model="accountData.parent_id">
                                    <option value="">No Parent</option>
                                    @foreach ($this->parentAccounts() as $parent)
                                        <option value="{{ $parent->id }}">{{ $parent->code }} — {{ $parent->name }}</option>
                                    @endforeach
                                </select>
                                @error('accountData.parent_id') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>Cash Flow Classification</label>
                                <select class="fm-input" wire:model="accountData.cash_flow_category">
                                    <option value="">Not Classified</option>
                                    <option value="operating">Operating</option>
                                    <option value="investing">Investing</option>
                                    <option value="financing">Financing</option>
                                </select>
                                @error('accountData.cash_flow_category') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>Description</label>
                                <input class="fm-input" wire:model="accountData.description" placeholder="Optional account description">
                                @error('accountData.description') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="fm-grid" style="margin-top:1rem">
                            <div class="fm-field">
                                <label><input type="checkbox" wire:model="accountData.is_group"> Group / Header Account</label>
                                <span class="fm-muted">Organizes child accounts; cannot receive journal lines.</span>
                                @error('accountData.is_group') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label><input type="checkbox" wire:model="accountData.is_active"> Active Account</label>
                                <span class="fm-muted">Inactive accounts are unavailable for new postings.</span>
                                @error('accountData.is_active') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label><input type="checkbox" wire:model="accountData.is_cash_account"> Cash / Bank Account</label>
                                <span class="fm-muted">For cash and bank asset accounts only.</span>
                                @error('accountData.is_cash_account') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="fm-form-actions">
                            <button type="button" class="fm-button" wire:click="saveAccount" wire:loading.attr="disabled" wire:target="saveAccount">
                                <span wire:loading.remove wire:target="saveAccount">{{ $editingAccountId ? 'Save Changes' : 'Create Account' }}</span>
                                <span wire:loading wire:target="saveAccount">Saving…</span>
                            </button>
                            <button type="button" class="fm-button secondary" wire:click="resetAccountForm">Cancel</button>
                        </div>
                    </section>
                @endif

                <section class="fm-panel">
                    <div class="fm-coa-section-heading">
                        <div>
                            <h2 class="fm-title">Account Register</h2>
                            <p class="fm-muted">Search, filter, inspect and manage your chart of accounts.</p>
                        </div>
                    </div>

                    <div class="fm-grid fm-coa-filters">
                        <div class="fm-field">
                            <label>Search by code, name or subtype</label>
                            <input class="fm-input" wire:model.live.debounce.350ms="accountSearch" placeholder="Search accounts…">
                        </div>
                        <div class="fm-field">
                            <label>Account Type</label>
                            <select class="fm-input" wire:model.live="accountTypeFilter">
                                <option value="">All Types</option>
                                <option value="asset">Asset</option>
                                <option value="liability">Liability</option>
                                <option value="equity">Equity</option>
                                <option value="revenue">Revenue</option>
                                <option value="expense">Expense</option>
                            </select>
                        </div>
                        <div class="fm-field">
                            <label>Subtype</label>
                            <select class="fm-input" wire:model.live="accountSubtypeFilter">
                                <option value="">All Subtypes</option>
                                @foreach ($this->allAccountSubtypeOptions() as $subtype)
                                    <option value="{{ $subtype }}">{{ $subtype }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="fm-field">
                            <label>Status</label>
                            <select class="fm-input" wire:model.live="accountStatusFilter">
                                <option value="">All Statuses</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="fm-coa-summary">
                        <span class="fm-muted">{{ $accounts->total() }} matching accounts</span>
                        <div class="fm-field" style="display:flex;align-items:center;gap:.55rem;flex-direction:row">
                            <label for="coa-per-page" style="white-space:nowrap;margin:0">Show entries:</label>
                            <select id="coa-per-page" class="fm-input" style="width:auto;min-width:82px"
                                    wire:model.live="accountPerPage">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                        <button type="button" class="fm-button secondary" wire:click="clearAccountFilters">
                            Clear All Filters
                        </button>
                    </div>

                    <div class="fm-table-wrap fm-coa-table-wrap">
                        <table class="fm-table fm-coa-table">
                            <thead>
                                <tr>
                                    <th>Code</th><th>Account Name</th><th>Type / Subtype</th>
                                    <th>Parent</th><th>Kind</th><th>Status</th><th>Journal Lines</th><th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($accounts as $account)
                                    <tr wire:key="coa-account-{{ $account->id }}">
                                        <td><strong>{{ $account->code }}</strong></td>
                                        <td>
                                            <strong>{{ $account->name }}</strong>
                                            @if ($account->description)
                                                <div class="fm-muted">{{ $account->description }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            {{ ucfirst($account->account_type) }}
                                            <div class="fm-muted">{{ $account->account_subtype ?: 'No subtype' }}</div>
                                        </td>
                                        <td>{{ $account->parent?->code ? $account->parent->code.' — '.$account->parent->name : '—' }}</td>
                                        <td>{{ $account->is_group ? 'Group' : 'Postable' }}</td>
                                        <td><span class="fm-status">{{ $account->is_active ? 'Active' : 'Inactive' }}</span></td>
                                        <td>{{ $account->journal_entry_lines_count }}</td>
                                        <td>
                                            <div class="fm-actions">
                                                <button type="button" class="fm-button fm-coa-view-btn" wire:click="viewAccount({{ $account->id }})">View</button>
                                                @if ($can('Update:ChartOfAccount'))
                                                    <button type="button" class="fm-button fm-coa-edit-btn" wire:click="editAccount({{ $account->id }})">Edit</button>

                                                    @if ($account->is_active)
                                                        <button type="button"
                                                                class="fm-button fm-coa-deactivate-btn"
                                                                wire:click="toggleAccountStatus({{ $account->id }})"
                                                                wire:confirm="Deactivate this account? It will no longer be available for new journal entries. Existing accounting history will be preserved.">
                                                            Deactivate
                                                        </button>
                                                        <button type="button" class="fm-button fm-coa-delete-btn" wire:click="deactivateOrDeleteAccount({{ $account->id }})" wire:confirm="Delete this account if it has no journal history or child accounts? Otherwise it will be deactivated and its history preserved.">Delete</button>
                                                    @else
                                                        <button type="button"
                                                                class="fm-button fm-coa-activate-btn"
                                                                wire:click="toggleAccountStatus({{ $account->id }})"
                                                                wire:confirm="Activate this account?">
                                                            Activate
                                                        </button>
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8">No accounts match the selected search and filters.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="fm-coa-pagination">
                        <span class="fm-muted">
                            Showing {{ $accounts->firstItem() ?? 0 }}–{{ $accounts->lastItem() ?? 0 }}
                            of {{ $accounts->total() }} entries
                        </span>
                        <div class="fm-coa-pagination-links">
                            {{ $accounts->onEachSide(1)->links() }}
                        </div>
                    </div>
                </section>

            @else
                <div class="fm-panel">You do not have permission to view the chart of accounts.</div>
            @endif
        @endif

        {{-- JOURNAL ENTRIES --}}
        @if ($activeTab === 'journal-entries')
            @if ($can('ViewAny:JournalEntry'))
                <section class="fm-panel fm-journal-section"
                    x-data="{ formOpen: @js((bool) $editingJournalEntryId) }"
                    x-effect="if ($wire.editingJournalEntryId) formOpen = true">
                    <div class="fm-journal-header">
                        <div>
                            <h2 class="fm-title">{{ $editingJournalEntryId ? 'Edit Draft Journal Entry' : 'Create Journal Entry Draft' }}</h2>
                            <p class="fm-muted fm-journal-intro">Record each transaction using at least two journal lines. Enter an amount on either Debit or Credit for each line, not both. Total debits must equal total credits before the entry can be submitted or posted. Saving creates a draft; it does not update ledger balances.</p>
                        </div>
                        @if ($can('Create:JournalEntry') || ($editingJournalEntryId && $can('Update:JournalEntry')))
                            <button type="button" class="fm-button" @click="formOpen = !formOpen" :aria-expanded="formOpen.toString()">
                                <span x-text="formOpen ? 'Hide Form' : 'New Journal Entry'"></span>
                            </button>
                        @endif
                    </div>

                    <div x-show="formOpen" x-collapse>
                    @if ($can('Create:JournalEntry') || ($editingJournalEntryId && $can('Update:JournalEntry')))
                        <div class="fm-grid">
                            <div class="fm-field">
                                <label>Fiscal Year</label>
                                <select class="fm-input" wire:model="journalData.fiscal_year_id">
                                    <option value="">Select Fiscal Year</option>
                                    @foreach ($this->openFiscalYears() as $year)
                                        <option value="{{ $year->id }}">{{ $year->name }} ({{ $year->starts_on->format('Y-m-d') }} — {{ $year->ends_on->format('Y-m-d') }})</option>
                                    @endforeach
                                </select>
                                @error('journalData.fiscal_year_id') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>Entry Date</label>
                                <input type="date" class="fm-input" wire:model="journalData.entry_date">
                                @error('journalData.entry_date') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>Reference</label>
                                <input class="fm-input" wire:model="journalData.reference" placeholder="Optional reference">
                                @error('journalData.reference') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>Description</label>
                                <input class="fm-input" wire:model="journalData.description">
                                @error('journalData.description') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <h3 class="fm-title" style="margin-top:1.25rem">Journal Lines</h3>
                        @foreach ($journalData['lines'] as $index => $line)
                            <div class="fm-grid fm-panel" style="margin-bottom:.75rem">
                                <div class="fm-field">
                                    <label>Account</label>
                                    <select class="fm-input" wire:model="journalData.lines.{{ $index }}.chart_of_account_id">
                                        <option value="">Select Account</option>
                                        @foreach ($this->postableAccountsForJournalLine($index) as $account)
                                            <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                                        @endforeach
                                    </select>
                                    @error("journalData.lines.$index.chart_of_account_id") <span class="fm-error">{{ $message }}</span> @enderror
                                </div>
                                <div class="fm-field">
                                    <label>Line Description</label>
                                    <input class="fm-input" wire:model="journalData.lines.{{ $index }}.description">
                                    @error("journalData.lines.$index.description") <span class="fm-error">{{ $message }}</span> @enderror
                                </div>
                                <div class="fm-field">
                                    <label>Debit</label>
                                    <input type="number" min="0" step="0.01" class="fm-input" wire:model="journalData.lines.{{ $index }}.debit">
                                    @error("journalData.lines.$index.debit") <span class="fm-error">{{ $message }}</span> @enderror
                                </div>
                                <div class="fm-field">
                                    <label>Credit</label>
                                    <input type="number" min="0" step="0.01" class="fm-input" wire:model="journalData.lines.{{ $index }}.credit">
                                    @error("journalData.lines.$index.credit") <span class="fm-error">{{ $message }}</span> @enderror
                                </div>
                                <div class="fm-actions" style="align-self:end">
                                    <button type="button" class="fm-button danger" wire:click="removeJournalLine({{ $index }})">Remove Line</button>
                                </div>
                            </div>
                        @endforeach
                        @error('journalData.lines') <span class="fm-error">{{ $message }}</span> @enderror

                        <div class="fm-form-actions">
                            <button type="button" class="fm-button secondary" wire:click="addJournalLine">Add Line</button>
                            <button type="button" class="fm-button" wire:click="saveJournalDraft">
                                {{ $editingJournalEntryId ? 'Update Draft' : 'Save Draft' }}
                            </button>
                            @if ($editingJournalEntryId)
                                <button type="button" class="fm-button secondary" wire:click="resetJournalForm">Cancel Edit</button>
                            @endif
                        </div>
                    @endif
                    </div>
                </section>

                @if ($reversingJournalEntryId)
                    <section class="fm-panel" style="border-color:#d97706">
                        <h2 class="fm-title">Create Reversal Draft</h2>
                        <p class="fm-muted">You are preparing a reversing journal for entry #{{ $reversingJournalEntryId }}. The original posted entry remains unchanged. Explain why it needs correction and choose the date for the reversal. The reversal will be created as a draft for review and approval.</p>
                        <div class="fm-grid">
                            <div class="fm-field">
                                <label>Reversal Date</label>
                                <input type="date" class="fm-input" wire:model="reversalData.entry_date">
                                @error('reversalData.entry_date') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>Reason for Reversal</label>
                                <textarea class="fm-input" rows="3" wire:model="reversalData.reason" placeholder="Explain the error or reason for reversing this posted entry."></textarea>
                                <span class="fm-muted">Required. Maximum 5,000 characters. This explanation is stored with the reversal draft.</span>
                                @error('reversalData.reason') <span class="fm-error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div class="fm-form-actions">
                            <button type="button" class="fm-button warning" wire:click="confirmReversal">Create Reversal Draft</button>
                            <button type="button" class="fm-button secondary" wire:click="cancelReversal">Cancel</button>
                        </div>
                    </section>
                @endif

                @php
                    $journalStats = $this->journalEntryStatistics();
                @endphp

                <section class="fm-panel" style="margin-bottom:1rem">
                    <h2 class="fm-title">Journal Entry Statistics</h2>
                    <div class="fm-grid" style="grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:.75rem">
                        <div class="fm-stat">
                            <span class="fm-muted">Total Entries</span>
                            <strong>{{ number_format($journalStats['total']) }}</strong>
                        </div>
                        <div class="fm-stat">
                            <span class="fm-muted">Draft</span>
                            <strong>{{ number_format($journalStats['draft']) }}</strong>
                        </div>
                        <div class="fm-stat">
                            <span class="fm-muted">Submitted</span>
                            <strong>{{ number_format($journalStats['submitted']) }}</strong>
                        </div>
                        <div class="fm-stat">
                            <span class="fm-muted">Approved</span>
                            <strong>{{ number_format($journalStats['approved']) }}</strong>
                        </div>
                        <div class="fm-stat">
                            <span class="fm-muted">Posted</span>
                            <strong>{{ number_format($journalStats['posted']) }}</strong>
                        </div>
                        <div class="fm-stat">
                            <span class="fm-muted">Reversed</span>
                            <strong>{{ number_format($journalStats['reversed']) }}</strong>
                        </div>
                        <div class="fm-stat">
                            <span class="fm-muted">Rejected</span>
                            <strong>{{ number_format($journalStats['rejected']) }}</strong>
                        </div>
                        <div class="fm-stat">
                            <span class="fm-muted">Cancelled</span>
                            <strong>{{ number_format($journalStats['cancelled']) }}</strong>
                        </div>
                    </div>
                </section>

                <section class="fm-panel fm-journal-register">
                    @php
                        $journalEntries = $this->journalEntries();
                    @endphp

                    <div class="fm-journal-register-heading">
                        <div>
                            <h2 class="fm-title">Journal Entry Register</h2>
                            <p class="fm-muted">Search, filter and navigate journal entries. The register is limited to the latest 300 entries.</p>
                        </div>
                    </div>

                    <div class="fm-journal-filters">
                        <div class="fm-field">
                            <label for="journal-entry-search">Search Entries</label>
                            <input
                                id="journal-entry-search"
                                type="search"
                                class="fm-input"
                                placeholder="Entry number, description or reference..."
                                wire:model.live.debounce.300ms="journalSearch"
                            >
                        </div>

                        <div class="fm-field">
                            <label for="journal-entry-status">Filter by Status</label>
                            <select
                                id="journal-entry-status"
                                class="fm-input"
                                wire:model.live="journalStatusFilter"
                            >
                                <option value="">All Statuses</option>
                                <option value="draft">Draft</option>
                                <option value="submitted">Submitted</option>
                                <option value="approved">Approved</option>
                                <option value="posted">Posted</option>
                                <option value="rejected">Rejected</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>

                        <div class="fm-field">
                            <label for="journal-entry-per-page">Show Entries</label>
                            <select
                                id="journal-entry-per-page"
                                class="fm-input"
                                wire:model.live="journalEntryPerPage"
                            >
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>

                        <div class="fm-filter-actions">
                            <button
                                type="button"
                                class="fm-button secondary"
                                wire:click="clearJournalFilters"
                            >
                                Clear Filters
                            </button>
                        </div>
                    </div>

                    <div class="fm-table-wrap fm-journal-table-wrap">
                        <table class="fm-table fm-journal-table">
                            <thead>
                                <tr>
                                    <th>Entry No.</th>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Fiscal Year</th>
                                    <th>Debit</th>
                                    <th>Credit</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($journalEntries as $entry)
                                    @php
                                        $isCreator = (int) $entry->created_by === (int) auth()->id();
                                    @endphp

                                    <tr wire:key="journal-entry-{{ $entry->id }}">
                                        <td><strong>{{ $entry->entry_number }}</strong></td>
                                        <td>{{ $entry->entry_date->format('Y-m-d') }}</td>
                                        <td>{{ $entry->description }}</td>
                                        <td>{{ $entry->fiscalYear?->name }}</td>
                                        <td>{{ $money($entry->lines->sum(fn ($line) => (float) $line->debit)) }}</td>
                                        <td>{{ $money($entry->lines->sum(fn ($line) => (float) $line->credit)) }}</td>
                                        <td>
                                            <span class="fm-journal-status {{ strtolower($entry->status) }}">
                                                {{ ucfirst($entry->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fm-actions">
                                                @if ($entry->status === 'draft' && $isCreator && ! $entry->reversal_of_id && $can('Update:JournalEntry'))
                                                    <button class="fm-button secondary" wire:click="editJournalEntry({{ $entry->id }})">Edit</button>
                                                @endif

                                                @if ($entry->status === 'draft' && $isCreator && $can('Submit:JournalEntry'))
                                                    <button class="fm-button" wire:click="submitJournalEntry({{ $entry->id }})" wire:confirm="Submit this journal entry for approval?">Submit</button>
                                                @endif

                                                @if ($entry->status === 'submitted' && ! $isCreator && $can('Approve:JournalEntry'))
                                                    <button class="fm-button success" wire:click="approveJournalEntry({{ $entry->id }})" wire:confirm="Approve this journal entry?">Approve</button>
                                                @endif

                                                @if ($entry->status === 'approved' && $can('Post:JournalEntry'))
                                                    <button class="fm-button success" wire:click="postJournalEntry({{ $entry->id }})" wire:confirm="Post this journal entry to the ledger?">Post</button>
                                                @endif

                                                @if ($entry->status === 'posted' && ! $entry->reversal_of_id && $can('Reverse:JournalEntry'))
                                                    <button class="fm-button warning" wire:click="openReversalForm({{ $entry->id }})">Reverse</button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="fm-journal-empty">
                                            No journal entries match the selected search and filters.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="fm-coa-pagination fm-journal-pagination">
                        <span class="fm-muted">
                            Showing {{ $journalEntries->firstItem() ?? 0 }}–{{ $journalEntries->lastItem() ?? 0 }}
                            of {{ $journalEntries->total() }} entries
                        </span>

                        <div class="fm-coa-pagination-links fm-journal-pagination-links">
                            {{ $journalEntries->onEachSide(1)->links() }}
                        </div>
                    </div>

                    <p class="fm-muted" style="margin-top:.75rem">
                        Posted entries are immutable. Corrections must be made through a reversal journal entry.
                    </p>
                </section>
            @else
                <div class="fm-panel">You do not have permission to view journal entries.</div>
            @endif
        @endif

        {{-- GENERAL LEDGER --}}
        @if ($activeTab === 'general-ledger')
            @if ($can('ViewAny:FinanceReport'))
                <section class="fm-panel">
                    <h2 class="fm-title">General Ledger</h2>
                    <p class="fm-muted">Choose a postable account and a date range. The report shows opening balance, posted transactions and closing balance. The end date must be on or after the start date.</p>
                    <div class="fm-grid">
                        <div class="fm-field">
                            <label>Account</label>
                            <select class="fm-input" wire:model="selectedAccountId">
                                <option value="">Select Account</option>
                                @foreach ($this->postableAccounts() as $account)
                                    <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                                @endforeach
                            </select>
                            @error('selectedAccountId') <span class="fm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="fm-field">
                            <label>From Date</label>
                            <input type="date" class="fm-input" wire:model="reportFromDate">
                            @error('reportFromDate') <span class="fm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="fm-field">
                            <label>To Date</label>
                            <input type="date" class="fm-input" wire:model="reportToDate">
                            @error('reportToDate') <span class="fm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="fm-field">
                            <label>Fiscal Year (Optional)</label>
                            <select class="fm-input" wire:model="selectedFiscalYearId">
                                <option value="">All Fiscal Years</option>
                                @foreach ($this->allFiscalYearsForReports() as $year)
                                    <option value="{{ $year->id }}">{{ $year->name }}</option>
                                @endforeach
                            </select>
                            @error('selectedFiscalYearId') <span class="fm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="fm-form-actions">
                        <button type="button" class="fm-button" wire:click="generateGeneralLedger" wire:loading.attr="disabled" wire:target="generateGeneralLedger"><span wire:loading.remove wire:target="generateGeneralLedger">Generate Ledger</span><span wire:loading wire:target="generateGeneralLedger">Generating…</span></button>
                    </div>
                </section>

                @if (($reportData['account'] ?? null) && ($reportType ?? '') === 'general_ledger')
                    <section class="fm-panel">
                        <h3 class="fm-title">{{ data_get($reportData['account'], 'code') }} — {{ data_get($reportData['account'], 'name') }}</h3>
                        <p class="fm-muted">
                            Period: {{ $reportData['from_date'] }} to {{ $reportData['to_date'] }}.
                            Only posted journal entries are included.
                        </p>
                        <div class="fm-grid">
                            <div class="fm-stat"><span class="fm-muted">Opening Balance</span><strong>{{ $money($reportData['opening_balance']) }}</strong><span class="fm-muted">{{ $reportData['opening_balance_side'] }}</span></div>
                            <div class="fm-stat"><span class="fm-muted">Period Debit</span><strong>{{ $money($reportData['period_debit']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Period Credit</span><strong>{{ $money($reportData['period_credit']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Closing Balance</span><strong>{{ $money($reportData['closing_balance']) }}</strong><span class="fm-muted">{{ $reportData['closing_balance_side'] }}</span></div>
                        </div>
                        <div class="fm-table-wrap" style="margin-top:1rem">
                            <table class="fm-table">
                                <thead><tr><th>Date</th><th>Entry</th><th>Reference</th><th>Description</th><th>Debit</th><th>Credit</th><th>Running Balance</th><th>Side</th></tr></thead>
                                <tbody>
                                    @forelse ($reportData['transactions'] ?? [] as $row)
                                        <tr>
                                            <td>{{ $row['entry_date'] }}</td><td>{{ $row['entry_number'] }}</td>
                                            <td>{{ $row['reference'] }}</td><td>{{ $row['description'] }}</td>
                                            <td>{{ $money($row['debit']) }}</td><td>{{ $money($row['credit']) }}</td>
                                            <td>{{ $money($row['running_balance']) }}</td><td>{{ $row['balance_side'] }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8">
                                                No posted transactions were found for this account in the selected period.
                                                Opening and closing balances above are still valid for the selected report scope.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            @else
                <div class="fm-panel">You do not have permission to view financial reports.</div>
            @endif
        @endif

        {{-- TRIAL BALANCE --}}
        @if ($activeTab === 'trial-balance')
            @if ($can('ViewAny:FinanceReport'))
                <section class="fm-panel">
                    <div class="fm-journal-register-heading">
                        <div>
                            <h2 class="fm-title">Trial Balance</h2>
                            <p class="fm-muted">Generate account balances as of a selected date. Only posted journal entries are included.</p>
                        </div>
                    </div>

                    <div class="fm-grid">
                        <div class="fm-field">
                            <label>As of Date</label>
                            <input type="date" class="fm-input" wire:model="reportAsOfDate">
                            @error('reportAsOfDate') <span class="fm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="fm-field">
                            <label>Fiscal Year (Optional)</label>
                            <select class="fm-input" wire:model="selectedFiscalYearId">
                                <option value="">All Fiscal Years</option>
                                @foreach ($this->allFiscalYearsForReports() as $year)
                                    <option value="{{ $year->id }}">{{ $year->name }}</option>
                                @endforeach
                            </select>
                            @error('selectedFiscalYearId') <span class="fm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="fm-form-actions">
                        <button type="button" class="fm-button"
                            wire:click="generateTrialBalance"
                            wire:loading.attr="disabled"
                            wire:target="generateTrialBalance">
                            <span wire:loading.remove wire:target="generateTrialBalance">Generate Trial Balance</span>
                            <span wire:loading wire:target="generateTrialBalance">Generating…</span>
                        </button>
                    </div>
                </section>

                @if (($reportType ?? '') === 'trial_balance' && isset($reportData['accounts']))
                    @php
                        $trialBalanceRows = $this->trialBalanceAccounts();
                    @endphp

                    <section class="fm-panel fm-journal-register">
                        <div class="fm-journal-register-heading">
                            <div>
                                <h2 class="fm-title">Trial Balance Register</h2>
                                <p class="fm-muted">
                                    Balance as of {{ $reportData['as_of_date'] }}.
                                    @if (empty($reportData['fiscal_year_id']))
                                        All fiscal years are included.
                                    @else
                                        The selected fiscal year filter is applied.
                                    @endif
                                    Only active postable accounts with posted activity are listed.
                                </p>
                            </div>
                        </div>

                        <div class="fm-grid" style="grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:.75rem">
                            <div class="fm-stat">
                                <span class="fm-muted">Total Debit</span>
                                <strong>{{ $money($reportData['total_debit']) }}</strong>
                            </div>
                            <div class="fm-stat">
                                <span class="fm-muted">Total Credit</span>
                                <strong>{{ $money($reportData['total_credit']) }}</strong>
                            </div>
                            <div class="fm-stat">
                                <span class="fm-muted">Difference</span>
                                <strong>{{ $money($reportData['difference']) }}</strong>
                            </div>
                            <div class="fm-stat">
                                <span class="fm-muted">Status</span>
                                <strong>{{ $reportData['is_balanced'] ? 'Balanced' : 'Not Balanced' }}</strong>
                            </div>
                        </div>

                        <div class="fm-journal-filters">
                            <div class="fm-field">
                                <label for="trial-balance-search">Search Accounts</label>
                                <input
                                    id="trial-balance-search"
                                    type="search"
                                    class="fm-input"
                                    placeholder="Account code or name..."
                                    wire:model.live.debounce.300ms="trialBalanceSearch"
                                >
                            </div>

                            <div class="fm-field">
                                <label for="trial-balance-account-type">Filter by Account Type</label>
                                <select
                                    id="trial-balance-account-type"
                                    class="fm-input"
                                    wire:model.live="trialBalanceAccountTypeFilter"
                                >
                                    <option value="">All Account Types</option>
                                    <option value="asset">Asset</option>
                                    <option value="liability">Liability</option>
                                    <option value="equity">Equity</option>
                                    <option value="revenue">Revenue</option>
                                    <option value="expense">Expense</option>
                                </select>
                            </div>

                            <div class="fm-field">
                                <label for="trial-balance-per-page">Show Accounts</label>
                                <select
                                    id="trial-balance-per-page"
                                    class="fm-input"
                                    wire:model.live="trialBalancePerPage"
                                >
                                    <option value="10">10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>

                            <div class="fm-filter-actions">
                                <button type="button" class="fm-button secondary"
                                    wire:click="clearTrialBalanceFilters">
                                    Clear Filters
                                </button>
                            </div>
                        </div>

                        <div class="fm-table-wrap fm-journal-table-wrap fm-trial-balance-table-wrap">
                            <table class="fm-table fm-journal-table">
                                <thead>
                                    <tr>
                                        <th>Account Code</th>
                                        <th>Account Name</th>
                                        <th>Account Type</th>
                                        <th>Debit Balance</th>
                                        <th>Credit Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($trialBalanceRows as $row)
                                        <tr wire:key="trial-balance-account-{{ $row['account_id'] }}">
                                            <td><strong>{{ $row['code'] }}</strong></td>
                                            <td>{{ $row['name'] }}</td>
                                            <td>{{ ucfirst($row['account_type']) }}</td>
                                            <td>{{ $money($row['debit_balance']) }}</td>
                                            <td>{{ $money($row['credit_balance']) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="fm-journal-empty">
                                                No accounts match the selected search and filters.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="fm-coa-pagination fm-journal-pagination">
                            <span class="fm-muted">
                                Showing {{ $trialBalanceRows->firstItem() ?? 0 }}–{{ $trialBalanceRows->lastItem() ?? 0 }}
                                of {{ $trialBalanceRows->total() }} accounts
                            </span>

                            <div class="fm-coa-pagination-links fm-journal-pagination-links">
                                {{ $trialBalanceRows->onEachSide(1)->links() }}
                            </div>
                        </div>
                    </section>
                @endif
            @else
                <div class="fm-panel">You do not have permission to view financial reports.</div>
            @endif
        @endif

        @if ($activeTab === 'income-statement')
            @if ($can('ViewAny:FinanceReport'))
                <section class="fm-panel">
                    <h2 class="fm-title">Income Statement</h2>
                    <p class="fm-muted">Choose the period you want to review. The report summarizes revenue, expenses and the resulting surplus or deficit using posted entries.</p>
                    <div class="fm-grid">
                        <div class="fm-field"><label>From Date</label><input type="date" class="fm-input" wire:model="reportFromDate">
                            @error('reportFromDate') <span class="fm-error">{{ $message }}</span> @enderror</div>
                        <div class="fm-field"><label>To Date</label><input type="date" class="fm-input" wire:model="reportToDate">
                            @error('reportToDate') <span class="fm-error">{{ $message }}</span> @enderror</div>
                        <div class="fm-field">
                            <label>Fiscal Year (Optional)</label>
                            <select class="fm-input" wire:model="selectedFiscalYearId">
                                <option value="">All Fiscal Years</option>
                                @foreach ($this->allFiscalYearsForReports() as $year)
                                    <option value="{{ $year->id }}">{{ $year->name }}</option>
                                @endforeach
                            </select>
                            @error('selectedFiscalYearId') <span class="fm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="fm-form-actions"><button type="button" class="fm-button" wire:click="generateIncomeStatement" wire:loading.attr="disabled" wire:target="generateIncomeStatement"><span wire:loading.remove wire:target="generateIncomeStatement">Generate Income Statement</span><span wire:loading wire:target="generateIncomeStatement">Generating…</span></button></div>
                </section>

                @if (($reportType ?? '') === 'income_statement' && isset($reportData['total_revenue']))
                    <section class="fm-panel">
                        <p class="fm-muted">
                            Reporting period: {{ $reportData['from_date'] }} to {{ $reportData['to_date'] }}.
                            Only posted journal entries are included. Accounts without activity may appear with zero amounts.
                        </p>
                        <div class="fm-grid">
                            <div class="fm-stat"><span class="fm-muted">Total Revenue</span><strong>{{ $money($reportData['total_revenue']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Total Expenses</span><strong>{{ $money($reportData['total_expenses']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Net Income</span><strong>{{ $money($reportData['net_income']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Result</span><strong>{{ ucfirst($reportData['result']) }}</strong></div>
                        </div>
                        <div class="fm-income-statement-accounts" style="margin-top:1rem">
                            <div>
                                <h3 class="fm-title">Revenue Accounts</h3>
                                <table class="fm-table">
                                    <thead><tr><th>Account</th><th>Amount</th></tr></thead>
                                    <tbody>
                                        @forelse ($reportData['revenue_accounts'] as $row)
                                            <tr><td>{{ $row['code'] ?? '' }} — {{ $row['name'] ?? '' }}</td><td>{{ $money($row['amount'] ?? 0) }}</td></tr>
                                        @empty
                                            <tr><td colspan="2">No active revenue accounts are available.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div>
                                <h3 class="fm-title">Expense Accounts</h3>
                                <table class="fm-table">
                                    <thead><tr><th>Account</th><th>Amount</th></tr></thead>
                                    <tbody>
                                        @forelse ($reportData['expense_accounts'] as $row)
                                            <tr><td>{{ $row['code'] ?? '' }} — {{ $row['name'] ?? '' }}</td><td>{{ $money($row['amount'] ?? 0) }}</td></tr>
                                        @empty
                                            <tr><td colspan="2">No active expense accounts are available.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                @endif
            @else
                <div class="fm-panel">You do not have permission to view financial reports.</div>
            @endif
        @endif

        {{-- BALANCE SHEET --}}
        @if ($activeTab === 'balance-sheet')
            @if ($can('ViewAny:FinanceReport'))
                <section class="fm-panel">
                    <h2 class="fm-title">Balance Sheet</h2>
                    <p class="fm-muted">Choose an as-of date. This report shows the school’s assets, liabilities and equity balances accumulated up to that date.</p>
                    <div class="fm-field" style="max-width:260px">
                        <label>As of Date</label>
                        <input type="date" class="fm-input" wire:model="reportAsOfDate">
                            @error('reportAsOfDate') <span class="fm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="fm-form-actions"><button type="button" class="fm-button" wire:click="generateBalanceSheet" wire:loading.attr="disabled" wire:target="generateBalanceSheet"><span wire:loading.remove wire:target="generateBalanceSheet">Generate Balance Sheet</span><span wire:loading wire:target="generateBalanceSheet">Generating…</span></button></div>
                </section>

                @if (($reportType ?? '') === 'balance_sheet' && isset($reportData['total_assets']))
                    <section class="fm-panel">
                        <p class="fm-muted">
                            Balance as of {{ $reportData['as_of_date'] }}.
                            This statement is cumulative across all fiscal years up to this date;
                            it is not restricted to one selected fiscal year.
                        </p>
                        <div class="fm-grid">
                            <div class="fm-stat"><span class="fm-muted">Total Assets</span><strong>{{ $money($reportData['total_assets']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Total Liabilities</span><strong>{{ $money($reportData['total_liabilities']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Total Equity</span><strong>{{ $money($reportData['total_equity']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Balance Status</span><strong>{{ $reportData['is_balanced'] ? 'Balanced' : 'Not Balanced' }}</strong></div>
                        </div>
                        <div class="fm-balance-sections" style="display:flex;flex-direction:column;gap:24px;margin-top:24px;width:100%">

                            {{-- ASSETS TABLE --}}
                            <div class="fm-balance-section" style="width:100%;min-width:0">
                                <h3 class="fm-title" style="margin-bottom:12px;font-size:1.15rem">Assets</h3>
                                <div style="width:100%;overflow-x:auto;border:1px solid #dbe3ec;border-radius:12px">
                                    <table class="fm-table" style="width:100%;min-width:600px;table-layout:fixed;border-collapse:collapse">
                                        <colgroup>
                                            <col style="width:18%">
                                            <col style="width:52%">
                                            <col style="width:30%">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th style="padding:14px 16px;text-align:left">Account Code</th>
                                                <th style="padding:14px 16px;text-align:left">Account Name</th>
                                                <th style="padding:14px 20px;text-align:right">Balance (ETB)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($reportData['assets'] as $row)
                                                <tr>
                                                    <td style="padding:13px 16px;white-space:nowrap;font-weight:700">{{ $row['code'] ?? '' }}</td>
                                                    <td style="padding:13px 16px;white-space:normal;overflow-wrap:anywhere">{{ $row['name'] ?? '' }}</td>
                                                    <td style="padding:13px 20px;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums">{{ $money($row['balance'] ?? 0) }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" style="padding:16px;text-align:center;color:#94a3b8">No asset accounts are available.</td></tr>
                                            @endforelse
                                        </tbody>
                                        <tfoot>
                                            <tr style="font-weight:800;background:#f1f5f9">
                                                <td colspan="2" style="padding:15px 16px;text-align:right">TOTAL ASSETS</td>
                                                <td style="padding:15px 20px;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums">{{ $money($reportData['total_assets']) }}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            {{-- LIABILITIES TABLE --}}
                            <div class="fm-balance-section" style="width:100%;min-width:0">
                                <h3 class="fm-title" style="margin-bottom:12px;font-size:1.15rem">Liabilities</h3>
                                <div style="width:100%;overflow-x:auto;border:1px solid #dbe3ec;border-radius:12px">
                                    <table class="fm-table" style="width:100%;min-width:600px;table-layout:fixed;border-collapse:collapse">
                                        <colgroup>
                                            <col style="width:18%">
                                            <col style="width:52%">
                                            <col style="width:30%">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th style="padding:14px 16px;text-align:left">Account Code</th>
                                                <th style="padding:14px 16px;text-align:left">Account Name</th>
                                                <th style="padding:14px 20px;text-align:right">Balance (ETB)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($reportData['liabilities'] as $row)
                                                <tr>
                                                    <td style="padding:13px 16px;white-space:nowrap;font-weight:700">{{ $row['code'] ?? '' }}</td>
                                                    <td style="padding:13px 16px;white-space:normal;overflow-wrap:anywhere">{{ $row['name'] ?? '' }}</td>
                                                    <td style="padding:13px 20px;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums">{{ $money($row['balance'] ?? 0) }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" style="padding:16px;text-align:center;color:#94a3b8">No liability accounts are available.</td></tr>
                                            @endforelse
                                        </tbody>
                                        <tfoot>
                                            <tr style="font-weight:800;background:#f1f5f9">
                                                <td colspan="2" style="padding:15px 16px;text-align:right">TOTAL LIABILITIES</td>
                                                <td style="padding:15px 20px;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums">{{ $money($reportData['total_liabilities']) }}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            {{-- EQUITY TABLE --}}
                            <div class="fm-balance-section" style="width:100%;min-width:0">
                                <h3 class="fm-title" style="margin-bottom:12px;font-size:1.15rem">Equity</h3>
                                <div style="width:100%;overflow-x:auto;border:1px solid #dbe3ec;border-radius:12px">
                                    <table class="fm-table" style="width:100%;min-width:600px;table-layout:fixed;border-collapse:collapse">
                                        <colgroup>
                                            <col style="width:18%">
                                            <col style="width:52%">
                                            <col style="width:30%">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th style="padding:14px 16px;text-align:left">Account Code</th>
                                                <th style="padding:14px 16px;text-align:left">Account Name</th>
                                                <th style="padding:14px 20px;text-align:right">Balance (ETB)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($reportData['equity_accounts'] as $row)
                                                <tr>
                                                    <td style="padding:13px 16px;white-space:nowrap;font-weight:700">{{ $row['code'] ?? '' }}</td>
                                                    <td style="padding:13px 16px;white-space:normal;overflow-wrap:anywhere">{{ $row['name'] ?? '' }}</td>
                                                    <td style="padding:13px 20px;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums">{{ $money($row['balance'] ?? 0) }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" style="padding:16px;text-align:center;color:#94a3b8">No equity accounts are available.</td></tr>
                                            @endforelse
                                            <tr>
                                                <td colspan="2" style="padding:13px 16px;text-align:right">Accumulated Net Income</td>
                                                <td style="padding:13px 20px;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums">{{ $money($reportData['accumulated_net_income']) }}</td>
                                            </tr>
                                        </tbody>
                                        <tfoot>
                                            <tr style="font-weight:800;background:#f1f5f9">
                                                <td colspan="2" style="padding:15px 16px;text-align:right">TOTAL EQUITY</td>
                                                <td style="padding:15px 20px;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums">{{ $money($reportData['total_equity']) }}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            {{-- FINAL TOTAL --}}
                            <div style="width:100%;padding:18px 20px;background:#17324d;color:#fff;border-radius:12px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;font-weight:800">
                                <span>TOTAL LIABILITIES AND EQUITY</span>
                                <span style="white-space:nowrap;font-variant-numeric:tabular-nums">{{ $money($reportData['total_liabilities_and_equity']) }}</span>
                            </div>
                        </div>
                    </section>
                @endif
            @else
                <div class="fm-panel">You do not have permission to view financial reports.</div>
            @endif
        @endif

        {{-- CASH FLOW --}}
        @if ($activeTab === 'cash-flow')
            @if ($can('ViewAny:FinanceReport'))
                <section class="fm-panel">
                    <h2 class="fm-title">Cash Flow Statement — Direct Method</h2>
                    <p class="fm-muted">Choose a date range to review cash and bank inflows and outflows. Cash flow classification depends on the classification configured for the relevant accounts.</p>
                    <div class="fm-grid">
                        <div class="fm-field"><label>From Date</label><input type="date" class="fm-input" wire:model="reportFromDate">
                            @error('reportFromDate') <span class="fm-error">{{ $message }}</span> @enderror</div>
                        <div class="fm-field"><label>To Date</label><input type="date" class="fm-input" wire:model="reportToDate">
                            @error('reportToDate') <span class="fm-error">{{ $message }}</span> @enderror</div>
                        <div class="fm-field">
                            <label>Fiscal Year (Optional)</label>
                            <select class="fm-input" wire:model="selectedFiscalYearId">
                                <option value="">All Fiscal Years</option>
                                @foreach ($this->allFiscalYearsForReports() as $year)
                                    <option value="{{ $year->id }}">{{ $year->name }}</option>
                                @endforeach
                            </select>
                            @error('selectedFiscalYearId') <span class="fm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="fm-form-actions"><button type="button" class="fm-button" wire:click="generateCashFlowStatement" wire:loading.attr="disabled" wire:target="generateCashFlowStatement"><span wire:loading.remove wire:target="generateCashFlowStatement">Generate Cash Flow</span><span wire:loading wire:target="generateCashFlowStatement">Generating…</span></button></div>
                </section>

                @if (($reportType ?? '') === 'cash_flow' && isset($reportData['opening_cash_balance']))
                    <section class="fm-panel">
                        <p class="fm-muted">
                            Reporting period: {{ $reportData['from_date'] }} to {{ $reportData['to_date'] }}.
                            Opening cash is calculated cumulatively before the period start date.
                            The optional fiscal-year filter applies to period activity, not the opening balance.
                        </p>
                        <div class="fm-grid">
                            <div class="fm-stat"><span class="fm-muted">Opening Cash Balance</span><strong>{{ $money($reportData['opening_cash_balance']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Total Inflows</span><strong>{{ $money($reportData['total_inflows']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Total Outflows</span><strong>{{ $money($reportData['total_outflows']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Net Change</span><strong>{{ $money($reportData['net_change_in_cash']) }}</strong></div>
                            <div class="fm-stat"><span class="fm-muted">Closing Cash Balance</span><strong>{{ $money($reportData['closing_cash_balance']) }}</strong></div>
                        </div>
                        <div class="fm-grid" style="margin-top:1rem">
                            @foreach (($reportData['categories'] ?? []) as $category => $values)
                                <div class="fm-stat">
                                    <span class="fm-muted">{{ ucfirst(str_replace('_', ' ', $category)) }}</span>
                                    <strong>{{ $money($values['net'] ?? 0) }}</strong>
                                    <p class="fm-muted">Inflows: {{ $money($values['inflows'] ?? 0) }}</p>
                                    <p class="fm-muted">Outflows: {{ $money($values['outflows'] ?? 0) }}</p>
                                </div>
                            @endforeach
                        </div>
                        <div class="fm-table-wrap" style="margin-top:1rem">
                            <table class="fm-table">
                                <thead><tr><th>Date</th><th>Entry</th><th>Category</th><th>Description</th><th>Cash In</th><th>Cash Out</th></tr></thead>
                                <tbody>
                                    @forelse ($reportData['transactions'] ?? [] as $row)
                                        <tr>
                                            <td>{{ $row['entry_date'] ?? '' }}</td>
                                            <td>{{ $row['entry_number'] ?? '' }}</td>
                                            <td>{{ ucfirst($row['category'] ?? 'unclassified') }}</td>
                                            <td>{{ $row['description'] ?? '' }}</td>
                                            <td>{{ $money($row['inflow'] ?? 0) }}</td>
                                            <td>{{ $money($row['outflow'] ?? 0) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6">
                                                No cash movements were found in the selected period.
                                                Opening and closing cash balances above are still shown for the selected report scope.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            @else
                <div class="fm-panel">You do not have permission to view financial reports.</div>
            @endif
        @endif

        {{-- FINANCIAL REPORTS --}}
        @if ($activeTab === 'financial-reports')
            @if ($can('ViewAny:FinanceReport'))
                <section class="fm-panel">
                    <h2 class="fm-title">Financial Reports</h2>
                    <p class="fm-muted" style="margin-bottom:1rem">
                        Select a report. Only the fields required for that report will be displayed.
                        After generation, the report opens in its dedicated tab.
                    </p>

                    <div class="fm-grid">
                        <div class="fm-field">
                            <label>Report Type</label>
                            <select class="fm-input" wire:model.live="reportType">
                                <option value="trial_balance">Trial Balance</option>
                                <option value="general_ledger">General Ledger</option>
                                <option value="income_statement">Income Statement</option>
                                <option value="balance_sheet">Balance Sheet</option>
                                <option value="cash_flow">Cash Flow Statement</option>
                            </select>
                            @error('reportType') <span class="fm-error" role="alert">{{ $message }}</span> @enderror
                        </div>

                        @if (in_array($reportType, ['general_ledger', 'income_statement', 'cash_flow'], true))
                            <div class="fm-field">
                                <label>From Date</label>
                                <input type="date" class="fm-input" wire:model="reportFromDate">
                                @error('reportFromDate') <span class="fm-error" role="alert">{{ $message }}</span> @enderror
                            </div>
                            <div class="fm-field">
                                <label>To Date</label>
                                <input type="date" class="fm-input" wire:model="reportToDate">
                                @error('reportToDate') <span class="fm-error" role="alert">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        @if (in_array($reportType, ['trial_balance', 'balance_sheet'], true))
                            <div class="fm-field">
                                <label>As of Date</label>
                                <input type="date" class="fm-input" wire:model="reportAsOfDate">
                                @error('reportAsOfDate') <span class="fm-error" role="alert">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        @if ($reportType === 'general_ledger')
                            <div class="fm-field">
                                <label>Account</label>
                                <select class="fm-input" wire:model="selectedAccountId">
                                    <option value="">Select Account</option>
                                    @foreach ($this->postableAccounts() as $account)
                                        <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                                    @endforeach
                                </select>
                                @error('selectedAccountId') <span class="fm-error" role="alert">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        @if (in_array($reportType, ['general_ledger', 'trial_balance', 'income_statement', 'cash_flow'], true))
                            <div class="fm-field">
                                <label>Fiscal Year (Optional)</label>
                                <select class="fm-input" wire:model="selectedFiscalYearId">
                                    <option value="">All Fiscal Years</option>
                                    @foreach ($this->allFiscalYearsForReports() as $year)
                                        <option value="{{ $year->id }}">{{ $year->name }}</option>
                                    @endforeach
                                </select>
                                @error('selectedFiscalYearId') <span class="fm-error" role="alert">{{ $message }}</span> @enderror
                                <span class="fm-muted">Leave as All Fiscal Years to include all available fiscal years where supported.</span>
                            </div>
                        @endif
                    </div>

                    @if ($reportType === 'balance_sheet')
                        <p class="fm-muted" style="margin-top:.8rem">
                            Balance Sheet is cumulative across all fiscal years up to the selected date.
                            A fiscal-year filter is not used for this report.
                        </p>
                    @elseif ($reportType === 'cash_flow')
                        <p class="fm-muted" style="margin-top:.8rem">
                            Opening cash includes balances before the selected From Date.
                            The fiscal-year filter applies only to activity within the selected period.
                        </p>
                    @elseif (in_array($reportType, ['general_ledger', 'trial_balance', 'income_statement'], true))
                        <p class="fm-muted" style="margin-top:.8rem">
                            Reports are calculated from posted journal entries only.
                        </p>
                    @endif

                    <div class="fm-form-actions">
                        <button type="button" class="fm-button"
                            wire:click="generateSelectedReport"
                            wire:loading.attr="disabled"
                            wire:target="generateSelectedReport,generateGeneralLedger,generateTrialBalance,generateIncomeStatement,generateBalanceSheet,generateCashFlowStatement">
                            <span wire:loading.remove wire:target="generateSelectedReport,generateGeneralLedger,generateTrialBalance,generateIncomeStatement,generateBalanceSheet,generateCashFlowStatement">Generate Selected Report</span>
                            <span wire:loading wire:target="generateSelectedReport,generateGeneralLedger,generateTrialBalance,generateIncomeStatement,generateBalanceSheet,generateCashFlowStatement">Generating report…</span>
                        </button>
                    </div>
                </section>
                <section class="fm-panel">
                    <h3 class="fm-title">Report Notes</h3>
                    <ul style="list-style:disc;padding-left:1.25rem;display:grid;gap:.4rem">
                        <li>General Ledger and Trial Balance use posted journal entries only.</li>
                        <li>Income Statement reports revenue and expenses for the selected period.</li>
                        <li>Balance Sheet is cumulative through the selected date.</li>
                        <li>Cash Flow Statement uses cash/bank accounts and their counterpart classifications.</li>
                    </ul>
                </section>
            @else
                <div class="fm-panel">You do not have permission to view financial reports.</div>
            @endif
        @endif
    </div>

    {{-- CHART OF ACCOUNTS VIEW MODAL --}}
    @if ($viewingAccountId)
        @php
            $viewAccount = \App\Models\ChartOfAccount::with(['parent', 'children'])
                ->withCount('journalEntryLines')
                ->find($viewingAccountId);
        @endphp

        @if ($viewAccount)
            <div class="fm-coa-modal-backdrop"
                 wire:click.self="closeAccountView"
                 role="presentation">
                <section class="fm-coa-modal"
                         role="dialog"
                         aria-modal="true"
                         aria-labelledby="fm-coa-modal-title">
                    <div class="fm-coa-modal-header">
                        <div>
                            <h2 id="fm-coa-modal-title" class="fm-title">Account Details</h2>
                            <p class="fm-muted">Read-only account information.</p>
                        </div>
                        <button type="button"
                                class="fm-button fm-coa-modal-close"
                                wire:click="closeAccountView"
                                aria-label="Close account details">
                            Close ✕
                        </button>
                    </div>

                    <div class="fm-grid fm-coa-modal-grid">
                        <div class="fm-stat"><span class="fm-muted">Account Code</span><strong>{{ $viewAccount->code }}</strong></div>
                        <div class="fm-stat"><span class="fm-muted">Account Name</span><strong>{{ $viewAccount->name }}</strong></div>
                        <div class="fm-stat"><span class="fm-muted">Account Type</span><strong>{{ ucfirst($viewAccount->account_type) }}</strong></div>
                        <div class="fm-stat"><span class="fm-muted">Subtype</span><strong>{{ $viewAccount->account_subtype ?: '—' }}</strong></div>
                        <div class="fm-stat"><span class="fm-muted">Normal Balance</span><strong>{{ ucfirst($viewAccount->normal_balance) }}</strong></div>
                        <div class="fm-stat"><span class="fm-muted">Statement Classification</span><strong>{{ ucfirst($viewAccount->statement_classification ?: $viewAccount->account_type) }}</strong></div>
                        <div class="fm-stat"><span class="fm-muted">Parent Account</span><strong>{{ $viewAccount->parent ? $viewAccount->parent->code.' — '.$viewAccount->parent->name : 'None' }}</strong></div>
                        <div class="fm-stat"><span class="fm-muted">Journal Lines</span><strong>{{ $viewAccount->journal_entry_lines_count }}</strong></div>
                        <div class="fm-stat"><span class="fm-muted">Child Accounts</span><strong>{{ $viewAccount->children->count() }}</strong></div>
                        <div class="fm-stat"><span class="fm-muted">Status</span><strong>{{ $viewAccount->is_active ? 'Active' : 'Inactive' }}</strong></div>
                    </div>
                </section>
            </div>
        @endif
    @endif

</x-filament-panels::page>

<style>
    .fm-coa-table .fm-coa-activate-btn {
        background: #15803d;
        color: #fff;
        border-color: #166534;
    }

    .fm-coa-table .fm-coa-activate-btn:hover {
        background: #166534;
    }

    .fm-coa-table .fm-coa-deactivate-btn {
        background: #ea580c;
        color: #fff;
        border-color: #c2410c;
    }

    .fm-coa-table .fm-coa-deactivate-btn:hover {
        background: #c2410c;
    }

    /* MADRASA IFAA ISLAAMAA - PREMIUM FINANCE DESIGN SYSTEM */

    .fm-wrap {
        --fm-navy: #102d46;
        --fm-blue: #2563eb;
        --fm-emerald: #0f8b68;
        --fm-gold: #c18b35;
        --fm-violet: #7655a6;
        --fm-surface: #ffffff;
        --fm-border: rgb(148 163 184 / .22);
        --fm-shadow: 0 10px 30px rgb(15 23 42 / .055);
        font-family: inherit;
        gap: 1.25rem;
        animation: fm-page-enter .35s ease both;
    }

    @keyframes fm-page-enter {
        from { opacity: 0; transform: translateY(7px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Navigation tabs */
    .fm-tabs {
        gap: .45rem;
        padding: .65rem;
        border: 1px solid var(--fm-border);
        border-radius: 1rem;
        background: var(--fm-surface);
        box-shadow: var(--fm-shadow);
    }

    .fm-tab {
        border: 1px solid transparent;
        border-radius: .7rem;
        padding: .68rem .9rem;
        font-size: .79rem;
        font-weight: 700;
        transition: all .2s ease;
    }

    .fm-tab:hover {
        color: #2563eb;
        background: rgb(37 99 235 / .075);
        border-color: rgb(37 99 235 / .18);
        transform: translateY(-2px);
    }

    .fm-tab.active {
        color: #fff;
        background: linear-gradient(135deg, #102d46, #245a78);
        border-color: #245a78;
        box-shadow: 0 5px 14px rgb(16 45 70 / .22);
    }

    .fm-tab.active:hover { color: #fff; }

    /* Panels and headings */
    .fm-panel {
        min-width: 0;
        padding: 1.35rem;
        border: 1px solid var(--fm-border);
        border-radius: 1.05rem;
        background: var(--fm-surface);
        box-shadow: var(--fm-shadow);
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .fm-panel:hover {
        border-color: rgb(59 130 246 / .25);
        box-shadow: 0 13px 32px rgb(15 23 42 / .075);
    }

    .fm-title {
        font-size: 1.08rem;
        font-weight: 800;
        letter-spacing: -.035em;
        line-height: 1.35;
    }

    .fm-muted {
        font-size: .78rem;
        font-weight: 500;
        line-height: 1.65;
        color: #718096;
    }

    /* PREMIUM FINANCE STATISTICS CARDS */
    .fm-wrap .fm-grid > .fm-stat {
        --stat-accent: #2563eb;
        --stat-soft: rgb(37 99 235 / .13);
        position: relative;
        isolation: isolate;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: .35rem;
        min-height: 126px;
        padding: 1.2rem 1.3rem 1.2rem 1.45rem;
        overflow: hidden;
        border: 1px solid rgb(37 99 235 / .23);
        border-left: 5px solid var(--stat-accent);
        border-radius: 1rem;
        background:
            radial-gradient(circle at 92% 8%, var(--stat-soft), transparent 48%),
            var(--fm-surface);
        box-shadow: 0 5px 18px rgb(15 23 42 / .065);
        transition:
            transform .24s ease,
            box-shadow .24s ease,
            border-color .24s ease,
            filter .24s ease;
        animation: fm-card-enter .45s ease both;
    }

    .fm-wrap .fm-grid > .fm-stat::after {
        content: "";
        position: absolute;
        z-index: -1;
        right: -22px;
        bottom: -35px;
        width: 105px;
        height: 105px;
        border: 15px solid var(--stat-soft);
        border-radius: 50%;
        pointer-events: none;
    }

    .fm-wrap .fm-grid > .fm-stat:nth-child(6n + 1) {
        --stat-accent: #2563eb;
        --stat-soft: rgb(37 99 235 / .16);
        border-color: rgb(37 99 235 / .25);
    }

    .fm-wrap .fm-grid > .fm-stat:nth-child(6n + 2) {
        --stat-accent: #059669;
        --stat-soft: rgb(5 150 105 / .16);
        border-color: rgb(5 150 105 / .27);
    }

    .fm-wrap .fm-grid > .fm-stat:nth-child(6n + 3) {
        --stat-accent: #7c3aed;
        --stat-soft: rgb(124 58 237 / .15);
        border-color: rgb(124 58 237 / .25);
    }

    .fm-wrap .fm-grid > .fm-stat:nth-child(6n + 4) {
        --stat-accent: #d97706;
        --stat-soft: rgb(217 119 6 / .17);
        border-color: rgb(217 119 6 / .28);
    }

    .fm-wrap .fm-grid > .fm-stat:nth-child(6n + 5) {
        --stat-accent: #0891b2;
        --stat-soft: rgb(8 145 178 / .16);
        border-color: rgb(8 145 178 / .27);
    }

    .fm-wrap .fm-grid > .fm-stat:nth-child(6n + 6) {
        --stat-accent: #e11d48;
        --stat-soft: rgb(225 29 72 / .14);
        border-color: rgb(225 29 72 / .25);
    }

    .fm-wrap .fm-stat > strong {
        display: block;
        position: relative;
        z-index: 1;
        margin-top: .35rem;
        color: var(--stat-accent);
        font-size: clamp(1.55rem, 2.5vw, 1.95rem);
        font-weight: 850;
        line-height: 1.15;
        letter-spacing: -.045em;
        font-variant-numeric: tabular-nums;
    }

    .fm-wrap .fm-stat > .fm-muted {
        position: relative;
        z-index: 1;
        color: var(--fm-text);
        font-size: .78rem;
        font-weight: 800;
        line-height: 1.4;
        letter-spacing: .045em;
        text-transform: uppercase;
    }

    .fm-wrap .fm-grid > .fm-stat:hover {
        transform: translateY(-5px);
        border-color: var(--stat-accent);
        box-shadow: 0 14px 28px rgb(15 23 42 / .13);
        filter: saturate(1.12);
    }

    .fm-wrap .fm-grid > .fm-stat:focus-within {
        outline: 3px solid var(--stat-soft);
        outline-offset: 3px;
    }

    .dark .fm-wrap .fm-grid > .fm-stat {
        background:
            radial-gradient(circle at 92% 8%, var(--stat-soft), transparent 52%),
            #172235;
        box-shadow: 0 6px 20px rgb(0 0 0 / .20);
    }

    .dark .fm-wrap .fm-stat > .fm-muted {
        color: #e2e8f0;
    }

    @keyframes fm-card-enter {
        from { opacity: 0; transform: translateY(9px); }
        to { opacity: 1; transform: translateY(0); }
    }


    /* Forms and inputs */
    .fm-grid { gap: 1.05rem; }
    .fm-field { gap: .45rem; }

    .fm-field label {
        font-size: .78rem;
        font-weight: 750;
    }

    .fm-input {
        min-height: 44px;
        padding: .68rem .8rem;
        border: 1px solid rgb(148 163 184 / .38);
        border-radius: .72rem;
        background: var(--fm-surface);
        color: inherit;
        font-family: inherit;
        font-size: .84rem;
        font-weight: 550;
        box-shadow: 0 1px 2px rgb(15 23 42 / .025);
        transition: border-color .18s ease, box-shadow .18s ease;
    }

    .fm-input:hover { border-color: rgb(59 130 246 / .48); }

    .fm-input:focus,
    .fm-input:focus-visible {
        outline: none;
        border-color: #2875d7;
        box-shadow: 0 0 0 3px rgb(37 99 235 / .14);
    }

    .fm-input::placeholder {
        color: #94a3b8;
        font-weight: 450;
    }

    .fm-error {
        color: #dc2626;
        font-size: .74rem;
        font-weight: 650;
    }

    /* Buttons */
    .fm-button {
        min-height: 40px;
        padding: .62rem .95rem;
        border: 1px solid transparent;
        border-radius: .7rem;
        background: linear-gradient(135deg, #173f5e, #2563a0);
        color: #fff;
        font-size: .79rem;
        font-weight: 750;
        box-shadow: 0 3px 9px rgb(16 45 70 / .13);
        transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
    }

    .fm-button:hover {
        filter: brightness(1.09);
        transform: translateY(-2px);
        box-shadow: 0 7px 16px rgb(16 45 70 / .19);
    }

    .fm-button:active { transform: translateY(0) scale(.985); }

    .fm-button.secondary {
        border-color: var(--fm-border);
        background: rgb(148 163 184 / .12);
        color: inherit;
        box-shadow: none;
    }

    .fm-button.success {
        background: linear-gradient(135deg, #087653, #16a078);
        color: #fff;
    }

    .fm-button.warning {
        background: linear-gradient(135deg, #a85b12, #d18b2e);
        color: #fff;
    }

    .fm-button.danger {
        background: linear-gradient(135deg, #a51d32, #dc4554);
        color: #fff;
    }

    .fm-button:focus-visible,
    .fm-tab:focus-visible {
        outline: 3px solid rgb(59 130 246 / .4);
        outline-offset: 3px;
    }

    .fm-button:disabled {
        opacity: .55;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }

    .fm-actions,
    .fm-form-actions {
        align-items: center;
        gap: .6rem;
    }

    .fm-form-actions {
        padding-top: 1rem;
        border-top: 1px solid var(--fm-border);
    }

    /* Tables */
    .fm-table-wrap,
    .fm-journal-table-wrap {
        overflow-x: auto;
        border: 1px solid var(--fm-border);
        border-radius: .85rem;
        background: var(--fm-surface);
    }

    .fm-table,
    .fm-journal-table { font-size: .81rem; }

    .fm-table th,
    .fm-journal-table thead th {
        padding: .9rem .8rem;
        background: #173b57;
        color: #fff;
        font-size: .71rem;
        font-weight: 800;
        letter-spacing: .055em;
        text-transform: uppercase;
    }

    .fm-table td,
    .fm-journal-table tbody td {
        padding: .82rem .8rem;
        font-size: .8rem;
        line-height: 1.5;
    }

    .fm-table tbody tr,
    .fm-journal-table tbody tr { transition: background .16s ease; }

    .fm-table tbody tr:hover,
    .fm-journal-table tbody tr:hover {
        background: rgb(37 99 235 / .065);
    }

    /* Status badges */
    .fm-status,
    .fm-journal-status {
        border-radius: 999px;
        padding: .32rem .68rem;
        font-size: .69rem;
        font-weight: 800;
        letter-spacing: .025em;
    }

    .fm-journal-status.draft {
        color: #64748b;
        background: rgb(148 163 184 / .13);
    }

    .fm-journal-status.submitted {
        color: #2563eb;
        background: rgb(37 99 235 / .10);
    }

    .fm-journal-status.approved {
        color: #15803d;
        background: rgb(22 163 74 / .10);
    }

    .fm-journal-status.posted {
        color: #047857;
        background: rgb(16 185 129 / .12);
    }

    .fm-journal-status.rejected,
    .fm-journal-status.cancelled {
        color: #b91c1c;
        background: rgb(220 38 38 / .10);
    }

    /* Journal and Chart of Accounts */
    .fm-journal-line {
        border: 1px solid var(--fm-border);
        border-radius: .9rem;
        background: rgb(148 163 184 / .045);
        transition: border-color .18s ease, box-shadow .18s ease;
    }

    .fm-journal-line:hover {
        border-color: rgb(37 99 235 / .32);
        box-shadow: 0 4px 14px rgb(15 23 42 / .045);
    }

    .fm-journal-line-number {
        color: #2563eb;
        font-size: .8rem;
        font-weight: 850;
    }

    .fm-journal-filters {
        border: 1px solid var(--fm-border);
        border-radius: .9rem;
    }

    .fm-journal-amount-debit .fm-input { border-left: 3px solid #2875d7; }
    .fm-journal-amount-credit .fm-input { border-left: 3px solid #0f9870; }

    .fm-coa-hero {
        border-radius: 1rem;
        box-shadow: var(--fm-shadow);
    }

    .fm-coa-filters { border-color: var(--fm-border); }

    /* Dark mode */
    .dark .fm-wrap {
        --fm-surface: #172334;
        --fm-border: rgb(148 163 184 / .19);
        --fm-shadow: 0 10px 28px rgb(0 0 0 / .16);
    }

    .dark .fm-panel,
    .dark .fm-tabs,
    .dark .fm-grid > .fm-stat,
    .dark .fm-table-wrap,
    .dark .fm-journal-table-wrap {
        background-color: #172334;
    }

    .dark .fm-grid > .fm-stat:nth-child(1) {
        background: radial-gradient(circle at 100% 0%, rgb(37 99 235 / .19), transparent 48%), #172334;
    }

    .dark .fm-grid > .fm-stat:nth-child(2) {
        background: radial-gradient(circle at 100% 0%, rgb(15 139 104 / .19), transparent 48%), #172334;
    }

    .dark .fm-grid > .fm-stat:nth-child(3) {
        background: radial-gradient(circle at 100% 0%, rgb(118 85 166 / .2), transparent 48%), #172334;
    }

    .dark .fm-grid > .fm-stat:nth-child(4) {
        background: radial-gradient(circle at 100% 0%, rgb(193 139 53 / .19), transparent 48%), #172334;
    }

    .dark .fm-grid > .fm-stat:nth-child(5),
    .dark .fm-grid > .fm-stat:nth-child(6) { background: #172334; }

    .dark .fm-input {
        border-color: rgb(148 163 184 / .28);
        background-color: #101c2b;
        color: #e2e8f0;
    }

    .dark .fm-input:focus {
        border-color: #60a5fa;
        box-shadow: 0 0 0 3px rgb(59 130 246 / .19);
    }

    .dark .fm-muted { color: #9aabc0; }

    .dark .fm-table th,
    .dark .fm-journal-table thead th { background: #102b42; }

    .dark .fm-journal-line,
    .dark .fm-journal-filters { background: rgb(15 23 42 / .28); }

    /* Responsive */
    @media (max-width: 768px) {
        .fm-wrap { gap: .9rem; }
        .fm-tabs { position: relative; top: auto; padding: .5rem; }
        .fm-tab { padding: .58rem .72rem; font-size: .74rem; }
        .fm-panel { padding: 1rem; border-radius: .85rem; }
        .fm-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .fm-grid > .fm-stat { min-height: 105px; padding: .9rem; }
        .fm-stat strong { font-size: 1.3rem; }
    }

    @media (max-width: 480px) {
        .fm-grid { grid-template-columns: 1fr; }
        .fm-grid > .fm-stat { min-height: 90px; }
        .fm-form-actions { align-items: stretch; }
        .fm-form-actions .fm-button { width: 100%; }
    }

    @media (prefers-reduced-motion: reduce) {
        .fm-wrap,
        .fm-grid > .fm-stat { animation: none !important; }

        .fm-wrap *,
        .fm-wrap *::before,
        .fm-wrap *::after {
            scroll-behavior: auto !important;
            transition-duration: .01ms !important;
            animation-duration: .01ms !important;
            animation-iteration-count: 1 !important;
        }
    }



    /* INCOME STATEMENT: responsive account tables */
    .fm-income-statement-accounts {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
        width: 100%;
        min-width: 0;
    }

    .fm-income-statement-accounts > div {
        min-width: 0;
        max-width: 100%;
    }

    .fm-income-statement-accounts .fm-table {
        width: 100%;
        min-width: 0;
        table-layout: fixed;
    }

    .fm-income-statement-accounts .fm-table th:first-child,
    .fm-income-statement-accounts .fm-table td:first-child {
        width: 75%;
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: normal;
    }

    .fm-income-statement-accounts .fm-table th:last-child,
    .fm-income-statement-accounts .fm-table td:last-child {
        width: 25%;
        text-align: right;
        white-space: nowrap;
    }

    @media (max-width: 768px) {
        .fm-income-statement-accounts {
            grid-template-columns: minmax(0, 1fr);
        }
    }

</style>
