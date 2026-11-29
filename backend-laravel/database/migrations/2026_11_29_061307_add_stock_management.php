<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stock management: a product's availability (App\Support\Availability), each
 * size's purchase price, and the purchases that add stock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lunar_products', function (Blueprint $table) {
            $table->string('availability')->default('available');
        });

        Schema::table('lunar_product_variants', function (Blueprint $table) {
            // Cost per bottle in LKR, from the latest purchase.
            $table->decimal('purchase_price', 12, 2)->nullable();
        });

        Schema::create('stock_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('lunar_product_variants')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_cost', 12, 2);
            $table->date('purchased_on');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        // Pre-orders: sizes can be ordered at zero stock, which then goes below zero.
        DB::table('lunar_product_variants')->update(['purchasable' => 'always']);
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_purchases');

        Schema::table('lunar_product_variants', function (Blueprint $table) {
            $table->dropColumn('purchase_price');
        });

        Schema::table('lunar_products', function (Blueprint $table) {
            $table->dropColumn('availability');
        });
    }
};
