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
        Schema::create('certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('image_path');
            $table->boolean('is_current')->default(false);

            // Where the text goes, in percent of the page. The defaults fit the UIS design.
            $table->decimal('name_top', 4, 1)->default(45.5);
            $table->decimal('title_top', 4, 1)->default(65.5);
            $table->string('title_color', 7)->default('#10490c');
            $table->boolean('show_qr')->default(true);
            $table->decimal('qr_left', 4, 1)->default(4.3);
            $table->decimal('qr_top', 4, 1)->default(79.8);
            $table->timestamps();
        });

        Schema::table('certificates', function (Blueprint $table) {
            // Kept per certificate, so an old one never gets a new signature.
            $table->foreignId('certificate_template_id')->nullable()->after('enrolment_id')->constrained()->restrictOnDelete();
            $table->string('revoke_reason')->nullable()->after('revoked_at');
            $table->foreignId('revoked_by')->nullable()->after('revoke_reason')->constrained('users')->nullOnDelete();
            $table->dropColumn('file_path'); // the PDF is made when someone opens it
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('certificate_template');
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->string('badge_path')->nullable()->after('intro');
        });

        Schema::create('topic_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrolment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->timestamp('earned_at');
            $table->timestamps();

            $table->unique(['enrolment_id', 'section_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('topic_badges');

        Schema::table('sections', function (Blueprint $table) {
            $table->dropColumn('badge_path');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->string('certificate_template')->nullable();
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('certificate_template_id');
            $table->dropConstrainedForeignId('revoked_by');
            $table->dropColumn('revoke_reason');
            $table->string('file_path')->nullable();
        });

        Schema::dropIfExists('certificate_templates');
    }
};
