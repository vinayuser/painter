<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Pack size + unit, e.g. pack_size=4, unit=l -> "4 L". Stock quantity stays as number of packs.
            $table->decimal('pack_size', 8, 2)->default(1)->after('stock_quantity');
            $table->string('unit', 10)->default('pcs')->after('pack_size');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['pack_size', 'unit']);
        });
    }
};
