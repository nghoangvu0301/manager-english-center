<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('assignment_set_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_set_id')->constrained()->onDelete('cascade');
            $table->string('title')->nullable();
            $table->text('passage')->nullable();
            $table->string('audio_url')->nullable();
            $table->string('audio_public_id')->nullable();
            $table->integer('order_index')->default(0);
            // no timestamps
        });
    }
    public function down(): void { Schema::dropIfExists('assignment_set_parts'); }
};