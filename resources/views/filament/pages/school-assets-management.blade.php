<x-filament-panels::page>
    <style>
        .asset-tabs { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:20px; }
        .asset-tab { padding:9px 14px; border:1px solid #d1d5db; border-radius:9px; font-size:13px; font-weight:600; }
        .asset-tab.active { background:#172b4d; color:white; border-color:#172b4d; }
        .asset-panel { background:white; border:1px solid #e5e7eb; border-radius:12px; padding:18px; margin-bottom:18px; }
        .dark .asset-panel { background:#18181b; border-color:#3f3f46; }
        .asset-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:13px; }
        .asset-field label { display:block; font-size:12px; font-weight:600; margin-bottom:5px; }
        .asset-field input,.asset-field select,.asset-field textarea { width:100%; border:1px solid #d1d5db; border-radius:8px; padding:9px; background:transparent; color:inherit; }
        .asset-action { background:#172b4d; color:white; padding:9px 14px; border-radius:8px; font-size:13px; font-weight:600; }
        .asset-table-wrap { overflow-x:auto; }
        .asset-table { width:100%; border-collapse:collapse; font-size:13px; }
        .asset-table th,.asset-table td { padding:10px; text-align:left; border-bottom:1px solid #e5e7eb; white-space:nowrap; }
        .asset-table th { font-weight:700; background:#f8fafc; }
        .dark .asset-table th { background:#27272a; }
        .asset-status { display:inline-block; padding:3px 8px; border-radius:20px; background:#e5e7eb; color:#27272a; font-size:11px; }
        .asset-stat { border:1px solid #e5e7eb; border-radius:10px; padding:15px; }
        .asset-stat strong { display:block; font-size:23px; margin-top:5px; }
        .asset-error { color:#dc2626; font-size:12px; margin-top:4px; }
    </style>

    <div class="asset-tabs">
        @foreach ([
            'register' => 'Assets Register',
            'categories' => 'Asset Categories',
            'assignments' => 'Asset Assignment',
            'transfers' => 'Asset Transfers',
            'maintenance' => 'Asset Maintenance',
            'disposal' => 'Asset Disposal',
            'reports' => 'Asset Reports',
        ] as $key => $label)
            <button type="button"
                wire:click="setTab('{{ $key }}')"
                class="asset-tab {{ $activeTab === $key ? 'active' : '' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- 1. ASSETS REGISTER --}}
    @if ($activeTab === 'register')
        <div class="asset-panel">
            <h2 class="text-lg font-bold mb-4">Register New School Asset</h2>

            @can('Create:Asset')
            <form wire:submit="createAsset" class="space-y-4">
                <div class="asset-grid">
                    <div class="asset-field">
                        <label>Inventory Item *</label>
                        <select wire:model="assetData.inventory_item_id">
                            <option value="">Select durable inventory item</option>
                            @foreach ($this->inventoryItems() as $item)
                                <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }})</option>
                            @endforeach
                        </select>
                        @error('assetData.inventory_item_id') <div class="asset-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="asset-field">
                        <label>Store</label>
                        <select wire:model="assetData.store_id">
                            <option value="">Select store</option>
                            @foreach ($this->stores() as $store)
                                <option value="{{ $store->id }}">{{ $store->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="asset-field">
                        <label>Serial Number</label>
                        <input wire:model="assetData.serial_number" placeholder="Serial number">
                    </div>

                    <div class="asset-field">
                        <label>Brand</label>
                        <input wire:model="assetData.brand" placeholder="e.g. HP">
                    </div>

                    <div class="asset-field">
                        <label>Model</label>
                        <input wire:model="assetData.model" placeholder="e.g. ProBook 450">
                    </div>

                    <div class="asset-field">
                        <label>Purchase Date</label>
                        <input type="date" wire:model="assetData.purchase_date">
                    </div>

                    <div class="asset-field">
                        <label>Purchase Cost (ETB)</label>
                        <input type="number" min="0" step="0.01" wire:model="assetData.purchase_cost">
                    </div>

                    <div class="asset-field">
                        <label>Warranty Expiry</label>
                        <input type="date" wire:model="assetData.warranty_expiry">
                    </div>

                    <div class="asset-field">
                        <label>Condition *</label>
                        <select wire:model="assetData.condition">
                            @foreach (['new','good','fair','poor','damaged'] as $condition)
                                <option value="{{ $condition }}">{{ ucfirst($condition) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="asset-field">
                    <label>Notes</label>
                    <textarea rows="2" wire:model="assetData.notes"></textarea>
                </div>

                <button class="asset-action" type="submit">Register Asset</button>
            </form>
            @endcan
        </div>

        <div class="asset-panel">
            <div class="flex flex-wrap justify-between gap-3 mb-4">
                <h2 class="text-lg font-bold">Assets Register</h2>
                <input class="rounded-lg border-gray-300 text-sm dark:bg-gray-900"
                    wire:model.live.debounce.400ms="assetSearch"
                    placeholder="Search tag, item, serial, brand...">
            </div>

            <div class="asset-table-wrap">
                <table class="asset-table">
                    <thead>
                        <tr>
                            <th>Asset Tag</th><th>Inventory Item</th><th>Category</th>
                            <th>Store</th><th>Serial</th><th>Brand / Model</th>
                            <th>Condition</th><th>Status</th><th>Assigned To</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->assets() as $asset)
                            <tr>
                                <td class="font-bold">{{ $asset->asset_tag }}</td>
                                <td>{{ $asset->inventoryItem?->name }}</td>
                                <td>{{ $asset->inventoryItem?->category?->name ?? '—' }}</td>
                                <td>{{ $asset->store?->name ?? '—' }}</td>
                                <td>{{ $asset->serial_number ?? '—' }}</td>
                                <td>{{ trim(($asset->brand ?? '').' '.($asset->model ?? '')) ?: '—' }}</td>
                                <td>{{ ucfirst($asset->condition) }}</td>
                                <td><span class="asset-status">{{ str_replace('_',' ',ucfirst($asset->status)) }}</span></td>
                                <td>{{ $asset->activeAssignment?->assignedTo?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center py-6">No assets registered yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- 2. ASSET CATEGORIES --}}
    @if ($activeTab === 'categories')
        <div class="asset-panel">
            <h2 class="text-lg font-bold mb-2">Asset Categories</h2>
            <p class="text-sm text-gray-500 mb-4">
                Categories are shared with Inventory & Stock Management. No duplicate category table is created.
            </p>

            <div class="asset-table-wrap">
                <table class="asset-table">
                    <thead><tr><th>Category</th><th>Code</th><th>Inventory Items</th><th>Description</th></tr></thead>
                    <tbody>
                        @forelse ($this->categories() as $category)
                            <tr>
                                <td class="font-semibold">{{ $category->name }}</td>
                                <td>{{ $category->code ?? '—' }}</td>
                                <td>{{ $category->items_count }}</td>
                                <td>{{ $category->description ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-5">No inventory categories found. Create categories in Inventory & Stock Management.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- 3. ASSET ASSIGNMENTS --}}
    @if ($activeTab === 'assignments')
        <div class="asset-panel">
            <h2 class="text-lg font-bold mb-4">Assign Asset to Teacher / Admin</h2>

            @can('Assign:Asset')
            <form wire:submit="assignAsset" class="space-y-4">
                <div class="asset-grid">
                    <div class="asset-field">
                        <label>Available Asset *</label>
                        <select wire:model="assignmentData.asset_id">
                            <option value="">Select asset</option>
                            @foreach ($this->assets()->where('status','available') as $asset)
                                <option value="{{ $asset->id }}">{{ $asset->asset_tag }} — {{ $asset->inventoryItem?->name }}</option>
                            @endforeach
                        </select>
                        @error('assignmentData.asset_id') <div class="asset-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="asset-field">
                        <label>Assign To *</label>
                        <select wire:model="assignmentData.assigned_to">
                            <option value="">Select teacher or admin</option>
                            @foreach ($this->assignableUsers() as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                        @error('assignmentData.assigned_to') <div class="asset-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="asset-field">
                        <label>Condition at Assignment</label>
                        <select wire:model="assignmentData.condition_out">
                            @foreach (['new','good','fair','poor','damaged'] as $condition)
                                <option value="{{ $condition }}">{{ ucfirst($condition) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="asset-field">
                    <label>Assignment Notes</label>
                    <textarea rows="2" wire:model="assignmentData.assignment_notes"></textarea>
                </div>

                <button class="asset-action" type="submit">Assign Asset</button>
            </form>
            @endcan
        </div>

        <div class="asset-panel">
            <h2 class="text-lg font-bold mb-4">Assignment History</h2>
            <div class="asset-table-wrap">
                <table class="asset-table">
                    <thead><tr><th>Asset</th><th>Assigned To</th><th>Assigned By</th><th>Date</th><th>Status</th><th>Return Asset</th></tr></thead>
                    <tbody>
                        @forelse ($this->assignments() as $assignment)
                            <tr>
                                <td>{{ $assignment->asset?->asset_tag }} — {{ $assignment->asset?->inventoryItem?->name }}</td>
                                <td>{{ $assignment->assignedTo?->name }}</td>
                                <td>{{ $assignment->assignedBy?->name }}</td>
                                <td>{{ $assignment->assigned_at?->format('d M Y') }}</td>
                                <td><span class="asset-status">{{ ucfirst($assignment->status) }}</span></td>
                                <td>
                                    @if ($assignment->status === 'active')
                                        @can('Assign:Asset')
                                            <div class="flex gap-2 items-center">
                                                <select class="rounded-lg border-gray-300 text-xs dark:bg-gray-900"
                                                    wire:model="assignmentData.condition_in">
                                                    <option value="">Condition</option>
                                                    @foreach (['good','fair','poor','damaged'] as $condition)
                                                        <option value="{{ $condition }}">{{ ucfirst($condition) }}</option>
                                                    @endforeach
                                                </select>
                                                <button class="asset-action"
                                                    wire:click="returnAsset({{ $assignment->id }})"
                                                    wire:confirm="Confirm that this asset has been returned?">
                                                    Return
                                                </button>
                                            </div>
                                        @else
                                            <span class="asset-status">Active</span>
                                        @endcan
                                    @else
                                        {{ $assignment->returned_at?->format('d M Y') ?? '—' }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5">No assignments found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- 4. ASSET TRANSFERS --}}
    @if ($activeTab === 'transfers')
        <div class="asset-panel">
            <h2 class="text-lg font-bold mb-4">Request Asset Transfer</h2>

            @can('Transfer:Asset')
            <form wire:submit="requestAssetTransfer" class="space-y-4">
                <div class="asset-grid">
                    <div class="asset-field">
                        <label>Available Asset *</label>
                        <select wire:model="transferData.asset_id">
                            <option value="">Select asset</option>
                            @foreach ($this->assets()->where('status','available') as $asset)
                                <option value="{{ $asset->id }}">{{ $asset->asset_tag }} — {{ $asset->inventoryItem?->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="asset-field">
                        <label>Destination Store *</label>
                        <select wire:model="transferData.to_store_id">
                            <option value="">Select destination store</option>
                            @foreach ($this->stores() as $store)
                                <option value="{{ $store->id }}">{{ $store->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="asset-field">
                        <label>Reason *</label>
                        <input wire:model="transferData.reason" placeholder="Reason for transfer">
                    </div>
                </div>

                <div class="asset-field">
                    <label>Notes</label>
                    <textarea rows="2" wire:model="transferData.notes"></textarea>
                </div>

                <button class="asset-action" type="submit">Create Transfer Request</button>
            </form>
            @endcan
        </div>

        <div class="asset-panel">
            <h2 class="text-lg font-bold mb-4">Asset Transfer History</h2>
            <div class="asset-table-wrap">
                <table class="asset-table">
                    <thead><tr><th>Asset</th><th>From Store</th><th>To Store</th><th>Requested By</th><th>Date</th><th>Status / Action</th></tr></thead>
                    <tbody>
                        @forelse ($this->transfers() as $transfer)
                            <tr>
                                <td>{{ $transfer->asset?->asset_tag }} — {{ $transfer->asset?->inventoryItem?->name }}</td>
                                <td>{{ $transfer->fromStore?->name ?? '—' }}</td>
                                <td>{{ $transfer->toStore?->name }}</td>
                                <td>{{ $transfer->transferredBy?->name }}</td>
                                <td>{{ $transfer->transferred_at?->format('d M Y') }}</td>
                                <td>
                                    @if ($transfer->status === 'pending')
                                        @can('Transfer:Asset')
                                            <button class="asset-action"
                                                wire:click="receiveAssetTransfer({{ $transfer->id }})"
                                                wire:confirm="Confirm that the destination store received this asset?">
                                                Confirm Received
                                            </button>
                                        @else
                                            <span class="asset-status">Pending Receipt</span>
                                        @endcan
                                    @else
                                        <span class="asset-status">{{ ucfirst($transfer->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5">No transfers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- 5. MAINTENANCE --}}
    @if ($activeTab === 'maintenance')
        <div class="asset-panel">
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between mb-5">
                <div>
                    <h2 class="text-lg font-bold">Asset Maintenance</h2>
                    <p class="text-sm text-gray-500">Search, register, update and track asset maintenance records.</p>
                </div>

                @can('Maintain:Asset')
                    <button type="button" class="asset-action"
                        wire:click="openMaintenanceForm">
                        + Add Asset Maintenance
                    </button>
                @endcan
            </div>

            <div class="asset-field mb-4">
                <label>Search Maintenance</label>
                <input type="search"
                    wire:model.live.debounce.400ms="maintenanceSearch"
                    placeholder="Search asset name, asset tag, title, type or service provider...">
            </div>
        </div>

        @if ($showMaintenanceForm)
            @can('Maintain:Asset')
                <div class="asset-panel">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <h2 class="text-lg font-bold">
                            {{ $editingMaintenanceId ? 'Edit Asset Maintenance' : 'Add Asset Maintenance' }}
                        </h2>
                        <button type="button" class="asset-action"
                            wire:click="cancelMaintenanceForm">
                            Cancel
                        </button>
                    </div>

                    <form wire:submit="saveMaintenance" class="space-y-4">
                        <div class="asset-grid">
                            @if ($editingMaintenanceId)
                                <div class="asset-field">
                                    <label>Asset</label>
                                    <input type="text" value="{{ $editingMaintenanceAssetLabel }}" disabled>
                                    <p class="text-xs text-gray-500">Asset cannot be changed when editing a maintenance record.</p>
                                </div>
                            @else
                                <div class="asset-field">
                                    <label>Asset *</label>
                                    <select wire:model="maintenanceData.asset_id">
                                        <option value="">Select available asset</option>
                                        @foreach ($this->assets()->where('status', 'available') as $asset)
                                            <option value="{{ $asset->id }}">
                                                {{ $asset->asset_tag }} — {{ $asset->inventoryItem?->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('maintenanceData.asset_id')
                                        <span class="asset-error">{{ $message }}</span>
                                    @enderror
                                </div>
                            @endif

                            <div class="asset-field">
                                <label>Maintenance Title *</label>
                                <input wire:model="maintenanceData.title"
                                    placeholder="e.g. Computer repair">
                                @error('maintenanceData.title')
                                    <span class="asset-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="asset-field">
                                <label>Maintenance Type *</label>
                                <select wire:model="maintenanceData.maintenance_type">
                                    <option value="repair">Repair</option>
                                    <option value="preventive">Preventive</option>
                                    <option value="inspection">Inspection</option>
                                    <option value="upgrade">Upgrade</option>
                                </select>
                                @error('maintenanceData.maintenance_type')
                                    <span class="asset-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="asset-field">
                                <label>Service Provider</label>
                                <input wire:model="maintenanceData.service_provider"
                                    placeholder="Service provider name">
                                @error('maintenanceData.service_provider')
                                    <span class="asset-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="asset-field">
                                <label>Start Date</label>
                                <input type="date" wire:model="maintenanceData.started_on">
                                @error('maintenanceData.started_on')
                                    <span class="asset-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="asset-field">
                                <label>Estimated Cost (ETB) *</label>
                                <input type="number" min="0" step="0.01"
                                    wire:model="maintenanceData.cost">
                                @error('maintenanceData.cost')
                                    <span class="asset-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="asset-field">
                            <label>Description</label>
                            <textarea rows="3" wire:model="maintenanceData.description"
                                placeholder="Describe the maintenance work..."></textarea>
                            @error('maintenanceData.description')
                                <span class="asset-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button class="asset-action" type="submit">
                                {{ $editingMaintenanceId ? 'Update Maintenance' : 'Save Maintenance' }}
                            </button>
                            <button class="asset-action" type="button"
                                wire:click="cancelMaintenanceForm">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            @endcan
        @endif

        <div class="asset-panel">
            <div class="flex flex-col gap-1 mb-4">
                <h2 class="text-lg font-bold">Maintenance Records</h2>
                <p class="text-sm text-gray-500">
                    Showing the latest matching maintenance records.
                </p>
            </div>

            <div class="asset-table-wrap">
                <table class="asset-table">
                    <thead>
                        <tr>
                            <th>Asset Name</th>
                            <th>Asset Tag</th>
                            <th>Title</th>
                            <th>Maintenance Type</th>
                            <th>Warranty Expiry</th>
                            <th>Start Date</th>
                            <th>Cost (ETB)</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->maintenanceRecords() as $record)
                            <tr>
                                <td>{{ $record->asset?->inventoryItem?->name ?? '—' }}</td>
                                <td class="font-semibold">{{ $record->asset?->asset_tag ?? '—' }}</td>
                                <td>{{ $record->title }}</td>
                                <td>{{ ucfirst($record->maintenance_type) }}</td>
                                <td>
                                    @if ($record->asset?->warranty_expiry)
                                        {{ $record->asset->warranty_expiry->format('d M Y') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $record->started_on?->format('d M Y') ?? '—' }}</td>
                                <td>{{ number_format((float) $record->cost, 2) }}</td>
                                <td>
                                    <span class="asset-status">
                                        {{ str_replace('_', ' ', ucfirst($record->status)) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex flex-col gap-2 min-w-[190px]">
                                        @if (in_array($record->status, ['open', 'in_progress'], true))
                                            @can('Maintain:Asset')
                                                <button type="button" class="asset-action"
                                                    wire:click="editMaintenance({{ $record->id }})">
                                                    Edit
                                                </button>

                                                <div class="space-y-2 border-t pt-2">
                                                    <label class="text-xs font-semibold">Condition After Maintenance</label>
                                                    <select class="rounded-lg border-gray-300 text-xs dark:bg-gray-900"
                                                        wire:model="maintenanceData.condition">
                                                        <option value="">Select condition</option>
                                                        @foreach (['new', 'good', 'fair', 'poor', 'damaged'] as $condition)
                                                            <option value="{{ $condition }}">{{ ucfirst($condition) }}</option>
                                                        @endforeach
                                                    </select>

                                                    <label class="text-xs font-semibold">Final Cost (ETB)</label>
                                                    <input type="number" min="0" step="0.01"
                                                        class="w-full rounded-lg border-gray-300 text-xs dark:bg-gray-900"
                                                        wire:model="maintenanceData.final_cost"
                                                        placeholder="Final cost">

                                                    <label class="text-xs font-semibold">Result Notes</label>
                                                    <textarea rows="2"
                                                        class="w-full rounded-lg border-gray-300 text-xs dark:bg-gray-900"
                                                        wire:model="maintenanceData.result_notes"
                                                        placeholder="Completion notes"></textarea>

                                                    <button type="button" class="asset-action"
                                                        wire:click="completeAssetMaintenance({{ $record->id }})"
                                                        wire:confirm="Are you sure you want to complete this maintenance?">
                                                        Complete Maintenance
                                                    </button>
                                                </div>
                                            @else
                                                <span class="text-xs text-gray-500">Awaiting maintenance completion</span>
                                            @endcan
                                        @else
                                            <span class="text-xs text-gray-500">
                                                Completed: {{ $record->completed_on?->format('d M Y') ?? '—' }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    No maintenance records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- 6. DISPOSAL --}}
    @if ($activeTab === 'disposal')
        <div class="asset-panel">
            <h2 class="text-lg font-bold mb-4">Request Asset Disposal</h2>

            @can('Dispose:Asset')
            <form wire:submit="requestAssetDisposal" class="space-y-4">
                <div class="asset-grid">
                    <div class="asset-field">
                        <label>Asset *</label>
                        <select wire:model="disposalData.asset_id">
                            <option value="">Select asset</option>
                            @foreach ($this->assets()->whereIn('status',['available','lost']) as $asset)
                                <option value="{{ $asset->id }}">{{ $asset->asset_tag }} — {{ $asset->inventoryItem?->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="asset-field">
                        <label>Disposal Date *</label>
                        <input type="date" wire:model="disposalData.disposal_date">
                    </div>

                    <div class="asset-field">
                        <label>Method *</label>
                        <select wire:model="disposalData.disposal_method">
                            <option value="sale">Sale</option>
                            <option value="donation">Donation</option>
                            <option value="recycling">Recycling</option>
                            <option value="destruction">Destruction</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="asset-field">
                        <label>Disposal Value (ETB)</label>
                        <input type="number" min="0" step="0.01" wire:model="disposalData.disposal_value">
                    </div>

                    <div class="asset-field">
                        <label>Reason *</label>
                        <input wire:model="disposalData.reason" placeholder="Reason for disposal">
                    </div>
                </div>

                <div class="asset-field">
                    <label>Notes</label>
                    <textarea rows="2" wire:model="disposalData.notes"></textarea>
                </div>

                <button class="asset-action" type="submit">Submit Disposal Request</button>
            </form>
            @endcan
        </div>

        <div class="asset-panel">
            <h2 class="text-lg font-bold mb-4">Disposal Requests and Decisions</h2>
            <div class="asset-table-wrap">
                <table class="asset-table">
                    <thead><tr><th>Asset</th><th>Method</th><th>Reason</th><th>Date</th><th>Requested By</th><th>Status / Decision</th></tr></thead>
                    <tbody>
                        @forelse ($this->disposals() as $disposal)
                            <tr>
                                <td>{{ $disposal->asset?->asset_tag }} — {{ $disposal->asset?->inventoryItem?->name }}</td>
                                <td>{{ ucfirst($disposal->disposal_method) }}</td>
                                <td>{{ $disposal->reason }}</td>
                                <td>{{ $disposal->disposal_date?->format('d M Y') }}</td>
                                <td>{{ $disposal->disposedBy?->name }}</td>
                                <td>
                                    @if ($disposal->status === 'pending')
                                        @can('Dispose:Asset')
                                            <div class="flex gap-2">
                                                <button class="asset-action"
                                                    wire:click="decideAssetDisposal({{ $disposal->id }}, true)"
                                                    wire:confirm="Approve this disposal? The asset will be marked disposed.">
                                                    Approve
                                                </button>
                                                <button class="asset-action"
                                                    style="background:#991b1b"
                                                    wire:click="decideAssetDisposal({{ $disposal->id }}, false)"
                                                    wire:confirm="Reject this disposal request?">
                                                    Reject
                                                </button>
                                            </div>
                                        @else
                                            <span class="asset-status">Pending Decision</span>
                                        @endcan
                                    @else
                                        <span class="asset-status">{{ ucfirst($disposal->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5">No disposal requests found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- 7. REPORTS --}}
    @if ($activeTab === 'reports')
        @php($counts = $this->reportCounts())

        <div class="asset-panel">
            <h2 class="text-lg font-bold mb-4">School Assets Overview</h2>

            <div class="asset-grid">
                @foreach ([
                    'Total Assets' => $counts['total'],
                    'Available' => $counts['available'],
                    'Assigned' => $counts['assigned'],
                    'Under Maintenance' => $counts['maintenance'],
                    'Disposed' => $counts['disposed'],
                    'Lost' => $counts['lost'],
                ] as $label => $value)
                    <div class="asset-stat">
                        <span class="text-sm text-gray-500">{{ $label }}</span>
                        <strong>{{ number_format($value) }}</strong>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="asset-grid">
            <div class="asset-panel">
                <span class="text-sm text-gray-500">Total Registered Purchase Cost</span>
                <strong class="block text-2xl mt-2">{{ number_format((float) $counts['purchase_cost'], 2) }} ETB</strong>
            </div>
            <div class="asset-panel">
                <span class="text-sm text-gray-500">Completed Maintenance Cost</span>
                <strong class="block text-2xl mt-2">{{ number_format((float) $counts['maintenance_cost'], 2) }} ETB</strong>
            </div>
        </div>

        <div class="asset-panel">
            <h3 class="font-bold mb-3">Assets by Inventory Category</h3>
            <div class="asset-table-wrap">
                <table class="asset-table">
                    <thead><tr><th>Category</th><th>Number of Assets</th></tr></thead>
                    <tbody>
                        @foreach ($this->categories() as $category)
                            <tr>
                                <td>{{ $category->name }}</td>
                                <td>{{ \App\Models\Asset::query()->whereHas('inventoryItem', fn ($q) => $q->where('inventory_category_id', $category->id))->count() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-filament-panels::page>
