<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        $this->dropIndexIfExists('cart_items', 'cart_items_user_id_product_id_variant_id_unique');
        $this->dropIndexIfExists('cart_items', 'cart_items_user_id_product_id_unique');

        Schema::table('cart_items', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        Schema::table('cart_items', function (Blueprint $table) {
            if (! Schema::hasColumn('cart_items', 'guest_id')) {
                $table->string('guest_id', 64)->nullable()->after('user_id');
            }
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['guest_id', 'product_id', 'variant_id'], 'cart_items_guest_product_variant_index');
            $table->index(['user_id', 'product_id', 'variant_id'], 'cart_items_user_product_variant_index');
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex('cart_items_guest_product_variant_index');
            $table->dropIndex('cart_items_user_product_variant_index');
            if (Schema::hasColumn('cart_items', 'guest_id')) {
                $table->dropColumn('guest_id');
            }
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['user_id', 'product_id', 'variant_id']);
        });
    }

    protected function dropIndexIfExists(string $table, string $index): void
    {
        $exists = collect(DB::select("SHOW INDEX FROM {$table}"))
            ->contains(fn ($row) => ($row->Key_name ?? null) === $index);

        if ($exists) {
            Schema::table($table, function (Blueprint $blueprint) use ($index) {
                $blueprint->dropIndex($index);
            });
        }
    }
};
