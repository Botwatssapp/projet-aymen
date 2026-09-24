<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('gateway', 32);
            $table->enum('status', [
                'pending', 'authorized', 'captured', 'failed', 'cancelled', 'refunded', 'partially_refunded',
            ])->default('pending')->index();
            $table->decimal('amount', 12, 2);
            $table->decimal('refunded_amount', 12, 2)->default(0);
            $table->char('currency', 3)->default('MAD');
            $table->string('gateway_reference')->nullable()->index();
            $table->string('gateway_intent_id')->nullable()->index();
            // PCI-DSS : jamais de PAN ni de CVV, uniquement marque + 4 derniers chiffres.
            $table->string('card_brand', 32)->nullable();
            $table->char('card_last4', 4)->nullable();
            $table->timestamp('authorized_at')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('failure_code', 64)->nullable();
            $table->string('failure_message')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
