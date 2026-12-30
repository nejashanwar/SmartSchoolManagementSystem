<?php

namespace App\Livewire\Hrm\Charts;

use InvalidArgumentException;
use Livewire\Attributes\Locked;

class HrmReportChart extends HrmDashboardChart
{
    #[Locked]
    public string $chartType = 'bar';

    protected ?string $maxHeight = '280px';

    public function mount(array $chartData = [], string $chartType = 'bar'): void
    {
        $this->chartType = $chartType;

        parent::mount($chartData);
    }

    protected function getType(): string
    {
        return match ($this->chartType) {
            'bar', 'doughnut', 'line' => $this->chartType,
            default => throw new InvalidArgumentException('Unsupported HR report chart type.'),
        };
    }

    protected function getOptions(): array
    {
        $options = parent::getOptions();

        if ($this->chartType === 'bar' && count($this->chartData['datasets'] ?? []) > 1) {
            $options['plugins']['legend']['display'] = true;
        }

        return $options;
    }
}
