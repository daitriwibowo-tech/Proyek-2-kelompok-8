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
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('cart_key');
            $table->string('type'); // 'package', 'satuan', 'token'
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('name');
            $table->string('category')->nullable();
            $table->double('price')->default(0);
            $table->double('original_price')->default(0);
            $table->integer('quantity')->default(1);
            $table->string('image')->nullable();
            $table->integer('weight')->default(0);
            $table->text('details')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
