<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_ticks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('metal_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 14, 4);
            $table->string('currency', 3)->default('EUR');
            $table->string('source')->default('simulated');
            $table->timestamp('ticked_at')->index();
            $table->timestamps();

            $table->index(['metal_id', 'ticked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_ticks');
    }
};
