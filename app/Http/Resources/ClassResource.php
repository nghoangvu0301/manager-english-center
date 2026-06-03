<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ClassResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            // Các trường của class
            'id' => $this->id,
            'name' => $this->name,
            'course_id' => $this->course_id,
            'teacher_id' => $this->teacher_id,
            'start_date' => $this->start_date ? date('d/m/Y', strtotime($this->start_date)) : null,
            'end_date' => $this->end_date ? date('d/m/Y', strtotime($this->end_date)) : null,
            'max_students' => $this->max_students,

            // ✅ LẤY TOÀN BỘ course (tất cả cột) nhưng ẩn created_at, updated_at
            'course' => $this->whenLoaded('course', function() {
                return $this->course->makeHidden(['created_at', 'updated_at']);
            }),

            // ✅ LẤY TOÀN BỘ teacher nhưng ẩn created_at, updated_at, deleted_at
            'teacher' => $this->whenLoaded('teacher', function() {
                return $this->teacher ? $this->teacher->makeHidden(['created_at', 'updated_at', 'deleted_at']) : null;
            }),

            // ✅ LẤY TOÀN BỘ schedules kèm room
            'schedules' => $this->whenLoaded('schedules', function() {
                return $this->schedules->map(function($schedule) {
                    return [
                        'id' => $schedule->id,
                        'class_id' => $schedule->class_id,
                        'day_of_week' => $schedule->day_of_week,
                        'time_start' => $schedule->time_start,
                        'time_end' => $schedule->time_end,
                        'room_id' => $schedule->room_id,
                        'room' => $schedule->room ? $schedule->room->makeHidden(['created_at', 'updated_at', 'deleted_at']) : null,
                    ];
                });
            }),

            'students_count' => $this->whenCounted('enrollments'),
        ];
    }
}
