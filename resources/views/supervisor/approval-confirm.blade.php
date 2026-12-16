<x-layouts.guest :title="$approving ? 'Approve Request' : 'Decline Request'">
    <div class="mb-8 text-center">
        <h1 class="text-2xl font-semibold text-primary">
            {{ $approving ? 'Approve this student?' : 'Decline this student?' }}
        </h1>
        <p class="mt-2 text-sm text-secondary">
            <strong>{{ $studentName }}</strong>{{ $programme ? " ({$programme})" : '' }} has named you as their {{ $roleLabel }}.
        </p>
    </div>

    <div class="bg-white rounded-2xl border border-border p-6 text-center">
        <p class="text-sm text-secondary mb-4">
            {{ $approving ? 'They will be listed as your student and can start using their workspace.' : 'They will be removed from your student list.' }}
        </p>
        <form method="POST" action="{{ request()->fullUrl() }}">
            @csrf
            <button type="submit"
                    class="inline-flex items-center px-6 py-2.5 rounded-full text-sm font-semibold text-white active:scale-[0.97] transition-all {{ $approving ? 'bg-accent hover:bg-amber-700' : 'bg-danger hover:bg-red-700' }}">
                {{ $approving ? 'Approve student' : 'Decline request' }}
            </button>
        </form>
    </div>
</x-layouts.guest>
