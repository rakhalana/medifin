<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create shopping carts, multi-vendor split checkout groups, immutable orders, payments, and PDF reports.
     */
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('quantity')->default(1);
            $table->boolean('is_selected')->default(true);
            $table->timestamps();

            $table->unique(['cart_id', 'product_id']);
        });

        Schema::create('checkout_groups', function (Blueprint $table) {
            $table->id();
            $table->string('group_code', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('idempotency_key', 80)->unique();
            $table->bigInteger('total_subtotal');
            $table->bigInteger('total_tax');
            $table->bigInteger('total_grand');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkout_group_id')->constrained('checkout_groups')->cascadeOnDelete();
            $table->string('order_number', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('shop_id')->constrained('shops')->restrictOnDelete();
            $table->string('payment_type', 20); // prepaid | postpaid
            $table->string('status', 24); // pending_payment | cod_confirmed | paid | processing | shipped | delivered | cancelled
            $table->decimal('tax_rate_percent', 5, 2)->default(11.00);
            $table->bigInteger('subtotal_amount');
            $table->bigInteger('tax_amount');
            $table->bigInteger('grand_total');
            $table->string('locale', 5)->default('id');

            // Immutable transaction snapshots (protect historical orders & PDF reports)
            $table->string('snapshot_user_code', 32);
            $table->string('snapshot_name', 120);
            $table->text('snapshot_address');
            $table->unsignedBigInteger('snapshot_city_id');
            $table->string('snapshot_city_name', 120);
            $table->string('snapshot_phone', 32);
            $table->string('snapshot_shop_name', 140);
            $table->string('snapshot_shop_city', 120);

            $table->string('courier_name', 80)->nullable();
            $table->string('tracking_number', 80)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['shop_id', 'status', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('snapshot_product_code', 48);
            $table->string('snapshot_product_name', 180);
            $table->string('snapshot_brand_name', 120);
            $table->string('snapshot_unit_name', 60);
            $table->bigInteger('snapshot_unit_price'); // Pre-tax unit price
            $table->integer('quantity');
            $table->bigInteger('line_total');
            $table->timestamps();

            $table->index('order_id');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('provider', 40)->default('simulated');
            $table->string('status', 24); // pending | pending_cod | paid | failed | refunded
            $table->bigInteger('amount');
            $table->string('bank_name', 100)->nullable();
            $table->string('paypal_id', 160)->nullable();
            $table->string('card_last4', 4)->nullable();
            $table->string('reference_code', 80)->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('pdf_disk', 24)->default('local');
            $table->string('pdf_path', 255);
            $table->char('report_month', 7); // YYYY-MM
            $table->string('email_status', 20)->default('pending'); // pending | sent | failed
            $table->unsignedInteger('email_attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['report_month', 'email_status']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE cart_items ADD CONSTRAINT cart_items_qty_check CHECK (quantity > 0)');
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_payment_type_check CHECK (payment_type IN ('prepaid', 'postpaid'))");
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('pending_payment', 'cod_confirmed', 'paid', 'processing', 'shipped', 'delivered', 'cancelled'))");
            DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_amounts_check CHECK (subtotal_amount >= 0 AND tax_amount >= 0 AND grand_total >= 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_qty_price_check CHECK (quantity > 0 AND snapshot_unit_price >= 0 AND line_total >= 0)');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (status IN ('pending', 'pending_cod', 'paid', 'failed', 'refunded'))");
            DB::statement("ALTER TABLE order_reports ADD CONSTRAINT order_reports_email_status_check CHECK (email_status IN ('pending', 'sent', 'failed'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_reports');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('checkout_groups');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
