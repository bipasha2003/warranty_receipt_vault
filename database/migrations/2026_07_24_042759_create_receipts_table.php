<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Image storage
            $table->string('image_path');
            $table->string('thumbnail_path')->nullable();

            // Parsed receipt data (filled after AI parsing or manual entry)
            $table->string('store_name')->nullable();
            $table->string('item_name')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->date('purchase_date')->nullable();
            $table->unsignedSmallInteger('warranty_months')->nullable();

            // AI parsing metadata
            $table->json('raw_ai_response')->nullable();

            // Workflow status
            $table->enum('status', [
                'pending_parse',   // uploaded, awaiting AI parsing
                'pending_review',  // AI parsed, awaiting user confirmation
                'confirmed',       // user confirmed parsed data
                'failed',          // AI parsing failed
            ])->default('pending_parse');

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
