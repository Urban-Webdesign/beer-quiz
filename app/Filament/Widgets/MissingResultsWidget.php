<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\EventResource;
use App\Models\Event;
use Filament\Widgets\Widget;

/** Upozornění na nástěnce: poslední odehrané kolo nemá zadané výsledky. */
class MissingResultsWidget extends Widget
{
    protected string $view = 'filament.widgets.missing-results';

    protected static ?int $sort = 0;

    protected int | string | array $columnSpan = 'full';

    private function lastPlayedEvent(): ?Event
    {
        return Event::where('date', '<', now())->orderByDesc('date')->first();
    }

    public static function canView(): bool
    {
        $event = Event::where('date', '<', now())->orderByDesc('date')->first();

        return $event !== null && ! $event->results()->exists();
    }

    protected function getViewData(): array
    {
        $event = $this->lastPlayedEvent();

        return [
            'event' => $event,
            'editUrl' => $event ? EventResource::getUrl('edit', ['record' => $event]) : null,
            'teamsCount' => $event?->confirmedRegistrations()->count() ?? 0,
        ];
    }
}
