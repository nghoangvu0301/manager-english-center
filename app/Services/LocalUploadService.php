<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class LocalUploadService
{
    public function uploadAudio(UploadedFile $file, string $customName, string $folderName): array
    {
        $safeName = Str::slug($customName, '_');
        $extension = $file->getClientOriginalExtension();
        $filename = $safeName . '.' . $extension;

        $targetPath = public_path('uploads/' . $folderName);

        if (!is_dir($targetPath)) {
            mkdir($targetPath, 0755, true);
        }

        if (!$file->move($targetPath, $filename)) {
            throw new \Exception('Failed to move uploaded file');
        }

        return [ 
            'url' => asset('uploads/' . $folderName . '/' . $filename),
            'public_id' => $filename,
        ];
    }

    public function uploadFile(UploadedFile $file, string $customName, string $folderName): array
    {
        $safeName = Str::slug($customName, '_');
        $extension = $file->getClientOriginalExtension();
        $filename = $safeName . '.' . $extension;

        $targetPath = public_path('uploads/' . $folderName);

        if (!is_dir($targetPath)) {
            mkdir($targetPath, 0755, true);
        }

        if (!$file->move($targetPath, $filename)) {
            throw new \Exception('Failed to move uploaded file');
        }

        return [
            'url' => asset('uploads/' . $folderName . '/' . $filename),
            'public_id' => $filename,
        ];
    }

    public function delete(string $publicId, string $folderName): bool
    {
        $path = public_path('uploads/' . $folderName . '/' . $publicId);

        if (file_exists($path)) {
            return unlink($path);
        }

        return false; 
    }
}