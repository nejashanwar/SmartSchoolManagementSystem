<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('account_type', 30)->index();
            $table->string('account_subtype', 50)->nullable();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('chart_of_accounts')
                ->restrictOnDelete();
            $table->boolean('is_group')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['parent_id', 'is_active']);
            $table->index(['account_type', 'is_group']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chart_of_accounts');
    }
};
