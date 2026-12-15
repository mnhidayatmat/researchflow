<x-layouts.app title="Edit Publication">
    <x-slot:header>Edit Publication</x-slot:header>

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
