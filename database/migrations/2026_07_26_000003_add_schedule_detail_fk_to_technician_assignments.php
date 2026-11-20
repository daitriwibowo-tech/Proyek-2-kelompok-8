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

                if (!Schema::hasColumn('technician_installation_assignments', 'installation_schedule_detail_id')) {

                    $table->unsignedBigInteger('installation_schedule_detail_id')
                        ->nullable()
                        ->after('installation_schedule_id');

                    $table->foreign(
                        'installation_schedule_detail_id',
                        'fk_tia_schedule_detail'
                    )
                    ->references('id')
                    ->on('installation_schedule_details')
                    ->cascadeOnDelete();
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

                if (Schema::hasColumn('technician_installation_assignments', 'installation_schedule_detail_id')) {

                    $table->dropForeign('fk_tia_schedule_detail');
                    $table->dropColumn('installation_schedule_detail_id');
                }
            });
        }
    }
};