<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shipping_method_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $table->string('carrier', 64)->nullable();
            $table->string('tracking_number', 128)->nullable()->index();
            $table->string('tracking_url')->nullable();
            $table->enum('status', [
                'pending', 'ready', 'in_transit', 'out_for_delivery', 'delivered', 'returned', 'failed',
            ])->default('pending')->index();
            $table->decimal('weight', 10, 3)->nullable();
            $table->decimal('cost', 10, 2)->default(0);
            $table->string('label_url')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('estimated_delivery_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
