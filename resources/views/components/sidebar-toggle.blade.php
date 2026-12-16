@props(['label' => 'Toggle sidebar'])

<button type="button" @click="toggleSidebar()" aria-label="{{ $label }}" title="{{ $label }}"
        {{ $attributes->merge(['class' => 'icon-btn']) }}>
    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <rect x="3" y="4.5" width="18" height="15" rx="3" stroke-width="1.5"/>
        <path stroke-linecap="round" stroke-width="1.5" d="M9.25 4.5v15"/>
    </svg>
</button>
