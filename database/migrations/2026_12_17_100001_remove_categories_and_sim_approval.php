<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Courses are no longer grouped, and nobody approves the content: PP / ID
 * builds the course with the lecturer and publishes it.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['sim_approved_at', 'sim_approved_by', 'sim_file_path']);
        });

        // Sub-categories point to their parent, which stops SQLite from dropping the table.
        DB::table('categories')->update(['parent_id' => null]);
        Schema::drop('categories');
    }

    /**
     * Reverse the migrations. The old category and SIM data cannot be restored.
     */
    public function down(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('sim_approved_at')->nullable();
            $table->string('sim_approved_by')->nullable();
            $table->string('sim_file_path')->nullable();
        });
    }
};
