<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EventResource\Pages;
use App\Models\Event;
use App\Models\Registration;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Table;
use Carbon\Carbon;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

	protected static ?string $pluralLabel = 'Události';

	protected static ?string $label = 'Událost';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Tabs\Tab::make('Základní info')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Název')
                                    ->columnSpan([
                                        'default' => 1,
                                        'sm' => 2,
                                        'lg' => 2,
                                    ])
                                    ->default('PBQ xx. kolo')
                                    ->required(),

                                TextInput::make('capacity')
                                    ->label('Kapacita (počet týmů)')
                                    ->numeric()
                                    ->minValue(1)
                                    ->default(10)
                                    ->required(),

                                Toggle::make('waitlist_enabled')
                                    ->label('Povolit čekací listinu')
                                    ->helperText('Po naplnění kapacity se další týmy zapíšou na čekací listinu a administrátor může jejich zápis schválit.')
                                    ->inline(false),

                                DateTimePicker::make('date')
                                    ->label('Datum konání')
                                    ->default(now()->addDays(21)->hours(19)->minutes(30)->seconds(0))
                                    ->required(),

                                DateTimePicker::make('register_from')
                                    ->label('Začátek registrace')
                                    ->default(now()->addDays(14)->hours(18)->minutes(0)->seconds(0)),
                            ])
                            ->columns([
                                'default' => 1,
                                'sm' => 2,
                                'lg' => 3,
                            ]),

                        Tabs\Tab::make('Fotogalerie')
                            ->hidden(fn ($record) => !$record || Carbon::now()->isBefore(Carbon::parse($record->date)))
                            ->schema([
                                SpatieMediaLibraryFileUpload::make('gallery')
                                    ->collection('gallery')
                                    ->label('Fotogalerie')
                                    ->multiple()
                                    ->image()
                                    ->panelLayout('grid')
                                    ->reorderable()
                                    ->downloadable()
                                    ->previewable()
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Název')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('date')->date('d. m. Y')->label('Datum konání')->sortable(),
	            Tables\Columns\TextColumn::make('registrations_count')
		            ->counts(['registrations' => fn ($query) => $query->where('status', Registration::STATUS_CONFIRMED)])
		            ->label('Přihlášených týmů')
		            ->badge()
		            ->color('gray')
		            ->sortable(),
	            Tables\Columns\TextColumn::make('waitlist_count')
		            ->counts(['registrations as waitlist_count' => fn ($query) => $query->where('status', Registration::STATUS_WAITLIST)])
		            ->label('Čekací listina')
		            ->badge()
		            ->color(fn ($state) => $state > 0 ? 'warning' : 'gray')
		            ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
	            Action::make('registrations')
		            ->label('Přihlášené týmy')
		            ->color('gray')
		            ->icon('heroicon-o-user-group')
		            ->url(fn (Event $record) => EventResource::getUrl('registrations', [$record->id]))
		            ->hidden(fn (Event $record) => $record->registrations()->doesntExist()),

	            EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('date', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
	        'index' => Pages\ListEvents::route('/'),
	        'registrations' => Pages\EventRegistrations::route('/{record}/registrations'),
            'create' => Pages\CreateEvent::route('/create'),
            'edit' => Pages\EditEvent::route('/{record}/edit'),
        ];
    }
}
