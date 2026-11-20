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
        if (Schema::hasTable('technician_installation_assignments')) {
            Schema::table('technician_installation_assignments', function (Blueprint $table) {
                if (!Schema::hasColumn('technician_installation_assignments', 'assigned_sets')) {
                    $table->integer('assigned_sets')->default(0)->after('technician_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('technician_installation_assignments')) {
            Schema::table('technician_installation_assignments', function (Blueprint $table) {
                if (Schema::hasColumn('technician_installation_assignments', 'assigned_sets')) {
                    $table->dropColumn('assigned_sets');
                }
            });
        }
    }
};
