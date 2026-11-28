<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secciones', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('lote_id')
                ->constrained('lotes')
                ->restrictOnDelete();

            $table->string('codigo', 50);
            $table->string('nombre', 255);
            $table->decimal('area_total', 12, 4);
            $table->string('estado', 10)->default('activa');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['lote_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secciones');
    }
};
