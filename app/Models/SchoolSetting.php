<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    use HasGeneratedCode;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id',

        // General identity
        'name',
        'short_name',
        'school_code',
        'motto',
        'logo_path',

        // About school
        'about_school',
        'school_history',
        'established_on',

        // Mission, vision and values
        'mission',
        'vision',
        'core_values',

        // Contact
        'contact_email',
        'phone',
        'website',
        'facebook_url',
        'telegram_url',
        'instagram_url',

        // Address
        'address',
        'country',
        'region',
        'zone',
        'woreda',
        'kebele',
        'street',

        // Administration
        'principal_name',
        'principal_title',
        'principal_email',
        'principal_phone',

        // Legal
        'registration_number',
        'license_number',

        // Branding
        'primary_color',
        'secondary_color',
    ];

    protected function casts(): array
    {
        return [
            'established_on' => 'date',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            ['name' => 'Madrasaa Ifaa Islaamaa'],
        );
    }
}
