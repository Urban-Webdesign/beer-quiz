<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">{{ $record->name }}</x-slot>
        <x-slot name="description">
            Obsazeno {{ $this->getConfirmedCount() }} z {{ $record->capacity }} míst
            @if($record->waitlist_enabled)
                · na čekací listině: {{ $this->getWaitlistCount() }}
            @else
                · čekací listina je vypnutá
            @endif
        </x-slot>

        {{ $this->table }}
    </x-filament::section>
</x-filament-panels::page>
