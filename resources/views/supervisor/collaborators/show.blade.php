<x-layouts.app :title="$collaborator->name">
    <x-slot:header>Collaborator Detail</x-slot:header>

    <div class="space-y-8">
        <x-page-header :title="$collaborator->name" :subtitle="collect([$collaborator->position_title, $collaborator->institution_name])->filter()->implode(' · ')" :back="route('supervisor.collaborators.index')" back-label="Collaborators">
            <a href="{{ route('supervisor.collaborators.edit', $collaborator) }}" class="btn btn-secondary">Edit</a>
            @if($collaborator->phone_number)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $collaborator->phone_number) }}" class="btn btn-secondary">Call</a>
            @endif
            <a href="mailto:{{ $collaborator->working_email }}" class="btn btn-primary">Email</a>
        </x-page-header>

        <div class="grid items-start gap-x-6 gap-y-8 lg:grid-cols-2">
            <div class="space-y-8">
                <section>
                    <h2 class="section-label">Contact</h2>
                    <dl class="panel rows text-sm">
                        <div class="px-4 sm:px-5 py-3">
                            <dt class="text-xs text-secondary dark:text-dark-secondary">Working email</dt>
                            <dd class="mt-0.5"><a href="mailto:{{ $collaborator->working_email }}" class="text-accent hover:text-amber-700 break-all">{{ $collaborator->working_email }}</a></dd>
                        </div>
                        <div class="px-4 sm:px-5 py-3">
                            <dt class="text-xs text-secondary dark:text-dark-secondary">Phone</dt>
                            <dd class="mt-0.5 text-primary dark:text-dark-primary tabular-nums">{{ $collaborator->phone_number ?: '—' }}</dd>
                        </div>
                    </dl>
                </section>

                <section>
                    <h2 class="section-label">Affiliation</h2>
                    <dl class="panel rows text-sm">
                        @foreach([
                            'Category' => $collaborator->category_label,
                            'Organization' => $collaborator->institution_name,
                            'Faculty' => $collaborator->faculty,
                            'Department' => $collaborator->department,
                            'Country' => $collaborator->country,
                        ] as $label => $value)
                            <div class="flex items-center justify-between gap-4 px-4 sm:px-5 py-3">
                                <dt class="text-secondary dark:text-dark-secondary shrink-0">{{ $label }}</dt>
                                <dd class="text-right {{ $value ? 'text-primary dark:text-dark-primary' : 'text-tertiary' }}">{{ $value ?: '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            </div>

            <div class="space-y-8">
                <section>
                    <h2 class="section-label">Research</h2>
                    <dl class="panel rows text-sm">
                        <div class="px-4 sm:px-5 py-3">
                            <dt class="text-xs text-secondary dark:text-dark-secondary">Expertise</dt>
                            <dd class="mt-0.5 {{ $collaborator->expertise_area ? 'text-primary dark:text-dark-primary' : 'text-tertiary' }}">{{ $collaborator->expertise_area ?: '—' }}</dd>
                        </div>
                        <div class="px-4 sm:px-5 py-3">
                            <dt class="text-xs text-secondary dark:text-dark-secondary">Field</dt>
                            <dd class="mt-0.5 {{ $collaborator->research_field ? 'text-primary dark:text-dark-primary' : 'text-tertiary' }}">{{ $collaborator->research_field ?: '—' }}</dd>
                        </div>
                    </dl>
                </section>

                <section>
                    <h2 class="section-label">Suitable for</h2>
                    <ul class="panel rows text-sm">
                        @foreach([
                            'Grant collaborator' => $collaborator->suitable_for_grant,
                            'Paper co-researcher' => $collaborator->suitable_for_publication,
                            'Suggested reviewer' => $collaborator->suggested_reviewer,
                        ] as $label => $on)
                            <li class="flex items-center justify-between gap-4 px-4 sm:px-5 py-3">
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
                <h2 class="section-label">Notes</h2>
                <div class="panel px-4 sm:px-5 py-3.5">
                    <p class="whitespace-pre-line text-sm leading-relaxed text-primary dark:text-dark-primary">{{ $collaborator->notes }}</p>
                </div>
            </section>
        @endif

        <form method="POST" action="{{ route('supervisor.collaborators.destroy', $collaborator) }}" onsubmit="return confirm('Delete this contact? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger -ml-4">Delete Contact</button>
        </form>
    </div>
</x-layouts.app>
