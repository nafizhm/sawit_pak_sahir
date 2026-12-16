<?php

namespace App\Support;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

final class AttachmentStorage
{
    public static function readableDisk(string $path): FilesystemAdapter
    {
        $attachmentsDisk = Storage::disk('attachments');
        $attachmentsExists = $attachmentsDisk->exists($path);
        $legacyDisk = Storage::disk('local');
        $legacyExists = $legacyDisk->exists($path);
        $disk = $attachmentsExists ? $attachmentsDisk : ($legacyExists ? $legacyDisk : $attachmentsDisk);
        $exists = $attachmentsExists || $legacyExists;
        $absolutePath = $exists ? $disk->path($path) : null;

        Log::log($exists ? 'info' : 'warning', 'Attachment storage lookup', [
            'relative_path' => $path,
            'attachments_root' => config('filesystems.disks.attachments.root'),
            'attachments_exists' => $attachmentsExists,
            'legacy_root' => config('filesystems.disks.local.root'),
            'legacy_exists' => $legacyExists,
            'selected_disk' => $attachmentsExists ? 'attachments' : ($legacyExists ? 'local' : 'attachments'),
            'size_bytes' => $exists ? $disk->size($path) : null,
            'mime_type' => $exists ? $disk->mimeType($path) : null,
            'sha256' => $absolutePath && is_file($absolutePath) ? hash_file('sha256', $absolutePath) : null,
        ]);

        return $disk;
    }
}
