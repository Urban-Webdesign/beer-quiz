<x-filament-widgets::widget>
    @if($event)
        <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning">
            <x-slot name="heading">Doplňte výsledky posledního kola</x-slot>
            <x-slot name="description">
                {{ $event->name }} proběhlo {{ \Carbon\Carbon::parse($event->date)->translatedFormat('j. n. Y') }}, ale zatím k němu nejsou zadané žádné výsledky.
            </x-slot>

            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.75rem 1.25rem;">
                <x-filament::button tag="a" :href="$editUrl" icon="heroicon-o-pencil-square">
                    Zadat výsledky
                </x-filament::button>
                @if($teamsCount > 0)
                    <span style="font-size:0.875rem; opacity:0.65;">Přihlášených týmů: {{ $teamsCount }}</span>
                @endif
            </div>
        </x-filament::section>
    @endif
</x-filament-widgets::widget>
