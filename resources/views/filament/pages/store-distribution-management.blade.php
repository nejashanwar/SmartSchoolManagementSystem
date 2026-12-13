<x-filament-panels::page>
    <style>
        .sdm-wrap { display:grid; gap:1.25rem; }
        .sdm-tabs { display:flex; flex-wrap:wrap; gap:.5rem; }
        .sdm-tab {
            border:1px solid rgb(203 213 225); border-radius:.65rem;
            padding:.6rem .9rem; font-size:.85rem; font-weight:600;
            background:transparent; color:inherit;
        }
        .sdm-tab.active { background:rgb(30 64 175); border-color:rgb(30 64 175); color:white; }
        .sdm-panel {
            border:1px solid rgb(203 213 225); border-radius:.85rem;
            padding:1rem; background:rgba(255,255,255,.65);
        }
        .dark .sdm-panel { background:rgba(15,23,42,.55); border-color:rgb(51 65 85); }
        .sdm-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:1rem; }
        .sdm-stat { border:1px solid rgb(203 213 225); border-radius:.8rem; padding:1rem; }
        .dark .sdm-stat { border-color:rgb(51 65 85); }
        .sdm-stat small { display:block; color:rgb(100 116 139); font-size:.78rem; }
        .sdm-stat strong { display:block; font-size:1.55rem; margin-top:.35rem; }
        .sdm-field { display:grid; gap:.35rem; min-width:0; }
        .sdm-field label { font-size:.82rem; font-weight:600; }
        .sdm-field input,.sdm-field select,.sdm-field textarea {
            width:100%; border:1px solid rgb(148 163 184); border-radius:.55rem;
            padding:.6rem .7rem; background:transparent; color:inherit; font-size:.9rem;
        }
        .sdm-field textarea { min-height:75px; }
        .sdm-btn {
            display:inline-flex; align-items:center; justify-content:center;
            border-radius:.55rem; padding:.6rem .9rem; font-size:.84rem;
            font-weight:600; background:rgb(30 64 175); color:white;
        }
        .sdm-btn.secondary { background:rgb(71 85 105); }
        .sdm-btn.danger { background:rgb(185 28 28); }
        .sdm-btn:disabled { opacity:.5; cursor:not-allowed; }
        .sdm-table-wrap { overflow-x:auto; }
        .sdm-table { width:100%; border-collapse:collapse; font-size:.85rem; min-width:720px; }
        .sdm-table th,.sdm-table td { padding:.7rem; text-align:left; border-bottom:1px solid rgb(203 213 225); vertical-align:top; }
        .dark .sdm-table th,.dark .sdm-table td { border-color:rgb(51 65 85); }
        .sdm-table th { font-weight:700; color:rgb(100 116 139); white-space:nowrap; }
        .sdm-muted { color:rgb(100 116 139); font-size:.8rem; }
        .sdm-badge { display:inline-block; border-radius:999px; padding:.2rem .55rem; font-size:.72rem; font-weight:700; background:rgb(226 232 240); color:rgb(51 65 85); }
        .sdm-badge.good { background:rgb(220 252 231); color:rgb(22 101 52); }
        .sdm-badge.warn { background:rgb(254 249 195); color:rgb(133 77 14); }
        .sdm-badge.bad { background:#fee2e2; color:rgb(153 27 27); }
        .sdm-error { color:rgb(220 38 38); font-size:.75rem; }
        .sdm-section-title { font-size:1.05rem; font-weight:750; margin-bottom:.8rem; }
        @media (max-width:640px) {
            .sdm-panel { padding:.8rem; }
            .sdm-tab { flex:1 1 auto; }
        }
    </style>

    <div class="sdm-wrap">
        <div class="sdm-panel">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold">Store & Distribution Management</h2>
                    <p class="sdm-muted">Manage school stores, consumable stock, distributions, returns and transfers.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ $this->storeResourceUrl() }}" class="sdm-btn secondary">Manage Stores</a>
                    <a href="{{ $this->goodsReceiptUrl() }}" class="sdm-btn">Goods Receipts</a>
                </div>
            </div>
        </div>

        <nav class="sdm-tabs" aria-label="Store management sections">
            @php
                $tabs = [
                    'overview' => 'Overview',
                    'stores' => 'Stores',
                    'stock' => 'Stock Overview',
                    'receiving' => 'Stock Receiving',
                    'distribution' => 'Distribution / Issue',
                    'returns' => 'Stock Returns',
                    'transfers' => 'Store Transfers',
                    'history' => 'Distribution History',
                    'reports' => 'Reports',
                ];
            @endphp

            @foreach($tabs as $key => $label)
                <button type="button"
                    wire:click="setTab('{{ $key }}')"
                    class="sdm-tab {{ $activeTab === $key ? 'active' : '' }}">
                    {{ $label }}
                </button>
            @endforeach
        </nav>

        @if($activeTab === 'overview')
            @php($counts = $this->reportCounts())
            <div class="sdm-grid">
                <div class="sdm-stat"><small>Total stores</small><strong>{{ number_format($counts['stores']) }}</strong></div>
                <div class="sdm-stat"><small>Active stores</small><strong>{{ number_format($counts['active_stores']) }}</strong></div>
                <div class="sdm-stat"><small>Active inventory items</small><strong>{{ number_format($counts['inventory_items']) }}</strong></div>
                <div class="sdm-stat"><small>Total stock quantity</small><strong>{{ number_format((float) $counts['stock_quantity'], 3) }}</strong></div>
                <div class="sdm-stat"><small>Low-stock balances</small><strong>{{ number_format($counts['low_stock']) }}</strong></div>
                <div class="sdm-stat"><small>Draft distributions</small><strong>{{ number_format($counts['draft_distributions']) }}</strong></div>
                <div class="sdm-stat"><small>Issued distributions</small><strong>{{ number_format($counts['issued_distributions']) }}</strong></div>
                <div class="sdm-stat"><small>Stock return records</small><strong>{{ number_format($counts['returns']) }}</strong></div>
            </div>

            <div class="sdm-panel">
                <h3 class="sdm-section-title">Quick actions</h3>
                <div class="flex flex-wrap gap-2">
                    @can('Create:StoreDistribution')
                        <button class="sdm-btn" wire:click="setTab('distribution')">Create Distribution</button>
                    @endcan
                    <button class="sdm-btn secondary" wire:click="setTab('stock')">View Stock</button>
                    @can('Return:StoreDistribution')
                        <button class="sdm-btn secondary" wire:click="setTab('returns')">Record Return</button>
                    @endcan
                    @can('Transfer:StoreDistribution')
                        <button class="sdm-btn secondary" wire:click="setTab('transfers')">Transfer Stock</button>
                    @endcan
                </div>
            </div>
        @endif

        @if($activeTab === 'stores')
            <div class="sdm-panel">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h3 class="sdm-section-title">Stores & Warehouses</h3>
                    <a href="{{ $this->storeResourceUrl() }}" class="sdm-btn">Open Store Management</a>
                </div>
                <div class="sdm-table-wrap">
                    <table class="sdm-table">
                        <thead><tr><th>Code</th><th>Store</th><th>Location</th><th>Manager</th><th>Stock balances</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse($this->stores() as $store)
                            <tr>
                                <td class="font-semibold">{{ $store->code }}</td>
                                <td>{{ $store->name }}</td>
                                <td>{{ $store->location ?: '—' }}</td>
                                <td>{{ $store->manager?->name ?: 'Not assigned' }}</td>
                                <td>{{ $store->stock_balances_count }}</td>
                                <td><span class="sdm-badge {{ $store->status === 'active' ? 'good' : '' }}">{{ ucfirst($store->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="sdm-muted">No stores found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if($activeTab === 'stock')
            <div class="sdm-panel">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                    <h3 class="sdm-section-title">Stock Overview</h3>
                    <div class="sdm-field" style="min-width:240px">
                        <input type="search" wire:model.live.debounce.400ms="movementSearch" placeholder="Search item, SKU or store...">
                    </div>
                </div>
                <div class="sdm-table-wrap">
                    <table class="sdm-table">
                        <thead><tr><th>Item / SKU</th><th>Category</th><th>Store</th><th>Quantity</th><th>Reorder level</th><th>Stock status</th></tr></thead>
                        <tbody>
                        @php($balances = $this->stockBalances())
                        @if($balances->isNotEmpty())
                            @foreach($balances as $balance)
                                @php($qty = (float) $balance->quantity_on_hand)
                                @php($reorder = (float) ($balance->item?->reorder_level ?? 0))
                                @php($low = $reorder > 0 && $qty <= $reorder)
                                <tr>
                                    <td><strong>{{ $balance->item?->name }}</strong><div class="sdm-muted">{{ $balance->item?->sku }}</div></td>
                                    <td>{{ $balance->item?->category?->name ?? '—' }}</td>
                                    <td>{{ $balance->store?->name }}</td>
                                    <td>{{ number_format($qty, 3) }} {{ $balance->item?->measurementUnit?->symbol }}</td>
                                    <td>{{ number_format($reorder, 3) }}</td>
                                    <td><span class="sdm-badge {{ $low ? 'warn' : 'good' }}">{{ $low ? 'Low stock' : 'Available' }}</span></td>
                                </tr>
                            @endforeach
                        @else
                            <tr><td colspan="6" class="sdm-muted">No stock balances found.</td></tr>
                        @endif
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if($activeTab === 'receiving')
            <div class="sdm-panel">
                <h3 class="sdm-section-title">Stock Receiving</h3>
                <p class="mb-3 text-sm">Goods received from suppliers must be processed through the existing Goods Receipt workflow. This keeps purchase-order quantities, inspection decisions and stock balances consistent.</p>
                <a href="{{ $this->goodsReceiptUrl() }}" class="sdm-btn">Open Goods Receipts</a>
            </div>
        @endif

        @if($activeTab === 'distribution')
            @can('Create:StoreDistribution')
            <div class="sdm-panel">
                <h3 class="sdm-section-title">Create Stock Distribution Draft</h3>
                <p class="sdm-muted mb-4">Create a draft first. Stock is deducted only after an authorized user issues the distribution.</p>

                <form wire:submit="createDistributionDraft" class="sdm-wrap">
                    <div class="sdm-grid">
                        <div class="sdm-field">
                            <label>Recipient type *</label>
                            <select wire:model.live="distributionData.recipient_type">
                                <option value="teacher">Teacher</option>
                                <option value="admin_staff">Administrative staff</option>
                                <option value="classroom">Classroom / Section</option>
                                <option value="student">Student</option>
                                <option value="department">Department</option>
                                <option value="other">Other recipient</option>
                            </select>
                            @error('distributionData.recipient_type') <span class="sdm-error">{{ $message }}</span> @enderror
                        </div>

                        @if(($distributionData['recipient_type'] ?? '') === 'teacher' || ($distributionData['recipient_type'] ?? '') === 'admin_staff')
                            <div class="sdm-field">
                                <label>{{ ($distributionData['recipient_type'] ?? '') === 'teacher' ? 'Teacher' : 'Administrative staff' }} *</label>
                                <select wire:model="distributionData.recipient_user_id">
                                    <option value="">Select person</option>
                                    @foreach(($distributionData['recipient_type'] ?? '') === 'teacher' ? $this->teachers() : $this->administrativeStaff() as $person)
                                        <option value="{{ $person->id }}">{{ $person->name }}</option>
                                    @endforeach
                                </select>
                                @error('distributionData.recipient_user_id') <span class="sdm-error">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        @if(($distributionData['recipient_type'] ?? '') === 'student')
                            <div class="sdm-field">
                                <label>Student *</label>
                                <select wire:model="distributionData.recipient_student_id">
                                    <option value="">Select student</option>
                                    @foreach($this->students() as $student)
                                        <option value="{{ $student->id }}">{{ $student->full_name }} — {{ $student->admission_number }}</option>
                                    @endforeach
                                </select>
                                @error('distributionData.recipient_student_id') <span class="sdm-error">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        @if(($distributionData['recipient_type'] ?? '') === 'classroom')
                            <div class="sdm-field">
                                <label>Classroom / Section *</label>
                                <select wire:model="distributionData.recipient_section_id">
                                    <option value="">Select section</option>
                                    @foreach($this->sections() as $section)
                                        <option value="{{ $section->id }}">{{ $section->grade?->name }} — {{ $section->name }} ({{ $section->academicYear?->name }})</option>
                                    @endforeach
                                </select>
                                @error('distributionData.recipient_section_id') <span class="sdm-error">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        @if(($distributionData['recipient_type'] ?? '') === 'department')
                            <div class="sdm-field">
                                <label>Department name *</label>
                                <input type="text" wire:model="distributionData.department_name" placeholder="e.g. Administration">
                                @error('distributionData.department_name') <span class="sdm-error">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        @if(($distributionData['recipient_type'] ?? '') === 'other')
                            <div class="sdm-field">
                                <label>Recipient name *</label>
                                <input type="text" wire:model="distributionData.recipient_name" placeholder="Enter recipient name">
                                @error('distributionData.recipient_name') <span class="sdm-error">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div class="sdm-field">
                            <label>Source store *</label>
                            <select wire:model="distributionData.store_id">
                                <option value="">Select store</option>
                                @foreach($this->activeStores() as $store)
                                    <option value="{{ $store->id }}">{{ $store->name }} ({{ $store->code }})</option>
                                @endforeach
                            </select>
                            @error('distributionData.store_id') <span class="sdm-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="sdm-field">
                            <label>Reference number</label>
                            <input type="text" wire:model="distributionData.recipient_reference" placeholder="Optional reference">
                            @error('distributionData.recipient_reference') <span class="sdm-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="sdm-field" style="grid-column:1/-1">
                            <label>Purpose of issue *</label>
                            <input type="text" wire:model="distributionData.purpose" placeholder="Explain why these items are being issued">
                            @error('distributionData.purpose') <span class="sdm-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="sdm-field" style="grid-column:1/-1">
                            <label>Recipient details</label>
                            <textarea wire:model="distributionData.recipient_details" placeholder="Optional contact or delivery details"></textarea>
                            @error('distributionData.recipient_details') <span class="sdm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="border-t pt-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <h4 class="font-bold">Items to issue</h4>
                            <button type="button" class="sdm-btn secondary" wire:click="addDistributionItem">+ Add item</button>
                        </div>

                        @foreach(($distributionData['items'] ?? []) as $index => $line)
                            <div class="sdm-panel mb-3" wire:key="distribution-line-{{ $index }}">
                                <div class="sdm-grid">
                                    <div class="sdm-field">
                                        <label>Inventory item *</label>
                                        <select wire:model="distributionData.items.{{ $index }}.inventory_item_id">
                                            <option value="">Select item</option>
                                            @foreach($this->consumableItems() as $item)
                                                <option value="{{ $item->id }}">{{ $item->name }} — {{ $item->sku }} ({{ $item->measurementUnit?->symbol }})</option>
                                            @endforeach
                                        </select>
                                        @error("distributionData.items.$index.inventory_item_id") <span class="sdm-error">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="sdm-field">
                                        <label>Quantity *</label>
                                        <input type="number" min="0.001" step="0.001" wire:model="distributionData.items.{{ $index }}.quantity">
                                        @error("distributionData.items.$index.quantity") <span class="sdm-error">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="sdm-field">
                                        <label>Unit cost (optional)</label>
                                        <input type="number" min="0" step="0.01" wire:model="distributionData.items.{{ $index }}.unit_cost">
                                        @error("distributionData.items.$index.unit_cost") <span class="sdm-error">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="sdm-field">
                                        <label>Line notes</label>
                                        <input type="text" wire:model="distributionData.items.{{ $index }}.notes">
                                        @error("distributionData.items.$index.notes") <span class="sdm-error">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                                @if(count($distributionData['items'] ?? []) > 1)
                                    <button type="button" class="sdm-btn danger mt-3" wire:click="removeDistributionItem({{ $index }})">Remove item</button>
                                @endif
                            </div>
                        @endforeach
                        @error('distributionData.items') <span class="sdm-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="sdm-field">
                        <label>General notes</label>
                        <textarea wire:model="distributionData.notes"></textarea>
                        @error('distributionData.notes') <span class="sdm-error">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <button type="submit" class="sdm-btn" wire:loading.attr="disabled" wire:target="createDistributionDraft">
                            <span wire:loading.remove wire:target="createDistributionDraft">Save Distribution Draft</span>
                            <span wire:loading wire:target="createDistributionDraft">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
            @endcan
        @endif

        @if($activeTab === 'returns')
            @can('Return:StoreDistribution')
            @if(!empty($returnData['distribution_id']))
                <div class="sdm-panel">
                    <h3 class="sdm-section-title">Record Return — {{ $returnData['distribution_number'] ?? '' }}</h3>
                    <p class="sdm-muted mb-3">Enter the quantity returned for each line. Good items return to usable stock; damaged items are recorded without increasing stock.</p>

                    <form wire:submit="recordStockReturn" class="sdm-wrap">
                        <div class="sdm-field">
                            <label>Return date and time</label>
                            <input type="datetime-local" wire:model="returnData.returned_at">
                            @error('returnData.returned_at') <span class="sdm-error">{{ $message }}</span> @enderror
                        </div>

                        @foreach(($returnData['items'] ?? []) as $index => $line)
                            <div class="sdm-panel" wire:key="return-line-{{ $line['distribution_item_id'] }}">
                                <strong>{{ $line['item_name'] }}</strong>
                                <div class="sdm-muted">Remaining: {{ $line['remaining'] }} {{ $line['unit_name'] }}</div>
                                <input type="hidden" wire:model="returnData.items.{{ $index }}.distribution_item_id">
                                <div class="sdm-grid mt-3">
                                    <div class="sdm-field">
                                        <label>Returned quantity *</label>
                                        <input type="number" min="0.001" max="{{ $line['remaining'] }}" step="0.001" wire:model="returnData.items.{{ $index }}.quantity">
                                        @error("returnData.items.$index.quantity") <span class="sdm-error">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="sdm-field">
                                        <label>Condition *</label>
                                        <select wire:model="returnData.items.{{ $index }}.condition">
                                            <option value="good">Good — return to stock</option>
                                            <option value="damaged">Damaged — history only</option>
                                        </select>
                                        @error("returnData.items.$index.condition") <span class="sdm-error">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="sdm-field">
                                        <label>Notes</label>
                                        <input type="text" wire:model="returnData.items.{{ $index }}.notes">
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <div class="sdm-field">
                            <label>Return notes</label>
                            <textarea wire:model="returnData.notes"></textarea>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="submit" class="sdm-btn" wire:loading.attr="disabled" wire:target="recordStockReturn">Save Return</button>
                            <button type="button" class="sdm-btn secondary" wire:click="closeReturnForm">Close Form</button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="sdm-panel">
                <h3 class="sdm-section-title">Issued Distributions — Eligible for Return</h3>
                <div class="sdm-table-wrap">
                    <table class="sdm-table">
                        <thead><tr><th>Distribution</th><th>Recipient</th><th>Store</th><th>Issued date</th><th>Action</th></tr></thead>
                        <tbody>
                        @forelse($this->issuedDistributions() as $distribution)
                            @php($returnProgress = $this->returnProgress($distribution))
                            <tr>
                                <td class="font-semibold">{{ $distribution->distribution_number }}</td>
                                <td>{{ $distribution->recipient_name }}</td>
                                <td>{{ $distribution->store?->name }}</td>
                                <td>{{ $distribution->issued_at?->format('d M Y H:i') }}</td>
                                <td>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="sdm-badge {{ $returnProgress['status'] === 'fully_returned' ? 'good' : ($returnProgress['status'] === 'partially_returned' ? 'warn' : 'bad') }}">
                                            {{ $returnProgress['label'] }}
                                        </span>
                                        <span class="sdm-muted">
                                            {{ number_format($returnProgress['returned'], 3) }}
                                            / {{ number_format($returnProgress['total'], 3) }} returned
                                        </span>
                                        @can('Return:StoreDistribution')
                                            @if($returnProgress['status'] === 'fully_returned')
                                                <button type="button" class="sdm-btn secondary" disabled>Returned</button>
                                            @else
                                                <button type="button" class="sdm-btn secondary" wire:click="prepareReturn({{ $distribution->id }})">Record Return</button>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="sdm-muted">No issued distributions available.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="sdm-panel">
                <h3 class="sdm-section-title">Return History</h3>
                <div class="sdm-table-wrap">
                    <table class="sdm-table">
                        <thead><tr><th>Return No.</th><th>Distribution</th><th>Date</th><th>Received by</th><th>Items</th></tr></thead>
                        <tbody>
                        @forelse($this->stockReturns() as $return)
                            <tr>
                                <td class="font-semibold">{{ $return->return_number }}</td>
                                <td>{{ $return->distribution?->distribution_number }}</td>
                                <td>{{ $return->returned_at?->format('d M Y H:i') }}</td>
                                <td>{{ $return->receiver?->name ?? '—' }}</td>
                                <td>
                                    @foreach($return->items as $returnItem)
                                        <div>{{ $returnItem->distributionItem?->item_name }}: {{ number_format((float) $returnItem->quantity, 3) }} <span class="sdm-badge {{ $returnItem->condition === 'good' ? 'good' : 'warn' }}">{{ ucfirst($returnItem->condition) }}</span></div>
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="sdm-muted">No returns recorded yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endcan
        @endif

        @if($activeTab === 'transfers')
            @can('Transfer:StoreDistribution')
            <div class="sdm-panel">
                <h3 class="sdm-section-title">Transfer Stock Between Stores</h3>
                <p class="sdm-muted mb-4">Transfers reduce stock at the source store and increase it at the destination store in one stock movement transaction.</p>

                <form wire:submit="transferStock" class="sdm-wrap">
                    <div class="sdm-grid">
                        <div class="sdm-field">
                            <label>Inventory item *</label>
                            <select wire:model="transferData.inventory_item_id">
                                <option value="">Select item</option>
                                @foreach($this->consumableItems() as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }} — {{ $item->sku }}</option>
                                @endforeach
                            </select>
                            @error('transferData.inventory_item_id') <span class="sdm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="sdm-field">
                            <label>From store *</label>
                            <select wire:model="transferData.from_store_id">
                                <option value="">Select source store</option>
                                @foreach($this->activeStores() as $store)
                                    <option value="{{ $store->id }}">{{ $store->name }}</option>
                                @endforeach
                            </select>
                            @error('transferData.from_store_id') <span class="sdm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="sdm-field">
                            <label>To store *</label>
                            <select wire:model="transferData.to_store_id">
                                <option value="">Select destination store</option>
                                @foreach($this->activeStores() as $store)
                                    <option value="{{ $store->id }}">{{ $store->name }}</option>
                                @endforeach
                            </select>
                            @error('transferData.to_store_id') <span class="sdm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="sdm-field">
                            <label>Quantity *</label>
                            <input type="number" min="0.001" step="0.001" wire:model="transferData.quantity">
                            @error('transferData.quantity') <span class="sdm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="sdm-field">
                            <label>Transfer date and time</label>
                            <input type="datetime-local" wire:model="transferData.occurred_at">
                            @error('transferData.occurred_at') <span class="sdm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="sdm-field">
                            <label>Notes</label>
                            <input type="text" wire:model="transferData.notes">
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="sdm-btn" wire:loading.attr="disabled" wire:target="transferStock">Complete Transfer</button>
                    </div>
                </form>
            </div>
            @endcan
        @endif

        @if($activeTab === 'history')
            <div class="sdm-panel">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                    <h3 class="sdm-section-title">Distribution History</h3>
                    <div class="sdm-field" style="min-width:240px">
                        <input type="search" wire:model.live.debounce.400ms="distributionSearch" placeholder="Search number, recipient or purpose...">
                    </div>
                </div>
                <div class="sdm-table-wrap">
                    <table class="sdm-table">
                        <thead><tr><th>Distribution No.</th><th>Recipient</th><th>Store</th><th>Items</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
                        <tbody>
                        @forelse($this->distributions() as $distribution)
                            <tr>
                                <td class="font-semibold">{{ $distribution->distribution_number }}</td>
                                <td>{{ $distribution->recipient_name }}<div class="sdm-muted">{{ str_replace('_', ' ', ucfirst($distribution->recipient_type)) }}</div></td>
                                <td>{{ $distribution->store?->name }}</td>
                                <td>
                                    @foreach($distribution->items as $item)
                                        <div>{{ $item->item_name }} — {{ number_format((float) $item->quantity, 3) }} {{ $item->unit_name }}</div>
                                    @endforeach
                                </td>
                                <td>
                                    <span class="sdm-badge {{ $distribution->status === 'issued' ? 'good' : ($distribution->status === 'draft' ? 'warn' : '') }}">
                                        {{ ucfirst($distribution->status) }}
                                    </span>
                                </td>
                                <td>{{ $distribution->created_at?->format('d M Y') }}</td>
                                <td>
                                    @if($distribution->status === 'draft')
                                        @can('Issue:StoreDistribution')
                                            <button class="sdm-btn" wire:click="issueDistribution({{ $distribution->id }})" wire:confirm="Issue this distribution? Stock will be deducted.">Issue</button>
                                        @endcan
                                        @can('Create:StoreDistribution')
                                            <button class="sdm-btn danger mt-1" wire:click="cancelDistributionDraft({{ $distribution->id }})" wire:confirm="Cancel this draft?">Cancel</button>
                                        @endcan
                                    @elseif($distribution->status === 'issued')
                                        <span class="sdm-muted">Issued {{ $distribution->issued_at?->format('d M Y') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="sdm-muted">No distributions found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="sdm-panel">
                <h3 class="sdm-section-title">Recent Stock Movements</h3>
                <div class="sdm-table-wrap">
                    <table class="sdm-table">
                        <thead><tr><th>Date</th><th>Item</th><th>Movement</th><th>Quantity</th><th>From</th><th>To</th><th>Performed by</th></tr></thead>
                        <tbody>
                        @forelse($this->stockMovements() as $movement)
                            <tr>
                                <td>{{ $movement->occurred_at?->format('d M Y H:i') }}</td>
                                <td>{{ $movement->item?->name }}</td>
                                <td>{{ str_replace('_', ' ', ucfirst($movement->movement_type)) }}</td>
                                <td>{{ number_format((float) $movement->quantity, 3) }}</td>
                                <td>{{ $movement->fromStore?->name ?? '—' }}</td>
                                <td>{{ $movement->toStore?->name ?? '—' }}</td>
                                <td>{{ $movement->performer?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="sdm-muted">No stock movements found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if($activeTab === 'reports')
            @php($counts = $this->reportCounts())
            <div class="sdm-panel">
                <h3 class="sdm-section-title">Resource Management Summary</h3>
                <div class="sdm-grid">
                    <div class="sdm-stat"><small>Total stores</small><strong>{{ number_format($counts['stores']) }}</strong></div>
                    <div class="sdm-stat"><small>Inventory items</small><strong>{{ number_format($counts['inventory_items']) }}</strong></div>
                    <div class="sdm-stat"><small>Low-stock balances</small><strong>{{ number_format($counts['low_stock']) }}</strong></div>
                    <div class="sdm-stat"><small>Distributions issued</small><strong>{{ number_format($counts['issued_distributions']) }}</strong></div>
                    <div class="sdm-stat"><small>Return records</small><strong>{{ number_format($counts['returns']) }}</strong></div>
                    <div class="sdm-stat"><small>Stock movements</small><strong>{{ number_format($counts['movements']) }}</strong></div>
                </div>
                <p class="sdm-muted mt-4">Detailed movement and distribution records are available under the Distribution History tab. Printable and exportable reports can be added after the workflow is verified.</p>
            </div>
        @endif
    </div>
</x-filament-panels::page>
