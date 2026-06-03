<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('assignment_set_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_set_id')->constrained()->onDelete('cascade');
            $table->foreignId('question_id')->constrained()->onDelete('cascade');
            $table->integer('order_index')->default(0);
        });
    }
    public function down(): void { Schema::dropIfExists('assignment_set_questions'); }
};