<x-layouts.app title="Edit Grant">
    <x-slot:header>Edit Grant</x-slot:header>

    <form method="POST" action="{{ route('supervisor.grants.update', $grant) }}">
        @csrf
        @method('PUT')
        @include('supervisor.grants._form', ['submitLabel' => 'Save'])
    </form>

    {{-- Document forms live outside the grant form; fields reference them via the form attribute --}}
    <form id="grant-doc-upload" method="POST" action="{{ route('supervisor.grants.documents.store', $grant) }}" enctype="multipart/form-data" class="hidden">
        @csrf
    </form>
    @foreach($grant->documents as $doc)
        <form id="grant-doc-delete-{{ $doc->id }}" method="POST" action="{{ route('supervisor.grants.documents.destroy', [$grant, $doc]) }}" class="hidden"
              onsubmit="return confirm('Delete this document? This cannot be undone.');">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
</x-layouts.app>
