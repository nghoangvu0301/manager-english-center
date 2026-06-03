<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('class_schedule', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained()->onDelete('cascade');
            $table->tinyInteger('day_of_week');
            $table->time('time_start');
            $table->time('time_end');
            $table->foreignId('room_id')->nullable()->constrained('rooms')->onDelete('set null');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('class_schedule'); }
};