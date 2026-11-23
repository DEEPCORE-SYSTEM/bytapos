<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ecommerce_orders')) {
            return;
        }

        $hasContactId = Schema::hasColumn('ecommerce_orders', 'contact_id');
        $hasTransactionId = Schema::hasColumn('ecommerce_orders', 'transaction_id');
        $hasPaymentStatus = Schema::hasColumn('ecommerce_orders', 'payment_status');
        $hasAdminNotes = Schema::hasColumn('ecommerce_orders', 'admin_notes');
        $hasCancelReason = Schema::hasColumn('ecommerce_orders', 'cancel_reason');
        $hasStatusUpdatedBy = Schema::hasColumn('ecommerce_orders', 'status_updated_by');
        $hasConfirmedAt = Schema::hasColumn('ecommerce_orders', 'confirmed_at');
        $hasFulfilledAt = Schema::hasColumn('ecommerce_orders', 'fulfilled_at');
        $hasCancelledAt = Schema::hasColumn('ecommerce_orders', 'cancelled_at');

        Schema::table('ecommerce_orders', function (Blueprint $table) use (
            $hasContactId,
            $hasTransactionId,
            $hasPaymentStatus,
            $hasAdminNotes,
            $hasCancelReason,
            $hasStatusUpdatedBy,
            $hasConfirmedAt,
            $hasFulfilledAt,
            $hasCancelledAt
        ) {
            if (! $hasContactId) {
                $table->unsignedBigInteger('contact_id')->nullable()->after('location_id');
            }
            if (! $hasTransactionId) {
                $table->unsignedBigInteger('transaction_id')->nullable()->after('contact_id');
            }
            if (! $hasPaymentStatus) {
                $table->string('payment_status')->default('pending')->after('status');
            }
            if (! $hasAdminNotes) {
                $table->text('admin_notes')->nullable()->after('notes');
            }
            if (! $hasCancelReason) {
                $table->text('cancel_reason')->nullable()->after('admin_notes');
            }
            if (! $hasStatusUpdatedBy) {
                $table->unsignedBigInteger('status_updated_by')->nullable()->after('cancel_reason');
            }
            if (! $hasConfirmedAt) {
                $table->timestamp('confirmed_at')->nullable()->after('placed_at');
            }
            if (! $hasFulfilledAt) {
                $table->timestamp('fulfilled_at')->nullable()->after('confirmed_at');
            }
            if (! $hasCancelledAt) {
                $table->timestamp('cancelled_at')->nullable()->after('fulfilled_at');
            }
        });

        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->index(['business_id', 'payment_status']);
            $table->index('contact_id');
            $table->index('transaction_id');
            $table->index('status_updated_by');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ecommerce_orders')) {
            return;
        }

        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->dropIndex(['business_id', 'payment_status']);
            $table->dropIndex(['contact_id']);
            $table->dropIndex(['transaction_id']);
            $table->dropIndex(['status_updated_by']);
        });

        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $columns = [
                'contact_id',
                'transaction_id',
                'payment_status',
                'admin_notes',
                'cancel_reason',
                'status_updated_by',
                'confirmed_at',
                'fulfilled_at',
                'cancelled_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('ecommerce_orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
