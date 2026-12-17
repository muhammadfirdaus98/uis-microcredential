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
        Schema::table('enrolments', function (Blueprint $table) {
            // Proof that the student agreed to "no refund" before paying.
            $table->timestamp('no_refund_accepted_at')->nullable()->after('fee');
        });

        Schema::table('payments', function (Blueprint $table) {
            // The same file always has the same hash, so a reused receipt can be found.
            $table->string('receipt_hash', 64)->nullable()->index()->after('receipt_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['receipt_hash']);
            $table->dropColumn('receipt_hash');
        });

        Schema::table('enrolments', function (Blueprint $table) {
            $table->dropColumn('no_refund_accepted_at');
        });
    }
};
