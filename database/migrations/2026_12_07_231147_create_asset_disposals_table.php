<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_disposals', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('asset_id')
                ->constrained('assets')->restrictOnDelete();

            $table->index('asset_id');

            $table->foreignId('disposed_by')
                ->constrained('users')->restrictOnDelete();

            $table->foreignId('approved_by')
                ->nullable()->constrained('users')->nullOnDelete();

            $table->date('disposal_date');
            $table->string('disposal_method', 30);
            $table->string('reason', 180);
            $table->decimal('disposal_value', 14, 2)->default(0);

            $table->string('status', 20)->default('pending')->index();
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_disposals');
    }
};
