<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AdminOverview;
use App\Filament\Widgets\StudentsByGradeChart;
use App\Filament\Widgets\AttendanceStatusChart;
use App\Filament\Widgets\FeeCollectionChart;
use App\Filament\Widgets\ExamPerformanceChart;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\View;

class AdminDashboard extends BaseDashboard
{
    protected static ?string $title = 'Madrasa Ifaa Islaamaa';

    protected static ?string $navigationLabel = 'Dashboard';

    public function getWidgets(): array
    {
        return [
            AdminOverview::class,
            StudentsByGradeChart::class,
            AttendanceStatusChart::class,
            FeeCollectionChart::class,
            ExamPerformanceChart::class,
        ];
    }

    public function getColumns(): int | array
    {
        return [
            'default' => 1,
            'lg' => 2,
            'xl' => 12,
        ];
    }

    public function getWidgetsContentComponent(): Component
    {
        return Grid::make($this->getColumns())
            ->schema([
                View::make('filament.widgets.dashboard-welcome')
                    ->columnSpanFull(),

                Livewire::make(AdminOverview::class)
                    ->columnSpanFull(),

                Livewire::make(StudentsByGradeChart::class)
                    ->columnSpan([
                        'default' => 1,
                        'lg' => 1,
                        'xl' => 6,
                    ]),

                Livewire::make(AttendanceStatusChart::class)
                    ->columnSpan([
                        'default' => 1,
                        'lg' => 1,
                        'xl' => 6,
                    ]),

                Livewire::make(FeeCollectionChart::class)
                    ->columnSpan([
                        'default' => 1,
                        'lg' => 1,
                        'xl' => 6,
                    ]),

                Livewire::make(ExamPerformanceChart::class)
                    ->columnSpan([
                        'default' => 1,
                        'lg' => 1,
                        'xl' => 6,
                    ]),
            ]);
    }
}
