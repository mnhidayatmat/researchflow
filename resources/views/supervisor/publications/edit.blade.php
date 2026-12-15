<x-layouts.app title="Edit Publication">
    <x-slot:header>Edit Publication</x-slot:header>

    <div class="mb-6">
        <a href="{{ route('supervisor.publications.index') }}" class="press inline-flex items-center gap-1 text-sm text-accent dark:text-dark-accent hover:text-amber-700 -ml-1 px-1 py-1 rounded-lg">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Publications
        </a>
        <h1 class="mt-2 text-2xl font-semibold text-primary dark:text-dark-primary">Edit publication</h1>
    </div>

    <form method="POST" action="{{ route('supervisor.publications.update', $publication) }}">
        @csrf
        @method('PUT')
        @include('supervisor.publications._form')
    </form>

    <form method="POST" action="{{ route('supervisor.publications.destroy', $publication) }}" class="mt-8 lg:w-1/3 lg:ml-auto"
          onsubmit="return confirm('Delete this publication record? This cannot be undone.');">
        @csrf
        @method('DELETE')
        <button type="submit" class="w-full bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-4 py-3 text-sm font-medium text-danger hover:bg-danger/5 transition-colors">Delete Publication</button>
    </form>
</x-layouts.app>
