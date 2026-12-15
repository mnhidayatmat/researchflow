<x-layouts.app title="Storage Authentication">
    <x-slot:header>Storage</x-slot:header>

    @php
        $updateRoute = $role === 'admin' ? route('admin.settings.storage.update') : route('supervisor.storage.update');
        $testRoute = $role === 'admin' ? route('admin.settings.storage.test') : route('supervisor.storage.test');
        $currentDisk = old('storage_disk', $profile->storage_disk);
    @endphp

    <div class="max-w-2xl mx-auto" x-data="storageAuth()">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-primary dark:text-dark-primary">Storage</h1>
            <p class="text-sm text-secondary dark:text-dark-secondary mt-1">Choose where your students' report attachments and files are saved.</p>
        </div>

        @if ($errors->has('google_drive'))
            <div class="mb-6 rounded-2xl bg-danger/10 px-4 py-3 text-sm text-danger dark:text-dark-danger">
                {{ $errors->first('google_drive') }}
            </div>
        @endif

        <section class="mb-8">
            <h2 class="section-label">Google Drive</h2>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border divide-y divide-border-light dark:divide-dark-border">
                <div class="flex items-center gap-4 px-5 py-4">
                    <div class="w-10 h-10 rounded-xl bg-surface dark:bg-dark-surface flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" aria-hidden="true"><path fill="#0F9D58" d="M8.6 3h6.8l6.6 11.4-3.4 5.9z" opacity=".9"/><path fill="#4285F4" d="M2 14.4 5.4 20.3h13.2l-3.4-5.9z"/><path fill="#F4B400" d="M8.6 3 2 14.4l3.4 5.9L12 8.9z"/></svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-primary dark:text-dark-primary">Google account</p>
                        <p class="text-xs mt-0.5 {{ $isGoogleConnected ? 'text-success dark:text-dark-success' : 'text-secondary dark:text-dark-secondary' }}">
                            @if (! $hasGoogleOAuthConfig)
                                Not available — Google sign-in hasn't been set up on this server
                            @elseif ($isGoogleConnected)
                                Connected
                            @else
                                Not connected
                            @endif
                        </p>
                    </div>
                    @if ($hasGoogleOAuthConfig)
                        @if ($isGoogleConnected)
                            <form method="POST" action="{{ route('storage.google.disconnect') }}" onsubmit="return confirm('Disconnect Google Drive? New uploads will be saved on the server until you reconnect.')">
                                @csrf
                                <button type="submit" class="press px-4 py-2 rounded-full text-sm font-medium text-danger dark:text-dark-danger hover:bg-danger/10">Disconnect</button>
                            </form>
                        @else
                            <a href="{{ route('storage.google.connect') }}" class="press inline-flex items-center px-4 py-2 rounded-full text-sm font-semibold text-white bg-accent hover:bg-amber-700">Connect</a>
                        @endif
                    @endif
                </div>
                <button type="button" @click="testConnection('{{ $testRoute }}')" :disabled="testing"
                        class="w-full flex items-center justify-between gap-3 px-5 py-3.5 text-sm text-accent dark:text-dark-accent hover:bg-surface dark:hover:bg-dark-surface rounded-b-2xl disabled:opacity-60">
                    <span x-text="testing ? 'Testing…' : 'Test connection'">Test connection</span>
                    <svg class="w-4 h-4 text-tertiary dark:text-dark-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
            <div x-show="message" x-cloak x-transition.opacity class="section-note" :class="success ? '!text-success' : '!text-danger'">
                <span x-text="message"></span>
            </div>
        </section>

        <form method="POST" action="{{ $updateRoute }}" x-data="{ disk: @js($currentDisk) }">
            @csrf

            <section class="mb-8">
                <h2 class="section-label">Save files to</h2>
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border divide-y divide-border-light dark:divide-dark-border overflow-hidden">
                    <label class="flex items-center gap-4 px-5 py-4 cursor-pointer hover:bg-surface dark:hover:bg-dark-surface">
                        <input type="radio" name="storage_disk" value="local" x-model="disk" class="sr-only">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-primary dark:text-dark-primary">This server</p>
                            <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">Files stay on ResearchFlow's own storage.</p>
                        </div>
                        <svg x-show="disk === 'local'" class="w-5 h-5 text-accent dark:text-dark-accent shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </label>
                    <label class="flex items-center gap-4 px-5 py-4 {{ $isGoogleConnected ? 'cursor-pointer hover:bg-surface dark:hover:bg-dark-surface' : 'opacity-50 cursor-not-allowed' }}">
                        <input type="radio" name="storage_disk" value="google_drive" x-model="disk" class="sr-only" {{ ! $isGoogleConnected ? 'disabled' : '' }}>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-primary dark:text-dark-primary">My Google Drive</p>
                            <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">Organised into folders by student, in your own Drive.</p>
                        </div>
                        <svg x-show="disk === 'google_drive'" x-cloak class="w-5 h-5 text-accent dark:text-dark-accent shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </label>
                </div>
                @error('storage_disk')
                    <p class="section-note !text-danger">{{ $message }}</p>
                @enderror
                @if (! $isGoogleConnected)
                    <p class="section-note">Connect your Google account above to choose Google Drive.</p>
                @endif
            </section>

            <section class="mb-8">
                <h2 class="section-label">Drive folder</h2>
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-4">
                    <label for="google_drive_folder_id" class="sr-only">Drive folder ID</label>
                    <input type="text" id="google_drive_folder_id" name="google_drive_folder_id"
                           value="{{ old('google_drive_folder_id', $profile->google_drive_folder_id) }}"
                           placeholder="Folder ID (optional)"
                           autocomplete="off" spellcheck="false"
                           class="field font-mono !text-[13px]">
                </div>
                @error('google_drive_folder_id')
                    <p class="section-note !text-danger">{{ $message }}</p>
                @enderror
                <p class="section-note">Leave blank to use the top level of your Drive. ResearchFlow creates its own subfolders inside whichever folder you choose.</p>
                <details class="mt-3 px-1 group">
                    <summary class="list-none cursor-pointer inline-flex items-center gap-1 text-xs font-medium text-accent dark:text-dark-accent">
                        <svg class="w-3.5 h-3.5 transition-transform group-open:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        Where do I find the folder ID?
                    </summary>
                    <ol class="mt-3 space-y-2 text-xs leading-relaxed text-secondary dark:text-dark-secondary list-decimal pl-5">
                        <li>Open the folder in Google Drive.</li>
                        <li>Copy the last part of the address bar, after <span class="font-mono">/folders/</span>.<br>
                            <span class="font-mono text-[11px] text-tertiary dark:text-dark-tertiary break-all">drive.google.com/drive/folders/<span class="text-primary dark:text-dark-primary font-semibold">1AbCdEfGhIJkLmNoPqRs</span></span>
                        </li>
                        <li>Paste only that ID here, not the whole link.</li>
                    </ol>
                </details>
            </section>

            <div class="action-bar">
                <div class="glass flex items-center justify-end gap-2 rounded-2xl border border-border/60 dark:border-dark-border/60 p-2 shadow-soft">
                    <button type="submit" class="press px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-accent hover:bg-amber-700">Save</button>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        function storageAuth() {
            return {
                message: '',
                success: false,
                testing: false,
                async testConnection(url) {
                    this.message = '';
                    this.testing = true;
                    try {
                        const response = await axios.post(url);
                        this.success = true;
                        this.message = response.data.message;
                    } catch (error) {
                        this.success = false;
                        this.message = error.response?.data?.message || 'Connection test failed.';
                    } finally {
                        this.testing = false;
                    }
                }
            };
        }
    </script>
    @endpush
</x-layouts.app>
