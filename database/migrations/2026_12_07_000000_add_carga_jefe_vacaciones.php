<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacacion_planes', function (Blueprint $table) {
            $table->foreignId('cargada_por')->nullable()->after('comentario')->constrained('users')->nullOnDelete();
            $table->boolean('sin_vacaciones')->default(false)->after('cargada_por');
        });

        Schema::create('vacacion_estacion_envios', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('anio');
            $table->foreignId('estacion_id')->constrained('estaciones')->cascadeOnDelete();
            $table->string('estado', 20)->default('abierta');
            $table->foreignId('enviada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('enviada_at')->nullable();
            $table->foreignId('resuelta_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resuelta_at')->nullable();
            $table->string('comentario', 500)->nullable();
            $table->timestamps();

            $table->unique(['anio', 'estacion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacacion_estacion_envios');
        Schema::table('vacacion_planes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cargada_por');
            $table->dropColumn('sin_vacaciones');
        });
    }
};
