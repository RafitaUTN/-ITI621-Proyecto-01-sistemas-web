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
        Schema::create('unidades_productivas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seccion_id')->constrained('secciones')->restrictOnDelete();
            $table->string('codigo', 50);
            $table->string('nombre');
            $table->decimal('superficie_sembrada', 12, 4);
            $table->date('fecha_siembra');
            $table->string('estado', 10)->default('activa');
            $table->timestamps();

            $table->unique(['seccion_id', 'codigo']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('unidades_productivas');
    }
};
