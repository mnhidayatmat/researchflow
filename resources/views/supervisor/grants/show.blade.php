<x-layouts.app :title="$grant->grant_name">
    <x-slot:header>Grant Detail</x-slot:header>

    @php
        $stageLabel = \App\Models\Grant::STAGES[$grant->stage] ?? Str::headline($grant->stage);
        $stageTone = match ($grant->stage) {
            'awarded' => 'bg-success/10 text-success',
            'rejected' => 'bg-danger/10 text-danger',
            'submitted', 'under_review' => 'bg-info/10 text-info',
            'preparing' => 'bg-accent/10 text-accent',
            default => 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary',
        };
        $completion = (int) $grant->checklist_completion;
        $doneCount = $grant->checklistItems->where('is_completed', true)->count();
        $daysLeft = $grant->deadline ? (int) now()->startOfDay()->diffInDays($grant->deadline->copy()->startOfDay(), false) : null;
    @endphp

    <div class="space-y-8">
        <div>
            <div class="flex items-center justify-between mb-4">
                <a href="{{ route('supervisor.grants.index') }}" class="inline-flex items-center gap-1 -ml-1 text-[13px] font-medium text-accent hover:text-amber-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    Grants
                </a>
                <a href="{{ route('supervisor.grants.edit', $grant) }}" class="press px-4 py-1.5 rounded-full bg-surface dark:bg-dark-surface border border-border dark:border-dark-border text-[13px] font-semibold text-primary dark:text-dark-primary hover:bg-border-light">Edit</a>
            </div>

            <header>
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $stageTone }}">{{ $stageLabel }}</span>
                <h2 class="mt-2 text-xl sm:text-2xl font-semibold text-primary dark:text-dark-primary leading-tight">{{ $grant->proposal_title }}</h2>
                <p class="mt-1 text-sm text-secondary dark:text-dark-secondary">{{ $grant->grant_name }} · {{ $grant->grant_type }}</p>
            </header>
        </div>

        {{-- Key figures --}}
        <div class="grid grid-cols-3 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-x divide-border-light dark:divide-dark-border">
            <div class="px-4 sm:px-5 py-4">
                <p class="text-xs text-secondary dark:text-dark-secondary">Amount</p>
                <p class="mt-1 text-base sm:text-xl font-semibold tabular-nums text-primary dark:text-dark-primary truncate">{{ $grant->formatted_amount }}</p>
            </div>
            <div class="px-4 sm:px-5 py-4">
                <p class="text-xs text-secondary dark:text-dark-secondary">Deadline</p>
                <p class="mt-1 text-base sm:text-xl font-semibold tabular-nums text-primary dark:text-dark-primary">{{ $grant->deadline?->format('j M Y') ?? 'TBA' }}</p>
                @if($daysLeft !== null && $daysLeft >= 0)
                    <p class="text-[11px] tabular-nums {{ $daysLeft <= 14 ? 'text-warning font-medium' : 'text-tertiary' }}">{{ $daysLeft === 0 ? 'Today' : $daysLeft . ' days left' }}</p>
                @endif
            </div>
            <div class="px-4 sm:px-5 py-4">
                <p class="text-xs text-secondary dark:text-dark-secondary">Readiness</p>
                <p class="mt-1 text-base sm:text-xl font-semibold tabular-nums {{ $completion === 100 ? 'text-success' : 'text-primary dark:text-dark-primary' }}">{{ $completion }}%</p>
            </div>
        </div>

        <div class="grid gap-8 lg:gap-6 lg:grid-cols-3">
            <div class="space-y-8 lg:col-span-2">
                <section>
                    <h3 class="section-label">Details</h3>
                    <dl class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border text-sm">
                        @foreach([
                            'Scope' => ucfirst($grant->scope),
                            'Duration' => $grant->duration ?: 'TBA',
                            'Submission date' => $grant->submission_date?->format('j M Y') ?? 'TBA',
                            'Announcement date' => $grant->announcement_date?->format('j M Y') ?? 'TBA',
                            'Times rejected' => $grant->rejection_count,
                        ] as $label => $value)
                            <div class="flex items-center justify-between gap-4 px-4 py-3">
                                <dt class="text-secondary dark:text-dark-secondary">{{ $label }}</dt>
                                <dd class="text-primary dark:text-dark-primary text-right tabular-nums">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                @if($grant->notes)
                    <section>
                        <h3 class="section-label">Notes</h3>
                        <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-4 py-3.5">
                            <p class="whitespace-pre-line text-sm leading-relaxed text-primary dark:text-dark-primary">{{ $grant->notes }}</p>
                        </div>
                    </section>
                @endif

                <section>
                    <div class="flex items-center justify-between">
                        <h3 class="section-label">Documents</h3>
                        <a href="{{ route('supervisor.grants.edit', $grant) }}#documents" class="mb-2 px-1 text-[13px] font-medium text-accent hover:text-amber-700">Upload</a>
                    </div>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                        @forelse($grant->documents as $doc)
                            <div class="flex items-center gap-3 px-4 py-3">
                                <span class="w-9 h-9 rounded-[10px] bg-accent/10 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $doc->original_name }}</p>
                                    <p class="text-xs text-tertiary tabular-nums">{{ $doc->formatted_size }} · {{ $doc->created_at->format('j M Y') }}</p>
                                </div>
                                <a href="{{ route('supervisor.grants.documents.download', [$grant, $doc]) }}" class="press p-2 rounded-full text-accent hover:bg-accent/10" title="Download" aria-label="Download {{ $doc->original_name }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                </a>
                                <form method="POST" action="{{ route('supervisor.grants.documents.destroy', [$grant, $doc]) }}" onsubmit="return confirm('Delete “{{ addslashes($doc->original_name) }}”? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="press p-2 rounded-full text-tertiary hover:text-danger hover:bg-danger/10" title="Delete" aria-label="Delete {{ $doc->original_name }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        @empty
                            <p class="px-4 py-4 text-sm text-secondary dark:text-dark-secondary">No documents yet.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="space-y-8">
                <section>
                    <div class="flex items-center justify-between">
                        <h3 class="section-label">Checklist</h3>
                        <span class="mb-2 px-1 text-[11px] font-medium tabular-nums text-tertiary">{{ $doneCount }} of {{ $grant->checklistItems->count() }}</span>
                    </div>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                        <div class="h-1 bg-border-light dark:bg-dark-border"><div class="h-full {{ $completion === 100 ? 'bg-success' : 'bg-accent' }}" style="width: {{ $completion }}%"></div></div>
                        <ul class="divide-y divide-border-light dark:divide-dark-border">
                            @forelse($grant->checklistItems as $item)
                                <li class="flex items-start gap-3 px-4 py-3">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $item->is_completed ? 'bg-success text-white' : 'border-[1.5px] border-tertiary/60' }}">
                                        @if($item->is_completed)
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                        @endif
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm {{ $item->is_completed ? 'text-secondary dark:text-dark-secondary' : 'text-primary dark:text-dark-primary' }}">{{ $item->title }}</p>
                                        @if($item->notes)
                                            <p class="mt-0.5 text-xs leading-5 text-tertiary">{{ $item->notes }}</p>
                                        @endif
                                    </div>
                                </li>
                            @empty
                                <li class="px-4 py-4 text-sm text-secondary dark:text-dark-secondary">No checklist items.</li>
                            @endforelse
                        </ul>
                    </div>
                </section>

                <section>
                    <form method="POST" action="{{ route('supervisor.grants.destroy', $grant) }}" onsubmit="return confirm('Delete this grant record? This cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-4 py-3 text-sm font-medium text-danger hover:bg-danger/5 transition-colors">Delete Grant</button>
                    </form>
                </section>
            </div>
        </div>
    </div>
</x-layouts.app>
