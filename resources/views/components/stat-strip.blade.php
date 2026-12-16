@props(['items'])

<dl {{ $attributes->merge(['class' => 'panel grid grid-cols-2 lg:grid-cols-4']) }}>
    @foreach($items as $i => $item)
        <div class="relative px-4 py-4 sm:px-5 {{ isset($item['href']) ? 'hover:bg-surface dark:hover:bg-dark-surface' : '' }} {{ $i >= 2 ? 'border-t border-border lg:border-t-0 dark:border-dark-border' : '' }}">
            @if($i > 0)
                <span class="absolute inset-y-4 left-0 w-px bg-border dark:bg-dark-border {{ $i === 2 ? 'hidden lg:block' : '' }}" aria-hidden="true"></span>
            @endif
            <dt class="text-[13px] leading-[18px] text-secondary dark:text-dark-secondary">
                @isset($item['href'])<a href="{{ $item['href'] }}" class="after:absolute after:inset-0">{{ $item['label'] }}</a>@else{{ $item['label'] }}@endisset
            </dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums text-primary dark:text-dark-primary" @isset($item['title']) title="{{ $item['title'] }}" @endisset>{{ $item['value'] }}</dd>
        </div>
    @endforeach
</dl>
