<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(AccessControlSeeder::class);
        $this->call(HrmAccessControlSeeder::class);
        $this->call(GradeSeeder::class);
        $this->call(GradeScaleSeeder::class);
        $this->call(TeacherProfileSeeder::class);
        $this->call(ParentProfileSeeder::class);
        $this->call(HrmEmployeeSeeder::class);
    }
}
