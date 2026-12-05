<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('support_tickets', 'proof_photo')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->string('proof_photo')->nullable()->after('solution');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('support_tickets', 'proof_photo')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->dropColumn('proof_photo');
            });
        }
    }
};
