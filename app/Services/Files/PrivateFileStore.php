<?php

namespace App\Services\Files;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileStore
{
    private const DISK = 'local';

    // Stores an uploaded file on the private disk and returns the entry kept on the record.
    public function put(UploadedFile $file, string $directory): array
    {
        return [
            'name' => $file->getClientOriginalName(),
            'path' => $file->store($directory, self::DISK),
            'disk' => self::DISK,
            'size' => $file->getSize(),
            'type' => strtoupper($file->getClientOriginalExtension()),
            'uploaded_at' => now()->toDateTimeString(),
        ];
    }

    // Deletes a stored file from whichever disk holds it.
    public function delete(array|string|null $document): void
    {
        $path = is_array($document) ? ($document['path'] ?? null) : $document;

        if (! $path) {
            return;
        }

        Storage::disk($this->diskFor($path))->delete($path);
    }

    // Sends a stored file to the browser, inline or as a download, only from the expected folders.
    public function respond(array|string $document, array $allowedFolders, bool $download = false): StreamedResponse
    {
        $path = is_array($document) ? ($document['path'] ?? '') : $document;
        $name = is_array($document) ? ($document['name'] ?? basename($path)) : basename($path);

        abort_if($path === '' || str_contains($path, '..'), 404);
        abort_unless(collect($allowedFolders)->contains(fn ($folder) => str_starts_with($path, $folder)), 404);

        $disk = $this->diskFor($path);

        abort_unless(Storage::disk($disk)->exists($path), 404);

        return $download ? Storage::disk($disk)->download($path, $name) : Storage::disk($disk)->response($path, $name);
    }

    // Picks the private disk, or the public disk for older files that have not been moved yet.
    private function diskFor(string $path): string
    {
        return Storage::disk(self::DISK)->exists($path) ? self::DISK : 'public';
    }
}