<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create multi-vendor shops and medical device products tables.
     */
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('name', 140);
            $table->string('slug', 160)->unique();
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->text('address');
            $table->text('description')->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_no', 64)->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | suspended
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'city_id']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('brand_id')->constrained('brands')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->string('product_code', 48)->unique();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->bigInteger('unit_price'); // Pre-tax IDR integer (tax-exclusive +11% VAT)
            $table->integer('stock')->default(0);
            $table->string('image_disk', 24)->default('public');
            $table->string('image_path', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shop_id', 'is_active']);
            $table->index(['category_id', 'is_active']);
            $table->index(['brand_id', 'is_active']);
            $table->index('unit_price');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE shops ADD CONSTRAINT shops_status_check CHECK (status IN ('pending', 'approved', 'rejected', 'suspended'))");
            DB::statement('ALTER TABLE products ADD CONSTRAINT products_unit_price_check CHECK (unit_price >= 0)');
            DB::statement('ALTER TABLE products ADD CONSTRAINT products_stock_check CHECK (stock >= 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('shops');
    }
};
