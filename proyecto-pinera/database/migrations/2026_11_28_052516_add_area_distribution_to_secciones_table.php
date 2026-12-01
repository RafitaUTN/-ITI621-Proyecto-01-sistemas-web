<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('secciones', function (Blueprint $table) {
            $table->decimal('area_sin_preparar', 12, 4)
                ->default(0);

            $table->decimal('area_preparada', 12, 4)
                ->default(0);

            $table->decimal('area_sembrada', 12, 4)
                ->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('secciones', function (Blueprint $table) {
            $table->dropColumn([
                'area_sin_preparar',
                'area_preparada',
                'area_sembrada',
            ]);
        });
    }
};
