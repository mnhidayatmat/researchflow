@if($students->count() === 1)
    <a href="{{ route($route, $students->first()) }}" class="btn btn-primary">{{ $label }}</a>
@elseif($students->isNotEmpty())
    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" class="relative">
        <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true" class="btn btn-primary">
            {{ $label }}
            <svg class="-mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10l4 4 4-4"/></svg>
        </button>
        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
             class="absolute left-0 top-full z-20 mt-1.5 max-h-80 w-64 overflow-y-auto rounded-xl border border-black/[0.08] bg-card p-1 shadow-lg shadow-black/10 dark:border-white/10 dark:bg-dark-border sm:left-auto sm:right-0">
            <p class="px-2.5 pb-1 pt-1.5 text-xs text-secondary dark:text-dark-secondary">For which student?</p>
            @foreach($students as $student)
                <a href="{{ route($route, $student) }}" class="side-item"><span class="truncate">{{ $student->user->name }}</span></a>
            @endforeach
        </div>
    </div>
@endif
