<?php

namespace App\Filament\Widgets;

use App\Models\Team;
use Filament\Widgets\ChartWidget;

class TopTeamsChart extends ChartWidget
{
    protected ?string $heading = 'TOP 10 nejaktivnějších týmů';

    protected ?string $description = 'Počet odehraných kol';

    protected static ?int $sort = 3;

    protected ?string $maxHeight = '320px';

    protected function getData(): array
    {
        $teams = Team::withCount('results')->orderByDesc('results_count')->orderBy('name')->limit(10)->get();

        return [
            'datasets' => [[
                'label' => 'Odehraná kola',
                'data' => $teams->pluck('results_count')->all(),
                'backgroundColor' => '#f59e0b',
            ]],
            'labels' => $teams->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => ['ticks' => ['precision' => 0]]],
        ];
    }
}
