<?php

namespace App\Http\Controllers;

use App\Http\Requests\TemayinPreguntaRequest;
use App\Services\Ecosistema\TemayinCliente;
use Illuminate\Http\JsonResponse;

/**
 * Puente del widget de Temayin hacia Temayin IA. El navegador solo habla con este servidor (CSP connect-src 'self').
 * Solo se devuelve lo que el widget necesita; el texto de la respuesta es dato no confiable (el widget lo pinta como texto).
 */
class TemayinChatController extends Controller
{
    private const MENSAJES = [
        'no_disponible' => 'Temayin IA no está disponible en este momento. Mientras tanto, usa las preguntas frecuentes.',
        'sin_clave' => 'Aún no configuras tu clave de IA. Agrégala en Temayin IA para poder preguntar.',
        'sin_cuenta' => 'Tu cuenta aún no tiene acceso a Temayin IA. Pídelo desde el portal.',
    ];

    public function __invoke(TemayinPreguntaRequest $request, TemayinCliente $temayin): JsonResponse
    {
        $r = $temayin->preguntar($request->user(), (string) $request->validated('pregunta'), (array) $request->validated('historial', []));
        $datos = $r['datos'];

        if ($r['estado'] === 200 && is_string($datos['respuesta'] ?? null)) {
            return response()->json(['respuesta' => $datos['respuesta'], 'fuentes' => $this->fuentes((array) ($datos['fuentes'] ?? []))]);
        }

        // 0 (sin respuesta), 401/404 de ruta o cualquier error inesperado: el widget vuelve a las preguntas frecuentes.
        $codigo = is_string($datos['codigo'] ?? null) && in_array($r['estado'], [404, 409, 422, 429], true) ? $datos['codigo'] : 'no_disponible';
        $mensaje = self::MENSAJES[$codigo] ?? (is_string($datos['mensaje'] ?? null) ? mb_substr($datos['mensaje'], 0, 300) : self::MENSAJES['no_disponible']);
        $estado = in_array($r['estado'], [409, 422, 429], true) ? $r['estado'] : ($codigo === 'sin_cuenta' ? 404 : 503);

        return response()->json(['codigo' => $codigo, 'mensaje' => $mensaje, 'configurar' => config('ecosistema.temayin.url').'/mi-ia'], $estado);
    }

    /**
     * Solo título y un enlace a los tutoriales del portal (nunca una URL arbitraria de la respuesta).
     *
     * @param  array<int, mixed>  $fuentes
     * @return list<array{titulo: string, url: ?string}>
     */
    private function fuentes(array $fuentes): array
    {
        $salida = [];
        foreach (array_slice($fuentes, 0, 3) as $f) {
            if (! is_array($f) || ! is_string($f['titulo'] ?? null)) {
                continue;
            }
            $enlace = $f['enlace'] ?? null;
            $url = is_string($enlace) && preg_match('#^/tutoriales/[a-z0-9-]+$#', $enlace)
                ? rtrim((string) config('ecosistema.portal_inicio'), '/').$enlace : null;
            $salida[] = ['titulo' => mb_substr($f['titulo'], 0, 120), 'url' => $url];
        }

        return $salida;
    }
}
