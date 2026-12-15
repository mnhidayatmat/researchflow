<x-layouts.app title="Edit Grant">
    <x-slot:header>Edit Grant</x-slot:header>

    <div class="mb-6">
        <a href="{{ route('supervisor.grants.show', $grant) }}" class="press inline-flex items-center gap-1 text-sm text-accent dark:text-dark-accent hover:text-amber-700 -ml-1 px-1 py-1 rounded-lg">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            {{ \Illuminate\Support\Str::limit($grant->grant_name, 40) }}
        </a>
        <h1 class="mt-2 text-2xl font-semibold text-primary dark:text-dark-primary">Edit grant</h1>
    </div>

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
