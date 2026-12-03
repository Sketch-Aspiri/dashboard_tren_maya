<?php

use App\Http\Controllers\AfluenciaController;
use App\Http\Controllers\AguaConsolidadoController;
use App\Http\Controllers\AguaController;
use App\Http\Controllers\AsistenciaCapturaController;
use App\Http\Controllers\AsistenciaDocumentoController;
use App\Http\Controllers\AsistenciaZonaController;
use App\Http\Controllers\AsistenteController;
use App\Http\Controllers\CatalogoInsumoController;
use App\Http\Controllers\CatalogoPapeleriaController;
use App\Http\Controllers\ComisionadoFueraController;
use App\Http\Controllers\ComisionadoVisitanteController;
use App\Http\Controllers\ConsolidadoInsumosController;
use App\Http\Controllers\CoordinacionInsumosController;
use App\Http\Controllers\CotizacionController;
use App\Http\Controllers\CotizacionIaController;
use App\Http\Controllers\CotizacionReporteController;
use App\Http\Controllers\CumpleanosController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TemayinChatController;
use App\Http\Controllers\EcosistemaReporteController;
use App\Http\Controllers\EcosistemaSesionController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\EquipoController;
use App\Http\Controllers\FacturaComprobacionController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\FacturaReporteController;
use App\Http\Controllers\FormatoSolicitudInsumoController;
use App\Http\Controllers\FotoPerfilController;
use App\Http\Controllers\HorarioConsolidadoController;
use App\Http\Controllers\HorarioController;
use App\Http\Controllers\HorarioCreacionController;
use App\Http\Controllers\HorarioEdicionController;
use App\Http\Controllers\HorarioImportacionController;
use App\Http\Controllers\HorarioSolicitudController;
use App\Http\Controllers\InventarioEstacionController;
use App\Http\Controllers\MantenimientoController;
use App\Http\Controllers\MantenimientoReporteController;
use App\Http\Controllers\MiVacacionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Nube\NubeCredencialController;
use App\Http\Controllers\Nube\NubeCuentaController;
use App\Http\Controllers\Nube\NubeEstadoController;
use App\Http\Controllers\Nube\NubeOAuthController;
use App\Http\Controllers\OficioComisionController;
use App\Http\Controllers\PersonalImportacionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\PtarConsolidadoController;
use App\Http\Controllers\PtarController;
use App\Http\Controllers\PtarHallazgoController;
use App\Http\Controllers\PtarOficioController;
use App\Http\Controllers\Secciones\AdministrarMenuController;
use App\Http\Controllers\Secciones\MenuGrupoController;
use App\Http\Controllers\Secciones\SeccionArchivoController;
use App\Http\Controllers\Secciones\SeccionArchivoNubeController;
use App\Http\Controllers\Secciones\SeccionColumnaController;
use App\Http\Controllers\Secciones\SeccionController;
use App\Http\Controllers\Secciones\SeccionEnlaceController;
use App\Http\Controllers\Secciones\SeccionEstacionController;
use App\Http\Controllers\Secciones\SeccionEtiquetadoController;
use App\Http\Controllers\Secciones\SeccionExportacionController;
use App\Http\Controllers\Secciones\SeccionFilaController;
use App\Http\Controllers\Secciones\SeccionFotoController;
use App\Http\Controllers\Secciones\SeccionHojaController;
use App\Http\Controllers\Secciones\SeccionImportacionController;
use App\Http\Controllers\Secciones\SeccionMapeoController;
use App\Http\Controllers\Secciones\SeccionOrigenController;
use App\Http\Controllers\Secciones\SeccionTablaController;
use App\Http\Controllers\SolicitudInsumoController;
use App\Http\Controllers\SolicitudPapeleriaController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\VacacionCalendarioController;
use App\Http\Controllers\VacacionCatalogoController;
use App\Http\Controllers\VacacionConsolidadoController;
use App\Http\Controllers\VacacionController;
use App\Http\Controllers\VacacionEstacionController;
use App\Http\Controllers\VacacionImportacionController;
use App\Http\Controllers\VacacionRevisionController;
use App\Http\Controllers\VacacionSemanaController;
use App\Http\Controllers\VacacionSolicitudController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Aviso de sesión por vencer (accesibilidad): cualquier petición la renueva; esta no hace nada más.
Route::get('/sesion/viva', fn (Request $request) => response()->noContent(
    hash_equals((string) $request->session()->token(), (string) $request->header('X-CSRF-TOKEN')) ? 204 : 409,
))->middleware('auth')->name('sesion.viva');

// This is a VPN-only, internal dashboard — no public unauthenticated
// splash page (see CLAUDE.md). Send guests to login and authenticated
// users straight to the dashboard.
Route::get('/', function () {
    return redirect()->route(Auth::check() ? 'dashboard' : 'login');
});

Route::middleware(['auth', 'verified', 'two-factor.verified', 'solo-personal'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Asistente de preguntas (Claude API), respuesta en streaming NDJSON.
    Route::post('/dashboard/asistente', AsistenteController::class)
        ->middleware('throttle:ia')
        ->name('dashboard.asistente');

    // Pregunta del widget de Temayin a Temayin IA (servidor a servidor, con la clave de IA de la propia persona).
    Route::post('/temayin/chat', TemayinChatController::class)
        ->middleware('throttle:temayin-chat')
        ->name('temayin.chat');

    // Reportar una falla a Soporte en Tickets con el contexto de la página.
    Route::get('/ecosistema/reportar', EcosistemaReporteController::class)
        ->middleware('throttle:20,1')
        ->name('ecosistema.reportar');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/foto', [FotoPerfilController::class, 'update'])->middleware('throttle:20,60')->name('profile.foto.update');
    Route::delete('/profile/foto', [FotoPerfilController::class, 'destroy'])->middleware('throttle:20,60')->name('profile.foto.destroy');
    Route::get('/fotos/{user}', [FotoPerfilController::class, 'show'])->whereNumber('user')->middleware('throttle:240,1')->name('fotos.show');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Agenda Zona Oriente -> Personal: real data module (see CLAUDE.md and
    // app/Console/Commands/ImportAgendaZonaOrienteCommand.php).
    Route::prefix('agenda/personal')->name('agenda.personal.')->group(function () {
        Route::get('/', [EmpleadoController::class, 'index'])->name('index');
        Route::get('/data', [EmpleadoController::class, 'data'])
            ->middleware('throttle:agenda-personal-data')
            ->name('data');
        Route::get('/create', [EmpleadoController::class, 'create'])->name('create');
        Route::post('/', [EmpleadoController::class, 'store'])->name('store');

        // Importar el Excel de la base de datos arrastrándolo (vista previa
        // y luego aplicar). Antes de '/{empleado}' para no chocar con él.
        Route::get('/importar', [PersonalImportacionController::class, 'show'])
            ->middleware('throttle:secciones-write')
            ->name('importar.show');
        Route::post('/importar', [PersonalImportacionController::class, 'store'])
            ->middleware('throttle:secciones-archivos')
            ->name('importar.store');
        Route::post('/importar/aplicar', [PersonalImportacionController::class, 'aplicar'])
            ->middleware('throttle:secciones-write')
            ->name('importar.aplicar');
        Route::delete('/importar', [PersonalImportacionController::class, 'destroy'])->name('importar.destroy');
        Route::get('/{empleado}', [EmpleadoController::class, 'show'])->name('show');
        Route::get('/{empleado}/edit', [EmpleadoController::class, 'edit'])->name('edit');
        Route::put('/{empleado}', [EmpleadoController::class, 'update'])->name('update');
        Route::delete('/{empleado}', [EmpleadoController::class, 'destroy'])->name('destroy');
    });

    // Control de Asistencia Diaria -> Fase 1: captura de roster diario
    // (ver el plan aprobado y app/Policies/RegistroDiarioPolicy.php).
    Route::prefix('asistencia')->name('asistencia.')->group(function () {
        Route::get('/captura', [AsistenciaCapturaController::class, 'index'])->name('captura.index');
        Route::put('/captura', [AsistenciaCapturaController::class, 'update'])->name('captura.update');

        // Oficios autogenerados (.docx + .pdf): generación y descarga. La
        // generación convierte con LibreOffice, por eso va con throttle propio.
        Route::post('/captura/oficio', [AsistenciaDocumentoController::class, 'storeEstacion'])
            ->middleware('throttle:asistencia-documentos')
            ->name('captura.oficio.store');
        Route::get('/documentos/{documento}/{formato}', [AsistenciaDocumentoController::class, 'download'])
            ->middleware('throttle:60,1')
            ->whereIn('formato', ['docx', 'pdf'])
            ->name('documentos.download');

        // Oficios de comisión que se anexan al final del control (estación y zona).
        Route::post('/captura/oficios-comision', [OficioComisionController::class, 'store'])
            ->middleware('throttle:30,1')->name('captura.oficios-comision.store');
        Route::delete('/oficios-comision/{oficioComision}', [OficioComisionController::class, 'destroy'])
            ->name('oficios-comision.destroy');
        Route::get('/oficios-comision/{oficioComision}', [OficioComisionController::class, 'download'])
            ->middleware('throttle:60,1')->name('oficios-comision.download');

        // Etapa 2 — comisionados_visitantes / comisionados_fuera (ver el
        // plan aprobado). Listados inline en la misma pantalla de captura,
        // sin index/show propios.
        Route::post('/captura/visitantes', [ComisionadoVisitanteController::class, 'store'])->name('captura.visitantes.store');
        Route::put('/captura/visitantes/{comisionadoVisitante}', [ComisionadoVisitanteController::class, 'update'])->name('captura.visitantes.update');
        Route::delete('/captura/visitantes/{comisionadoVisitante}', [ComisionadoVisitanteController::class, 'destroy'])->name('captura.visitantes.destroy');

        Route::post('/captura/comisionados', [ComisionadoFueraController::class, 'store'])->name('captura.comisionados.store');
        Route::put('/captura/comisionados/{comisionadoFuera}', [ComisionadoFueraController::class, 'update'])->name('captura.comisionados.update');
        Route::delete('/captura/comisionados/{comisionadoFuera}', [ComisionadoFueraController::class, 'destroy'])->name('captura.comisionados.destroy');

        // Etapa 3 — zona-wide "¿quién ya capturó hoy?" oversight board (ver
        // el plan aprobado). Distinct "zona" prefix segment from "captura"
        // above, so "/asistencia/zona/{estacion}" never collides with any
        // "/asistencia/captura/..." static route.
        Route::prefix('zona')->name('zona.')->group(function () {
            Route::get('/', [AsistenciaZonaController::class, 'index'])->name('index');
            Route::get('/data', [AsistenciaZonaController::class, 'data'])
                ->middleware('throttle:asistencia-zona-data')
                ->name('data');
            Route::post('/oficio', [AsistenciaDocumentoController::class, 'storeZona'])
                ->middleware('throttle:asistencia-documentos')
                ->name('oficio.store');
            Route::get('/{estacion}', [AsistenciaZonaController::class, 'show'])->name('show');
        });
    });

    // Secciones dinámicas del menú (tabla configurable + documentos +
    // cargas por arrastre). Las rutas anidadas usan scopeBindings(): una
    // fila/columna/archivo/carga solo resuelve dentro de SU sección.
    Route::prefix('secciones')->name('secciones.')->group(function () {
        Route::get('/administrar', [AdministrarMenuController::class, 'index'])->name('administrar');

        Route::middleware('throttle:secciones-write')->group(function () {
            Route::post('/grupos', [MenuGrupoController::class, 'store'])->name('grupos.store');
            Route::put('/grupos/{grupo}', [MenuGrupoController::class, 'update'])->name('grupos.update');
            Route::post('/grupos/{grupo}/mover', [MenuGrupoController::class, 'mover'])->name('grupos.mover');
            Route::delete('/grupos/{grupo}', [MenuGrupoController::class, 'destroy'])->name('grupos.destroy');

            Route::post('/', [SeccionController::class, 'store'])->name('store');
        });

        Route::get('/{seccion}', [SeccionController::class, 'show'])->name('show');
        Route::get('/{seccion}/exportar', SeccionExportacionController::class)->name('exportar');
        Route::get('/{seccion}/columnas', [SeccionColumnaController::class, 'index'])->name('columnas.index');

        Route::scopeBindings()->group(function () {
            Route::get('/{seccion}/archivos/{archivo}', [SeccionArchivoController::class, 'show'])->name('archivos.show');
            Route::get('/{seccion}/fotos/{foto}', [SeccionFotoController::class, 'show'])
                ->where('foto', '[a-f0-9]{40}\.jpg')
                ->name('fotos.show');
            Route::get('/{seccion}/archivos/{archivo}/vista-previa', [SeccionArchivoController::class, 'vistaPrevia'])
                ->middleware('throttle:secciones-vista-previa')
                ->name('archivos.vista-previa');
            Route::get('/{seccion}/importaciones/{importacion}', [SeccionImportacionController::class, 'show'])->name('importaciones.show');
            Route::get('/{seccion}/origenes/{origen}/mapeo', [SeccionMapeoController::class, 'edit'])->name('origenes.mapeo.edit');

            // Hoja de cálculo (cuadrícula tipo Excel): JSON para Alpine; la hoja va en "tabla".
            Route::get('/{seccion}/hoja', [SeccionHojaController::class, 'show'])->name('hoja.show');
            Route::middleware('throttle:secciones-hoja')->prefix('/{seccion}/hoja')->name('hoja.')->group(function () {
                Route::post('/celdas', [SeccionHojaController::class, 'celdas'])->name('celdas');
                Route::post('/filas', [SeccionHojaController::class, 'insertarFilas'])->name('filas.insertar');
                Route::post('/filas/eliminar', [SeccionHojaController::class, 'eliminarFilas'])->name('filas.eliminar');
                Route::post('/columnas', [SeccionHojaController::class, 'insertarColumna'])->name('columnas.insertar');
                Route::put('/columnas/{columna}', [SeccionHojaController::class, 'actualizarColumna'])->name('columnas.actualizar');
                Route::delete('/columnas/{columna}', [SeccionHojaController::class, 'eliminarColumna'])->name('columnas.eliminar');
                Route::put('/diseno', [SeccionHojaController::class, 'diseno'])->name('diseno');
                Route::post('/ordenar', [SeccionHojaController::class, 'ordenar'])->name('ordenar');
            });

            Route::middleware('throttle:secciones-write')->group(function () {
                Route::put('/{seccion}', [SeccionController::class, 'update'])->name('update');
                Route::put('/{seccion}/estaciones', [SeccionEstacionController::class, 'update'])->name('estaciones.update');
                Route::post('/{seccion}/mover', [SeccionController::class, 'mover'])->name('mover');
                Route::delete('/{seccion}', [SeccionController::class, 'destroy'])->name('destroy');

                Route::post('/{seccion}/columnas', [SeccionColumnaController::class, 'store'])->name('columnas.store');
                Route::put('/{seccion}/columnas/{columna}', [SeccionColumnaController::class, 'update'])->name('columnas.update');
                Route::post('/{seccion}/columnas/{columna}/mover', [SeccionColumnaController::class, 'mover'])->name('columnas.mover');
                Route::delete('/{seccion}/columnas/{columna}', [SeccionColumnaController::class, 'destroy'])->name('columnas.destroy');

                Route::post('/{seccion}/tablas', [SeccionTablaController::class, 'store'])->name('tablas.store');
                Route::put('/{seccion}/tablas/{tabla}', [SeccionTablaController::class, 'update'])->name('tablas.update');
                Route::post('/{seccion}/tablas/{tabla}/mover', [SeccionTablaController::class, 'mover'])->name('tablas.mover');
                Route::post('/{seccion}/tablas/{tabla}/duplicar', [SeccionTablaController::class, 'duplicar'])->name('tablas.duplicar');
                Route::delete('/{seccion}/tablas/{tabla}', [SeccionTablaController::class, 'destroy'])->name('tablas.destroy');
                // Permisos de las estaciones sobre una hoja (Jefe de Zona / Administrador).
                Route::put('/{seccion}/tablas/{tabla}/acceso-estaciones', [SeccionEstacionController::class, 'updateTabla'])->name('tablas.acceso.update');

                // Estación de filas (en bloque por columna) y de documentos; solo roles de zona.
                Route::post('/{seccion}/tablas/{tabla}/estaciones/previsualizar', [SeccionEtiquetadoController::class, 'previsualizar'])->name('tablas.estaciones.previsualizar');
                Route::post('/{seccion}/tablas/{tabla}/estaciones', [SeccionEtiquetadoController::class, 'aplicar'])->name('tablas.estaciones.aplicar');
                Route::put('/{seccion}/archivos/{archivo}/estacion', [SeccionEtiquetadoController::class, 'archivo'])->name('archivos.estacion');

                Route::post('/{seccion}/filas', [SeccionFilaController::class, 'store'])->name('filas.store');
                Route::put('/{seccion}/filas/{fila}', [SeccionFilaController::class, 'update'])->name('filas.update');
                Route::delete('/{seccion}/filas/{fila}', [SeccionFilaController::class, 'destroy'])->name('filas.destroy');

                Route::delete('/{seccion}/archivos/{archivo}', [SeccionArchivoController::class, 'destroy'])->name('archivos.destroy');

                Route::post('/{seccion}/enlaces', [SeccionEnlaceController::class, 'store'])->name('enlaces.store');
                Route::put('/{seccion}/enlaces/{enlace}', [SeccionEnlaceController::class, 'update'])->name('enlaces.update');
                Route::delete('/{seccion}/enlaces/{enlace}', [SeccionEnlaceController::class, 'destroy'])->name('enlaces.destroy');

                Route::post('/{seccion}/archivos/{archivo}/nube', [SeccionArchivoNubeController::class, 'vincular'])->name('archivos.nube.vincular');
                Route::post('/{seccion}/archivos/{archivo}/nube/sincronizar', [SeccionArchivoNubeController::class, 'sincronizar'])
                    ->middleware('throttle:secciones-archivos')
                    ->name('archivos.nube.sincronizar');
                Route::delete('/{seccion}/archivos/{archivo}/nube', [SeccionArchivoNubeController::class, 'desvincular'])->name('archivos.nube.desvincular');

                // Orígenes de nube (carpetas/archivos vinculados): solo roles de zona (gestionarDatos).
                Route::post('/{seccion}/origenes/inspeccionar', [SeccionOrigenController::class, 'inspeccionar'])
                    ->middleware('throttle:secciones-archivos')
                    ->name('origenes.inspeccionar');
                Route::post('/{seccion}/origenes', [SeccionOrigenController::class, 'store'])->name('origenes.store');
                Route::post('/{seccion}/origenes/{origen}/sincronizar', [SeccionOrigenController::class, 'sincronizar'])
                    ->middleware('throttle:secciones-archivos')
                    ->name('origenes.sincronizar');
                Route::put('/{seccion}/origenes/{origen}', [SeccionOrigenController::class, 'update'])->name('origenes.update');
                Route::delete('/{seccion}/origenes/{origen}', [SeccionOrigenController::class, 'destroy'])->name('origenes.destroy');

                // Mapeo de las tablas espejo: editarlo y resolver un cambio masivo retenido.
                Route::post('/{seccion}/origenes/{origen}/mapeo', [SeccionMapeoController::class, 'update'])->name('origenes.mapeo.update');
                Route::post('/{seccion}/origenes/{origen}/mapeo/aplicar-retenido', [SeccionMapeoController::class, 'aplicarRetenido'])->name('origenes.mapeo.aplicar-retenido');
                Route::post('/{seccion}/origenes/{origen}/mapeo/ignorar-retenido', [SeccionMapeoController::class, 'ignorarRetenido'])->name('origenes.mapeo.ignorar-retenido');

                Route::post('/{seccion}/importaciones/{importacion}/calcular', [SeccionImportacionController::class, 'calcular'])->name('importaciones.calcular');
                Route::post('/{seccion}/importaciones/{importacion}/aplicar', [SeccionImportacionController::class, 'aplicar'])->name('importaciones.aplicar');
                Route::post('/{seccion}/importaciones/{importacion}/libro/calcular', [SeccionImportacionController::class, 'calcularLibro'])->name('importaciones.libro.calcular');
                Route::post('/{seccion}/importaciones/{importacion}/libro/aplicar', [SeccionImportacionController::class, 'aplicarLibro'])->name('importaciones.libro.aplicar');
                Route::post('/{seccion}/importaciones/{importacion}/deshacer', [SeccionImportacionController::class, 'deshacer'])->name('importaciones.deshacer');
                Route::delete('/{seccion}/importaciones/{importacion}', [SeccionImportacionController::class, 'destroy'])->name('importaciones.destroy');
            });

            Route::post('/{seccion}/archivos', [SeccionArchivoController::class, 'store'])
                ->middleware('throttle:secciones-archivos')
                ->name('archivos.store');

            Route::post('/{seccion}/archivos/{archivo}/ia', [SeccionImportacionController::class, 'extraerConIa'])
                ->middleware('throttle:ia')
                ->name('archivos.ia');
        });
    });

    // Módulo "Horarios": Edificio sube el oficial, cada estación ve el suyo y pide
    // cambios, la Zona autoriza (ver app/Policies/Horario*Policy.php) y cada lunes
    // se genera el consolidado para Coordinación.
    Route::prefix('notificaciones')->name('notificaciones.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/resumen', [NotificationController::class, 'summary'])
            ->middleware('throttle:notificaciones-poll')->name('summary');
        Route::middleware('throttle:notificaciones-write')->group(function () {
            Route::post('/leer-todas', [NotificationController::class, 'readAll'])->name('read-all');
            Route::get('/{notification}', [NotificationController::class, 'open'])
                ->whereUuid('notification')->name('open');
        });
    });

    Route::prefix('horarios')->name('horarios.')->group(function () {
        Route::get('/', [HorarioController::class, 'index'])->name('index');

        Route::get('/crear', [HorarioCreacionController::class, 'create'])->name('crear.create');
        Route::get('/importar', [HorarioImportacionController::class, 'create'])->name('importar.create');
        Route::get('/importar/{token}', [HorarioImportacionController::class, 'vista'])->name('importar.vista');

        Route::get('/solicitudes', [HorarioSolicitudController::class, 'index'])->name('solicitudes.index');
        Route::get('/consolidados', [HorarioConsolidadoController::class, 'index'])->name('consolidados.index');
        Route::get('/consolidados/{consolidado}/descargar', [HorarioConsolidadoController::class, 'descargar'])
            ->middleware('throttle:insumos-export')->whereNumber('consolidado')->name('consolidados.descargar');

        Route::middleware('throttle:horarios-write')->group(function () {
            Route::post('/importar', [HorarioImportacionController::class, 'store'])->name('importar.store');
            Route::post('/importar/aplicar', [HorarioImportacionController::class, 'aplicar'])->name('importar.aplicar');
            Route::delete('/importar', [HorarioImportacionController::class, 'descartar'])->name('importar.descartar');

            Route::post('/crear', [HorarioCreacionController::class, 'store'])->name('crear.store');
            Route::post('/periodos/{periodo}/publicar', [HorarioCreacionController::class, 'publicar'])->whereNumber('periodo')->name('periodos.publicar');
            Route::delete('/periodos/{periodo}', [HorarioCreacionController::class, 'descartar'])->whereNumber('periodo')->name('periodos.descartar');
            Route::post('/periodos/{periodo}/rellenar', [HorarioCreacionController::class, 'rellenar'])->whereNumber('periodo')->name('periodos.rellenar');
            Route::post('/periodos/{periodo}/personas', [HorarioCreacionController::class, 'agregarPersona'])->whereNumber('periodo')->name('periodos.personas.store');
            Route::post('/periodos/{periodo}/personas/{noEmpleado}/quitar', [HorarioCreacionController::class, 'quitarPersona'])->whereNumber('periodo')->where('noEmpleado', '[A-Za-z0-9._-]{1,30}')->name('periodos.personas.quitar');

            Route::post('/cambios', [HorarioEdicionController::class, 'proponer'])->name('cambios.proponer');
            Route::put('/turnos', [HorarioEdicionController::class, 'guardar'])->name('turnos.guardar');
            Route::post('/lotes/{lote}/autorizar', [HorarioSolicitudController::class, 'autorizarLote'])->whereUuid('lote')->name('lotes.autorizar');
            Route::post('/lotes/{lote}/rechazar', [HorarioSolicitudController::class, 'rechazarLote'])->whereUuid('lote')->name('lotes.rechazar');

            Route::post('/turnos/{turno}/solicitudes', [HorarioSolicitudController::class, 'store'])->whereNumber('turno')->name('solicitudes.store');
            Route::post('/solicitudes/{solicitud}/cancelar', [HorarioSolicitudController::class, 'cancelar'])->whereNumber('solicitud')->name('solicitudes.cancelar');
            Route::post('/solicitudes/{solicitud}/autorizar', [HorarioSolicitudController::class, 'autorizar'])->whereNumber('solicitud')->name('solicitudes.autorizar');
            Route::post('/solicitudes/{solicitud}/rechazar', [HorarioSolicitudController::class, 'rechazar'])->whereNumber('solicitud')->name('solicitudes.rechazar');

            Route::post('/consolidados', [HorarioConsolidadoController::class, 'generar'])
                ->middleware('throttle:insumos-export')->name('consolidados.generar');
        });
    });

    // Cumpleaños del personal activo (solo día y mes); el aviso diario sale por cumpleanos:avisar-hoy.
    Route::get('cumpleanos', [CumpleanosController::class, 'index'])->name('cumpleanos.index');

    // Módulo "Rol de vacaciones": la Zona sube el rol del año, cada estación ve el suyo y pide
    // cambios por envío (lote) y la Zona autoriza (ver app/Policies/VacacionPeriodoPolicy.php).
    Route::prefix('vacaciones')->name('vacaciones.')->group(function () {
        Route::get('/', [VacacionController::class, 'index'])->name('index');
        Route::get('/solicitudes', [VacacionSolicitudController::class, 'index'])->name('solicitudes.index');
        Route::get('/semana', [VacacionSemanaController::class, 'index'])->name('semana.index');
        Route::get('/semana/consolidados/{consolidado}/descargar', [VacacionSemanaController::class, 'descargar'])
            ->whereNumber('consolidado')->name('semana.descargar');
        Route::get('/importar', [VacacionImportacionController::class, 'create'])->name('importar.create');
        Route::get('/importar/{token}', [VacacionImportacionController::class, 'vistaPrevia'])->name('importar.vista');
        // Selección del año siguiente: cada persona elige entre los periodos del catálogo y la Zona revisa.
        Route::get('/mi', [MiVacacionController::class, 'show'])->name('mi.show');
        Route::get('/seleccion', [VacacionRevisionController::class, 'index'])->name('seleccion.revision');
        Route::get('/seleccion/calendario', [VacacionCalendarioController::class, 'index'])->name('seleccion.calendario');
        Route::get('/seleccion/catalogo', [VacacionCatalogoController::class, 'index'])->name('seleccion.catalogo');
        Route::get('/seleccion/excel', [VacacionEstacionController::class, 'excel'])
            ->middleware('throttle:insumos-export')->name('seleccion.excel');
        Route::get('/seleccion/cargar/{empleado}', [VacacionEstacionController::class, 'cargar'])->whereNumber('empleado')->name('seleccion.cargar');
        Route::get('/periodos/{periodo}/consolidado', [VacacionConsolidadoController::class, 'descargar'])
            ->whereNumber('periodo')->middleware('throttle:insumos-export')->name('consolidado.descargar');

        Route::middleware('throttle:vacaciones-write')->group(function () {
            Route::put('/mi', [MiVacacionController::class, 'guardar'])->name('mi.guardar');
            Route::post('/mi/enviar', [MiVacacionController::class, 'enviar'])->name('mi.enviar');
            Route::post('/mi/retirar', [MiVacacionController::class, 'retirar'])->name('mi.retirar');

            Route::post('/seleccion/enviar', [VacacionEstacionController::class, 'enviar'])->name('seleccion.enviar');
            Route::post('/seleccion/cargar/{empleado}', [VacacionEstacionController::class, 'guardar'])->whereNumber('empleado')->name('seleccion.cargar.guardar');
            Route::post('/seleccion/cargar/{empleado}/sin', [VacacionEstacionController::class, 'sinVacaciones'])->whereNumber('empleado')->name('seleccion.sin');
            Route::delete('/seleccion/cargar/{empleado}/sin', [VacacionEstacionController::class, 'conVacaciones'])->whereNumber('empleado')->name('seleccion.sin.quitar');
            Route::post('/seleccion/estaciones/{estacion}/visto-bueno', [VacacionEstacionController::class, 'vistoBueno'])->whereNumber('estacion')->name('seleccion.visto-bueno');
            Route::post('/seleccion/estaciones/{estacion}/devolver', [VacacionEstacionController::class, 'devolver'])->whereNumber('estacion')->name('seleccion.devolver');
            Route::patch('/seleccion/{plan}/dias', [VacacionRevisionController::class, 'dias'])->whereNumber('plan')->name('seleccion.dias');
            Route::post('/seleccion/catalogo/generar', [VacacionCatalogoController::class, 'generar'])->name('seleccion.catalogo.generar');
            Route::patch('/seleccion/catalogo/periodos/{periodo}', [VacacionCatalogoController::class, 'periodo'])->whereNumber('periodo')->name('seleccion.catalogo.periodo');
            Route::put('/seleccion/catalogo/topes', [VacacionCatalogoController::class, 'topes'])->name('seleccion.catalogo.topes');
            Route::post('/seleccion/catalogo/inhabiles', [VacacionCatalogoController::class, 'inhabilStore'])->name('seleccion.catalogo.inhabil.store');
            Route::delete('/seleccion/catalogo/inhabiles/{inhabil}', [VacacionCatalogoController::class, 'inhabilDestroy'])->whereNumber('inhabil')->name('seleccion.catalogo.inhabil.destroy');

            Route::post('/semana/consolidados', [VacacionSemanaController::class, 'generar'])->name('semana.generar');
            Route::post('/importar', [VacacionImportacionController::class, 'store'])->name('importar.store');
            Route::post('/importar/aplicar', [VacacionImportacionController::class, 'aplicar'])->name('importar.aplicar');
            Route::delete('/importar', [VacacionImportacionController::class, 'descartar'])->name('importar.descartar');

            Route::put('/periodos/{periodo}/tramos', [VacacionController::class, 'cambiar'])->whereNumber('periodo')->name('tramos.cambiar');
            Route::post('/lotes/{lote}/autorizar', [VacacionSolicitudController::class, 'autorizar'])->whereUuid('lote')->name('lotes.autorizar');
            Route::post('/lotes/{lote}/rechazar', [VacacionSolicitudController::class, 'rechazar'])->whereUuid('lote')->name('lotes.rechazar');
            Route::post('/lotes/{lote}/cancelar', [VacacionSolicitudController::class, 'cancelar'])->whereUuid('lote')->name('lotes.cancelar');
        });
    });

    // Módulo "Solicitud de insumos" (fondo rotatorio): la estación captura y
    // envía, la Zona revisa y aprueba (ver app/Policies/SolicitudInsumoPolicy.php).
    // Sustituye al Flujo 1 de n8n.
    Route::prefix('insumos')->name('insumos.')->group(function () {
        Route::get('/', [SolicitudInsumoController::class, 'index'])->name('index');
        Route::get('/catalogo/buscar', [SolicitudInsumoController::class, 'catalogo'])
            ->middleware('throttle:60,1')->name('catalogo.buscar');
        Route::get('/catalogo', [CatalogoInsumoController::class, 'index'])->name('catalogo.index');
        Route::get('/inventario', [InventarioEstacionController::class, 'index'])->name('inventario.index');
        Route::get('/inventario/verificar', [InventarioEstacionController::class, 'verificar'])
            ->middleware('throttle:120,1')->name('inventario.verificar');
        Route::get('/proveedores', [ProveedorController::class, 'index'])->name('proveedores.index');
        Route::get('/coordinacion', [CoordinacionInsumosController::class, 'index'])->name('coordinacion.index');
        Route::get('/facturas', [FacturaController::class, 'index'])->name('facturas.index');
        Route::get('/facturas/descargar', FacturaReporteController::class)
            ->middleware('throttle:insumos-export')->name('facturas.descargar');
        Route::match(['get', 'post'], '/facturas/comprobacion', [FacturaComprobacionController::class, 'mes'])
            ->middleware('throttle:insumos-export')->name('facturas.comprobacion.mes');
        Route::match(['get', 'post'], '/facturas/{factura}/comprobacion', [FacturaComprobacionController::class, 'factura'])->whereNumber('factura')
            ->middleware('throttle:insumos-export')->name('facturas.comprobacion');
        Route::get('/facturas/{factura}', [FacturaController::class, 'show'])->whereNumber('factura')->name('facturas.show');
        Route::get('/facturas/{factura}/archivo/{tipo}', [FacturaController::class, 'archivo'])->whereNumber('factura')->whereIn('tipo', ['xml', 'pdf'])->name('facturas.archivo');
        Route::get('/cotizaciones', [CotizacionController::class, 'index'])->name('cotizaciones.index');
        Route::get('/cotizaciones/nueva', [CotizacionController::class, 'create'])->name('cotizaciones.create');
        Route::get('/cotizaciones/descargar', CotizacionReporteController::class)
            ->middleware('throttle:insumos-export')->name('cotizaciones.descargar');
        Route::post('/cotizaciones/leer-ia', CotizacionIaController::class)
            ->middleware('throttle:ia')->name('cotizaciones.leer-ia');
        Route::get('/cotizaciones/{cotizacion}', [CotizacionController::class, 'show'])->whereNumber('cotizacion')->name('cotizaciones.show');
        Route::get('/cotizaciones/{cotizacion}/editar', [CotizacionController::class, 'edit'])->whereNumber('cotizacion')->name('cotizaciones.edit');
        Route::get('/cotizaciones/{cotizacion}/archivo', [CotizacionController::class, 'archivo'])->whereNumber('cotizacion')->name('cotizaciones.archivo');
        Route::get('/consolidado', [ConsolidadoInsumosController::class, 'descargar'])
            ->middleware('throttle:insumos-export')->name('consolidado');
        Route::get('/estaciones/{estacion}', [SolicitudInsumoController::class, 'estacion'])->name('estacion');
        Route::get('/{solicitud}', [SolicitudInsumoController::class, 'show'])->whereNumber('solicitud')->name('show');
        Route::get('/{solicitud}/partidas/{partida}/ficha', [SolicitudInsumoController::class, 'ficha'])->whereNumber(['solicitud', 'partida'])->name('ficha');
        Route::get('/{solicitud}/formato', FormatoSolicitudInsumoController::class)
            ->middleware('throttle:insumos-export')->whereNumber('solicitud')->name('formato');

        Route::middleware('throttle:insumos-write')->group(function () {
            Route::post('/coordinacion/envio', [CoordinacionInsumosController::class, 'enviar'])->name('coordinacion.enviar');
            Route::post('/coordinacion/respuesta', [CoordinacionInsumosController::class, 'respuesta'])->name('coordinacion.respuesta');
            Route::post('/facturas', [FacturaController::class, 'store'])->name('facturas.store');
            Route::put('/facturas/{factura}', [FacturaController::class, 'update'])->whereNumber('factura')->name('facturas.update');
            Route::delete('/facturas/{factura}', [FacturaController::class, 'destroy'])->whereNumber('factura')->name('facturas.destroy');
            Route::post('/facturas/{factura}/pdf', [FacturaController::class, 'pdf'])->whereNumber('factura')->name('facturas.pdf');
            Route::post('/facturas/{factura}/verificar-sat', [FacturaController::class, 'verificarSat'])->whereNumber('factura')->middleware('throttle:10,1')->name('facturas.verificar-sat');
            Route::put('/facturas/conceptos/{concepto}', [FacturaController::class, 'vincularConcepto'])->whereNumber('concepto')->name('facturas.concepto');
            Route::post('/cotizaciones', [CotizacionController::class, 'store'])->name('cotizaciones.store');
            Route::put('/cotizaciones/{cotizacion}', [CotizacionController::class, 'update'])->whereNumber('cotizacion')->name('cotizaciones.update');
            Route::delete('/cotizaciones/{cotizacion}', [CotizacionController::class, 'destroy'])->whereNumber('cotizacion')->name('cotizaciones.destroy');
            Route::post('/cotizaciones/renglones/{renglon}/aceptar', [CotizacionController::class, 'aceptar'])->whereNumber('renglon')->name('cotizaciones.aceptar');
            Route::post('/cotizaciones/renglones/{renglon}/rechazar', [CotizacionController::class, 'rechazar'])->whereNumber('renglon')->name('cotizaciones.rechazar');
            Route::post('/proveedores', [ProveedorController::class, 'store'])->name('proveedores.store');
            Route::put('/proveedores/{proveedor}', [ProveedorController::class, 'update'])->whereNumber('proveedor')->name('proveedores.update');
            Route::delete('/proveedores/{proveedor}', [ProveedorController::class, 'destroy'])->whereNumber('proveedor')->name('proveedores.destroy');
            Route::post('/catalogo', [CatalogoInsumoController::class, 'store'])->name('catalogo.store');
            Route::post('/catalogo/importar', [CatalogoInsumoController::class, 'importar'])->name('catalogo.importar');
            Route::put('/catalogo/{catalogoInsumo}', [CatalogoInsumoController::class, 'update'])->whereNumber('catalogoInsumo')->name('catalogo.update');
            Route::delete('/catalogo/{catalogoInsumo}', [CatalogoInsumoController::class, 'destroy'])->whereNumber('catalogoInsumo')->name('catalogo.destroy');
            Route::put('/{solicitud}', [SolicitudInsumoController::class, 'update'])->whereNumber('solicitud')->name('update');
            Route::post('/{solicitud}/enviar', [SolicitudInsumoController::class, 'enviar'])->whereNumber('solicitud')->name('enviar');
            Route::post('/{solicitud}/revisar', [SolicitudInsumoController::class, 'revisar'])->whereNumber('solicitud')->name('revisar');
        });
    });

    // PTAR (plantas de tratamiento de aguas residuales): cada estación captura su registro mensual y la Zona
    // lo revisa (ver app/Policies/PtarRegistroPolicy.php).
    Route::prefix('mantenimiento')->name('mantenimiento.')->group(function () {
        Route::get('/', [MantenimientoController::class, 'index'])->name('index');
        Route::get('/estaciones/{estacion}', [MantenimientoController::class, 'estacion'])->whereNumber('estacion')->name('estacion');
        Route::get('/grupos/{grupo}', [MantenimientoController::class, 'grupo'])->name('grupo');
        Route::get('/grupos/{grupo}/{equipo}', [MantenimientoController::class, 'equipo'])->name('equipo');
        Route::get('/fallas', [MantenimientoReporteController::class, 'index'])->name('reportes.index');
        Route::get('/fallas/crear', [MantenimientoReporteController::class, 'create'])->name('reportes.create');
        Route::get('/fallas/{reporte}', [MantenimientoReporteController::class, 'show'])->whereNumber('reporte')->name('reportes.show');
        Route::get('/fallas/{reporte}/fotos/{evidencia}', [MantenimientoReporteController::class, 'evidencia'])
            ->whereNumber(['reporte', 'evidencia'])->middleware('throttle:insumos-export')->name('evidencia');

        Route::middleware('throttle:insumos-write')->group(function () {
            Route::put('/estaciones/{estacion}/grupos/{grupo}', [MantenimientoController::class, 'guardar'])->whereNumber('estacion')->name('guardar');
            Route::post('/fallas', [MantenimientoReporteController::class, 'store'])->name('reportes.store');
            Route::post('/fallas/{reporte}/avances', [MantenimientoReporteController::class, 'seguir'])->whereNumber('reporte')->name('reportes.seguir');
            Route::post('/fallas/{reporte}/tickets', [MantenimientoReporteController::class, 'tickets'])->whereNumber('reporte')->name('reportes.tickets');
            Route::post('/fallas/{reporte}/fotos', [MantenimientoReporteController::class, 'agregarFoto'])->whereNumber('reporte')->name('evidencias.store');
            Route::delete('/fallas/{reporte}/fotos/{evidencia}', [MantenimientoReporteController::class, 'quitarFoto'])->whereNumber(['reporte', 'evidencia'])->name('evidencias.destroy');
        });
    });

    Route::prefix('ptar')->name('ptar.')->group(function () {
        Route::get('/', [PtarController::class, 'index'])->name('index');
        Route::get('/descargar', [PtarConsolidadoController::class, 'descargar'])->middleware('throttle:insumos-export')->name('descargar');
        Route::get('/hallazgos', [PtarHallazgoController::class, 'index'])->name('hallazgos.index');
        Route::get('/oficio', [PtarOficioController::class, 'create'])->name('oficio.create');
        Route::post('/oficio', [PtarOficioController::class, 'store'])->middleware('throttle:insumos-export')->name('oficio.store');
        Route::get('/estaciones/{estacion}', [PtarController::class, 'estacion'])->whereNumber('estacion')->name('estacion');
        Route::get('/{registro}', [PtarController::class, 'show'])->whereNumber('registro')->name('show');
        Route::get('/{registro}/evidencias/{evidencia}', [PtarController::class, 'evidencia'])
            ->whereNumber(['registro', 'evidencia'])->middleware('throttle:insumos-export')->name('evidencia');

        Route::middleware('throttle:insumos-write')->group(function () {
            Route::post('/hallazgos', [PtarHallazgoController::class, 'store'])->name('hallazgos.store');
            Route::put('/hallazgos/{hallazgo}', [PtarHallazgoController::class, 'update'])->whereNumber('hallazgo')->name('hallazgos.update');
            Route::post('/hallazgos/{hallazgo}/tickets', [PtarHallazgoController::class, 'tickets'])->whereNumber('hallazgo')->name('hallazgos.tickets');
            Route::put('/{registro}', [PtarController::class, 'guardar'])->whereNumber('registro')->name('guardar');
            Route::post('/{registro}/evidencias', [PtarController::class, 'agregarEvidencia'])->whereNumber('registro')->name('evidencias.store');
            Route::delete('/{registro}/evidencias/{evidencia}', [PtarController::class, 'quitarEvidencia'])->whereNumber(['registro', 'evidencia'])->name('evidencias.destroy');
            Route::post('/{registro}/enviar', [PtarController::class, 'enviar'])->whereNumber('registro')->name('enviar');
            Route::post('/{registro}/revisar', [PtarController::class, 'revisar'])->whereNumber('registro')->name('revisar');
        });
    });

    // Módulo "Solicitud de papelería": la estación captura y envía, la Zona
    // aprueba y descarga el Excel del formato oficial
    // (ver app/Policies/SolicitudPapeleriaPolicy.php).
    Route::prefix('papeleria')->name('papeleria.')->group(function () {
        Route::get('/', [SolicitudPapeleriaController::class, 'index'])->name('index');
        Route::get('/descargar', [SolicitudPapeleriaController::class, 'descargar'])
            ->middleware('throttle:insumos-export')->name('descargar');
        Route::get('/catalogo', [CatalogoPapeleriaController::class, 'index'])->name('catalogo.index');
        Route::get('/estaciones/{estacion}', [SolicitudPapeleriaController::class, 'estacion'])->whereNumber('estacion')->name('estacion');
        Route::get('/{solicitud}', [SolicitudPapeleriaController::class, 'show'])->whereNumber('solicitud')->name('show');

        Route::middleware('throttle:insumos-write')->group(function () {
            Route::post('/catalogo', [CatalogoPapeleriaController::class, 'store'])->name('catalogo.store');
            Route::put('/catalogo/{catalogoPapeleria}', [CatalogoPapeleriaController::class, 'update'])->whereNumber('catalogoPapeleria')->name('catalogo.update');
            Route::delete('/catalogo/{catalogoPapeleria}', [CatalogoPapeleriaController::class, 'destroy'])->whereNumber('catalogoPapeleria')->name('catalogo.destroy');
            Route::put('/{solicitud}', [SolicitudPapeleriaController::class, 'update'])->whereNumber('solicitud')->name('update');
            Route::post('/{solicitud}/enviar', [SolicitudPapeleriaController::class, 'enviar'])->whereNumber('solicitud')->name('enviar');
            Route::post('/{solicitud}/revisar', [SolicitudPapeleriaController::class, 'revisar'])->whereNumber('solicitud')->name('revisar');
        });
    });

    // Registro de agua (garrafones): la estación captura sus compras con comprobante y la Zona fija el
    // programa, revisa y descarga el Excel (ver app/Policies/AguaRegistroPolicy.php).
    Route::prefix('agua')->name('agua.')->group(function () {
        Route::get('/', [AguaController::class, 'index'])->name('index');
        Route::get('/descargar', [AguaConsolidadoController::class, 'descargar'])
            ->middleware('throttle:insumos-export')->name('descargar');
        Route::get('/estaciones/{estacion}', [AguaController::class, 'estacion'])->whereNumber('estacion')->name('estacion');
        Route::get('/{registro}', [AguaController::class, 'show'])->whereNumber('registro')->name('show');
        Route::get('/{registro}/compras/{compra}/comprobante', [AguaController::class, 'comprobante'])
            ->whereNumber(['registro', 'compra'])->middleware('throttle:insumos-export')->name('comprobante');

        Route::middleware('throttle:insumos-write')->group(function () {
            Route::put('/{registro}/programa', [AguaController::class, 'programa'])->whereNumber('registro')->name('programa');
            Route::post('/{registro}/compras', [AguaController::class, 'agregarCompra'])->whereNumber('registro')->name('compras.store');
            Route::delete('/{registro}/compras/{compra}', [AguaController::class, 'quitarCompra'])->whereNumber(['registro', 'compra'])->name('compras.destroy');
            Route::post('/{registro}/enviar', [AguaController::class, 'enviar'])->whereNumber('registro')->name('enviar');
            Route::post('/{registro}/revisar', [AguaController::class, 'revisar'])->whereNumber('registro')->name('revisar');
        });
    });

    // Flujo de pasajeros (abordan y boletos vendidos por día): cada estación captura la suya y la Zona ve el
    // tablero y descarga el Excel (ver app/Policies/AfluenciaDiariaPolicy.php).
    Route::prefix('afluencia')->name('afluencia.')->group(function () {
        Route::get('/', [AfluenciaController::class, 'index'])->name('index');
        Route::get('/descargar', [AfluenciaController::class, 'descargar'])->middleware('throttle:insumos-export')->name('descargar');
        Route::get('/estaciones/{estacion}', [AfluenciaController::class, 'estacion'])->whereNumber('estacion')->name('estacion');
        Route::put('/estaciones/{estacion}', [AfluenciaController::class, 'guardar'])->whereNumber('estacion')
            ->middleware('throttle:insumos-write')->name('guardar');
    });

    // Gestión de usuarios: Administrador-only account management panel
    // (see app/Policies/UserPolicy.php). Supersedes console-only
    // provisioning for day-to-day account create/edit/delete.
    Route::prefix('usuarios')->name('usuarios.')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::get('/crear', [UserManagementController::class, 'create'])->name('create');
        Route::get('/{user}/editar', [UserManagementController::class, 'edit'])->name('edit');

        Route::middleware('throttle:usuarios-write')->group(function () {
            Route::post('/', [UserManagementController::class, 'store'])->name('store');
            Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
            Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('destroy');
        });
    });

    // Equipos por estación (Administrador): estaciones, secciones y vínculo con Tickets (EquipoPolicy).
    Route::prefix('equipos')->name('equipos.')->group(function () {
        Route::get('/', [EquipoController::class, 'index'])->name('index');
        Route::get('/crear', [EquipoController::class, 'create'])->name('create');
        Route::get('/{equipo}/editar', [EquipoController::class, 'edit'])->name('edit');

        Route::middleware('throttle:usuarios-write')->group(function () {
            Route::post('/', [EquipoController::class, 'store'])->name('store');
            Route::put('/{equipo}', [EquipoController::class, 'update'])->name('update');
            Route::delete('/{equipo}', [EquipoController::class, 'destroy'])->name('destroy');
            Route::post('/{equipo}/sincronizar', [EquipoController::class, 'sincronizar'])->name('sincronizar');
        });
    });

    // Conexiones de nube (OneDrive/SharePoint, Google Drive, Dropbox): solo
    // Administrador (NubeCuentaPolicy). Las credenciales OAuth se cargan aquí,
    // no en el .env. Los tokens nunca salen del servidor.
    Route::prefix('nube')->name('nube.')->middleware('throttle:nube-oauth')->group(function () {
        Route::get('/estado', [NubeEstadoController::class, 'index'])->name('estado');
        Route::get('/cuentas', [NubeCuentaController::class, 'index'])->name('cuentas.index');
        Route::delete('/cuentas/{cuenta}', [NubeCuentaController::class, 'destroy'])->name('cuentas.destroy');
        Route::put('/credenciales/{proveedor}', [NubeCredencialController::class, 'update'])->name('credenciales.update');
        Route::get('/{proveedor}/conectar', [NubeOAuthController::class, 'conectar'])->name('conectar');
        Route::get('/{proveedor}/callback', [NubeOAuthController::class, 'callback'])->name('callback');
    });
});

require __DIR__.'/auth.php';

// Inicio y cierre de sesión únicos con Tickets (ecosistema Zona Oriente). Sin `auth`:
// llegan por redirección del navegador y todo se decide con códigos firmados.
Route::middleware('throttle:30,1')->prefix('ecosistema')->name('ecosistema.')->group(function () {
    Route::get('/sso', [EcosistemaSesionController::class, 'preguntar'])->name('sso');
    Route::get('/entrar', [EcosistemaSesionController::class, 'entrar'])->name('entrar');
    Route::get('/salir', [EcosistemaSesionController::class, 'salir'])->name('salir');
});
