<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('safety_stock_kg')->default(100)->after('stock_kg');
            $table->unsignedInteger('reorder_point_kg')->default(180)->after('safety_stock_kg');
            $table->unsignedInteger('max_stock_kg')->default(800)->after('reorder_point_kg');
            $table->unsignedSmallInteger('lead_time_days')->default(7)->after('max_stock_kg');
        });

        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('alert_type'); // stockout_risk, reorder_point, overstock
            $table->unsignedInteger('stock_kg');
            $table->unsignedInteger('threshold_kg');
            $table->text('message');
            $table->boolean('is_resolved')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'is_resolved']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'safety_stock_kg',
                'reorder_point_kg',
                'max_stock_kg',
                'lead_time_days',
            ]);
        });
    }
};
