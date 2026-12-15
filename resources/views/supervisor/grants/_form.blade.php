@php
    $initialChecklistItems = old('checklist_items', $checklistItems ?? []);
    $err = fn ($field) => $errors->first($field);
@endphp

<div class="grid gap-8 lg:gap-6 lg:grid-cols-3">
    <div class="space-y-8 lg:col-span-2">
        {{-- Proposal --}}
        <section>
            <h3 class="section-label">Proposal</h3>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 space-y-4">
                <div>
                    <label for="proposal_title" class="field-label">Proposal title <span class="text-danger">*</span></label>
                    <textarea name="proposal_title" id="proposal_title" rows="2" required placeholder="e.g. Hybrid nanofluid cooling for high-density EV battery packs"
                              class="field resize-none !text-base font-medium">{{ old('proposal_title', $grant->proposal_title) }}</textarea>
                    @if($err('proposal_title'))<p class="mt-1 text-xs text-danger">{{ $err('proposal_title') }}</p>@endif
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="grant_name" class="field-label">Grant name <span class="text-danger">*</span></label>
                        <input type="text" name="grant_name" id="grant_name" required value="{{ old('grant_name', $grant->grant_name) }}" placeholder="e.g. FRGS" class="field">
                        @if($err('grant_name'))<p class="mt-1 text-xs text-danger">{{ $err('grant_name') }}</p>@endif
                    </div>
                    <div>
                        <label for="grant_type" class="field-label">Grant type <span class="text-danger">*</span></label>
                        <input type="text" name="grant_type" id="grant_type" required list="grant-type-suggestions" value="{{ old('grant_type', $grant->grant_type) }}" placeholder="Fundamental, Applied…" class="field">
                        <datalist id="grant-type-suggestions">
                            <option value="Fundamental"><option value="Applied"><option value="Industry"><option value="Matching"><option value="Contract Research">
                        </datalist>
                        @if($err('grant_type'))<p class="mt-1 text-xs text-danger">{{ $err('grant_type') }}</p>@endif
                    </div>
                </div>
            </div>
        </section>

        {{-- Funding --}}
        <section x-data="{ scope: @js(old('scope', $grant->scope ?: 'national')) }">
            <h3 class="section-label">Funding</h3>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 space-y-4">
                <div>
                    <span class="field-label">Scope</span>
                    <input type="hidden" name="scope" :value="scope">
                    <div class="seg w-full sm:w-auto" role="radiogroup" aria-label="Scope">
                        <button type="button" class="flex-1 sm:flex-none" role="radio" @click="scope = 'national'" :aria-selected="scope === 'national'" :aria-checked="scope === 'national'">National</button>
                        <button type="button" class="flex-1 sm:flex-none" role="radio" @click="scope = 'international'" :aria-selected="scope === 'international'" :aria-checked="scope === 'international'">International</button>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="amount" class="field-label">Amount</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-tertiary pointer-events-none">RM</span>
                            <input type="number" name="amount" id="amount" step="0.01" min="0" inputmode="decimal" value="{{ old('amount', $grant->amount) }}" placeholder="300,000" class="field !pl-11 tabular-nums">
                        </div>
                        @if($err('amount'))<p class="mt-1 text-xs text-danger">{{ $err('amount') }}</p>@endif
                    </div>
                    <div>
                        <label for="duration" class="field-label">Duration</label>
                        <input type="text" name="duration" id="duration" list="duration-suggestions" value="{{ old('duration', $grant->duration) }}" placeholder="36 months" class="field">
                        <datalist id="duration-suggestions">
                            <option value="12 months"><option value="24 months"><option value="36 months">
                        </datalist>
                    </div>
                </div>
            </div>
        </section>

        {{-- Stage --}}
        <section>
            <h3 class="section-label">Stage</h3>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5" role="radiogroup" aria-label="Stage">
                <div class="flex flex-wrap gap-2">
                    @foreach($stages as $value => $label)
                        <label class="cursor-pointer">
                            <input type="radio" name="stage" value="{{ $value }}" class="peer sr-only" @checked(old('stage', $grant->stage ?: 'draft') === $value) required>
                            <span class="chip press peer-checked:!bg-primary peer-checked:!text-white dark:peer-checked:!bg-dark-primary dark:peer-checked:!text-dark-bg peer-focus-visible:ring-2 peer-focus-visible:ring-accent/40">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @if($err('stage'))<p class="mt-2 text-xs text-danger">{{ $err('stage') }}</p>@endif
            </div>
        </section>

        {{-- Dates --}}
        <section>
            <h3 class="section-label">Dates</h3>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                @foreach([
                    'deadline' => 'Deadline',
                    'submission_date' => 'Submitted on',
                    'announcement_date' => 'Announcement',
                ] as $field => $label)
                    <label for="{{ $field }}" class="flex items-center justify-between gap-4 px-5 py-2.5">
                        <span class="text-sm text-primary dark:text-dark-primary">{{ $label }}</span>
                        <input type="date" name="{{ $field }}" id="{{ $field }}" value="{{ old($field, $grant->{$field}?->format('Y-m-d')) }}"
                               class="rounded-lg bg-surface dark:bg-dark-surface border-0 px-3 py-1.5 text-sm tabular-nums text-primary dark:text-dark-primary focus:outline-none focus:ring-2 focus:ring-accent/30">
                    </label>
                    @if($err($field))<p class="px-5 py-2 text-xs text-danger">{{ $err($field) }}</p>@endif
                @endforeach

                <div x-data="{ count: {{ (int) old('rejection_count', $grant->rejection_count ?? 0) }} }" class="flex items-center justify-between gap-4 px-5 py-2.5">
                    <div>
                        <span class="text-sm text-primary dark:text-dark-primary">Times rejected</span>
                        <p class="text-[11px] text-tertiary">Previous unsuccessful submissions (max 4)</p>
                    </div>
                    <input type="hidden" name="rejection_count" :value="count">
                    <div class="inline-flex items-center rounded-lg bg-surface dark:bg-dark-surface">
                        <button type="button" @click="count = Math.max(0, count - 1)" :disabled="count === 0" class="press w-9 h-8 flex items-center justify-center text-primary dark:text-dark-primary disabled:text-tertiary/50" aria-label="Decrease">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.25" d="M5 12h14"/></svg>
                        </button>
                        <span class="w-6 text-center text-sm font-semibold tabular-nums text-primary dark:text-dark-primary" x-text="count" aria-live="polite"></span>
                        <button type="button" @click="count = Math.min(4, count + 1)" :disabled="count === 4" class="press w-9 h-8 flex items-center justify-center text-primary dark:text-dark-primary disabled:text-tertiary/50" aria-label="Increase">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.25" d="M12 5v14m7-7H5"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- Notes --}}
        <section>
            <h3 class="section-label">Notes</h3>
            <textarea name="notes" id="notes" rows="5" placeholder="Call details, assessor feedback, revision strategy…"
                      class="field !rounded-2xl !px-5 !py-4 leading-relaxed">{{ old('notes', $grant->notes) }}</textarea>
        </section>

        {{-- Documents --}}
        <section id="documents" class="scroll-mt-24">
            <h3 class="section-label">Documents</h3>
            @if($grant->exists)
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                    @foreach($grant->documents as $doc)
                        <div class="flex items-center gap-3 px-4 py-3">
                            <span class="w-9 h-9 rounded-[10px] bg-accent/10 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $doc->original_name }}</p>
                                <p class="text-xs text-tertiary tabular-nums">{{ $doc->formatted_size }} · {{ $doc->created_at->format('j M Y') }}</p>
                            </div>
                            <a href="{{ route('supervisor.grants.documents.download', [$grant, $doc]) }}" class="press p-2 rounded-full text-accent hover:bg-accent/10" aria-label="Download {{ $doc->original_name }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            </a>
                            <button type="submit" form="grant-doc-delete-{{ $doc->id }}" class="press p-2 rounded-full text-tertiary hover:text-danger hover:bg-danger/10" aria-label="Delete {{ $doc->original_name }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    @endforeach

                    <div x-data="{ fileName: '' }" class="flex items-center gap-3 px-4 py-3">
                        <label class="flex flex-1 min-w-0 cursor-pointer items-center gap-2 text-sm font-medium text-accent hover:text-amber-700">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5"/></svg>
                            <span class="truncate" x-text="fileName || 'Add document…'"></span>
                            <input type="file" name="document" form="grant-doc-upload" class="sr-only" required
                                   accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.zip"
                                   @change="fileName = $event.target.files[0]?.name || ''">
                        </label>
                        <button type="submit" form="grant-doc-upload" x-show="fileName" x-transition.opacity
                                class="press shrink-0 px-4 py-1.5 rounded-full bg-accent text-white text-[13px] font-semibold hover:bg-amber-700">Upload</button>
                    </div>
                </div>
                @error('document')<p class="section-note !text-danger">{{ $message }}</p>@enderror
                <p class="section-note">PDF, Word, Excel, PowerPoint, images or ZIP, up to 20 MB. Uploading doesn't save other changes on this page.</p>
            @else
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-dashed border-border dark:border-dark-border px-5 py-4">
                    <p class="text-sm text-secondary dark:text-dark-secondary">You can attach documents after the grant is created.</p>
                </div>
            @endif
        </section>
    </div>

    {{-- Checklist --}}
    <aside class="space-y-8">
        <section x-data="{
            items: (@js(array_values($initialChecklistItems))).map(i => ({ ...i, is_completed: [true, 1, '1', 'true', 'on'].includes(i.is_completed) })),
            addItem() { this.items.push({ title: '', is_completed: false, notes: '' }); this.$nextTick(() => this.$refs.list.querySelector('li:last-child input[type=text]')?.focus()); },
            removeItem(index) { this.items.splice(index, 1); },
            get done() { return this.items.filter(i => i.is_completed).length; }
        }" class="lg:sticky lg:top-24">
            <div class="flex items-center justify-between">
                <h3 class="section-label">Submission checklist</h3>
                <span class="mb-2 px-1 text-[11px] font-medium tabular-nums text-tertiary" x-text="`${done} of ${items.length}`"></span>
            </div>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                <ul x-ref="list" class="divide-y divide-border-light dark:divide-dark-border">
                    <template x-for="(item, index) in items" :key="index">
                        <li class="group flex items-start gap-3 px-4 py-3">
                            <input type="hidden" :name="`checklist_items[${index}][is_completed]`" value="0">
                            <label class="mt-0.5 shrink-0 cursor-pointer">
                                <input :name="`checklist_items[${index}][is_completed]`" x-model="item.is_completed" value="1" type="checkbox" class="peer sr-only">
                                <span class="flex h-5 w-5 items-center justify-center rounded-full border-[1.5px] border-tertiary/60 transition-colors peer-checked:border-success peer-checked:bg-success peer-focus-visible:ring-2 peer-focus-visible:ring-accent/40">
                                    <svg class="h-3 w-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                </span>
                            </label>
                            <div class="min-w-0 flex-1">
                                <input :name="`checklist_items[${index}][title]`" x-model="item.title" type="text" placeholder="Item" required
                                       class="w-full bg-transparent border-0 p-0 text-sm text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0"
                                       :class="item.is_completed ? 'text-secondary dark:text-dark-secondary' : ''">
                                <textarea :name="`checklist_items[${index}][notes]`" x-model="item.notes" rows="1" placeholder="Add note"
                                          class="mt-0.5 w-full resize-none bg-transparent border-0 p-0 text-xs text-secondary dark:text-dark-secondary placeholder:text-tertiary/70 focus:outline-none focus:ring-0"></textarea>
                            </div>
                            <button type="button" @click="removeItem(index)" class="press -mr-1 p-1 rounded-full text-tertiary/60 hover:text-danger sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100" aria-label="Remove item">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </li>
                    </template>
                </ul>
                <button type="button" @click="addItem()" class="w-full flex items-center gap-2 px-4 py-3 text-sm font-medium text-accent hover:bg-surface dark:hover:bg-dark-surface transition-colors" :class="items.length ? 'border-t border-border-light dark:border-dark-border' : ''">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5"/></svg>
                    Add item
                </button>
            </div>
            <p class="section-note">Tick items as they're ready. Readiness on the grant page is based on this list.</p>
        </section>
    </aside>
</div>

{{-- Action bar --}}
<div class="action-bar flex justify-end">
    <div class="glass inline-flex items-center gap-1 rounded-full border border-border/70 dark:border-dark-border/70 shadow-lg shadow-black/5 p-1.5">
        <a href="{{ $grant->exists ? route('supervisor.grants.show', $grant) : route('supervisor.grants.index') }}" class="press px-4 py-2 rounded-full text-sm font-medium text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary">Cancel</a>
        <button type="submit" class="press px-5 py-2 rounded-full bg-accent text-white text-sm font-semibold shadow-sm hover:bg-amber-700">{{ $submitLabel }}</button>
    </div>
</div>
