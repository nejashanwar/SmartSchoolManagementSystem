<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table): void {
            $table->string('short_name')->nullable();
            $table->string('school_code', 50)->nullable()->unique();
            $table->string('motto')->nullable();

            $table->string('logo_path')->nullable();

            $table->text('about_school')->nullable();
            $table->longText('school_history')->nullable();
            $table->date('established_on')->nullable();

            $table->longText('mission')->nullable();
            $table->longText('vision')->nullable();
            $table->text('core_values')->nullable();

            $table->string('website')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('telegram_url')->nullable();
            $table->string('instagram_url')->nullable();

            $table->string('country')->nullable();
            $table->string('region')->nullable();
            $table->string('zone')->nullable();
            $table->string('woreda')->nullable();
            $table->string('kebele')->nullable();
            $table->string('street')->nullable();

            $table->string('principal_name')->nullable();
            $table->string('principal_title')->nullable();
            $table->string('principal_email')->nullable();
            $table->string('principal_phone', 40)->nullable();

            $table->string('registration_number')->nullable();
            $table->string('license_number')->nullable();

            $table->string('primary_color', 7)->default('#172b4d');
            $table->string('secondary_color', 7)->default('#d4af37');
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table): void {
            $table->dropUnique(['school_code']);

            $table->dropColumn([
                'short_name',
                'school_code',
                'motto',
                'logo_path',
                'about_school',
                'school_history',
                'established_on',
                'mission',
                'vision',
                'core_values',
                'website',
                'facebook_url',
                'telegram_url',
                'instagram_url',
                'country',
                'region',
                'zone',
                'woreda',
                'kebele',
                'street',
                'principal_name',
                'principal_title',
                'principal_email',
                'principal_phone',
                'registration_number',
                'license_number',
                'primary_color',
                'secondary_color',
            ]);
        });
    }
};
