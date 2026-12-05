<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignUuid('driver_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->decimal('driver_latitude', 10, 7)->nullable()->after('estimated_delivery');
            $table->decimal('driver_longitude', 10, 7)->nullable()->after('driver_latitude');
            $table->timestamp('driver_location_updated_at')->nullable()->after('driver_longitude');
            $table->boolean('is_live_sharing')->default(false)->after('driver_location_updated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('driver_id');
            $table->dropColumn([
                'driver_latitude',
                'driver_longitude',
                'driver_location_updated_at',
                'is_live_sharing',
            ]);
        });
    }
};
