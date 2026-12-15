<x-layouts.app title="Edit Publication">
    <x-slot:header>Edit Publication</x-slot:header>

    <div class="max-w-3xl">
        <nav class="flex items-center gap-1.5 text-xs text-secondary dark:text-dark-secondary mb-4">
            <a href="{{ route('publications.index', $student) }}" class="hover:text-primary dark:hover:text-dark-primary">Publications</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <span class="text-primary dark:text-dark-primary truncate">{{ $publicationTrack->title }}</span>
        </nav>

        <form method="POST" action="{{ route('publications.update', [$student, $publicationTrack]) }}">
            @csrf
            @method('PUT')
            @include('publications._form')
        </form>
    </div>
</x-layouts.app>
