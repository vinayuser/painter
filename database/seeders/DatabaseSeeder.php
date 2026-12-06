<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    /**
     * Wipe demo/business data, then seed admin + product commission config only.
     * Keeps delivery_vehicle_rates (inserted by migration).
     */
    public function run(): void
    {
        $this->purgeExtraData();

        $this->call(CommissionSeeder::class);

        User::query()->updateOrCreate(
            ['email' => 'admin@paintstore.com'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'is_active' => true,
                'is_verified' => true,
            ]
        );
    }

    protected function purgeExtraData(): void
    {
        Schema::disableForeignKeyConstraints();

        $tables = [
            'booking_images',
            'painter_bookings',
            'painter_portfolios',
            'payments',
            'order_items',
            'orders',
            'order_groups',
            'cart_items',
            'customer_addresses',
            'app_notifications',
            'product_images',
            'product_variants',
            'products',
            'categories',
            'category_commission_rates',
            'grades',
            'users',
            'sessions',
            'password_reset_tokens',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();
    }
}
