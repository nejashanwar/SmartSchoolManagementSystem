<x-filament-panels::page>
    


    <div id="finance-extension-ui" class="fm-wrap space-y-6">
        <div class="flex flex-wrap gap-2">
            <x-filament::button :color="$activeTab === 'revenue' ? 'primary' : 'gray'" wire:click="setTab('revenue')">
                Revenue Register
            </x-filament::button>
            <x-filament::button :color="$activeTab === 'grants' ? 'primary' : 'gray'" wire:click="setTab('grants')">
                Grants & Donations
            </x-filament::button>
        </div>

        @if ($activeTab === 'revenue')
            <div class="rounded-xl border border-info-300 bg-info-50 p-4 text-sm text-info-900 dark:bg-info-950 dark:text-info-100">
                Save a revenue draft first. Submitting creates a journal draft. The revenue is confirmed only after an authorized accountant approves and posts the journal. Student tuition and registration remain in Fee Management.
            </div>

            {{-- REVENUE_STAT_CARDS_V1 --}}
            @php($revenueStats = $this->revenueStatistics())
            <div class="fm-grid grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Total Revenue Records</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($revenueStats['total_records']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">All registered revenue entries</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Confirmed Revenue</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($revenueStats['confirmed_amount'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ number_format($revenueStats['confirmed_records']) }} posted revenue entries</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Draft Records</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($revenueStats['draft_records']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Not yet submitted to accounting</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Pending Accounting</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($revenueStats['pending_records']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Awaiting journal approval and posting</div>
                </div>
            </div>


            <details class="fm-details fm-collapsible-form">
    <summary><span>Record Revenue</span><span class="fm-details-hint">Click to expand or collapse</span></summary>
<form wire:submit="createRevenueDraft" class="space-y-4 rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h2 class="text-lg font-semibold">Record Revenue</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium">Revenue Category *</label>
                        <select wire:model="revenueData.category" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="rental">Rental Income</option>
                            <option value="learning_materials">Learning Materials</option>
                            <option value="transport">Transport</option>
                            <option value="other_student_fees">Other Student Fees</option>
                        </select>
                        @error('revenueData.category') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Revenue Date *</label>
                        <input type="date" wire:model="revenueData.revenue_date" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('revenueData.revenue_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Description *</label>
                        <input wire:model="revenueData.description" required maxlength="255" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('revenueData.description') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Payer / Source *</label>
                        <input wire:model="revenueData.payer_name" required maxlength="255" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('revenueData.payer_name') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Amount (ETB) *</label>
                        <input type="number" min="0.01" step="0.01" wire:model="revenueData.amount" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('revenueData.amount') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Payment Method *</label>
                        <select wire:model="revenueData.payment_method" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="mobile_money">Mobile Money</option>
                        </select>
                        @error('revenueData.payment_method') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Cash / Bank Account *</label>
                        <select wire:model="revenueData.cash_account_id" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="">Select account</option>
                            @foreach ($this->cashAccounts() as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                        @error('revenueData.cash_account_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Cost Center</label>
                        <select wire:model="revenueData.cost_center_id" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="">None</option>
                            @foreach ($this->costCenters() as $center)
                                <option value="{{ $center->id }}">{{ $center->code }} — {{ $center->name }}</option>
                            @endforeach
                        </select>
                        @error('revenueData.cost_center_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Reference Number</label>
                        <input wire:model="revenueData.reference_number" maxlength="100" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('revenueData.reference_number') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium">Notes</label>
                        <textarea wire:model="revenueData.notes" rows="2" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800"></textarea>
                        @error('revenueData.notes') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <x-filament::button type="button" color="gray" outlined wire:click="resetRevenueForm">Clear</x-filament::button>
                    <x-filament::button type="submit">Save Revenue Draft</x-filament::button>
                </div>
            </form>
</details>

            <div class="overflow-x-auto rounded-xl border bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <h2 class="font-semibold">Revenue Register</h2>
                    <button type="button" wire:click="clearRevenueFilters" class="rounded-lg border px-3 py-2 text-sm font-medium">Clear filters</button>
                </div>
 <details class="fm-details fm-collapsible-filter">
 <summary><span class="fm-collapse-title"><span class="fm-collapse-icon">⌕</span> Filter Revenue</span><span class="fm-collapse-action">Show filters <span class="fm-chevron">⌄</span></span></summary>
                <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <input type="search" wire:model.live.debounce.300ms="revenueSearch" placeholder="Search revenue number, payer or description..." class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                    <select wire:model.live="revenueCategoryFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                        <option value="">All categories</option>
                        <option value="rental">Rental Income</option>
                        <option value="learning_materials">Learning Materials</option>
                        <option value="transport">Transport</option>
                        <option value="other_student_fees">Other Student Fees</option>
                    </select>
                    <select wire:model.live="revenueStatusFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                        <option value="">All statuses</option>
                        <option value="draft">Draft</option>
                        <option value="pending_accounting">Pending Accounting</option>
                        <option value="confirmed">Confirmed</option>
                    </select>
                </div>
 </details>
                <table class="w-full min-w-[900px] text-sm">
                    <thead><tr class="border-b text-left">
                        <th class="p-2">Revenue No.</th><th class="p-2">Date</th><th class="p-2">Category</th><th class="p-2">Payer</th><th class="p-2 text-right">Amount</th><th class="p-2">Status</th><th class="p-2">Journal</th><th class="p-2">Action</th>
                    </tr></thead>
                    <tbody>
                    @forelse ($this->revenues() as $record)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2">{{ $record->revenue_number }}</td>
                            <td class="p-2">{{ $record->revenue_date?->format('Y-m-d') }}</td>
                            <td class="p-2">{{ str($record->category)->replace('_', ' ')->title() }}</td>
                            <td class="p-2">{{ $record->payer_name }}</td>
                            <td class="p-2 text-right">{{ number_format((float) $record->amount, 2) }}</td>
                            <td class="p-2"><x-filament::badge :color="$record->status === 'confirmed' ? 'success' : ($record->status === 'pending_accounting' ? 'warning' : 'gray')">{{ str($record->status)->replace('_', ' ')->title() }}</x-filament::badge></td>
                            <td class="p-2">{{ $record->journalEntry?->entry_number ?? '—' }}<div class="text-xs text-gray-500">{{ $record->journalEntry?->status ?? '' }}</div></td>
                            <td class="p-2">
                                @if ($record->status === 'draft')
                                    <x-filament::button size="sm" wire:click="submitRevenueForAccounting({{ $record->id }})" wire:confirm="Create a journal draft for this revenue? It will not be confirmed until the journal is approved and posted.">Submit to Accounting</x-filament::button>
                                @elseif ($record->status === 'pending_accounting')
                                    <span class="text-warning-600">Awaiting posting</span>
                                @elseif ($record->status === 'confirmed')
                                    <span class="text-success-600">Posted</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-6 text-center text-gray-500">No revenue records found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if ($activeTab === 'grants')
            {{-- GRANT_STAT_CARDS_V1 --}}
            @php($grantStats = $this->grantStatistics())
            <div class="fm-grid grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Registered Grants</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($grantStats['total_grants']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ number_format($grantStats['active_grants']) }} active agreements</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Approved Grant Funding</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($grantStats['approved_amount'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Total approved grant commitments</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Confirmed Grant Receipts</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($grantStats['received_amount'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ number_format($grantStats['confirmed_receipts']) }} posted receipt transactions</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Recognized Grant Income</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($grantStats['recognized_amount'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ number_format($grantStats['confirmed_recognitions']) }} posted recognitions · {{ number_format($grantStats['pending_transactions']) }} pending transactions</div>
                </div>
            </div>

            <div class="rounded-xl border border-info-300 bg-info-50 p-4 text-sm text-info-900 dark:bg-info-950 dark:text-info-100">
                <strong>Grant accounting:</strong> Unrestricted grant receipts are recognized as income when received. Restricted grant receipts are recorded as deferred liability; separate recognition is required when grant conditions are fulfilled. Grant balances change only after the related journal is posted.
            </div>

            <details class="fm-details fm-collapsible-form">
    <summary><span>Register Grant / Donation</span><span class="fm-details-hint">Click to expand or collapse</span></summary>
<form wire:submit="createGrantDraft" class="space-y-4 rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h2 class="text-lg font-semibold">Register Grant / Donation</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium">Grantor / Donor *</label>
                        <input wire:model="grantData.grantor_name" required maxlength="180" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('grantData.grantor_name') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Grant Title *</label>
                        <input wire:model="grantData.title" required maxlength="200" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('grantData.title') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Grant Type *</label>
                        <select wire:model="grantData.grant_type" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="unrestricted">Unrestricted</option>
                            <option value="restricted">Restricted / Conditional</option>
                        </select>
                        @error('grantData.grant_type') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Approved Amount (ETB) *</label>
                        <input type="number" min="0.01" step="0.01" wire:model="grantData.approved_amount" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('grantData.approved_amount') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="">
                        <label class="text-sm font-medium">Grant Conditions / Restrictions <span class="text-gray-500">(required for restricted grants)</span></label>
                        <textarea wire:model="grantData.conditions" rows="3" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800"></textarea>
                        @error('grantData.conditions') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Agreement Date</label>
                        <input type="date" wire:model="grantData.agreement_date" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('grantData.agreement_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Start Date</label>
                        <input type="date" wire:model="grantData.start_date" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('grantData.start_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">End Date</label>
                        <input type="date" wire:model="grantData.end_date" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('grantData.end_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Cost Center</label>
                        <select wire:model="grantData.cost_center_id" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="">None</option>
                            @foreach ($this->costCenters() as $center)
                                <option value="{{ $center->id }}">{{ $center->code }} — {{ $center->name }}</option>
                            @endforeach
                        </select>
                        @error('grantData.cost_center_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="">
                        <label class="text-sm font-medium">Notes</label>
                        <textarea wire:model="grantData.notes" rows="2" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800"></textarea>
                        @error('grantData.notes') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <x-filament::button type="button" color="gray" outlined wire:click="resetGrantForm">Clear</x-filament::button>
                    <x-filament::button type="submit">Save Grant Draft</x-filament::button>
                </div>
            </form>
</details>

            <div class="grid grid-cols-1 gap-5">
                <details class="fm-details fm-collapsible-form">
    <summary><span>Record Grant Receipt</span><span class="fm-details-hint">Click to expand or collapse</span></summary>
<form wire:submit="createGrantReceiptDraft" class="space-y-3 rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                    <h3 class="font-semibold">Record Grant Receipt</h3>
                    <p class="text-sm text-gray-500">Only active grants can receive funds. The approved grant amount cannot be exceeded.</p>
                    <div>
                        <label class="text-sm font-medium">Active Grant *</label>
                        <select wire:model="receiptData.grant_id" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="">Select grant</option>
                            @foreach ($this->activeGrants() as $grant)
                                <option value="{{ $grant->id }}">{{ $grant->grant_number }} — {{ $grant->grantor_name }} ({{ $grant->grant_type }})</option>
                            @endforeach
                        </select>
                        @error('receiptData.grant_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Receipt Date *</label>
                        <input type="date" wire:model="receiptData.transaction_date" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('receiptData.transaction_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Amount (ETB) *</label>
                        <input type="number" min="0.01" step="0.01" wire:model="receiptData.amount" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('receiptData.amount') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Cash / Bank Account *</label>
                        <select wire:model="receiptData.cash_account_id" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="">Select account</option>
                            @foreach ($this->cashAccounts() as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                        @error('receiptData.cash_account_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Reference</label>
                        <input wire:model="receiptData.reference_number" maxlength="100" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('receiptData.reference_number') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium">Description</label>
                        <textarea wire:model="receiptData.description" rows="2" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800"></textarea>
                        @error('receiptData.description') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end">
                        <x-filament::button type="submit">Save Receipt Draft</x-filament::button>
                    </div>
                </form>
</details>

                <details class="fm-details fm-collapsible-form">
    <summary><span>Recognize Restricted Grant Income</span><span class="fm-details-hint">Click to expand or collapse</span></summary>
<form wire:submit="createGrantRecognitionDraft" class="space-y-3 rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                    <h3 class="font-semibold">Recognize Restricted Grant Income</h3>
                    <p class="text-sm text-gray-500">Use only after the grant's restrictions or recognition conditions have been fulfilled. Recognition cannot exceed received, unrecognized funds.</p>
                    <div>
                        <label class="text-sm font-medium">Restricted Grant *</label>
                        <select wire:model="recognitionData.grant_id" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="">Select grant</option>
                            @foreach ($this->activeGrants()->where('grant_type', 'restricted') as $grant)
                                <option value="{{ $grant->id }}">{{ $grant->grant_number }} — {{ $grant->grantor_name }}</option>
                            @endforeach
                        </select>
                        @error('recognitionData.grant_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Recognition Date *</label>
                        <input type="date" wire:model="recognitionData.transaction_date" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('recognitionData.transaction_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Amount (ETB) *</label>
                        <input type="number" min="0.01" step="0.01" wire:model="recognitionData.amount" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('recognitionData.amount') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Reference</label>
                        <input wire:model="recognitionData.reference_number" maxlength="100" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('recognitionData.reference_number') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium">Description</label>
                        <textarea wire:model="recognitionData.description" rows="2" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800"></textarea>
                        @error('recognitionData.description') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end">
                        <x-filament::button type="submit">Save Recognition Draft</x-filament::button>
                    </div>
                </form>
</details>
            </div>

            <div class="overflow-x-auto rounded-xl border bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <h2 class="font-semibold">Grant Register & Transaction History</h2>
                    <button type="button" wire:click="clearGrantFilters" class="rounded-lg border px-3 py-2 text-sm font-medium">Clear filters</button>
                </div>
                <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <input type="search" wire:model.live.debounce.300ms="grantSearch" placeholder="Search grant number, grantor or title..." class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                    <select wire:model.live="grantTypeFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                        <option value="">All grant types</option>
                        <option value="unrestricted">Unrestricted</option>
                        <option value="restricted">Restricted</option>
                    </select>
                    <select wire:model.live="grantStatusFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                        <option value="">All statuses</option>
                        <option value="draft">Draft</option>
                        <option value="active">Active</option>
                    </select>
                </div>

 </details>
                <table class="w-full min-w-[1100px] text-sm">
                    <thead><tr class="border-b text-left">
                        <th class="p-2">Grant No.</th><th class="p-2">Grantor / Title</th><th class="p-2">Type</th><th class="p-2 text-right">Approved</th><th class="p-2 text-right">Received</th><th class="p-2 text-right">Recognized</th><th class="p-2">Status</th><th class="p-2">Action</th>
                    </tr></thead>
                    <tbody>
                    @forelse ($this->grants() as $grant)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2">{{ $grant->grant_number }}</td>
                            <td class="p-2">{{ $grant->grantor_name }}<div class="text-xs text-gray-500">{{ $grant->title }}</div></td>
                            <td class="p-2">{{ str($grant->grant_type)->title() }}</td>
                            <td class="p-2 text-right">{{ number_format((float) $grant->approved_amount, 2) }}</td>
                            <td class="p-2 text-right">{{ number_format((float) $grant->received_amount, 2) }}</td>
                            <td class="p-2 text-right">{{ number_format((float) $grant->recognized_amount, 2) }}</td>
                            <td class="p-2"><x-filament::badge :color="$grant->status === 'active' ? 'success' : 'gray'">{{ str($grant->status)->title() }}</x-filament::badge></td>
                            <td class="p-2">
                                @if ($grant->status === 'draft')
                                    <x-filament::button size="sm" wire:click="activateGrant({{ $grant->id }})" wire:confirm="Activate this grant?">Activate</x-filament::button>
                                @else
                                    <span class="text-success-600">Active</span>
                                @endif
                            </td>
                        </tr>
                        @if ($grant->transactions->isNotEmpty())
                            <tr class="bg-gray-50 dark:bg-gray-800">
                                <td colspan="8" class="p-3">
                                    <div class="mb-2 text-xs font-semibold uppercase text-gray-500">Transaction history — {{ $grant->grant_number }}</div>
                                    <div class="space-y-2">
                                        @foreach ($grant->transactions as $transaction)
                                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border bg-white p-2 dark:border-gray-700 dark:bg-gray-900">
                                                <div>
                                                    <span class="font-medium">{{ $transaction->transaction_number }}</span>
                                                    <span class="mx-1 text-gray-400">|</span>
                                                    {{ str($transaction->transaction_type)->title() }}
                                                    <span class="mx-1 text-gray-400">|</span>
                                                    {{ $transaction->transaction_date?->format('Y-m-d') }}
                                                    <span class="mx-1 text-gray-400">|</span>
                                                    ETB {{ number_format((float) $transaction->amount, 2) }}
                                                    <div class="text-xs text-gray-500">
                                                        Status: {{ str($transaction->status)->replace('_', ' ')->title() }}
                                                        @if ($transaction->journalEntry)
                                                            — Journal {{ $transaction->journalEntry->entry_number }} ({{ $transaction->journalEntry->status }})
                                                        @endif
                                                    </div>
                                                </div>
                                                @if ($transaction->status === 'draft')
                                                    <x-filament::button size="sm" wire:click="submitGrantTransaction({{ $transaction->id }})" wire:confirm="Create the journal draft? Grant balances will change only after approval and posting.">Submit to Accounting</x-filament::button>
                                                @elseif ($transaction->status === 'pending_accounting')
                                                    <span class="text-warning-600 text-xs">Awaiting approval / posting</span>
                                                @elseif ($transaction->status === 'confirmed')
                                                    <span class="text-success-600 text-xs">Posted and confirmed</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="8" class="p-6 text-center text-gray-500">No grants have been registered.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
