<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 3)->unique(); // XAU, XAG, XPT, XPD
            $table->string('name');
            $table->string('unit')->default('gram');
            $table->unsignedTinyInteger('purity')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metals');
    }
};
