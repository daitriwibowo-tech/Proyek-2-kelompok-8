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
        if (Schema::hasTable('installation_schedules')) {
            Schema::table('installation_schedules', function (Blueprint $table) {
                if (!Schema::hasColumn('installation_schedules', 'address_id')) {
                    $table->foreignId('address_id')->nullable()->after('client_id')->constrained('addresses', 'id')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('installation_schedule_details')) {
            Schema::table('installation_schedule_details', function (Blueprint $table) {
                if (!Schema::hasColumn('installation_schedule_details', 'address_id')) {
                    $table->foreignId('address_id')->nullable()->after('order_id')->constrained('addresses', 'id')->nullOnDelete();
                }
                if (!Schema::hasColumn('installation_schedule_details', 'spr_quantity')) {
                    $table->integer('spr_quantity')->default(0)->after('installed_quantity');
                }
                if (!Schema::hasColumn('installation_schedule_details', 'spha_quantity')) {
                    $table->integer('spha_quantity')->default(0)->after('spr_quantity');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('installation_schedules')) {
            Schema::table('installation_schedules', function (Blueprint $table) {
                if (Schema::hasColumn('installation_schedules', 'address_id')) {
                    $table->dropForeign(['address_id']);
                    $table->dropColumn('address_id');
                }
            });
        }

        if (Schema::hasTable('installation_schedule_details')) {
            Schema::table('installation_schedule_details', function (Blueprint $table) {
                if (Schema::hasColumn('installation_schedule_details', 'address_id')) {
                    $table->dropForeign(['address_id']);
                    $table->dropColumn('address_id');
                }
                if (Schema::hasColumn('installation_schedule_details', 'spr_quantity')) {
                    $table->dropColumn('spr_quantity');
                }
                if (Schema::hasColumn('installation_schedule_details', 'spha_quantity')) {
                    $table->dropColumn('spha_quantity');
                }
            });
        }
    }
};
