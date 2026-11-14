<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TeamResource\Pages;
use App\Models\Team;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TeamResource extends Resource
{
    protected static ?string $model = Team::class;

    protected static ?string $pluralLabel = 'Týmy';

    protected static ?string $label = 'Tým';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Hlavní název týmu')
                    ->helperText('Tento název se zobrazuje na webu.')
                    ->required()
                    ->maxLength(255)
                    ->rules([
                        fn ($record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                            $other = Team::findByName((string) $value);

                            if ($other && $other->id !== $record?->id) {
                                $fail("Tým s názvem „{$other->name}“ už existuje. Použijte raději akci „Sloučit týmy“.");
                            }
                        },
                    ]),

                Repeater::make('aliases')
                    ->label('Další názvy (sloučené týmy, překlepy)')
                    ->helperText('Registrace s těmito názvy se automaticky přiřadí k tomuto týmu.')
                    ->relationship()
                    ->simple(
                        TextInput::make('name')->required()->maxLength(255),
                    )
                    ->addActionLabel('Přidat název')
                    ->defaultItems(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Název')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('aliases.name')
                    ->label('Další názvy')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('results_count')
                    ->counts('results')
                    ->label('Účastí')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('merge')
                    ->label('Sloučit do…')
                    ->icon('heroicon-o-arrows-pointing-in')
                    ->color('gray')
                    ->modalHeading(fn (Team $record) => "Sloučit „{$record->name}“ do jiného týmu")
                    ->modalDescription('Výsledky tohoto týmu se přesunou k vybranému (hlavnímu) týmu. Tento tým zmizí a jeho název zůstane u hlavního týmu jako další název.')
                    ->schema(fn (Team $record) => [
                        Select::make('main_id')
                            ->label('Hlavní tým')
                            ->options(fn () => Team::where('id', '!=', $record->id)->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->modalSubmitActionLabel('Sloučit')
                    ->action(function (Team $record, array $data) {
                        static::merge(Team::findOrFail($data['main_id']), [$record]);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('merge')
                        ->label('Sloučit týmy')
                        ->icon('heroicon-o-arrows-pointing-in')
                        ->color('warning')
                        ->deselectRecordsAfterCompletion()
                        ->modalHeading('Sloučit vybrané týmy')
                        ->modalDescription('Vyberte hlavní tým. Ostatní vybrané týmy se do něj sloučí – jejich výsledky se přesunou a jejich názvy zůstanou jako další názvy hlavního týmu.')
                        ->schema(fn (Collection $records) => [
                            Select::make('main_id')
                                ->label('Hlavní tým (jeho název se zobrazí na webu)')
                                ->options($records->pluck('name', 'id'))
                                ->required(),
                        ])
                        ->modalSubmitActionLabel('Sloučit')
                        ->action(function (Collection $records, array $data) {
                            $main = $records->firstWhere('id', (int) $data['main_id']);

                            static::merge($main, $records->where('id', '!=', $main->id)->all());
                        })
                        ->accessSelectedRecords(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    /**
     * @param  array<Team>  $teams  týmy, které se sloučí do $main
     */
    public static function merge(Team $main, array $teams): void
    {
        try {
            foreach ($teams as $team) {
                $team->mergeInto($main);
            }
        } catch (ValidationException $e) {
            Notification::make()
                ->title('Týmy se nepodařilo sloučit')
                ->body(collect($e->errors())->flatten()->implode(' '))
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('Týmy sloučeny')
            ->body("Hlavní název: {$main->name}")
            ->success()
            ->send();
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeams::route('/'),
            'create' => Pages\CreateTeam::route('/create'),
            'edit' => Pages\EditTeam::route('/{record}/edit'),
        ];
    }
}
