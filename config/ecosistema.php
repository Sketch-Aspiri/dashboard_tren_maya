<?php

/*
 * Ecosistema Zona Oriente: el Dashboard y el sistema de Tickets se usan como
 * uno solo (selector de sistema, tema compartido y, en fases siguientes,
 * inicio de sesión único y datos compartidos). Ver docs/ECOSISTEMA.md.
 */
return [

    // Este sistema dentro del ecosistema.
    'sistema' => 'dashboard',

    // Dirección pública de cada sistema (sin diagonal final).
    'urls' => array_filter([
        'dashboard' => rtrim((string) env('ECOSISTEMA_DASHBOARD_URL', 'https://dashboard.zonaorientetm.tech'), '/'),
        'tickets' => rtrim((string) env('ECOSISTEMA_TICKETS_URL', 'https://tickets.zonaorientetm.tech'), '/'),
        // Portal (zonaorientetm.tech): si se define, es el origen del inicio y cierre de sesión únicos (en lugar del
        // otro sistema). Apagado por omisión: se activa cuando las cuentas ya están emparejadas con el portal.
        'portal' => env('ECOSISTEMA_PORTAL_URL') ? rtrim((string) env('ECOSISTEMA_PORTAL_URL'), '/') : null,
    ]),

    // Enlace de Oficios para el selector de sistemas (no participa en el inicio único, por eso no va en `urls`).
    'oficios_enlace' => rtrim((string) env('ECOSISTEMA_OFICIOS_URL', 'https://oficios.zonaorientetm.tech'), '/'),

    // Destino del logo de la barra: el portal central. Independiente del inicio único (ECOSISTEMA_PORTAL_URL).
    'portal_inicio' => rtrim((string) env('ECOSISTEMA_PORTAL_INICIO_URL', 'https://zonaorientetm.tech'), '/'),
    // Lo que abre el logo: el panel «Mis sistemas» del portal (/inicio), no su portada pública.
    'portal_panel' => rtrim((string) env('ECOSISTEMA_PORTAL_INICIO_URL', 'https://zonaorientetm.tech'), '/').'/inicio',

    // Inicio de sesión único entre los dos sistemas (App\Services\Ecosistema\InicioUnicoService).
    // ECOSISTEMA_SSO_SECRET: el MISMO valor en los .env de ambos sistemas (32+ caracteres aleatorios;
    // `php -r "echo bin2hex(random_bytes(32));"`). Sin él, cada sistema pide su propio login.
    'sso' => [
        'secreto' => env('ECOSISTEMA_SSO_SECRET'),
        // Vigencia de cada código firmado, en segundos.
        'vigencia' => 60,
        // Tras preguntarle al otro sistema, no se vuelve a preguntar en estos minutos (evita ciclos).
        'reintento_minutos' => 5,
    ],

    // Puente interno entre los dos servidores (App\Services\Ecosistema\FirmaPuente): llamadas firmadas con
    // HMAC, nunca desde el navegador. Un secreto por dirección, el MISMO valor en los dos .env (32+ caracteres):
    //   ECOSISTEMA_PUENTE_SECRETO_DASHBOARD firma lo que el Dashboard le pide a Tickets;
    //   ECOSISTEMA_PUENTE_SECRETO_TICKETS firma lo que Tickets le pide al Dashboard.
    // Sin secretos el puente queda apagado (las rutas /interno responden 404) y nada cambia.
    'puente' => [
        'secreto_entrada' => env('ECOSISTEMA_PUENTE_SECRETO_TICKETS'),
        'secreto_salida' => env('ECOSISTEMA_PUENTE_SECRETO_DASHBOARD'),
        // Dirección con la que este servidor llama a Tickets (por omisión, la pública).
        'url' => rtrim((string) (env('ECOSISTEMA_PUENTE_TICKETS_URL') ?: env('ECOSISTEMA_TICKETS_URL', 'https://tickets.zonaorientetm.tech')), '/'),
        // IPs desde las que se aceptan llamadas (separadas por coma; vacío = cualquiera, solo vale la firma).
        'ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('ECOSISTEMA_PUENTE_IPS', ''))))),
        // Diferencia máxima de reloj aceptada, en segundos.
        'ventana' => 300,
        'timeout' => 3,
        // Segundos que se guardan los pendientes de Tickets de cada persona.
        'cache_pendientes' => 60,
        // Puente con el PORTAL (cuentas aprobadas allá, catálogo de estaciones): secreto propio, distinto del de
        // Tickets. Sin él, /interno/portal/* responde 404.
        'portal' => [
            'secreto' => env('ECOSISTEMA_PUENTE_SECRETO_PORTAL'),
            // Dirección con la que este servidor llama al portal (foto de perfil única).
            'url' => rtrim((string) env('ECOSISTEMA_PORTAL_PUENTE_URL', 'https://zonaorientetm.tech'), '/'),
        ],
    ],

    // Temayin IA (chatbot con los manuales; cada persona usa su propia clave de IA). El widget de Temayin le pregunta por el
    // servidor (nunca desde el navegador), firmado con el secreto TEMAYIN_PUENTE_SECRETO_DASHBOARD (el MISMO valor en el .env de
    // Temayin; 32+ caracteres). Sin secreto el widget solo muestra las preguntas frecuentes.
    'temayin' => [
        // Dirección pública (enlace «Configurar mi IA»).
        'url' => rtrim((string) env('ECOSISTEMA_TEMAYIN_URL', 'https://temayin.zonaorientetm.tech'), '/'),
        'puente_url' => rtrim((string) (env('ECOSISTEMA_PUENTE_TEMAYIN_URL') ?: env('ECOSISTEMA_TEMAYIN_URL', 'https://temayin.zonaorientetm.tech')), '/'),
        'secreto' => env('TEMAYIN_PUENTE_SECRETO_DASHBOARD'),
        // Debe superar el tiempo que Temayin espera a la IA del proveedor (60 s).
        'timeout' => 70,
        'limite_por_minuto' => 6,
    ],

    // Foto de perfil única: el portal es el origen; este sistema guarda una copia y avisa de sus cambios.
    'avatares' => [
        'directorio' => 'avatars',
        'tamano' => 256,
        'max_kb' => (int) env('AVATAR_MAX_KB', 4096),
        'max_dimension' => 6000,
    ],

    // Herramientas para IA por el puente (App\Services\Ecosistema\IaHerramientas): el MCP de Tickets publica las consultas
    // del asistente y la captura de asistencia. APAGADO por omisión (las rutas /interno/ia responden 404): se enciende con
    // ECOSISTEMA_IA=true. Además de la firma del puente, cada cliente MCP necesita su permiso en Tickets.
    'ia' => [
        'habilitada' => (bool) env('ECOSISTEMA_IA', false),
        // "Hoy" para la captura de asistencia: la IA solo captura el día de hoy en esta zona horaria.
        'zona_horaria' => 'America/Cancun',
        // Filas máximas por llamada de captura.
        'max_registros' => 200,
        // Cuenta de sistema que figura como quien registró (sin rol ni acceso: nadie inicia sesión con ella).
        'cuenta' => [
            'correo' => 'asistente-ia@sistema.invalid',
            'nombre' => 'Asistente IA (automático)',
        ],
    ],

    // Actividades que Tickets crea por eventos del Dashboard (App\Services\Ecosistema\ActividadesEcosistema). Aquí solo se
    // eligen qué eventos se mandan; el EQUIPO que recibe cada uno se configura en Tickets (config/ecosistema.php de
    // Tickets): sin equipo allá, no se crea nada. Necesitan el puente.
    'actividades' => [
        'eventos' => array_values(array_filter(array_map('trim', explode(',', (string) env('ECOSISTEMA_ACT_EVENTOS', 'insumos_observada,insumos_devuelta,factura_cancelada,asistencia_pendiente,ptar_hallazgo,mantenimiento_reporte'))))),
        // Hora límite (America/Cancun, lunes a viernes) para abrir la actividad de las estaciones sin asistencia.
        'asistencia_hora' => env('ECOSISTEMA_ACT_ASISTENCIA_HORA', '12:00'),
    ],

    // Avisos al celular por la PWA de Tickets (App\Services\Ecosistema\AvisosEcosistema). Necesitan el puente.
    'avisos' => [
        // Hora (America/Cancun, lunes a viernes) del recordatorio a las estaciones sin asistencia capturada.
        'asistencia_hora' => env('ECOSISTEMA_AVISO_ASISTENCIA_HORA', '10:00'),
        // Hora (America/Cancun, todos los días) del aviso "hoy cumple años".
        'cumpleanos_hora' => env('ECOSISTEMA_AVISO_CUMPLEANOS_HORA', '08:00'),
        // Hora (America/Cancun) del recordatorio mensual del registro de PTAR (día en config/ptar.php).
        'ptar_hora' => env('ECOSISTEMA_AVISO_PTAR_HORA', '09:00'),
        // Por dónde sale el push: `tickets` (PWA de Tickets, solo cuentas vinculadas) o `portal` (PWA del portal, cuentas
        // activas del portal). Se cambia a `portal` cuando las personas ya tienen cuenta y dispositivo en el portal;
        // volver a `tickets` es la reversa inmediata (config:cache).
        'destino' => env('ECOSISTEMA_AVISOS_DESTINO', 'tickets'),
    ],

];
