<?php

namespace App\Filament\Resources\EventResource\Pages;

use App\Filament\Resources\EventResource;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Team;
use App\Models\TeamAlias;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EventRegistrations extends Page implements HasTable, HasActions, HasSchemas
{
	use InteractsWithTable;
	use InteractsWithActions;
	use InteractsWithSchemas;

	protected static ?string $title = 'Přihlášené týmy';
	protected static string $resource = EventResource::class;
	protected static ?string $navigationParentItem = 'Událost';
	protected static ?string $breadcrumb = 'Přihlášené týmy';

	protected string $view = 'filament.resources.event-resource.pages.event-registrations';

	public Event $record;

	public function getConfirmedCount(): int
	{
		return $this->record->confirmedRegistrations()->count();
	}

	public function getWaitlistCount(): int
	{
		return $this->record->waitlistRegistrations()->count();
	}

	public function table(Table $table): Table
	{
		return $table
			->query(fn (): Builder => Registration::query()
				->where('event_id', $this->record->id)
				// potvrzené nahoře, čekací listina dole; uvnitř podle času registrace
				->orderByRaw("CASE WHEN status = 'waitlist' THEN 1 ELSE 0 END")
				->orderBy('created_at')
				->orderBy('id'))
			->paginated(false)
			->columns([
				Tables\Columns\TextColumn::make('name')
					->label('Název týmu'),
				Tables\Columns\TextColumn::make('leader')
					->label('Vedoucí'),
				Tables\Columns\TextColumn::make('phone')
					->label('Telefon'),
				Tables\Columns\TextColumn::make('created_at')
					->label('Datum registrace')
					->dateTime('d.m.Y H:i:s'),
				Tables\Columns\TextColumn::make('status')
					->label('Stav registrace')
					->badge()
					->formatStateUsing(fn (string $state) => $state === Registration::STATUS_WAITLIST ? 'Čekací listina' : 'Potvrzeno')
					->color(fn (string $state) => $state === Registration::STATUS_WAITLIST ? 'warning' : 'success'),
				Tables\Columns\TextColumn::make('team_exists')
					->label('Stav týmu')
					->formatStateUsing(fn ($state) => $state ? 'Existuje' : 'Chybí')
					->color(fn ($state) => $state ? 'success' : 'danger'),
			])
			->recordClasses(fn (Registration $record) => $record->team_exists ? null : 'bg-red-50')
			->recordActions([
				Action::make('approve')
					->label('Povolit zápis')
					->icon('heroicon-o-check-circle')
					->color('success')
					->visible(fn (Registration $record) => $record->isWaitlisted())
					->requiresConfirmation()
					->modalHeading('Povolit zápis z čekací listiny')
					->modalDescription(function () {
						$free = max(0, $this->record->capacity - $this->getConfirmedCount());

						return $free > 0
							? "Na události je volných míst: {$free}. Tým bude zapsán."
							: 'Kapacita události je naplněná – tým bude zapsán nadkapacitně a kapacita události se navýší o 1.';
					})
					->modalSubmitActionLabel('Povolit zápis')
					->action(function (Registration $record) {
						DB::transaction(function () use ($record) {
							$event = Event::query()->lockForUpdate()->findOrFail($record->event_id);

							$record->update(['status' => Registration::STATUS_CONFIRMED]);

							// nadkapacitní zápis: kapacita se zvedne, aby zapsaný tým „vešel“
							$confirmed = $event->confirmedRegistrations()->count();
							if ($confirmed > $event->capacity) {
								$event->update(['capacity' => $confirmed]);
							}
						});

						$this->record->refresh();

						Notification::make()->title("Tým „{$record->name}“ byl zapsán")->success()->send();
					}),

				Action::make('edit')
					->label('Upravit')
					->icon('heroicon-o-pencil-square')
					->fillForm(fn (Registration $record) => $record->only(['name', 'leader', 'phone']))
					->schema(fn (Registration $record) => [
						TextInput::make('name')
							->label('Název týmu')
							->required()
							->maxLength(100)
							->rule(Rule::unique('registrations', 'name')
								->where('event_id', $this->record->id)
								->ignore($record->id)),
						TextInput::make('leader')
							->label('Vedoucí')
							->required()
							->maxLength(100),
						TextInput::make('phone')
							->label('Telefon')
							->required()
							->maxLength(25),
					])
					->action(function (Registration $record, array $data) {
						$record->update([
							'name' => trim(preg_replace('/\s+/u', ' ', $data['name'])),
							'leader' => $data['leader'],
							'phone' => preg_replace('/\s+/', '', $data['phone']),
						]);

						Notification::make()->title('Registrace upravena')->success()->send();
					}),

				ActionGroup::make([
					Action::make('link_team')
						->label('Propojit s existujícím týmem')
						->icon('heroicon-o-link')
						->color('gray')
						->visible(fn (Registration $record) => ! $record->team_exists)
						->modalDescription('Použijte u překlepu – název z této registrace se uloží jako další název vybraného týmu a registrace se k němu přiřadí.')
						->schema([
							Select::make('team_id')
								->label('Tým')
								->options(fn () => Team::orderBy('name')->pluck('name', 'id'))
								->searchable()
								->required(),
						])
						->action(function (Registration $record, array $data) {
							TeamAlias::create(['team_id' => $data['team_id'], 'name' => $record->name]);

							Notification::make()->title('Tým propojen')->success()->send();
						}),

					Action::make('create_team')
						->label('Vytvořit tým')
						->icon('heroicon-o-plus')
						->color('success')
						->visible(fn (Registration $record) => ! $record->team_exists)
						->action(function (Registration $record) {
							Team::create(['name' => $record->name]);
						})
						->requiresConfirmation()
						->modalHeading('Vytvořit tým')
						->modalDescription('Opravdu chcete vytvořit tým z této registrace?')
						->modalSubmitActionLabel('Vytvořit'),

					Action::make('cancel')
						->label('Odhlásit')
						->icon('heroicon-o-x-mark')
						->color('danger')
						->action(fn (Registration $record) => $record->delete())
						->modalHeading('Odhlášení týmu')
						->modalDescription('Opravdu chcete odhlásit tento tým?')
						->requiresConfirmation()
						->modalSubmitActionLabel('Odhlásit'),
				]),
			]);
	}

	protected function getHeaderActions(): array
	{
		return [
			Action::make('back')
				->label('Zpět na událost')
				->url(fn () => EventResource::getUrl('edit', ['record' => $this->record])),
		];
	}
}
