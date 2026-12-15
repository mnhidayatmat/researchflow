<x-layouts.app title="File Versions">
    <x-slot:header>Version History</x-slot:header>

    <div class="max-w-2xl">
        <nav class="flex items-center gap-1.5 text-xs text-secondary dark:text-dark-secondary mb-4">
            <a href="{{ route('files.index', [$student, 'folder' => $file->folder_id]) }}" class="hover:text-primary dark:hover:text-dark-primary">Vault</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <span class="text-primary dark:text-dark-primary truncate">{{ $file->original_name }}</span>
        </nav>

        <div class="mb-5">
            <h2 class="text-base font-semibold text-primary dark:text-dark-primary break-all">{{ $file->original_name }}</h2>
            <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">{{ $versions->count() }} {{ \Illuminate\Support\Str::plural('version', $versions->count()) }}</p>
        </div>

        <form method="POST" action="{{ route('files.upload-version', [$student, $file]) }}" enctype="multipart/form-data"
              x-data="{ fileName: '', dragging: false, uploading: false,
                        pick(files) { if (!files || !files.length) return; this.$refs.file.files = files; this.fileName = files[0].name; } }"
              @submit="uploading = true"
              class="mb-6">
            @csrf
            <label @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; pick($event.dataTransfer.files)"
                   :class="dragging ? 'border-accent bg-accent/5' : (fileName ? 'border-success/40 bg-success/5' : 'border-border dark:border-dark-border hover:border-accent/40 hover:bg-card dark:hover:bg-dark-card')"
                   class="flex items-center gap-4 p-4 rounded-2xl border-2 border-dashed cursor-pointer transition-colors">
                <input type="file" name="file" required x-ref="file" class="sr-only" @change="fileName = $event.target.files[0]?.name || ''">
                <div class="w-11 h-11 rounded-xl bg-accent/10 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate" x-text="fileName || 'Upload version {{ $versions->first()->version + 1 }}'"></p>
                    <p class="text-xs text-secondary dark:text-dark-secondary" x-text="fileName ? 'Ready to upload' : 'Drop the updated file here or choose one'"></p>
                </div>
                <button type="submit" x-show="fileName" x-cloak :disabled="uploading" @click.stop
                        class="press shrink-0 inline-flex items-center gap-2 min-h-[40px] px-4 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 disabled:opacity-70">
                    <svg x-show="uploading" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    <span x-text="uploading ? 'Uploading…' : 'Upload'"></span>
                </button>
            </label>
            @error('file') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
        </form>

        <ol class="relative">
            @foreach($versions as $version)
                <li class="relative flex gap-4 pb-4 last:pb-0">
                    @unless($loop->last)
                        <span class="absolute left-[11px] top-7 bottom-0 w-px bg-border dark:bg-dark-border" aria-hidden="true"></span>
                    @endunless
                    <span class="relative mt-1.5 w-6 h-6 rounded-full flex items-center justify-center shrink-0 {{ $version->is_latest ? 'bg-accent text-white' : 'bg-card dark:bg-dark-card border-2 border-border dark:border-dark-border' }}">
                        @if($version->is_latest)
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </span>
                    <div class="flex-1 min-w-0 bg-card dark:bg-dark-card rounded-2xl border {{ $version->is_latest ? 'border-accent/30' : 'border-border dark:border-dark-border' }} p-4 flex items-center gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-semibold text-primary dark:text-dark-primary tabular-nums">Version {{ $version->version }}</p>
                                @if($version->is_latest)
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold bg-accent/10 text-accent">Current</span>
                                @endif
                            </div>
                            <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5 truncate">
                                {{ $version->created_at->format('d M Y, g:i A') }} · {{ $version->uploader->name }} · {{ $version->sizeForHumans() }}
                            </p>
                            @if($version->original_name !== $file->original_name)
                                <p class="text-xs text-tertiary mt-0.5 truncate">{{ $version->original_name }}</p>
                            @endif
                        </div>
                        <a href="{{ route('files.download', [$student, $version]) }}" class="press w-10 h-10 flex items-center justify-center rounded-xl text-secondary hover:text-accent hover:bg-accent/10" aria-label="Download version {{ $version->version }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        </a>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</x-layouts.app>
