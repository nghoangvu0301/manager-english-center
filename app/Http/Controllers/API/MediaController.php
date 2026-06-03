<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use App\Services\LocalUploadService;  // ← THÊM

class MediaController extends Controller
{
    protected $localUploadService;

    public function __construct(LocalUploadService $localUploadService)
    {
        $this->localUploadService = $localUploadService;
    }

    // ========== UPLOAD LÊN CLOUDINARY (CLOUD) ==========

    public function storeImage(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $uploadResult = Cloudinary::upload($request->file('file')->getRealPath(), [
            'folder' => 'english-center/images'
        ]);

        $uploadedFileUrl = $uploadResult->getSecurePath();

        return response()->json([
            'success' => true,
            'message' => 'Ảnh đã được tải lên Cloudinary thành công.',
            'url' => $uploadedFileUrl
        ]);
    }

    public function storeDocument(Request $request)
    {
        $file = $request->file('file');

        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy file upload.'
            ], 400);
        }

        $uploadedFile = Cloudinary::uploadFile(
            $file->getRealPath(),
            [
                'folder' => 'english-center/documents',
                'resource_type' => 'raw',
                'format' => $file->getClientOriginalExtension(),
                'public_id' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time()
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Tài liệu đã được tải lên Cloudinary thành công.',
            'url' => $uploadedFile->getSecurePath(),
            'public_id' => $uploadedFile->getPublicId(),
        ]);
    }

    public function storeAudio(Request $request)
    {
        try {
            if (!$request->hasFile('file')) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy file'], 400);
            }

            $request->validate([
                'file' => 'required|file|mimes:mp3,wav,ogg,m4a|max:20480',
            ]);

            $options = [
                'folder' => 'english-center/audio',
                'resource_type' => 'video',
                'timeout' => 360,
            ];

            $uploadResult = Cloudinary::upload($request->file('file')->getRealPath(), $options);

            return response()->json([
                'success' => true,
                'message' => 'Audio đã được tải lên Cloudinary thành công',
                'url' => $uploadResult->getSecurePath(),
                'public_id' => $uploadResult->getPublicId(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi Server: ' . $e->getMessage()
            ], 500);
        }
    }

    // ========== UPLOAD LÊN LOCAL SERVER (LOCAL) ==========

    /**
     * Upload file lên local server (storage/app/public/uploads)
     */
    public function uploadLocal(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240', // 10MB
        ]);

        try {
            $file = $request->file('file');

            // Tạo tên file không trùng
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $timestamp = now()->format('Ymd_His');
            $customName = $originalName . '_' . $timestamp;

            // Upload lên local bằng LocalUploadService
            $uploaded = $this->localUploadService->uploadFile($file, $customName, 'local_uploads');

            return response()->json([
                'success' => true,
                'message' => 'Upload file lên local thành công!',
                'data' => [
                    'original_name' => $file->getClientOriginalName(),
                    'saved_name' => $uploaded['public_id'],
                    'url' => $uploaded['url'],
                    'size' => $file->getSize(),
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Upload thất bại: ' . $e->getMessage()
            ], 500);
        }
    }
}
