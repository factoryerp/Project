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
        Schema::create('billings', function (Blueprint $table) {
            $table->id();

            $table->integer('bill_no'); // Keep as integer for billing number
            $table->foreignId('party_id')->constrained()->onUpdate('cascade')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('orders')->onUpdate('cascade')->onDelete('cascade');
            $table->string('quality');
            $table->string('size');
            $table->integer('quantity');
            $table->float('weight');
            $table->json('stock_ids');
            $table->json('stock_weights');
            $table->date('billing_date');
            $table->string('notes')->nullable();
            $table->enum('status', ['sorted', 'completed', 'canceled'])->default('sorted');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('billings');
    }
};
