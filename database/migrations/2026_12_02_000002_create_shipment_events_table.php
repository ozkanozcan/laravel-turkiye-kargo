<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('kargo.tables.shipment_events', 'shipment_events'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')
                ->constrained(config('kargo.tables.shipments', 'shipments'))
                ->cascadeOnDelete();
            // The unified status code.
            $table->string('status', 32);
            // The carrier's own status text or code.
            $table->string('raw_status');
            $table->string('description')->nullable();
            $table->string('location')->nullable();
            // When it happened, according to the carrier.
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();
            $table->index(['shipment_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('kargo.tables.shipment_events', 'shipment_events'));
    }
};
