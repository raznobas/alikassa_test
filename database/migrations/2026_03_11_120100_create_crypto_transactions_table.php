<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('crypto_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('currency', 10);
            $table->string('type', 20);
            $table->string('status', 20);
            $table->decimal('amount', 24, 8);
            $table->string('reference')->unique();
            $table->string('address')->nullable();
            $table->string('blockchain_tx_hash')->nullable();
            $table->string('risk_level', 20);
            $table->string('risk_reason')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'currency', 'status']);
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crypto_transactions');
    }
};
