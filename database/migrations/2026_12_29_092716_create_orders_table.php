<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('number')->unique()->comment('Public identifier used in URLs');
            $table->foreignId('market_id')->constrained()->restrictOnDelete();
            $table->foreignId('cart_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 10)->comment('pending, paid or cancelled');
            $table->string('email');
            $table->string('name');
            $table->string('address');
            $table->string('postal_code', 20);
            $table->string('city');
            $table->char('currency', 3);
            $table->unsignedInteger('subtotal')->comment('All amounts are gross, in minor units (cents)');
            $table->string('coupon_code', 32)->nullable();
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('total');
            $table->unsignedSmallInteger('vat_rate')->comment('Basis points at the time of the order');
            $table->unsignedInteger('vat')->comment('Share of the total');
            $table->string('stripe_session_id')->nullable()->unique();
            $table->text('stripe_session_url')->nullable();
            $table->timestamp('reserved_until')->comment('Unpaid orders give their stock back after this');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'reserved_until']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
