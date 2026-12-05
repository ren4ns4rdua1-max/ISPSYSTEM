<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('contact_messages', 'reply_message')) {
                $table->text('reply_message')->nullable()->after('message');
            }
            if (!Schema::hasColumn('contact_messages', 'replied_at')) {
                $table->timestamp('replied_at')->nullable()->after('read_at');
            }
            if (!Schema::hasColumn('contact_messages', 'replied_by')) {
                $table->foreignId('replied_by')->nullable()->after('replied_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            if (Schema::hasColumn('contact_messages', 'replied_by')) {
                $table->dropConstrainedForeignId('replied_by');
            }
            $cols = array_filter(['reply_message', 'replied_at'], fn($c) => Schema::hasColumn('contact_messages', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
