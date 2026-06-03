<?php

namespace App\Swagger\Paths;

/**
 * @OA\PathItem(path="/api")
 */
class AllPaths
{
    // ==================== AUTHENTICATION (PUBLIC) ====================

    /**
     * @OA\Post(
     *     path="/api/login",
     *     summary="User login",
     *     tags={"Authentication"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email", example="student.test@gmail.com"),
     *             @OA\Property(property="password", type="string", format="password", example="123456")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Login successful"),
     *     @OA\Response(response=401, description="Invalid credentials")
     * )
     */
    public function login() {}

    /**
     * @OA\Post(
     *     path="/api/login-google",
     *     summary="Login with Google",
     *     tags={"Authentication"},
     *     @OA\Response(response=200, description="Login successful")
     * )
     */
    public function loginGoogle() {}

    /**
     * @OA\Post(
     *     path="/api/refresh-token",
     *     summary="Refresh token",
     *     tags={"Authentication"},
     *     @OA\Response(response=200, description="Token refreshed")
     * )
     */
    public function refreshToken() {}

    /**
     * @OA\Post(
     *     path="/api/send-otp",
     *     summary="Send OTP",
     *     tags={"Authentication"},
     *     @OA\Response(response=200, description="OTP sent")
     * )
     */
    public function sendOtp() {}

    /**
     * @OA\Post(
     *     path="/api/auth/verify-otp",
     *     summary="Verify OTP",
     *     tags={"Authentication"},
     *     @OA\Response(response=200, description="OTP verified")
     * )
     */
    public function verifyOtp() {}

    /**
     * @OA\Post(
     *     path="/api/password-reset",
     *     summary="Reset password",
     *     tags={"Authentication"},
     *     @OA\Response(response=200, description="Password reset")
     * )
     */
    public function passwordReset() {}

    // ==================== AUTHENTICATION (PROTECTED) ====================

    /**
     * @OA\Post(
     *     path="/api/logout",
     *     summary="User logout",
     *     tags={"Authentication"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Logout successful")
     * )
     */
    public function logout() {}

    /**
     * @OA\Get(
     *     path="/api/user",
     *     summary="Get current user info",
     *     tags={"Authentication"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Success")
     * )
     */
    public function user() {}

    /**
     * @OA\Get(
     *     path="/api/my-classes-teacher",
     *     summary="Get teacher's classes",
     *     tags={"Authentication"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function myClassesTeacher() {}

    /**
     * @OA\Get(
     *     path="/api/my-class-student",
     *     summary="Get student's classes",
     *     tags={"Authentication"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function myClassStudent() {}

    /**
     * @OA\Get(
     *     path="/api/me/permissions",
     *     summary="Get my permissions",
     *     tags={"Authentication"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function mePermissions() {}

    // ==================== COURSES ====================

    /**
     * @OA\Get(
     *     path="/api/courses",
     *     summary="Get list of courses",
     *     tags={"Courses"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getCourses() {}

    /**
     * @OA\Get(
     *     path="/api/courses/{course}",
     *     summary="Get course detail",
     *     tags={"Courses"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="course", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getCourse() {}

    // ==================== CLASSES ====================

    /**
     * @OA\Get(
     *     path="/api/classes",
     *     summary="Get list of classes",
     *     tags={"Classes"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getClasses() {}

    /**
     * @OA\Get(
     *     path="/api/classes/{class}",
     *     summary="Get class detail",
     *     tags={"Classes"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="class", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getClass() {}

    // ==================== LESSONS ====================

    /**
     * @OA\Get(
     *     path="/api/lessons",
     *     summary="Get list of lessons",
     *     tags={"Lessons"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getLessons() {}

    /**
     * @OA\Get(
     *     path="/api/lessons/{lesson}",
     *     summary="Get lesson detail",
     *     tags={"Lessons"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="lesson", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getLesson() {}

    // ==================== ASSIGNMENTS ====================

    /**
     * @OA\Get(
     *     path="/api/assignments/{assignment}",
     *     summary="Get assignment detail",
     *     tags={"Assignments"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="assignment", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getAssignment() {}

    // ==================== STUDENT SUBMISSIONS ====================

    /**
     * @OA\Get(
     *     path="/api/my-submissions",
     *     summary="Get my submissions",
     *     tags={"Student Submissions"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function mySubmissions() {}

    /**
     * @OA\Post(
     *     path="/api/assignments/{assignment}/start",
     *     summary="Start an assignment",
     *     tags={"Student Submissions"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="assignment", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Started successfully")
     * )
     */
    public function startAssignment() {}

    /**
     * @OA\Post(
     *     path="/api/assignments/{assignment}/submit",
     *     summary="Submit an assignment",
     *     tags={"Student Submissions"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="assignment", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"answers"},
     *             @OA\Property(
     *                 property="answers",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="question_id", type="integer"),
     *                     @OA\Property(property="selected_option_id", type="integer", nullable=true),
     *                     @OA\Property(property="answer_text", type="string", nullable=true)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Submitted successfully")
     * )
     */
    public function submitAssignment() {}

    /**
     * @OA\Post(
     *     path="/api/assignments/{assignment}/auto-save",
     *     summary="Auto save assignment",
     *     tags={"Student Submissions"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="assignment", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Auto-saved successfully")
     * )
     */
    public function autoSave() {}

    // ==================== STUDENTS ====================

    /**
     * @OA\Get(
     *     path="/api/students/available-for-class/{classId}",
     *     summary="Get available students for class",
     *     tags={"Students"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="classId", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function availableStudents() {}

    // ==================== TEACHERS ====================

    /**
     * @OA\Get(
     *     path="/api/teachers",
     *     summary="Get list of teachers",
     *     tags={"Teachers"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getTeachers() {}

    // ==================== ENROLLMENTS ====================

    /**
     * @OA\Get(
     *     path="/api/enrollments",
     *     summary="Get list of enrollments",
     *     tags={"Enrollments"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getEnrollments() {}

    // ==================== ROOMS ====================

    /**
     * @OA\Get(
     *     path="/api/rooms",
     *     summary="Get list of rooms",
     *     tags={"Rooms"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getRooms() {}

    /**
     * @OA\Get(
     *     path="/api/rooms/{room}",
     *     summary="Get room detail",
     *     tags={"Rooms"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="room", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getRoom() {}

    // ==================== LESSON MATERIALS ====================

    /**
     * @OA\Get(
     *     path="/api/lessons/{id}/publish",
     *     summary="Danh sách file media",
     *     tags={"Lesson Materials"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer"),
     *         description="Lesson ID"
     *     ),
     *     @OA\Response(response=200, description="Successful")
     * )
     */
    public function getLessonMaterials() {}

    /**
     * @OA\Post(
     *     path="/api/lesson-materials/upload",
     *     summary="Upload file media",
     *     tags={"Lesson Materials"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"file","lesson_id"},
     *                 @OA\Property(property="file", type="string", format="binary"),
     *                 @OA\Property(property="lesson_id", type="integer"),
     *                 @OA\Property(property="title", type="string")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Upload successful")
     * )
     */
    public function uploadLessonMaterial() {}

    /**
     * @OA\Put(
     *     path="/api/lesson-materials/{id}",
     *     summary="Cập nhật thông tin file",
     *     tags={"Lesson Materials"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="title", type="string"),
     *             @OA\Property(property="description", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Update successful")
     * )
     */
    public function updateLessonMaterial() {}

    /**
     * @OA\Delete(
     *     path="/api/lesson-materials/{id}",
     *     summary="Xóa file media",
     *     tags={"Lesson Materials"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Delete successful")
     * )
     */
    public function deleteLessonMaterial() {}
}
