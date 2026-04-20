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
            $table->id(); // Yeh MongoDB ke '_id' ka alternative hai
            
            // 1. Basic Strings & Texts
            $table->string('name');
            $table->text('description');
            
            // 2. Numbers (Prices) -> Decimal use hota hai (10 total hindsay, 2 point ke baad)
            $table->decimal('price', 10, 2); 
            $table->decimal('discount_price', 10, 2)->default(0); 
            
            // 3. Arrays & Objects -> Laravel mein iske liye 'json' use hota hai
            $table->json('images'); 
            $table->string('category');
            $table->string('sub_category');
            $table->json('sizes'); 
            
            // 4. Booleans & Default Values
            $table->boolean('best_seller')->default(false);
            
            // 5. Colors & ImagesByColor (JSON)
            $table->json('colors')->nullable(); // nullable() matlab yeh field khali bhi ho sakti hai
            $table->json('images_by_color')->nullable();
            
            // 6. Ratings
            $table->decimal('rating', 3, 2)->default(0); // jaise 4.50
            $table->integer('num_reviews')->default(0);
            
            // 7. Dates (Laravel yeh khud handle karta hai)
            // Yeh command khud-ba-khud 'created_at' aur 'updated_at' columns bana degi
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
