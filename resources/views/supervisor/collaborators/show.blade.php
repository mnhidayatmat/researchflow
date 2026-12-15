<x-layouts.app :title="$collaborator->name">
    <x-slot:header>Collaborator Detail</x-slot:header>

    <div class="space-y-8 max-w-4xl">
        <div>
            <div class="flex items-center justify-between mb-4">
                <a href="{{ route('supervisor.collaborators.index') }}" class="inline-flex items-center gap-1 -ml-1 text-[13px] font-medium text-accent hover:text-amber-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    Collaborators
                </a>
                <a href="{{ route('supervisor.collaborators.edit', $collaborator) }}" class="press px-4 py-1.5 rounded-full bg-surface dark:bg-dark-surface border border-border dark:border-dark-border text-[13px] font-semibold text-primary dark:text-dark-primary hover:bg-border-light">Edit</a>
            </div>

            {{-- Contact card header --}}
            <header class="flex flex-col items-center text-center">
                <x-avatar :name="$collaborator->name" size="2xl" />
                <h2 class="mt-3 text-xl sm:text-2xl font-semibold text-primary dark:text-dark-primary">{{ $collaborator->name }}</h2>
                <p class="mt-0.5 text-sm text-secondary dark:text-dark-secondary">{{ collect([$collaborator->position_title, $collaborator->institution_name])->filter()->implode(' · ') }}</p>

                <div class="mt-5 flex items-center gap-3">
                    <a href="mailto:{{ $collaborator->working_email }}" class="press flex flex-col items-center gap-1 w-20 py-2.5 rounded-xl bg-card dark:bg-dark-card border border-border dark:border-dark-border text-accent hover:bg-surface dark:hover:bg-dark-surface">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span class="text-[11px] font-medium">Email</span>
                    </a>
                    @if($collaborator->phone_number)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $collaborator->phone_number) }}" class="press flex flex-col items-center gap-1 w-20 py-2.5 rounded-xl bg-card dark:bg-dark-card border border-border dark:border-dark-border text-accent hover:bg-surface dark:hover:bg-dark-surface">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span class="text-[11px] font-medium">Call</span>
                        </a>
                    @endif
                </div>
            </header>
        </div>

        <div class="grid gap-8 lg:gap-6 lg:grid-cols-2">
            <div class="space-y-8">
                <section>
                    <h3 class="section-label">Contact</h3>
                    <dl class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border text-sm">
                        <div class="px-4 py-3">
                            <dt class="text-xs text-secondary dark:text-dark-secondary">Working email</dt>
                            <dd class="mt-0.5"><a href="mailto:{{ $collaborator->working_email }}" class="text-accent hover:text-amber-700 break-all">{{ $collaborator->working_email }}</a></dd>
                        </div>
                        <div class="px-4 py-3">
                            <dt class="text-xs text-secondary dark:text-dark-secondary">Phone</dt>
                            <dd class="mt-0.5 text-primary dark:text-dark-primary tabular-nums">{{ $collaborator->phone_number ?: '—' }}</dd>
                        </div>
                    </dl>
                </section>

                <section>
                    <h3 class="section-label">Affiliation</h3>
                    <dl class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border text-sm">
                        @foreach([
                            'Category' => $collaborator->category_label,
                            'Organization' => $collaborator->institution_name,
                            'Faculty' => $collaborator->faculty,
                            'Department' => $collaborator->department,
                            'Country' => $collaborator->country,
                        ] as $label => $value)
                            <div class="flex items-center justify-between gap-4 px-4 py-3">
                                <dt class="text-secondary dark:text-dark-secondary shrink-0">{{ $label }}</dt>
                                <dd class="text-right {{ $value ? 'text-primary dark:text-dark-primary' : 'text-tertiary' }}">{{ $value ?: '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            </div>

            <div class="space-y-8">
                <section>
                    <h3 class="section-label">Research</h3>
                    <dl class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border text-sm">
                        <div class="px-4 py-3">
                            <dt class="text-xs text-secondary dark:text-dark-secondary">Expertise</dt>
                            <dd class="mt-0.5 {{ $collaborator->expertise_area ? 'text-primary dark:text-dark-primary' : 'text-tertiary' }}">{{ $collaborator->expertise_area ?: '—' }}</dd>
                        </div>
                        <div class="px-4 py-3">
                            <dt class="text-xs text-secondary dark:text-dark-secondary">Field</dt>
                            <dd class="mt-0.5 {{ $collaborator->research_field ? 'text-primary dark:text-dark-primary' : 'text-tertiary' }}">{{ $collaborator->research_field ?: '—' }}</dd>
                        </div>
                    </dl>
                </section>

                <section>
                    <h3 class="section-label">Suitable for</h3>
                    <ul class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border text-sm">
                        @foreach([
                            'Grant collaborator' => $collaborator->suitable_for_grant,
                            'Paper co-researcher' => $collaborator->suitable_for_publication,
                            'Suggested reviewer' => $collaborator->suggested_reviewer,
                        ] as $label => $on)
                            <li class="flex items-center justify-between gap-4 px-4 py-3">
                                <span class="text-primary dark:text-dark-primary">{{ $label }}</span>
                                @if($on)
                                    <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-label="Yes"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="M5 13l4 4L19 7"/></svg>
                                @else
                                    <span class="text-tertiary" aria-label="No">—</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>
        </div>

        @if($collaborator->notes)
            <section>
                <h3 class="section-label">Notes</h3>
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-4 py-3.5">
                    <p class="whitespace-pre-line text-sm leading-relaxed text-primary dark:text-dark-primary">{{ $collaborator->notes }}</p>
                </div>
            </section>
        @endif

        <form method="POST" action="{{ route('supervisor.collaborators.destroy', $collaborator) }}" onsubmit="return confirm('Delete this contact? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <button type="submit" class="w-full bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-4 py-3 text-sm font-medium text-danger hover:bg-danger/5 transition-colors">Delete Contact</button>
        </form>
    </div>
</x-layouts.app>
