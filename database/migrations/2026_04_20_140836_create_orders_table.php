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
    Schema::create('orders', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id'); // User ID link karne ke liye
        $table->json('items'); // Array ko JSON banayenge
        $table->decimal('amount', 10, 2);
        $table->string('color')->nullable();
        $table->string('size')->nullable();
        $table->json('address'); // Object ko JSON banayenge
        $table->boolean('is_read')->default(false);
        $table->string('status')->default('Order Placed');
        $table->string('payment_method');
        $table->boolean('payment')->default(false);
        $table->timestamps(); // date ka kaam yeh khud karega (created_at)
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
