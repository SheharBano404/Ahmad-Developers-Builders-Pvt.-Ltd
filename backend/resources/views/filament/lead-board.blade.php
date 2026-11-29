<x-filament-panels::page>
    <div class="flex gap-4 overflow-x-auto pb-3">
        @foreach ($columns as $stage => $column)
            <div class="shrink-0" style="width: 15rem">
                <x-filament::section :heading="$column['label'].' ('.$column['count'].')'">
                    @forelse ($column['leads'] as $lead)
                        <p class="mb-3">
                            <x-filament::link :href="\App\Filament\Resources\Leads\LeadResource::getUrl('edit', ['record' => $lead])">
                                {{ $lead->name }}
                            </x-filament::link>
                            <br>{{ $lead->assignee?->name ?? 'Unassigned' }}
                            @if ($lead->next_follow_up)
                                <br>Follow-up {{ $lead->next_follow_up->format('d M Y') }}
                            @endif
                        </p>
                    @empty
                        <p>No leads</p>
                    @endforelse
                    @if ($column['count'] > $column['leads']->count())
                        <x-filament::link :href="\App\Filament\Resources\Leads\LeadResource::getUrl('index', ['filters' => ['stage' => ['value' => $stage]]])">
                            See all in table
                        </x-filament::link>
                    @endif
                </x-filament::section>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
