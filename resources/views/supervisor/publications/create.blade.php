<x-layouts.app title="New Publication">
    <x-slot:header>New Publication</x-slot:header>

    <x-page-header title="New publication" :back="route('supervisor.publications.index')" back-label="Publications" class="mb-6" />

    <form method="POST" action="{{ route('supervisor.publications.store') }}">
        @csrf
        @include('supervisor.publications._form')
    </form>
</x-layouts.app>
