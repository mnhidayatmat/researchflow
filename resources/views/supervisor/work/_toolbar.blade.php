@php $current = (string) request('filter', ''); @endphp

<form method="GET" action="{{ route($route) }}" x-data class="toolbar flex flex-col gap-3 lg:flex-row lg:items-center">
    @if($current !== '')<input type="hidden" name="filter" value="{{ $current }}">@endif
    <div class="-mx-4 shrink-0 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <nav class="seg" aria-label="Filter">
            @foreach($filters as $value => $label)
                <a href="{{ route($route, array_filter([...request()->only(['search', 'student']), 'filter' => $value])) }}" @if($current === (string) $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
    <div class="flex min-w-0 flex-1 items-center gap-3 lg:justify-end">
        <label class="search-field min-w-0 flex-1 lg:max-w-xs">
            <span class="sr-only">{{ $placeholder }}</span>
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
            <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ $placeholder }}" enterkeyhint="search">
        </label>
        @if($students->count() > 1)
            <select name="student" @change="$el.form.submit()" aria-label="Student" class="field max-w-[12rem] shrink-0">
                <option value="">All students</option>
                @foreach($students as $student)
                    <option value="{{ $student->id }}" @selected((int) request('student') === $student->id)>{{ $student->user->name }}</option>
                @endforeach
            </select>
        @endif
    </div>
</form>
