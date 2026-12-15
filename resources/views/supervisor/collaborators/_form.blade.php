@php
    $err = fn ($field) => $errors->first($field);
    $field = function ($name, $label, $opts = []) use ($collaborator, $err) {
        return [
            'name' => $name,
            'label' => $label,
            'type' => $opts['type'] ?? 'text',
            'placeholder' => $opts['placeholder'] ?? '',
            'required' => $opts['required'] ?? false,
            'autocomplete' => $opts['autocomplete'] ?? 'off',
            'value' => old($name, $collaborator->{$name}),
            'error' => $err($name),
        ];
    };
    $groups = [
        'Contact' => [
            $field('working_email', 'Working email', ['type' => 'email', 'required' => true, 'placeholder' => 'name@university.edu', 'autocomplete' => 'email']),
            $field('phone_number', 'Phone', ['type' => 'tel', 'placeholder' => '+60 12-345 6789', 'autocomplete' => 'tel']),
        ],
        'Research' => [
            $field('expertise_area', 'Expertise', ['placeholder' => 'Machine learning, policy analysis…']),
            $field('research_field', 'Field', ['placeholder' => 'Computer science, biotechnology…']),
        ],
    ];
@endphp

<div x-data="{ category: @js(old('category', $collaborator->category ?: 'academic')) }" class="grid gap-8 lg:gap-6 lg:grid-cols-3">
    <div class="space-y-8 lg:col-span-2">
        {{-- Identity --}}
        <section>
            <h3 class="section-label">Person</h3>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 space-y-4">
                <div>
                    <label for="name" class="field-label">Full name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="name" required autocomplete="off" value="{{ old('name', $collaborator->name) }}" placeholder="e.g. Prof. Dr. Aisha Rahman" class="field !text-base font-medium">
                    @if($err('name'))<p class="mt-1 text-xs text-danger">{{ $err('name') }}</p>@endif
                </div>
                <div>
                    <label for="position_title" class="field-label">Position / title</label>
                    <input type="text" name="position_title" id="position_title" value="{{ old('position_title', $collaborator->position_title) }}" placeholder="Professor, R&D Lead, Consultant…" class="field">
                </div>
                <div>
                    <span class="field-label">Category <span class="text-danger">*</span></span>
                    <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Category">
                        @foreach($categoryOptions as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="category" value="{{ $value }}" x-model="category" class="peer sr-only" required>
                                <span class="chip press peer-checked:!bg-primary peer-checked:!text-white dark:peer-checked:!bg-dark-primary dark:peer-checked:!text-dark-bg peer-focus-visible:ring-2 peer-focus-visible:ring-accent/40">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if($err('category'))<p class="mt-1 text-xs text-danger">{{ $err('category') }}</p>@endif
                </div>
                <div x-show="category === 'other'" x-transition.opacity x-cloak>
                    <label for="category_other" class="field-label">Specify category</label>
                    <input type="text" name="category_other" id="category_other" value="{{ old('category_other', $collaborator->category_other) }}" placeholder="e.g. Hospital, Foundation" class="field">
                </div>
            </div>
        </section>

        {{-- Affiliation --}}
        <section>
            <h3 class="section-label">Affiliation</h3>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 space-y-4">
                <x-university-select name="institution_name" label="University / organization" :required="true" :value="old('institution_name', $collaborator->institution_name)" placeholder="Select university / organization…" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="faculty" class="field-label">Faculty</label>
                        <input type="text" name="faculty" id="faculty" value="{{ old('faculty', $collaborator->faculty) }}" class="field">
                    </div>
                    <div>
                        <label for="department" class="field-label">Department</label>
                        <input type="text" name="department" id="department" value="{{ old('department', $collaborator->department) }}" class="field">
                    </div>
                    <div>
                        <label for="country" class="field-label">Country</label>
                        <input type="text" name="country" id="country" autocomplete="country-name" value="{{ old('country', $collaborator->country) }}" placeholder="Malaysia" class="field">
                    </div>
                </div>
            </div>
            <p class="section-note">For non-academic contacts, use the organization field for the company, agency or institute.</p>
        </section>

        @foreach($groups as $title => $fields)
            <section>
                <h3 class="section-label">{{ $title }}</h3>
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 grid gap-4 sm:grid-cols-2">
                    @foreach($fields as $f)
                        <div>
                            <label for="{{ $f['name'] }}" class="field-label">{{ $f['label'] }} @if($f['required'])<span class="text-danger">*</span>@endif</label>
                            <input type="{{ $f['type'] }}" name="{{ $f['name'] }}" id="{{ $f['name'] }}" value="{{ $f['value'] }}" placeholder="{{ $f['placeholder'] }}" autocomplete="{{ $f['autocomplete'] }}" @required($f['required']) class="field">
                            @if($f['error'])<p class="mt-1 text-xs text-danger">{{ $f['error'] }}</p>@endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <section>
            <h3 class="section-label">Notes</h3>
            <textarea name="notes" id="notes" rows="5" placeholder="Why this person is relevant, prior collaborations, grant or publication fit…"
                      class="field !rounded-2xl !px-5 !py-4 leading-relaxed">{{ old('notes', $collaborator->notes) }}</textarea>
        </section>
    </div>

    <aside class="space-y-8">
        <section class="lg:sticky lg:top-24">
            <h3 class="section-label">Suitable for</h3>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                @foreach([
                    'suitable_for_grant' => ['Grant collaborator', 'Research grants, panels and funding applications.'],
                    'suitable_for_publication' => ['Paper co-researcher', 'Co-authorship or domain support on articles.'],
                    'suggested_reviewer' => ['Suggested reviewer', 'When journals or grants ask for reviewer names.'],
                ] as $name => [$label, $hint])
                    <label class="flex items-center gap-3 px-4 py-3 cursor-pointer">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-primary dark:text-dark-primary">{{ $label }}</p>
                            <p class="text-xs text-tertiary leading-snug">{{ $hint }}</p>
                        </div>
                        <input type="hidden" name="{{ $name }}" value="0">
                        <input type="checkbox" name="{{ $name }}" value="1" role="switch" class="switch" @checked(old($name, $collaborator->{$name}))>
                    </label>
                @endforeach
            </div>
            <p class="section-note">One record per person. Category, expertise and field make it easier to shortlist collaborators and reviewers later.</p>
        </section>
    </aside>
</div>

<div class="action-bar flex justify-end">
    <div class="glass inline-flex items-center gap-1 rounded-full border border-border/70 dark:border-dark-border/70 shadow-lg shadow-black/5 p-1.5">
        <a href="{{ $collaborator->exists ? route('supervisor.collaborators.show', $collaborator) : route('supervisor.collaborators.index') }}" class="press px-4 py-2 rounded-full text-sm font-medium text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary">Cancel</a>
        <button type="submit" class="press px-5 py-2 rounded-full bg-accent text-white text-sm font-semibold shadow-sm hover:bg-amber-700">{{ $submitLabel }}</button>
    </div>
</div>
