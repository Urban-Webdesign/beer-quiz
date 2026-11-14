<?php

namespace App\Filament\Widgets;

use App\Models\Event;
use Filament\Widgets\ChartWidget;

class EventsPerYearChart extends ChartWidget
{
    protected ?string $heading = 'Počet kol v jednotlivých letech';

    protected static ?int $sort = 2;

    protected ?string $maxHeight = '320px';

    protected function getData(): array
    {
        $perYear = Event::pluck('date')
            ->countBy(fn ($date) => (string) date('Y', strtotime($date)))
            ->sortKeys();

        return [
            'datasets' => [[
                'label' => 'Počet kol',
                'data' => $perYear->values()->all(),
                'backgroundColor' => '#f59e0b',
            ]],
            'labels' => $perYear->keys()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['ticks' => ['precision' => 0]]],
        ];
    }
}
