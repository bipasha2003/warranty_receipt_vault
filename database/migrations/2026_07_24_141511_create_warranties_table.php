<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warranties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->date('starts_at');
            $table->date('expires_at');

            $table->enum('status', [
                'active',
                'expiring_soon',  // within 30 days of expiry
                'expired',
            ])->default('active');

            $table->boolean('reminder_sent_30d')->default(false);
            $table->boolean('reminder_sent_7d')->default(false);
            $table->boolean('reminder_sent_1d')->default(false);

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranties');
    }
};
