<?php

use App\Models\Equipo;
use App\Models\MenuGrupo;
use App\Models\Seccion;
use App\Services\Secciones\MenuService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Pestaña "Mantenimiento" en una base ya sembrada: se crea junto a SGD. Fis, queda a cargo del equipo
 * Mantenimiento y recibe las secciones de equipamiento que estaban en Recursos materiales (con sus datos).
 * En una base nueva no hace nada: MenuSeeder y EquipoSeeder lo crean desde config/navegacion.php.
 */
return new class extends Migration
{
    private const SECCIONES = ['escaleras-electricas', 'elevadores', 'estatus-de-vias-y-andenes'];

    public function up(): void
    {
        if (! MenuGrupo::query()->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $grupo = MenuGrupo::query()->where('slug', 'mantenimiento')->first() ?? $this->crearGrupo();
            $this->asignarEquipo($grupo);

            Seccion::query()->whereIn('slug', self::SECCIONES)->where('menu_grupo_id', '!=', $grupo->id)->orderBy('orden')->get()
                ->each(fn (Seccion $seccion) => app(MenuService::class)->actualizarSeccion($seccion, ['parent_id' => null, 'menu_grupo_id' => $grupo->id]));
        });

        Cache::forget(Equipo::CACHE);
    }

    /** No se revierte: el grupo y sus secciones se reacomodan desde "Administrar menú". */
    public function down(): void {}

    private function crearGrupo(): MenuGrupo
    {
        $anterior = MenuGrupo::query()->where('slug', 'sgd-fis')->first();
        $orden = $anterior === null ? (int) MenuGrupo::query()->max('orden') + 1 : $anterior->orden + 1;

        MenuGrupo::query()->where('orden', '>=', $orden)->increment('orden');

        return MenuGrupo::query()->create(['nombre' => 'Mantenimiento', 'slug' => 'mantenimiento', 'orden' => $orden]);
    }

    private function asignarEquipo(MenuGrupo $grupo): void
    {
        $equipo = Equipo::query()->where('clave', 'mantenimiento')->first();

        if ($equipo !== null && ! DB::table('equipo_menu_grupo')->where('menu_grupo_id', $grupo->id)->exists()) {
            $equipo->menuGrupos()->attach($grupo->id);
        }
    }
};
