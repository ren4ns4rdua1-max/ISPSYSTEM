<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            if (!Schema::hasColumn('billings', 'penalty_amount')) {
                $table->decimal('penalty_amount', 10, 2)->default(0)->after('discount_amount');
            }
            if (!Schema::hasColumn('billings', 'penalty_applied_at')) {
                $table->timestamp('penalty_applied_at')->nullable()->after('deactivation_notice_sent_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            if (Schema::hasColumn('billings', 'penalty_applied_at')) {
                $table->dropColumn('penalty_applied_at');
            }
            if (Schema::hasColumn('billings', 'penalty_amount')) {
                $table->dropColumn('penalty_amount');
            }
        });
    }
};
