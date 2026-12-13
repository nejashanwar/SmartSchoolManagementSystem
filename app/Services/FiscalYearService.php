<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\FiscalYear;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FiscalYearService
{
    public function create(User $actor, array $data): FiscalYear
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($actor, $validated): FiscalYear {
            $this->ensureNoOverlap(
                $validated['starts_on'],
                $validated['ends_on'],
            );

            $year = FiscalYear::query()->create([
                ...$validated,
                'status' => FiscalYear::STATUS_OPEN,
                'created_by' => $actor->id,
            ]);

            AuditEvent::record('finance.fiscal_year.created', $year, [
                'name' => $year->name,
                'starts_on' => $year->starts_on->toDateString(),
                'ends_on' => $year->ends_on->toDateString(),
            ], causer: $actor);

            return $year;
        });
    }

    public function update(FiscalYear $fiscalYear, User $actor, array $data): FiscalYear
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($fiscalYear, $actor, $validated): FiscalYear {
            $locked = FiscalYear::query()
                ->lockForUpdate()
                ->findOrFail($fiscalYear->id);

            if (! $locked->isOpen()) {
                throw ValidationException::withMessages([
                    'fiscal_year' => 'A closed fiscal year cannot be edited.',
                ]);
            }

            $this->ensureNoOverlap(
                $validated['starts_on'],
                $validated['ends_on'],
                $locked->id,
            );

            $locked->update($validated);

            AuditEvent::record('finance.fiscal_year.updated', $locked, [
                'name' => $locked->name,
                'starts_on' => $locked->starts_on->toDateString(),
                'ends_on' => $locked->ends_on->toDateString(),
            ], causer: $actor);

            return $locked->refresh();
        });
    }

    public function close(FiscalYear $fiscalYear, User $actor): FiscalYear
    {
        return app(FiscalYearClosingService::class)->close($fiscalYear, $actor);
    }

    private function validateData(array $data): array
    {
        $validated = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        return $validated;
    }

    private function ensureNoOverlap(
        string $startsOn,
        string $endsOn,
        ?int $ignoreId = null,
    ): void {
        $query = FiscalYear::query()
            ->whereDate('starts_on', '<=', $endsOn)
            ->whereDate('ends_on', '>=', $startsOn);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'starts_on' => 'This date range overlaps an existing fiscal year. Choose dates that do not overlap.',
            ]);
        }
    }
}
