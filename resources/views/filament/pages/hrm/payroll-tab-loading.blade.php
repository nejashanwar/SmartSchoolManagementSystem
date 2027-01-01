<div
    class="payroll-workspace payroll-tab-loading-wrapper"
    wire:loading.flex
    wire:target="activeTab"
    role="status"
    aria-live="polite"
>
    <div class="payroll-tab-loading">
        <span class="payroll-tab-loading__spinner" aria-hidden="true"></span>

        <div class="payroll-tab-loading__text">
            <strong>Loading payroll data...</strong>
            <span>Please wait while this tab is being prepared.</span>
        </div>
    </div>
</div>
