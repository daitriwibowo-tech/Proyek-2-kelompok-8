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
        Schema::create('ticket_solvings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_client_detail_id')->constrained('ticket_client_details', 'id')->onDelete('cascade');
            $table->foreignId('message_template_id')->nullable()->constrained('message_templates', 'id')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_solvings');
    }
};