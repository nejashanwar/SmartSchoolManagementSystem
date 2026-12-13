<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entry_lines', function (Blueprint $table) {
            $table->foreignId('cost_center_id')
                ->nullable()
                ->after('chart_of_account_id')
                ->constrained('cost_centers')
                ->restrictOnDelete();

            $table->index('cost_center_id', 'jel_cost_center_idx');
        });
    }

    public function down(): void
    {
        Schema::table('journal_entry_lines', function (Blueprint $table) {
            $table->dropIndex('jel_cost_center_idx');
            $table->dropConstrainedForeignId('cost_center_id');
        });
    }
};
