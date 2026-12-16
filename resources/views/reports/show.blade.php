<x-layouts.app title="{{ $report->title }}">
    <x-slot:header>Report Detail</x-slot:header>

    @php
        $canManageAttachment = auth()->id() === $student->user_id || auth()->user()->isAdmin();
        $canReview = $report->status === 'submitted' && (auth()->id() === $student->supervisor_id || auth()->id() === $student->cosupervisor_id || auth()->user()->isAdmin());
        $sections = array_filter([
            'Progress' => $report->content,
            'Key achievements' => $report->achievements,
            'Challenges' => $report->challenges,
            'Next steps' => $report->next_steps,
        ]);
        $canUseAi = auth()->user()->canUseAi();
        $aiSummary = $canUseAi ? \App\Models\AiResult::latestFor(auth()->user(), 'report_summary', $report) : null;
        $aiDraft = $canUseAi && $canReview ? \App\Models\AiResult::latestFor(auth()->user(), 'report_feedback', $report) : null;
        $feedbackTone = match ($report->status) {
            'revision_needed' => 'bg-warning/10 dark:bg-dark-warning-light border-warning/30',
            'accepted', 'reviewed' => 'bg-success/10 dark:bg-dark-success-light border-success/30',
            default => 'bg-card dark:bg-dark-card border-border dark:border-dark-border',
        };
    @endphp

    <div class="max-w-5xl mx-auto">
        <nav class="flex items-center gap-1.5 text-xs text-secondary dark:text-dark-secondary mb-4" aria-label="Breadcrumb">
            <a href="{{ route('reports.index', $student) }}" class="press inline-flex items-center gap-1 py-2 -my-2 hover:text-primary dark:hover:text-dark-primary">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Reports
            </a>
        </nav>

        <header class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
            <div class="min-w-0">
                <div class="flex items-center gap-2 mb-2">
                    <x-status-badge :status="$report->status" />
                    <span class="text-xs text-secondary dark:text-dark-secondary">{{ $report->type_label }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold text-primary dark:text-dark-primary break-words">{{ $report->title }}</h1>
                <p class="text-sm text-secondary dark:text-dark-secondary mt-2">
                    Created {{ $report->created_at->format('j M Y') }}
                    @if($report->submitted_at) · Submitted {{ $report->submitted_at->format('j M Y') }} @endif
                    @if($report->period_start && $report->period_end) · Covers {{ $report->period_start->format('j M') }} – {{ $report->period_end->format('j M Y') }} @endif
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                @can('update', $report)
                    <a href="{{ route('reports.edit', [$student, $report]) }}" class="press inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[36px] px-4 rounded-xl text-sm font-medium bg-surface dark:bg-dark-surface text-primary dark:text-dark-primary hover:bg-border-light dark:hover:bg-dark-border">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Edit
                    </a>
                @endcan
                @can('delete', $report)
                    <form method="POST" action="{{ route('reports.destroy', [$student, $report]) }}" onsubmit="return confirm('Are you sure you want to delete this report? This cannot be undone.')">
                        @csrf @method('DELETE')
                        <button type="submit" class="press inline-flex items-center justify-center min-h-[44px] sm:min-h-[36px] px-3 rounded-xl text-sm font-medium text-danger dark:text-dark-danger hover:bg-danger/10" aria-label="Delete report">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            <span class="ml-1.5 hidden sm:inline">Delete</span>
                        </button>
                    </form>
                @endcan
            </div>
        </header>

        @if($report->supervisor_feedback)
            <section class="rounded-2xl border {{ $feedbackTone }} p-5 sm:p-6 mb-6" aria-label="Supervisor feedback">
                <div class="flex items-center gap-3 mb-3">
                    @if($report->reviewer)<x-avatar :name="$report->reviewer->name" size="sm" />@endif
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-primary dark:text-dark-primary">Feedback from {{ $report->reviewer?->name ?? 'your supervisor' }}</p>
                        <p class="text-xs text-secondary dark:text-dark-secondary">{{ $report->reviewed_at?->format('j M Y, g:i A') }}</p>
                    </div>
                </div>
                <div class="text-sm text-primary dark:text-dark-primary leading-relaxed whitespace-pre-wrap">{{ $report->supervisor_feedback }}</div>
                @if($report->status === 'revision_needed')
                    @can('update', $report)
                        <a href="{{ route('reports.edit', [$student, $report]) }}" class="press inline-flex items-center gap-1.5 mt-4 min-h-[44px] px-4 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-amber-700">Revise and resubmit</a>
                    @endcan
                @endif
            </section>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <article class="lg:col-span-2 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border divide-y divide-border-light dark:divide-dark-border">
                @foreach($sections as $heading => $body)
                    <section class="p-5 sm:p-7">
                        <h2 class="text-sm font-semibold text-secondary dark:text-dark-secondary mb-2">{{ $heading }}</h2>
                        <div class="text-[15px] text-primary dark:text-dark-primary leading-7 whitespace-pre-wrap break-words">{{ $body }}</div>
                    </section>
                @endforeach
                @if(empty($sections))
                    <p class="p-6 text-sm text-secondary dark:text-dark-secondary">This report has no content yet.</p>
                @endif
            </article>

            <aside class="space-y-6 lg:sticky lg:top-24 self-start">
                @if($canReview)
                    <section class="bg-card dark:bg-dark-card rounded-2xl border border-accent/30 p-5 shadow-soft"
                             x-data="{
                                feedback: {{ \Illuminate\Support\Js::from(old('supervisor_feedback', '')) }},
                                submitting: false,
                                drafted: false,
                                insertDraft(text) { this.feedback = this.feedback.trim() ? this.feedback.trimEnd() + '\n\n' + text : text; this.drafted = true; },
                                phrases: ['Good progress this period.', 'Please add more detail on your methodology.', 'Include figures or data to support these results.', 'Clarify the timeline for your next steps.', 'Cite recent literature for this section.'],
                                add(p) { this.feedback = this.feedback ? this.feedback.replace(/\s*$/, '') + '\n' + p : p; this.$nextTick(() => this.$refs.fb.focus()); },
                             }">
                        <h2 class="text-base font-semibold text-primary dark:text-dark-primary">Review this report</h2>
                        <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5 mb-4">Your feedback is sent to {{ $student->user->name }}.</p>
                        <form method="POST" action="{{ route('reports.review', [$student, $report]) }}" class="space-y-3" @submit="submitting = true">
                            @csrf
                            @if($canUseAi)
                                <div x-data="aiResult({
                                        url: @js(route('ai.reports.feedback', $report)),
                                        initial: @js($aiDraft?->toPayload()),
                                        onReady(text) { this.insertDraft(text); },
                                     })">
                                    <button type="button" @click="generate()" :disabled="pending" class="press w-full min-h-[40px] rounded-xl text-sm font-medium border border-border dark:border-dark-border text-primary dark:text-dark-primary hover:bg-surface dark:hover:bg-dark-surface disabled:opacity-60"
                                            x-text="pending ? 'Writing a draft…' : (result?.output ? 'Write a new AI draft' : 'Draft with AI')">Draft with AI</button>
                                    <button type="button" x-show="result?.status === 'completed' && !feedback.includes(result.output)" x-cloak @click="insertDraft(result.output)" class="press w-full py-2 text-xs font-medium text-accent hover:text-amber-700">Insert the last draft</button>
                                    <p x-show="error" x-cloak x-text="error" class="mt-2 text-xs text-danger dark:text-dark-danger" role="alert"></p>
                                </div>
                                <p x-show="drafted" x-cloak class="text-xs text-secondary dark:text-dark-secondary">AI draft added below. Check and edit it. {{ $student->user->name }} sees it only after you accept or request a revision.</p>
                            @endif
                            <label for="supervisor_feedback" class="sr-only">Feedback</label>
                            <textarea id="supervisor_feedback" name="supervisor_feedback" x-ref="fb" x-model="feedback" required rows="6"
                                      class="field resize-y leading-relaxed" placeholder="Provide your feedback..."></textarea>
                            @error('supervisor_feedback')<p class="text-xs text-danger dark:text-dark-danger">{{ $message }}</p>@enderror
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="p in phrases" :key="p">
                                    <button type="button" @click="add(p)" class="press min-h-[32px] px-2.5 rounded-full text-[11px] font-medium bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary" x-text="p"></button>
                                </template>
                            </div>
                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <button type="submit" name="decision" value="revision_needed" :disabled="submitting"
                                        class="press min-h-[44px] rounded-xl text-sm font-medium bg-surface dark:bg-dark-surface text-primary dark:text-dark-primary hover:bg-warning/10 hover:text-warning disabled:opacity-60">Request revision</button>
                                <button type="submit" name="decision" value="accepted" :disabled="submitting"
                                        class="press min-h-[44px] rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 shadow-sm disabled:opacity-60">Accept</button>
                            </div>
                        </form>
                    </section>
                @endif

                @if($canUseAi && !empty($sections))
                    <x-ai-panel title="Summary" :url="route('ai.reports.summary', $report)" :result="$aiSummary" action="Summarise with AI" />
                @endif

                <section class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5">
                    <h2 class="text-base font-semibold text-primary dark:text-dark-primary mb-3">Attachment</h2>
                    @if($report->attachment_path)
                        <div class="flex items-center gap-3 p-3 rounded-xl bg-surface dark:bg-dark-surface">
                            <div class="w-10 h-10 rounded-xl bg-card dark:bg-dark-card flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5 text-secondary dark:text-dark-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $report->attachment_original_name }}</p>
                                <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">
                                    {{ number_format(($report->attachment_size ?? 0) / 1024, 1) }} KB
                                    @if($report->attachmentStorageOwner)
                                        · {{ $report->attachmentStorageOwner->name }}’s {{ $report->attachment_disk === 'google_drive' ? 'Google Drive' : 'local storage' }}
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 mt-3">
                            <a href="{{ route('reports.download-attachment', [$student, $report]) }}" class="press flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] rounded-xl text-sm font-medium bg-surface dark:bg-dark-surface text-primary dark:text-dark-primary hover:bg-border-light dark:hover:bg-dark-border">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                Download
                            </a>
                            @if($canManageAttachment)
                                <form method="POST" action="{{ route('reports.remove-attachment', [$student, $report]) }}" onsubmit="return confirm('Remove this attachment?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="press inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl text-sm font-medium text-danger dark:text-dark-danger hover:bg-danger/10">Remove</button>
                                </form>
                            @endif
                        </div>

                        @if($canManageAttachment)
                            <div x-data="{ replacing: false, submitting: false, fileName: '' }" class="mt-3">
                                <button @click="replacing = true" x-show="!replacing" type="button" class="press text-sm font-medium text-accent dark:text-dark-accent hover:text-amber-700 py-2">
                                    Replace with a new file
                                </button>
                                <form x-show="replacing" x-cloak x-transition.opacity method="POST" action="{{ route('reports.replace-attachment', [$student, $report]) }}" enctype="multipart/form-data" @submit="submitting = true" class="space-y-3 pt-1">
                                    @csrf
                                    <label class="flex items-center gap-3 min-h-[52px] px-4 rounded-xl border-2 border-dashed border-border dark:border-dark-border hover:border-accent/50 cursor-pointer">
                                        <svg class="w-5 h-5 text-tertiary dark:text-dark-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                        <span class="text-sm text-primary dark:text-dark-primary truncate" x-text="fileName || 'Choose a file'"></span>
                                        <input type="file" name="attachment" required class="sr-only" @change="fileName = $event.target.files[0]?.name || ''">
                                    </label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <button @click="replacing = false" type="button" class="press min-h-[44px] rounded-xl text-sm font-medium bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary">Cancel</button>
                                        <button type="submit" :disabled="submitting || !fileName" class="press inline-flex items-center justify-center gap-2 min-h-[44px] rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 disabled:opacity-50">
                                            <svg x-show="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                            <span x-text="submitting ? 'Uploading…' : 'Upload'"></span>
                                        </button>
                                    </div>
                                    @error('attachment')<p class="text-xs text-danger dark:text-dark-danger">{{ $message }}</p>@enderror
                                </form>
                            </div>
                        @endif
                    @else
                        @if($canManageAttachment)
                            <form x-data="{ submitting: false, fileName: '' }" method="POST" action="{{ route('reports.replace-attachment', [$student, $report]) }}" enctype="multipart/form-data" @submit="submitting = true" class="space-y-3">
                                @csrf
                                <label class="flex flex-col items-center justify-center gap-2 min-h-[110px] px-4 rounded-2xl border-2 border-dashed border-border dark:border-dark-border hover:border-accent/50 bg-surface/60 dark:bg-dark-surface cursor-pointer text-center">
                                    <svg class="w-6 h-6 text-tertiary dark:text-dark-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                    <span class="text-sm font-medium text-primary dark:text-dark-primary break-all" x-text="fileName || 'Choose a file to attach'"></span>
                                    <input type="file" name="attachment" required class="sr-only" @change="fileName = $event.target.files[0]?.name || ''">
                                </label>
                                <button type="submit" :disabled="submitting || !fileName" class="press w-full inline-flex items-center justify-center gap-2 min-h-[44px] rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 disabled:opacity-50">
                                    <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                    <span x-text="submitting ? 'Uploading…' : 'Upload attachment'"></span>
                                </button>
                                @error('attachment')<p class="text-xs text-danger dark:text-dark-danger">{{ $message }}</p>@enderror
                            </form>
                        @else
                            <p class="text-sm text-secondary dark:text-dark-secondary">No attachment.</p>
                        @endif
                    @endif
                </section>

                @if($report->revisions->isNotEmpty())
                    <section class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5">
                        <h2 class="text-base font-semibold text-primary dark:text-dark-primary mb-3">Revision history</h2>
                        <ol class="space-y-4">
                            @foreach($report->revisions->sortByDesc('created_at') as $revision)
                                <li class="relative pl-5">
                                    <span class="absolute left-0 top-1.5 w-2 h-2 rounded-full {{ in_array($revision->status, ['completed', 'verified']) ? 'bg-success' : 'bg-warning' }}"></span>
                                    <p class="text-xs text-secondary dark:text-dark-secondary">{{ $revision->created_at->format('j M Y') }} · {{ ucfirst(str_replace('_', ' ', $revision->status ?? 'pending')) }}</p>
                                    <p class="text-sm text-primary dark:text-dark-primary mt-1 whitespace-pre-wrap line-clamp-4">{{ $revision->description }}</p>
                                    @foreach($revision->comments as $comment)
                                        <p class="text-xs text-secondary dark:text-dark-secondary mt-2"><span class="font-medium text-primary dark:text-dark-primary">{{ $comment->user?->name }}:</span> {{ $comment->content }}</p>
                                    @endforeach
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.app>
