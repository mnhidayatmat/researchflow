<x-layouts.app title="My Reports">
    <x-slot:header>My Reports</x-slot:header>

    @php
        $categories = [
            'thesis' => ['label' => 'Thesis', 'hint' => 'Main thesis document'],
            'manuscript' => ['label' => 'Manuscript', 'hint' => 'Research manuscripts'],
            'proposal' => ['label' => 'Proposal', 'hint' => 'Research proposals'],
            'report' => ['label' => 'Report', 'hint' => 'Reports and write-ups'],
            'presentation' => ['label' => 'Presentation', 'hint' => 'Slides and posters'],
            'simulation' => ['label' => 'Simulation', 'hint' => 'Models and simulation files'],
            'data' => ['label' => 'Data', 'hint' => 'Datasets and results'],
            'images' => ['label' => 'Images', 'hint' => 'Figures and photos'],
            'references' => ['label' => 'References', 'hint' => 'Papers and reading'],
            'other' => ['label' => 'Other', 'hint' => 'Anything else'],
        ];
        $documents = $student->files()->where('is_latest', true)->latest()->take(20)->get();
        $documentTotal = $student->files()->where('is_latest', true)->count();
        $statusAccent = [
            'draft' => 'bg-tertiary',
            'submitted' => 'bg-info',
            'reviewed' => 'bg-success',
            'accepted' => 'bg-success',
            'revision_needed' => 'bg-warning',
        ];
    @endphp

    <div class="max-w-5xl mx-auto"
         x-data="{
            tab: new URLSearchParams(location.search).get('tab') === 'documents' ? 'documents' : 'reports',
            category: '',
            fileName: '',
            uploading: false,
            setTab(t) {
                this.tab = t;
                const url = new URL(location.href);
                t === 'reports' ? url.searchParams.delete('tab') : url.searchParams.set('tab', t);
                history.replaceState(null, '', url);
            },
         }">

        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-5">
            <div>
                <h1 class="text-2xl font-semibold text-primary dark:text-dark-primary">Reports</h1>
                <p class="text-sm text-secondary dark:text-dark-secondary mt-1">Progress reports and the documents behind them</p>
            </div>
            <div class="flex items-center gap-3">
                <div class="seg" role="tablist" aria-label="Reports sections">
                    <button type="button" role="tab" class="press" :aria-selected="tab === 'reports'" @click="setTab('reports')">Progress reports</button>
                    <button type="button" role="tab" class="press" :aria-selected="tab === 'documents'" @click="setTab('documents')">Documents</button>
                </div>
                <a href="{{ route('reports.create', $student) }}" x-show="tab === 'reports'"
                   class="press inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[36px] px-4 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-amber-700 shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>New</span>
                </a>
            </div>
        </div>

        {{-- Progress reports --}}
        <section x-show="tab === 'reports'" x-transition.opacity.duration.150ms role="tabpanel">
            @if($reports->count() > 0)
                <ul class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border divide-y divide-border-light dark:divide-dark-border overflow-hidden">
                    @foreach($reports as $report)
                        <li>
                            <a href="{{ route('reports.show', [$student, $report]) }}" class="flex items-center gap-4 px-4 sm:px-5 py-4 min-h-[64px] hover:bg-surface dark:hover:bg-dark-surface active:bg-surface group">
                                <span class="w-2 h-2 rounded-full shrink-0 {{ $statusAccent[$report->status] ?? 'bg-tertiary' }}" aria-hidden="true"></span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate group-hover:text-accent">{{ $report->title }}</p>
                                    <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5 truncate">
                                        {{ $report->type_label }} · {{ $report->submitted_at ? 'Submitted ' . \Carbon\Carbon::parse($report->submitted_at)->format('j M Y') : 'Edited ' . \Carbon\Carbon::parse($report->updated_at)->diffForHumans() }}
                                        @if(($report->revisions_count ?? 0) > 0)
                                            · {{ $report->revisions_count }} {{ \Illuminate\Support\Str::plural('revision', $report->revisions_count) }}
                                        @endif
                                    </p>
                                </div>
                                <x-status-badge :status="$report->status" size="sm" />
                                <svg class="w-4 h-4 text-tertiary dark:text-dark-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if($reports->hasPages())
                    <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <p class="text-xs text-secondary dark:text-dark-secondary">{{ $reports->firstItem() }}–{{ $reports->lastItem() }} of {{ $reports->total() }}</p>
                        {{ $reports->appends(['search' => request()->search])->links() }}
                    </div>
                @endif
            @else
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-6 py-14 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-accent/10 dark:bg-dark-accent-light flex items-center justify-center mx-auto mb-4">
                        <svg class="w-7 h-7 text-accent dark:text-dark-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <p class="text-base font-semibold text-primary dark:text-dark-primary">No reports yet</p>
                    <p class="text-sm text-secondary dark:text-dark-secondary mt-1 mb-5 max-w-xs mx-auto">Start tracking your progress by submitting your first research report.</p>
                    <a href="{{ route('reports.create', $student) }}" class="press inline-flex items-center min-h-[44px] px-5 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-amber-700">Write your first report</a>
                </div>
            @endif
        </section>

        {{-- Documents --}}
        <section x-show="tab === 'documents'" x-cloak x-transition.opacity.duration.150ms role="tabpanel" class="grid lg:grid-cols-5 gap-6">
            <form action="{{ route('files.upload', $student) }}" method="POST" enctype="multipart/form-data"
                  @submit="uploading = true"
                  class="lg:col-span-2 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6 space-y-5 self-start">
                @csrf
                <div>
                    <h2 class="text-base font-semibold text-primary dark:text-dark-primary">Upload a document</h2>
                    <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">PDF, Word, Excel, PowerPoint, ZIP or images, up to 50 MB</p>
                </div>

                <label class="flex flex-col items-center justify-center gap-2 min-h-[120px] rounded-2xl border-2 border-dashed border-border dark:border-dark-border hover:border-accent/50 bg-surface/60 dark:bg-dark-surface cursor-pointer px-4 py-5 text-center"
                       :class="fileName && 'border-accent/50 bg-accent/5'">
                    <svg class="w-7 h-7 text-tertiary dark:text-dark-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span class="text-sm font-medium text-primary dark:text-dark-primary break-all" x-text="fileName || 'Choose a file'"></span>
                    <input type="file" name="file" required class="sr-only"
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar,.jpg,.jpeg,.png,.gif"
                           @change="fileName = $event.target.files[0]?.name || ''">
                </label>

                <fieldset>
                    <legend class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Category</legend>
                    <input type="hidden" name="category" :value="category" required>
                    <div class="flex flex-wrap gap-2">
                        @foreach($categories as $value => $cat)
                            <button type="button" @click="category = '{{ $value }}'" title="{{ $cat['hint'] }}"
                                    class="press min-h-[36px] px-3 rounded-full text-xs font-medium border"
                                    :class="category === '{{ $value }}'
                                        ? 'bg-accent text-white border-accent'
                                        : 'bg-card dark:bg-dark-card text-secondary dark:text-dark-secondary border-border dark:border-dark-border hover:text-primary dark:hover:text-dark-primary'">
                                {{ $cat['label'] }}
                            </button>
                        @endforeach
                    </div>
                    <p class="text-xs text-danger dark:text-dark-danger mt-2" x-show="!category && fileName" x-cloak>Pick a category before uploading.</p>
                </fieldset>

                <div>
                    <label for="doc-description" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Description <span class="text-tertiary dark:text-dark-tertiary">(optional)</span></label>
                    <textarea id="doc-description" name="description" rows="2" class="field resize-none" placeholder="What is this document?"></textarea>
                </div>

                <button type="submit" :disabled="uploading || !category || !fileName"
                        class="press w-full inline-flex items-center justify-center gap-2 min-h-[44px] rounded-xl bg-accent text-white text-sm font-semibold hover:bg-amber-700 disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg x-show="uploading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    <span x-text="uploading ? 'Uploading…' : 'Upload document'"></span>
                </button>
            </form>

            <div class="lg:col-span-3 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden self-start"
                 x-data="{ filter: '' }">
                <div class="flex items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-primary dark:text-dark-primary">My documents</h2>
                        <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">{{ $documentTotal }} {{ \Illuminate\Support\Str::plural('file', $documentTotal) }}@if($documentTotal > 20) · showing latest 20 @endif</p>
                    </div>
                    @if($documents->isNotEmpty())
                        <select x-model="filter" aria-label="Filter by category" class="field !w-auto !py-2 !text-xs">
                            <option value="">All categories</option>
                            @foreach($categories as $value => $cat)
                                <option value="{{ $value }}">{{ $cat['label'] }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                @if($documents->isEmpty())
                    <div class="px-6 pb-12 pt-4 text-center">
                        <p class="text-sm font-medium text-primary dark:text-dark-primary">No documents yet</p>
                        <p class="text-xs text-secondary dark:text-dark-secondary mt-1">Upload your research documents to keep them in one place.</p>
                    </div>
                @else
                    <ul class="divide-y divide-border-light dark:divide-dark-border border-t border-border-light dark:border-dark-border">
                        @foreach($documents as $file)
                            @php $cat = $file->category && isset($categories[$file->category]) ? $file->category : 'other'; @endphp
                            <li x-show="!filter || filter === '{{ $cat }}'" class="flex items-center gap-3 px-5 py-3 min-h-[60px]">
                                <div class="w-10 h-10 rounded-xl bg-surface dark:bg-dark-surface flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 text-secondary dark:text-dark-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $file->original_name }}</p>
                                    <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5 truncate">
                                        {{ $categories[$cat]['label'] }} · {{ $file->sizeForHumans() }} · {{ \Carbon\Carbon::parse($file->created_at)->format('j M Y') }}
                                        @if($file->description) · {{ $file->description }} @endif
                                    </p>
                                </div>
                                <a href="{{ route('files.download', [$student, $file]) }}" class="press w-10 h-10 inline-flex items-center justify-center rounded-xl text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary hover:bg-surface dark:hover:bg-dark-surface" aria-label="Download {{ $file->original_name }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                </a>
                                <button type="button" onclick="deleteFile({{ $file->id }})" class="press w-10 h-10 inline-flex items-center justify-center rounded-xl text-secondary dark:text-dark-secondary hover:text-danger hover:bg-danger/10" aria-label="Delete {{ $file->original_name }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>
@push('scripts')
<script>
async function deleteFile(fileId) {
    if (!confirm('Delete this document? This cannot be undone.')) return;

    try {
        await axios.delete(`/students/{{ $student->id }}/files/${fileId}`);
        location.reload();
    } catch (error) {
        alert('Failed to delete document');
    }
}
</script>
@endpush
</x-layouts.app>
