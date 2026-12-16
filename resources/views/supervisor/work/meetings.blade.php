<x-layouts.app title="Meetings">
    <x-slot:header>Meetings</x-slot:header>

    @php $modes = ['in_person' => 'In person', 'online' => 'Online', 'hybrid' => 'Hybrid']; @endphp

    <div class="space-y-6">
        <x-page-header title="Meetings" subtitle="Supervision meetings with all your students.">
            @include('supervisor.work._new-button', ['route' => 'meetings.create', 'label' => 'New meeting'])
        </x-page-header>

        @include('supervisor.work._toolbar', ['route' => 'supervisor.meetings.index', 'placeholder' => 'Search meetings'])

        @if($meetings->isEmpty())
            <x-empty-panel :title="request('filter') === 'past' ? 'No past meetings' : 'Nothing scheduled'" text="Meetings that match this view will appear here." />
        @else
            <div class="panel rows [--inset:76px]">
                @foreach($meetings as $meeting)
                    <a href="{{ route('meetings.show', [$meeting->student, $meeting]) }}" class="row">
                        <x-date-tile :date="$meeting->scheduled_at" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[15px] font-medium leading-5 text-primary dark:text-dark-primary">{{ $meeting->title }}</span>
                            <span class="mt-0.5 block truncate text-[13px] leading-[18px] text-secondary dark:text-dark-secondary">
                                {{ $meeting->scheduled_at->format('D, g:i A') }} · {{ $meeting->student->user->name }} · {{ $modes[$meeting->mode] ?? Str::headline($meeting->mode) }}
                            </span>
                        </span>
                        <x-status-badge :status="$meeting->status" size="sm" />
                        <x-chevron class="hidden sm:block" />
                    </a>
                @endforeach
            </div>
            {{ $meetings->links() }}
        @endif
    </div>
</x-layouts.app>
