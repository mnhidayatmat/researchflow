<x-layouts.app title="Edit Collaborator">
    <x-slot:header>Edit Collaborator</x-slot:header>

    <x-page-header title="Edit collaborator" :back="route('supervisor.collaborators.show', $collaborator)" :back-label="Str::limit($collaborator->name, 40)" class="mb-6" />

    <form method="POST" action="{{ route('supervisor.collaborators.update', $collaborator) }}">
        @csrf
        @method('PUT')
        @include('supervisor.collaborators._form', ['submitLabel' => 'Save Changes'])
    </form>
</x-layouts.app>
