<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->enum('channel', ['psp', 'manual'])->default('manual')->after('status');
            $table->enum('psp_gateway', ['stripe', 'paypal'])->nullable()->after('channel');
            $table->enum('refund_context', ['pre_shipment_cancellation', 'post_return_full'])
                ->default('pre_shipment_cancellation')
                ->after('psp_gateway');
            $table->string('idempotency_key', 64)->nullable()->unique()->after('refund_context');
            $table->string('external_reference')->nullable()->after('idempotency_key');
            $table->json('evidence_media_ids')->nullable()->after('external_reference');
            $table->json('gateway_payload')->nullable()->after('evidence_media_ids');
            $table->string('failure_code')->nullable()->after('gateway_payload');
            $table->string('failure_message')->nullable()->after('failure_code');
            $table->foreignId('initiated_by_user_id')->nullable()->after('failure_message')->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable()->after('initiated_by_user_id');

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->dropForeign(['initiated_by_user_id']);
            $table->dropColumn([
                'channel',
                'psp_gateway',
                'refund_context',
                'idempotency_key',
                'external_reference',
                'evidence_media_ids',
                'gateway_payload',
                'failure_code',
                'failure_message',
                'initiated_by_user_id',
                'confirmed_at',
            ]);
        });
    }
};