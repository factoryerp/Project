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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Foreign keys with cascading updates and deletes
            $table->foreignId('party_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('product_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            // Weight information
            $table->float('weight');
            $table->float('soldweight')->default(0);
            $table->float('remainingweight');

            // Stock information
            $table->json('soldedstock_ids')->nullable();
            $table->json('soldedstock_weights')->nullable();

            // Sales data
            $table->unsignedInteger('soldquantity')->default(0);

            // Additional fields
            $table->string('notes', 500)->nullable();
            $table->enum('status', ['pending', 'inprogress', 'completed', 'cancelled'])
                ->default('pending');

            // Timestamps and soft deletes
            $table->softDeletes();  // Soft delete for logical deletion
            $table->timestamps();   // Automatically manage created_at and updated_at fields

        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
