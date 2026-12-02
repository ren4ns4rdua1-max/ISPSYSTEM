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
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE clients MODIFY status VARCHAR(32) NOT NULL DEFAULT 'pending_approval'");
        }

        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasColumn('clients', 'id_photo')) {
                $table->string('id_photo')->nullable()->after('photo');
            }
            if (!Schema::hasColumn('clients', 'id_verified_at')) {
                $table->timestamp('id_verified_at')->nullable()->after('id_photo');
            }
            if (!Schema::hasColumn('clients', 'password_set_at')) {
                $table->timestamp('password_set_at')->nullable()->after('portal_temp_password');
            }
        });

        if (!Schema::hasTable('technician_notifications')) {
            Schema::create('technician_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('technician_id')->constrained('technicians')->cascadeOnDelete();
                $table->foreignId('installation_job_id')->nullable()->constrained('installation_jobs')->nullOnDelete();
                $table->string('type')->default('job_assigned');
                $table->string('title');
                $table->text('message');
                $table->json('data')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('technician_notifications');

        Schema::table('clients', function (Blueprint $table) {
            $dropCols = [];
            foreach (['id_verified_at', 'password_set_at'] as $col) {
                if (Schema::hasColumn('clients', $col)) {
                    $dropCols[] = $col;
                }
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
