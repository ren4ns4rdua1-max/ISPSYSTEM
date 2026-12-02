<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            if (!Schema::hasColumn('billings', 'due_reminder_sent_at')) {
                $table->timestamp('due_reminder_sent_at')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('billings', 'deactivation_notice_sent_at')) {
                $table->timestamp('deactivation_notice_sent_at')->nullable()->after('due_reminder_sent_at');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE installation_jobs MODIFY job_type VARCHAR(32) NOT NULL DEFAULT 'new_installation'");
        }
    }

    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $dropCols = [];
            foreach (['due_reminder_sent_at', 'deactivation_notice_sent_at'] as $col) {
                if (Schema::hasColumn('billings', $col)) {
                    $dropCols[] = $col;
                }
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
