<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_groups', function (Blueprint $table) {
            $table->id();
            $table->string('group_number')->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('products_total', 10, 2)->default(0);
            $table->decimal('delivery_total', 10, 2)->default(0);
            $table->decimal('grand_total', 10, 2)->default(0);
            $table->string('payment_method')->default('online');
            $table->string('payment_status')->default('pending')->index();
            $table->string('order_status')->default('pending')->index();
            $table->text('shipping_address');
            $table->string('shipping_phone', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'created_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('order_group_id')->nullable()->after('id')->constrained('order_groups')->nullOnDelete();
            $table->unsignedSmallInteger('sub_order_index')->nullable()->after('order_group_id');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('order_group_id')->nullable()->after('order_id')->constrained('order_groups')->nullOnDelete();
        });

        $orders = DB::table('orders')->orderBy('id')->get();
        foreach ($orders as $order) {
            $groupNumber = $order->order_number;
            $groupId = DB::table('order_groups')->insertGetId([
                'group_number' => $groupNumber,
                'customer_id' => $order->customer_id,
                'products_total' => $order->total_amount,
                'delivery_total' => $order->delivery_charge ?? 0,
                'grand_total' => (float) $order->total_amount + (float) ($order->delivery_charge ?? 0),
                'payment_method' => $order->payment_method ?? 'online',
                'payment_status' => $order->payment_status ?? 'pending',
                'order_status' => $order->order_status ?? 'pending',
                'shipping_address' => $order->shipping_address,
                'shipping_phone' => $order->shipping_phone,
                'notes' => $order->notes,
                'created_at' => $order->created_at,
                'updated_at' => $order->updated_at,
            ]);

            DB::table('orders')->where('id', $order->id)->update([
                'order_group_id' => $groupId,
                'sub_order_index' => 1,
                'order_number' => $groupNumber.'-1',
            ]);

            DB::table('payments')->where('order_id', $order->id)->update([
                'order_group_id' => $groupId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_group_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_group_id');
            $table->dropColumn('sub_order_index');
        });

        Schema::dropIfExists('order_groups');
    }
};
