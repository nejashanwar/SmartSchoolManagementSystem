<style>
    /* Madrasa Ifaa Islaamaa - Shared Finance Extension Design */
    #finance-extension-ui {
        --fm-navy: #102d46;
        --fm-blue: #2563eb;
        --fm-emerald: #0f8b68;
        --fm-surface: #ffffff;
        --fm-border: rgb(148 163 184 / .22);
        --fm-shadow: 0 10px 30px rgb(15 23 42 / .055);
        width: 100%;
        max-width: 100%;
        display: grid;
        gap: 1.25rem;
        color: inherit;
        font-family: inherit;
        animation: fm-extension-enter .35s ease both;
    }

    #finance-extension-ui > * { min-width: 0; }

    @keyframes fm-extension-enter {
        from { opacity: 0; transform: translateY(7px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Navigation tabs */
    #finance-extension-ui > .flex.flex-wrap.gap-2 {
        position: sticky;
        top: .5rem;
        z-index: 20;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .45rem;
        padding: .65rem;
        border: 1px solid var(--fm-border);
        border-radius: 1rem;
        background: var(--fm-surface);
        box-shadow: var(--fm-shadow);
    }

    #finance-extension-ui > .flex.flex-wrap.gap-2 > button,
    #finance-extension-ui > .flex.flex-wrap.gap-2 > .fi-btn {
        min-height: 40px;
        padding: .65rem .95rem;
        border: 1px solid transparent;
        border-radius: .7rem;
        font-size: .79rem;
        font-weight: 750;
        transition: all .2s ease;
    }

    #finance-extension-ui > .flex.flex-wrap.gap-2 > button:hover,
    #finance-extension-ui > .flex.flex-wrap.gap-2 > .fi-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 14px rgb(16 45 70 / .12);
    }

    /* Main panels and forms */
    #finance-extension-ui section,
    #finance-extension-ui form,
    #finance-extension-ui > .overflow-x-auto,
    #finance-extension-ui .rounded-xl.border.bg-white {
        min-width: 0;
        border: 1px solid var(--fm-border);
        border-radius: 1.05rem;
        background: var(--fm-surface);
        box-shadow: var(--fm-shadow);
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    #finance-extension-ui section:hover,
    #finance-extension-ui > .overflow-x-auto:hover {
        border-color: rgb(59 130 246 / .25);
        box-shadow: 0 13px 32px rgb(15 23 42 / .075);
    }

    #finance-extension-ui form {
        padding: 1.35rem;
    }

    #finance-extension-ui section {
        padding: 1.35rem;
    }

    #finance-extension-ui h2 {
        font-size: 1.08rem;
        font-weight: 800;
        letter-spacing: -.035em;
        line-height: 1.35;
    }

    #finance-extension-ui h3 {
        font-size: .94rem;
        font-weight: 750;
        letter-spacing: -.015em;
    }

    #finance-extension-ui p {
        line-height: 1.6;
    }

    /* Inputs */
    #finance-extension-ui input:not([type=checkbox]):not([type=radio]),
    #finance-extension-ui select,
    #finance-extension-ui textarea {
        width: 100%;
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

    #finance-extension-ui textarea {
        min-height: 88px;
        resize: vertical;
    }

    #finance-extension-ui input:hover,
    #finance-extension-ui select:hover,
    #finance-extension-ui textarea:hover {
        border-color: rgb(59 130 246 / .48);
    }

    #finance-extension-ui input:focus,
    #finance-extension-ui select:focus,
    #finance-extension-ui textarea:focus {
        outline: none;
        border-color: #2875d7;
        box-shadow: 0 0 0 3px rgb(37 99 235 / .14);
    }

    #finance-extension-ui label {
        display: block;
        margin-bottom: .35rem;
        font-size: .78rem;
        font-weight: 750;
        line-height: 1.4;
    }

    #finance-extension-ui input::placeholder,
    #finance-extension-ui textarea::placeholder {
        color: #94a3b8;
        font-weight: 450;
    }

    #finance-extension-ui input:disabled,
    #finance-extension-ui input[readonly],
    #finance-extension-ui select:disabled,
    #finance-extension-ui textarea:disabled {
        opacity: .65;
        cursor: not-allowed;
    }

    /* Buttons */
    #finance-extension-ui button,
    #finance-extension-ui [role=button],
    #finance-extension-ui .fi-btn {
        transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
    }

    #finance-extension-ui button:hover:not(:disabled),
    #finance-extension-ui [role=button]:hover:not([aria-disabled=true]) {
        filter: brightness(1.06);
    }

    #finance-extension-ui button:focus-visible,
    #finance-extension-ui [role=button]:focus-visible {
        outline: 3px solid rgb(59 130 246 / .4);
        outline-offset: 2px;
    }

    #finance-extension-ui button:disabled {
        opacity: .55;
        cursor: not-allowed;
    }

    /* Tables */
    #finance-extension-ui .overflow-x-auto {
        max-width: 100%;
        overflow-x: auto;
        scrollbar-width: thin;
    }

    #finance-extension-ui table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: .81rem;
    }

    #finance-extension-ui table th {
        padding: .9rem .8rem;
        background: #173b57;
        color: #fff;
        font-size: .71rem;
        font-weight: 800;
        letter-spacing: .055em;
        text-align: left;
        text-transform: uppercase;
        white-space: nowrap;
    }

    #finance-extension-ui table td {
        padding: .82rem .8rem;
        border-bottom: 1px solid rgb(148 163 184 / .18);
        font-size: .8rem;
        line-height: 1.5;
        vertical-align: middle;
    }

    #finance-extension-ui table tbody tr {
        transition: background .15s ease;
    }

    #finance-extension-ui table tbody tr:hover {
        background: rgb(59 130 246 / .055);
    }

    #finance-extension-ui table td strong {
        font-weight: 750;
    }

    /* Statistic cards - used by all three pages */
    #finance-extension-ui .fm-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1.05rem;
    }

    #finance-extension-ui .fm-stat {
        --stat-accent: #2563eb;
        --stat-soft: rgb(37 99 235 / .13);
        position: relative;
        isolation: isolate;
        display: flex;
        min-width: 0;
        min-height: 126px;
        flex-direction: column;
        justify-content: center;
        gap: .35rem;
        overflow: hidden;
        padding: 1.2rem 1.3rem 1.2rem 1.45rem;
        border: 1px solid rgb(37 99 235 / .23);
        border-left: 5px solid var(--stat-accent);
        border-radius: 1rem;
        background:
            radial-gradient(circle at 92% 8%, var(--stat-soft), transparent 48%),
            var(--fm-surface);
        box-shadow: 0 5px 18px rgb(15 23 42 / .065);
        transition: transform .24s ease, box-shadow .24s ease, border-color .24s ease;
        animation: fm-extension-card-enter .45s ease both;
    }

    #finance-extension-ui .fm-stat::after {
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

    #finance-extension-ui .fm-stat:nth-child(6n + 2) {
        --stat-accent: #059669;
        --stat-soft: rgb(5 150 105 / .16);
        border-color: rgb(5 150 105 / .27);
    }

    #finance-extension-ui .fm-stat:nth-child(6n + 3) {
        --stat-accent: #7c3aed;
        --stat-soft: rgb(124 58 237 / .15);
        border-color: rgb(124 58 237 / .25);
    }

    #finance-extension-ui .fm-stat:nth-child(6n + 4) {
        --stat-accent: #d97706;
        --stat-soft: rgb(217 119 6 / .17);
        border-color: rgb(217 119 6 / .28);
    }

    #finance-extension-ui .fm-stat > strong {
        position: relative;
        z-index: 1;
        margin-top: .35rem;
        color: var(--stat-accent);
        font-size: clamp(1.45rem, 2.5vw, 1.9rem);
        font-weight: 850;
        line-height: 1.15;
        letter-spacing: -.045em;
        font-variant-numeric: tabular-nums;
    }

    #finance-extension-ui .fm-stat > span,
    #finance-extension-ui .fm-stat > .fm-muted {
        position: relative;
        z-index: 1;
        color: inherit;
        font-size: .76rem;
        font-weight: 800;
        line-height: 1.4;
        letter-spacing: .045em;
        text-transform: uppercase;
    }

    #finance-extension-ui .fm-stat:hover {
        transform: translateY(-5px);
        border-color: var(--stat-accent);
        box-shadow: 0 14px 28px rgb(15 23 42 / .13);
    }

    @keyframes fm-extension-card-enter {
        from { opacity: 0; transform: translateY(9px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Collapsible form headers */
    #finance-extension-ui details.fm-details {
        min-width: 0;
        overflow: hidden;
        border: 1px solid var(--fm-border);
        border-radius: 1rem;
        background: var(--fm-surface);
        box-shadow: var(--fm-shadow);
    }

    #finance-extension-ui details.fm-details > summary {
        display: flex;
        min-height: 58px;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: .95rem 1.2rem;
        color: inherit;
        font-size: .9rem;
        font-weight: 800;
        cursor: pointer;
        list-style: none;
        transition: background .18s ease, color .18s ease;
    }

    #finance-extension-ui details.fm-details > summary::-webkit-details-marker {
        display: none;
    }

    #finance-extension-ui details.fm-details > summary::after {
        content: "+";
        display: grid;
        width: 28px;
        height: 28px;
        flex: 0 0 28px;
        place-items: center;
        border-radius: 50%;
        background: rgb(37 99 235 / .1);
        color: #2563eb;
        font-size: 1.15rem;
        font-weight: 700;
    }

    #finance-extension-ui details.fm-details[open] > summary {
        border-bottom: 1px solid var(--fm-border);
        background: rgb(37 99 235 / .045);
    }

    #finance-extension-ui details.fm-details[open] > summary::after {
        content: "−";
    }

    #finance-extension-ui details.fm-details > form,
    #finance-extension-ui details.fm-details > .fm-details-body {
        padding: 1.25rem;
    }

    /* Alerts, helper text and errors */
    #finance-extension-ui .fm-muted {
        color: #718096;
        font-size: .78rem;
        line-height: 1.65;
    }

    #finance-extension-ui .fm-error,
    #finance-extension-ui .text-danger-600,
    #finance-extension-ui .text-danger-500 {
        display: block;
        margin-top: .3rem;
        color: #dc2626;
        font-size: .74rem;
        font-weight: 650;
    }

    #finance-extension-ui .fm-form-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: .6rem;
        padding-top: 1rem;
        border-top: 1px solid var(--fm-border);
    }

    #finance-extension-ui .tabular-nums {
        font-variant-numeric: tabular-nums;
    }

    /* Dark mode */
    .dark #finance-extension-ui {
        --fm-surface: #172334;
        --fm-border: rgb(148 163 184 / .19);
        --fm-shadow: 0 10px 28px rgb(0 0 0 / .16);
    }

    .dark #finance-extension-ui section,
    .dark #finance-extension-ui form,
    .dark #finance-extension-ui > .overflow-x-auto,
    .dark #finance-extension-ui .rounded-xl.border.bg-white,
    .dark #finance-extension-ui > .flex.flex-wrap.gap-2,
    .dark #finance-extension-ui details.fm-details {
        background-color: #172334;
    }

    .dark #finance-extension-ui input:not([type=checkbox]):not([type=radio]),
    .dark #finance-extension-ui select,
    .dark #finance-extension-ui textarea {
        border-color: rgb(148 163 184 / .28);
        background-color: #101c2b;
        color: #e2e8f0;
    }

    .dark #finance-extension-ui .fm-muted {
        color: #9aabc0;
    }

    .dark #finance-extension-ui .fm-stat {
        background:
            radial-gradient(circle at 92% 8%, var(--stat-soft), transparent 52%),
            #172235;
        box-shadow: 0 6px 20px rgb(0 0 0 / .2);
    }

    .dark #finance-extension-ui .fm-stat > span,
    .dark #finance-extension-ui .fm-stat > .fm-muted {
        color: #e2e8f0;
    }

    .dark #finance-extension-ui details.fm-details[open] > summary {
        background: rgb(37 99 235 / .1);
    }

    /* Responsive */
    @media (max-width: 1024px) {
        #finance-extension-ui .fm-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 768px) {
        #finance-extension-ui { gap: .9rem; }

        #finance-extension-ui > .flex.flex-wrap.gap-2 {
            position: relative;
            top: auto;
            padding: .5rem;
        }

        #finance-extension-ui section,
        #finance-extension-ui form {
            padding: 1rem;
        }
    }

    @media (max-width: 480px) {
        #finance-extension-ui .fm-grid {
            grid-template-columns: 1fr;
        }

        #finance-extension-ui .fm-stat {
            min-height: 90px;
            padding: .9rem;
        }

        #finance-extension-ui > .flex.flex-wrap.gap-2 > button,
        #finance-extension-ui > .flex.flex-wrap.gap-2 > .fi-btn {
            flex: 1 1 auto;
            padding: .55rem .65rem;
            font-size: .75rem;
        }

        #finance-extension-ui table {
            min-width: 700px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        #finance-extension-ui,
        #finance-extension-ui .fm-stat {
            animation: none !important;
        }

        #finance-extension-ui *,
        #finance-extension-ui *::before,
        #finance-extension-ui *::after {
            scroll-behavior: auto !important;
            transition-duration: .01ms !important;
            animation-duration: .01ms !important;
            animation-iteration-count: 1 !important;
        }
    }


/* =========================================================
   FINANCE_EXTENSION_UI_POLISH_V2
   Shared visual alignment with Finance Management.
   Presentation only: no business logic or data changes.
   ========================================================= */

#finance-extension-ui.fm-wrap {
    --fm-navy: #102d46;
    --fm-blue: #2563eb;
    --fm-emerald: #0f8b68;
    --fm-gold: #c18b35;
    --fm-violet: #7655a6;
    font-family: inherit;
    width: 100%;
    max-width: 100%;
    animation: fm-extension-page-enter .35s ease both;
}

@keyframes fm-extension-page-enter {
    from { opacity: 0; transform: translateY(7px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Tabs */
#finance-extension-ui > .flex.flex-wrap.gap-2 {
    display: flex;
    flex-wrap: wrap;
    gap: .55rem;
    padding: .55rem;
    border: 1px solid var(--fm-border, #dbe3eb);
    border-radius: 1rem;
    background: var(--fm-surface, #fff);
    box-shadow: var(--fm-shadow, 0 5px 18px rgba(16,45,70,.06));
}

#finance-extension-ui > .flex.flex-wrap.gap-2 > button,
#finance-extension-ui > .flex.flex-wrap.gap-2 > [type="button"] {
    border-radius: .7rem;
    font-size: .82rem;
    font-weight: 750;
    transition: transform .2s ease, box-shadow .2s ease;
}

#finance-extension-ui > .flex.flex-wrap.gap-2 > button:hover,
#finance-extension-ui > .flex.flex-wrap.gap-2 > [type="button"]:hover {
    transform: translateY(-2px);
}

/* Main forms: premium Finance Management panel */
#finance-extension-ui > form,
#finance-extension-ui form.rounded-xl {
    border: 1px solid var(--fm-border, #dbe3eb) !important;
    border-radius: 1rem !important;
    background: var(--fm-surface, #fff) !important;
    padding: 1.35rem !important;
    box-shadow: var(--fm-shadow, 0 5px 18px rgba(16,45,70,.06));
    transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
}

#finance-extension-ui > form:hover,
#finance-extension-ui form.rounded-xl:hover {
    border-color: rgba(37,99,235,.28) !important;
    box-shadow: 0 12px 28px rgba(16,45,70,.09);
}

#finance-extension-ui form h2,
#finance-extension-ui form h3,
#finance-extension-ui > div > h2 {
    color: var(--fm-navy);
    font-size: 1rem;
    font-weight: 800;
    letter-spacing: -.015em;
}

/* Labels and fields */
#finance-extension-ui label {
    display: block;
    margin-bottom: .35rem;
    color: #344b60;
    font-size: .78rem;
    font-weight: 750;
}

#finance-extension-ui input:not([type="checkbox"]):not([type="radio"]),
#finance-extension-ui select,
#finance-extension-ui textarea {
    width: 100%;
    min-height: 44px;
    border: 1px solid #cbd5e1 !important;
    border-radius: .7rem !important;
    background-color: #fff !important;
    padding: .65rem .8rem !important;
    color: #172b3d !important;
    font-size: .84rem;
    transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
}

#finance-extension-ui textarea {
    min-height: 82px;
}

#finance-extension-ui input:focus,
#finance-extension-ui select:focus,
#finance-extension-ui textarea:focus {
    outline: none !important;
    border-color: var(--fm-blue) !important;
    box-shadow: 0 0 0 3px rgba(37,99,235,.13) !important;
}

/* Form actions */
#finance-extension-ui form > .flex.justify-end,
#finance-extension-ui .flex.justify-end.gap-2,
#finance-extension-ui .flex.justify-end {
    padding-top: .8rem;
    border-top: 1px solid rgba(148,163,184,.2);
}

/* Tables */
#finance-extension-ui .overflow-x-auto.rounded-xl {
    overflow-x: auto;
    border: 1px solid var(--fm-border, #dbe3eb);
    border-radius: 1rem;
    background: var(--fm-surface, #fff);
    padding: 1rem;
    box-shadow: var(--fm-shadow, 0 5px 18px rgba(16,45,70,.06));
}

#finance-extension-ui table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: .82rem;
}

#finance-extension-ui table thead th {
    padding: .85rem .75rem;
    background: #173b57;
    color: #fff;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .045em;
    text-transform: uppercase;
    white-space: nowrap;
}

#finance-extension-ui table thead th:first-child {
    border-radius: .55rem 0 0 .55rem;
}

#finance-extension-ui table thead th:last-child {
    border-radius: 0 .55rem .55rem 0;
}

#finance-extension-ui table tbody td {
    padding: .8rem .75rem;
    border-bottom: 1px solid #e8edf2;
    vertical-align: middle;
}

#finance-extension-ui table tbody tr {
    transition: background .18s ease;
}

#finance-extension-ui table tbody tr:hover {
    background: rgba(37,99,235,.045);
}

#finance-extension-ui table tbody tr:last-child td {
    border-bottom: 0;
}

/* Information banners */
#finance-extension-ui > .rounded-xl.border.p-4,
#finance-extension-ui > div.rounded-xl.border.p-4 {
    border-radius: .85rem !important;
    line-height: 1.65;
    box-shadow: 0 3px 12px rgba(16,45,70,.035);
}

/* Nested transaction history */
#finance-extension-ui table .bg-gray-50,
#finance-extension-ui table .bg-gray-800 {
    background: rgba(148,163,184,.08);
}

#finance-extension-ui table .rounded-lg.border.bg-white {
    border: 1px solid var(--fm-border, #dbe3eb);
    border-radius: .7rem;
    box-shadow: 0 2px 8px rgba(16,45,70,.035);
    transition: border-color .2s ease, box-shadow .2s ease;
}

#finance-extension-ui table .rounded-lg.border.bg-white:hover {
    border-color: rgba(37,99,235,.3);
    box-shadow: 0 5px 14px rgba(16,45,70,.07);
}

/* Numeric financial values */
#finance-extension-ui .tabular-nums,
#finance-extension-ui td.text-right {
    font-variant-numeric: tabular-nums;
}

/* Dark mode */
.dark #finance-extension-ui > .flex.flex-wrap.gap-2,
.dark #finance-extension-ui > form,
.dark #finance-extension-ui form.rounded-xl,
.dark #finance-extension-ui .overflow-x-auto.rounded-xl {
    background: #111f30 !important;
    border-color: #2c4055 !important;
}

.dark #finance-extension-ui form h2,
.dark #finance-extension-ui form h3,
.dark #finance-extension-ui > div > h2 {
    color: #e5edf6;
}

.dark #finance-extension-ui label {
    color: #d2deeb;
}

.dark #finance-extension-ui input:not([type="checkbox"]):not([type="radio"]),
.dark #finance-extension-ui select,
.dark #finance-extension-ui textarea {
    color: #e5edf6 !important;
    background-color: #17283b !important;
    border-color: #40546a !important;
}

.dark #finance-extension-ui table tbody td {
    border-color: #2c4055;
    color: #dce6f1;
}

.dark #finance-extension-ui table tbody tr:hover {
    background: rgba(96,165,250,.08);
}

.dark #finance-extension-ui table thead th {
    background: #0b263d;
}

.dark #finance-extension-ui table .rounded-lg.border.bg-white {
    background: #17283b !important;
    border-color: #40546a;
}

/* Responsive */
@media (max-width: 768px) {
    #finance-extension-ui > form,
    #finance-extension-ui form.rounded-xl {
        padding: 1rem !important;
    }

    #finance-extension-ui .overflow-x-auto.rounded-xl {
        padding: .65rem;
    }

    #finance-extension-ui table {
        font-size: .76rem;
    }
}

@media (prefers-reduced-motion: reduce) {
    #finance-extension-ui,
    #finance-extension-ui *,
    #finance-extension-ui *::before,
    #finance-extension-ui *::after {
        animation-duration: .01ms !important;
        transition-duration: .01ms !important;
        scroll-behavior: auto !important;
    }
}



/* FINANCE_EXTENSION_COLLAPSIBLE_FORMS_V1 */
#finance-extension-ui details.fm-collapsible-form {
    overflow: hidden;
    margin: 0;
    border: 1px solid var(--fm-border, #dbe3eb);
    border-radius: 1rem;
    background: var(--fm-surface, #fff);
    box-shadow: var(--fm-shadow, 0 5px 18px rgba(16,45,70,.06));
    transition: border-color .2s ease, box-shadow .2s ease;
}

#finance-extension-ui details.fm-collapsible-form:hover {
    border-color: rgba(37,99,235,.3);
    box-shadow: 0 10px 25px rgba(16,45,70,.08);
}

#finance-extension-ui details.fm-collapsible-form > summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1rem 1.25rem;
    cursor: pointer;
    list-style: none;
    color: var(--fm-navy, #102d46);
    font-size: .92rem;
    font-weight: 800;
    user-select: none;
}

#finance-extension-ui details.fm-collapsible-form > summary::-webkit-details-marker {
    display: none;
}

#finance-extension-ui details.fm-collapsible-form > summary::after {
    content: "+";
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 1.8rem;
    width: 1.8rem;
    height: 1.8rem;
    border-radius: .55rem;
    background: rgba(37,99,235,.09);
    color: var(--fm-blue, #2563eb);
    font-size: 1.2rem;
    font-weight: 800;
}

#finance-extension-ui details.fm-collapsible-form[open] > summary::after {
    content: "−";
}

#finance-extension-ui details.fm-collapsible-form > summary:hover {
    background: rgba(37,99,235,.045);
}

#finance-extension-ui .fm-details-hint {
    margin-left: auto;
    color: #64748b;
    font-size: .7rem;
    font-weight: 600;
}

#finance-extension-ui details.fm-collapsible-form > form {
    border: 0 !important;
    border-top: 1px solid var(--fm-border, #dbe3eb) !important;
    border-radius: 0 !important;
    box-shadow: none !important;
}

.dark #finance-extension-ui details.fm-collapsible-form {
    background: #111f30;
    border-color: #2c4055;
}

.dark #finance-extension-ui details.fm-collapsible-form > summary {
    color: #e5edf6;
}

.dark #finance-extension-ui .fm-details-hint {
    color: #a8b8ca;
}

@media (max-width: 640px) {
    #finance-extension-ui details.fm-collapsible-form > summary {
        padding: .85rem;
        font-size: .82rem;
    }

    #finance-extension-ui .fm-details-hint {
        font-size: .65rem;
    }
}

</style>
