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
        Schema::table('sections', function (Blueprint $table) {
            $table->text('intro')->nullable()->after('title');
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->text('description')->nullable()->after('title');
            $table->boolean('is_visible')->default(true)->after('is_required');
        });

        // Any PDF can be used now, not only slides.
        DB::table('activities')->where('type', 'slide')->update(['type' => 'pdf']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('activities')->where('type', 'heading')->delete();
        DB::table('activities')->where('type', 'pdf')->update(['type' => 'slide']);

        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn(['description', 'is_visible']);
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->dropColumn('intro');
        });
    }
};
