<?php

namespace App\Livewire\Hrm\Charts;

use Filament\Widgets\ChartWidget;

abstract class HrmDashboardChart extends ChartWidget
{
    public array $chartData = [];

    protected ?string $maxHeight = '340px';

    protected function getData(): array
    {
        if (
            empty($this->chartData['labels']) ||
            empty($this->chartData['datasets'])
        ) {
            return [];
        }

        return $this->chartData;
    }

    public function mount(array $chartData = []): void
    {
        $this->chartData = $chartData;

        parent::mount();
    }

    protected function getOptions(): array
    {
        $type = $this->getType();

        $options = [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'resizeDelay' => 150,
            'animation' => [
                'duration' => 1100,
                'easing' => 'easeOutQuart',
            ],
            'transitions' => [
                'active' => [
                    'animation' => [
                        'duration' => 250,
                    ],
                ],
                'resize' => [
                    'animation' => [
                        'duration' => 300,
                    ],
                ],
            ],
            'hover' => [
                'mode' => 'nearest',
                'intersect' => true,
            ],
            'interaction' => [
                'intersect' => false,
                'mode' => 'index',
            ],
            'layout' => [
                'padding' => [
                    'top' => 12,
                    'right' => 12,
                    'bottom' => 8,
                    'left' => 8,
                ],
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => $type === 'doughnut' ? 'bottom' : 'top',
                    'align' => 'center',
                    'labels' => [
                        'usePointStyle' => true,
                        'pointStyle' => 'circle',
                        'boxWidth' => 9,
                        'boxHeight' => 9,
                        'padding' => 20,
                    ],
                ],
                'tooltip' => [
                    'enabled' => true,
                    'displayColors' => true,
                    'padding' => 14,
                    'cornerRadius' => 10,
                    'titleFont' => [
                        'size' => 13,
                        'weight' => 'bold',
                    ],
                    'bodyFont' => [
                        'size' => 12,
                    ],
                ],
            ],
        ];

        if ($type === 'bar') {
            $options['plugins']['legend']['display'] = false;
            $options['scales'] = [
                'x' => [
                    'grid' => [
                        'display' => false,
                        'drawBorder' => false,
                    ],
                    'border' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'autoSkip' => false,
                        'maxRotation' => 0,
                        'minRotation' => 0,
                        'padding' => 10,
                    ],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'border' => [
                        'display' => false,
                        'dash' => [4, 4],
                    ],
                    'grid' => [
                        'color' => 'rgba(148, 163, 184, 0.16)',
                        'drawBorder' => false,
                    ],
                    'ticks' => [
                        'precision' => 0,
                        'padding' => 10,
                    ],
                ],
            ];
            $options['elements'] = [
                'bar' => [
                    'borderRadius' => 8,
                    'borderSkipped' => false,
                ],
            ];
            $options['barPercentage'] = 0.72;
            $options['categoryPercentage'] = 0.72;
        }

        if ($type === 'line') {
            $options['scales'] = [
                'x' => [
                    'grid' => [
                        'display' => false,
                        'drawBorder' => false,
                    ],
                    'border' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'padding' => 10,
                    ],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'border' => [
                        'display' => false,
                    ],
                    'grid' => [
                        'color' => 'rgba(148, 163, 184, 0.16)',
                        'drawBorder' => false,
                    ],
                    'ticks' => [
                        'padding' => 10,
                    ],
                ],
            ];
            $options['elements'] = [
                'line' => [
                    'tension' => 0.35,
                    'borderWidth' => 3,
                ],
                'point' => [
                    'radius' => 3,
                    'hoverRadius' => 6,
                    'hitRadius' => 12,
                    'borderWidth' => 2,
                ],
            ];
        }

        if ($type === 'doughnut') {
            $options['cutout'] = '68%';
            $options['radius'] = '92%';
            $options['elements'] = [
                'arc' => [
                    'borderWidth' => 3,
                    'hoverOffset' => 9,
                    'spacing' => 3,
                ],
            ];
        }

        return $options;
    }
}
