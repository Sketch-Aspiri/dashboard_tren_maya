<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Estacion;
use App\Models\User;
use App\Models\VacacionCatalogoPeriodo;
use App\Models\VacacionEstacionEnvio;
use App\Models\VacacionPlan;
use App\Notifications\AvisoDashboard;
use App\Services\Vacaciones\VacacionCatalogoService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Carga de vacaciones por el jefe de estación para quien no pudo entrar, envío de la estación a Edificio,
 * visto bueno o devolución y Excel para Coordinación Central.
 */
class VacacionEstacionTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    private Estacion $estacion;

    private Estacion $otra;

    protected function setUp(): void
    {
        parent::setUp();

        config(['vacaciones.anio_seleccion' => 2027]);
        $this->seed(RoleSeeder::class);
        $this->estacion = Estacion::factory()->create(['nombre' => 'Tulum', 'codigo' => '25', 'orden' => 1]);
        $this->otra = Estacion::factory()->create(['nombre' => 'Bacalar', 'codigo' => '29', 'orden' => 2]);
        app(VacacionCatalogoService::class)->generar(2027);
    }

    private function empleado(?Estacion $estacion = null, array $datos = []): Empleado
    {
        return Empleado::factory()->create($datos + ['estacion_id' => ($estacion ?? $this->estacion)->id, 'fecha_ingreso' => '2020-03-01']);
    }

    private function cuenta(string $rol, array $datos = []): User
    {
        $user = User::factory()->create();
        $user->forceFill($datos)->save();
        $user->assignRole($rol);

        return $user;
    }

    private function jefe(?Estacion $estacion = null): User
    {
        return $this->cuenta('Estación', ['estacion_id' => ($estacion ?? $this->estacion)->id, 'area' => 'jefe']);
    }

    private function personaDe(Empleado $empleado): User
    {
        return $this->cuenta('Personal', ['empleado_id' => $empleado->id]);
    }

    private function como(User $user): static
    {
        $this->actingAsTwoFactorVerified($user);

        return $this;
    }

    /** @return array<int, int> 20 días: 10 en el primer trimestre y 10 en el segundo. */
    private function veinteDias(string $primero = '2027-01-11', string $segundo = '2027-05-10'): array
    {
        $id = fn (string $inicio) => VacacionCatalogoPeriodo::query()->where(['anio' => 2027, 'inicio' => $inicio, 'dias' => 10])->value('id');

        return [1 => $id($primero), 2 => $id($segundo)];
    }

    private function carga(User $jefe, Empleado $empleado, ?array $periodos = null)
    {
        return $this->como($jefe)->post(route('vacaciones.seleccion.cargar.guardar', $empleado), ['periodos' => $periodos ?? $this->veinteDias()]);
    }

    private function plan(Empleado $empleado): VacacionPlan
    {
        return VacacionPlan::query()->where('empleado_id', $empleado->id)->firstOrFail();
    }

    private function envio(?Estacion $estacion = null): ?VacacionEstacionEnvio
    {
        return VacacionEstacionEnvio::query()->where('estacion_id', ($estacion ?? $this->estacion)->id)->first();
    }

    public function test_chief_loads_missing_people_sends_station_and_building_approves(): void
    {
        $pidio = $this->empleado(datos: ['nombre_completo' => 'Ana Pidio Sola']);
        $falto = $this->empleado(datos: ['nombre_completo' => 'Beto No Entro']);
        $persona = $this->personaDe($pidio);
        $jefe = $this->jefe();
        $edificio = $this->cuenta('Edificio');
        Notification::fake();

        $this->como($persona)->put(route('vacaciones.mi.guardar'), ['periodos' => $this->veinteDias()])->assertSessionHasNoErrors();
        $this->como($persona)->post(route('vacaciones.mi.enviar'))->assertSessionHasNoErrors();
        Notification::assertSentTo($jefe, AvisoDashboard::class);
        Notification::assertNotSentTo($edificio, AvisoDashboard::class);

        $this->como($jefe)->get(route('vacaciones.seleccion.revision'))->assertOk()
            ->assertSee('Ana Pidio Sola')->assertSee('Beto No Entro')->assertSee('Faltan 1 de 2')
            ->assertDontSee(route('vacaciones.seleccion.enviar'), false);
        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'))->assertSessionHasErrors('estacion');

        $this->como($jefe)->get(route('vacaciones.seleccion.cargar', $falto))->assertOk()->assertSee('Beto No Entro');
        $this->carga($jefe, $falto)->assertSessionHasNoErrors();
        $this->assertSame('enviada', $this->plan($falto)->estado);
        $this->assertSame($jefe->id, $this->plan($falto)->cargada_por);
        $this->assertNull($this->plan($pidio)->cargada_por);

        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'))->assertSessionHasNoErrors();
        $this->assertSame('en_edificio', $this->envio()->estado);
        Notification::assertSentTo($edificio, AvisoDashboard::class);

        $this->como($edificio)->get(route('vacaciones.seleccion.revision'))->assertOk()
            ->assertSee('Beto No Entro')->assertSee(route('vacaciones.seleccion.visto-bueno', $this->estacion), false);
        $this->como($edificio)->post(route('vacaciones.seleccion.visto-bueno', $this->estacion))->assertSessionHasNoErrors();

        $this->assertSame('visto_bueno', $this->envio()->estado);
        $this->assertSame(['autorizada', 'autorizada'], VacacionPlan::query()->pluck('estado')->all());
        $this->assertSame($edificio->id, $this->plan($falto)->resuelta_por);
        Notification::assertSentTo($persona, AvisoDashboard::class);
        $this->assertDatabaseCount('vacacion_periodos', 0);

        foreach (['selección cargada por el jefe de estación', 'estación enviada a Edificio', 'visto bueno de la estación'] as $evento) {
            $this->assertDatabaseHas('activity_log', ['log_name' => 'vacaciones', 'description' => $evento]);
        }
    }

    public function test_chief_cannot_touch_another_station_or_inactive_people(): void
    {
        $ajeno = $this->empleado($this->otra);
        $baja = $this->empleado(datos: ['estatus' => 'vacante']);
        $jefe = $this->jefe();

        $this->como($jefe)->get(route('vacaciones.seleccion.cargar', $ajeno))->assertNotFound();
        $this->carga($jefe, $ajeno)->assertNotFound();
        $this->como($jefe)->post(route('vacaciones.seleccion.sin', $ajeno))->assertNotFound();
        $this->carga($jefe, $baja)->assertNotFound();
        $this->assertDatabaseCount('vacacion_planes', 0);
    }

    public function test_only_the_station_chief_can_load_and_send(): void
    {
        $empleado = $this->empleado();
        $cuentas = [
            $this->cuenta('Estación', ['estacion_id' => $this->estacion->id, 'area' => 'rh']),
            $this->cuenta('Jefe de Zona'),
            $this->cuenta('Administrador'),
            $this->personaDe($this->empleado()),
        ];

        foreach ($cuentas as $cuenta) {
            $this->como($cuenta)->get(route('vacaciones.seleccion.cargar', $empleado))->assertForbidden();
            $this->carga($cuenta, $empleado)->assertForbidden();
            $this->como($cuenta)->post(route('vacaciones.seleccion.sin', $empleado))->assertForbidden();
            $this->como($cuenta)->delete(route('vacaciones.seleccion.sin.quitar', $empleado))->assertForbidden();
            $this->como($cuenta)->post(route('vacaciones.seleccion.enviar'))->assertForbidden();
        }

        $this->assertDatabaseMissing('vacacion_planes', ['empleado_id' => $empleado->id]);
    }

    public function test_chief_as_additional_area_can_load_and_guest_cannot(): void
    {
        $empleado = $this->empleado();
        $this->post(route('vacaciones.seleccion.cargar.guardar', $empleado))->assertRedirect(route('login'));

        $jefe = $this->cuenta('Estación', ['estacion_id' => $this->estacion->id, 'area' => 'rh', 'areas_adicionales' => ['jefe']]);
        $this->carga($jefe, $empleado)->assertSessionHasNoErrors();
    }

    public function test_load_respects_rules_and_keeps_previous_selection_when_rejected(): void
    {
        $empleado = $this->empleado();
        $jefe = $this->jefe();
        $this->carga($jefe, $empleado)->assertSessionHasNoErrors();
        $antes = $this->plan($empleado)->selecciones()->pluck('catalogo_periodo_id')->all();

        // Incompleta: solo 10 de 20 días.
        $this->carga($jefe, $empleado, [1 => $this->veinteDias('2027-02-08')[1]])->assertSessionHasErrors('plan');
        $this->carga($jefe, $empleado, [1 => 999999])->assertSessionHasErrors('plan');
        $this->como($jefe)->post(route('vacaciones.seleccion.cargar.guardar', $empleado), [])->assertSessionHasErrors('periodos');

        $this->assertSame('enviada', $this->plan($empleado)->estado);
        $this->assertSame($antes, $this->plan($empleado)->selecciones()->pluck('catalogo_periodo_id')->all());
    }

    public function test_load_respects_station_cap(): void
    {
        $jefe = $this->jefe();
        $this->carga($jefe, $this->empleado())->assertSessionHasNoErrors();
        $this->carga($jefe, $this->empleado())->assertSessionHasNoErrors();

        $this->carga($jefe, $this->empleado())->assertSessionHasErrors('plan');
    }

    public function test_extra_fields_are_ignored_on_load(): void
    {
        $empleado = $this->empleado();

        $this->como($this->jefe())->post(route('vacaciones.seleccion.cargar.guardar', $empleado), [
            'periodos' => $this->veinteDias(), 'estado' => 'autorizada', 'dias_correspondientes' => 30,
        ])->assertSessionHasNoErrors();

        $this->assertSame('enviada', $this->plan($empleado)->estado);
        $this->assertSame(20, $this->plan($empleado)->dias_correspondientes);
    }

    public function test_no_vacation_mark_completes_station_and_can_be_removed(): void
    {
        $empleado = $this->empleado();
        $jefe = $this->jefe();

        $this->como($jefe)->post(route('vacaciones.seleccion.sin', $empleado))->assertSessionHasNoErrors();
        $this->assertTrue($this->plan($empleado)->sin_vacaciones);
        $this->como($jefe)->delete(route('vacaciones.seleccion.sin.quitar', $empleado))->assertSessionHasNoErrors();
        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'))->assertSessionHasErrors('estacion');

        $this->como($jefe)->post(route('vacaciones.seleccion.sin', $empleado));
        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'))->assertSessionHasNoErrors();
    }

    public function test_sent_station_is_frozen_for_chief_person_and_zone(): void
    {
        $empleado = $this->empleado();
        $persona = $this->personaDe($empleado);
        $jefe = $this->jefe();
        $this->carga($jefe, $empleado);
        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'));
        $plan = $this->plan($empleado);

        $this->carga($jefe, $empleado)->assertSessionHasErrors('plan');
        $this->como($jefe)->post(route('vacaciones.seleccion.sin', $empleado))->assertSessionHasErrors('plan');
        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'))->assertSessionHasErrors('plan');
        $this->como($persona)->post(route('vacaciones.mi.retirar'))->assertSessionHasErrors('plan');
        $this->como($persona)->put(route('vacaciones.mi.guardar'), ['periodos' => []])->assertSessionHasErrors();
        $this->como($persona)->get(route('vacaciones.mi.show'))->assertOk()->assertSee('ya se envió a Edificio')->assertDontSee('Guardar borrador');
        $this->como($this->cuenta('Jefe de Zona'))->patch(route('vacaciones.seleccion.dias', $plan), ['dias' => 10])->assertSessionHasErrors('plan');

        $this->assertSame('enviada', $plan->fresh()->estado);
        $this->assertSame(20, $plan->fresh()->dias_correspondientes);
    }

    public function test_building_returns_station_keeping_selections_and_chief_resends(): void
    {
        $uno = $this->empleado();
        $dos = $this->empleado();
        $jefe = $this->jefe();
        $edificio = $this->cuenta('Edificio');
        $this->carga($jefe, $uno);
        $this->carga($jefe, $dos);
        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'));

        $this->como($edificio)->post(route('vacaciones.seleccion.devolver', $this->estacion), ['comentario' => ''])->assertSessionHasErrors('comentario');
        $this->como($edificio)->post(route('vacaciones.seleccion.devolver', $this->estacion), ['comentario' => 'Cambiar mayo'])->assertSessionHasNoErrors();

        $this->assertSame('devuelta', $this->envio()->estado);
        $this->assertSame('enviada', $this->plan($uno)->estado);
        $this->como($jefe)->get(route('vacaciones.seleccion.revision'))->assertOk()->assertSee('Cambiar mayo');

        // Corrige solo a una persona y reenvía.
        $this->carga($jefe, $dos, $this->veinteDias('2027-01-11', '2027-06-14'))->assertSessionHasNoErrors();
        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'))->assertSessionHasNoErrors();
        $this->assertSame('en_edificio', $this->envio()->estado);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'vacaciones', 'description' => 'selección de la estación devuelta']);
    }

    public function test_building_cannot_resolve_before_the_station_is_sent_and_others_never(): void
    {
        $empleado = $this->empleado();
        $jefe = $this->jefe();
        $this->carga($jefe, $empleado);
        $edificio = $this->cuenta('Edificio');

        $this->como($edificio)->post(route('vacaciones.seleccion.visto-bueno', $this->estacion))->assertSessionHasErrors('estacion');
        $this->como($edificio)->post(route('vacaciones.seleccion.devolver', $this->estacion), ['comentario' => 'x'])->assertSessionHasErrors('estacion');
        $this->como($edificio)->get(route('vacaciones.seleccion.revision'))->assertOk()->assertDontSee($empleado->nombre_completo, false);

        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'));
        // Sin pasar por la bandeja por persona: aparece una sola vez, en la tarjeta de su estación.
        $html = (string) $this->como($edificio)->get(route('vacaciones.seleccion.revision', ['estado' => 'enviada']))->getContent();
        $this->assertSame(1, substr_count($html, '>'.e($empleado->nombre_completo).'<'));

        foreach ([$jefe, $this->cuenta('Jefe de Zona'), $this->personaDe($this->empleado($this->otra))] as $cuenta) {
            $this->como($cuenta)->post(route('vacaciones.seleccion.visto-bueno', $this->estacion))->assertForbidden();
            $this->como($cuenta)->post(route('vacaciones.seleccion.devolver', $this->estacion), ['comentario' => 'x'])->assertForbidden();
            $this->como($cuenta)->get(route('vacaciones.seleccion.excel'))->assertForbidden();
        }

        $this->assertSame('enviada', $this->plan($empleado)->estado);
    }

    public function test_approval_is_blocked_when_someone_new_has_no_selection(): void
    {
        $jefe = $this->jefe();
        $this->carga($jefe, $this->empleado());
        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'));
        $this->empleado(datos: ['nombre_completo' => 'Nueva Persona']);

        $this->como($this->cuenta('Edificio'))->post(route('vacaciones.seleccion.visto-bueno', $this->estacion))->assertSessionHasErrors('estacion');
        $this->assertSame('en_edificio', $this->envio()->estado);
    }

    public function test_previously_authorized_plans_do_not_block_the_station(): void
    {
        $empleado = $this->empleado();
        $jefe = $this->jefe();
        $this->carga($jefe, $empleado);
        $this->plan($empleado)->update(['estado' => 'autorizada']);

        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'))->assertSessionHasNoErrors();
        $this->carga($jefe, $empleado)->assertSessionHasErrors('plan');
    }

    public function test_transferred_person_is_loaded_in_the_new_station(): void
    {
        $empleado = $this->empleado($this->otra);
        $this->carga($this->jefe($this->otra), $empleado);
        $empleado->update(['estacion_id' => $this->estacion->id]);
        $jefe = $this->jefe();

        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'))->assertSessionHasErrors('estacion');
        $this->carga($jefe, $empleado)->assertSessionHasNoErrors();

        $this->assertSame($this->estacion->id, $this->plan($empleado)->estacion_id);
        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'))->assertSessionHasNoErrors();
    }

    public function test_zone_changing_days_of_a_sent_plan_requires_loading_it_again(): void
    {
        $empleado = $this->empleado();
        $jefe = $this->jefe();
        $this->carga($jefe, $empleado);

        $this->como($this->cuenta('Jefe de Zona'))->patch(route('vacaciones.seleccion.dias', $this->plan($empleado)), ['dias' => 10])->assertSessionHasNoErrors();

        $this->assertSame('borrador', $this->plan($empleado)->estado);
        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'))->assertSessionHasErrors('estacion');
    }

    public function test_building_acts_as_chief_of_its_own_staff(): void
    {
        $zonal = Estacion::factory()->create(['nombre' => 'Edificio Zonal Este', 'codigo' => Estacion::CODIGO_EDIFICIO, 'orden' => 0]);
        $empleado = $this->empleado($zonal);
        $persona = $this->personaDe($empleado);
        $edificio = $this->cuenta('Edificio');
        Notification::fake();

        $this->como($persona)->put(route('vacaciones.mi.guardar'), ['periodos' => $this->veinteDias()]);
        $this->como($persona)->post(route('vacaciones.mi.enviar'))->assertSessionHasNoErrors();
        Notification::assertSentTo($edificio, AvisoDashboard::class);

        $this->carga($edificio, $this->empleado())->assertNotFound();
        $this->como($edificio)->post(route('vacaciones.seleccion.enviar'))->assertSessionHasNoErrors();
        $this->como($edificio)->post(route('vacaciones.seleccion.visto-bueno', $zonal))->assertSessionHasNoErrors();
        $this->assertSame('autorizada', $this->plan($empleado)->estado);
    }

    public function test_excel_has_only_approved_stations_and_never_formulas(): void
    {
        $aprobado = $this->empleado(datos: ['nombre_completo' => '=HYPERLINK("x")']);
        $sin = $this->empleado(datos: ['nombre_completo' => 'Sin Vacaciones Prueba']);
        $pendiente = $this->empleado($this->otra, ['nombre_completo' => 'Pendiente Prueba']);
        $jefe = $this->jefe();
        $otroJefe = $this->jefe($this->otra);
        $edificio = $this->cuenta('Edificio');
        $this->carga($jefe, $aprobado);
        $this->como($jefe)->post(route('vacaciones.seleccion.sin', $sin));
        $this->como($jefe)->post(route('vacaciones.seleccion.enviar'));
        $this->carga($otroJefe, $pendiente);
        $this->como($otroJefe)->post(route('vacaciones.seleccion.enviar'));
        $this->como($edificio)->post(route('vacaciones.seleccion.visto-bueno', $this->estacion))->assertSessionHasNoErrors();

        $respuesta = $this->como($edificio)->get(route('vacaciones.seleccion.excel'))->assertOk();
        $libro = IOFactory::load($respuesta->baseResponse->getFile()->getPathname());
        $hoja = $libro->getSheetByName('GENERAL');
        $nombres = array_column(array_slice($hoja->toArray(), 1), 1);
        sort($nombres);

        $this->assertSame(['=HYPERLINK("x")', 'Sin Vacaciones Prueba'], $nombres);
        $this->assertNotNull($libro->getSheetByName('Tulum'));
        $this->assertNull($libro->getSheetByName('Bacalar'));
        foreach ($hoja->getCellCollection()->getCoordinates() as $celda) {
            $this->assertFalse($hoja->getCell($celda)->isFormula());
        }
    }
}
