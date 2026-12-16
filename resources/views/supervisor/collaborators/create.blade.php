<x-layouts.app title="New Collaborator">
    <x-slot:header>New Collaborator</x-slot:header>

    <x-page-header title="New collaborator" :back="route('supervisor.collaborators.index')" back-label="Collaborators" class="mb-6" />

    <form method="POST" action="{{ route('supervisor.collaborators.store') }}">
        @csrf
        @include('supervisor.collaborators._form', ['submitLabel' => 'Create Collaborator'])
    </form>
</x-layouts.app>
