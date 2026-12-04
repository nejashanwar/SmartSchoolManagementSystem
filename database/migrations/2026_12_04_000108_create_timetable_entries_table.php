<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetable_entries', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('timetable_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('teacher_assignment_id')
                ->constrained()
                ->restrictOnDelete();

            // ISO weekday: Monday = 1 ... Saturday = 6
            $table->unsignedTinyInteger('weekday');

            $table->time('starts_at');
            $table->time('ends_at');

            $table->string('room', 80)->nullable();

            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['timetable_id', 'weekday', 'starts_at']);
            $table->index(['teacher_assignment_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_entries');
    }
};
