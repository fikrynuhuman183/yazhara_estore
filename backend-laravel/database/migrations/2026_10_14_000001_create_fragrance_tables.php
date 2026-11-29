<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ingredients shown on product pages and used to filter the catalogue.
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('handle')->unique();
            $table->text('description')->nullable();
            // Path on the public disk.
            $table->string('image')->nullable();
            $table->timestamps();
        });

        // A product's ingredients in label order (main ingredient first).
        Schema::create('ingredient_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('lunar_products')->cascadeOnDelete();
            $table->unsignedInteger('rank')->default(0);
            $table->unique(['ingredient_id', 'product_id']);
        });

        // Perfume details, one per product. Combos only use `gender`.
        Schema::create('fragrance_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained('lunar_products')->cascadeOnDelete();
            $table->string('brand')->nullable()->index();
            $table->string('concentration')->nullable();
            $table->enum('gender', ['men', 'women', 'unisex'])->nullable();
            $table->string('edition')->nullable();
            // [{name, color}]
            $table->json('accords')->nullable();
            $table->json('top_notes')->nullable();
            $table->json('heart_notes')->nullable();
            $table->json('base_notes')->nullable();
            $table->string('longevity')->nullable();
            $table->string('projection')->nullable();
            $table->json('seasons')->nullable();
            $table->json('occasions')->nullable();
            // Label details for Elvora's own fragrance oils.
            $table->json('caution')->nullable();
            $table->string('batch_number')->nullable();
            $table->unsignedInteger('period_after_opening_months')->nullable();
            $table->timestamps();
        });

        // Perfumes included in a combo product. Kept as their own records
        // because combos can include perfumes that are not sold individually.
        Schema::create('combo_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('lunar_products')->cascadeOnDelete();
            $table->string('name');
            $table->string('brand');
            $table->text('description')->nullable();
            // [{name, color}]
            $table->json('accords')->nullable();
            $table->unsignedInteger('rank')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('combo_items');
        Schema::dropIfExists('fragrance_profiles');
        Schema::dropIfExists('ingredient_product');
        Schema::dropIfExists('ingredients');
    }
};
