<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parties', function (Blueprint $table) {
            $table->string('city')->nullable();
            $table->string('freight_paid_by')->default('party');
            $table->boolean('transporter_copy')->default(false);
            $table->json('size_rate_adjustments')->nullable();
            $table->json('gauge_rate_adjustments')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('basic_rate', 12, 2)->default(0);
            $table->decimal('size_rate_adjustment', 12, 2)->default(0);
            $table->decimal('gauge_rate_adjustment', 12, 2)->default(0);
            $table->decimal('final_rate', 12, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);
        });

        Schema::table('billings', function (Blueprint $table) {
            $table->string('gauge')->default('');
            $table->decimal('rate', 12, 2)->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->string('freight_paid_by')->default('party');
            $table->boolean('transporter_copy')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->dropColumn([
                'gauge', 'rate', 'amount', 'tax_percent', 'tax_amount',
                'grand_total', 'freight_paid_by', 'transporter_copy',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'basic_rate', 'size_rate_adjustment', 'gauge_rate_adjustment',
                'final_rate', 'tax_percent',
            ]);
        });

        Schema::table('parties', function (Blueprint $table) {
            $table->dropColumn([
                'city', 'freight_paid_by', 'transporter_copy',
                'size_rate_adjustments', 'gauge_rate_adjustments',
            ]);
        });
    }
};