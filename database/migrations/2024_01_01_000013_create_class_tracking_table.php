<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('class_tracking', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained()->onDelete('cascade');
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->onDelete('set null');
            $table->date('date');
            $table->text('notes')->nullable();
            $table->json('attendance')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('class_tracking'); }
};