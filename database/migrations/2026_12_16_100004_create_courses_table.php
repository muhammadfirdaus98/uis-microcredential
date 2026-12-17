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
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('code', 20)->unique();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->unsignedSmallInteger('duration_weeks')->nullable(); // null = access never expires
            $table->unsignedSmallInteger('learning_hours')->nullable();
            $table->decimal('fee', 8, 2)->default(0);
            $table->boolean('enrolment_open')->default(true);
            $table->string('status', 20)->default('draft')->index();

            // The faculty approves the SIM outside this system. We only record it.
            $table->date('sim_approved_at')->nullable();
            $table->string('sim_approved_by')->nullable();
            $table->string('sim_file_path')->nullable();

            $table->string('certificate_template')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
