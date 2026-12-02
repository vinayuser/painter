<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_vehicle_rates', function (Blueprint $table) {
            $table->id();
            $table->string('vehicle_type', 32)->unique();
            $table->string('label');
            $table->decimal('flat_fee', 10, 2);
            $table->decimal('min_kg', 10, 3)->default(0);
            $table->decimal('max_kg', 10, 3);
            $table->string('load_guide')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('delivery_vehicle_rates')->insert([
            [
                'vehicle_type' => 'bike',
                'label' => 'Bike / Scooty',
                'flat_fee' => 100,
                'min_kg' => 0,
                'max_kg' => 100,
                'load_guide' => 'Max ~2 buckets/bags (40kg) + 1 polythene · 0–100 kg',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'vehicle_type' => 'erickshaw',
                'label' => 'E-rickshaw',
                'flat_fee' => 200,
                'min_kg' => 100,
                'max_kg' => 300,
                'load_guide' => 'Max ~6 buckets + 2 bags, or 8×40kg bags · 100–300 kg',
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'vehicle_type' => 'auto',
                'label' => 'Auto (passenger)',
                'flat_fee' => 300,
                'min_kg' => 300,
                'max_kg' => 500,
                'load_guide' => 'Max ~10 buckets or 12×40kg bags · 300–500 kg',
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'vehicle_type' => 'tata_ace',
                'label' => 'Tata Ace',
                'flat_fee' => 500,
                'min_kg' => 500,
                'max_kg' => 1200,
                'load_guide' => 'Max ~40 buckets or 30×40kg bags · 500–1200 kg',
                'sort_order' => 4,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_vehicle_rates');
    }
};
