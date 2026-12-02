<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Defensive migration: only add columns if they are missing.
        Schema::table('technicians', function (Blueprint $table) {
            $columns = Schema::getColumnListing('technicians');

            // Add email_verified_at first (if missing) so `after()` references a real column.
            if (!in_array('email_verified_at', $columns, true)) {
                $table->timestamp('email_verified_at')->nullable()->after('email');
            }

            // Add token column if missing.
            $columnsAfter = Schema::getColumnListing('technicians');
            if (!in_array('email_verification_token', $columnsAfter, true)) {
                $table->string('email_verification_token', 64)->nullable()->after('email_verified_at');
            }
        });
    }

    public function down(): void
    {
        // Remove columns only if they exist (defensive).
        Schema::table('technicians', function (Blueprint $table) {
            $columns = Schema::getColumnListing('technicians');
            $drops = [];

            if (in_array('email_verification_token', $columns, true)) {
                $drops[] = 'email_verification_token';
            }
            if (in_array('email_verified_at', $columns, true)) {
                $drops[] = 'email_verified_at';
            }

            if (!empty($drops)) {
                $table->dropColumn($drops);
            }
        });
    }
};

