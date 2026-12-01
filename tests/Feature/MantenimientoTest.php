<?php

namespace Tests\Feature;

use App\Models\Estacion;
use App\Models\MantenimientoEstado;
use App\Models\MantenimientoReporte;
use App\Models\MenuGrupo;
use App\Models\PtarPlanta;
use App\Models\Seccion;
use App\Models\User;
use App\Notifications\AvisoDashboard;
use App\Services\Mantenimiento\Catalogo;
use App\Services\Mantenimiento\MatrizService;
use App\Services\Pendientes\PendientesEstacion;
use App\Services\Pendientes\PendientesZona;
use Database\Seeders\EquipoSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/** Equipamiento por estación, reportes de falla, permisos por área y la pestaña del menú. */
class MantenimientoTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    private Estacion $tulum;

    private Estacion $bacalar;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RoleSeeder::class);
        $this->tulum = Estacion::factory()->create(['nombre' => 'Tulum', 'codigo' => '25', 'orden' => 1]);
        $this->bacalar = Estacion::factory()->create(['nombre' => 'Bacalar', 'codigo' => '29', 'orden' => 2]);
    }

    private function cuenta(string $rol, ?Estacion $estacion = null, ?string $area = null): User
    {
        $user = User::factory()->create(['estacion_id' => $estacion?->id]);
        $user->forceFill(['area' => $area])->save();
        $user->assignRole($rol);

        return $user;
    }

    private function mantenimiento(?Estacion $estacion = null): User
    {
        return $this->cuenta('Estación', $estacion ?? $this->tulum, 'mantenimiento');
    }

    private function como(User $user): static
    {
        $this->actingAsTwoFactorVerified($user);

        return $this;
    }

    /** @return array<string, mixed> */
    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'equipo' => 'elevadores', 'estatus_equipo' => 'fuera_servicio', 'anomalia' => 'No abre la puerta', 'area' => 'Vestíbulo',
            'requerimiento' => 'Revisión correctiva', 'objetivo' => 'Dejarlo en servicio', 'prioridad' => 'extra_urgente',
        ];
    }

    private function reporte(?User $autor = null, array $cambios = []): MantenimientoReporte
    {
        $this->como($autor ?? $this->mantenimiento())->post(route('mantenimiento.reportes.store'), $this->datos($cambios))->assertSessionHasNoErrors();

        return MantenimientoReporte::query()->latest('id')->firstOrFail();
    }

    public function test_catalog_has_the_44_equipments_of_the_workbook_in_seven_groups(): void
    {
        $this->assertCount(7, Catalogo::grupos());
        $this->assertCount(44, Catalogo::equipos());
        $this->assertCount(43, Catalogo::capturables());
        $this->assertSame(['CGMIF', 'DSFyPC'], Catalogo::equipo('hidrantes')['coordinaciones']);
        $this->assertSame(['CGMSF'], Catalogo::equipo('transformadores')['coordinaciones']);
    }

    public function test_station_captures_a_group_and_only_changed_rows_are_dated(): void
    {
        $cuenta = $this->mantenimiento();
        $ruta = route('mantenimiento.guardar', [$this->tulum, 'accesos']);

        $this->como($cuenta)->put($ruta, ['equipos' => [
            'elevadores' => ['estatus' => 'operativo', 'cantidad' => 3],
            'escaleras_electricas' => ['estatus' => 'sin_dato', 'cantidad' => ''],
        ]])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mantenimiento_estados', ['estacion_id' => $this->tulum->id, 'equipo' => 'elevadores', 'estatus' => 'operativo', 'cantidad' => 3, 'actualizado_por' => $cuenta->id]);
        $this->assertDatabaseCount('mantenimiento_estados', 1);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'mantenimiento', 'description' => 'estatus de equipamiento actualizado']);

        $fecha = MantenimientoEstado::query()->firstOrFail()->updated_at;
        $this->travel(2)->days();
        $this->como($cuenta)->put($ruta, ['equipos' => ['elevadores' => ['estatus' => 'operativo', 'cantidad' => 3]]])->assertSessionHas('status', 'No había cambios que guardar.');
        $this->assertTrue($fecha->equalTo(MantenimientoEstado::query()->firstOrFail()->updated_at));
    }

    public function test_capture_rejects_equipment_of_another_group_ptar_and_bad_values(): void
    {
        $cuenta = $this->mantenimiento();

        $this->como($cuenta)->put(route('mantenimiento.guardar', [$this->tulum, 'accesos']), ['equipos' => ['hvac' => ['estatus' => 'operativo']]])->assertSessionHasErrors('equipos');
        $this->como($cuenta)->put(route('mantenimiento.guardar', [$this->tulum, 'hidrosanitario']), ['equipos' => ['planta_ptar' => ['estatus' => 'operativo']]])->assertSessionHasErrors('equipos');
        $this->como($cuenta)->put(route('mantenimiento.guardar', [$this->tulum, 'accesos']), ['equipos' => ['elevadores' => ['estatus' => 'roto', 'cantidad' => -1]]])
            ->assertSessionHasErrors(['equipos.elevadores.estatus', 'equipos.elevadores.cantidad']);
        $this->como($cuenta)->put(route('mantenimiento.guardar', [$this->tulum, 'inventado']), ['equipos' => ['elevadores' => ['estatus' => 'operativo']]])->assertSessionHasErrors('equipos');
        $this->assertDatabaseCount('mantenimiento_estados', 0);
    }

    public function test_other_station_is_not_found_and_zone_cannot_capture_for_a_station(): void
    {
        $cuenta = $this->mantenimiento();
        $ajeno = $this->reporte($this->mantenimiento($this->bacalar));
        $datos = ['equipos' => ['elevadores' => ['estatus' => 'operativo']]];

        $this->como($cuenta)->get(route('mantenimiento.estacion', $this->bacalar))->assertNotFound();
        $this->como($cuenta)->put(route('mantenimiento.guardar', [$this->bacalar, 'accesos']), $datos)->assertNotFound();
        $this->como($cuenta)->get(route('mantenimiento.reportes.show', $ajeno))->assertNotFound();
        $this->como($cuenta)->post(route('mantenimiento.reportes.seguir', $ajeno), ['texto' => 'x'])->assertNotFound();
        $this->como($cuenta)->get(route('mantenimiento.reportes.index', ['estacion' => $this->bacalar->id]))->assertOk()->assertDontSee('No abre la puerta');

        $jefe = $this->cuenta('Jefe de Zona');
        $this->como($jefe)->get(route('mantenimiento.estacion', $this->bacalar))->assertOk()->assertSee('No abre la puerta');
        $this->como($jefe)->put(route('mantenimiento.guardar', [$this->tulum, 'accesos']), $datos)->assertForbidden();
        $this->como($jefe)->get(route('mantenimiento.reportes.create'))->assertForbidden();
        $this->como($jefe)->post(route('mantenimiento.reportes.store'), $this->datos())->assertForbidden();
    }

    public function test_building_captures_its_own_station(): void
    {
        $zonal = Estacion::factory()->create(['nombre' => 'Edificio Zonal Este', 'codigo' => Estacion::CODIGO_EDIFICIO, 'orden' => 10]);
        $edificio = $this->cuenta('Edificio');

        $this->como($edificio)->put(route('mantenimiento.guardar', [$zonal, 'clima']), ['equipos' => ['hvac' => ['estatus' => 'operativo']]])->assertSessionHasNoErrors();
        $this->como($edificio)->put(route('mantenimiento.guardar', [$this->tulum, 'clima']), ['equipos' => ['hvac' => ['estatus' => 'operativo']]])->assertForbidden();
        $reporte = $this->reporte($edificio, ['estacion_id' => $this->tulum->id]);
        $this->assertSame($zonal->id, $reporte->estacion_id);
    }

    public function test_guests_and_personal_accounts_are_kept_out(): void
    {
        $this->get(route('mantenimiento.index'))->assertRedirect(route('login'));
        $persona = $this->cuenta('Personal');

        foreach (['mantenimiento.index', 'mantenimiento.reportes.index', 'mantenimiento.reportes.create'] as $ruta) {
            $this->como($persona)->get(route($ruta))->assertForbidden();
        }
    }

    public function test_strict_areas_leave_the_tab_and_ptar_only_to_maintenance_and_station_chief(): void
    {
        $this->seed([MenuSeeder::class, EquipoSeeder::class]);
        config(['equipos.estrictas' => true]);
        PtarPlanta::sincronizar();

        $rm = $this->cuenta('Estación', $this->tulum, 'rm');
        foreach ([route('mantenimiento.estacion', $this->tulum), route('mantenimiento.reportes.index'), route('mantenimiento.reportes.create'), route('ptar.index')] as $url) {
            $this->como($rm)->get($url)->assertForbidden();
        }
        $this->como($rm)->get(route('dashboard'))->assertDontSee('Reporte de Estatus PTAR')->assertDontSee('Equipamiento y mantenimiento');

        foreach (['mantenimiento', 'jefe'] as $area) {
            $cuenta = $this->cuenta('Estación', $this->tulum, $area);
            $this->como($cuenta)->get(route('mantenimiento.estacion', $this->tulum))->assertOk()->assertSee('Tablero de mantenimiento');
            $titulos = app(PendientesEstacion::class)->para($cuenta)->pluck('clave');
            $this->assertContains('mantenimiento', $titulos);
            $this->assertContains('ptar', $titulos);
        }
    }

    public function test_report_with_photo_updates_equipment_status_and_notifies_zone(): void
    {
        Notification::fake();
        $jefe = $this->cuenta('Jefe de Zona');
        $edificio = $this->cuenta('Edificio');
        $cuenta = $this->mantenimiento();

        $this->como($cuenta)->post(route('mantenimiento.reportes.store'), $this->datos(['fotos' => [UploadedFile::fake()->image('puerta.jpg')], 'estado' => 'atendido']))
            ->assertSessionHasNoErrors();

        $reporte = MantenimientoReporte::query()->firstOrFail();
        $this->assertSame(['abierto', $this->tulum->id, $cuenta->id], [$reporte->estado, $reporte->estacion_id, $reporte->reportado_por]);
        $this->assertDatabaseHas('mantenimiento_estados', ['equipo' => 'elevadores', 'estatus' => 'fuera_servicio']);
        Storage::disk('local')->assertExists($reporte->evidencias()->firstOrFail()->ruta);
        Notification::assertSentTo([$jefe, $edificio], AvisoDashboard::class);
        Notification::assertNotSentTo($cuenta, AvisoDashboard::class);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'mantenimiento', 'subject_type' => MantenimientoReporte::class]);
        $this->como($cuenta)->get(route('mantenimiento.evidencia', [$reporte, $reporte->evidencias()->first()]))->assertOk();
        $this->como($this->mantenimiento($this->bacalar))->get(route('mantenimiento.evidencia', [$reporte, $reporte->evidencias()->first()]))->assertNotFound();
    }

    public function test_report_validation(): void
    {
        $cuenta = $this->mantenimiento();

        $this->como($cuenta)->post(route('mantenimiento.reportes.store'), [])
            ->assertSessionHasErrors(['equipo', 'estatus_equipo', 'anomalia', 'area', 'requerimiento', 'objetivo', 'prioridad']);
        $this->como($cuenta)->post(route('mantenimiento.reportes.store'), $this->datos(['equipo' => 'planta_ptar']))->assertSessionHasErrors('equipo');
        $this->como($cuenta)->post(route('mantenimiento.reportes.store'), $this->datos(['fotos' => [UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')]]))
            ->assertSessionHasErrors('fotos.0');
        $this->como($cuenta)->post(route('mantenimiento.reportes.store'), $this->datos(['fotos' => [UploadedFile::fake()->image('grande.jpg')->size(9000)]]))
            ->assertSessionHasErrors('fotos.0');
        $this->assertDatabaseCount('mantenimiento_reportes', 0);
    }

    public function test_follow_up_flow_station_reports_done_and_only_zone_closes_or_reopens(): void
    {
        $cuenta = $this->mantenimiento();
        $jefe = $this->cuenta('Jefe de Zona');
        $reporte = $this->reporte($cuenta);
        $ruta = route('mantenimiento.reportes.seguir', $reporte);
        Notification::fake();

        $this->como($cuenta)->post($ruta, [])->assertSessionHasErrors('texto');
        $this->como($cuenta)->post($ruta, ['estado' => 'atendido'])->assertSessionHasErrors('estado');
        $this->como($cuenta)->post($ruta, ['texto' => 'Llegó el técnico', 'estado' => 'en_proceso'])->assertSessionHasNoErrors();
        Notification::assertNothingSent();

        $this->como($cuenta)->post($ruta, ['estado' => 'por_confirmar'])->assertSessionHasNoErrors();
        Notification::assertSentTo($jefe, AvisoDashboard::class);

        $this->como($jefe)->post($ruta, ['estado' => 'atendido', 'texto' => 'Verificado'])->assertSessionHasNoErrors();
        $this->assertSame('atendido', $reporte->fresh()->estado);
        $this->assertSame($jefe->id, $reporte->fresh()->cerrado_por);
        Notification::assertSentTo($cuenta, AvisoDashboard::class);
        $this->como($cuenta)->post($ruta, ['texto' => 'otra'])->assertForbidden();

        $this->como($jefe)->post($ruta, ['estado' => 'abierto', 'prioridad' => 'urgente'])->assertSessionHasNoErrors();
        $this->assertSame(['abierto', 'urgente', null], [$reporte->fresh()->estado, $reporte->fresh()->prioridad, $reporte->fresh()->cerrado_at]);
        $this->assertSame(4, $reporte->avances()->count());
    }

    public function test_photos_have_a_limit_and_can_be_removed(): void
    {
        config(['mantenimiento.max_evidencias' => 1]);
        $cuenta = $this->mantenimiento();
        $reporte = $this->reporte($cuenta);
        $ruta = route('mantenimiento.evidencias.store', $reporte);

        $this->como($cuenta)->post($ruta, ['foto' => UploadedFile::fake()->image('a.png')])->assertSessionHasNoErrors();
        $this->como($cuenta)->post($ruta, ['foto' => UploadedFile::fake()->image('b.png')])->assertSessionHasErrors('foto');
        $foto = $reporte->evidencias()->firstOrFail();
        $otro = $this->reporte($cuenta, ['equipo' => 'hvac']);
        $this->como($cuenta)->delete(route('mantenimiento.evidencias.destroy', [$otro, $foto]))->assertNotFound();
        $this->como($cuenta)->delete(route('mantenimiento.evidencias.destroy', [$reporte, $foto]))->assertSessionHasNoErrors();

        Storage::disk('local')->assertMissing($foto->ruta);
        $this->assertDatabaseHas('activity_log', ['description' => 'foto eliminada']);
    }

    public function test_list_orders_by_priority_and_filters(): void
    {
        $cuenta = $this->mantenimiento();
        $this->reporte($cuenta, ['prioridad' => 'ordinario', 'anomalia' => 'Falla ordinaria']);
        $this->reporte($cuenta, ['prioridad' => 'extra_urgente', 'anomalia' => 'Falla critica', 'equipo' => 'transformadores']);
        $jefe = $this->cuenta('Jefe de Zona');

        $this->como($jefe)->get(route('mantenimiento.reportes.index'))->assertSeeInOrder(['Falla critica', 'Falla ordinaria']);
        $this->como($jefe)->get(route('mantenimiento.reportes.index', ['coordinacion' => 'CGMSF']))->assertSee('Falla critica')->assertDontSee('Falla ordinaria');
        $this->como($jefe)->get(route('mantenimiento.reportes.index', ['grupo' => 'accesos']))->assertDontSee('Falla critica');
        $this->como($jefe)->get(route('mantenimiento.reportes.index', ['estado' => 'atendido']))->assertDontSee('Falla critica');
        $this->como($jefe)->get(route('mantenimiento.reportes.index', ['prioridad' => 'falsa']))->assertSessionHasErrors('prioridad');
        $this->assertSame(['mantenimiento-urgente' => 1], app(PendientesZona::class)->para($jefe)->pluck('cantidad', 'clave')->all());
    }

    public function test_matrix_shows_status_open_reports_and_reads_ptar(): void
    {
        PtarPlanta::sincronizar();
        $this->reporte();

        $celdas = app(MatrizService::class)->celdas([$this->tulum->id, $this->bacalar->id], ['elevadores', 'planta_ptar']);

        $this->assertSame(['estatus' => 'fuera_servicio', 'abiertos' => 1], $celdas['elevadores'][$this->tulum->id]);
        $this->assertSame(['estatus' => 'sin_dato', 'abiertos' => 0], $celdas['elevadores'][$this->bacalar->id]);
        $this->assertSame('sin_dato', $celdas['planta_ptar'][$this->tulum->id]['estatus']);
        $this->como($this->cuenta('Jefe de Zona'))->get(route('mantenimiento.index'))->assertOk()->assertSee('Fuera de servicio');
        $this->como($this->mantenimiento())->get(route('mantenimiento.index'))->assertRedirect(route('mantenimiento.estacion', $this->tulum));
    }

    public function test_ptar_module_tab_opens_ptar_and_unknown_equipment_is_not_found(): void
    {
        $jefe = $this->cuenta('Jefe de Zona');

        $this->como($jefe)->get(route('mantenimiento.equipo', ['hidrosanitario', 'planta_ptar']))->assertRedirect(route('ptar.index'));
        $this->como($jefe)->get(route('mantenimiento.equipo', ['accesos', 'hvac']))->assertNotFound();
        $this->como($jefe)->get(route('mantenimiento.grupo', 'nada'))->assertNotFound();
    }

    public function test_zone_sends_a_report_to_tickets_only_when_available(): void
    {
        $reporte = $this->reporte();
        $jefe = $this->cuenta('Jefe de Zona');
        $ruta = route('mantenimiento.reportes.tickets', $reporte);

        $this->como($jefe)->post($ruta)->assertSessionHasErrors('tickets');
        $this->como($this->mantenimiento())->post($ruta)->assertForbidden();
        $this->assertNull($reporte->fresh()->tickets_enviado_at);
    }

    public function test_menu_migration_places_the_tab_after_sgd_fis_and_moves_the_sections(): void
    {
        $this->seed([MenuSeeder::class, EquipoSeeder::class]);
        $materiales = MenuGrupo::query()->where('slug', 'recursos-materiales')->firstOrFail();
        // Estado anterior: sin la pestaña y con las secciones en Recursos materiales.
        $nuevo = MenuGrupo::query()->where('slug', 'mantenimiento')->firstOrFail();
        Seccion::query()->where('menu_grupo_id', $nuevo->id)->update(['menu_grupo_id' => $materiales->id]);
        DB::table('equipo_menu_grupo')->where('menu_grupo_id', $nuevo->id)->delete();
        $nuevo->delete();
        MenuGrupo::query()->where('slug', 'otros')->update(['orden' => 6]);
        Cache::flush();

        (require database_path('migrations/2026_12_08_000100_menu_mantenimiento.php'))->up();

        $this->assertSame(
            ['cronograma-de-informes', 'rrhh', 'recursos-materiales', 'recursos-financieros', 'sgd-fis', 'mantenimiento', 'otros'],
            MenuGrupo::query()->orderBy('orden')->pluck('slug')->all(),
        );
        $grupo = MenuGrupo::query()->where('slug', 'mantenimiento')->firstOrFail();
        $this->assertEqualsCanonicalizing(['elevadores', 'escaleras-electricas', 'estatus-de-vias-y-andenes'], Seccion::query()->where('menu_grupo_id', $grupo->id)->pluck('slug')->all());
        $this->assertDatabaseHas('equipo_menu_grupo', ['menu_grupo_id' => $grupo->id]);
    }
}
