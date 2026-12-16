<x-layouts.app title="Students">
    <x-slot:header>Students</x-slot:header>

    @php
        $statusFilters = ['' => 'All', 'active' => 'Active', 'on_hold' => 'On hold', 'completed' => 'Completed'];
        $filtered = request()->anyFilled(['search', 'programme_id', 'status']);
    @endphp

    <div class="space-y-6">
        <x-page-header title="Students" subtitle="Everyone under your supervision." />

        <form method="GET" action="{{ route('supervisor.students.index') }}" x-data class="toolbar flex flex-col gap-3 lg:flex-row lg:items-center">
            @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <div class="-mx-4 shrink-0 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                <nav class="seg" aria-label="Filter by status">
                    @foreach($statusFilters as $value => $label)
                        <a href="{{ route('supervisor.students.index', array_filter([...request()->only(['search', 'programme_id']), 'status' => $value])) }}" @if((string) request('status', '') === $value) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
            <div class="flex min-w-0 flex-1 items-center gap-3 lg:justify-end">
                <label class="search-field min-w-0 flex-1 lg:max-w-xs">
                    <span class="sr-only">Search students</span>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name or research title" enterkeyhint="search">
                </label>
                @if($programmes->count() > 1)
                    <select name="programme_id" @change="$el.form.submit()" aria-label="Programme" class="field shrink-0">
                        <option value="">All programmes</option>
                        @foreach($programmes as $programme)
                            <option value="{{ $programme->id }}" @selected(request('programme_id') == $programme->id)>{{ $programme->code }}</option>
                        @endforeach
                    </select>
                @endif
                @if($filtered)
                    <a href="{{ route('supervisor.students.index') }}" class="link shrink-0">Clear</a>
                @endif
            </div>
        </form>

        @include('supervisor._pending-approvals')

        @if($students->isEmpty())
            <x-empty-panel :title="$filtered ? 'No matching students' : 'No students yet'" :text="$filtered ? 'Try a different search or filter.' : 'Students appear here once they\'re assigned to you.'" />
        @else
            <div class="panel rows rows-avatar">
                @foreach($students as $student)
                    @php $progress = (int) ($student->overall_progress ?? 0); @endphp
                    <a href="{{ route('supervisor.students.show', $student) }}" class="row">
                        <x-avatar :name="$student->user->name" size="md" />
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span class="truncate text-[15px] font-medium leading-5 text-primary dark:text-dark-primary">{{ $student->user->name }}</span>
                                @if($student->status !== 'active')<x-status-badge :status="$student->status" size="sm" />@endif
                            </span>
                            <span class="mt-0.5 block truncate text-[13px] leading-[18px] text-secondary dark:text-dark-secondary">{{ $student->research_title ?: 'No research title yet' }}</span>
                        </span>
                        <span class="hidden w-40 shrink-0 text-[13px] leading-[18px] text-secondary dark:text-dark-secondary xl:block">
                            <span class="block truncate tabular-nums">{{ $student->user->matric_number ?? 'No matric' }}</span>
                            <span class="block truncate">{{ $student->programme?->code ?? $student->programme_name ?? 'No programme' }}</span>
                        </span>
                        <span class="hidden w-24 shrink-0 text-[13px] text-secondary dark:text-dark-secondary xl:block">{{ $student->expected_completion ? 'Ends ' . $student->expected_completion->format('M Y') : '' }}</span>
                        <span class="hidden h-1 w-20 shrink-0 overflow-hidden rounded-full bg-border dark:bg-dark-border md:block" role="progressbar" aria-label="Progress" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                            <span class="block h-full rounded-full bg-accent" style="width: {{ $progress }}%"></span>
                        </span>
                        <span class="w-9 shrink-0 text-right text-[13px] tabular-nums text-secondary dark:text-dark-secondary">{{ $progress }}%</span>
                        <x-chevron class="hidden sm:block" />
                    </a>
                @endforeach
            </div>
            {{ $students->links() }}
        @endif
    </div>
</x-layouts.app>
