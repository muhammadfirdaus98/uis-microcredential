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
        Schema::create('enrolments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending_payment');
            $table->decimal('fee', 8, 2); // copied from the course when the student applies
            $table->timestamp('activated_at')->nullable(); // payment verified
            $table->timestamp('access_until')->nullable(); // null = never expires
            $table->timestamp('completed_at')->nullable();
            $table->string('offer_letter_path')->nullable();

            // Filled only while the enrolment is open, so the unique index below allows
            // one open enrolment per course but any number of expired or cancelled ones.
            $table->unsignedBigInteger('open_course_id')->nullable()->virtualAs(
                "case when status in ('pending_payment', 'payment_review', 'active') then course_id end"
            );
            $table->timestamps();

            $table->unique(['user_id', 'open_course_id']);
            $table->index(['status', 'access_until']); // nightly check for expired access
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrolments');
    }
};
