<?php

namespace App\Support;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

final class AttachmentStorage
{
    public static function readableDisk(string $path): FilesystemAdapter
    {
        $attachmentsDisk = Storage::disk('attachments');

        if ($attachmentsDisk->exists($path)) {
            return $attachmentsDisk;
        }

        $legacyDisk = Storage::disk('local');

        return $legacyDisk->exists($path) ? $legacyDisk : $attachmentsDisk;
    }
}
