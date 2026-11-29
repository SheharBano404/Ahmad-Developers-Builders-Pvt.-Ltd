<x-filament-panels::page>
    <div class="adb-admin-card-layout">
        <div class="adb-admin-card-grid">
            <x-filament::section heading="Leads by stage">
                @foreach ($stageLabels as $stage => $label)
                    <p>{{ $label }} · {{ $stages[$stage] ?? 0 }}</p>
                @endforeach
            </x-filament::section>
            <x-filament::section heading="Leads by source">
                @foreach ($sourceLabels as $source => $label)
                    <p>{{ $label }} · {{ $sources[$source] ?? 0 }}</p>
                @endforeach
            </x-filament::section>
            <x-filament::section heading="Leads by salesperson">
                @forelse ($salespeople as $salesperson)
                    <p>{{ $names[$salesperson->assignee_id] ?? 'Unassigned' }} · {{ $salesperson->total }}</p>
                @empty
                    <p>No leads</p>
                @endforelse
            </x-filament::section>
            <x-filament::section heading="Win rate">
                <p>{{ $winRate }} of closed leads</p>
            </x-filament::section>

            @foreach (['overdue' => [$overdue, $overdueCount, 'Overdue'], 'today' => [$due, $dueCount, 'Due today']] as $filter => [$items, $count, $label])
                <x-filament::section :heading="$label.' ('.$count.')'">
                    @forelse ($items as $lead)
                        <p>
                            <x-filament::link :href="\App\Filament\Resources\Leads\LeadResource::getUrl('edit', ['record' => $lead])">
                                {{ $lead->name }}
                            </x-filament::link>
                            · {{ $lead->next_follow_up->format('d M Y') }}
                        </p>
                    @empty
                        <p>No follow-ups {{ $filter === 'today' ? 'due today' : 'overdue' }}.</p>
                    @endforelse
                    @if ($count > $items->count())
                        <x-filament::link :href="\App\Filament\Resources\Leads\LeadResource::getUrl('index', ['filters' => ['follow_up' => ['value' => $filter]]])">
                            See all in table
                        </x-filament::link>
                    @endif
                </x-filament::section>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
