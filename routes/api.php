<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CenterInfoController;
use App\Http\Controllers\API\ClassController;
use App\Http\Controllers\API\ClassScheduleController;
use App\Http\Controllers\API\ClassTrackingController;
use App\Http\Controllers\API\CmsContentController;
use App\Http\Controllers\API\ContactController;
use App\Http\Controllers\API\CourseController;
use App\Http\Controllers\API\EnrollmentController;
use App\Http\Controllers\API\FeedbackController;
use App\Http\Controllers\API\InvoiceController;
use App\Http\Controllers\API\MediaController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\PaymentController;
use App\Http\Controllers\API\PostController;
use App\Http\Controllers\API\RoomController;
use App\Http\Controllers\API\StudentController;
use App\Http\Controllers\API\TeacherController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\RoleController;
use App\Http\Controllers\API\PermissionController;
use App\Http\Controllers\API\LessonController;
use App\Http\Controllers\API\AssignmentController;
use App\Http\Controllers\API\AssignmentSetController;
use App\Http\Controllers\API\StudentAssignmentSubmissionController;
use App\Http\Controllers\API\QuestionController;
use App\Http\Controllers\API\QuestionOptionController;
use App\Http\Controllers\API\EmployeeController;
use App\Http\Controllers\API\OtpController;


// ==================== PUBLIC ROUTES ====================
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/login-google', [AuthController::class, 'loginGoogle'])->middleware('throttle:5,1');
Route::post('/refresh-token', [AuthController::class, 'refreshToken'])->middleware('throttle:5,1');

// OTP routes
Route::post('/send-otp', [OtpController::class, 'sendOtp'])->middleware('throttle:5,1');
Route::post('/auth/verify-otp', [OtpController::class, 'verifyOtp']);

// Password reset routes
Route::post('/password-reset', [UserController::class, 'resetPassword'])->middleware('throttle:5,1');


// ==================== PROTECTED ROUTES (cần auth:sanctum) ====================
Route::middleware('auth:sanctum')->group(function () {

    // ========== AUTH ROUTES (Ai đăng nhập cũng dùng được) ==========
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', [AuthController::class, 'user']);
    Route::get('/my-classes-teacher', [UserController::class, 'myClassesForTeacher']);
    Route::get('/my-class-student', [UserController::class, 'myClassForStudent']);

    // ========== API CÔNG KHAI (Ai đăng nhập cũng xem được) ==========
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{course}', [CourseController::class, 'show']);
    Route::get('/classes', [ClassController::class, 'index']);
    Route::get('/classes/{class}', [ClassController::class, 'show']);
    Route::get('/lessons', [LessonController::class, 'index']);
    Route::get('/lessons/{lesson}', [LessonController::class, 'show']);
    Route::get('/assignments/{assignment}', [AssignmentController::class, 'show']);
    Route::get('/my-submissions', [StudentAssignmentSubmissionController::class, 'index']);
    Route::get('/students/available-for-class/{classId}', [StudentController::class, 'availableForClass']);

    // ========== QUẢN LÝ USER (Chỉ admin - cần permission 'manage users') ==========
    Route::middleware(['permission:manage users'])->group(function () {
        Route::apiResource('users', UserController::class);
        Route::apiResource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::apiResource('permissions', PermissionController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('/users/{userId}/roles', [RoleController::class, 'updateUserRoles']);
        Route::post('/users/{userId}/permissions', [PermissionController::class, 'assignPermission']);
        Route::post('/users/{userId}/revokepermission', [PermissionController::class, 'revokePermission']);
        Route::get('/users/{userId}/roles', [UserController::class, 'getRoles']);
        Route::get('/users/{userId}/permissions', [UserController::class, 'getPermissions']);
        Route::get('/me/permissions', [UserController::class, 'mePermissions']);
        Route::get('/permissions', [PermissionController::class, 'index']);
        Route::apiResource('employees', EmployeeController::class);
    });

    // ========== QUẢN LÝ COURSE (Cần permission 'add courses', 'edit courses', 'delete courses') ==========
    Route::post('/courses', [CourseController::class, 'store'])->middleware('permission:add courses');
    Route::put('/courses/{course}', [CourseController::class, 'update'])->middleware('permission:edit courses');
    Route::delete('/courses/{course}', [CourseController::class, 'destroy'])->middleware('permission:delete courses');

    // ========== QUẢN LÝ CLASS (Cần permission 'add classes', 'edit classes', 'delete classes') ==========
    Route::post('/classes', [ClassController::class, 'store'])->middleware('permission:add classes');
    Route::put('/classes/{class}', [ClassController::class, 'update'])->middleware('permission:edit classes');
    Route::delete('/classes/{class}', [ClassController::class, 'destroy'])->middleware('permission:delete classes');

    // Quản lý lịch học và điểm danh (cần permission 'manage teacher schedules', 'track classes')
    Route::apiResource('class-schedules', ClassScheduleController::class)->middleware('permission:manage teacher schedules');
    Route::apiResource('class-trackings', ClassTrackingController::class)->middleware('permission:track classes');

    // ========== QUẢN LÝ LESSON (Cần permission 'manage lessons') ==========
    Route::middleware(['permission:manage lessons'])->group(function () {
        Route::post('/lessons', [LessonController::class, 'store']);
        Route::put('/lessons/{lesson}', [LessonController::class, 'update']);
        Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy']);
        Route::post('/lessons/{id}/publish', [LessonController::class, 'publish']);
        Route::patch('/lessons/{id}/toggle-visibility', [LessonController::class, 'toggleVisibility']);
    });

    // ========== QUẢN LÝ ASSIGNMENT (Cần permission 'manage assignments') ==========
    Route::middleware(['permission:manage assignments'])->group(function () {
        Route::apiResource('assignment-sets', AssignmentSetController::class);
        Route::apiResource('assignments', AssignmentController::class)->except(['index', 'show']);
        Route::post('/lessons/{lesson}/assignments/attach', [AssignmentController::class, 'attach']);
        Route::get('/assignments/{assignment}/students-progress', [AssignmentController::class, 'getStudentsProgressByAssignment']);
        Route::get('/assignments/submission/{submission}/for-grading', [AssignmentController::class, 'getSubmissionForGrading']);
        Route::post('/assignments/submission/{submission}/save-feedback', [AssignmentController::class, 'saveFeedback']);
        Route::apiResource('questions', QuestionController::class);
        Route::apiResource('question-options', QuestionOptionController::class);
    });

    // ========== QUẢN LÝ STUDENT (Cần permission 'add students', 'edit students', 'delete students') ==========
    Route::post('/students', [StudentController::class, 'store'])->middleware('permission:add students');
    Route::put('/students/{student}', [StudentController::class, 'update'])->middleware('permission:edit students');
    Route::delete('/students/{student}', [StudentController::class, 'destroy'])->middleware('permission:delete students');

    // Quản lý giáo viên (cần permission 'manage teachers')
    Route::apiResource('teachers', TeacherController::class)->middleware('permission:manage teachers');

    // Quản lý ghi danh (cần permission 'manage class enrollments')
    Route::apiResource('enrollments', EnrollmentController::class)->middleware('permission:manage class enrollments');

    // Quản lý phản hồi, thanh toán, hóa đơn
    Route::apiResource('feedbacks', FeedbackController::class);
    Route::apiResource('payments', PaymentController::class);
    Route::apiResource('invoices', InvoiceController::class);

    // ========== QUẢN LÝ CMS (Cần permission tương ứng) ==========
    Route::apiResource('posts', PostController::class);
    Route::apiResource('contacts', ContactController::class);
    Route::apiResource('cms-contents', CmsContentController::class);
    Route::apiResource('notifications', NotificationController::class);
    Route::apiResource('center-infos', CenterInfoController::class);

    // ========== QUẢN LÝ ROOM (Cần permission 'add rooms', 'edit rooms', 'delete rooms') ==========
    Route::post('/rooms', [RoomController::class, 'store'])->middleware('permission:add rooms');
    Route::put('/rooms/{room}', [RoomController::class, 'update'])->middleware('permission:edit rooms');
    Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->middleware('permission:delete rooms');
    Route::get('/rooms', [RoomController::class, 'index']);
    Route::get('/rooms/{room}', [RoomController::class, 'show']);

    // ========== QUẢN LÝ MEDIA (Upload file) ==========
    Route::apiResource('media', MediaController::class);
    Route::post('media/upload-image', [MediaController::class, 'storeImage']);
    Route::post('media/upload-document', [MediaController::class, 'storeDocument']);
    Route::post('media/upload-audio', [MediaController::class, 'storeAudio']);
    Route::post('media/delete-audio', [MediaController::class, 'deleteAudio']);
    Route::post('media/upload-local', [MediaController::class, 'uploadLocal']);

    // ========== HỌC VIÊN NỘP BÀI (Cần permission 'submit assignments') ==========
    Route::middleware(['permission:submit assignments'])->group(function () {
        Route::post('assignments/{assignment}/start', [StudentAssignmentSubmissionController::class, 'start']);
        Route::post('assignments/{assignment}/submit', [StudentAssignmentSubmissionController::class, 'submit']);
        Route::post('assignments/{assignment}/auto-save', [StudentAssignmentSubmissionController::class, 'autoSave']);
    });
});
