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
        Schema::create('agitator_threshold_calibrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users', 'id')->onDelete('cascade');
            $table->foreignId('iot_partner_id')->constrained('iot_partners', 'id')->onDelete('cascade');
            $table->foreignId('operator_type_id')->constrained('operation_types', 'id')->onDelete('cascade');
            $table->double('threshold_value');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agitator_threshold_calibrations');
    }
};
