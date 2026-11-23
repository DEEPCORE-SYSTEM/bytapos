<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->string('payment_proof_path')->nullable()->after('payment_reference');
            $table->string('payment_proof_original_name')->nullable()->after('payment_proof_path');
            $table->string('payment_proof_mime', 100)->nullable()->after('payment_proof_original_name');
            $table->unsignedBigInteger('payment_proof_size')->nullable()->after('payment_proof_mime');
            $table->timestamp('payment_submitted_at')->nullable()->after('placed_at');
            $table->timestamp('payment_reviewed_at')->nullable()->after('payment_submitted_at');
            $table->unsignedBigInteger('payment_reviewed_by')->nullable()->after('payment_reviewed_at');
            $table->text('payment_rejection_reason')->nullable()->after('payment_reviewed_by');
            $table->timestamp('reservation_expires_at')->nullable()->after('payment_rejection_reason');

            $table->index(['business_id', 'status', 'reservation_expires_at'], 'ecom_orders_reservation_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->dropIndex('ecom_orders_reservation_status_idx');
            $table->dropColumn([
                'payment_proof_path',
                'payment_proof_original_name',
                'payment_proof_mime',
                'payment_proof_size',
                'payment_submitted_at',
                'payment_reviewed_at',
                'payment_reviewed_by',
                'payment_rejection_reason',
                'reservation_expires_at',
            ]);
        });
    }
};
