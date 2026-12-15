<x-layouts.app title="Edit Report">
    <x-slot:header>Edit Report</x-slot:header>

    @php
        $usesGoogleDrive = ($storageProfile?->storage_disk ?? 'local') === 'google_drive';
        $initial = [
            'title' => old('title', $report->title),
            'type' => old('type', $report->type),
            'custom_type' => old('custom_type', $report->custom_type) ?? '',
            'content' => old('content', $report->content) ?? '',
            'achievements' => old('achievements', $report->achievements) ?? '',
            'challenges' => old('challenges', $report->challenges) ?? '',
            'next_steps' => old('next_steps', $report->next_steps) ?? '',
        ];
    @endphp

    <div class="max-w-2xl mx-auto" x-data="reportEditForm(@js($initial))">
        <nav class="mb-4" aria-label="Breadcrumb">
            <a href="{{ route('reports.show', [$student, $report]) }}" class="press inline-flex items-center gap-1 py-2 -my-2 text-xs text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Back to report
            </a>
        </nav>

        @if($report->status === 'revision_needed' && $report->supervisor_feedback)
            <div class="rounded-2xl border border-warning/30 bg-warning/10 dark:bg-dark-warning-light p-4 sm:p-5 mb-5">
                <p class="text-sm font-semibold text-primary dark:text-dark-primary">What your supervisor asked for</p>
                <p class="text-sm text-primary dark:text-dark-primary mt-1.5 whitespace-pre-wrap leading-relaxed">{{ $report->supervisor_feedback }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('reports.update', [$student, $report]) }}" enctype="multipart/form-data" class="space-y-5"
              @submit="submitting = true; dirty = false">
            @csrf @method('PUT')

            <div class="flex items-center justify-between gap-3 text-xs">
                <span x-show="!dirty" class="text-tertiary dark:text-dark-tertiary">No unsaved changes</span>
                <span x-show="dirty" x-cloak class="inline-flex items-center gap-1.5 text-accent dark:text-dark-accent">
                    <span class="w-1.5 h-1.5 rounded-full bg-accent"></span>
                    Unsaved changes
                </span>
                <x-status-badge :status="$report->status" size="sm" />
            </div>

            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6 space-y-5">
                <div>
                    <label for="title" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Title</label>
                    <input type="text" name="title" id="title" required x-model="form.title"
                           placeholder="e.g. Week 12 Progress Report"
                           class="w-full bg-transparent border-0 px-0 py-1 text-xl sm:text-2xl font-semibold text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0">
                    @error('title')<p class="mt-1 text-xs text-danger dark:text-dark-danger">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="type" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Report type</label>
                    <select name="type" id="type" required x-model="form.type" class="field">
                        @foreach($reportTypeOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type')<p class="mt-1 text-xs text-danger dark:text-dark-danger">{{ $message }}</p>@enderror
                </div>

                <div x-show="form.type === 'other'" x-cloak>
                    <label for="custom_type" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Other type</label>
                    <input type="text" name="custom_type" id="custom_type" x-model="form.custom_type"
                           placeholder="e.g. Journal Response Letter"
                           :required="form.type === 'other'"
                           class="field">
                    @error('custom_type')<p class="mt-1 text-xs text-danger dark:text-dark-danger">{{ $message }}</p>@enderror
                </div>
            </div>

            @foreach([
                ['name' => 'content', 'label' => 'What did you work on?', 'placeholder' => 'Describe your progress during this period…', 'rows' => 6, 'required' => true],
                ['name' => 'achievements', 'label' => 'Key achievements', 'placeholder' => 'What did you accomplish?', 'rows' => 3, 'required' => false],
                ['name' => 'challenges', 'label' => 'Challenges', 'placeholder' => 'What challenges did you face?', 'rows' => 3, 'required' => false],
                ['name' => 'next_steps', 'label' => 'Next steps', 'placeholder' => 'What are your plans for the next period?', 'rows' => 3, 'required' => false],
            ] as $field)
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6 focus-within:border-accent/40 focus-within:ring-4 focus-within:ring-accent/10">
                    <div class="flex items-center justify-between mb-2">
                        <label for="{{ $field['name'] }}" class="text-xs font-medium text-secondary dark:text-dark-secondary">
                            {{ $field['label'] }} @if($field['required'])<span class="text-danger ml-0.5">*</span>@endif
                        </label>
                        <span class="text-[11px] text-tertiary dark:text-dark-tertiary tabular-nums" x-text="wordCount(form.{{ $field['name'] }}) + ' words'"></span>
                    </div>
                    <textarea name="{{ $field['name'] }}" id="{{ $field['name'] }}" rows="{{ $field['rows'] }}"
                              @if($field['required']) required @endif
                              x-model="form.{{ $field['name'] }}"
                              placeholder="{{ $field['placeholder'] }}"
                              class="w-full bg-transparent border-0 px-0 py-0 text-[15px] text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0 resize-y leading-relaxed"></textarea>
                    @error($field['name'])<p class="mt-1 text-xs text-danger dark:text-dark-danger">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-secondary dark:text-dark-secondary">Attachment</p>
                        <p class="text-xs text-tertiary dark:text-dark-tertiary mt-1">
                            @if($storageOwner)
                                Files will be stored in {{ $storageOwner->name }}'s {{ $usesGoogleDrive ? 'Google Drive' : 'local storage' }}.
                            @else
                                No supervisor storage owner is assigned yet.
                            @endif
                        </p>
                    </div>
                    <span class="text-[11px] px-2 py-1 rounded-full shrink-0 {{ $usesGoogleDrive ? 'bg-info/10 text-info' : 'bg-secondary/10 text-secondary' }}">
                        {{ $usesGoogleDrive ? 'Google Drive' : 'Local' }}
                    </span>
                </div>

                @if($report->attachment_path)
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-surface dark:bg-dark-surface mb-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $report->attachment_original_name }}</p>
                            <p class="text-xs text-secondary dark:text-dark-secondary">{{ number_format(($report->attachment_size ?? 0) / 1024, 1) }} KB</p>
                        </div>
                        <a href="{{ route('reports.download-attachment', [$student, $report]) }}" class="press inline-flex items-center min-h-[40px] px-3 rounded-lg text-sm font-medium text-accent dark:text-dark-accent hover:bg-accent/10">Download</a>
                    </div>
                @endif

                @if($storageOwner)
                    <label class="flex items-center gap-3 min-h-[52px] px-4 rounded-xl border-2 border-dashed border-border dark:border-dark-border hover:border-accent/50 cursor-pointer">
                        <svg class="w-5 h-5 text-tertiary dark:text-dark-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span class="text-sm text-primary dark:text-dark-primary truncate" x-text="fileName || '{{ $report->attachment_path ? 'Choose a file to replace the current one' : 'Choose a file to attach' }}'"></span>
                        <input type="file" name="attachment" class="sr-only" @change="fileName = $event.target.files[0]?.name || ''; dirty = true">
                    </label>
                @else
                    <p class="text-xs text-tertiary dark:text-dark-tertiary italic">Attachment upload is unavailable until a supervisor is assigned.</p>
                @endif
                @error('attachment')<p class="text-xs text-danger dark:text-dark-danger mt-2">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-end gap-3 pt-1">
                <a href="{{ route('reports.show', [$student, $report]) }}" class="press sm:mr-auto inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl text-sm font-medium text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary">Cancel</a>
                <button type="submit" name="save" @click="submitAction = 'save'" :disabled="submitting"
                        class="press inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-xl text-sm font-medium bg-surface dark:bg-dark-surface text-primary dark:text-dark-primary hover:bg-border-light dark:hover:bg-dark-border disabled:opacity-60">
                    <svg x-show="submitting && submitAction === 'save'" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    <span x-text="submitting && submitAction === 'save' ? 'Saving…' : 'Save draft'"></span>
                </button>
                <button type="submit" name="submit" value="1" @click="submitAction = 'submit'" :disabled="submitting"
                        class="press inline-flex items-center justify-center gap-2 min-h-[44px] px-6 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 shadow-sm disabled:opacity-60">
                    <svg x-show="!(submitting && submitAction === 'submit')" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <svg x-show="submitting && submitAction === 'submit'" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    <span x-text="submitting && submitAction === 'submit' ? 'Submitting…' : 'Submit to supervisor'"></span>
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            window.reportEditForm = function (initial) {
                return {
                    form: { ...initial },
                    original: JSON.stringify(initial),
                    dirty: false,
                    submitting: false,
                    submitAction: '',
                    fileName: '',

                    init() {
                        this.$watch('form', () => { this.dirty = this.dirty || JSON.stringify(this.form) !== this.original; }, { deep: true });
                        window.addEventListener('beforeunload', (e) => {
                            if (this.dirty && !this.submitting) { e.preventDefault(); e.returnValue = ''; }
                        });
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
