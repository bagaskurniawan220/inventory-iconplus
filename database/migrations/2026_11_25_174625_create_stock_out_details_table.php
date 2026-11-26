<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_out_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('stock_out_id')
                ->constrained('stock_outs')
                ->cascadeOnDelete();

            $table->foreignId('item_serial_id')
                ->constrained('item_serials')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(['stock_out_id', 'item_serial_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_out_details');
    }
};
