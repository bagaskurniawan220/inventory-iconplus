<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transfer_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('stock_transfer_id')
                ->constrained('stock_transfers')
                ->cascadeOnDelete();

            $table->foreignId('item_serial_id')
                ->constrained('item_serials')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(['stock_transfer_id', 'item_serial_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_details');
    }
};
