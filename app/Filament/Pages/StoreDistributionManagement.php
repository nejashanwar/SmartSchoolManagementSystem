<?php

namespace App\Filament\Pages;

use App\Filament\Resources\GoodsReceipts\GoodsReceiptResource;
use App\Filament\Resources\Stores\StoreResource;
use App\Models\Distribution;
use App\Models\DistributionItem;
use App\Models\Grade;
use App\Models\InventoryItem;
use App\Models\Section;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockReturn;
use App\Models\Store;
use App\Models\Student;
use App\Models\User;
use App\Services\DistributionService;
use App\Services\StockMovementService;
use App\Services\StockReturnService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class StoreDistributionManagement extends Page
{
    protected string $view = 'filament.pages.store-distribution-management';

    protected static ?string $slug = 'store-distribution-management';

    protected static string|UnitEnum|null $navigationGroup = 'Resource Management';

    protected static ?string $navigationLabel = 'Store & Distribution Management';

    protected static ?int $navigationSort = 1;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    public string $activeTab = 'overview';

    public array $distributionData = [];

    public array $returnData = [];

    public array $transferData = [];

    public string $distributionSearch = '';

    public string $movementSearch = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('ViewAny:StoreDistribution') ?? false;
    }

    public function mount(): void
    {
        $this->distributionData = [
            'recipient_type' => 'teacher',
            'items' => [
                ['inventory_item_id' => '', 'quantity' => '', 'unit_cost' => '', 'notes' => ''],
            ],
        ];

        $this->returnData = [
            'returned_at' => now()->format('Y-m-d\TH:i'),
            'items' => [],
        ];

        $this->transferData = [
            'quantity' => '',
            'occurred_at' => now()->format('Y-m-d\TH:i'),
        ];
    }

    /**
     * Clear recipient fields that do not apply when the recipient type changes.
     */
    public function updated(string $property, mixed $value): void
    {
        if ($property !== 'distributionData.recipient_type') {
            return;
        }

        $recipientType = (string) $value;

        if (! in_array($recipientType, [
            'teacher',
            'admin_staff',
            'classroom',
            'student',
            'department',
            'other',
        ], true)) {
            return;
        }

        if (! in_array($recipientType, ['teacher', 'admin_staff'], true)) {
            $this->distributionData['recipient_user_id'] = null;
        }

        if ($recipientType !== 'student') {
            $this->distributionData['recipient_student_id'] = null;
        }

        if ($recipientType !== 'classroom') {
            $this->distributionData['recipient_section_id'] = null;
        }

        if ($recipientType !== 'department') {
            $this->distributionData['department_name'] = null;
        }

        if ($recipientType !== 'other') {
            $this->distributionData['recipient_name'] = null;
        }

        $this->resetValidation();
    }

    public function setTab(string $tab): void
    {
        $allowed = [
            'overview',
            'stores',
            'stock',
            'receiving',
            'distribution',
            'returns',
            'transfers',
            'history',
            'reports',
        ];

        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
            $this->resetValidation();
        }
    }

    private function requirePermission(string $permission): void
    {
        abort_unless(auth()->user()?->can($permission) ?? false, 403);
    }

    public function stores(): Collection
    {
        return Store::query()
            ->with('manager')
            ->withCount(['stockBalances', 'distributions'])
            ->orderBy('name')
            ->get();
    }

    public function activeStores(): Collection
    {
        return Store::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
    }

    public function stockBalances(): Collection
    {
        return StockBalance::query()
            ->with(['item.category', 'item.measurementUnit', 'store'])
            ->whereHas('item', fn ($q) => $q->where('is_active', true))
            ->whereHas('store', fn ($q) => $q->where('status', 'active'))
            ->when(trim($this->movementSearch) !== '', function ($query): void {
                $search = trim($this->movementSearch);

                $query->where(function ($q) use ($search): void {
                    $q->whereHas('item', function ($itemQuery) use ($search): void {
                        $itemQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    })->orWhereHas('store', fn ($storeQuery) => $storeQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('store_id')
            ->limit(300)
            ->get();
    }

    public function consumableItems(): Collection
    {
        return InventoryItem::query()
            ->with(['measurementUnit', 'category'])
            ->where('is_active', true)
            ->where('item_type', 'consumable')
            ->orderBy('name')
            ->get();
    }

    public function teachers(): Collection
    {
        return User::query()
            ->whereHas('teacherProfile', fn ($q) => $q->where('employment_status', 'active'))
            ->orderBy('name')
            ->get();
    }

    public function administrativeStaff(): Collection
    {
        return User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['ADMIN', 'super_admin']))
            ->orderBy('name')
            ->get();
    }

    public function students(): Collection
    {
        return Student::query()
            ->with(['grade', 'section', 'academicYear'])
            ->where('status', 'active')
            ->orderBy('full_name')
            ->limit(1000)
            ->get();
    }

    public function sections(): Collection
    {
        return Section::query()
            ->with(['grade', 'academicYear'])
            ->where('is_active', true)
            ->orderBy('grade_id')
            ->orderBy('name')
            ->get();
    }

    public function grades(): Collection
    {
        return Grade::query()->orderBy('sort_order')->get();
    }

    public function distributions(): Collection
    {
        return Distribution::query()
            ->with(['store', 'creator', 'issuer', 'items.inventoryItem'])
            ->when(trim($this->distributionSearch) !== '', function ($query): void {
                $search = trim($this->distributionSearch);

                $query->where(function ($q) use ($search): void {
                    $q->where('distribution_number', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%")
                        ->orWhere('purpose', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->limit(150)
            ->get();
    }

    public function returnProgress(\App\Models\Distribution $distribution): array
    {
        $totalMilli = 0;
        $returnedMilli = 0;

        foreach ($distribution->items as $item) {
            $totalMilli += (int) round((float) $item->quantity * 1000);

            foreach ($item->stockReturnItems as $returnItem) {
                $returnedMilli += (int) round((float) $returnItem->quantity * 1000);
            }
        }

        $remainingMilli = max(0, $totalMilli - $returnedMilli);

        if ($totalMilli > 0 && $remainingMilli === 0) {
            $status = 'fully_returned';
            $label = 'Fully Returned';
        } elseif ($returnedMilli > 0) {
            $status = 'partially_returned';
            $label = 'Partially Returned';
        } else {
            $status = 'not_returned';
            $label = 'Not Returned';
        }

        return [
            'status' => $status,
            'label' => $label,
            'total' => $totalMilli / 1000,
            'returned' => $returnedMilli / 1000,
            'remaining' => $remainingMilli / 1000,
        ];
    }

    public function issuedDistributions(): Collection
    {
        return Distribution::query()
            ->with(['store', 'items.inventoryItem', 'items.stockReturnItems', 'stockReturns.items'])
            ->where('status', 'issued')
            ->latest('issued_at')
            ->limit(150)
            ->get();
    }

    public function stockReturns(): Collection
    {
        return StockReturn::query()
            ->with(['distribution', 'receiver', 'items.distributionItem'])
            ->latest('returned_at')
            ->limit(150)
            ->get();
    }

    public function stockMovements(): Collection
    {
        return StockMovement::query()
            ->with(['item', 'fromStore', 'toStore', 'performer'])
            ->latest('occurred_at')
            ->limit(200)
            ->get();
    }

    public function createDistributionDraft(DistributionService $service): void
    {
        $this->requirePermission('Create:StoreDistribution');

        $data = $this->validate([
            'distributionData.recipient_type' => ['required', 'in:teacher,admin_staff,classroom,student,department,other'],
            'distributionData.recipient_user_id' => [
                'required_if:distributionData.recipient_type,teacher,admin_staff',
                'nullable', 'integer', 'exists:users,id',
            ],
            'distributionData.recipient_student_id' => [
                'required_if:distributionData.recipient_type,student',
                'nullable', 'integer', 'exists:students,id',
            ],
            'distributionData.recipient_section_id' => [
                'required_if:distributionData.recipient_type,classroom',
                'nullable', 'integer', 'exists:sections,id',
            ],
            'distributionData.recipient_name' => [
                'required_if:distributionData.recipient_type,other',
                'nullable', 'string', 'max:200',
            ],
            'distributionData.recipient_reference' => ['nullable', 'string', 'max:100'],
            'distributionData.department_name' => [
                'required_if:distributionData.recipient_type,department',
                'nullable', 'string', 'max:150',
            ],
            'distributionData.recipient_details' => ['nullable', 'string', 'max:5000'],
            'distributionData.store_id' => ['required', 'integer', 'exists:stores,id'],
            'distributionData.purpose' => ['required', 'string', 'max:500'],
            'distributionData.notes' => ['nullable', 'string', 'max:5000'],
            'distributionData.items' => ['required', 'array', 'min:1'],
            'distributionData.items.*.inventory_item_id' => [
                'required', 'integer', 'distinct', 'exists:inventory_items,id',
            ],
            'distributionData.items.*.quantity' => [
                'required', 'numeric', 'gt:0', 'decimal:0,3', 'max:99999999999.999',
            ],
            'distributionData.items.*.unit_cost' => [
                'nullable', 'numeric', 'gte:0', 'decimal:0,2', 'max:999999999999.99',
            ],
            'distributionData.items.*.notes' => ['nullable', 'string', 'max:2000'],
        ])['distributionData'];

        try {
            $service->createDraft(auth()->user(), $data);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $field = str_starts_with($field, 'distributionData.')
                    ? $field
                    : 'distributionData.'.$field;

                $this->addError($field, $messages[0] ?? 'Please check this field.');
            }

            return;
        }

        $this->resetValidation();

        $this->distributionData = [
            'recipient_type' => 'teacher',
            'items' => [
                ['inventory_item_id' => '', 'quantity' => '', 'unit_cost' => '', 'notes' => ''],
            ],
        ];

        Notification::make()
            ->title('Distribution draft created successfully')
            ->success()
            ->send();

        $this->activeTab = 'history';
    }

    public function addDistributionItem(): void
    {
        $this->distributionData['items'][] = [
            'inventory_item_id' => '',
            'quantity' => '',
            'unit_cost' => '',
            'notes' => '',
        ];
    }

    public function removeDistributionItem(int $index): void
    {
        if (count($this->distributionData['items'] ?? []) <= 1) {
            return;
        }

        unset($this->distributionData['items'][$index]);
        $this->distributionData['items'] = array_values($this->distributionData['items']);
    }

    public function issueDistribution(int $distributionId, DistributionService $service): void
    {
        $this->requirePermission('Issue:StoreDistribution');

        $distribution = Distribution::query()->findOrFail($distributionId);

        $service->issue($distribution, auth()->user());

        Notification::make()
            ->title('Items issued and stock updated successfully')
            ->success()
            ->send();
    }

    public function cancelDistributionDraft(int $distributionId, DistributionService $service): void
    {
        $this->requirePermission('Create:StoreDistribution');

        $distribution = Distribution::query()->findOrFail($distributionId);

        $service->cancelDraft($distribution, auth()->user());

        Notification::make()
            ->title('Distribution draft cancelled')
            ->success()
            ->send();
    }

    public function prepareReturn(int $distributionId): void
    {
        $this->requirePermission('Return:StoreDistribution');

        $distribution = Distribution::query()
            ->with(['items.stockReturnItems'])
            ->where('status', 'issued')
            ->findOrFail($distributionId);

        $lines = [];

        foreach ($distribution->items as $item) {
            $returned = (float) $item->stockReturnItems->sum('quantity');
            $remaining = max(0, (float) $item->quantity - $returned);

            if ($remaining <= 0) {
                continue;
            }

            $lines[] = [
                'distribution_item_id' => $item->id,
                'item_name' => $item->item_name,
                'unit_name' => $item->unit_name,
                'remaining' => number_format($remaining, 3, '.', ''),
                'quantity' => '',
                'condition' => 'good',
                'notes' => '',
            ];
        }

        $this->returnData = [
            'distribution_id' => $distribution->id,
            'distribution_number' => $distribution->distribution_number,
            'returned_at' => now()->format('Y-m-d\TH:i'),
            'notes' => '',
            'items' => $lines,
        ];

        $this->activeTab = 'returns';
        $this->resetValidation();
    }

    public function closeReturnForm(): void
    {
        $this->returnData = [
            'returned_at' => now()->format('Y-m-d\TH:i'),
            'items' => [],
        ];

        $this->resetValidation();
    }

    public function recordStockReturn(StockReturnService $service): void
    {
        $this->requirePermission('Return:StoreDistribution');

        $data = $this->validate([
            'returnData.distribution_id' => ['required', 'integer', 'exists:distributions,id'],
            'returnData.returned_at' => ['nullable', 'date'],
            'returnData.notes' => ['nullable', 'string', 'max:5000'],
            'returnData.items' => ['required', 'array', 'min:1'],
            'returnData.items.*.distribution_item_id' => ['required', 'integer', 'distinct', 'exists:distribution_items,id'],
            'returnData.items.*.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'returnData.items.*.condition' => ['required', 'in:good,damaged'],
            'returnData.items.*.notes' => ['nullable', 'string', 'max:2000'],
        ])['returnData'];

        $distribution = Distribution::query()->findOrFail($data['distribution_id']);

        $service->record($distribution, auth()->user(), [
            'returned_at' => $data['returned_at'] ?? null,
            'notes' => $data['notes'] ?? null,
            'items' => $data['items'],
        ]);

        $this->returnData = [
            'returned_at' => now()->format('Y-m-d\TH:i'),
            'items' => [],
        ];

        Notification::make()
            ->title('Stock return recorded successfully')
            ->success()
            ->send();
    }

    public function transferStock(StockMovementService $service): void
    {
        $this->requirePermission('Transfer:StoreDistribution');

        $data = $this->validate([
            'transferData.inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'transferData.from_store_id' => ['required', 'integer', 'exists:stores,id'],
            'transferData.to_store_id' => ['required', 'integer', 'different:transferData.from_store_id', 'exists:stores,id'],
            'transferData.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'transferData.occurred_at' => ['nullable', 'date'],
            'transferData.notes' => ['nullable', 'string', 'max:5000'],
        ])['transferData'];

        $item = InventoryItem::query()
            ->whereKey($data['inventory_item_id'])
            ->where('is_active', true)
            ->where('item_type', 'consumable')
            ->first();

        if (! $item) {
            throw ValidationException::withMessages([
                'transferData.inventory_item_id' => 'Select an active consumable stock item.',
            ]);
        }

        $service->handle([
            'inventory_item_id' => $item->id,
            'movement_type' => StockMovementService::TRANSFER,
            'quantity' => $data['quantity'],
            'from_store_id' => $data['from_store_id'],
            'to_store_id' => $data['to_store_id'],
            'occurred_at' => $data['occurred_at'] ?? null,
            'notes' => $data['notes'] ?? null,
            'reference_type' => 'manual_store_transfer',
        ]);

        $this->transferData = [
            'quantity' => '',
            'occurred_at' => now()->format('Y-m-d\TH:i'),
        ];

        Notification::make()
            ->title('Stock transferred successfully')
            ->success()
            ->send();
    }

    public function reportCounts(): array
    {
        return [
            'stores' => Store::query()->count(),
            'active_stores' => Store::query()->where('status', 'active')->count(),
            'inventory_items' => InventoryItem::query()->where('is_active', true)->count(),
            'stock_quantity' => StockBalance::query()->sum('quantity_on_hand'),
            'low_stock' => StockBalance::query()
                ->whereHas('item', function ($query): void {
                    $query->where('is_active', true)
                        ->whereColumn('stock_balances.quantity_on_hand', '<=', 'inventory_items.reorder_level')
                        ->where('inventory_items.reorder_level', '>', 0);
                })
                ->count(),
            'draft_distributions' => Distribution::query()->where('status', 'draft')->count(),
            'issued_distributions' => Distribution::query()->where('status', 'issued')->count(),
            'returns' => StockReturn::query()->count(),
            'movements' => StockMovement::query()->count(),
        ];
    }

    public function goodsReceiptUrl(): string
    {
        return GoodsReceiptResource::getUrl('index');
    }

    public function storeResourceUrl(): string
    {
        return StoreResource::getUrl('index');
    }
}
