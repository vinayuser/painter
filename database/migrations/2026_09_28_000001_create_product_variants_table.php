<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_variants')) {
            Schema::create('product_variants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->decimal('pack_size', 8, 2);
                $table->string('unit', 10);
                $table->decimal('price', 10, 2);
                $table->unsignedInteger('stock_quantity')->default(0);
                $table->decimal('weight_kg', 10, 3)->nullable();
                $table->boolean('is_default')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['product_id', 'sort_order']);
            });
        }

        if (! Schema::hasColumn('cart_items', 'variant_id')) {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->nullOnDelete();
            });
        }

        Schema::table('cart_items', function (Blueprint $table) {
            $table->index('user_id');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'product_id']);
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->unique(['user_id', 'product_id', 'variant_id']);
        });

        if (! Schema::hasColumn('order_items', 'variant_id')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->nullOnDelete();
                $table->string('variant_label')->nullable()->after('product_name');
            });
        }

        if (DB::table('product_variants')->count() === 0) {
            $now = now();
            $products = DB::table('products')->whereNull('deleted_at')->get(['id', 'pack_size', 'unit', 'price', 'stock_quantity', 'weight_kg']);

            foreach ($products as $product) {
                DB::table('product_variants')->insert([
                    'product_id' => $product->id,
                    'pack_size' => $product->pack_size ?: 1,
                    'unit' => $product->unit ?: 'pcs',
                    'price' => $product->price,
                    'stock_quantity' => $product->stock_quantity,
                    'weight_kg' => $product->weight_kg,
                    'is_default' => true,
                    'sort_order' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
            $table->dropColumn('variant_label');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'product_id', 'variant_id']);
            $table->dropConstrainedForeignId('variant_id');
            $table->unique(['user_id', 'product_id']);
        });

        Schema::dropIfExists('product_variants');
    }
};
