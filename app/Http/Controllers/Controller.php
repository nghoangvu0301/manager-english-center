<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(
 *     title="English Center API",
 *     version="1.0.0",
 *     description="API Documentation for English Center Learning Management System",
 *     @OA\Contact(
 *         email="admin@englishcenter.com",
 *         name="Admin"
 *     ),
 *     @OA\License(
 *         name="MIT",
 *         url="https://opensource.org/licenses/MIT"
 *     )
 * )
 *
 * @OA\Server(
 *     url="http://127.0.0.1:8000",
 *     description="Local Server"
 * )
 *
 * @OA\Server(
 *     url="https://your-production-domain.com",
 *     description="Production Server"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Enter token in format: Bearer {access_token}"
 * )
 *
 * @OA\Components(
 *     @OA\Schema(
 *         schema="User",
 *         type="object",
 *         @OA\Property(property="id", type="integer", example=1),
 *         @OA\Property(property="email", type="string", format="email", example="user@example.com"),
 *         @OA\Property(property="phone", type="string", example="0900000000"),
 *         @OA\Property(property="status", type="string", enum={"active", "inactive"}, example="active")
 *     ),
 *     @OA\Schema(
 *         schema="LoginRequest",
 *         type="object",
 *         required={"email", "password"},
 *         @OA\Property(property="email", type="string", format="email", example="student.test@gmail.com"),
 *         @OA\Property(property="password", type="string", format="password", example="123456")
 *     ),
 *     @OA\Schema(
 *         schema="LoginResponse",
 *         type="object",
 *         @OA\Property(property="access_token", type="string"),
 *         @OA\Property(property="token_type", type="string", example="Bearer"),
 *         @OA\Property(property="user", ref="#/components/schemas/User")
 *     ),
 *     @OA\Schema(
 *         schema="AssignmentSubmission",
 *         type="object",
 *         @OA\Property(property="id", type="integer"),
 *         @OA\Property(property="assignment_id", type="integer"),
 *         @OA\Property(property="student_id", type="integer"),
 *         @OA\Property(property="status", type="string", enum={"in_progress", "submitted", "graded"}),
 *         @OA\Property(property="started_at", type="string", format="date-time"),
 *         @OA\Property(property="submitted_at", type="string", format="date-time"),
 *         @OA\Property(property="is_late", type="boolean")
 *     ),
 *     @OA\Schema(
 *         schema="Answer",
 *         type="object",
 *         @OA\Property(property="question_id", type="integer"),
 *         @OA\Property(property="selected_option_id", type="integer", nullable=true),
 *         @OA\Property(property="answer_text", type="string", nullable=true)
 *     ),
 *     @OA\Schema(
 *         schema="SubmitRequest",
 *         type="object",
 *         required={"answers"},
 *         @OA\Property(
 *             property="answers",
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/Answer")
 *         )
 *     ),
 *     @OA\Schema(
 *         schema="SubmitResponse",
 *         type="object",
 *         @OA\Property(property="message", type="string"),
 *         @OA\Property(property="submission", ref="#/components/schemas/AssignmentSubmission")
 *     ),
 *     @OA\Schema(
 *         schema="ErrorResponse",
 *         type="object",
 *         @OA\Property(property="message", type="string"),
 *         @OA\Property(property="errors", type="object", nullable=true)
 *     )
 * )
 *
 * @OA\Tag(
 *     name="Authentication",
 *     description="API endpoints for authentication (login, logout, refresh token)"
 * )
 * @OA\Tag(
 *     name="Assignments",
 *     description="API endpoints for managing assignments"
 * )
 * @OA\Tag(
 *     name="Student Submissions",
 *     description="API endpoints for students to submit assignments"
 * )
 * @OA\Tag(
 *     name="Courses",
 *     description="API endpoints for managing courses"
 * )
 * @OA\Tag(
 *     name="Classes",
 *     description="API endpoints for managing classes"
 * )
 * @OA\Tag(
 *     name="Lessons",
 *     description="API endpoints for managing lessons"
 * )
 * @OA\Tag(
 *     name="Users",
 *     description="API endpoints for managing users (Admin only)"
 * )
 * @OA\Tag(
 *     name="Students",
 *     description="API endpoints for managing students"
 * )
 * @OA\Tag(
 *     name="Teachers",
 *     description="API endpoints for managing teachers"
 * )
 * @OA\Tag(
 *     name="Enrollments",
 *     description="API endpoints for managing class enrollments"
 * )
 * @OA\Tag(
 *     name="Rooms",
 *     description="API endpoints for managing rooms"
 * )
 * @OA\Tag(
 *     name="Media",
 *     description="API endpoints for uploading files"
 * )
 * @OA\Tag(
 *     name="Feedback",
 *     description="API endpoints for feedback and ratings"
 * )
 * @OA\Tag(
 *     name="Payments",
 *     description="API endpoints for payment management"
 * )
 *
 * @OA\PathItem(path="/api")
 */
class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
}
