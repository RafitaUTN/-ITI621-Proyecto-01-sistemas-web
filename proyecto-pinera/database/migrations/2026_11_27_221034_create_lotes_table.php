<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('finca_id')
                ->constrained('fincas')
                ->restrictOnDelete();

            $table->string('codigo', 50);
            $table->string('nombre');
            $table->decimal('area_total', 12, 4);
            $table->string('estado', 10)->default('activo');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['finca_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lotes');
    }
};
