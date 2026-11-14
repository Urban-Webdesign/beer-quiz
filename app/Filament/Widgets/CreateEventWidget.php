<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\EventResource;
use App\Models\Event;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget;

class CreateEventWidget extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    protected string $view = 'filament.widgets.create-event';

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->form->fill([
            'name' => 'PBQ xx. kolo',
            'capacity' => 10,
            'waitlist_enabled' => false,
            'date' => now()->addDays(21)->setTime(19, 30),
            'register_from' => now()->addDays(14)->setTime(18, 0),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Nová událost')
                    ->description('Rychlé vytvoření dalšího kola. Fotogalerii a výsledky doplníte později v detailu události.')
                    ->columns(['default' => 1, 'md' => 3])
                    ->schema([
                        TextInput::make('name')->label('Název')->required()->columnSpan(['md' => 2]),
                        TextInput::make('capacity')->label('Kapacita (počet týmů)')->numeric()->minValue(1)->required(),
                        DateTimePicker::make('date')->label('Datum konání')->required(),
                        DateTimePicker::make('register_from')->label('Začátek registrace'),
                        Toggle::make('waitlist_enabled')->label('Povolit čekací listinu')->inline(false),
                    ]),
            ]);
    }

    public function createAction(): Action
    {
        return Action::make('create')
            ->label('Vytvořit událost')
            ->icon('heroicon-o-plus')
            ->action(function () {
                $event = Event::create($this->form->getState());

                Notification::make()
                    ->title('Událost vytvořena')
                    ->body($event->name)
                    ->success()
                    ->actions([
                        Action::make('open')->label('Otevřít')->url(EventResource::getUrl('edit', ['record' => $event])),
                    ])
                    ->send();

                $this->resetForm();
            })
            ->before(fn () => $this->form->validate())
            ->requiresConfirmation()
            ->modalHeading('Vytvořit novou událost?')
            ->modalDescription(fn () => 'Bude vytvořena událost „'.($this->data['name'] ?? '').'“ s kapacitou '.($this->data['capacity'] ?? '?').' týmů.')
            ->modalSubmitActionLabel('Vytvořit');
    }
}
