<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mantenimiento_estados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estacion_id')->constrained('estaciones')->cascadeOnDelete();
            $table->string('equipo', 40);
            $table->string('estatus', 20)->default('sin_dato');
            $table->unsignedSmallInteger('cantidad')->nullable();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['estacion_id', 'equipo']);
        });

        Schema::create('mantenimiento_reportes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estacion_id')->constrained('estaciones')->cascadeOnDelete();
            $table->string('equipo', 40);
            $table->text('anomalia');
            $table->string('area', 160);
            $table->text('requerimiento');
            $table->text('objetivo');
            $table->string('prioridad', 16);
            $table->string('estado', 16)->default('abierto');
            $table->foreignId('reportado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cerrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cerrado_at')->nullable();
            $table->timestamp('tickets_enviado_at')->nullable();
            $table->timestamps();

            $table->index(['estacion_id', 'estado']);
            $table->index(['estado', 'prioridad']);
        });

        Schema::create('mantenimiento_avances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporte_id')->constrained('mantenimiento_reportes')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('texto')->nullable();
            $table->string('estado', 16)->nullable();
            $table->string('prioridad', 16)->nullable();
            $table->timestamps();
        });

        Schema::create('mantenimiento_evidencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporte_id')->constrained('mantenimiento_reportes')->cascadeOnDelete();
            $table->string('ruta');
            $table->string('nombre');
            $table->string('pie', 255)->nullable();
            $table->foreignId('capturo_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mantenimiento_evidencias');
        Schema::dropIfExists('mantenimiento_avances');
        Schema::dropIfExists('mantenimiento_reportes');
        Schema::dropIfExists('mantenimiento_estados');
    }
};
