<?php

namespace App\Services;

use App\Models\File;
use App\Models\Folder;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class StorageService
{
    private string $disk;
    private array $allowedMimeTypes;
    private int $maxFileSize;

    public function __construct(private UserStorageService $userStorageService)
    {
        $this->disk = config('filesystems.default', 'local');
        $this->allowedMimeTypes = config('settings.storage.allowed_mime_types', [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'text/plain',
            'text/csv',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'application/zip',
            'application/x-rar-compressed',
        ]);
        $this->maxFileSize = config('settings.storage.max_file_size', 51200);
    }

    public function upload(
        UploadedFile $uploadedFile,
        Student $student,
        int $userId,
        ?int $folderId = null,
        ?string $description = null,
        ?string $category = null
    ): File {
        $this->validateFile($uploadedFile);

        $folder = $folderId ? Folder::find($folderId) : null;
        $storageOwner = $this->resolveStorageOwner($student);

        if (!$storageOwner) {
            throw new \RuntimeException('No supervisor is assigned to this student. Please contact your administrator to assign one before uploading files.');
        }

        if (!$this->userStorageService->canUseGoogleDrive($storageOwner)) {
            throw new \RuntimeException('Your assigned supervisor has not connected their Google Drive yet. Please ask them to connect Google Drive in their storage settings before uploading files.');
        }

        return File::create([
            ...$this->storeOnDrive($uploadedFile, $student, $storageOwner, $folder),
            'student_id' => $student->id,
            'folder_id' => $folder?->id,
            'uploaded_by' => $userId,
            'description' => $description,
            'category' => $category ?? $this->detectCategory($uploadedFile),
            'is_latest' => true,
        ]);
    }

    public function uploadNewVersion(
        UploadedFile $uploadedFile,
        File $parentFile,
        int $userId,
        ?string $description = null
    ): File {
        $this->validateFile($uploadedFile);

        if ($parentFile->disk !== 'google_drive' || !$parentFile->storageOwner) {
            throw new \RuntimeException('This file is not on Google Drive. New versions can only be uploaded for files stored on the supervisor\'s Google Drive.');
        }

        $stored = $this->storeOnDrive($uploadedFile, $parentFile->student, $parentFile->storageOwner, $parentFile->folder);
        $rootId = $parentFile->parent_file_id ?? $parentFile->id;

        File::where('id', $rootId)->orWhere('parent_file_id', $rootId)->update(['is_latest' => false]);

        return File::create([
            ...$stored,
            'student_id' => $parentFile->student_id,
            'folder_id' => $parentFile->folder_id,
            'uploaded_by' => $userId,
            'version' => $parentFile->version + 1,
            'parent_file_id' => $rootId,
            'description' => $description ?? $parentFile->description,
            'category' => $parentFile->category,
            'is_latest' => true,
        ]);
    }

    public function delete(File $file, bool $permanent = false): bool
    {
        if ($permanent) {
            $rootId = $file->parent_file_id ?? $file->id;

            foreach (File::where('id', $rootId)->orWhere('parent_file_id', $rootId)->get() as $version) {
                $this->deleteStoredFile($version);
                $version->forceDelete();
            }

            return true;
        }

        $file->delete();
        return true;
    }

    public function download(File $file): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        if ($file->disk !== 'google_drive') {
            return Storage::disk($file->disk)->download($file->path, $file->original_name);
        }

        return $this->userStorageService->downloadFromDrive($file->storageOwner, $file->path, $file->original_name, $file->mime_type);
    }

    public function createFolder(
        Student $student,
        string $name,
        ?int $parentId = null,
        ?string $category = null
    ): Folder {
        $parent = $parentId ? Folder::find($parentId) : null;
        $path = $parent ? $parent->path . '/' . $name : "files/{$student->id}/{$name}";

        Storage::disk($this->disk)->makeDirectory($path);

        return Folder::create([
            'student_id' => $student->id,
            'parent_id' => $parentId,
            'name' => $name,
            'path' => $path,
            'category' => $category ?? 'other',
        ]);
    }

    public function deleteFolder(Folder $folder, bool $recursive = true): bool
    {
        if ($recursive) {
            foreach ($folder->files as $file) {
                $this->delete($file, true);
            }

            foreach ($folder->children as $child) {
                $this->deleteFolder($child, true);
            }
        }

        Storage::disk($this->disk)->deleteDirectory($folder->path);

        return $folder->delete();
    }

    public function createDefaultFolders(Student $student): void
    {
        $categories = [
            ['name' => 'Proposals', 'slug' => 'proposal'],
            ['name' => 'Progress Reports', 'slug' => 'reports'],
            ['name' => 'Thesis Drafts', 'slug' => 'thesis'],
            ['name' => 'Simulations', 'slug' => 'simulation'],
            ['name' => 'Data & Results', 'slug' => 'data'],
            ['name' => 'Images & Figures', 'slug' => 'images'],
            ['name' => 'References', 'slug' => 'references'],
        ];

        $existing = $student->folders()->pluck('category');

        foreach ($categories as $category) {
            if ($existing->contains($category['slug'])) {
                continue;
            }

            $this->createFolder($student, $category['name'], null, $category['slug']);
        }
    }

    private function storeOnDrive(UploadedFile $uploadedFile, Student $student, User $storageOwner, ?Folder $folder): array
    {
        return [
            'storage_owner_id' => $storageOwner->id,
            'name' => $uploadedFile->getClientOriginalName(),
            'original_name' => $uploadedFile->getClientOriginalName(),
            'mime_type' => $uploadedFile->getMimeType(),
            'size' => $uploadedFile->getSize(),
            'disk' => 'google_drive',
            'path' => $this->userStorageService->storeOnDrive($uploadedFile, $student, $storageOwner, $this->driveSegments($folder)),
        ];
    }

    private function deleteStoredFile(File $file): void
    {
        if ($file->disk === 'google_drive') {
            $this->userStorageService->deleteFromDrive($file->storageOwner, $file->path);

            return;
        }

        Storage::disk($file->disk)->delete($file->path);
    }

    private function driveSegments(?Folder $folder): array
    {
        $segments = $folder ? array_values(array_filter(explode('/', $folder->path))) : [];

        return ['files', ...(count($segments) >= 2 ? array_slice($segments, 2) : $segments)];
    }

    private function resolveStorageOwner(Student $student): ?User
    {
        return $student->supervisor ?: $student->cosupervisor;
    }

    private function validateFile(UploadedFile $file): void
    {
        if ($file->getSize() > $this->maxFileSize * 1024) {
            throw new \InvalidArgumentException("File size exceeds maximum allowed of {$this->maxFileSize} KB");
        }

        if (!in_array($file->getMimeType(), $this->allowedMimeTypes)) {
            throw new \InvalidArgumentException("File type {$file->getMimeType()} is not allowed");
        }
    }

    private function detectCategory(UploadedFile $file): string
    {
        $mimeType = $file->getMimeType();

        return match (true) {
            str_starts_with($mimeType, 'image/') => 'images',
            str_contains($mimeType, 'excel') || str_contains($mimeType, 'spreadsheet') => 'data',
            str_contains($mimeType, 'powerpoint') || str_contains($mimeType, 'presentation') => 'presentation',
            default => 'other',
        };
    }
}
