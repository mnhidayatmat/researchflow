@props(['url', 'action', 'result' => null, 'title' => null])

<section x-data="aiResult({ url: @js($url), initial: @js($result?->toPayload()) })"
         {{ $attributes->merge(['class' => $title ? 'bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5' : '']) }}>
    @if($title)
        <h2 class="text-base font-semibold text-primary dark:text-dark-primary mb-3">{{ $title }}</h2>
    @endif
    <div x-show="result?.output" x-cloak class="mb-3" aria-live="polite">
        <p class="text-sm text-primary dark:text-dark-primary leading-relaxed whitespace-pre-wrap break-words" x-text="result?.output"></p>
        <p class="mt-2 text-xs text-tertiary dark:text-dark-tertiary" x-text="result?.output ? 'Written by AI on ' + new Date(result.created_at).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) + '. Check it before relying on it.' : ''"></p>
    </div>
    <button type="button" @click="generate()" :disabled="pending"
            class="press w-full min-h-[40px] px-4 rounded-xl text-sm font-medium border border-border dark:border-dark-border text-primary dark:text-dark-primary hover:bg-surface dark:hover:bg-dark-surface disabled:opacity-60"
            x-text="pending ? 'Working…' : (result?.output ? 'Update' : @js($action))">{{ $action }}</button>
    <p x-show="error" x-cloak x-text="error" class="mt-2 text-xs text-danger dark:text-dark-danger" role="alert"></p>
</section>
