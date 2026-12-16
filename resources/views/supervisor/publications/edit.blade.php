<x-layouts.app title="Edit Publication">
    <x-slot:header>Edit Publication</x-slot:header>

    <x-page-header title="Edit publication" :back="route('supervisor.publications.index')" back-label="Publications" class="mb-6" />

    <form method="POST" action="{{ route('supervisor.publications.update', $publication) }}">
        @csrf
        @method('PUT')
        @include('supervisor.publications._form')
    </form>

    <form method="POST" action="{{ route('supervisor.publications.destroy', $publication) }}" class="mt-8"
          onsubmit="return confirm('Delete this publication record? This cannot be undone.');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger -ml-4">Delete Publication</button>
    </form>
</x-layouts.app>
