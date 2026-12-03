<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/** Widget de Temayin con Temayin IA: llamada firmada servidor a servidor, errores que vuelven a las preguntas frecuentes. */
class TemayinChatTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    private const SECRETO = 'secreto-dashboard-a-temayin-de-prueba-0123456789';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        config(['ecosistema.temayin.secreto' => self::SECRETO, 'ecosistema.temayin.puente_url' => 'https://temayin.test', 'ecosistema.temayin.url' => 'https://temayin.test']);
    }

    private function usuario(string $rol = 'Jefe de Zona'): User
    {
        $u = User::factory()->create();
        $u->forceFill(['portal_user_id' => (string) Str::uuid()])->save();

        return tap($u)->assignRole($rol);
    }

    public function test_el_widget_muestra_el_campo_solo_con_el_puente_configurado(): void
    {
        $this->actingAsTwoFactorVerified($this->usuario());
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('data-chat-url="'.route('temayin.chat').'"', false)->assertSee('temayin-pregunta', false);

        config(['ecosistema.temayin.secreto' => null]);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-chat-url', false)->assertDontSee('temayin-pregunta', false);
    }

    public function test_la_pregunta_viaja_firmada_con_el_id_del_portal_y_devuelve_respuesta_y_fuentes(): void
    {
        $u = $this->usuario();
        Http::fake(['temayin.test/interno/chat' => Http::response([
            'respuesta' => 'Así se hace', 'fuentes' => [['titulo' => 'Actividades', 'enlace' => '/tutoriales/tickets-actividades'], ['titulo' => 'Malo', 'enlace' => 'https://evil.test/x']],
        ])]);
        $this->actingAsTwoFactorVerified($u);

        $r = $this->postJson(route('temayin.chat'), ['pregunta' => '¿Cómo creo una actividad?', 'historial' => [['role' => 'user', 'content' => 'hola']]])->assertOk();

        $r->assertJsonPath('respuesta', 'Así se hace')->assertJsonPath('fuentes.0.titulo', 'Actividades')->assertJsonPath('fuentes.1.url', null);
        $this->assertStringEndsWith('/tutoriales/tickets-actividades', $r->json('fuentes.0.url'));

        Http::assertSent(function (Request $q) use ($u): bool {
            $esperada = hash_hmac('sha256', implode("\n", [
                'POST', '/interno/chat', '', 'dashboard', $q->header('X-Puente-Fecha')[0], $q->header('X-Puente-Nonce')[0], hash('sha256', $q->body()),
            ]), self::SECRETO);

            return $q->header('X-Puente-Sistema')[0] === 'dashboard' && hash_equals($esperada, $q->header('X-Puente-Firma')[0])
                && $q['portal_user_id'] === $u->portal_user_id && $q['pregunta'] === '¿Cómo creo una actividad?';
        });
    }

    public function test_errores_de_temayin_se_traducen_y_ofrecen_configurar(): void
    {
        $this->actingAsTwoFactorVerified($this->usuario());

        Http::fake(['temayin.test/*' => Http::sequence()
            ->push(['codigo' => 'sin_clave', 'mensaje' => 'x'], 409)
            ->push(['codigo' => 'limite_diario', 'mensaje' => 'Llegaste al límite de preguntas de hoy.'], 429)]);

        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(409)->assertJsonPath('codigo', 'sin_clave')
            ->assertJsonPath('configurar', 'https://temayin.test/mi-ia');
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(429)->assertJsonPath('codigo', 'limite_diario');
    }

    public function test_temayin_caido_o_respuesta_rara_vuelve_a_las_preguntas_frecuentes(): void
    {
        $this->actingAsTwoFactorVerified($this->usuario());

        Http::fake(['temayin.test/*' => Http::sequence()
            ->push('<html>boom detalle interno</html>', 500)
            ->pushFailedConnection('caído')]);

        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(503)->assertJsonPath('codigo', 'no_disponible')
            ->assertDontSee('boom');
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(503);
    }

    public function test_sin_secreto_cuenta_sin_portal_invitado_y_validacion(): void
    {
        Http::fake();
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertUnauthorized();

        $sinPortal = User::factory()->create();
        $sinPortal->assignRole('Jefe de Zona');
        $this->actingAsTwoFactorVerified($sinPortal);
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(404)->assertJsonPath('codigo', 'sin_cuenta');
        Http::assertNothingSent();

        $this->actingAsTwoFactorVerified($this->usuario());
        $this->postJson(route('temayin.chat'), ['pregunta' => ''])->assertStatus(422);
        $this->postJson(route('temayin.chat'), ['pregunta' => str_repeat('a', 1600)])->assertStatus(422);

        config(['ecosistema.temayin.secreto' => null]);
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(503)->assertJsonPath('codigo', 'no_disponible');
    }

    public function test_limite_por_minuto(): void
    {
        config(['ecosistema.temayin.limite_por_minuto' => 2]);
        Http::fake(['temayin.test/*' => Http::response(['respuesta' => 'ok', 'fuentes' => []])]);
        $this->actingAsTwoFactorVerified($this->usuario());

        $this->postJson(route('temayin.chat'), ['pregunta' => 'a'])->assertOk();
        $this->postJson(route('temayin.chat'), ['pregunta' => 'b'])->assertOk();
        $this->postJson(route('temayin.chat'), ['pregunta' => 'c'])->assertStatus(429);
    }

    public function test_el_rol_personal_puede_usar_la_ruta(): void
    {
        Http::fake(['temayin.test/*' => Http::response(['respuesta' => 'ok', 'fuentes' => []])]);
        $this->actingAsTwoFactorVerified($this->usuario('Personal'));
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertOk();
    }
}
