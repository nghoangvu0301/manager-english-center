<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->onDelete('cascade');
            $table->foreignId('assignment_set_id')->constrained()->onDelete('cascade');
            $table->dateTime('deadline')->nullable();
            $table->smallInteger('duration_minutes')->unsigned()->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('assignments'); }
};