<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('weight_kg', 10, 3)->nullable()->after('unit');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('payload_kg', 10, 3)->nullable()->after('delivery_charge');
            $table->string('delivery_vehicle', 32)->nullable()->after('payload_kg');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payload_kg', 'delivery_vehicle']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('weight_kg');
        });
    }
};
