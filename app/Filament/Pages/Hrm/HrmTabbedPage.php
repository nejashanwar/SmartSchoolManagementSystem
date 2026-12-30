<?php

namespace App\Filament\Pages\Hrm;

use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

abstract class HrmTabbedPage extends Page
{
    protected string $view = 'filament.pages.hrm.tabbed-page';

    protected static string|UnitEnum|null $navigationGroup = 'Human Resource Management';

    protected static ?int $navigationSort = 1;

    public string $activeTab = '';

    abstract protected static function pagePermission(): string;

    /** @return array<string, array{label: string, description: string}> */
    abstract protected static function tabDefinitions(): array;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(static::pagePermission()) ?? false;
    }

    public function mount(): void
    {
        $tabs = $this->visibleTabs();

        abort_if($tabs === [], 403);

        $requestedTab = request()->query('tab');
        $this->activeTab = is_string($requestedTab) && array_key_exists($requestedTab, $tabs)
            ? $requestedTab
            : array_key_first($tabs);
    }

    /** @return array<string, array{label: string, description: string, permission: string}> */
    public function visibleTabs(): array
    {
        $user = auth()->user();

        return collect(static::tabDefinitions())
            ->map(fn (array $tab, string $key): array => [
                ...$tab,
                'permission' => static::tabPermission($key),
            ])
            ->filter(fn (array $tab): bool => $user?->can($tab['permission']) ?? false)
            ->all();
    }

    public function setActiveTab(string $tab): void
    {
        abort_unless(array_key_exists($tab, $this->visibleTabs()), 403);

        $this->activeTab = $tab;
        $this->resetValidation();
    }

    public function activeTabContent(): array
    {
        $tab = $this->visibleTabs()[$this->activeTab] ?? null;

        abort_if($tab === null, 403);

        return $tab;
    }

    public function activeTabComponent(): ?string
    {
        return null;
    }

    public function pageTitle(): string
    {
        return (string) static::getNavigationLabel();
    }

    public static function getNavigationLabel(): string|Htmlable
    {
        return __(static::$navigationLabel ?? class_basename(static::class));
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Human Resource Management');
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }

    protected static function tabPermission(string $key): string
    {
        return 'View:'.class_basename(static::class).'Tab.'.ucfirst($key);
    }

    public static function permissionNames(): array
    {
        return [
            static::pagePermission(),
            ...array_map(
                static fn (string $key): string => static::tabPermission($key),
                array_keys(static::tabDefinitions()),
            ),
        ];
    }

    protected static function tab(string $label, string $description): array
    {
        return [
            'label' => __($label),
            'description' => __($description),
        ];
    }
}
