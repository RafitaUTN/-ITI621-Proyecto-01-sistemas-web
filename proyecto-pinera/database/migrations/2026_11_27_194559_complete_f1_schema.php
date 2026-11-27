<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fincas', function (Blueprint $table): void {
            $table->string('nombre');
            $table->string('codigo', 50)->unique();
            $table->string('ubicacion');
            $table->decimal('area_total', 12, 4);
            $table->string('estado', 10)->default('activa');
            $table->softDeletes();
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->string('rol', 20)->default('consulta');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('rol'));
        Schema::table('fincas', function (Blueprint $table): void {
            $table->dropUnique(['codigo']);
            $table->dropColumn(['nombre', 'codigo', 'ubicacion', 'area_total', 'estado', 'deleted_at']);
        });
    }
};
