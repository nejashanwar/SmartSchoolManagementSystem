<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\Student;
use App\Models\AdmissionApplication;
use App\Models\AcademicYear;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\Store;
use App\Models\Subject;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AutomaticCodeGenerationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_resource_models_generate_sequential_codes_automatically(): void
    {
        $store = Store::query()->create([
            'name' => 'Main Warehouse',
        ]);

        $category = InventoryCategory::query()->create([
            'name' => 'Stationery',
        ]);

        $secondCategory = InventoryCategory::query()->create([
            'name' => 'Books',
        ]);

        $unit = MeasurementUnit::query()->create([
            'name' => 'Piece',
            'symbol' => 'pc',
        ]);

        $item = InventoryItem::query()->create([
            'name' => 'Exercise Book',
            'inventory_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
        ]);

        $subject = Subject::query()->create([
            'name' => 'Mathematics',
        ]);

        $this->assertSame('STR-0001', $store->fresh()->code);
        $this->assertSame('CAT-0001', $category->fresh()->code);
        $this->assertSame('CAT-0002', $secondCategory->fresh()->code);
        $this->assertSame('ITM-0001', $item->fresh()->sku);
        $this->assertSame('SUB-0001', $subject->fresh()->code);
    }

    public function test_existing_manually_supplied_codes_are_preserved(): void
    {
        $store = Store::query()->create([
            'code' => 'CUSTOM-STORE',
            'name' => 'Custom Warehouse',
        ]);

        $category = InventoryCategory::query()->create([
            'code' => 'OLD-CATEGORY',
            'name' => 'Old Category',
        ]);

        $itemCategory = InventoryCategory::query()->create([
            'code' => 'ITEM-CATEGORY',
            'name' => 'Item Category',
        ]);

        $unit = MeasurementUnit::query()->create([
            'name' => 'Box',
            'symbol' => 'box',
        ]);

        $item = InventoryItem::query()->create([
            'sku' => 'CUSTOM-ITEM',
            'name' => 'Custom Item',
            'inventory_category_id' => $itemCategory->id,
            'measurement_unit_id' => $unit->id,
        ]);

        $subject = Subject::query()->create([
            'code' => 'OLD-SUBJECT',
            'name' => 'Old Subject',
        ]);

        $this->assertSame('CUSTOM-STORE', $store->fresh()->code);
        $this->assertSame('OLD-CATEGORY', $category->fresh()->code);
        $this->assertSame('CUSTOM-ITEM', $item->fresh()->sku);
        $this->assertSame('OLD-SUBJECT', $subject->fresh()->code);
    }

    public function test_student_admission_numbers_are_sequential_per_academic_year(): void
    {
        $academicYear = new AcademicYear([
            'starts_on' => '2026-09-01',
        ]);

        $this->assertSame('MII-2026-0001', Student::newAdmissionNumber($academicYear));
        $this->assertSame('MII-2026-0002', Student::newAdmissionNumber($academicYear));
    }

    public function test_admission_application_references_are_sequential_per_year(): void
    {
        $prefix = 'MII-APP-'.now()->format('Y');

        $this->assertSame($prefix.'-0001', AdmissionApplication::newReferenceNumber());
        $this->assertSame($prefix.'-0002', AdmissionApplication::newReferenceNumber());
    }

}
