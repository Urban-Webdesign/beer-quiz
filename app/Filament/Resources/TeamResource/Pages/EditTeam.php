<?php

namespace App\Filament\Resources\TeamResource\Pages;

use App\Filament\Resources\TeamResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTeam extends EditRecord
{
    protected static string $resource = TeamResource::class;

    private ?string $nameBeforeSave = null;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        $this->nameBeforeSave = $this->record->getOriginal('name');
    }

    /** Původní název (např. překlep) zůstane jako alias, aby se registrace s ním dál přiřazovaly. */
    protected function afterSave(): void
    {
        $old = $this->nameBeforeSave;

        if ($old && mb_strtolower(trim($old)) !== mb_strtolower(trim($this->record->name))
            && ! $this->record->aliases()->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($old))])->exists()) {
            $this->record->aliases()->create(['name' => $old]);
        }
    }
}
