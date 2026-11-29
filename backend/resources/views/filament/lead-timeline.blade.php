<x-filament::section heading="Timeline">
    @forelse ($events as $event)
        <article class="border-b border-gray-200 py-3 dark:border-gray-700">
            <strong>{{ str($event->type)->replace('_', ' ')->headline() }}</strong>
            <p>{{ $event->created_at->format('d M Y, H:i') }} · {{ $event->user?->name ?? 'Website' }}</p>
            @if ($event->enquiry)
                <p>{{ $event->enquiry->name }} · {{ $event->enquiry->phone }} {{ $event->enquiry->email }}</p>
                @if ($event->enquiry->subject)
                    <p>{{ $event->enquiry->subject }}</p>
                @endif
            @endif
            <p class="whitespace-pre-wrap">{{ $event->body }}</p>
        </article>
    @empty
        <p>No activity recorded.</p>
    @endforelse
    {{ $events->links() }}
</x-filament::section>
