<div
    x-data="{
        journalIndex: @js(old('journal_index', $publication->journal_index) ?? ''),
        quartile: @js(old('quartile', $publication->quartile) ?? ''),
        authors: @js(
            collect(old('authors', $publication->authors?->map(fn($a) => [
                'name'        => $a->name,
                'email'       => $a->email,
                'department'  => $a->department,
                'institution' => $a->institution,
            ])->all()) ?? [])
                ->values()
                ->all()
        ),
        addAuthor() {
            this.authors.push({ name: '', email: '', department: '', institution: '' });
        },
        removeAuthor(index) {
            this.authors.splice(index, 1);
        },
        rejections: @js(
            collect(range(1, 3))
                ->filter(fn($r) => old("rejected_{$r}_date") || optional($publication->{"rejected_{$r}_date"})->format('Y-m-d') || old("rejected_{$r}_reviewer_input") || $publication->{"rejected_{$r}_reviewer_input"})
                ->values()
                ->map(fn($r) => (int) $r)
                ->all()
        ),
        get maxRounds() { return 3; },
        get canAdd() { return this.rejections.length < this.maxRounds; },
        addRound() {
            if (!this.canAdd) return;
            const next = [1, 2, 3].find(r => !this.rejections.includes(r));
            this.rejections.push(next);
            this.rejections.sort();
        },
        removeRound(round) {
            this.rejections = this.rejections.filter(r => r !== round);
        },
    }"
    class="grid gap-8 lg:gap-6 lg:grid-cols-3"
>
    @php $err = fn ($field) => $errors->first($field); @endphp

    <div class="space-y-8 lg:col-span-2">
        {{-- Paper --}}
        <section>
            <h3 class="section-label">Paper</h3>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 space-y-4">
                <div>
                    <label for="title" class="field-label">Title <span class="text-danger">*</span></label>
                    <textarea name="title" id="title" rows="2" required maxlength="500" placeholder="Full manuscript title"
                              class="field resize-none !text-base font-medium">{{ old('title', $publication->title) }}</textarea>
                    @if($err('title'))<p class="mt-1 text-xs text-danger">{{ $err('title') }}</p>@endif
                </div>
                <div>
                    <label for="journal" class="field-label">Journal <span class="text-danger">*</span></label>
                    <input type="text" name="journal" id="journal" required value="{{ old('journal', $publication->journal) }}" placeholder="e.g. Applied Thermal Engineering" class="field">
                    @if($err('journal'))<p class="mt-1 text-xs text-danger">{{ $err('journal') }}</p>@endif
                </div>
            </div>
        </section>

        {{-- Indexing --}}
        <section>
            <h3 class="section-label">Indexing</h3>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 space-y-4">
                <div>
                    <span class="field-label">Journal index <span class="text-danger">*</span></span>
                    <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Journal index">
                        @foreach($journalIndexes as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="journal_index" value="{{ $value }}" x-model="journalIndex" class="peer sr-only" required>
                                <span class="chip press peer-checked:!bg-primary peer-checked:!text-white dark:peer-checked:!bg-dark-primary dark:peer-checked:!text-dark-bg peer-focus-visible:ring-2 peer-focus-visible:ring-accent/40">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if($err('journal_index'))<p class="mt-1 text-xs text-danger">{{ $err('journal_index') }}</p>@endif
                </div>
                <div x-show="journalIndex === 'others'" x-transition.opacity x-cloak>
                    <label for="journal_index_other" class="field-label">Index name <span class="text-danger">*</span></label>
                    <input type="text" name="journal_index_other" id="journal_index_other" value="{{ old('journal_index_other', $publication->journal_index_other) }}" placeholder="e.g. MyCite, ERA" :required="journalIndex === 'others'" class="field">
                    @if($err('journal_index_other'))<p class="mt-1 text-xs text-danger">{{ $err('journal_index_other') }}</p>@endif
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <span class="field-label">Quartile</span>
                        <input type="hidden" name="quartile" :value="quartile">
                        <div class="seg w-full" role="radiogroup" aria-label="Quartile">
                            <button type="button" class="flex-1" role="radio" @click="quartile = ''" :aria-selected="quartile === ''" :aria-checked="quartile === ''">None</button>
                            @foreach($quartiles as $value => $label)
                                <button type="button" class="flex-1" role="radio" @click="quartile = '{{ $value }}'" :aria-selected="quartile === '{{ $value }}'" :aria-checked="quartile === '{{ $value }}'">{{ $label }}</button>
                            @endforeach
                        </div>
                        @if($err('quartile'))<p class="mt-1 text-xs text-danger">{{ $err('quartile') }}</p>@endif
                    </div>
                    <div>
                        <label for="impact_factor" class="field-label">Impact factor</label>
                        <input type="number" name="impact_factor" id="impact_factor" step="0.001" min="0" inputmode="decimal" value="{{ old('impact_factor', $publication->impact_factor) }}" placeholder="e.g. 6.465" class="field tabular-nums">
                        @if($err('impact_factor'))<p class="mt-1 text-xs text-danger">{{ $err('impact_factor') }}</p>@endif
                    </div>
                </div>
            </div>
        </section>

        {{-- Authors --}}
        <section>
            <div class="flex items-center justify-between">
                <h3 class="section-label">Authors</h3>
                <span class="mb-2 px-1 text-[11px] font-medium tabular-nums text-tertiary" x-text="authors.length"></span>
            </div>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                <ul class="divide-y divide-border-light dark:divide-dark-border">
                    <template x-for="(author, index) in authors" :key="index">
                        <li class="px-4 sm:px-5 py-4">
                            <div class="flex items-center gap-3 mb-3">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-surface dark:bg-dark-surface text-[11px] font-semibold tabular-nums text-secondary dark:text-dark-secondary" x-text="index + 1"></span>
                                <input type="text" :name="`authors[${index}][name]`" x-model="author.name" placeholder="Full name" required
                                       class="flex-1 min-w-0 bg-transparent border-0 p-0 text-sm font-medium text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0">
                                <button type="button" @click="removeAuthor(index)" class="press p-1 rounded-full text-tertiary/70 hover:text-danger" aria-label="Remove author">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <div class="grid gap-2 sm:grid-cols-3 pl-9">
                                <input type="email" :name="`authors[${index}][email]`" x-model="author.email" placeholder="Email" aria-label="Email" class="field !py-2 !text-[13px]">
                                <input type="text" :name="`authors[${index}][department]`" x-model="author.department" placeholder="Department" aria-label="Department" class="field !py-2 !text-[13px]">
                                <input type="text" :name="`authors[${index}][institution]`" x-model="author.institution" placeholder="Institution" aria-label="Institution" class="field !py-2 !text-[13px]">
                            </div>
                        </li>
                    </template>
                </ul>
                <button type="button" @click="addAuthor()" class="w-full flex items-center gap-2 px-4 sm:px-5 py-3 text-sm font-medium text-accent hover:bg-surface dark:hover:bg-dark-surface transition-colors" :class="authors.length ? 'border-t border-border-light dark:border-dark-border' : ''">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5"/></svg>
                    Add author
                </button>
            </div>
            <p class="section-note">Co-authors whose email matches a ResearchFlow account will see this publication in their list.</p>
        </section>

        {{-- Rejections --}}
        <section>
            <div class="flex items-center justify-between">
                <h3 class="section-label">Rejection history</h3>
                <span class="mb-2 px-1 text-[11px] font-medium tabular-nums text-tertiary" x-text="`${rejections.length} of 3`"></span>
            </div>
            <div class="space-y-3">
                @for($round = 1; $round <= 3; $round++)
                <fieldset
                    x-show="rejections.includes({{ $round }})"
                    :disabled="!rejections.includes({{ $round }})"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden"
                >
                    <div class="flex items-center gap-3 px-4 sm:px-5 py-3 border-b border-border-light dark:border-dark-border">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-danger/10 text-danger text-[11px] font-semibold">{{ $round }}</span>
                        <span class="flex-1 text-sm font-medium text-primary dark:text-dark-primary">Round {{ $round }}</span>
                        <input type="date" name="rejected_{{ $round }}_date" aria-label="Round {{ $round }} rejection date"
                               value="{{ old('rejected_' . $round . '_date', optional($publication->{'rejected_' . $round . '_date'})->format('Y-m-d')) }}"
                               class="rounded-lg bg-surface dark:bg-dark-surface border-0 px-3 py-1.5 text-sm tabular-nums text-primary dark:text-dark-primary focus:outline-none focus:ring-2 focus:ring-accent/30">
                        <button type="button" @click="removeRound({{ $round }})" class="press p-1 rounded-full text-tertiary/70 hover:text-danger" aria-label="Remove round {{ $round }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <textarea name="rejected_{{ $round }}_reviewer_input" rows="4" aria-label="Round {{ $round }} reviewer feedback" placeholder="Paste reviewer comments or notes…"
                              class="block w-full bg-transparent border-0 px-4 sm:px-5 py-3 text-sm leading-relaxed text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0 resize-y">{{ old('rejected_' . $round . '_reviewer_input', $publication->{'rejected_' . $round . '_reviewer_input'}) }}</textarea>
                    @if($err('rejected_' . $round . '_date'))<p class="px-5 pb-3 text-xs text-danger">{{ $err('rejected_' . $round . '_date') }}</p>@endif
                </fieldset>
                @endfor

                <button type="button" x-show="canAdd" @click="addRound()"
                        class="w-full flex items-center gap-2 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-4 sm:px-5 py-3 text-sm font-medium text-accent hover:bg-surface dark:hover:bg-dark-surface transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5"/></svg>
                    Add rejection round
                </button>
            </div>
        </section>
    </div>

    {{-- Status --}}
    <aside class="space-y-8">
        <section class="lg:sticky lg:top-24">
            <h3 class="section-label">Status</h3>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                <div class="p-4" role="radiogroup" aria-label="Stage">
                    <div class="flex flex-wrap gap-2">
                        @foreach($stages as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="stage" value="{{ $value }}" class="peer sr-only" @checked(old('stage', $publication->stage ?: 'draft') === $value) required>
                                <span class="chip press peer-checked:!bg-primary peer-checked:!text-white dark:peer-checked:!bg-dark-primary dark:peer-checked:!text-dark-bg peer-focus-visible:ring-2 peer-focus-visible:ring-accent/40">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if($err('stage'))<p class="mt-2 text-xs text-danger">{{ $err('stage') }}</p>@endif
                </div>
                <label for="submission_date" class="flex items-center justify-between gap-4 px-4 py-3 border-t border-border-light dark:border-dark-border">
                    <span class="text-sm text-primary dark:text-dark-primary">Submitted on</span>
                    <input type="date" name="submission_date" id="submission_date" value="{{ old('submission_date', optional($publication->submission_date)->format('Y-m-d')) }}"
                           class="rounded-lg bg-surface dark:bg-dark-surface border-0 px-3 py-1.5 text-sm tabular-nums text-primary dark:text-dark-primary focus:outline-none focus:ring-2 focus:ring-accent/30">
                </label>
                @if($err('submission_date'))<p class="px-4 pb-3 text-xs text-danger">{{ $err('submission_date') }}</p>@endif
            </div>
        </section>
    </aside>
</div>

<div class="action-bar flex justify-end">
    <div class="glass inline-flex items-center gap-1 rounded-full border border-border/70 dark:border-dark-border/70 shadow-lg shadow-black/5 p-1.5">
        <a href="{{ route('supervisor.publications.index') }}" class="press px-4 py-2 rounded-full text-sm font-medium text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary">Cancel</a>
        <button type="submit" class="press px-5 py-2 rounded-full bg-accent text-white text-sm font-semibold shadow-sm hover:bg-amber-700">{{ $submitLabel }}</button>
    </div>
</div>
