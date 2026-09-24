<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['authorize', 'capture', 'sale', 'void', 'refund', 'webhook'])->index();
            $table->enum('status', ['pending', 'succeeded', 'failed'])->default('pending');
            $table->decimal('amount', 12, 2)->default(0);
            $table->char('currency', 3)->default('MAD');
            $table->string('gateway_reference')->nullable()->index();
            // Payloads expurgés des données sensibles avant persistance.
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
