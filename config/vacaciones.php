<?php

return [
    /*
    | Hora (America/Cancun) a la que se genera, cada lunes, el consolidado semanal de
    | quién sale y quién entra de vacaciones (vacaciones:consolidado-semanal).
    */
    'consolidado_hora' => env('VACACIONES_CONSOLIDADO_HORA', '07:00'),

    // Año cuyas vacaciones elige hoy el personal (catálogo, topes y selecciones).
    'anio_seleccion' => (int) env('VACACIONES_ANIO_SELECCION', 2027),
];
