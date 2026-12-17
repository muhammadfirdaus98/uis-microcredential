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
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrolment_id')->unique()->constrained()->restrictOnDelete();
            $table->string('serial_no', 50)->unique();
            $table->string('verify_code', 64)->unique();

            // Copied, so the certificate stays correct if the name or title changes later.
            $table->string('student_name');
            $table->string('course_title');

            $table->timestamp('issued_at');
            $table->timestamp('revoked_at')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
