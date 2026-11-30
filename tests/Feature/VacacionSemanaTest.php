<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Estacion;
use App\Models\User;
use App\Models\VacacionCatalogoPeriodo;
use App\Models\VacacionConsolidado;
use App\Models\VacacionDiaInhabil;
use App\Models\VacacionPeriodo;
use App\Models\VacacionPersona;
use App\Models\VacacionPlan;
use App\Models\VacacionSeleccion;
use App\Notifications\AvisoDashboard;
use App\Services\Vacaciones\VacacionSemanaService;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Semana de vacaciones: quién sale, quién entra, el calendario y el consolidado de cada lunes.
 */
class VacacionSemanaTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    private Estacion $morelos;

    private Estacion $tulum;

    private VacacionPeriodo $rol;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        $this->morelos = Estacion::factory()->create(['nombre' => 'Puerto Morelos', 'codigo' => '23', 'orden' => 1]);
        $this->tulum = Estacion::factory()->create(['nombre' => 'Tulum', 'codigo' => '25', 'orden' => 2]);
        $this->rol = VacacionPeriodo::query()->create(['anio' => 2026, 'version' => 1, 'estado' => 'vigente']);
    }

    private function usuario(string $rol, ?Estacion $estacion = null): User
    {
        $user = User::factory()->create(array_filter(['estacion_id' => $estacion?->id]));
        $user->assignRole($rol);

        return $user;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $tramos
     */
    private function persona(string $numero, string $nombre, Estacion $estacion, array $tramos, ?VacacionPeriodo $rol = null): void
    {
        $rol ??= $this->rol;
        $persona = VacacionPersona::query()->create(['periodo_id' => $rol->id, 'estacion_id' => $estacion->id, 'no_empleado' => $numero, 'nombre' => $nombre, 'dias_otorgados' => 20]);

        foreach ($tramos as $i => [$inicio, $fin]) {
            $persona->tramos()->create(['periodo_id' => $rol->id, 'estacion_id' => $estacion->id, 'trimestre' => $i + 1, 'inicio' => $inicio, 'fin' => $fin, 'dias' => 5]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function semana(string $fecha, ?int $estacion = null): array
    {
        return app(VacacionSemanaService::class)->semana(CarbonImmutable::parse($fecha), $estacion);
    }

    /**
     * @param  iterable<array<string, mixed>>  $periodos
     * @return array<string, string>
     */
    private function fechas(iterable $periodos, string $campo): array
    {
        return collect($periodos)->mapWithKeys(fn (array $p) => [$p['nombre'] => $p[$campo]->toDateString()])->all();
    }

    public function test_termino_entre_semana_entra_el_siguiente_habil_y_el_lunes_a_lunes_entra_ese_lunes(): void
    {
        // Del lunes 6 al viernes 10: entra el lunes 13.
        $this->persona('1', 'Viernes', $this->morelos, [['2026-04-06', '2026-04-10']]);
        // Lunes 30 de marzo a lunes 13: se presenta ese lunes.
        $this->persona('2', 'Lunes', $this->morelos, [['2026-03-30', '2026-04-13']]);
        // Sale el miércoles 15.
        $this->persona('3', 'Miercoles', $this->tulum, [['2026-04-15', '2026-04-17']]);

        $semana = $this->semana('2026-04-16');

        $this->assertSame('2026-04-13', $semana['lunes']->toDateString());
        $this->assertSame(['Miercoles' => '2026-04-15'], $this->fechas($semana['salen'], 'sale'));
        $this->assertEquals(['Viernes' => '2026-04-13', 'Lunes' => '2026-04-13'], $this->fechas($semana['entran'], 'entra'));
        $this->assertSame([5, 10], $semana['entran']->sortBy('dias')->pluck('dias')->values()->all());

        $miercoles = $semana['personas']->firstWhere('nombre', 'Miercoles');
        $this->assertSame([null, null, 'sale', 'vacaciones', 'vacaciones', null, null], $miercoles['marcas']);
    }

    public function test_un_termino_en_viernes_entra_hasta_la_semana_siguiente(): void
    {
        $this->persona('1', 'Ana', $this->morelos, [['2026-04-06', '2026-04-10']]);

        $this->assertCount(0, $this->semana('2026-04-06')['entran']);
        $this->assertCount(1, $this->semana('2026-04-06')['salen']);
        $this->assertCount(1, $this->semana('2026-04-13')['entran']);
        $this->assertCount(0, $this->semana('2026-04-20')['personas']);
    }

    public function test_periodos_seguidos_no_reportan_entrada_ni_salida_intermedia(): void
    {
        $this->persona('1', 'Seguidas', $this->morelos, [['2026-04-06', '2026-04-10'], ['2026-04-13', '2026-04-17']]);

        $semana = $this->semana('2026-04-13');

        $this->assertCount(0, $semana['salen']);
        $this->assertCount(0, $semana['entran']);
        $this->assertSame(['vacaciones', 'vacaciones', 'vacaciones', 'vacaciones', 'vacaciones', null, null], $semana['personas']->sole()['marcas']);
    }

    public function test_los_inhabiles_recorren_la_entrada(): void
    {
        VacacionDiaInhabil::query()->create(['anio' => 2026, 'fecha' => '2026-04-13', 'nombre' => 'Asueto']);
        $this->persona('1', 'Ana', $this->morelos, [['2026-04-06', '2026-04-10']]);

        $this->assertSame(['Ana' => '2026-04-14'], $this->fechas($this->semana('2026-04-13')['entran'], 'entra'));
    }

    public function test_cuentan_solo_las_selecciones_autorizadas_y_el_rol_vigente(): void
    {
        $viejo = VacacionPeriodo::query()->create(['anio' => 2025, 'version' => 1, 'estado' => 'reemplazado']);
        $this->persona('9', 'Reemplazado', $this->morelos, [['2027-01-11', '2027-01-15']], $viejo);
        $periodo = VacacionCatalogoPeriodo::query()->create(['anio' => 2027, 'inicio' => '2027-01-11', 'fin' => '2027-01-15', 'dias' => 5, 'trimestre' => 1, 'autorizado' => true]);

        foreach ([VacacionPlan::AUTORIZADA => 'Autorizada', VacacionPlan::ENVIADA => 'Enviada'] as $estado => $nombre) {
            $empleado = Empleado::factory()->create(['nombre_completo' => $nombre, 'estacion_id' => $this->tulum->id]);
            $plan = VacacionPlan::query()->create(['anio' => 2027, 'empleado_id' => $empleado->id, 'estacion_id' => $this->tulum->id, 'dias_correspondientes' => 5, 'estado' => $estado]);
            VacacionSeleccion::query()->create(['plan_id' => $plan->id, 'trimestre' => 1, 'catalogo_periodo_id' => $periodo->id]);
        }

        $this->assertSame(['Autorizada' => '2027-01-11'], $this->fechas($this->semana('2027-01-11')['salen'], 'sale'));
        $this->assertSame(['Autorizada' => '2027-01-18'], $this->fechas($this->semana('2027-01-18')['entran'], 'entra'));
    }

    public function test_la_estacion_ve_solo_su_gente_y_no_descarga_ni_genera(): void
    {
        $this->persona('1', 'Ana Morelos', $this->morelos, [['2026-04-13', '2026-04-17']]);
        $this->persona('2', 'Carla Tulum', $this->tulum, [['2026-04-13', '2026-04-17']]);
        $this->artisan('vacaciones:consolidado-semanal', ['--semana' => '2026-04-13'])->assertSuccessful();
        $this->actingAsTwoFactorVerified($this->usuario('Estación', $this->morelos));

        $this->get(route('vacaciones.semana.index', ['semana' => '2026-04-13']))->assertOk()
            ->assertSee('Ana Morelos')->assertDontSee('Carla Tulum')->assertDontSee('Descargar Excel');
        $this->get(route('vacaciones.semana.descargar', VacacionConsolidado::query()->sole()))->assertForbidden();
        $this->post(route('vacaciones.semana.generar'))->assertForbidden();
    }

    public function test_invitado_y_fecha_invalida(): void
    {
        $this->get(route('vacaciones.semana.index'))->assertRedirect(route('login'));

        $this->actingAsTwoFactorVerified($this->usuario('Edificio'));
        $this->get(route('vacaciones.semana.index'))->assertOk();
        $this->get(route('vacaciones.semana.index', ['semana' => 'ayer']))->assertInvalid('semana');
    }

    public function test_el_comando_genera_el_libro_avisa_a_edificio_y_no_duplica(): void
    {
        Notification::fake();
        $edificio = $this->usuario('Edificio');
        $this->persona('1', '=1+1', $this->morelos, [['2026-04-13', '2026-04-17']]);
        $this->persona('2', 'Carla Tulum', $this->tulum, [['2026-04-06', '2026-04-10']]);

        $this->artisan('vacaciones:consolidado-semanal', ['--semana' => '2026-04-15'])->assertSuccessful();

        $consolidado = VacacionConsolidado::query()->sole();
        $this->assertSame('2026-04-13', $consolidado->semana_inicio->toDateString());
        $this->assertSame([1, 1, 2], [$consolidado->salen, $consolidado->entran, $consolidado->personas]);
        Notification::assertSentTo($edificio, AvisoDashboard::class);

        $libro = IOFactory::load(Storage::disk('local')->path($consolidado->ruta));
        $this->assertSame(['CONSOLIDADO', 'CALENDARIO', 'Puerto Morelos', 'Tulum'], $libro->getSheetNames());
        $this->assertSame('s', $libro->getSheetByName('Puerto Morelos')->getCell('C2')->getDataType());
        $this->assertSame('SALE', $libro->getSheetByName('Puerto Morelos')->getCell('D2')->getValue());
        $this->assertSame('ENTRA', $libro->getSheetByName('Tulum')->getCell('D2')->getValue());

        $this->artisan('vacaciones:consolidado-semanal', ['--semana' => '2026-04-13', '--sin-aviso' => true])->assertSuccessful();
        $this->assertSame(1, VacacionConsolidado::query()->count());

        $this->actingAsTwoFactorVerified($edificio);
        $this->get(route('vacaciones.semana.index', ['semana' => '2026-04-13']))->assertOk()->assertSee('Carla Tulum')->assertSee('Descargar Excel');
        $this->get(route('vacaciones.semana.descargar', $consolidado))->assertOk()->assertDownload($consolidado->nombre);
        $this->post(route('vacaciones.semana.generar'), ['semana' => '2026-04-20'])->assertSessionHasNoErrors();
        $this->assertSame(2, VacacionConsolidado::query()->count());
    }

    public function test_el_comando_esta_programado_los_lunes_en_cancun(): void
    {
        $evento = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->command, 'vacaciones:consolidado-semanal'));

        $this->assertNotNull($evento);
        $this->assertSame('0 7 * * 1', $evento->expression);
        $this->assertSame('America/Cancun', (string) $evento->timezone);
    }
}
