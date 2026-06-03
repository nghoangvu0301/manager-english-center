 <?php

// namespace App\Http\Controllers\API;

// use App\Http\Controllers\Controller;
// use App\Models\LessonMaterial;
// // use App\Services\CloudinaryUploadService;
// use App\Services\LocalUploadService;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Auth;

// class LessonMaterialController extends Controller
// {
//     protected $uploader;

//     public function __construct(LocalUploadService $uploader)
//     {
//         $this->uploader = $uploader;
//     }
//     public function storeWithUpload(Request $request)
//     {
//         $request->validate([
//             'lesson_id' => 'required|exists:lessons,id',
//             'title'     => 'nullable|string|max:255',
//             'file'      => 'required|file|max:102400', // 100MB
//         ]);

//         try {
//             $uploaded = $this->uploader->upload($request->file('file'), [
//                 'folder' => 'english-center/lessons/' . $request->lesson_id
//             ]);

//             $material = LessonMaterial::create([
//                 'lesson_id'         => $request->lesson_id,
//                 'title'             => $request->title ?? $uploaded['original_filename'],
//                 'file_url'          => $uploaded['url'],
//                 'public_id'         => $uploaded['public_id'],
//                 'original_filename' => $uploaded['original_filename'],
//                 'file_extension'    => $uploaded['format'],
//                 'file_size'         => $uploaded['bytes'],
//                 'mime_type'         => $uploaded['mime_type'],
//                 'resource_type'     => $uploaded['resource_type'],
//                 'uploaded_by'       => Auth::id(),
//             ]);

//             return response()->json([
//                 'success' => true,
//                 'message' => 'Tải lên thành công!',
//                 'data' => $material->load('uploadedBy')
//             ], 201);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'success' => false,
//                 'message' => 'Upload thất bại: ' . $e->getMessage()
//             ], 500);
//         }
//     }

//     public function update(Request $request, $id)
//     {
//         $request->validate([
//             'title' => 'required|string|max:255',
//         ]);

//         $material = LessonMaterial::findOrFail($id);

//         $material->update([
//             'title' => $request->title
//         ]);

//         return response()->json([
//             'success' => true,
//             'message' => 'Cập nhật tiêu đề thành công!',
//             'data' => $material->fresh()->load('uploadedBy')
//         ]);
//     }

//     public function destroy($id, CloudinaryUploadService $uploader)
//     {
//         $material = LessonMaterial::findOrFail($id);

//         if ($material->public_id) {
//             $uploader->delete($material->public_id, $material->resource_type);
//         }

//         $material->delete();

//         return response()->json([
//             'success' => true,
//             'message' => 'Đã xóa tài liệu thành công!'
//         ]);
//     }
// }
