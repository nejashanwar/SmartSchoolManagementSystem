<?php

namespace App\Filament\Pages;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetDisposal;
use App\Models\AssetMaintenanceRecord;
use App\Models\AssetTransfer;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\Store;
use App\Models\User;
use App\Services\AssetManagementService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class SchoolAssetsManagement extends Page
{
    protected string $view = 'filament.pages.school-assets-management';

    protected static ?string $slug = 'school-assets-management';

    protected static string|UnitEnum|null $navigationGroup = 'Resource Management';

    protected static ?string $navigationLabel = 'School Assets Management';

    protected static ?int $navigationSort = 1;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    public string $activeTab = 'register';

    public array $assetData = [];
    public array $assignmentData = [];
    public array $transferData = [];
    public array $maintenanceData = [];
    public array $disposalData = [];

    public bool $showMaintenanceForm = false;
    public ?int $editingMaintenanceId = null;
    public string $editingMaintenanceAssetLabel = '';
    public string $maintenanceSearch = '';

    public string $assetSearch = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('ViewAny:Asset') ?? false;
    }

    public function mount(): void
    {
        $this->assetData = [
            'condition' => Asset::CONDITION_NEW,
        ];

        $this->assignmentData = [
            'condition_out' => Asset::CONDITION_GOOD,
        ];

        $this->maintenanceData = [
            'maintenance_type' => 'repair',
            'cost' => 0,
        ];

        $this->disposalData = [
            'disposal_date' => now()->toDateString(),
            'disposal_value' => 0,
        ];
    }

    public function setTab(string $tab): void
    {
        $allowed = [
            'register',
            'categories',
            'assignments',
            'transfers',
            'maintenance',
            'disposal',
            'reports',
        ];

        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
        }
    }

    public function assets(): Collection
    {
        return Asset::query()
            ->with(['inventoryItem.category', 'store', 'activeAssignment.assignedTo'])
            ->when($this->assetSearch, function ($query): void {
                $search = trim($this->assetSearch);

                $query->where(function ($q) use ($search): void {
                    $q->where('asset_tag', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhereHas('inventoryItem', fn ($item) => $item->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->limit(100)
            ->get();
    }

    public function inventoryItems(): Collection
    {
        return InventoryItem::query()
            ->where('is_active', true)
            ->where('item_type', '!=', 'consumable')
            ->orderBy('name')
            ->get();
    }

    public function stores(): Collection
    {
        return Store::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
    }

    public function categories(): Collection
    {
        return InventoryCategory::query()
            ->withCount('items')
            ->orderBy('name')
            ->get();
    }

    public function assignableUsers(): Collection
    {
        return User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['TEACHER', 'ADMIN']))
            ->orderBy('name')
            ->get();
    }

    public function assignments(): Collection
    {
        return AssetAssignment::query()
            ->with(['asset.inventoryItem', 'assignedTo', 'assignedBy', 'receivedBy'])
            ->latest()
            ->limit(100)
            ->get();
    }

    public function transfers(): Collection
    {
        return AssetTransfer::query()
            ->with(['asset.inventoryItem', 'fromStore', 'toStore', 'transferredBy', 'receivedBy'])
            ->latest()
            ->limit(100)
            ->get();
    }

    public function maintenanceRecords(): Collection
    {
        $search = trim($this->maintenanceSearch);

        return AssetMaintenanceRecord::query()
            ->with(['asset.inventoryItem', 'reportedBy', 'completedBy'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('maintenance_type', 'like', "%{$search}%")
                        ->orWhere('service_provider', 'like', "%{$search}%")
                        ->orWhereHas('asset', function ($assetQuery) use ($search): void {
                            $assetQuery->where('asset_tag', 'like', "%{$search}%")
                                ->orWhere('serial_number', 'like', "%{$search}%")
                                ->orWhereHas('inventoryItem', function ($itemQuery) use ($search): void {
                                    $itemQuery->where('name', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->latest()
            ->limit(100)
            ->get();
    }

    public function disposals(): Collection
    {
        return AssetDisposal::query()
            ->with(['asset.inventoryItem', 'disposedBy', 'approvedBy'])
            ->latest()
            ->limit(100)
            ->get();
    }

    private function requireAssetPermission(string $permission): void
    {
        abort_unless(auth()->user()?->can($permission) ?? false, 403);
    }

    public function createAsset(): void
    {
        $this->requireAssetPermission('Create:Asset');
        $data = $this->validate([
            'assetData.inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'assetData.store_id' => ['nullable', 'exists:stores,id'],
            'assetData.serial_number' => ['nullable', 'string', 'max:120'],
            'assetData.brand' => ['nullable', 'string', 'max:100'],
            'assetData.model' => ['nullable', 'string', 'max:120'],
            'assetData.purchase_date' => ['nullable', 'date'],
            'assetData.purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'assetData.warranty_expiry' => ['nullable', 'date'],
            'assetData.condition' => ['required', 'in:new,good,fair,poor,damaged'],
            'assetData.notes' => ['nullable', 'string'],
        ])['assetData'];

        $item = InventoryItem::query()->findOrFail($data['inventory_item_id']);

        if (! $item->is_active || $item->item_type === 'consumable') {
            throw ValidationException::withMessages([
                'assetData.inventory_item_id' => 'Inventory item active fi durable asset ta’uu qaba.',
            ]);
        }

        $data['created_by'] = auth()->id();
        $data['status'] = Asset::STATUS_AVAILABLE;

        Asset::query()->create($data);

        $this->resetAssetForm();

        Notification::make()
            ->title('Asset successfully registered')
            ->success()
            ->send();
    }

    public function resetAssetForm(): void
    {
        $this->assetData = ['condition' => Asset::CONDITION_NEW];
    }

    public function assignAsset(AssetManagementService $service): void
    {
        $this->requireAssetPermission('Assign:Asset');
        $data = $this->validate([
            'assignmentData.asset_id' => ['required', 'exists:assets,id'],
            'assignmentData.assigned_to' => ['required', 'exists:users,id'],
            'assignmentData.condition_out' => ['required', 'in:new,good,fair,poor,damaged'],
            'assignmentData.assignment_notes' => ['nullable', 'string'],
        ])['assignmentData'];

        $service->assign(
            (int) $data['asset_id'],
            User::query()->findOrFail($data['assigned_to']),
            auth()->user(),
            $data['condition_out'],
            $data['assignment_notes'] ?? null,
        );

        $this->assignmentData = ['condition_out' => Asset::CONDITION_GOOD];

        Notification::make()->title('Asset assigned successfully')->success()->send();
    }

    public function returnAsset(int $assignmentId, AssetManagementService $service): void
    {
        $this->requireAssetPermission('Assign:Asset');
        $this->validate([
            'assignmentData.condition_in' => ['required', 'in:new,good,fair,poor,damaged'],
            'assignmentData.return_notes' => ['nullable', 'string'],
        ]);

        $service->returnAssignment(
            $assignmentId,
            auth()->user(),
            $this->assignmentData['condition_in'],
            $this->assignmentData['return_notes'] ?? null,
        );

        $this->assignmentData = ['condition_out' => Asset::CONDITION_GOOD];

        Notification::make()->title('Asset returned successfully')->success()->send();
    }

    public function requestAssetTransfer(AssetManagementService $service): void
    {
        $this->requireAssetPermission('Transfer:Asset');
        $data = $this->validate([
            'transferData.asset_id' => ['required', 'exists:assets,id'],
            'transferData.to_store_id' => ['required', 'exists:stores,id'],
            'transferData.reason' => ['required', 'string', 'max:180'],
            'transferData.notes' => ['nullable', 'string'],
        ])['transferData'];

        $service->requestTransfer(
            (int) $data['asset_id'],
            Store::query()->findOrFail($data['to_store_id']),
            auth()->user(),
            $data['reason'],
            $data['notes'] ?? null,
        );

        $this->transferData = [];

        Notification::make()->title('Transfer request created')->success()->send();
    }

    public function receiveAssetTransfer(int $transferId, AssetManagementService $service): void
    {
        $this->requireAssetPermission('Transfer:Asset');
        $service->receiveTransfer($transferId, auth()->user());

        Notification::make()->title('Asset transfer completed')->success()->send();
    }

    public function openAssetMaintenance(AssetManagementService $service): void
    {
        // Backward-compatible action name; the delegated method checks permission.
        $this->openMaintenanceForm();
    }

    public function openMaintenanceForm(): void
    {
        $this->requireAssetPermission('Maintain:Asset');

        $this->resetValidation();
        $this->editingMaintenanceId = null;
        $this->editingMaintenanceAssetLabel = '';
        $this->maintenanceData = [
            'asset_id' => '',
            'title' => '',
            'maintenance_type' => 'repair',
            'service_provider' => '',
            'started_on' => now()->toDateString(),
            'cost' => 0,
            'description' => '',
        ];
        $this->showMaintenanceForm = true;
    }

    public function editMaintenance(int $recordId): void
    {
        $this->requireAssetPermission('Maintain:Asset');

        $record = AssetMaintenanceRecord::query()
            ->with('asset.inventoryItem')
            ->findOrFail($recordId);

        abort_unless(in_array($record->status, [
            AssetMaintenanceRecord::STATUS_OPEN,
            AssetMaintenanceRecord::STATUS_IN_PROGRESS,
        ], true), 403);

        $this->resetValidation();
        $this->editingMaintenanceId = $record->id;
        $this->editingMaintenanceAssetLabel = ($record->asset?->asset_tag ?? 'Asset') . ' — ' . ($record->asset?->inventoryItem?->name ?? '');

        // Asset ID hin jijjiiramu; asset duraanii qofa agarsiifna.
        $this->maintenanceData = [
            'asset_id' => $record->asset_id,
            'title' => $record->title,
            'maintenance_type' => $record->maintenance_type,
            'service_provider' => $record->service_provider,
            'started_on' => $record->started_on?->format('Y-m-d'),
            'cost' => (float) $record->cost,
            'description' => $record->description,
        ];

        $this->showMaintenanceForm = true;
    }

    public function cancelMaintenanceForm(): void
    {
        $this->resetValidation();
        $this->editingMaintenanceId = null;
        $this->editingMaintenanceAssetLabel = '';
        $this->showMaintenanceForm = false;
        $this->maintenanceData = [
            'maintenance_type' => 'repair',
            'cost' => 0,
        ];
    }

    public function saveMaintenance(AssetManagementService $service): void
    {
        $this->requireAssetPermission('Maintain:Asset');

        $rules = [
            'maintenanceData.title' => ['required', 'string', 'max:180'],
            'maintenanceData.maintenance_type' => ['required', 'in:repair,preventive,inspection,upgrade'],
            'maintenanceData.description' => ['nullable', 'string'],
            'maintenanceData.service_provider' => ['nullable', 'string', 'max:180'],
            'maintenanceData.started_on' => ['nullable', 'date'],
            'maintenanceData.cost' => ['required', 'numeric', 'min:0'],
        ];

        if ($this->editingMaintenanceId === null) {
            $rules['maintenanceData.asset_id'] = ['required', 'exists:assets,id'];
        }

        $data = $this->validate($rules)['maintenanceData'];

        if ($this->editingMaintenanceId !== null) {
            $service->updateMaintenance(
                $this->editingMaintenanceId,
                auth()->user(),
                $data['title'],
                $data['maintenance_type'],
                $data['description'] ?? null,
                $data['service_provider'] ?? null,
                $data['started_on'] ?? null,
                (float) $data['cost'],
            );

            $message = 'Maintenance record updated successfully';
        } else {
            $service->openMaintenance(
                (int) $data['asset_id'],
                auth()->user(),
                $data['title'],
                $data['maintenance_type'],
                $data['description'] ?? null,
                $data['service_provider'] ?? null,
                $data['started_on'] ?? null,
                (float) $data['cost'],
            );

            $message = 'Maintenance record created successfully';
        }

        $this->cancelMaintenanceForm();

        Notification::make()
            ->title($message)
            ->success()
            ->send();
    }

    public function completeAssetMaintenance(int $recordId, AssetManagementService $service): void
    {
        $this->requireAssetPermission('Maintain:Asset');
        $this->validate([
            'maintenanceData.condition' => ['required', 'in:new,good,fair,poor,damaged'],
            'maintenanceData.result_notes' => ['nullable', 'string'],
            'maintenanceData.final_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $service->completeMaintenance(
            $recordId,
            auth()->user(),
            $this->maintenanceData['condition'],
            $this->maintenanceData['result_notes'] ?? null,
            isset($this->maintenanceData['final_cost'])
                ? (float) $this->maintenanceData['final_cost']
                : null,
        );

        Notification::make()->title('Maintenance completed')->success()->send();
    }

    public function requestAssetDisposal(AssetManagementService $service): void
    {
        $this->requireAssetPermission('Dispose:Asset');
        $data = $this->validate([
            'disposalData.asset_id' => ['required', 'exists:assets,id'],
            'disposalData.disposal_date' => ['required', 'date'],
            'disposalData.disposal_method' => ['required', 'in:sale,donation,recycling,destruction,other'],
            'disposalData.reason' => ['required', 'string', 'max:180'],
            'disposalData.disposal_value' => ['required', 'numeric', 'min:0'],
            'disposalData.notes' => ['nullable', 'string'],
        ])['disposalData'];

        $service->requestDisposal(
            (int) $data['asset_id'],
            auth()->user(),
            $data['disposal_date'],
            $data['disposal_method'],
            $data['reason'],
            (float) $data['disposal_value'],
            $data['notes'] ?? null,
        );

        $this->disposalData = [
            'disposal_date' => now()->toDateString(),
            'disposal_value' => 0,
        ];

        Notification::make()->title('Disposal request submitted')->success()->send();
    }

    public function decideAssetDisposal(int $disposalId, bool $approve, AssetManagementService $service): void
    {
        $this->requireAssetPermission('Dispose:Asset');
        $service->decideDisposal($disposalId, auth()->user(), $approve);

        Notification::make()
            ->title($approve ? 'Disposal approved' : 'Disposal rejected')
            ->success()
            ->send();
    }

    public function reportCounts(): array
    {
        return [
            'total' => Asset::query()->count(),
            'available' => Asset::query()->where('status', Asset::STATUS_AVAILABLE)->count(),
            'assigned' => Asset::query()->where('status', Asset::STATUS_ASSIGNED)->count(),
            'maintenance' => Asset::query()->where('status', Asset::STATUS_UNDER_MAINTENANCE)->count(),
            'disposed' => Asset::query()->where('status', Asset::STATUS_DISPOSED)->count(),
            'lost' => Asset::query()->where('status', Asset::STATUS_LOST)->count(),
            'purchase_cost' => Asset::query()->sum('purchase_cost'),
            'maintenance_cost' => AssetMaintenanceRecord::query()
                ->where('status', AssetMaintenanceRecord::STATUS_COMPLETED)
                ->sum('cost'),
        ];
    }
}
