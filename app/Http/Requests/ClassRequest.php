<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClassRequest extends FormRequest
{
    /**
     * Xác định người dùng có quyền gửi request này không
     */
    public function authorize()
    {
        // Chỉ user đã đăng nhập mới được tạo/sửa lớp
        return auth()->check();
    }

    /**
     * Các quy tắc validation
     */
    public function rules()
    {
        // Nếu là phương thức PUT/PATCH (update) → cho phép field không bắt buộc
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'course_id' => ($isUpdate ? 'sometimes|' : 'required|') . 'exists:courses,id',
            'name' => ($isUpdate ? 'sometimes|' : 'required|') . 'string|max:255',
            'teacher_id' => 'nullable|exists:teachers,id',
            'start_date' => ($isUpdate ? 'sometimes|' : 'required|') . 'date',
            'end_date' => ($isUpdate ? 'sometimes|' : 'required|') . 'date|after_or_equal:start_date',
            'max_students' => 'nullable|integer|min:1',
            'schedules' => ($isUpdate ? 'sometimes|' : 'required|') . 'array|min:1',
            'schedules.*.day_of_week' => 'required|in:Thứ 2,Thứ 3,Thứ 4,Thứ 5,Thứ 6,Thứ 7,Chủ nhật',
            'schedules.*.time_start' => 'required|date_format:H:i',
            'schedules.*.time_end' => 'required|date_format:H:i|after:schedules.*.time_start',
            'schedules.*.room_id' => 'required|exists:rooms,id',
        ];
    }

    /**
     * Tùy chỉnh thông báo lỗi
     */
    public function messages()
    {
        return [
            // Course errors
            'course_id.required' => 'Khóa học không được để trống',
            'course_id.exists' => 'Khóa học không tồn tại trong hệ thống',

            // Name errors
            'name.required' => 'Tên lớp học không được để trống',
            'name.max' => 'Tên lớp học không được vượt quá 255 ký tự',

            // Teacher errors
            'teacher_id.exists' => 'Giáo viên không tồn tại trong hệ thống',

            // Date errors
            'start_date.required' => 'Ngày bắt đầu không được để trống',
            'start_date.date' => 'Ngày bắt đầu không đúng định dạng',
            'end_date.required' => 'Ngày kết thúc không được để trống',
            'end_date.date' => 'Ngày kết thúc không đúng định dạng',
            'end_date.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu',

            // Max students errors
            'max_students.integer' => 'Sĩ số tối đa phải là số nguyên',
            'max_students.min' => 'Sĩ số tối đa phải lớn hơn 0',

            // Schedules errors
            'schedules.required' => 'Vui lòng thêm ít nhất một lịch học',
            'schedules.array' => 'Dữ liệu lịch học không hợp lệ',
            'schedules.min' => 'Vui lòng thêm ít nhất một lịch học',

            // Schedule fields errors
            'schedules.*.day_of_week.required' => 'Chưa chọn thứ trong tuần',
            'schedules.*.day_of_week.in' => 'Thứ trong tuần không hợp lệ',
            'schedules.*.time_start.required' => 'Chưa nhập giờ bắt đầu',
            'schedules.*.time_start.date_format' => 'Giờ bắt đầu không đúng định dạng HH:MM',
            'schedules.*.time_end.required' => 'Chưa nhập giờ kết thúc',
            'schedules.*.time_end.date_format' => 'Giờ kết thúc không đúng định dạng HH:MM',
            'schedules.*.time_end.after' => 'Giờ kết thúc phải sau giờ bắt đầu',
            'schedules.*.room_id.required' => 'Chưa chọn phòng học',
            'schedules.*.room_id.exists' => 'Phòng học không tồn tại trong hệ thống',
        ];
    }
}
