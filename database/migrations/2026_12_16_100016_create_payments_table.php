<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrolment_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 8, 2);
            $table->string('method', 20)->default('manual');
            $table->string('gateway_ref')->nullable()->unique(); // online only
            $table->timestamp('paid_at')->nullable();
            $table->string('receipt_path')->nullable(); // manual only, uploaded by the student
            $table->string('status', 20)->default('pending')->index();
            $table->string('official_receipt_no')->nullable()->unique();
            $table->string('official_receipt_path')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reject_reason')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
