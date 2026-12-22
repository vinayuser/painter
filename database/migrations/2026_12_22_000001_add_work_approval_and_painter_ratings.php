<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('painter_bookings', function (Blueprint $table) {
            $table->string('work_approval_status')->default('pending')->after('status')->index();
            $table->timestamp('work_submitted_at')->nullable()->after('completed_at');
            $table->timestamp('work_approved_at')->nullable()->after('work_submitted_at');
            $table->foreignId('work_approved_by')->nullable()->after('work_approved_at')
                ->constrained('users')->nullOnDelete();
        });

        // Existing completed bookings stay visible to customers.
        DB::table('painter_bookings')
            ->where('status', 'completed')
            ->update([
                'work_approval_status' => 'approved',
                'work_submitted_at' => DB::raw('COALESCE(completed_at, updated_at)'),
                'work_approved_at' => DB::raw('COALESCE(completed_at, updated_at)'),
            ]);

        Schema::create('painter_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('painter_bookings')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('painter_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('review')->nullable();
            $table->timestamps();

            $table->index(['painter_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('painter_ratings');

        Schema::table('painter_bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_approved_by');
            $table->dropColumn(['work_approval_status', 'work_submitted_at', 'work_approved_at']);
        });
    }
};
