<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            // The full name as on the IC or passport. Never the IC number.
            $table->string('certificate_name')->nullable()->after('user_id');
        });

        Schema::create('name_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('old_name');
            $table->string('new_name');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason')->nullable();
            $table->timestamps();
        });

        // Students who enrolled before this used their account name.
        DB::table('users')
            ->whereExists(fn ($query) => $query->from('enrolments')->whereColumn('enrolments.user_id', 'users.id'))
            ->orderBy('id')
            ->get(['id', 'name'])
            ->each(fn (object $user) => DB::table('student_profiles')->updateOrInsert(
                ['user_id' => $user->id],
                ['certificate_name' => $user->name, 'updated_at' => now()],
            ));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('name_requests');

        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn('certificate_name');
        });
    }
};
