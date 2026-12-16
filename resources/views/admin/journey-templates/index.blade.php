<x-layouts.app title="Milestone templates">
    <x-slot:header>Milestone templates</x-slot:header>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-5 sm:mb-6">
        <div>
            <h2 class="text-base font-semibold text-primary dark:text-dark-primary">Milestone templates</h2>
            <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">Copied to each new student, with dates counted from their start date</p>
        </div>
        <x-button href="{{ route('admin.journey-templates.create') }}" variant="primary" size="sm" class="w-full justify-center sm:w-auto">New template</x-button>
    </div>

    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border dark:divide-dark-border">
        @forelse($templates as $template)
            <div class="flex items-center gap-4 p-4 sm:p-5">
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-sm font-semibold text-primary dark:text-dark-primary">{{ $template->name }}</p>
                        @unless($template->is_active)<x-status-badge status="inactive" size="sm" />@endunless
                    </div>
                    <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">
                        {{ $template->applies_to }} · {{ $template->stages->flatMap->milestones->count() }} milestones in {{ $template->stages->count() }} {{ Str::plural('stage', $template->stages->count()) }}@if($weeks = $template->stages->flatMap->milestones->max('week_offset')), {{ $weeks }} weeks @endif
                    </p>
                </div>
                <a href="{{ route('admin.journey-templates.edit', $template) }}" class="text-sm font-medium text-accent hover:text-amber-700">Edit</a>
                <form method="POST" action="{{ route('admin.journey-templates.destroy', $template) }}" onsubmit="return confirm('Delete this template? Students who already have its milestones keep them.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-sm font-medium text-danger hover:underline">Delete</button>
                </form>
            </div>
        @empty
            <p class="p-8 text-center text-sm text-secondary dark:text-dark-secondary">No templates yet. New students start without milestones.</p>
        @endforelse
    </div>
</x-layouts.app>
