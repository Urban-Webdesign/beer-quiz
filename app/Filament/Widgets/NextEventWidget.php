<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\EventResource;
use App\Models\Event;
use Filament\Widgets\Widget;

class NextEventWidget extends Widget
{
    protected string $view = 'filament.widgets.next-event';

    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $event = Event::where('date', '>=', now())->orderBy('date')->first();

        return [
            'event' => $event,
            'confirmed' => $event?->confirmedRegistrations()->orderBy('created_at')->get() ?? collect(),
            'waitlistCount' => $event?->waitlistRegistrations()->count() ?? 0,
            'registrationsUrl' => $event ? EventResource::getUrl('registrations', ['record' => $event]) : null,
            'editUrl' => $event ? EventResource::getUrl('edit', ['record' => $event]) : null,
        ];
    }
}
