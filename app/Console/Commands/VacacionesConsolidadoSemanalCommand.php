<?php

namespace App\Console\Commands;

use App\Services\Vacaciones\VacacionConsolidadoSemanalService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

/**
 * Cada lunes (America/Cancun) deja listo el consolidado de quién sale y quién entra de vacaciones
 * en la semana que empieza. Se puede repetir sin problema: reemplaza el archivo de esa semana.
 */
class VacacionesConsolidadoSemanalCommand extends Command
{
    protected $signature = 'vacaciones:consolidado-semanal
        {--semana= : Fecha (YYYY-MM-DD) dentro de la semana a generar; por defecto la semana actual}
        {--sin-aviso : Genera el archivo sin avisar a Edificio}';

    protected $description = 'Genera el consolidado semanal de vacaciones (quién sale y quién entra)';

    public function handle(VacacionConsolidadoSemanalService $servicio): int
    {
        try {
            $base = $this->option('semana')
                ? CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->option('semana'), 'America/Cancun')
                : CarbonImmutable::now('America/Cancun');

            if ($base === false) {
                $this->error('La fecha debe ser YYYY-MM-DD.');

                return self::INVALID;
            }

            $consolidado = $servicio->generar($base, null, avisar: ! $this->option('sin-aviso'));
        } catch (Throwable $e) {
            report($e);
            $this->error('No se pudo generar el consolidado: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Semana del %s: salen %d, entran %d → %s', $consolidado->semana_inicio->format('d/m/Y'), $consolidado->salen, $consolidado->entran, $consolidado->ruta));

        return self::SUCCESS;
    }
}
