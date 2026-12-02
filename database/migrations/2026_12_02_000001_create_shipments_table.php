<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('kargo.tables.shipments', 'shipments'), function (Blueprint $table) {
            $table->id();
            // The carrier code (yurtici, aras, ...).
            $table->string('carrier', 32)->index();
            // The application's own reference, such as an order number.
            $table->string('reference', 64)->nullable()->index();
            // The carrier's tracking number.
            $table->string('tracking_number', 40)->nullable()->index();
            // The unified status code (created, picked_up, ...).
            $table->string('status', 32)->default('created')->index();
            // The carrier's own text for the last status.
            $table->string('raw_status')->nullable();
            // Cash on delivery: the amount to collect and its currency.
            $table->decimal('cod_amount', 12, 2)->nullable();
            $table->string('cod_currency', 3)->nullable();
            // The recipient, for lists and notifications.
            $table->string('recipient_name')->nullable();
            $table->string('recipient_province')->nullable();
            $table->string('recipient_district')->nullable();
            // Volumetric weight in desi, weight in kg and the number of parcels.
            $table->decimal('desi', 8, 2)->nullable();
            $table->decimal('weight_kg', 8, 3)->nullable();
            $table->integer('parcel_count')->default(1);
            // When the carrier was last asked, and when the parcel was delivered.
            $table->timestamp('last_tracked_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('kargo.tables.shipments', 'shipments'));
    }
};
