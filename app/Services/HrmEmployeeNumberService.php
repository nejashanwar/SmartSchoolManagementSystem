<?php

namespace App\Services;

use App\Models\HrmEmployee;

class HrmEmployeeNumberService
{
    public function generate(): string
    {
        return app(CodeGenerator::class)->generate(
            new HrmEmployee,
            'employee_number',
            'EMP',
            padding: 5,
        );
    }
}
