<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distributions', function (Blueprint $table): void {
            $table->id();

            $table->string('distribution_number', 40)->unique();

            // Recipient category:
            // teacher, admin_staff, classroom, student, department, other
            $table->string('recipient_type', 30)->index();

            // Recipient links. Snapshots preserve history if linked records change.
            $table->foreignId('recipient_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('recipient_student_id')
                ->nullable()
                ->constrained('students')
                ->nullOnDelete();

            $table->foreignId('recipient_section_id')
                ->nullable()
                ->constrained('sections')
                ->nullOnDelete();

            $table->string('recipient_name', 200);
            $table->string('recipient_reference', 100)->nullable();
            $table->string('department_name', 150)->nullable();
            $table->text('recipient_details')->nullable();

            // One distribution is issued from one store.
            $table->foreignId('store_id')
                ->constrained('stores')
                ->restrictOnDelete();

            $table->string('purpose', 500);
            $table->text('notes')->nullable();

            // draft, issued, cancelled
            $table->string('status', 20)->default('draft')->index();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('issued_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('issued_at')->nullable()->index();

            $table->timestamps();

            $table->index(['recipient_type', 'recipient_name']);
            $table->index(['store_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distributions');
    }
};
