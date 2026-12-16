<x-layouts.app title="Notifications">
    <x-slot:header>Notifications</x-slot:header>

    <div class="max-w-2xl mx-auto">
        <div class="mb-6">
            <h1 class="text-base font-semibold text-primary dark:text-dark-primary">Notifications</h1>
            <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">Alerts always appear under the bell. Choose which ones are also emailed to {{ auth()->user()->email }}.</p>
        </div>

        @unless($emailVerified)
            <p class="mb-4 px-4 py-3 rounded-xl bg-warning/10 text-sm text-primary dark:text-dark-primary">Your email address is not verified, so no alerts are emailed yet.</p>
        @endunless

        <form method="POST" action="{{ route('settings.notifications.update') }}">
            @csrf @method('PUT')
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                @foreach($categories as $key => $category)
                    <label class="flex items-center justify-between gap-4 px-5 py-3.5 cursor-pointer">
                        <span class="min-w-0">
                            <span class="block text-sm font-medium text-primary dark:text-dark-primary">{{ $category['label'] }}</span>
                            <span class="block text-xs text-secondary dark:text-dark-secondary mt-0.5">{{ $category['description'] }}</span>
                        </span>
                        <input type="checkbox" class="switch" name="email[{{ $key }}]" value="1" @checked($preferences[$key] ?? true)>
                    </label>
                @endforeach
            </div>
            <div class="flex justify-end mt-5">
                <button type="submit" class="press min-h-[44px] px-6 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700">Save</button>
            </div>
        </form>
    </div>
</x-layouts.app>
