<x-layouts.app title="Grants">
    <x-slot:header>Grants</x-slot:header>

    @php
        $stages = \App\Models\Grant::STAGES;
        $filterUrl = fn (array $override) => route('supervisor.grants.index', array_filter(array_merge(request()->only(['search', 'stage', 'scope']), $override), fn ($v) => $v !== null && $v !== ''));
        $stageTone = fn ($stage) => match ($stage) {
            'awarded' => 'bg-success/10 text-success',
            'rejected' => 'bg-danger/10 text-danger',
            'submitted', 'under_review' => 'bg-info/10 text-info',
            'preparing' => 'bg-accent/10 text-accent',
            default => 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary',
        };
        $amount = $stats['total_amount'];
        $amountShort = $amount >= 1_000_000 ? number_format($amount / 1_000_000, 2) . 'M' : ($amount >= 1_000 ? number_format($amount / 1_000, 1) . 'K' : number_format($amount, 0));
    @endphp

    <div class="space-y-6">
        <header class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-primary dark:text-dark-primary">Grants</h2>
                <p class="mt-0.5 text-sm text-secondary dark:text-dark-secondary">Funding applications and submission readiness.</p>
            </div>
            <a href="{{ route('supervisor.grants.create') }}" class="press inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-accent text-white text-sm font-semibold shadow-sm hover:bg-amber-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="M12 5v14m7-7H5"/></svg>
                New
            </a>
        </header>

        {{-- Summary strip --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
            @foreach([
                ['label' => 'Total', 'value' => $stats['total']],
                ['label' => 'In pipeline', 'value' => $stats['open']],
                ['label' => 'Submitted', 'value' => $stats['submitted']],
                ['label' => 'Total requested', 'value' => 'RM ' . $amountShort, 'title' => 'RM ' . number_format($amount, 2)],
            ] as $i => $stat)
                <div class="px-5 py-4 border-border dark:border-dark-border {{ $i % 2 === 1 ? 'border-l' : '' }} {{ $i >= 2 ? 'border-t lg:border-t-0' : '' }} {{ $i === 2 ? 'lg:border-l' : '' }}" @isset($stat['title']) title="{{ $stat['title'] }}" @endisset>
                    <p class="text-xs text-secondary dark:text-dark-secondary">{{ $stat['label'] }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-primary dark:text-dark-primary">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Toolbar --}}
        <div class="space-y-3">
            <form method="GET" action="{{ route('supervisor.grants.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
                @foreach(request()->only(['stage', 'scope']) as $key => $value)
                    @if($value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                @endforeach
                <label class="search-field flex-1 min-w-0">
                    <span class="sr-only">Search grants</span>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search proposal, grant name or type" enterkeyhint="search">
                </label>
                <div class="seg shrink-0 self-start" role="tablist" aria-label="Scope">
                    @foreach(['' => 'All', 'national' => 'National', 'international' => 'International'] as $value => $label)
                        <a href="{{ $filterUrl(['scope' => $value]) }}" role="tab" aria-selected="{{ (string) request('scope', '') === $value ? 'true' : 'false' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </form>
            <div class="flex items-center gap-2 overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0 pb-1" role="tablist" aria-label="Stage">
                <a href="{{ $filterUrl(['stage' => null]) }}" class="chip press {{ request('stage') ? '' : 'is-active' }}" role="tab" aria-selected="{{ request('stage') ? 'false' : 'true' }}">All stages</a>
                @foreach($stages as $value => $label)
                    <a href="{{ $filterUrl(['stage' => $value]) }}" class="chip press {{ request('stage') === $value ? 'is-active' : '' }}" role="tab" aria-selected="{{ request('stage') === $value ? 'true' : 'false' }}">{{ $label }}</a>
                @endforeach
                @if(request()->anyFilled(['search', 'stage', 'scope']))
                    <a href="{{ route('supervisor.grants.index') }}" class="shrink-0 px-2 text-[13px] font-medium text-accent hover:text-amber-700">Clear</a>
                @endif
            </div>
        </div>

        @if($grants->isEmpty())
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-6 py-16 text-center">
                @if(request()->anyFilled(['search', 'stage', 'scope']))
                    <p class="text-sm font-medium text-primary dark:text-dark-primary">No matching grants</p>
                    <p class="mt-1 text-xs text-secondary dark:text-dark-secondary">Try a different search or filter.</p>
                @else
                    <p class="text-sm font-medium text-primary dark:text-dark-primary">No grants yet</p>
                    <p class="mt-1 text-xs text-secondary dark:text-dark-secondary max-w-xs mx-auto">Add a grant to track its stages, dates and submission checklist.</p>
                    <a href="{{ route('supervisor.grants.create') }}" class="press mt-5 inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-accent text-white text-sm font-semibold hover:bg-amber-700">New Grant</a>
                @endif
            </div>
        @else
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                @foreach($grants as $grant)
                    @php
                        $daysLeft = $grant->deadline ? (int) now()->startOfDay()->diffInDays($grant->deadline->copy()->startOfDay(), false) : null;
                        $completion = (int) $grant->checklist_completion;
                    @endphp
                    <a href="{{ route('supervisor.grants.show', $grant) }}" class="group flex items-center gap-4 px-4 sm:px-5 py-4 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start gap-2">
                                <p class="flex-1 min-w-0 text-sm font-medium text-primary dark:text-dark-primary line-clamp-2">{{ $grant->proposal_title }}</p>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $stageTone($grant->stage) }}">{{ $stages[$grant->stage] ?? Str::headline($grant->stage) }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-secondary dark:text-dark-secondary truncate">{{ $grant->grant_name }} · {{ $grant->grant_type }} · {{ ucfirst($grant->scope) }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-secondary dark:text-dark-secondary">
                                <span class="tabular-nums font-medium text-primary dark:text-dark-primary">{{ $grant->formatted_amount }}</span>
                                <span class="tabular-nums {{ $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 14 ? 'text-warning font-medium' : '' }}">
                                    @if($grant->deadline)
                                        Deadline {{ $grant->deadline->format('j M Y') }}
                                        @if($daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 30) · {{ $daysLeft === 0 ? 'today' : $daysLeft . 'd left' }} @endif
                                    @else
                                        No deadline
                                    @endif
                                </span>
                                @if($grant->rejection_count > 0)
                                    <span class="tabular-nums">{{ $grant->rejection_count }}× rejected</span>
                                @endif
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-14 h-1 rounded-full bg-border-light dark:bg-dark-border overflow-hidden"><span class="block h-full rounded-full {{ $completion === 100 ? 'bg-success' : 'bg-accent' }}" style="width: {{ $completion }}%"></span></span>
                                    <span class="tabular-nums">{{ $completion }}% ready</span>
                                </span>
                            </div>
                        </div>
                        <svg class="w-4 h-4 shrink-0 text-tertiary/70 group-hover:text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @endforeach
            </div>

            @if($grants->hasPages())
                <div>{{ $grants->withQueryString()->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
