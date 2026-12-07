<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_maintenance_records', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('asset_id')
                ->constrained('assets')->restrictOnDelete();

            $table->foreignId('reported_by')
                ->nullable()->constrained('users')->nullOnDelete();

            $table->foreignId('completed_by')
                ->nullable()->constrained('users')->nullOnDelete();

            $table->string('maintenance_type', 30)->default('repair');
            $table->string('title', 180);
            $table->text('description')->nullable();

            $table->string('service_provider', 180)->nullable();
            $table->date('started_on')->nullable();
            $table->date('completed_on')->nullable();

            $table->decimal('cost', 14, 2)->default(0);
            $table->string('status', 25)->default('open')->index();

            $table->text('result_notes')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_maintenance_records');
    }
};
