<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_events', function (Blueprint $table): void {
            $table->string('module', 80)->nullable()->after('event');
            $table->string('status', 20)->nullable()->after('module');
            $table->string('ip_address', 45)->nullable()->after('status');
            $table->text('user_agent')->nullable()->after('ip_address');

            $table->index('module', 'audit_events_module_index');
            $table->index('status', 'audit_events_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('audit_events', function (Blueprint $table): void {
            $table->dropIndex('audit_events_module_index');
            $table->dropIndex('audit_events_status_index');

            $table->dropColumn([
                'module',
                'status',
                'ip_address',
                'user_agent',
            ]);
        });
    }
};
