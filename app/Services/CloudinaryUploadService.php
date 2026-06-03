<?php

namespace App\Services;

use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class CloudinaryUploadService
{
    /**
     * Upload chung cho mọi loại file (PDF, hình ảnh, video nhỏ...)
     */
    public function upload($file, array $options = [])
    {
        $default = [
            'folder'        => 'english-center/lessons',
            'overwrite'     => true,
            'resource_type' => 'auto',
        ];

        return $this->uploadFile($file, array_merge($default, $options));
    }

    /**
     * Upload riêng cho audio – dùng resource_type = 'video' (Cloudinary quy định)
     * Đảm bảo URL phát được trực tiếp trên <audio>
     */
    public function uploadAudio($file, array $options = [])
    {
        $default = [
            'folder'        => 'english/assignment-audio',
            'overwrite'     => true,
            'resource_type' => 'video', // bắt buộc với file âm thanh
            'format'        => 'mp3',   // tự động convert nếu cần (tùy gói Cloudinary)
        ];

        return $this->uploadFile($file, array_merge($default, $options));
    }

    /**
     * Hàm chung xử lý upload – không thay đổi gì nữa, cực kỳ ổn định
     */
    private function uploadFile($file, array $options)
    {
        // Tạo tên file không trùng
        $baseName   = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $uniqueName = $baseName . '_' . time() . '_' . Str::random(8);
        $options['public_id'] = $options['public_id'] ?? $uniqueName;

        try {
            $result   = Cloudinary::uploadFile($file->getRealPath(), $options);
            $response = $result->getResponse();
            $data     = json_decode(json_encode($response), true);

            return [
                'url'               => $data['secure_url'] ?? null,
                'public_id'         => $data['public_id'] ?? null,
                'bytes'             => $data['bytes'] ?? $file->getSize(),
                'format'            => $data['format'] ?? $file->getClientOriginalExtension(),
                'resource_type'     => $data['resource_type'] ?? 'raw',
                'original_filename' => $file->getClientOriginalName(),
                'mime_type'         => $file->getMimeType(),
            ];
        } catch (\Exception $e) {
            Log::error('Cloudinary upload failed: ' . $e->getMessage(), [
                'file' => $file->getClientOriginalName(),
                'options' => $options
            ]);
            throw $e;
        }
    }

    /**
     * Xóa file trên Cloudinary
     */
    public function delete(string $publicId, string $resourceType = 'raw'): bool
    {
        try {
            Cloudinary::destroy($publicId, ['resource_type' => $resourceType]);
            return true;
        } catch (\Exception $e) {
            Log::error('Cloudinary delete failed: ' . $e->getMessage(), ['public_id' => $publicId]);
            return false;
        }
    }
}