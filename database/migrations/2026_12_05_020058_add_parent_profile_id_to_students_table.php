<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
        // Do not guess if a student has multiple parent links.
        $duplicateStudent = DB::table('parent_student')
            ->select('student_id')
            ->groupBy('student_id')
            ->havingRaw('COUNT(DISTINCT parent_profile_id) > 1')
            ->exists();

        if ($duplicateStudent) {
            throw new RuntimeException(
                'Migration stopped: at least one student is linked to multiple parent profiles.'
            );
        }

        Schema::table('students', function (Blueprint $table): void {
            $table->foreignId('parent_profile_id')
                ->nullable()
                ->after('section_id')
                ->constrained('parent_profiles')
                ->restrictOnDelete();
        });

        // Preserve every existing parent-student relationship.
        DB::table('parent_student')
            ->orderBy('student_id')
            ->get(['student_id', 'parent_profile_id'])
            ->each(function ($link): void {
                DB::table('students')
                    ->where('id', $link->student_id)
                    ->update([
                        'parent_profile_id' => $link->parent_profile_id,
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_profile_id');
        });
    }
};
