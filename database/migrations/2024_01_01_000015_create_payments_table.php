<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->enum('method', ['vnpay', 'cash', 'bank_transfer', 'momo'])->nullable();
            $table->string('transaction_id')->nullable();
            $table->enum('status', ['success', 'pending', 'failed'])->default('pending');
            $table->timestamp('paid_at')->useCurrent();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('payments'); }
};