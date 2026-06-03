<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('cms_contents', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['banner', 'about', 'faq', 'announcement'])->default('announcement');
            $table->text('content');
            $table->string('position')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('cms_contents'); }
};