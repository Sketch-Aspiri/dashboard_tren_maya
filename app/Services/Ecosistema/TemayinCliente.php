<?php

namespace App\Services\Ecosistema;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cliente de Temayin IA. Pregunta de servidor a servidor, firmado con el secreto propio del Dashboard; Temayin usa la
 * clave de IA que la propia persona guardó allá. Nunca registra la pregunta, la respuesta ni secretos.
 */
final class TemayinCliente
{
    public function __construct(private readonly FirmaPuente $firma) {}

    public function activo(): bool
    {
        return $this->firma->temayinConfigurado();
    }

    /**
     * @param  list<array{role: string, content: string}>  $historial
     * @return array{estado: int, datos: array<string, mixed>}  estado 0 = Temayin no respondió.
     */
    public function preguntar(User $user, string $pregunta, array $historial = []): array
    {
        if (! $this->activo()) {
            return ['estado' => 0, 'datos' => []];
        }

        if (blank($user->portal_user_id)) {
            return ['estado' => 404, 'datos' => ['codigo' => 'sin_cuenta']];
        }

        $segundos = (int) config('ecosistema.temayin.timeout', 70);

        try {
            $json = json_encode(['portal_user_id' => $user->portal_user_id, 'pregunta' => $pregunta, 'historial' => $historial], JSON_THROW_ON_ERROR);

            $respuesta = Http::acceptJson()
                ->timeout($segundos)
                ->connectTimeout(5)
                ->withoutRedirecting()
                ->withHeaders($this->firma->encabezadosTemayin('POST', '/interno/chat', $json))
                ->withBody($json, 'application/json')
                ->post(config('ecosistema.temayin.puente_url').'/interno/chat');
        } catch (Throwable $e) {
            Log::warning('Temayin IA no disponible.', ['error' => $e::class]);

            return ['estado' => 0, 'datos' => []];
        }

        return ['estado' => $respuesta->status(), 'datos' => is_array($respuesta->json()) ? $respuesta->json() : []];
    }
}
