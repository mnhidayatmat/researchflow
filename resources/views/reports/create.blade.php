<x-layouts.app title="Create Report">
    <x-slot:header>Create Report</x-slot:header>

    @php
        $usesGoogleDrive = ($storageProfile?->storage_disk ?? 'local') === 'google_drive';
        $draftKey = 'rf.report.draft.' . $student->id;
        $lastReportPayload = $lastReport ? [
            'title' => 'Follow-up to: ' . $lastReport->title,
            'content' => $lastReport->next_steps ?: '',
            'achievements' => '',
            'challenges' => '',
            'next_steps' => '',
        ] : null;
    @endphp

    <div class="max-w-2xl mx-auto"
         x-data="reportForm({
            draftKey: '{{ $draftKey }}',
            initialType: '{{ old('type', 'progress_report') }}',
            lastReport: @js($lastReportPayload),
         })"
         x-init="init()">

        <form method="POST" action="{{ route('reports.store', $student) }}"
              enctype="multipart/form-data" class="space-y-5"
              @submit="submitting = true">
            @csrf

            {{-- Autosave indicator + copy from last --}}
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-xs">
                    <span x-show="autosaveState === 'idle'" x-cloak class="text-tertiary">Drafts save automatically</span>
                    <span x-show="autosaveState === 'saving'" x-cloak class="text-tertiary animate-pulse">Saving draft…</span>
                    <span x-show="autosaveState === 'saved'" x-cloak class="inline-flex items-center gap-1 text-success">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        Draft saved
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <template x-if="lastReport">
                        <button type="button" @click="copyFromLast()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium border border-border dark:border-dark-border text-secondary dark:text-dark-secondary hover:border-accent/40 hover:text-accent transition-all active:scale-95">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                            Copy from last report
                        </button>
                    </template>
                    <button type="button" @click="clearDraft()" x-show="hasDraft" x-cloak
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium text-tertiary hover:text-danger transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M1 7h22M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3"/></svg>
                            Clear draft
                    </button>
                </div>
            </div>

            {{-- Title + Type --}}
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6 space-y-4">
                <div>
                    <label for="title" class="block text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-2">Title</label>
                    <input type="text" name="title" id="title" required
                           x-model="form.title" @input.debounce.300ms="scheduleSave()"
                           placeholder="e.g. Week 12 Progress Report"
                           class="w-full bg-transparent border-0 px-0 py-1 text-xl sm:text-2xl font-semibold text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0">
                </div>

                <div>
                    <label for="type" class="block text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-2">Report Type</label>
                    <select name="type" id="type" x-model="form.type" @change="scheduleSave()"
                            class="w-full px-3 py-2.5 text-sm bg-surface dark:bg-dark-surface border border-border dark:border-dark-border rounded-xl text-primary dark:text-dark-primary focus:border-accent focus:ring-1 focus:ring-accent/20 outline-none">
                        @foreach($reportTypeOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="form.type === 'other'" x-cloak>
                    <label for="custom_type" class="block text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-2">Other type</label>
                    <input type="text" name="custom_type" id="custom_type"
                           x-model="form.custom_type" @input.debounce.300ms="scheduleSave()"
                           placeholder="e.g. Conference Abstract"
                           :required="form.type === 'other'"
                           class="w-full px-3 py-2.5 text-sm bg-surface dark:bg-dark-surface border border-border dark:border-dark-border rounded-xl text-primary dark:text-dark-primary focus:border-accent focus:ring-1 focus:ring-accent/20 outline-none">
                </div>
            </div>

            {{-- Textareas with word count --}}
            @foreach([
                ['name' => 'content', 'label' => 'What did you work on?', 'placeholder' => 'Describe your progress during this period…', 'rows' => 6, 'required' => true],
                ['name' => 'achievements', 'label' => 'Key achievements', 'placeholder' => 'What did you accomplish?', 'rows' => 3, 'required' => false],
                ['name' => 'challenges', 'label' => 'Challenges', 'placeholder' => 'What challenges did you face?', 'rows' => 3, 'required' => false],
                ['name' => 'next_steps', 'label' => 'Next steps', 'placeholder' => 'What are your plans for the next period?', 'rows' => 3, 'required' => false],
            ] as $field)
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                    <div class="flex items-center justify-between mb-2">
                        <label for="{{ $field['name'] }}" class="text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide">
                            {{ $field['label'] }} @if($field['required'])<span class="text-danger ml-0.5">*</span>@endif
                        </label>
                        <span class="text-[10px] text-tertiary tabular-nums" x-text="wordCount(form.{{ $field['name'] }}) + ' words'"></span>
                    </div>
                    <textarea name="{{ $field['name'] }}" id="{{ $field['name'] }}"
                              rows="{{ $field['rows'] }}"
                              @if($field['required']) required @endif
                              x-model="form.{{ $field['name'] }}"
                              @input.debounce.300ms="scheduleSave()"
                              placeholder="{{ $field['placeholder'] }}"
                              class="w-full bg-transparent border-0 px-0 py-0 text-sm text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0 resize-none leading-relaxed"></textarea>
                </div>
            @endforeach

            {{-- Attachment card --}}
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide">Attachment</p>
                        <p class="text-xs text-tertiary mt-1">
                            @if($storageOwner)
                                Files stored in {{ $storageOwner->name }}'s {{ $usesGoogleDrive ? 'Google Drive' : 'local storage' }}.
                            @else
                                No supervisor storage owner assigned yet.
                            @endif
                        </p>
                    </div>
                    <span class="text-[10px] px-2 py-1 rounded-full shrink-0 {{ $usesGoogleDrive ? 'bg-info/10 text-info' : 'bg-secondary/10 text-secondary' }}">
                        {{ $usesGoogleDrive ? 'Google Drive' : 'Local' }}
                    </span>
                </div>
                @if($storageOwner)
                    <input type="file" name="attachment"
                           class="w-full text-xs text-secondary file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-surface file:text-primary hover:file:bg-border-light dark:file:bg-dark-surface dark:file:text-dark-primary">
                @else
                    <p class="text-xs text-tertiary italic">Attachment upload is unavailable until a supervisor is assigned.</p>
                @endif
                @error('attachment')<p class="text-xs text-danger mt-2">{{ $message }}</p>@enderror
            </div>

            {{-- Actions --}}
            <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-end gap-3 pt-1">
                <button type="submit" name="save" value="1" @click="submitAction = 'save'"
                        :disabled="submitting"
                        class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-2.5 rounded-xl text-sm font-medium text-secondary border border-border hover:bg-surface transition-all disabled:opacity-60 active:scale-95">
                    <svg x-show="submitting && submitAction === 'save'" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span x-text="submitting && submitAction === 'save' ? 'Saving…' : 'Save Draft'"></span>
                </button>
                <button type="submit" name="submit" value="1" @click="submitAction = 'submit'; clearDraftSilent()"
                        :disabled="submitting"
                        class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-6 py-2.5 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 shadow-sm active:scale-95 transition-all disabled:opacity-60">
                    <svg x-show="!(submitting && submitAction === 'submit')" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <svg x-show="submitting && submitAction === 'submit'" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span x-text="submitting && submitAction === 'submit' ? 'Submitting…' : 'Submit to Supervisor'"></span>
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            window.reportForm = function ({ draftKey, initialType, lastReport }) {
                return {
                    form: {
                        title: {{ Illuminate\Support\Js::from(old('title', '')) }},
                        type: initialType,
                        custom_type: {{ Illuminate\Support\Js::from(old('custom_type', '')) }},
                        content: {{ Illuminate\Support\Js::from(old('content', '')) }},
                        achievements: {{ Illuminate\Support\Js::from(old('achievements', '')) }},
                        challenges: {{ Illuminate\Support\Js::from(old('challenges', '')) }},
                        next_steps: {{ Illuminate\Support\Js::from(old('next_steps', '')) }},
                    },
                    lastReport,
                    draftKey,
                    submitting: false,
                    submitAction: '',
                    autosaveState: 'idle',
                    autosaveTimer: null,
                    hasDraft: false,

                    init() {
                        try {
                            const raw = localStorage.getItem(this.draftKey);
                            if (raw) {
                                const saved = JSON.parse(raw);
                                const hasContent = Object.values(saved).some(v => typeof v === 'string' && v.trim().length > 0);
                                if (hasContent && this.isEmpty()) {
                                    this.form = { ...this.form, ...saved };
                                    this.hasDraft = true;
                                }
                            }
                        } catch (e) { /* ignore corrupted draft */ }
                    },

                    isEmpty() {
                        return !this.form.title && !this.form.content && !this.form.achievements
                            && !this.form.challenges && !this.form.next_steps;
                    },

                    scheduleSave() {
                        this.autosaveState = 'saving';
                        clearTimeout(this.autosaveTimer);
                        this.autosaveTimer = setTimeout(() => this.saveDraft(), 600);
                    },

                    saveDraft() {
                        try {
                            localStorage.setItem(this.draftKey, JSON.stringify(this.form));
                            this.hasDraft = true;
                            this.autosaveState = 'saved';
                            setTimeout(() => { if (this.autosaveState === 'saved') this.autosaveState = 'idle'; }, 1800);
                        } catch (e) {
                            this.autosaveState = 'idle';
                        }
                    },

                    clearDraft() {
                        if (!confirm('Clear the autosaved draft and empty every field?')) return;
                        this.clearDraftSilent();
                        this.form = { title: '', type: 'progress_report', custom_type: '', content: '', achievements: '', challenges: '', next_steps: '' };
                    },

                    clearDraftSilent() {
                        try { localStorage.removeItem(this.draftKey); } catch (e) {}
                        this.hasDraft = false;
                    },

                    copyFromLast() {
                        if (!this.lastReport) return;
                        if (!this.isEmpty() && !confirm('Replace current content with your last report?')) return;
                        Object.keys(this.lastReport).forEach(k => {
                            if (this.lastReport[k]) this.form[k] = this.lastReport[k];
                        });
                        this.scheduleSave();
                    },

                    wordCount(text) {
                        if (!text) return 0;
                        return text.trim().split(/\s+/).filter(Boolean).length;
                    },
                };
            };
        });
    </script>
    @endpush
</x-layouts.app>
