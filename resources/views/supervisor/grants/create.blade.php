<x-layouts.app title="New Grant">
    <x-slot:header>New Grant</x-slot:header>

    <x-page-header title="New grant" :back="route('supervisor.grants.index')" back-label="Grants" class="mb-6" />

    <form method="POST" action="{{ route('supervisor.grants.store') }}">
        @csrf
        @include('supervisor.grants._form', ['submitLabel' => 'Create Grant'])
    </form>
</x-layouts.app>
