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
        Schema::create('historial_etapas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('unidad_productiva_id')->constrained('unidades_productivas')->restrictOnDelete();
            $table->foreignId('etapa_productiva_id')->constrained('etapas_productivas')->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('estado', 12)->default('vigente');
            $table->timestamps();

            $table->index(['unidad_productiva_id', 'estado']);
            $table->index(['etapa_productiva_id', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historial_etapas');
    }
};
