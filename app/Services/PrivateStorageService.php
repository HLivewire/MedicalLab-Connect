<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateStorageService
{
    /**
     * Store an uploaded file on the private local disk with a randomized UUID filename.
     *
     * @return array{disk: string, path: string, original_name: string, mime_type: string, size: int}
     */
    public function store(UploadedFile $file, string $directory): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $filename = Str::uuid()->toString().'.'.$extension;
        $folder = trim($directory, '/');
        $path = $file->storeAs($folder, $filename, 'local');

        return [
            'disk' => 'local',
            'path' => (string) $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => (int) $file->getSize(),
        ];
    }

    public function download(string $path, string $downloadName, string $disk = 'local'): StreamedResponse
    {
        abort_unless(Storage::disk($disk)->exists($path), 404, 'Document file not found.');

        return Storage::disk($disk)->download($path, $downloadName);
    }

    public function inline(string $path, string $downloadName, string $disk = 'local'): StreamedResponse
    {
        abort_unless(Storage::disk($disk)->exists($path), 404, 'Document file not found.');

        $mime = Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream';
        $safeInlineMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

        if (! in_array($mime, $safeInlineMimes, true)) {
            return Storage::disk($disk)->download($path, $downloadName);
        }

        $safeName = str_replace(['"', '\\', "\r", "\n"], '', $downloadName);

        return Storage::disk($disk)->response($path, $safeName, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function delete(?string $path, string $disk = 'local'): void
    {
        if (filled($path) && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }
}
