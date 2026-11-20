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
        Schema::table('installation_schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('installation_schedules', 'installed_quantity')) {
                $table->integer('installed_quantity')->default(1)->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('installation_schedules', function (Blueprint $table) {
            if (Schema::hasColumn('installation_schedules', 'installed_quantity')) {
                $table->dropColumn('installed_quantity');
            }
        });
    }
};
