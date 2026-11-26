
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_in_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('stock_in_id')
                ->constrained('stock_ins')
                ->cascadeOnDelete();

            $table->foreignId('item_serial_id')
                ->constrained('item_serials')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(['stock_in_id', 'item_serial_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_in_details');
    }
};
