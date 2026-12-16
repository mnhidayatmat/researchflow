<x-layouts.app :title="$grant->grant_name">
    <x-slot:header>Grant Detail</x-slot:header>

    @php
        $stageLabel = \App\Models\Grant::STAGES[$grant->stage] ?? Str::headline($grant->stage);
        $completion = (int) $grant->checklist_completion;
        $doneCount = $grant->checklistItems->where('is_completed', true)->count();
        $daysLeft = $grant->deadline ? (int) now()->startOfDay()->diffInDays($grant->deadline->copy()->startOfDay(), false) : null;
    @endphp

    <div class="space-y-8">
        <x-page-header :title="$grant->proposal_title" :subtitle="$grant->grant_name . ' · ' . $grant->grant_type" :back="route('supervisor.grants.index')" back-label="Grants">
            <a href="{{ route('supervisor.grants.edit', $grant) }}" class="btn btn-secondary">Edit</a>
        </x-page-header>

        <x-stat-strip :items="[
            ['label' => 'Stage', 'value' => $stageLabel],
            ['label' => 'Amount', 'value' => $grant->formatted_amount],
            ['label' => $daysLeft !== null && $daysLeft >= 0 ? 'Deadline · ' . ($daysLeft === 0 ? 'today' : $daysLeft . ' ' . Str::plural('day', $daysLeft) . ' left') : 'Deadline', 'value' => $grant->deadline?->format('j M Y') ?? 'TBA'],
            ['label' => 'Readiness', 'value' => $completion . '%'],
        ]" />

        <div class="grid items-start gap-x-6 gap-y-8 lg:grid-cols-3">
            <div class="space-y-8 lg:col-span-2">
                <section>
                    <h2 class="section-label">Details</h2>
                    <dl class="panel rows text-sm">
                        @foreach([
                            'Scope' => ucfirst($grant->scope),
                            'Duration' => $grant->duration ?: 'TBA',
                            'Submission date' => $grant->submission_date?->format('j M Y') ?? 'TBA',
                            'Announcement date' => $grant->announcement_date?->format('j M Y') ?? 'TBA',
                            'Times rejected' => $grant->rejection_count,
                        ] as $label => $value)
                            <div class="flex items-center justify-between gap-4 px-4 sm:px-5 py-3">
                                <dt class="text-secondary dark:text-dark-secondary">{{ $label }}</dt>
                                <dd class="text-primary dark:text-dark-primary text-right tabular-nums">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                @if($grant->notes)
                    <section>
                        <h2 class="section-label">Notes</h2>
                        <div class="panel px-4 sm:px-5 py-3.5">
                            <p class="whitespace-pre-line text-sm leading-relaxed text-primary dark:text-dark-primary">{{ $grant->notes }}</p>
                        </div>
                    </section>
                @endif

                <section>
                    <div class="flex items-baseline justify-between">
                        <h2 class="section-label">Documents</h2>
                        <a href="{{ route('supervisor.grants.edit', $grant) }}#documents" class="link">Upload</a>
                    </div>
                    <div class="panel rows">
                        @forelse($grant->documents as $doc)
                            <div class="flex items-center gap-3 px-4 sm:px-5 py-3">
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
                            <p class="px-4 sm:px-5 py-4 text-sm text-secondary dark:text-dark-secondary">No documents yet.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="space-y-8">
                <section>
                    <div class="flex items-baseline justify-between">
                        <h2 class="section-label">Checklist</h2>
                        <span class="text-[13px] tabular-nums text-secondary dark:text-dark-secondary">{{ $doneCount }} of {{ $grant->checklistItems->count() }}</span>
                    </div>
                    <div class="panel">
                        <ul class="rows [--inset:52px]">
                            @forelse($grant->checklistItems as $item)
                                <li class="flex items-start gap-3 px-4 sm:px-5 py-3">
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
                                <li class="px-4 sm:px-5 py-4 text-sm text-secondary dark:text-dark-secondary">No checklist items.</li>
                            @endforelse
                        </ul>
                    </div>
                </section>

                <section>
                    <form method="POST" action="{{ route('supervisor.grants.destroy', $grant) }}" onsubmit="return confirm('Delete this grant record? This cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger w-full">Delete Grant</button>
                    </form>
                </section>
            </div>
        </div>
    </div>
</x-layouts.app>
