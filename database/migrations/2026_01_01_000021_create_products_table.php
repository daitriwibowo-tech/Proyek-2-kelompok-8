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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iot_type_id')->constrained('iot_types', 'id')->onDelete('cascade');
            $table->foreignId('product_category_id')->constrained('product_categories', 'id')->onDelete('cascade');
            $table->string('name');
            $table->integer('min_qty')->default(1);
            $table->foreignId('unit_id')->nullable()->constrained('units', 'id')->onDelete('cascade');
            $table->double('buy_price')->default(0);
            $table->double('sell_price')->default(0);
            $table->foreignId('installation_cost_id')->nullable()->constrained('installation_costs', 'id')->onDelete('cascade');
            $table->integer('weight')->default(1000);
            $table->integer('warranty_duration')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};