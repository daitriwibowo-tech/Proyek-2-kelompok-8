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
        Schema::create('ticket_client_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_sub_category_id')->constrained('ticket_sub_categories', 'id')->onDelete('cascade');
            $table->foreignId('ticket_client_id')->constrained('ticket_clients', 'id')->onDelete('cascade');
            $table->string('description');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_client_details');
    }
};