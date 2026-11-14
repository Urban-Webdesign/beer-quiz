<x-filament-widgets::widget>
    <x-filament::section>
        @if(! $event)
            <x-slot name="heading">Nadcházející kolo</x-slot>
            <p style="font-size:0.875rem; opacity:0.65; margin:0;">Žádné nadcházející kolo. Vytvořte ho níže.</p>
        @else
            <x-slot name="heading">Nadcházející kolo: {{ $event->name }}</x-slot>
            <x-slot name="description">
                {{ \Carbon\Carbon::parse($event->date)->translatedFormat('l j. n. Y \v H:i') }}
                @if($event->register_from)
                    · registrace {{ \Carbon\Carbon::parse($event->register_from)->isPast() ? 'otevřena' : 'od '.\Carbon\Carbon::parse($event->register_from)->format('j. n. H:i') }}
                @endif
            </x-slot>

            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.75rem 1rem; margin-bottom:1rem;">
                <x-filament::badge :color="$confirmed->count() >= $event->capacity ? 'danger' : 'success'">
                    Obsazeno {{ $confirmed->count() }} z {{ $event->capacity }}
                </x-filament::badge>
                @if($event->waitlist_enabled)
                    <x-filament::badge color="warning">Čekací listina: {{ $waitlistCount }}</x-filament::badge>
                @endif
                <x-filament::link :href="$registrationsUrl" size="sm">Správa registrací</x-filament::link>
                <x-filament::link :href="$editUrl" size="sm">Upravit událost</x-filament::link>
            </div>

            @if($confirmed->isEmpty())
                <p style="font-size:0.875rem; opacity:0.65; margin:0;">Zatím žádné přihlášené týmy.</p>
            @else
                <ol style="list-style:none; margin:0; padding:0; display:grid; grid-template-columns:repeat(auto-fill, minmax(18rem, 1fr)); column-gap:2rem; row-gap:0.25rem; font-size:0.875rem;">
                    @foreach($confirmed as $registration)
                        <li style="display:flex; justify-content:space-between; gap:0.5rem; padding:0.375rem 0; border-bottom:1px solid color-mix(in srgb, currentColor 12%, transparent);">
                            <span style="font-weight:500;">{{ $loop->iteration }}. {{ $registration->display_name }}</span>
                            <span style="opacity:0.65;">{{ $registration->leader }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
