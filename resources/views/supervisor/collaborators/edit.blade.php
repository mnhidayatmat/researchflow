<x-layouts.app title="Edit Collaborator">
    <x-slot:header>Edit Collaborator</x-slot:header>

    <div class="mb-6">
        <a href="{{ route('supervisor.collaborators.show', $collaborator) }}" class="press inline-flex items-center gap-1 text-sm text-accent dark:text-dark-accent hover:text-amber-700 -ml-1 px-1 py-1 rounded-lg">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            {{ \Illuminate\Support\Str::limit($collaborator->name, 40) }}
        </a>
        <h1 class="mt-2 text-2xl font-semibold text-primary dark:text-dark-primary">Edit collaborator</h1>
    </div>

    <form method="POST" action="{{ route('supervisor.collaborators.update', $collaborator) }}">
        @csrf
        @method('PUT')
        @include('supervisor.collaborators._form', ['submitLabel' => 'Save Changes'])
    </form>
</x-layouts.app>
