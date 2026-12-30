<?php

namespace App\Services;

use App\Models\HrmSetting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class HrmSettingService
{
    public function get(string $key, mixed $default = null): mixed
    {
        Gate::authorize('viewAny', HrmSetting::class);

        $value = HrmSetting::query()->where('key', $key)->first()?->value;

        return $value === null ? $default : $value;
    }

    public function put(string $key, array $value, ?string $description = null, ?User $actor = null): HrmSetting
    {
        $setting = HrmSetting::query()->firstOrNew(['key' => $key]);
        $isNew = ! $setting->exists;
        Gate::authorize($isNew ? 'create' : 'update', $setting);

        $setting->fill([
            'value' => $value,
            'description' => $description ?? $setting->description,
            'updated_by' => $actor?->getKey(),
        ]);

        if ($isNew) {
            $setting->created_by = $actor?->getKey();
        }

        $setting->save();

        return $setting;
    }

    public function getString(string $key, ?string $default = null): ?string
    {
        $value = $this->get($key);

        if (! is_array($value) || ! array_key_exists('value', $value)) {
            return $default;
        }

        $settingValue = $value['value'] ?? null;

        return is_string($settingValue) ? $settingValue : $default;
    }
}
