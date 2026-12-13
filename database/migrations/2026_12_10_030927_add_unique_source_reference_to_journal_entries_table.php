<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table): void {
            $table->dropIndex('journal_entries_source_type_source_id_index');

            $table->unique(
                ['source_type', 'source_id'],
                'journal_entries_source_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table): void {
            $table->dropUnique('journal_entries_source_unique');

            $table->index(
                ['source_type', 'source_id'],
                'journal_entries_source_type_source_id_index',
            );
        });
    }
};
