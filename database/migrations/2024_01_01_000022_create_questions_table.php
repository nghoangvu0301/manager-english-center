<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->text('title');
            $table->text('explanation')->nullable();
            $table->enum('question_type', ['multiple_choice', 'short_answer', 'essay', 'speaking', 'listening'])
                  ->default('multiple_choice');
            $table->string('file_url')->nullable();
            $table->string('file_public_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('assignment_set_id')->nullable()->constrained('assignment_sets')->onDelete('set null');
            $table->foreignId('assignment_set_part_id')->nullable()->constrained('assignment_set_parts')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down(): void { Schema::dropIfExists('questions'); }
};