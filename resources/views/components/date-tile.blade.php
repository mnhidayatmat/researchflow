@props(['date'])

<span class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-[10px] bg-surface dark:bg-dark-surface">
    <span class="text-[11px] font-semibold leading-3 text-danger dark:text-dark-danger">{{ $date->format('M') }}</span>
    <span class="mt-0.5 text-[17px] font-semibold leading-5 tabular-nums text-primary dark:text-dark-primary">{{ $date->format('j') }}</span>
</span>
