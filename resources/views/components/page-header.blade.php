@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => null])

<header {{ $attributes }}>
    @if($back)
        <a href="{{ $back }}" class="link -ml-1 mb-3 inline-flex items-center gap-0.5">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            {{ $backLabel }}
        </a>
    @endif
    <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
        <div class="min-w-0 max-w-3xl">
            <h1 class="text-primary dark:text-dark-primary">{{ $title }}</h1>
            @if($subtitle)
                <p class="mt-1 text-[15px] leading-5 text-secondary dark:text-dark-secondary">{{ $subtitle }}</p>
            @endif
        </div>
        @if($slot->isNotEmpty())
            <div class="flex shrink-0 items-center gap-2">{{ $slot }}</div>
        @endif
    </div>
</header>
