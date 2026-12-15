@php
    $isEdit = $publicationTrack->exists;
    $initialRounds = 0;
    for ($r = 1; $r <= 3; $r++) {
        if (old('rejected_' . $r . '_date', $publicationTrack->{'rejected_' . $r . '_date'}) || old('rejected_' . $r . '_reviewer_input', $publicationTrack->{'rejected_' . $r . '_reviewer_input'})) {
            $initialRounds = $r;
        }
    }
    $stageDots = [
        'draft' => 'bg-tertiary', 'submitted' => 'bg-info', 'under_review' => 'bg-warning',
        'revision_required' => 'bg-accent', 'accepted' => 'bg-success', 'published' => 'bg-success', 'rejected' => 'bg-danger',
    ];
@endphp

<div x-data="{
        stage: @js(old('stage', $publicationTrack->stage ?: 'draft')),
        quartile: @js(old('quartile', $publicationTrack->quartile) ?? ''),
        rounds: @js($initialRounds),
    }" class="space-y-4">
    <input type="hidden" name="stage" :value="stage">
    <input type="hidden" name="quartile" :value="quartile">

    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6 space-y-4">
        <textarea name="title" rows="2" required maxlength="500" autofocus placeholder="Manuscript title"
                  class="w-full bg-transparent border-0 p-0 text-lg font-semibold text-primary dark:text-dark-primary placeholder:text-tertiary focus:ring-0 focus:outline-none resize-none">{{ old('title', $publicationTrack->title) }}</textarea>
        @error('title') <p class="text-xs text-danger">{{ $message }}</p> @enderror
        <div>
            <label for="journal" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-1.5">Journal</label>
            <input id="journal" name="journal" value="{{ old('journal', $publicationTrack->journal) }}" required placeholder="e.g. Journal of Cleaner Production" class="field">
            @error('journal') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6 space-y-5">
        <div>
            <p class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Stage</p>
            <div class="flex flex-wrap gap-2">
                @foreach($stages as $value => $label)
                    <button type="button" @click="stage = @js($value)"
                            :class="stage === @js($value) ? 'bg-primary text-white border-primary dark:bg-dark-primary dark:text-dark-bg dark:border-dark-primary' : 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary border-border dark:border-dark-border hover:text-primary dark:hover:text-dark-primary'"
                            class="press inline-flex items-center gap-2 min-h-[40px] px-4 rounded-full border text-sm font-medium">
                        <span class="w-2 h-2 rounded-full {{ $stageDots[$value] ?? 'bg-tertiary' }}"></span>
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            @error('stage') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <div>
                <p class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Quartile</p>
                <div class="seg" role="tablist">
                    <button type="button" role="tab" class="press min-h-[36px]" :aria-selected="quartile === ''" @click="quartile = ''">None</button>
                    @foreach($quartiles as $value => $label)
                        <button type="button" role="tab" class="press min-h-[36px]" :aria-selected="quartile === @js($value)" @click="quartile = @js($value)">{{ $label }}</button>
                    @endforeach
                </div>
                @error('quartile') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="impact_factor" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Impact factor</label>
                <input id="impact_factor" name="impact_factor" type="number" step="0.001" min="0" inputmode="decimal" placeholder="0.000"
                       value="{{ old('impact_factor', $publicationTrack->impact_factor) }}" class="field tabular-nums">
                @error('impact_factor') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="submission_date" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Submitted on</label>
                <input id="submission_date" name="submission_date" type="date"
                       value="{{ old('submission_date', optional($publicationTrack->submission_date)->format('Y-m-d')) }}" class="field">
                @error('submission_date') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-primary dark:text-dark-primary">Rejections</h3>
                <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">Keep reviewer comments from each rejection to improve the next submission.</p>
            </div>
        </div>

        <div class="mt-4 space-y-3">
            @for($round = 1; $round <= 3; $round++)
                <div x-show="rounds >= {{ $round }}" x-transition.opacity class="rounded-xl bg-surface dark:bg-dark-surface p-4 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-medium text-primary dark:text-dark-primary">Round {{ $round }}</p>
                        <input name="rejected_{{ $round }}_date" type="date" aria-label="Rejected on (round {{ $round }})"
                               value="{{ old('rejected_' . $round . '_date', optional($publicationTrack->{'rejected_' . $round . '_date'})->format('Y-m-d')) }}"
                               class="field max-w-[11rem]">
                    </div>
                    @error('rejected_' . $round . '_date') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                    <textarea name="rejected_{{ $round }}_reviewer_input" rows="4" placeholder="Paste the reviewers' comments…" class="field leading-relaxed">{{ old('rejected_' . $round . '_reviewer_input', $publicationTrack->{'rejected_' . $round . '_reviewer_input'}) }}</textarea>
                    @error('rejected_' . $round . '_reviewer_input') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            @endfor
        </div>

        <button type="button" x-show="rounds < 3" @click="rounds++"
                class="press mt-3 inline-flex items-center gap-1.5 min-h-[40px] px-3 rounded-xl text-sm font-medium text-accent hover:bg-accent/10">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span x-text="rounds === 0 ? 'Record a rejection' : 'Add round ' + (rounds + 1)"></span>
        </button>
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-1">
        <a href="{{ route('publications.index', $student) }}" class="press inline-flex items-center justify-center min-h-[44px] px-5 rounded-xl text-sm font-medium text-secondary dark:text-dark-secondary border border-border dark:border-dark-border hover:bg-surface dark:hover:bg-dark-surface">Cancel</a>
        <button type="submit" class="press inline-flex items-center justify-center min-h-[44px] px-6 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 shadow-sm">
            {{ $isEdit ? 'Save changes' : 'Add publication' }}
        </button>
    </div>
</div>
