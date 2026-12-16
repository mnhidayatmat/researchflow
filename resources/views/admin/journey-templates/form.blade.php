<x-layouts.app title="{{ $template->exists ? 'Edit template' : 'New template' }}">
    <x-slot:header>Milestone templates</x-slot:header>

    <div class="max-w-3xl" x-data="{ stages: {{ Js::from(array_values($stages)) }} }">
        <nav class="flex items-center gap-1.5 text-xs text-secondary dark:text-dark-secondary mb-4 sm:mb-5">
            <a href="{{ route('admin.journey-templates.index') }}" class="hover:text-primary dark:hover:text-dark-primary">Milestone templates</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <span class="text-primary dark:text-dark-primary">{{ $template->exists ? $template->name : 'New template' }}</span>
        </nav>

        @if($errors->any())
            <div class="mb-4 px-4 py-3 rounded-xl bg-danger/10 text-sm text-danger">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ $template->exists ? route('admin.journey-templates.update', $template) : route('admin.journey-templates.store') }}" class="space-y-5">
            @csrf
            @if($template->exists) @method('PUT') @endif

            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="field-label">Name</label>
                    <input id="name" name="name" required maxlength="255" class="field" value="{{ old('name', $template->name) }}">
                </div>
                <div>
                    <label for="applies_to" class="field-label">Added automatically to</label>
                    <select id="applies_to" name="applies_to" class="field">
                        @foreach($appliesTo as $value => $label)
                            <option value="{{ $value }}" @selected(old('applies_to', $selected) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="sm:col-span-2 flex items-center justify-between gap-4 cursor-pointer">
                    <span class="text-sm text-primary dark:text-dark-primary">Available for new students</span>
                    <input type="checkbox" class="switch" name="is_active" value="1" @checked(old('_token') ? old('is_active') : $template->is_active)>
                </label>
            </div>

            <template x-for="(stage, s) in stages" :key="s">
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                    <div class="flex items-end gap-3 mb-4">
                        <div class="flex-1">
                            <label class="field-label" :for="`stage-${s}`" x-text="`Stage ${s + 1}`"></label>
                            <input :id="`stage-${s}`" :name="`stages[${s}][name]`" x-model="stage.name" required maxlength="255" class="field" placeholder="Stage name">
                        </div>
                        <button type="button" x-show="stages.length > 1" @click="stages.splice(s, 1)" class="press min-h-[44px] px-3 rounded-xl text-sm font-medium text-danger hover:bg-danger/10">Remove stage</button>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(milestone, m) in stage.milestones" :key="m">
                            <div class="flex gap-2">
                                <input :name="`stages[${s}][milestones][${m}][name]`" x-model="milestone.name" required maxlength="255" class="field" placeholder="Milestone" aria-label="Milestone name">
                                <input :name="`stages[${s}][milestones][${m}][week_offset]`" x-model="milestone.week_offset" type="number" min="0" max="520" class="field" style="width: 104px" placeholder="Week" aria-label="Due week after the start date">
                                <button type="button" @click="stage.milestones.splice(m, 1)" :disabled="stage.milestones.length === 1" class="press shrink-0 w-11 h-11 rounded-xl flex items-center justify-center text-tertiary hover:text-danger hover:bg-danger/10 disabled:opacity-30" aria-label="Remove milestone">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </template>
                    </div>
                    <button type="button" @click="stage.milestones.push({ name: '', week_offset: null })" class="press mt-3 min-h-[40px] px-3 rounded-xl text-sm font-medium text-accent hover:bg-accent/10">Add milestone</button>
                </div>
            </template>

            <button type="button" @click="stages.push({ name: '', milestones: [{ name: '', week_offset: null }] })" class="press min-h-[44px] px-4 rounded-xl text-sm font-medium text-accent hover:bg-accent/10">Add stage</button>
            <p class="section-note">The week is counted from the student's start date. Leave it empty for milestones without a due date.</p>

            <div class="flex justify-end gap-3">
                <x-button href="{{ route('admin.journey-templates.index') }}" variant="secondary">Cancel</x-button>
                <x-button type="submit" variant="primary">Save template</x-button>
            </div>
        </form>
    </div>
</x-layouts.app>
