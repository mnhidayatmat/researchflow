@props(['title', 'text' => null])

<div class="panel px-6 py-16 text-center">
    <p class="text-[15px] font-medium text-primary dark:text-dark-primary">{{ $title }}</p>
    @if($text)<p class="mx-auto mt-1 max-w-sm text-sm text-secondary dark:text-dark-secondary">{{ $text }}</p>@endif
    @if($slot->isNotEmpty())<div class="mt-5">{{ $slot }}</div>@endif
</div>
