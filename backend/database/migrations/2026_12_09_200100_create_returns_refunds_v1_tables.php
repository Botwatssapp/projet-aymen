<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_refund_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('auditable_type');
            $table->unsignedBigInteger('auditable_id');
            $table->string('action');
            $table->enum('actor_type', ['customer', 'staff', 'system'])->default('staff');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['action', 'occurred_at']);
        });

        Schema::create('return_requests', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('status', [
                'PENDING',
                'CANCELLED',
                'ACCEPTED',
                'REJECTED',
                'IN_TRANSIT',
                'RECEIVED',
                'CLOSED_ELIGIBLE',
            ])->default('PENDING')->index();
            $table->text('reason');
            $table->timestamp('delivery_deadline_at')->nullable();
            $table->enum('shipping_method', ['courier_pickup', 'drop_off'])->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->unsignedBigInteger('parent_return_request_id')->nullable();
            $table->unsignedBigInteger('appeal_id')->nullable();
            $table->unsignedBigInteger('original_return_request_id')->nullable();
            $table->timestamps();

            $table->index(['order_id']);
            $table->index(['user_id']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('return_request_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_request_id')->constrained('return_requests')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['return_request_id', 'order_item_id']);
        });

        Schema::create('return_request_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_request_id')->constrained('return_requests')->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('return_inspections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_request_id')->unique()->constrained('return_requests')->cascadeOnDelete();
            $table->enum('condition', ['UNOPENED', 'GOOD', 'DAMAGED', 'USED', 'INCOMPLETE']);
            $table->text('notes')->nullable();
            $table->foreignId('inspected_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('inspected_at');
            $table->timestamps();
        });

        Schema::create('return_appeals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_request_id')->constrained('return_requests')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED'])->default('PENDING');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('decision_comment')->nullable();
            $table->timestamps();
        });

        Schema::table('return_requests', function (Blueprint $table): void {
            $table->foreign('parent_return_request_id')->references('id')->on('return_requests')->nullOnDelete();
            $table->foreign('original_return_request_id')->references('id')->on('return_requests')->nullOnDelete();
            $table->foreign('appeal_id')->references('id')->on('return_appeals')->nullOnDelete();
        });

        Schema::create('return_restock_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_request_id')->constrained('return_requests')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->foreignId('stock_movement_id')->nullable()->constrained('stock_movements')->nullOnDelete();
            $table->foreignId('performed_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('performed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_restock_events');

        Schema::table('return_requests', function (Blueprint $table): void {
            $table->dropForeign(['parent_return_request_id']);
            $table->dropForeign(['original_return_request_id']);
            $table->dropForeign(['appeal_id']);
        });

        Schema::dropIfExists('return_appeals');
        Schema::dropIfExists('return_inspections');
        Schema::dropIfExists('return_request_media');
        Schema::dropIfExists('return_request_items');
        Schema::dropIfExists('return_requests');
        Schema::dropIfExists('return_refund_audit_logs');
    }
};