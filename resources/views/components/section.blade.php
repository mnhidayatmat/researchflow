@props(['title', 'href' => null, 'link' => 'See all', 'count' => null])

<section {{ $attributes }}>
    <div class="flex items-baseline justify-between gap-4">
        <h2 class="section-label">{{ $title }}@if($count !== null)<span class="ml-2 font-normal tabular-nums text-secondary dark:text-dark-secondary">{{ $count }}</span>@endif</h2>
        @if($href)
            <a href="{{ $href }}" class="link shrink-0">{{ $link }}</a>
        @endif
    </div>
    {{ $slot }}
</section>
