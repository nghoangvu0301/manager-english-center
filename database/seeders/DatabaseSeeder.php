<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        // Users
        DB::table('users')->insert([
            ['id' => 1, 'email' => 'admin@vutranenglish.com', 'password' => Hash::make('Admin@123'), 'phone' => '0900000001', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 20, 'email' => 'it.tranquangthang@gmail.com', 'password' => Hash::make('Teacher@123'), 'phone' => '0785413626', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 225, 'email' => 'teacher.main@vutranenglish.com', 'password' => Hash::make('Teacher@225'), 'phone' => '0900000225', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 279, 'email' => 'student.a@gmail.com', 'password' => Hash::make('Student@123'), 'phone' => '0900000279', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 223, 'email' => 'student.b@gmail.com', 'password' => Hash::make('Student@223'), 'phone' => '0900000223', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Roles
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'admin', 'guard_name' => 'api', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'teacher', 'guard_name' => 'api', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'student', 'guard_name' => 'api', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'employee', 'guard_name' => 'api', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Permissions
        $perms = ['manage users','manage courses','manage classes','manage lessons','manage assignments','manage students','manage teachers','manage payments','view reports','manage content'];
        foreach ($perms as $i => $name) {
            DB::table('permissions')->insert(['id' => $i+1, 'name' => $name, 'guard_name' => 'api', 'created_at' => now(), 'updated_at' => now()]);
        }
        for ($i = 1; $i <= 10; $i++) {
            DB::table('role_has_permissions')->insert(['permission_id' => $i, 'role_id' => 1]);
        }
        $modelType = 'App\\Models\\User';
        DB::table('model_has_roles')->insert([
            ['role_id' => 1, 'model_type' => $modelType, 'model_id' => 1],
            ['role_id' => 2, 'model_type' => $modelType, 'model_id' => 20],
            ['role_id' => 2, 'model_type' => $modelType, 'model_id' => 225],
            ['role_id' => 3, 'model_type' => $modelType, 'model_id' => 279],
            ['role_id' => 3, 'model_type' => $modelType, 'model_id' => 223],
        ]);
        // Teachers, Students, Employees
        DB::table('teachers')->insert([
            ['id' => 11, 'user_id' => 20, 'full_name' => 'Trần Quang Thắng', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 13, 'user_id' => 225, 'full_name' => 'Nguyễn Thị Bích Vân', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('students')->insert([
            ['id' => 258, 'user_id' => 223, 'full_name' => 'Trần Quang Thắng', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 279, 'user_id' => 279, 'full_name' => 'Nguyễn Văn An', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('employees')->insert([
            ['id' => 1, 'user_id' => 1, 'full_name' => 'Admin Hệ Thống', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Rooms
        DB::table('rooms')->insert([
            ['id' => 1, 'name' => 'Phòng 1', 'capacity' => 35, 'location' => 'Tầng 3', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Phòng Online', 'capacity' => 100, 'location' => 'Zoom/Google Meet', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'Phòng 2', 'capacity' => 25, 'location' => 'Tầng 2', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Courses
        DB::table('courses')->insert([
            ['id' => 1, 'name' => 'Khoá Cơ Bản', 'description' => 'Khoá học cung cấp kiến thức tiếng Anh cơ bản.', 'fee' => 3500000, 'start_date' => '2025-09-01', 'end_date' => '2025-12-31', 'type' => 'offline', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Khoá Nâng Cao', 'description' => 'Khoá học luyện thi VSTEP B2/C1.', 'fee' => 5000000, 'start_date' => '2025-10-01', 'end_date' => '2026-03-31', 'type' => 'online', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'Khoá Giải Đề', 'description' => 'Luyện giải đề VSTEP theo dạng bài thực tế.', 'fee' => 4500000, 'start_date' => '2025-12-01', 'end_date' => '2026-06-30', 'type' => 'online', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Classes
        DB::table('classes')->insert([
            ['id' => 1, 'course_id' => 3, 'name' => 'LỚP GIẢI ĐỀ ONLINE', 'start_date' => '2025-12-29', 'end_date' => '2026-03-30', 'max_students' => 35, 'teacher_id' => 13, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'course_id' => 1, 'name' => 'LỚP CƠ BẢN K01', 'start_date' => '2025-09-01', 'end_date' => '2025-12-31', 'max_students' => 30, 'teacher_id' => 11, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'course_id' => 2, 'name' => 'LỚP NÂNG CAO VSTEP', 'start_date' => '2025-10-01', 'end_date' => '2026-03-31', 'max_students' => 25, 'teacher_id' => 13, 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Class schedule
        DB::table('class_schedule')->insert([
            ['id' => 1, 'class_id' => 1, 'day_of_week' => 1, 'time_start' => '21:00:00', 'time_end' => '23:00:00', 'room_id' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'class_id' => 1, 'day_of_week' => 3, 'time_start' => '21:00:00', 'time_end' => '23:00:00', 'room_id' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'class_id' => 2, 'day_of_week' => 2, 'time_start' => '18:00:00', 'time_end' => '20:00:00', 'room_id' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Class tracking
        DB::table('class_tracking')->insert([
            ['class_id' => 1, 'teacher_id' => 13, 'date' => '2025-12-29', 'notes' => 'Buổi khai giảng', 'attendance' => json_encode(['258' => 'present', '279' => 'absent']), 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Enrollments
        DB::table('enrollments')->insert([
            ['id' => 189, 'student_id' => 258, 'class_id' => 1, 'enroll_date' => '2025-12-15', 'status' => 'enrolled', 'payment_status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 190, 'student_id' => 279, 'class_id' => 1, 'enroll_date' => '2025-12-16', 'status' => 'enrolled', 'payment_status' => 'paid', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 191, 'student_id' => 258, 'class_id' => 3, 'enroll_date' => '2025-12-20', 'status' => 'enrolled', 'payment_status' => 'paid', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Payments
        DB::table('payments')->insert([
            ['id' => 1, 'enrollment_id' => 190, 'amount' => 4500000, 'method' => 'vnpay', 'transaction_id' => 'VNP20251216001', 'status' => 'success', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'enrollment_id' => 191, 'amount' => 4500000, 'method' => 'bank_transfer', 'transaction_id' => 'TRF20251220001', 'status' => 'success', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Invoices
        DB::table('invoices')->insert([
            ['payment_id' => 1, 'student_id' => 279, 'amount' => 4500000, 'issue_date' => '2025-12-16', 'created_at' => now(), 'updated_at' => now()],
            ['payment_id' => 2, 'student_id' => 258, 'amount' => 4500000, 'issue_date' => '2025-12-20', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Feedbacks
        DB::table('feedbacks')->insert([
            ['enrollment_id' => 190, 'rating' => 5, 'comment' => 'Khoá học rất hay, giáo viên nhiệt tình.', 'submitted_at' => '2026-01-10', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Lessons
        DB::table('lessons')->insert([
            ['id' => 1, 'lesson_number' => 1, 'class_id' => 1, 'title' => 'COURSE INTRODUCTION', 'lesson_date' => '2025-12-29', 'start_time' => '21:00:00', 'end_time' => '23:00:00', 'is_published' => 1, 'created_by' => 225, 'teacher_id' => 13, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'lesson_number' => 2, 'class_id' => 1, 'title' => 'PARTS OF SPEECH', 'lesson_date' => '2026-01-05', 'start_time' => '21:00:00', 'end_time' => '23:00:00', 'is_published' => 1, 'created_by' => 225, 'teacher_id' => 13, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 16, 'lesson_number' => 1, 'class_id' => 3, 'title' => 'VSTEP OVERVIEW', 'lesson_date' => '2026-01-08', 'start_time' => '19:00:00', 'end_time' => '21:00:00', 'is_published' => 1, 'created_by' => 20, 'teacher_id' => 13, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 21, 'lesson_number' => 3, 'class_id' => 3, 'title' => 'WRITING WORKSHOP', 'lesson_date' => '2026-01-22', 'start_time' => '19:00:00', 'end_time' => '21:00:00', 'is_published' => 1, 'created_by' => 20, 'teacher_id' => 13, 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Lesson materials
        DB::table('lesson_materials')->insert([
            ['lesson_id' => 1, 'title' => 'Slide Khai Giảng', 'original_filename' => 'slide_khai_giang.pdf', 'file_extension' => 'pdf', 'file_url' => 'https://res.cloudinary.com/example/slide.pdf', 'public_id' => 'lessons/1/slide', 'uploaded_by' => 225, 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Assignment sets
        DB::table('assignment_sets')->insert([
            ['id' => 37, 'title' => 'TRẮC NGHIỆM NGỮ PHÁP', 'description' => 'Chọn loại từ đúng.', 'type' => 'multiple_choice', 'created_by' => 225, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 40, 'title' => 'Đề 1 - Cashless Payment', 'description' => null, 'type' => 'essay', 'created_by' => 20, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 41, 'title' => 'SHADOWING', 'description' => 'Thu âm và gửi link Drive.', 'type' => 'speaking', 'created_by' => 225, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 43, 'title' => 'VSTEP Reading Test 01', 'description' => '4 passages VSTEP reading.', 'type' => 'reading', 'created_by' => 225, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 109, 'title' => 'WRITING TEST2', 'description' => '60 minutes, 2 tasks.', 'type' => 'essay', 'created_by' => 20, 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Assignment set parts
        DB::table('assignment_set_parts')->insert([
            ['id' => 50, 'assignment_set_id' => 43, 'title' => 'Passage 1 - Glencorn Lodge', 'passage' => 'We always went to Ireland in June...', 'order_index' => 0],
            ['id' => 51, 'assignment_set_id' => 43, 'title' => 'Passage 2 - Olympic Champion', 'passage' => 'How does a person become an Olympic champion...', 'order_index' => 1],
            ['id' => 52, 'assignment_set_id' => 43, 'title' => 'Passage 3 - Lighting', 'passage' => 'At the end of the 1800s, Thomas Edison introduced...', 'order_index' => 2],
            ['id' => 53, 'assignment_set_id' => 43, 'title' => 'Passage 4 - Pricing', 'passage' => 'An important part of marketing is determining price...', 'order_index' => 3],
        ]);
        // Questions
        DB::table('questions')->insert([
            ['id' => 353, 'title' => 'Which part of speech is the word "quickly"?', 'explanation' => 'Quickly is an adverb.', 'question_type' => 'multiple_choice', 'created_by' => 225, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 364, 'title' => 'Write an essay about cashless payment (200-250 words).', 'explanation' => null, 'question_type' => 'essay', 'created_by' => 20, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 365, 'title' => 'Record yourself reading the shadowing passage.', 'explanation' => null, 'question_type' => 'speaking', 'created_by' => 225, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 366, 'title' => 'Speaking Part 1: Introduce yourself (2 minutes).', 'explanation' => null, 'question_type' => 'speaking', 'created_by' => 225, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 863, 'title' => 'What is the noun form of the word "happy"?', 'explanation' => 'The answer is happiness.', 'question_type' => 'multiple_choice', 'created_by' => 225, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 1437, 'title' => 'Download the attached file, complete and re-upload.', 'explanation' => null, 'question_type' => 'essay', 'created_by' => 20, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 1545, 'title' => 'Write Task 1 and Task 2 for VSTEP Writing.', 'explanation' => null, 'question_type' => 'essay', 'created_by' => 20, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 1826, 'title' => 'Complete the attached test paper and submit as PDF.', 'explanation' => null, 'question_type' => 'essay', 'created_by' => 20, 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Question options
        DB::table('question_options')->insert([
            ['id' => 747, 'question_id' => 353, 'content' => 'noun', 'is_correct' => 0, 'order_index' => 0, 'created_at' => now()],
            ['id' => 748, 'question_id' => 353, 'content' => 'verb', 'is_correct' => 0, 'order_index' => 1, 'created_at' => now()],
            ['id' => 749, 'question_id' => 353, 'content' => 'adjective', 'is_correct' => 0, 'order_index' => 2, 'created_at' => now()],
            ['id' => 750, 'question_id' => 353, 'content' => 'adverb', 'is_correct' => 1, 'order_index' => 3, 'created_at' => now()],
            ['id' => 751, 'question_id' => 863, 'content' => 'happy', 'is_correct' => 0, 'order_index' => 0, 'created_at' => now()],
            ['id' => 752, 'question_id' => 863, 'content' => 'happily', 'is_correct' => 0, 'order_index' => 1, 'created_at' => now()],
            ['id' => 753, 'question_id' => 863, 'content' => 'happiness', 'is_correct' => 1, 'order_index' => 2, 'created_at' => now()],
            ['id' => 754, 'question_id' => 863, 'content' => 'happier', 'is_correct' => 0, 'order_index' => 3, 'created_at' => now()],
        ]);
        // Assignment set questions
        DB::table('assignment_set_questions')->insert([
            ['id' => 118, 'assignment_set_id' => 37, 'question_id' => 353, 'order_index' => 0],
            ['id' => 119, 'assignment_set_id' => 40, 'question_id' => 364, 'order_index' => 0],
            ['id' => 120, 'assignment_set_id' => 41, 'question_id' => 365, 'order_index' => 0],
            ['id' => 126, 'assignment_set_id' => 37, 'question_id' => 863, 'order_index' => 1],
            ['id' => 149, 'assignment_set_id' => 109, 'question_id' => 1545, 'order_index' => 0],
        ]);
        // Assignments
        DB::table('assignments')->insert([
            ['id' => 40, 'lesson_id' => 2, 'assignment_set_id' => 40, 'deadline' => '2026-02-04 22:39:00', 'duration_minutes' => null, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 41, 'lesson_id' => 2, 'assignment_set_id' => 41, 'deadline' => '2026-01-04 23:59:00', 'duration_minutes' => null, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 46, 'lesson_id' => 2, 'assignment_set_id' => 43, 'deadline' => '2026-01-04 23:38:00', 'duration_minutes' => null, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 84, 'lesson_id' => 21, 'assignment_set_id' => 109, 'deadline' => '2026-01-23 14:18:00', 'duration_minutes' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Submissions
        DB::table('student_assignment_submissions')->insert([
            ['id' => 33, 'assignment_id' => 40, 'student_id' => 279, 'started_at' => '2025-12-30 07:45:42', 'submitted_at' => null, 'status' => 'in_progress', 'is_late' => 0, 'score' => null, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 34, 'assignment_id' => 40, 'student_id' => 258, 'started_at' => '2025-12-30 08:00:00', 'submitted_at' => '2025-12-30 09:30:00', 'status' => 'submitted', 'is_late' => 0, 'score' => null, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 36, 'assignment_id' => 46, 'student_id' => 258, 'started_at' => '2026-01-04 20:00:00', 'submitted_at' => '2026-01-04 21:30:00', 'status' => 'graded', 'is_late' => 0, 'score' => 90.00, 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Answers
        DB::table('student_assignment_answers')->insert([
            ['submission_id' => 34, 'question_id' => 364, 'selected_option_id' => null, 'is_correct' => null, 'answer_text' => 'Cashless payment is increasingly popular in modern society...', 'feedback' => null, 'score' => null, 'created_at' => now(), 'updated_at' => now()],
            ['submission_id' => 36, 'question_id' => 353, 'selected_option_id' => 750, 'is_correct' => 1, 'answer_text' => null, 'feedback' => null, 'score' => null, 'created_at' => now(), 'updated_at' => now()],
            ['submission_id' => 36, 'question_id' => 863, 'selected_option_id' => 753, 'is_correct' => 1, 'answer_text' => null, 'feedback' => null, 'score' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Notifications
        DB::table('notifications')->insert([
            ['user_id' => 279, 'title' => 'Nhắc nhở nộp bài', 'content' => 'Bạn còn bài tập chưa nộp: SHADOWING', 'type' => 'system', 'read_status' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => 258, 'title' => 'Bài tập đã được chấm', 'content' => 'Giáo viên đã chấm bài nộp của bạn.', 'type' => 'system', 'read_status' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Posts
        DB::table('posts')->insert([
            ['title' => 'Khai giảng lớp VSTEP tháng 1/2026', 'content' => 'Trung tâm Anh ngữ Vũ Trần thông báo khai giảng...', 'author_id' => 1, 'publish_date' => '2026-01-01', 'category' => 'Tin tức', 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Tips luyện thi VSTEP hiệu quả', 'content' => 'Bài viết chia sẻ phương pháp học VSTEP...', 'author_id' => 225, 'publish_date' => '2026-01-10', 'category' => 'Học thuật', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Contacts
        DB::table('contacts')->insert([
            ['name' => 'Nguyễn Văn Bình', 'email' => 'binh@gmail.com', 'message' => 'Tôi muốn hỏi về học phí khoá VSTEP.', 'status' => 'read', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // CMS contents
        DB::table('cms_contents')->insert([
            ['type' => 'banner', 'content' => 'Chào mừng đến với Anh ngữ Vũ Trần!', 'position' => 'homepage_top', 'updated_by' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['type' => 'announcement', 'content' => 'Khai giảng lớp VSTEP tháng 2/2026!', 'position' => 'homepage_sidebar', 'updated_by' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Center info
        DB::table('center_info')->insert([
            ['mission' => 'Cung cấp chương trình tiếng Anh chất lượng cao hướng đến VSTEP.', 'vision' => 'Trở thành trung tâm Anh ngữ hàng đầu khu vực.', 'about_text' => 'Trung tâm Vũ Trần thành lập 2020.', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Media
        DB::table('media')->insert([
            ['title' => 'Ảnh bìa trung tâm', 'type' => 'image', 'url' => 'https://example.com/banner.jpg', 'description' => 'Banner trang chủ', 'upload_date' => '2025-09-01', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}