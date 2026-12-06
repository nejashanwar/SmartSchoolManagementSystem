<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('parent_student')) {
            return;
        }

        if (! Schema::hasColumn('students', 'parent_profile_id')) {
            throw new \RuntimeException(
                'Cannot remove parent_student: students.parent_profile_id does not exist.'
            );
        }

        $unmatched = DB::table('parent_student as ps')
            ->leftJoin('students as s', 's.id', '=', 'ps.student_id')
            ->whereNull('s.id')
            ->orWhere(function ($query) {
                $query->whereNull('s.parent_profile_id')
                    ->orWhereColumn('s.parent_profile_id', '!=', 'ps.parent_profile_id');
            })
            ->exists();

        if ($unmatched) {
            throw new \RuntimeException(
                'Cannot remove parent_student: some legacy parent links are not preserved.'
            );
        }

        $studentsWithMultipleParents = DB::table('parent_student')
            ->select('student_id')
            ->groupBy('student_id')
            ->havingRaw('COUNT(DISTINCT parent_profile_id) > 1')
            ->exists();

        if ($studentsWithMultipleParents) {
            throw new \RuntimeException(
                'Cannot remove parent_student: a student has multiple parent profiles.'
            );
        }

        Schema::drop('parent_student');
    }

    public function down(): void
    {
        if (Schema::hasTable('parent_student')) {
            return;
        }

        Schema::create('parent_student', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_profile_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained()
                ->restrictOnDelete();
            $table->timestamps();

            $table->unique(['parent_profile_id', 'student_id']);
            $table->index('student_id');
        });

        DB::table('students')
            ->whereNotNull('parent_profile_id')
            ->orderBy('id')
            ->get(['id', 'parent_profile_id', 'created_at', 'updated_at'])
            ->each(function ($student): void {
                DB::table('parent_student')->insert([
                    'parent_profile_id' => $student->parent_profile_id,
                    'student_id' => $student->id,
                    'created_at' => $student->created_at,
                    'updated_at' => $student->updated_at,
                ]);
            });
    }
};
