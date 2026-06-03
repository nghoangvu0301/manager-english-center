<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained()->onDelete('cascade');
            $table->integer('lesson_number')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('lesson_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('status')->default(true);
            $table->boolean('is_published')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->timestamp('last_published_at')->nullable();
            $table->foreignId('last_edited_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->onDelete('set null');
            $table->timestamps();
            $table->unique(['class_id', 'lesson_number']);
            $table->index(['class_id', 'lesson_number']);
        });
    }
    public function down(): void { Schema::dropIfExists('lessons'); }
};