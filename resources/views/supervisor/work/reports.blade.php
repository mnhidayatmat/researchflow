<x-layouts.app title="Reports">
    <x-slot:header>Reports</x-slot:header>

    <div class="space-y-6">
        <x-page-header title="Reports" subtitle="Progress reports from all your students." />

        @include('supervisor.work._toolbar', ['route' => 'supervisor.reports.index', 'placeholder' => 'Search reports'])

        @if($reports->isEmpty())
            <x-empty-panel title="No reports here" text="Reports that match this view will appear here." />
        @else
            <div class="panel rows rows-avatar">
                @foreach($reports as $report)
                    <a href="{{ route('reports.show', [$report->student, $report]) }}" class="row">
                        <x-avatar :name="$report->student->user->name" size="md" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[15px] font-medium leading-5 text-primary dark:text-dark-primary">{{ $report->title }}</span>
                            <span class="mt-0.5 block truncate text-[13px] leading-[18px] text-secondary dark:text-dark-secondary">
                                {{ $report->student->user->name }} · {{ $report->type_label }} · {{ $report->submitted_at ? 'Submitted ' . $report->submitted_at->format('j M Y') : 'Not submitted' }}
                            </span>
                        </span>
                        <x-status-badge :status="$report->status" size="sm" />
                        <x-chevron class="hidden sm:block" />
                    </a>
                @endforeach
            </div>
            {{ $reports->links() }}
        @endif
    </div>
</x-layouts.app>
