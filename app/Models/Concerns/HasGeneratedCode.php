<?php

namespace App\Models\Concerns;

use App\Services\CodeGenerator;
use Illuminate\Database\Eloquent\Model;

trait HasGeneratedCode
{
    protected static function bootHasGeneratedCode(): void
    {
        static::creating(function (Model $model): void {
            $definition = $model->generatedCodeDefinition();

            if (! $definition) {
                return;
            }

            [$column, $prefix] = $definition;

            if (blank($model->getAttribute($column))) {
                $model->setAttribute(
                    $column,
                    app(CodeGenerator::class)->generate(
                        $model,
                        $column,
                        $prefix,
                    ),
                );
            }
        });
    }

    protected function generatedCodeDefinition(): ?array
    {
        return match ($this->getTable()) {
            'cost_centers' => ['code', 'CST'],
            'hr_departments' => ['code', 'HRD'],
            'hr_leave_types' => ['code', 'HLT'],
            'hr_payroll_item_components' => ['component_code', 'HPC'],
            'hr_payroll_pension_configurations' => ['code', 'PEN'],
            'hr_payroll_periods' => ['code', 'HPP'],
            'hr_payroll_tax_configurations' => ['code', 'TAX'],
            'hr_performance_criteria' => ['code', 'PCR'],
            'hr_positions' => ['code', 'POS'],
            'hr_salary_components' => ['code', 'SCM'],
            'hr_salary_grades' => ['code', 'SGR'],
            'hr_salary_structures' => ['code', 'SST'],
            'hr_staff_attendance_sessions' => ['shift_code', 'SHF'],
            'hr_training_programs' => ['code', 'TRN'],
            'school_settings' => ['school_code', 'SCH'],
            default => null,
        };
    }
}
