<x-layouts.app title="Collaborators">
    <x-slot:header>Collaborators</x-slot:header>

    @php
        $categories = ['academic' => 'Academic', 'industry' => 'Industry', 'government' => 'Government', 'ngo' => 'NGO', 'other' => 'Other'];
        $filterUrl = fn (array $override) => route('supervisor.collaborators.index', array_filter(array_merge(request()->only(['search', 'category', 'country', 'reviewer_only']), $override), fn ($v) => $v !== null && $v !== ''));
        $reviewerOnly = request()->boolean('reviewer_only');
        $filtered = request()->anyFilled(['search', 'category', 'country', 'reviewer_only']);
    @endphp

    <div class="space-y-6">
        <x-page-header title="Collaborators" subtitle="Academic, industry and government contacts.">
            <a href="{{ route('supervisor.collaborators.create') }}" class="btn btn-primary">New collaborator</a>
        </x-page-header>

        <x-stat-strip :items="[
            ['label' => 'Contacts', 'value' => $stats['total']],
            ['label' => 'Academic', 'value' => $stats['academic']],
            ['label' => 'Industry', 'value' => $stats['industry']],
            ['label' => 'Suggested reviewers', 'value' => $stats['reviewers']],
        ]" />

        <div class="toolbar space-y-3">
            <form method="GET" action="{{ route('supervisor.collaborators.index') }}">
                @foreach(request()->only(['category', 'country', 'reviewer_only']) as $key => $value)
                    @if($value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                @endforeach
                <label class="search-field block">
                    <span class="sr-only">Search collaborators</span>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name, organization, expertise or country" enterkeyhint="search">
                </label>
            </form>
            <div class="flex items-center gap-2 overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0 pb-1">
                <a href="{{ $filterUrl(['category' => null]) }}" class="chip press {{ request('category') ? '' : 'is-active' }}">All</a>
                @foreach($categories as $value => $label)
                    <a href="{{ $filterUrl(['category' => $value]) }}" class="chip press {{ request('category') === $value ? 'is-active' : '' }}">{{ $label }}</a>
                @endforeach
                <span class="w-px h-5 bg-border dark:bg-dark-border shrink-0 mx-1" aria-hidden="true"></span>
                <a href="{{ $filterUrl(['reviewer_only' => $reviewerOnly ? null : 1]) }}" class="chip press {{ $reviewerOnly ? 'is-active' : '' }}" aria-pressed="{{ $reviewerOnly ? 'true' : 'false' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Reviewers
                </a>
                @if(request('country'))
                    <a href="{{ $filterUrl(['country' => null]) }}" class="chip press is-active">{{ request('country') }} ×</a>
                @endif
                @if($filtered)
                    <a href="{{ route('supervisor.collaborators.index') }}" class="link shrink-0 px-2">Clear</a>
                @endif
            </div>
        </div>

        @if($collaborators->isEmpty())
            <div class="panel px-6 py-16 text-center">
                @if($filtered)
                    <p class="text-sm font-medium text-primary dark:text-dark-primary">No matching contacts</p>
                    <p class="mt-1 text-xs text-secondary dark:text-dark-secondary">Try a different search or filter.</p>
                @else
                    <p class="text-sm font-medium text-primary dark:text-dark-primary">No collaborators yet</p>
                    <p class="mt-1 text-xs text-secondary dark:text-dark-secondary max-w-xs mx-auto">Keep collaborator and reviewer details in one place.</p>
                    <a href="{{ route('supervisor.collaborators.create') }}" class="press mt-5 inline-flex items-center gap-1.5 px-4 sm:px-5 py-2 rounded-full bg-accent text-white text-sm font-semibold hover:bg-amber-700">New Collaborator</a>
                @endif
            </div>
        @else
            <div class="panel rows rows-avatar">
                @foreach($collaborators as $collaborator)
                    <a href="{{ route('supervisor.collaborators.show', $collaborator) }}" class="group flex items-center gap-3 px-4 sm:px-5 py-3.5 hover:bg-surface dark:hover:bg-dark-surface">
                        <x-avatar :name="$collaborator->name" size="md" />
                        <div class="min-w-0 flex-1">
                            <p class="text-[15px] font-medium leading-5 text-primary dark:text-dark-primary truncate">{{ $collaborator->name }}</p>
                            <p class="text-xs text-secondary dark:text-dark-secondary truncate">
                                {{ collect([$collaborator->position_title, $collaborator->institution_name])->filter()->implode(' · ') }}
                            </p>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                <span class="text-xs text-tertiary">{{ $collaborator->category_label }}@if($collaborator->country) · {{ $collaborator->country }}@endif</span>
                                @if($collaborator->expertise_area)
                                    <span class="text-xs text-tertiary truncate max-w-[16rem]">· {{ $collaborator->expertise_area }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="hidden sm:flex items-center gap-1 shrink-0">
                            @if($collaborator->suitable_for_grant)
                                <x-badge variant="success" size="sm">Grant</x-badge>
                            @endif
                            @if($collaborator->suitable_for_publication)
                                <x-badge variant="info" size="sm">Paper</x-badge>
                            @endif
                            @if($collaborator->suggested_reviewer)
                                <x-badge variant="accent" size="sm">Reviewer</x-badge>
                            @endif
                        </div>
                        <x-chevron class="hidden sm:block" />
                    </a>
                @endforeach
            </div>

            @if($collaborators->hasPages())
                <div>{{ $collaborators->withQueryString()->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
