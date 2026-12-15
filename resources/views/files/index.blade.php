<x-layouts.app title="Research Vault">
    <x-slot:header>Research Vault</x-slot:header>

    @php
        $uploadCategories = ['thesis' => 'Thesis', 'manuscript' => 'Manuscript', 'proposal' => 'Proposal', 'report' => 'Report', 'simulation' => 'Simulation', 'data' => 'Data', 'images' => 'Images', 'references' => 'References', 'presentation' => 'Presentation', 'other' => 'Other'];
        $folderCategories = ['proposal' => 'Proposal', 'reports' => 'Reports', 'thesis' => 'Thesis', 'simulation' => 'Simulation', 'data' => 'Data', 'images' => 'Images', 'references' => 'References', 'presentations' => 'Presentations', 'other' => 'Other'];
        $defaultFolders = ['Proposals', 'Progress Reports', 'Thesis Drafts', 'Simulations', 'Data & Results', 'Images & Figures', 'References', 'Meeting Notes', 'Presentations'];
        $extColors = ['pdf' => 'text-danger bg-danger/10', 'doc' => 'text-info bg-info/10', 'docx' => 'text-info bg-info/10', 'xls' => 'text-success bg-success/10', 'xlsx' => 'text-success bg-success/10', 'csv' => 'text-success bg-success/10', 'ppt' => 'text-accent bg-accent/10', 'pptx' => 'text-accent bg-accent/10', 'png' => 'text-purple-600 bg-purple-500/10', 'jpg' => 'text-purple-600 bg-purple-500/10', 'jpeg' => 'text-purple-600 bg-purple-500/10'];
    @endphp

    <div class="max-w-5xl">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-5">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold text-primary dark:text-dark-primary truncate">{{ $currentFolder?->name ?? 'Research Vault' }}</h1>
                @if(empty($breadcrumbs))
                    <p class="text-sm text-secondary dark:text-dark-secondary mt-1">{{ $student->user->name }} · drafts, data and figures, with version history</p>
                @else
                <nav class="flex flex-wrap items-center gap-1 text-xs text-secondary dark:text-dark-secondary mt-1" aria-label="Folder path">
                    <a href="{{ route('files.index', $student) }}" class="hover:text-accent {{ empty($breadcrumbs) ? 'text-primary dark:text-dark-primary font-medium' : '' }}">Vault</a>
                    @foreach($breadcrumbs as $crumb)
                        <svg class="w-3 h-3 text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        <a href="{{ route('files.index', [$student, 'folder' => $crumb->id]) }}" class="hover:text-accent {{ $loop->last ? 'text-primary dark:text-dark-primary font-medium' : '' }}">{{ $crumb->name }}</a>
                    @endforeach
                </nav>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <button type="button" @click="$dispatch('open-modal-create-default-folders')" class="press inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-3.5 rounded-xl text-sm font-medium text-secondary dark:text-dark-secondary border border-border dark:border-dark-border hover:bg-surface dark:hover:bg-dark-surface hover:text-primary" title="Create default folders">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span class="hidden sm:inline">Default folders</span>
                </button>
                <button type="button" @click="$dispatch('open-modal-new-folder')" class="press inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-3.5 rounded-xl text-sm font-medium text-secondary dark:text-dark-secondary border border-border dark:border-dark-border hover:bg-surface dark:hover:bg-dark-surface hover:text-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                    New folder
                </button>
                <button type="button" @click="$dispatch('open-modal-upload')" class="press inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-4 rounded-xl text-sm font-semibold text-white bg-accent hover:bg-amber-700 shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Upload
                </button>
            </div>
        </div>

        @if($folders->count())
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 mb-5">
                @foreach($folders as $folder)
                    <div class="group relative bg-card dark:bg-dark-card border border-border dark:border-dark-border rounded-2xl hover:border-accent/30 hover:shadow-soft transition-all">
                        <a href="{{ route('files.index', [$student, 'folder' => $folder->id]) }}" class="press flex items-center gap-3 p-4 pr-11 rounded-2xl">
                            <div class="w-10 h-10 rounded-xl bg-accent/10 dark:bg-dark-accent/15 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5 text-accent dark:text-dark-accent" fill="currentColor" viewBox="0 0 24 24" opacity=".85"><path d="M3 7a2 2 0 012-2h4.586a1 1 0 01.707.293L12 7h7a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $folder->name }}</p>
                                @if($folder->category && strcasecmp($folderCategories[$folder->category] ?? $folder->category, $folder->name) !== 0)
                                    <p class="text-[11px] text-secondary dark:text-dark-secondary mt-0.5">{{ $folderCategories[$folder->category] ?? ucfirst($folder->category) }}</p>
                                @endif
                            </div>
                        </a>
                        <form method="POST" action="{{ route('folders.delete', [$student, $folder]) }}" onsubmit="return confirm('Delete “{{ addslashes($folder->name) }}” and everything inside it?')" class="absolute top-1/2 -translate-y-1/2 right-1.5">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-9 h-9 flex items-center justify-center rounded-xl text-tertiary hover:text-danger hover:bg-danger/10 sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100 transition-opacity" aria-label="Delete folder {{ $folder->name }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
            @if($files->count())
                <div class="hidden sm:grid grid-cols-[1fr_6rem_5rem_7rem_auto] gap-4 px-5 py-2.5 text-xs font-medium text-secondary dark:text-dark-secondary border-b border-border dark:border-dark-border">
                    <span>Name</span><span>Size</span><span>Version</span><span>Uploaded</span><span class="w-[5.5rem]"></span>
                </div>
            @endif
            <div class="divide-y divide-border dark:divide-dark-border">
                @forelse($files as $file)
                    @php $ext = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION)); @endphp
                    <div class="flex sm:grid sm:grid-cols-[1fr_6rem_5rem_7rem_auto] items-center gap-3 sm:gap-4 px-4 sm:px-5 py-3 hover:bg-surface/60 dark:hover:bg-dark-surface/60 transition-colors">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 text-[10px] font-bold uppercase {{ $extColors[$ext] ?? 'text-secondary bg-surface dark:bg-dark-surface' }}">{{ $ext ? \Illuminate\Support\Str::limit($ext, 4, '') : 'file' }}</div>
                            <div class="min-w-0">
                                <a href="{{ route('files.download', [$student, $file]) }}" class="block text-sm font-medium text-primary dark:text-dark-primary truncate hover:text-accent">{{ $file->original_name }}</a>
                                <p class="text-xs text-secondary dark:text-dark-secondary truncate">
                                    <span class="sm:hidden">{{ $file->sizeForHumans() }} · {{ $file->created_at->diffForHumans() }}</span>
                                    @if($file->description)<span class="sm:hidden"> · </span>{{ $file->description }}@endif
                                </p>
                            </div>
                        </div>
                        <span class="hidden sm:block text-sm text-secondary dark:text-dark-secondary tabular-nums">{{ $file->sizeForHumans() }}</span>
                        <a href="{{ route('files.versions', [$student, $file]) }}" class="hidden sm:inline-flex w-fit items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-surface dark:bg-dark-surface border border-border dark:border-dark-border text-secondary hover:text-accent hover:border-accent/30 tabular-nums" title="Version history">v{{ $file->version }}</a>
                        <span class="hidden sm:block text-xs text-secondary dark:text-dark-secondary">{{ $file->created_at->diffForHumans() }}</span>
                        <div class="flex items-center gap-1 shrink-0">
                            <a href="{{ route('files.versions', [$student, $file]) }}" class="sm:hidden w-10 h-10 flex items-center justify-center rounded-xl text-xs font-semibold text-secondary hover:text-accent" aria-label="Version history">v{{ $file->version }}</a>
                            <a href="{{ route('files.download', [$student, $file]) }}" class="press w-10 h-10 flex items-center justify-center rounded-xl text-secondary hover:text-accent hover:bg-accent/10" aria-label="Download {{ $file->original_name }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            </a>
                            <form method="POST" action="{{ route('files.destroy', [$student, $file]) }}" onsubmit="return confirm('Delete {{ addslashes($file->original_name) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="press w-10 h-10 flex items-center justify-center rounded-xl text-tertiary hover:text-danger hover:bg-danger/10" aria-label="Delete {{ $file->original_name }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <button type="button" @click="$dispatch('open-modal-upload')" class="w-full flex flex-col items-center justify-center text-center py-14 px-6 group">
                        <div class="w-16 h-16 rounded-3xl bg-gradient-to-br from-accent/15 to-accent/5 flex items-center justify-center mb-5 group-hover:scale-105 transition-transform">
                            <svg class="w-8 h-8 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        </div>
                        <h3 class="text-base font-semibold text-primary dark:text-dark-primary mb-1">{{ $currentFolder ? 'No files in this folder' : ($folders->count() ? 'No files outside folders' : 'No files yet') }}</h3>
                        <p class="text-sm text-secondary dark:text-dark-secondary max-w-sm">{{ ! $currentFolder && $folders->count() ? 'Open a folder above to see its files, or upload here.' : 'Upload drafts, data and figures here. New uploads of the same file keep earlier versions.' }}</p>
                        <span class="mt-5 inline-flex items-center min-h-[44px] px-5 rounded-xl text-sm font-semibold bg-accent text-white">Upload a file</span>
                    </button>
                @endforelse
            </div>
        </div>

        @if($files->hasPages())
            <div class="mt-4">{{ $files->links() }}</div>
        @endif
    </div>

    <x-modal name="upload" title="Upload file" :show="$errors->has('file') || $errors->has('folder_id') || $errors->has('description') || ($errors->has('category') && ! $errors->has('name'))">
        <form method="POST" action="{{ route('files.upload', $student) }}" enctype="multipart/form-data" class="space-y-5"
              x-data="{ fileName: '', fileSize: '', dragging: false, uploading: false, category: @js(old('category', '')),
                        pick(files) { if (!files || !files.length) return; this.$refs.file.files = files; this.show(files[0]); },
                        show(f) { this.fileName = f ? f.name : ''; this.fileSize = f ? (f.size > 1048576 ? (f.size / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(f.size / 1024)) + ' KB') : ''; } }"
              @submit="uploading = true">
            @csrf
            <input type="hidden" name="category" :value="category">

            <label @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; pick($event.dataTransfer.files)"
                   :class="dragging ? 'border-accent bg-accent/5' : (fileName ? 'border-success/40 bg-success/5' : 'border-border dark:border-dark-border hover:border-accent/40 hover:bg-surface dark:hover:bg-dark-surface')"
                   class="flex flex-col items-center justify-center text-center gap-2 px-6 py-8 rounded-2xl border-2 border-dashed cursor-pointer transition-colors">
                <input type="file" name="file" required x-ref="file" class="sr-only" @change="show($event.target.files[0])">
                <template x-if="!fileName">
                    <div class="flex flex-col items-center gap-2">
                        <svg class="w-8 h-8 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <p class="text-sm font-medium text-primary dark:text-dark-primary">Drop a file here or <span class="text-accent">choose one</span></p>
                        <p class="text-xs text-secondary dark:text-dark-secondary">Up to 50 MB</p>
                    </div>
                </template>
                <template x-if="fileName">
                    <div class="flex flex-col items-center gap-1">
                        <svg class="w-7 h-7 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <p class="text-sm font-medium text-primary dark:text-dark-primary break-all" x-text="fileName"></p>
                        <p class="text-xs text-secondary dark:text-dark-secondary"><span x-text="fileSize"></span> · <span class="text-accent">Change</span></p>
                    </div>
                </template>
            </label>
            @error('file') <p class="-mt-3 text-xs text-danger">{{ $message }}</p> @enderror

            <div>
                <label for="upload_folder_id" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-1.5">Save to</label>
                <select id="upload_folder_id" name="folder_id" class="field">
                    <option value="">Vault (top level)</option>
                    @foreach($folderOptions as $value => $label)
                        <option value="{{ $value }}" @selected((string) old('folder_id', $currentFolder?->id) === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('folder_id') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <p class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Category <span class="text-tertiary font-normal">(optional)</span></p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($uploadCategories as $value => $label)
                        <button type="button" @click="category = category === @js($value) ? '' : @js($value)"
                                :class="category === @js($value) ? 'bg-accent text-white border-accent' : 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary border-border dark:border-dark-border hover:text-primary'"
                                class="press min-h-[34px] px-3 rounded-full border text-xs font-medium">{{ $label }}</button>
                    @endforeach
                </div>
                @error('category') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="upload_description" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-1.5">Note <span class="text-tertiary font-normal">(optional)</span></label>
                <input id="upload_description" name="description" value="{{ old('description') }}" maxlength="500" placeholder="e.g. Chapter 2 after supervisor comments" class="field">
                @error('description') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <button type="submit" :disabled="uploading" class="press w-full inline-flex items-center justify-center gap-2 min-h-[44px] rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 disabled:opacity-70">
                <svg x-show="uploading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                <span x-text="uploading ? 'Uploading…' : 'Upload'"></span>
            </button>
        </form>
    </x-modal>

    <x-modal name="new-folder" title="New folder" :show="$errors->has('name') || $errors->has('parent_id')">
        <form method="POST" action="{{ route('files.create-folder', $student) }}" class="space-y-5" x-data="{ category: @js(old('category', '')) }">
            @csrf
            <input type="hidden" name="category" :value="category">
            <div>
                <label for="folder_name" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-1.5">Name</label>
                <input id="folder_name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="e.g. Chapter 1" class="field">
                @error('name') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="folder_parent_id" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-1.5">Inside</label>
                <select id="folder_parent_id" name="parent_id" class="field">
                    <option value="">Vault (top level)</option>
                    @foreach($folderOptions as $value => $label)
                        <option value="{{ $value }}" @selected((string) old('parent_id', $currentFolder?->id) === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('parent_id') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <p class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Category <span class="text-tertiary font-normal">(optional)</span></p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($folderCategories as $value => $label)
                        <button type="button" @click="category = category === @js($value) ? '' : @js($value)"
                                :class="category === @js($value) ? 'bg-accent text-white border-accent' : 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary border-border dark:border-dark-border hover:text-primary'"
                                class="press min-h-[34px] px-3 rounded-full border text-xs font-medium">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <button type="submit" class="press w-full inline-flex items-center justify-center min-h-[44px] rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700">Create folder</button>
        </form>
    </x-modal>

    <x-modal name="create-default-folders" title="Create default folders" subtitle="A standard set of folders for organising research files">
        <form method="POST" action="{{ route('files.create-default-folders', $student) }}" class="space-y-5">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                @foreach($defaultFolders as $name)
                    <div class="flex items-center gap-2 px-3 py-2.5 rounded-xl bg-surface dark:bg-dark-surface text-sm text-primary dark:text-dark-primary">
                        <svg class="w-4 h-4 text-accent shrink-0" fill="currentColor" viewBox="0 0 24 24" opacity=".85"><path d="M3 7a2 2 0 012-2h4.586a1 1 0 01.707.293L12 7h7a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
                        <span class="truncate">{{ $name }}</span>
                    </div>
                @endforeach
            </div>
            <button type="submit" class="press w-full inline-flex items-center justify-center min-h-[44px] rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700">Create folders</button>
        </form>
    </x-modal>
</x-layouts.app>
