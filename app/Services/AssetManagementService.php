<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetDisposal;
use App\Models\AssetMaintenanceRecord;
use App\Models\AssetTransfer;
use App\Models\AuditEvent;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetManagementService
{
    /**
     * Asset nama TEACHER ykn ADMIN ta'eef ramaduu.
     */
    public function assign(
        int $assetId,
        User $assignee,
        User $actor,
        string $conditionOut = Asset::CONDITION_GOOD,
        ?string $notes = null,
    ): AssetAssignment {
        if (! $assignee->hasAnyRole(['TEACHER', 'ADMIN'])) {
            throw ValidationException::withMessages([
                'assigned_to' => 'Asset TEACHER ykn ADMIN qofaaf ramadamuu danda’a.',
            ]);
        }

        if (! in_array($conditionOut, ['new', 'good', 'fair', 'poor', 'damaged'], true)) {
            throw ValidationException::withMessages([
                'condition_out' => 'Condition asset sirrii miti.',
            ]);
        }

        return DB::transaction(function () use (
            $assetId,
            $assignee,
            $actor,
            $conditionOut,
            $notes,
        ): AssetAssignment {
            $asset = Asset::query()->lockForUpdate()->findOrFail($assetId);

            if ($asset->status !== Asset::STATUS_AVAILABLE) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Asset kun yeroo ammaa ramadamuuf hin danda’u.',
                ]);
            }

            if ($asset->disposals()->where('status', AssetDisposal::STATUS_PENDING)->exists()) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Asset kanaaf disposal request pending jira; dura murtaa’uu qaba.',
                ]);
            }

            $assignment = $asset->assignments()->create([
                'assigned_to' => $assignee->id,
                'assigned_by' => $actor->id,
                'assigned_at' => now(),
                'condition_out' => $conditionOut,
                'status' => 'active',
                'assignment_notes' => $notes,
            ]);

            $asset->update([
                'status' => Asset::STATUS_ASSIGNED,
            ]);

            AuditEvent::record(
                'assets.assignment.created',
                $assignment,
                ['asset_tag' => $asset->asset_tag, 'assigned_to' => $assignee->id],
                'success',
                $actor,
            );

            return $assignment->load(['asset', 'assignedTo', 'assignedBy']);
        });
    }

    /**
     * Asset nama irraa deebisanii fudhachuu.
     */
    public function returnAssignment(
        int $assignmentId,
        User $actor,
        string $conditionIn,
        ?string $notes = null,
    ): AssetAssignment {
        return DB::transaction(function () use (
            $assignmentId,
            $actor,
            $conditionIn,
            $notes,
        ): AssetAssignment {
            $assignment = AssetAssignment::query()
                ->lockForUpdate()
                ->findOrFail($assignmentId);

            $asset = Asset::query()
                ->lockForUpdate()
                ->findOrFail($assignment->asset_id);

            if ($assignment->status !== 'active' || $assignment->returned_at !== null) {
                throw ValidationException::withMessages([
                    'assignment_id' => 'Ramaddiin kun duraan deebifameera ykn hin socho’u.',
                ]);
            }

            if ($asset->status !== Asset::STATUS_ASSIGNED) {
                throw ValidationException::withMessages([
                    'assignment_id' => 'Haala asset kanaatiin deebisanii fudhachuun hin danda’amu.',
                ]);
            }

            if (! in_array($conditionIn, ['new', 'good', 'fair', 'poor', 'damaged'], true)) {
                throw ValidationException::withMessages([
                    'condition_in' => 'Condition asset sirrii miti.',
                ]);
            }

            $assignment->update([
                'returned_at' => now(),
                'received_by' => $actor->id,
                'condition_in' => $conditionIn,
                'return_notes' => $notes,
                'status' => 'returned',
            ]);

            $asset->update([
                'condition' => $conditionIn,
                'status' => Asset::STATUS_AVAILABLE,
            ]);

            AuditEvent::record(
                'assets.assignment.returned',
                $assignment,
                ['asset_tag' => $asset->asset_tag],
                'success',
                $actor,
            );

            return $assignment->load(['asset', 'assignedTo', 'receivedBy']);
        });
    }

    /**
     * Asset gara Store biraatti dabarsuu - stock hin jijjiiru.
     */
    public function requestTransfer(
        int $assetId,
        Store $toStore,
        User $actor,
        string $reason,
        ?string $notes = null,
    ): AssetTransfer {
        return DB::transaction(function () use (
            $assetId,
            $toStore,
            $actor,
            $reason,
            $notes,
        ): AssetTransfer {
            $asset = Asset::query()->lockForUpdate()->findOrFail($assetId);

            if ($asset->status !== Asset::STATUS_AVAILABLE) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Asset ramadame, maintenance keessa jiru, ykn hin argamne transfer gochuun hin danda’amu.',
                ]);
            }

            if ($asset->disposals()->where('status', AssetDisposal::STATUS_PENDING)->exists()) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Asset kanaaf disposal request pending jira.',
                ]);
            }

            if ($toStore->status !== 'active') {
                throw ValidationException::withMessages([
                    'to_store_id' => 'Store filatame active miti.',
                ]);
            }

            if ((int) $asset->store_id === (int) $toStore->id) {
                throw ValidationException::withMessages([
                    'to_store_id' => 'Asset store kana keessa duraan jira.',
                ]);
            }

            $pending = $asset->transfers()
                ->where('status', AssetTransfer::STATUS_PENDING)
                ->exists();

            if ($pending) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Asset kanaaf transfer pending duraan jira.',
                ]);
            }

            $transfer = $asset->transfers()->create([
                'from_store_id' => $asset->store_id,
                'to_store_id' => $toStore->id,
                'transferred_by' => $actor->id,
                'transferred_at' => now(),
                'status' => AssetTransfer::STATUS_PENDING,
                'reason' => $reason,
                'notes' => $notes,
            ]);

            AuditEvent::record(
                'assets.transfer.requested',
                $transfer,
                ['asset_tag' => $asset->asset_tag, 'to_store_id' => $toStore->id],
                'success',
                $actor,
            );

            return $transfer->load(['asset', 'fromStore', 'toStore', 'transferredBy']);
        });
    }

    /**
     * Store haaraan asset fudhachuu mirkaneessuu.
     */
    public function receiveTransfer(
        int $transferId,
        User $actor,
    ): AssetTransfer {
        return DB::transaction(function () use ($transferId, $actor): AssetTransfer {
            $transfer = AssetTransfer::query()
                ->lockForUpdate()
                ->findOrFail($transferId);

            $asset = Asset::query()
                ->lockForUpdate()
                ->findOrFail($transfer->asset_id);

            if ($transfer->status !== AssetTransfer::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'transfer_id' => 'Transfer kun pending miti.',
                ]);
            }

            if ($asset->status !== Asset::STATUS_AVAILABLE) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Haala asset kanaatiin transfer xumuruun hin danda’amu.',
                ]);
            }

            if ((int) $asset->store_id !== (int) $transfer->from_store_id) {
                throw ValidationException::withMessages([
                    'transfer_id' => 'Store asset yeroo ammaa keessa jiru store transfer irraa adda.',
                ]);
            }

            $destinationStore = Store::query()
                ->lockForUpdate()
                ->findOrFail($transfer->to_store_id);

            if ($destinationStore->status !== 'active') {
                throw ValidationException::withMessages([
                    'to_store_id' => 'Store itti asset geeffamu yeroo ammaa active miti.',
                ]);
            }

            $transfer->update([
                'received_by' => $actor->id,
                'received_at' => now(),
                'status' => AssetTransfer::STATUS_COMPLETED,
            ]);

            $asset->update([
                'store_id' => $transfer->to_store_id,
            ]);

            AuditEvent::record(
                'assets.transfer.completed',
                $transfer,
                ['asset_tag' => $asset->asset_tag],
                'success',
                $actor,
            );

            return $transfer->load(['asset', 'fromStore', 'toStore', 'receivedBy']);
        });
    }

    /**
     * Maintenance haaraa galmeessuu.
     */
    public function openMaintenance(
        int $assetId,
        User $actor,
        string $title,
        string $maintenanceType = 'repair',
        ?string $description = null,
        ?string $serviceProvider = null,
        ?string $startedOn = null,
        float $cost = 0,
    ): AssetMaintenanceRecord {
        if (! in_array($maintenanceType, ['repair', 'preventive', 'inspection', 'upgrade'], true)) {
            throw ValidationException::withMessages([
                'maintenance_type' => 'Gosti maintenance sirrii miti.',
            ]);
        }

        if (trim($title) === '' || $cost < 0) {
            throw ValidationException::withMessages([
                'title' => 'Maqaan maintenance barbaachisaa dha; cost immoo negative ta’uu hin qabu.',
            ]);
        }

        return DB::transaction(function () use (
            $assetId,
            $actor,
            $title,
            $maintenanceType,
            $description,
            $serviceProvider,
            $startedOn,
            $cost,
        ): AssetMaintenanceRecord {
            $asset = Asset::query()->lockForUpdate()->findOrFail($assetId);

            if ($asset->disposals()->where('status', AssetDisposal::STATUS_PENDING)->exists()) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Asset kanaaf disposal request pending jira.',
                ]);
            }

            if (in_array($asset->status, [
                Asset::STATUS_DISPOSED,
                Asset::STATUS_LOST,
                Asset::STATUS_UNDER_MAINTENANCE,
            ], true)) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Asset haala amma jiru kanaan maintenance jalqabuu hin danda’u.',
                ]);
            }

            if ($asset->status === Asset::STATUS_ASSIGNED) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Maintenance dura asset nama irraa deebifamuu qaba.',
                ]);
            }

            $record = $asset->maintenanceRecords()->create([
                'reported_by' => $actor->id,
                'maintenance_type' => $maintenanceType,
                'title' => $title,
                'description' => $description,
                'service_provider' => $serviceProvider,
                'started_on' => $startedOn ?? now()->toDateString(),
                'cost' => $cost,
                'status' => AssetMaintenanceRecord::STATUS_OPEN,
            ]);

            $asset->update([
                'status' => Asset::STATUS_UNDER_MAINTENANCE,
            ]);

            AuditEvent::record(
                'assets.maintenance.opened',
                $record,
                ['asset_tag' => $asset->asset_tag],
                'success',
                $actor,
            );

            return $record->load('asset');
        });
    }

    /**
     * Maintenance record banaa jiru gulaaluu.
     * Asset ID fi status hin jijjiiru.
     */
    public function updateMaintenance(
        int $recordId,
        User $actor,
        string $title,
        string $maintenanceType,
        ?string $description = null,
        ?string $serviceProvider = null,
        ?string $startedOn = null,
        float $cost = 0,
    ): AssetMaintenanceRecord {
        if (! in_array($maintenanceType, ['repair', 'preventive', 'inspection', 'upgrade'], true)) {
            throw ValidationException::withMessages([
                'maintenance_type' => 'Gosti maintenance sirrii miti.',
            ]);
        }

        if (trim($title) === '' || $cost < 0) {
            throw ValidationException::withMessages([
                'title' => 'Maqaan maintenance barbaachisaa dha; cost negative ta’uu hin qabu.',
            ]);
        }

        return DB::transaction(function () use (
            $recordId,
            $actor,
            $title,
            $maintenanceType,
            $description,
            $serviceProvider,
            $startedOn,
            $cost,
        ): AssetMaintenanceRecord {
            $record = AssetMaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($recordId);

            $asset = Asset::query()
                ->lockForUpdate()
                ->findOrFail($record->asset_id);

            if (! in_array($record->status, [
                AssetMaintenanceRecord::STATUS_OPEN,
                AssetMaintenanceRecord::STATUS_IN_PROGRESS,
            ], true)) {
                throw ValidationException::withMessages([
                    'record_id' => 'Maintenance xumurame ykn hin sochoone gulaaluu hin dandeessu.',
                ]);
            }

            if ($asset->status !== Asset::STATUS_UNDER_MAINTENANCE) {
                throw ValidationException::withMessages([
                    'record_id' => 'Asset kun maintenance status keessa hin jiru.',
                ]);
            }

            $record->update([
                'title' => trim($title),
                'maintenance_type' => $maintenanceType,
                'description' => $description,
                'service_provider' => $serviceProvider,
                'started_on' => $startedOn ?? $record->started_on,
                'cost' => $cost,
            ]);

            AuditEvent::record(
                'assets.maintenance.updated',
                $record,
                ['asset_tag' => $asset->asset_tag],
                'success',
                $actor,
            );

            return $record->load(['asset', 'reportedBy']);
        });
    }

    /**
     * Maintenance xumuruu fi asset gara available deebisuu.
     */
    public function completeMaintenance(
        int $recordId,
        User $actor,
        string $condition,
        ?string $resultNotes = null,
        ?float $cost = null,
    ): AssetMaintenanceRecord {
        if (! in_array($condition, ['new', 'good', 'fair', 'poor', 'damaged'], true)) {
            throw ValidationException::withMessages([
                'condition' => 'Condition asset sirrii miti.',
            ]);
        }

        if ($cost !== null && $cost < 0) {
            throw ValidationException::withMessages([
                'cost' => 'Maintenance cost negative ta’uu hin danda’u.',
            ]);
        }

        return DB::transaction(function () use (
            $recordId,
            $actor,
            $condition,
            $resultNotes,
            $cost,
        ): AssetMaintenanceRecord {
            $record = AssetMaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($recordId);

            $asset = Asset::query()
                ->lockForUpdate()
                ->findOrFail($record->asset_id);

            if (! in_array($record->status, [
                AssetMaintenanceRecord::STATUS_OPEN,
                AssetMaintenanceRecord::STATUS_IN_PROGRESS,
            ], true)) {
                throw ValidationException::withMessages([
                    'record_id' => 'Maintenance record kun xumurameera ykn hin socho’u.',
                ]);
            }

            if ($asset->status !== Asset::STATUS_UNDER_MAINTENANCE) {
                throw ValidationException::withMessages([
                    'record_id' => 'Asset kun maintenance status keessa hin jiru.',
                ]);
            }

            $record->update([
                'completed_by' => $actor->id,
                'completed_on' => now()->toDateString(),
                'result_notes' => $resultNotes,
                'cost' => $cost ?? $record->cost,
                'status' => AssetMaintenanceRecord::STATUS_COMPLETED,
            ]);

            $asset->update([
                'condition' => $condition,
                'status' => Asset::STATUS_AVAILABLE,
            ]);

            AuditEvent::record(
                'assets.maintenance.completed',
                $record,
                ['asset_tag' => $asset->asset_tag],
                'success',
                $actor,
            );

            return $record->load(['asset', 'completedBy']);
        });
    }

    /**
     * Disposal approval eeguuf gaafachuu.
     */
    public function requestDisposal(
        int $assetId,
        User $actor,
        string $disposalDate,
        string $method,
        string $reason,
        float $value = 0,
        ?string $notes = null,
    ): AssetDisposal {
        if (! in_array($method, ['sale', 'donation', 'recycling', 'destruction', 'other'], true)) {
            throw ValidationException::withMessages([
                'disposal_method' => 'Malli disposal filatame sirrii miti.',
            ]);
        }

        if (trim($reason) === '' || $value < 0) {
            throw ValidationException::withMessages([
                'reason' => 'Sababni disposal barbaachisaa dha; gatiin immoo negative ta’uu hin qabu.',
            ]);
        }

        return DB::transaction(function () use (
            $assetId,
            $actor,
            $disposalDate,
            $method,
            $reason,
            $value,
            $notes,
        ): AssetDisposal {
            $asset = Asset::query()->lockForUpdate()->findOrFail($assetId);

            if (! in_array($asset->status, [
                Asset::STATUS_AVAILABLE,
                Asset::STATUS_LOST,
            ], true)) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Asset ramadame ykn maintenance keessa jiru disposal gaafachuu hin danda’u.',
                ]);
            }

            if ($asset->disposals()->where('status', AssetDisposal::STATUS_PENDING)->exists()) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Asset kanaaf disposal request pending duraan jira.',
                ]);
            }

            if ($asset->activeAssignment()->exists()
                || $asset->transfers()->where('status', AssetTransfer::STATUS_PENDING)->exists()
                || $asset->maintenanceRecords()->whereIn('status', [
                    AssetMaintenanceRecord::STATUS_OPEN,
                    AssetMaintenanceRecord::STATUS_IN_PROGRESS,
                ])->exists()) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Assignment, transfer ykn maintenance hin xumuramne qaba; disposal gaafachuu hin danda’u.',
                ]);
            }

            $disposal = $asset->disposals()->create([
                'disposed_by' => $actor->id,
                'disposal_date' => $disposalDate,
                'disposal_method' => $method,
                'reason' => $reason,
                'disposal_value' => $value,
                'status' => AssetDisposal::STATUS_PENDING,
                'notes' => $notes,
            ]);

            AuditEvent::record(
                'assets.disposal.requested',
                $disposal,
                ['asset_tag' => $asset->asset_tag],
                'success',
                $actor,
            );

            return $disposal->load(['asset', 'disposedBy']);
        });
    }

    /**
     * Disposal irratti approve ykn reject murteessuu.
     */
    public function decideDisposal(
        int $disposalId,
        User $approver,
        bool $approve,
    ): AssetDisposal {
        if (! $approver->hasAnyRole(['ADMIN', 'super_admin'])) {
            throw ValidationException::withMessages([
                'disposal_id' => 'Disposal approve ykn reject gochuun ADMIN qofaaf hayyamama.',
            ]);
        }

        return DB::transaction(function () use (
            $disposalId,
            $approver,
            $approve,
        ): AssetDisposal {
            $disposal = AssetDisposal::query()
                ->lockForUpdate()
                ->findOrFail($disposalId);

            $asset = Asset::query()
                ->lockForUpdate()
                ->findOrFail($disposal->asset_id);

            if ($disposal->status !== AssetDisposal::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'disposal_id' => 'Disposal kun duraan murtaa’eera.',
                ]);
            }

            if ($approve) {
                if (! in_array($asset->status, [
                    Asset::STATUS_AVAILABLE,
                    Asset::STATUS_LOST,
                ], true)) {
                    throw ValidationException::withMessages([
                        'disposal_id' => 'Haala asset kanaatiin disposal approve gochuun hin danda’amu.',
                    ]);
                }

                if ($asset->activeAssignment()->exists()
                    || $asset->transfers()->where('status', AssetTransfer::STATUS_PENDING)->exists()
                    || $asset->maintenanceRecords()->whereIn('status', [
                        AssetMaintenanceRecord::STATUS_OPEN,
                        AssetMaintenanceRecord::STATUS_IN_PROGRESS,
                    ])->exists()) {
                    throw ValidationException::withMessages([
                        'disposal_id' => 'Asset assignment, transfer ykn maintenance hin xumuramne qaba.',
                    ]);
                }
            }

            $disposal->update([
                'approved_by' => $approver->id,
                'status' => $approve
                    ? AssetDisposal::STATUS_APPROVED
                    : AssetDisposal::STATUS_REJECTED,
            ]);

            if ($approve) {
                $asset->update([
                    'status' => Asset::STATUS_DISPOSED,
                ]);
            }

            AuditEvent::record(
                $approve ? 'assets.disposal.approved' : 'assets.disposal.rejected',
                $disposal,
                ['asset_tag' => $asset->asset_tag],
                'success',
                $approver,
            );

            return $disposal->load(['asset', 'disposedBy', 'approvedBy']);
        });
    }
}
