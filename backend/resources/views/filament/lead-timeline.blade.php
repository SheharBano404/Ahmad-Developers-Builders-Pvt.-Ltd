<x-filament::section heading="Timeline" class="adb-admin-timeline">
    @forelse ($events as $event)
        <article>
            <strong>{{ str($event->type)->replace('_', ' ')->headline() }}</strong>
            <p>{{ $event->created_at->format('d M Y, H:i') }} · {{ $event->user?->name ?? 'Website' }}</p>
            @if ($event->enquiry)
                <p>{{ $event->enquiry->name }} · {{ $event->enquiry->phone }} {{ $event->enquiry->email }}</p>
                @if ($event->enquiry->subject)
                    <p>{{ $event->enquiry->subject }}</p>
                @endif
            @endif
            <p>{{ $event->body }}</p>
        </article>
    @empty
        <p>No activity recorded.</p>
    @endforelse
    {{ $events->links() }}
</x-filament::section>
