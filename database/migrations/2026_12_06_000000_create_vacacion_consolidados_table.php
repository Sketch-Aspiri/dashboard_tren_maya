<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacacion_consolidados', function (Blueprint $table) {
            $table->id();
            $table->date('semana_inicio')->unique();
            $table->string('ruta');
            $table->string('nombre');
            $table->unsignedSmallInteger('salen')->default(0);
            $table->unsignedSmallInteger('entran')->default(0);
            $table->unsignedSmallInteger('personas')->default(0);
            $table->foreignId('generado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacacion_consolidados');
    }
};
