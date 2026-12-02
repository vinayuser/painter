<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('category_type', 1)->default('c')->after('is_active')->index();
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('category_commission_rates', function (Blueprint $table) {
            $table->id();
            $table->string('category_type', 1);
            $table->foreignId('grade_id')->constrained('grades')->cascadeOnDelete();
            $table->decimal('commission_percent', 5, 2);
            $table->timestamps();

            $table->unique(['category_type', 'grade_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('grade_id')->nullable()->after('category_id')->constrained('grades')->nullOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('commission_percent', 5, 2)->default(0)->after('subtotal');
            $table->decimal('commission_amount', 10, 2)->default(0)->after('commission_percent');
            $table->decimal('vendor_earning', 10, 2)->default(0)->after('commission_amount');
            $table->string('category_type', 1)->nullable()->after('vendor_earning');
            $table->string('grade_name')->nullable()->after('category_type');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn([
                'commission_percent',
                'commission_amount',
                'vendor_earning',
                'category_type',
                'grade_name',
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('grade_id');
        });

        Schema::dropIfExists('category_commission_rates');
        Schema::dropIfExists('grades');

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('category_type');
        });
    }
};
