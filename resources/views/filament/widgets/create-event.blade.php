<x-filament-widgets::widget>
    <form wire:submit.prevent="mountAction('create')">
        {{ $this->form }}

        <div style="margin-top:1rem;">
            {{ $this->createAction }}
        </div>
    </form>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
