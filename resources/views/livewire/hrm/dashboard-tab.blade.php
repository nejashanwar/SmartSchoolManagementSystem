
<div class="space-y-7">

<style>
    /* HRM OVERVIEW — FINANCE-STYLE BRAND DESIGN */

    .hrm-overview {
        display: grid;
        gap: 1.5rem;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        --hrm-brand: #172b4d;
        --hrm-border: rgb(148 163 184 / .25);
    }

    /* Main panels */
    .hrm-overview .fm-panel {
        min-width: 0;
        padding: 1.25rem;
        border: 1px solid var(--hrm-border);
        border-radius: 1rem;
        background: var(--fi-section-bg, #fff);
        box-shadow: 0 3px 14px rgb(15 23 42 / .045);
    }

    .hrm-overview .fm-title {
        margin-bottom: .55rem;
        color: var(--hrm-brand);
        font-size: 1.08rem;
        font-weight: 800;
        letter-spacing: -.035em;
        line-height: 1.4;
    }

    .hrm-overview .fm-muted {
        color: #718096;
        font-size: .78rem;
        font-weight: 500;
        line-height: 1.6;
    }

    /* Statistics layout: three equal columns on desktop */
    .hrm-overview .fm-grid {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        align-items: stretch;
        gap: 1rem;
        width: 100%;
        min-width: 0;
    }

    /* Finance-inspired colored statistic cards */
    .hrm-overview .fm-grid > .fm-stat {
        --stat-accent: #172b4d;
        --stat-soft: rgb(23 43 77 / .13);

        position: relative;
        isolation: isolate;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: .35rem;
        min-width: 0;
        min-height: 126px;
        padding: 1.2rem 1.3rem 1.2rem 1.45rem;
        overflow: hidden;
        border: 1px solid rgb(23 43 77 / .22);
        border-left: 5px solid var(--stat-accent);
        border-radius: 1rem;
        background:
            radial-gradient(circle at 92% 8%, var(--stat-soft), transparent 48%),
            var(--fi-section-bg, #fff);
        box-shadow: 0 5px 18px rgb(15 23 42 / .065);
        transition: transform .2s ease, box-shadow .2s ease,
                    border-color .2s ease;
    }

    .hrm-overview .fm-grid > .fm-stat::after {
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

    .hrm-overview .fm-grid > .fm-stat:nth-child(6n + 1) {
        --stat-accent: #172b4d;
        --stat-soft: rgb(23 43 77 / .14);
        border-color: rgb(23 43 77 / .25);
    }

    .hrm-overview .fm-grid > .fm-stat:nth-child(6n + 2) {
        --stat-accent: #059669;
        --stat-soft: rgb(5 150 105 / .15);
        border-color: rgb(5 150 105 / .27);
    }

    .hrm-overview .fm-grid > .fm-stat:nth-child(6n + 3) {
        --stat-accent: #7c3aed;
        --stat-soft: rgb(124 58 237 / .14);
        border-color: rgb(124 58 237 / .25);
    }

    .hrm-overview .fm-grid > .fm-stat:nth-child(6n + 4) {
        --stat-accent: #d97706;
        --stat-soft: rgb(217 119 6 / .15);
        border-color: rgb(217 119 6 / .27);
    }

    .hrm-overview .fm-grid > .fm-stat:nth-child(6n + 5) {
        --stat-accent: #0891b2;
        --stat-soft: rgb(8 145 178 / .15);
        border-color: rgb(8 145 178 / .27);
    }

    .hrm-overview .fm-grid > .fm-stat:nth-child(6n + 6) {
        --stat-accent: #e11d48;
        --stat-soft: rgb(225 29 72 / .13);
        border-color: rgb(225 29 72 / .25);
    }

    .hrm-overview .fm-grid > .fm-stat > strong {
        position: relative;
        z-index: 1;
        display: block;
        margin-top: .35rem;
        color: var(--stat-accent);
        font-size: clamp(1.45rem, 2.3vw, 1.9rem);
        font-weight: 850;
        line-height: 1.2;
        letter-spacing: -.04em;
        overflow-wrap: anywhere;
        font-variant-numeric: tabular-nums;
    }

    .hrm-overview .fm-grid > .fm-stat > .fm-muted {
        position: relative;
        z-index: 1;
        color: #334155;
        font-size: .76rem;
        font-weight: 800;
        line-height: 1.45;
        letter-spacing: .035em;
        text-transform: uppercase;
    }

    .hrm-overview .fm-grid > .fm-stat:hover {
        transform: translateY(-3px);
        border-left-color: var(--stat-accent);
        box-shadow: 0 12px 25px rgb(15 23 42 / .11);
    }

    /* Chart panels */
    .hrm-chart-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
        margin-top: 1.25rem;
    }

    .hrm-chart-grid > div {
        min-width: 0;
        border: 1px solid var(--hrm-border);
        border-radius: .9rem;
        background: var(--fi-section-bg, #fff);
        box-shadow: 0 3px 14px rgb(15 23 42 / .045);
    }

    .hrm-chart-grid > div .fi-section {
        border: 0;
        background: transparent;
        box-shadow: none;
    }

    /* PHASE 1 — Employees by Department chart only */
    .hrm-chart-grid > div:first-child {
        overflow: hidden;
        border: 1px solid rgb(23 43 77 / .18);
        border-radius: 1rem;
        background: var(--fi-section-bg, #fff);
        box-shadow: 0 3px 14px rgb(15 23 42 / .045);
    }

    .hrm-chart-grid > div:first-child .fi-section {
        border: 0;
        border-radius: 1rem;
        background: transparent;
        box-shadow: none;
    }

    .hrm-chart-grid > div:first-child .fi-section-header {
        padding: 1.25rem 1.35rem .65rem;
    }

    .hrm-chart-grid > div:first-child .fi-section-header-heading {
        color: #172b4d;
        font-size: 1rem;
        font-weight: 750;
        letter-spacing: -.02em;
    }

    .hrm-chart-grid > div:first-child .fi-section-header-description {
        margin-top: .35rem;
        color: #718096;
        font-size: .78rem;
        line-height: 1.6;
    }

    .hrm-chart-grid > div:first-child .fi-section-content {
        padding: .65rem 1.25rem 1.25rem;
    }

    .hrm-chart-grid > div:first-child .fi-wi-chart-image {
        min-width: 0;
        width: 100%;
    }

    .hrm-chart-grid > div:first-child .fi-wi-chart-canvas-ctn {
        min-height: 340px;
    }

    .dark .hrm-chart-grid > div:first-child {
        border-color: rgb(148 163 184 / .2);
        background: #172334;
    }

    .dark .hrm-chart-grid > div:first-child .fi-section-header-heading {
        color: #e2e8f0;
    }

    .dark .hrm-chart-grid > div:first-child .fi-section-header-description {
        color: #9aabc0;
    }

    @media (max-width: 640px) {
        .hrm-chart-grid > div:first-child .fi-section-header {
            padding: 1rem 1rem .5rem;
        }

        .hrm-chart-grid > div:first-child .fi-section-content {
            padding: .5rem .75rem 1rem;
        }

        .hrm-chart-grid > div:first-child .fi-wi-chart-canvas-ctn {
            min-height: 300px;
        }
    }

    /* Dark mode */
    .dark .hrm-overview .fm-panel,
    .dark .hrm-chart-grid > div {
        background: #172334;
        border-color: rgb(148 163 184 / .19);
    }

    .dark .hrm-overview .fm-title {
        color: #e2e8f0;
    }

    .dark .hrm-overview .fm-muted {
        color: #9aabc0;
    }

    .dark .hrm-overview .fm-grid > .fm-stat {
        background:
            radial-gradient(circle at 92% 8%, var(--stat-soft), transparent 52%),
            #172334;
        box-shadow: 0 6px 20px rgb(0 0 0 / .20);
    }

    .dark .hrm-overview .fm-grid > .fm-stat > .fm-muted {
        color: #e2e8f0;
    }

    /* Tablet */
    @media (max-width: 768px) {
        .hrm-overview .fm-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }

        .hrm-chart-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .hrm-overview .fm-panel {
            padding: 1rem;
        }
    }

    /* Mobile */
    @media (max-width: 480px) {
        .hrm-overview .fm-grid {
            grid-template-columns: minmax(0, 1fr) !important;
        }

        .hrm-overview .fm-grid > .fm-stat {
            min-height: 100px;
            padding: 1rem 1.1rem 1rem 1.25rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .hrm-overview *,
        .hrm-overview *::before,
        .hrm-overview *::after {
            transition-duration: .01ms !important;
            animation-duration: .01ms !important;
        }
    }

    /* HRM DASHBOARD FILTER TOGGLE — SHARED ACROSS ALL DASHBOARD SECTIONS */
    .hrm-filter-toggle-wrap {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        margin-bottom: .25rem;
    }

    .hrm-filter-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .65rem;
        min-height: 2.85rem;
        padding: .7rem 1.15rem;
        border: 1px solid rgb(23 43 77 / .22);
        border-radius: .8rem;
        background: #172b4d;
        color: #fff;
        font-size: .82rem;
        font-weight: 750;
        letter-spacing: .01em;
        box-shadow: 0 3px 9px rgb(23 43 77 / .13);
        cursor: pointer;
        transition: background-color .2s ease, box-shadow .2s ease,
                    transform .2s ease, border-color .2s ease;
    }

    .hrm-filter-toggle:hover {
        transform: translateY(-1px);
        border-color: #263f68;
        background: #263f68;
        box-shadow: 0 6px 14px rgb(23 43 77 / .2);
    }

    .hrm-filter-toggle:focus-visible {
        outline: 3px solid rgb(23 43 77 / .25);
        outline-offset: 3px;
    }

    .hrm-filter-toggle svg {
        width: 1rem;
        height: 1rem;
        flex-shrink: 0;
    }

    .dark .hrm-filter-toggle {
        border-color: #64748b;
        background: #263f68;
        color: #f8fafc;
    }

    .dark .hrm-filter-toggle:hover {
        background: #34517e;
    }

    @media (max-width: 640px) {
        .hrm-filter-toggle-wrap {
            justify-content: stretch;
        }

        .hrm-filter-toggle {
            width: 100%;
            min-height: 3rem;
        }
    }

    /* HRM DASHBOARD FILTER FORM — CONSISTENT SPACIOUS DESIGN */
    .hrm-dashboard-filters {
        margin-bottom: 1.75rem;
    }

    .hrm-dashboard-filters > div[x-show="filtersOpen"] {
        gap: 1.25rem !important;
        padding: 1.5rem !important;
        border: 1px solid rgb(23 43 77 / .16) !important;
        border-radius: 1rem !important;
        background: #fff !important;
        box-shadow: 0 3px 14px rgb(15 23 42 / .045) !important;
    }

    .hrm-dashboard-filters > div[x-show="filtersOpen"] > label {
        display: grid;
        align-content: start;
        gap: .6rem !important;
        min-width: 0;
        color: #334155 !important;
        font-size: .82rem !important;
        font-weight: 700 !important;
        line-height: 1.5;
    }

    .hrm-dashboard-filters > div[x-show="filtersOpen"] input,
    .hrm-dashboard-filters > div[x-show="filtersOpen"] select {
        width: 100%;
        min-width: 0;
        min-height: 3.1rem !important;
        padding: .75rem 1rem !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: .75rem !important;
        background-color: #fff !important;
        color: #1e293b !important;
        font-size: .875rem !important;
        line-height: 1.5;
        box-shadow: 0 1px 2px rgb(15 23 42 / .04) !important;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .hrm-dashboard-filters > div[x-show="filtersOpen"] input:hover,
    .hrm-dashboard-filters > div[x-show="filtersOpen"] select:hover {
        border-color: rgb(23 43 77 / .45) !important;
    }

    .hrm-dashboard-filters > div[x-show="filtersOpen"] input:focus,
    .hrm-dashboard-filters > div[x-show="filtersOpen"] select:focus {
        border-color: #172b4d !important;
        outline: none;
        box-shadow: 0 0 0 3px rgb(23 43 77 / .12) !important;
    }

    .dark .hrm-dashboard-filters > div[x-show="filtersOpen"] {
        border-color: rgb(148 163 184 / .2) !important;
        background: #172334 !important;
    }

    .dark .hrm-dashboard-filters > div[x-show="filtersOpen"] > label {
        color: #e2e8f0 !important;
    }

    .dark .hrm-dashboard-filters > div[x-show="filtersOpen"] input,
    .dark .hrm-dashboard-filters > div[x-show="filtersOpen"] select {
        border-color: #475569 !important;
        background-color: #0f172a !important;
        color: #f1f5f9 !important;
    }

    .dark .hrm-dashboard-filters > div[x-show="filtersOpen"] input:focus,
    .dark .hrm-dashboard-filters > div[x-show="filtersOpen"] select:focus {
        border-color: #8da5cc !important;
        box-shadow: 0 0 0 3px rgb(141 165 204 / .16) !important;
    }

    @media (max-width: 640px) {
        .hrm-dashboard-filters > div[x-show="filtersOpen"] {
            gap: 1rem !important;
            padding: 1rem !important;
            border-radius: .85rem !important;
        }

        .hrm-dashboard-filters > div[x-show="filtersOpen"] input,
        .hrm-dashboard-filters > div[x-show="filtersOpen"] select {
            min-height: 3rem !important;
        }
    }


    /* =========================================================
       HRM DASHBOARD — WORKFORCE SUMMARY, ALERTS,
       UPCOMING EVENTS AND QUICK ACTIONS
       Madrasa Ifaa Islaamaa brand: #172b4d
       ========================================================= */

    /* Workforce Summary */
    .hrm-workforce-grid {
        gap: 1.25rem !important;
        align-items: stretch;
    }

    .hrm-workforce-card {
        min-width: 0;
        padding: 1.5rem !important;
        border: 1px solid rgb(23 43 77 / .16) !important;
        border-radius: 1rem !important;
        background: var(--fi-section-bg, #fff);
        box-shadow: 0 4px 16px rgb(15 23 42 / .045);
        transition: border-color .2s ease, box-shadow .2s ease,
                    transform .2s ease;
    }

    .hrm-workforce-card:hover {
        transform: translateY(-2px);
        border-color: rgb(23 43 77 / .32) !important;
        box-shadow: 0 9px 22px rgb(15 23 42 / .075);
    }

    .hrm-workforce-card h3 {
        margin-bottom: 1rem;
        padding-bottom: .9rem;
        border-bottom: 1px solid #e2e8f0;
        color: #172b4d;
        font-size: 1rem;
        font-weight: 800;
        line-height: 1.5;
        letter-spacing: -.02em;
    }

    .hrm-workforce-card > p:not(:first-child) {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        min-height: 3.25rem;
        margin: 0;
        padding: .8rem .25rem;
        border-bottom: 1px solid #edf1f5;
        color: #475569;
        font-size: .875rem;
        line-height: 1.5;
    }

    .hrm-workforce-card > p:last-child {
        border-bottom: 0;
    }

    .hrm-workforce-card > p strong {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2.5rem;
        min-height: 2rem;
        padding: .25rem .7rem;
        border: 1px solid rgb(23 43 77 / .12);
        border-radius: .65rem;
        background: rgb(23 43 77 / .07);
        color: #172b4d;
        font-size: .9rem;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
    }

    /* HR Alerts */
    .hrm-alerts-list {
        display: grid;
        gap: .85rem !important;
    }

    .hrm-alert-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        min-height: 5rem;
        padding: 1.2rem 1.4rem !important;
        border: 1px solid #e2e8f0 !important;
        border-left: 4px solid #d97706 !important;
        border-radius: .9rem !important;
        background: var(--fi-section-bg, #fff);
        color: #334155;
        font-size: .9rem;
        font-weight: 650;
        line-height: 1.55;
        text-decoration: none;
        box-shadow: 0 3px 12px rgb(15 23 42 / .035);
        transition: transform .2s ease, border-color .2s ease,
                    box-shadow .2s ease, background-color .2s ease;
    }

    .hrm-alert-item:hover {
        transform: translateY(-2px);
        border-color: rgb(217 119 6 / .35) !important;
        background: #fffbeb !important;
        box-shadow: 0 8px 18px rgb(15 23 42 / .07);
    }

    .hrm-alert-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        min-width: 2.5rem;
        min-height: 2.5rem;
        padding: .4rem .8rem !important;
        border: 1px solid rgb(217 119 6 / .2);
        border-radius: .75rem !important;
        background: #fef3c7 !important;
        color: #92400e !important;
        font-size: .9rem;
        font-weight: 850 !important;
        font-variant-numeric: tabular-nums;
    }

    /* Upcoming Events */
    .hrm-events-list {
        display: grid;
        gap: .9rem !important;
    }

    .hrm-event-item {
        align-items: center;
        gap: 1.25rem !important;
        min-width: 0;
        min-height: 6rem;
        padding: 1.25rem 1.4rem !important;
        border: 1px solid #e2e8f0 !important;
        border-left: 4px solid #172b4d !important;
        border-radius: .95rem !important;
        background: var(--fi-section-bg, #fff);
        box-shadow: 0 3px 12px rgb(15 23 42 / .04);
        transition: border-color .2s ease, box-shadow .2s ease,
                    transform .2s ease;
    }

    .hrm-event-item:hover {
        transform: translateY(-2px);
        border-color: rgb(23 43 77 / .3) !important;
        box-shadow: 0 8px 20px rgb(15 23 42 / .07);
    }

    .hrm-event-date {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 7rem;
        min-height: 3.25rem;
        padding: .65rem .75rem;
        border: 1px solid rgb(23 43 77 / .14);
        border-radius: .75rem;
        background: rgb(23 43 77 / .07);
        color: #172b4d;
        font-size: .85rem;
        font-weight: 800;
        line-height: 1.4;
        text-align: center;
        overflow-wrap: anywhere;
    }

    .hrm-event-details {
        display: grid;
        gap: .4rem;
        min-width: 0;
    }

    .hrm-event-type {
        margin: 0;
        color: #64748b;
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .055em;
        line-height: 1.4;
        text-transform: uppercase;
    }

    .hrm-event-title {
        margin: 0;
        color: #1e293b;
        font-size: .95rem;
        font-weight: 700;
        line-height: 1.55;
        overflow-wrap: anywhere;
    }

    /* Shared empty states */
    .hrm-empty-state {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 7rem;
        margin: 0;
        padding: 1.5rem !important;
        border: 1px dashed #cbd5e1 !important;
        border-radius: .9rem !important;
        background: #f8fafc;
        color: #64748b !important;
        font-size: .875rem;
        line-height: 1.65;
        text-align: center;
    }

    /* Quick Actions */
    .hrm-quick-actions {
        gap: 1rem !important;
        align-items: stretch;
    }

    .hrm-quick-action {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        min-width: 0;
        min-height: 5.25rem;
        padding: 1.25rem 1.4rem !important;
        border: 1px solid rgb(23 43 77 / .17) !important;
        border-left: 4px solid #172b4d !important;
        border-radius: .9rem !important;
        background: var(--fi-section-bg, #fff);
        color: #172b4d !important;
        font-size: .9rem;
        font-weight: 750 !important;
        line-height: 1.55;
        text-decoration: none;
        box-shadow: 0 3px 13px rgb(15 23 42 / .04);
        transition: transform .2s ease, border-color .2s ease,
                    box-shadow .2s ease, background-color .2s ease;
    }

    .hrm-quick-action::after {
        content: "→";
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 2rem;
        width: 2rem;
        height: 2rem;
        border-radius: .65rem;
        background: rgb(23 43 77 / .08);
        color: #172b4d;
        font-size: 1.1rem;
        font-weight: 800;
        transition: transform .2s ease, background-color .2s ease;
    }

    .hrm-quick-action:hover {
        transform: translateY(-3px);
        border-color: rgb(23 43 77 / .35) !important;
        background: #f4f7fb !important;
        box-shadow: 0 9px 22px rgb(15 23 42 / .085);
    }

    .hrm-quick-action:hover::after {
        transform: translateX(3px);
        background: rgb(23 43 77 / .14);
    }

    /* Dark mode */
    .dark .hrm-workforce-card,
    .dark .hrm-alert-item,
    .dark .hrm-event-item,
    .dark .hrm-quick-action {
        background: #172334;
        border-color: rgb(148 163 184 / .2) !important;
    }

    .dark .hrm-workforce-card h3 {
        border-bottom-color: #334155;
        color: #e2e8f0;
    }

    .dark .hrm-workforce-card > p:not(:first-child) {
        border-bottom-color: #334155;
        color: #cbd5e1;
    }

    .dark .hrm-workforce-card > p strong {
        border-color: rgb(148 163 184 / .2);
        background: rgb(148 163 184 / .1);
        color: #e2e8f0;
    }

    .dark .hrm-alert-item {
        color: #e2e8f0;
    }

    .dark .hrm-alert-item:hover {
        background: #292719 !important;
    }

    .dark .hrm-alert-count {
        border-color: rgb(251 191 36 / .2);
        background: #422006 !important;
        color: #fde68a !important;
    }

    .dark .hrm-event-date {
        border-color: rgb(148 163 184 / .2);
        background: rgb(148 163 184 / .1);
        color: #dbeafe;
    }

    .dark .hrm-event-type {
        color: #94a3b8;
    }

    .dark .hrm-event-title {
        color: #e2e8f0;
    }

    .dark .hrm-empty-state {
        border-color: #475569 !important;
        background: #172334;
        color: #94a3b8 !important;
    }

    .dark .hrm-quick-action {
        color: #dbeafe !important;
    }

    .dark .hrm-quick-action::after {
        background: rgb(148 163 184 / .13);
        color: #dbeafe;
    }

    .dark .hrm-quick-action:hover {
        background: #1e293b !important;
    }

    /* Responsive spacing */
    @media (max-width: 640px) {
        .hrm-workforce-card {
            padding: 1.1rem !important;
        }

        .hrm-alert-item,
        .hrm-event-item,
        .hrm-quick-action {
            padding: 1rem !important;
        }

        .hrm-event-item {
            align-items: flex-start;
            gap: .85rem !important;
        }

        .hrm-event-date {
            flex-basis: 5.5rem;
            min-height: 3rem;
            padding: .5rem;
            font-size: .75rem;
        }

        .hrm-event-title,
        .hrm-alert-item,
        .hrm-quick-action {
            font-size: .85rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .hrm-workforce-card,
        .hrm-alert-item,
        .hrm-event-item,
        .hrm-quick-action,
        .hrm-quick-action::after {
            transition: none !important;
        }
    }

</style>


    {{-- Dashboard Filters --}}
    <section x-data="{ filtersOpen: true }" class="hrm-dashboard-filters space-y-4">

        <div class="hrm-filter-toggle-wrap">
            <button
                type="button"
                @click="filtersOpen = !filtersOpen"
                :aria-expanded="filtersOpen.toString()"
                aria-controls="hrm-dashboard-filter-panel"
                class="hrm-filter-toggle"
            >
                <svg x-show="filtersOpen" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                </svg>
                <svg x-show="!filtersOpen" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
                <span x-show="filtersOpen">{{ __('Hide Filters') }}</span>
                <span x-show="!filtersOpen" x-cloak>{{ __('Show Filters') }}</span>
            </button>
        </div>

        <div
            id="hrm-dashboard-filter-panel"
            x-show="filtersOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            @class([
        'grid gap-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900',
        'sm:grid-cols-2 xl:grid-cols-3' => $section === 'overview',
        'sm:grid-cols-2 lg:grid-cols-6' => $section !== 'overview',
    ])>

        <label @class([
            'grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200',
            'text-xs' => $section !== 'overview',
        ])>
            {{ __('From') }}
            <input
                type="date"
                wire:model.live="from"
                @class([
                    'min-h-12 w-full rounded-xl border-gray-300 px-4 py-3 text-sm shadow-sm focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-gray-950 dark:text-white',
                    'rounded border-gray-300 dark:bg-gray-900' => $section !== 'overview',
                ])
            >
        </label>

        <label @class([
            'grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200',
            'text-xs' => $section !== 'overview',
        ])>
            {{ __('To') }}
            <input
                type="date"
                wire:model.live="to"
                @class([
                    'min-h-12 w-full rounded-xl border-gray-300 px-4 py-3 text-sm shadow-sm focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-gray-950 dark:text-white',
                    'rounded border-gray-300 dark:bg-gray-900' => $section !== 'overview',
                ])
            >
        </label>

        <label @class([
            'grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200',
            'text-xs' => $section !== 'overview',
        ])>
            {{ __('Department') }}
            <select
                wire:model.live="departmentId"
                @class([
                    'min-h-12 w-full rounded-xl border-gray-300 px-4 py-3 text-sm shadow-sm focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-gray-950 dark:text-white',
                    'rounded border-gray-300 dark:bg-gray-900' => $section !== 'overview',
                ])
            >
                <option value="">{{ __('All departments') }}</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}">{{ $d->name }}</option>
                @endforeach
            </select>
        </label>

        <label @class([
            'grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200',
            'text-xs' => $section !== 'overview',
        ])>
            {{ __('Employment status') }}
            <select
                wire:model.live="status"
                @class([
                    'min-h-12 w-full rounded-xl border-gray-300 px-4 py-3 text-sm shadow-sm focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-gray-950 dark:text-white',
                    'rounded border-gray-300 dark:bg-gray-900' => $section !== 'overview',
                ])
            >
                <option value="">{{ __('All statuses') }}</option>
                @foreach(['active','on_leave','suspended','separated','draft'] as $s)
                    <option value="{{ $s }}">
                        {{ __(str($s)->replace('_',' ')->title()->toString()) }}
                    </option>
                @endforeach
            </select>
        </label>

        <label @class([
            'grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200',
            'text-xs' => $section !== 'overview',
        ])>
            {{ __('Employee category') }}
            <select
                wire:model.live="category"
                @class([
                    'min-h-12 w-full rounded-xl border-gray-300 px-4 py-3 text-sm shadow-sm focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-gray-950 dark:text-white',
                    'rounded border-gray-300 dark:bg-gray-900' => $section !== 'overview',
                ])
            >
                <option value="">{{ __('All categories') }}</option>
                @foreach(['teaching','administrative','support_staff','other'] as $c)
                    <option value="{{ $c }}">
                        {{ __(str($c)->replace('_',' ')->title()->toString()) }}
                    </option>
                @endforeach
            </select>
        </label>

        <label @class([
            'grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200',
            'text-xs' => $section !== 'overview',
        ])>
            {{ __('Payroll period') }}
            <select
                wire:model.live="payrollPeriodId"
                @class([
                    'min-h-12 w-full rounded-xl border-gray-300 px-4 py-3 text-sm shadow-sm focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-gray-950 dark:text-white',
                    'rounded border-gray-300 dark:bg-gray-900' => $section !== 'overview',
                ])
            >
                <option value="">{{ __('Latest payroll') }}</option>
                @foreach($periods as $p)
                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                @endforeach
            </select>
        </label>
        </div>
    </section>


    {{-- PHASE 1: DASHBOARD OVERVIEW --}}
    @if($section === 'overview')

        <div class="space-y-8">


            {{-- FINANCE-STYLE HRM OVERVIEW --}}
            <div class="hrm-overview">

                {{-- Overview introduction --}}
                <section class="fm-panel">
                    <h2 class="fm-title">{{ __('Human Resource Management') }}</h2>
                    <p class="fm-muted">
                        {{ __('Overview of employee records, workforce distribution, attendance and payroll information.') }}
                    </p>
                </section>

                {{-- Workforce statistics --}}
                <section class="fm-grid">
                    @forelse($dashboard['metrics'] as $m)
                        <div class="fm-stat">
                            <span class="fm-muted">{{ $m['label'] }}</span>
                            <strong>{{ number_format((float) $m['value']) }}</strong>
                        </div>
                    @empty
                        <div class="fm-stat">
                            <span class="fm-muted">{{ __('Workforce Statistics') }}</span>
                            <strong>{{ __('No data available') }}</strong>
                        </div>
                    @endforelse
                </section>

                {{-- Attendance --}}
                <section class="fm-panel">
                    <h2 class="fm-title">{{ __('Today Attendance') }}</h2>
                    <p class="fm-muted">
                        {{ __('Staff attendance overview for today.') }}
                    </p>

                    <div class="fm-grid" style="margin-top:1rem">
                        @forelse($dashboard['attendance'] as $status => $count)
                            <div class="fm-stat">
                                <span class="fm-muted">
                                    {{ __(str($status)->replace('_', ' ')->title()->toString()) }}
                                </span>
                                <strong>{{ number_format((int) $count) }}</strong>
                            </div>
                        @empty
                            <div class="fm-stat">
                                <span class="fm-muted">{{ __('Attendance Records') }}</span>
                                <strong>{{ __('No data available') }}</strong>
                            </div>
                        @endforelse
                    </div>
                </section>

                {{-- Latest Payroll --}}
                <section class="fm-panel">
                    <h2 class="fm-title">{{ __('Latest Payroll Summary') }}</h2>
                    <p class="fm-muted">
                        {{ __('Latest available payroll information.') }}
                    </p>

                    @if(!$dashboard['payroll_visible'])
                        <div class="fm-stat" style="margin-top:1rem">
                            <span class="fm-muted">{{ __('Payroll Access') }}</span>
                            <strong style="font-size:1rem">
                                {{ __('Payroll summary permission is required.') }}
                            </strong>
                        </div>

                    @elseif($dashboard['last_run'])

                        <div class="fm-grid" style="margin-top:1rem">

                            <div class="fm-stat">
                                <span class="fm-muted">{{ __('Payroll Period') }}</span>
                                <strong style="font-size:1rem">
                                    {{ $dashboard['last_run']->period?->name ?? '—' }}
                                </strong>
                            </div>

                            <div class="fm-stat">
                                <span class="fm-muted">{{ __('Payroll Status') }}</span>
                                <strong style="font-size:1rem">
                                    {{ __(str($dashboard['last_run']->status)->replace('_', ' ')->title()->toString()) }}
                                </strong>
                            </div>

                            <div class="fm-stat">
                                <span class="fm-muted">{{ __('Gross Salary') }}</span>
                                <strong>
                                    {{ number_format((float) $dashboard['payroll_totals']['gross'], 2) }}
                                </strong>
                                <span class="fm-muted">ETB</span>
                            </div>

                            <div class="fm-stat">
                                <span class="fm-muted">{{ __('Total Deductions') }}</span>
                                <strong>
                                    {{ number_format((float) $dashboard['payroll_totals']['deductions'], 2) }}
                                </strong>
                                <span class="fm-muted">ETB</span>
                            </div>

                            <div class="fm-stat">
                                <span class="fm-muted">{{ __('Net Salary') }}</span>
                                <strong>
                                    {{ number_format((float) $dashboard['payroll_totals']['net'], 2) }}
                                </strong>
                                <span class="fm-muted">ETB</span>
                            </div>
                        </div>

                        <h3 class="fm-title" style="margin-top:1.5rem">
                            {{ __('Payment Summary') }}
                        </h3>

                        <div class="fm-grid">
                            @forelse($dashboard['payments'] as $status => $count)
                                <div class="fm-stat">
                                    <span class="fm-muted">
                                        {{ __(str($status)->replace('_', ' ')->title()->toString()) }}
                                    </span>
                                    <strong>{{ number_format((int) $count) }}</strong>
                                </div>
                            @empty
                                <div class="fm-stat">
                                    <span class="fm-muted">{{ __('Payment Records') }}</span>
                                    <strong>{{ __('No data available') }}</strong>
                                </div>
                            @endforelse
                        </div>

                    @else
                        <div class="fm-stat" style="margin-top:1rem">
                            <span class="fm-muted">{{ __('Payroll Information') }}</span>
                            <strong style="font-size:1rem">
                                {{ __('No payroll has been generated yet.') }}
                            </strong>
                        </div>
                    @endif
                </section>

                {{-- Workforce Analytics --}}
                <section class="fm-panel">
                    <h2 class="fm-title">{{ __('Workforce Analytics') }}</h2>
                    <p class="fm-muted">
                        {{ __('Visual reports for employee distribution, attendance and payroll costs.') }}
                    </p>

                    <div class="hrm-chart-grid">

                        <div>
                            @livewire(
                                \App\Livewire\Hrm\Charts\EmployeesByDepartmentChart::class,
                                ['chartData' => $dashboard['charts']['departments'] ?? []],
                                key('hrm-employees-by-department-chart')
                            )
                        </div>

                        <div>
                            @livewire(
                                \App\Livewire\Hrm\Charts\WorkforceCategoryChart::class,
                                ['chartData' => $dashboard['charts']['categories'] ?? []],
                                key('hrm-workforce-category-chart')
                            )
                        </div>

                        <div>
                            @livewire(
                                \App\Livewire\Hrm\Charts\AttendanceTrendChart::class,
                                ['chartData' => $dashboard['charts']['attendance'] ?? []],
                                key('hrm-monthly-attendance-chart')
                            )
                        </div>

                        @if($dashboard['payroll_visible'])
                            <div>
                                @livewire(
                                    \App\Livewire\Hrm\Charts\PayrollCostTrendChart::class,
                                    ['chartData' => $dashboard['charts']['payroll'] ?? []],
                                    key('hrm-monthly-payroll-cost-chart')
                                )
                            </div>
                        @endif

                    </div>
                </section>

            </div>


    {{-- EXISTING PHASES: NOT REDESIGNED YET --}}
    @elseif($section === 'workforce')

        <div class="hrm-workforce-grid grid gap-4 lg:grid-cols-2">
            @foreach(['departments'=>__('Employees by department'),'positions'=>__('Employees by position')] as $key=>$title)
                <section class="hrm-workforce-card rounded-xl border p-4">
                    <h3 class="font-semibold">{{ $title }}</h3>
                    @forelse($dashboard[$key] as [$name,$count])
                        <p class="flex justify-between border-b py-2">
                            <span>{{ $name }}</span>
                            <strong>{{ $count }}</strong>
                        </p>
                    @empty
                        <p class="py-3 text-sm text-gray-500">
                            {{ __('No workforce data is available.') }}
                        </p>
                    @endforelse
                </section>
            @endforeach
        </div>

    @elseif($section === 'alerts')

        <section class="hrm-alerts-list space-y-2">
            @forelse($dashboard['alerts'] as $alert)
                <a href="{{ $alert['href'] }}" class="hrm-alert-item flex items-center justify-between rounded-xl border p-4 hover:bg-gray-50 dark:hover:bg-gray-800">
                    <span>{{ $alert['label'] }}</span>
                    <span class="hrm-alert-count rounded-full bg-warning-100 px-3 py-1 font-semibold text-warning-800">
                        {{ $alert['count'] }}
                    </span>
                </a>
            @empty
                <p class="hrm-empty-state rounded-xl border border-dashed p-6 text-center text-gray-500">
                    {{ __('There are no HR alerts requiring action.') }}
                </p>
            @endforelse
        </section>

    @elseif($section === 'events')

        <section class="hrm-events-list space-y-2">
            @forelse($dashboard['upcoming'] as $event)
                <article class="hrm-event-item flex gap-4 rounded-xl border p-4">
                    <strong class="hrm-event-date w-24 shrink-0">{{ $event['date'] }}</strong>
                    <div class="hrm-event-details">
                        <p class="hrm-event-type text-xs text-gray-500">{{ $event['type'] }}</p>
                        <p class="hrm-event-title">{{ $event['title'] }}</p>
                    </div>
                </article>
            @empty
                <p class="hrm-empty-state rounded-xl border border-dashed p-6 text-center text-gray-500">
                    {{ __('No upcoming HR events were found in the next 60 days.') }}
                </p>
            @endforelse
        </section>

    @else

        <section class="hrm-quick-actions grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach([
                ['label'=>__('Register employee'),'url'=>\App\Filament\Pages\Hrm\EmployeeManagement::getUrl()],
                ['label'=>__('Create vacancy'),'url'=>\App\Filament\Pages\Hrm\RecruitmentAndContracts::getUrl().'?tab=vacancies'],
                ['label'=>__('Record staff attendance'),'url'=>\App\Filament\Pages\Hrm\AttendanceAndLeave::getUrl()],
                ['label'=>__('Review leave request'),'url'=>\App\Filament\Pages\Hrm\AttendanceAndLeave::getUrl().'?tab=leave-requests'],
                ['label'=>__('Prepare payroll'),'url'=>\App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\HrmPayrollBudgetResource::getUrl()],
                ['label'=>__('Generate HR report'),'url'=>\App\Filament\Pages\Hrm\HrmReports::getUrl()]
            ] as $action)
                <a href="{{ $action['url'] }}" class="hrm-quick-action rounded-xl border p-4 font-medium text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-950">
                    {{ $action['label'] }} →
                </a>
            @endforeach
        </section>

    @endif

</div>
