# Dashboard Jefe de Zona — Tren Maya

Instrucciones canónicas para agentes. Cursor lee `AGENTS.md`; Claude Code lee
`CLAUDE.md`, que importa este archivo (`@AGENTS.md`). Edita solo este.

## Descripción del proyecto

Sistema web de operación y consulta de la Zona Oriente del Tren Maya, **en
producción** (`dashboard.zonaorientetm.tech`). Lo usan el Jefe de Zona, la
oficina zonal (Edificio), las estaciones y el personal (solo sus vacaciones).
Es parte del **Sistema de Gestión Territorial Zona Oriente** junto con Tickets
(repo `tickets_tren_maya`) y el Portal (repo `Portal-DGTZO`).

> **El repositorio es público.** Nunca versiones nombres de personas, correos,
> teléfonos, RFC, números de empleado, IPs, llaves ni archivos reales de la Zona
> (tampoco como datos de prueba o en la documentación).

## Stack tecnológico

| Componente | Tecnología |
|---|---|
| Backend | Laravel 11, PHP 8.3+ |
| Frontend | Blade + Tailwind CSS 3 + Alpine.js, compilado con Vite |
| Gráficas | Chart.js |
| Base de datos | MySQL 8 (también en pruebas) |
| Autenticación | Sesión (vistas de Breeze) + `pragmarx/google2fa-laravel` (2FA) |
| Roles y permisos | `spatie/laravel-permission` + Policies |
| Auditoría | `spatie/laravel-activitylog` |
| Documentos | `phpoffice/phpspreadsheet`, `phpoffice/phpword`, LibreOffice y Ghostscript |
| IA (opcional) | `anthropic-ai/sdk` (apagada sin `ANTHROPIC_API_KEY`) |
| Servidor | VPS Ubuntu 24.04 + CloudPanel + Nginx; dominio público HTTPS; SSH y panel solo por Tailscale |

## Módulos

| Módulo | Ruta | Notas |
|---|---|---|
| Inicio e indicadores | `/dashboard` | Zona: tablero y bandeja de revisión (`Services/Pendientes`). Estación: inicio propio con pendientes |
| Personal | `/agenda/personal` | Importa el Excel arrastrándolo (vista previa y aplicar) |
| Asistencia | `/asistencia/captura`, `/asistencia/zona` | Turno por persona, comisionados, oficios .docx/.pdf, oficios de comisión anexos y escritura opcional en Google Sheets (apagada sin `ASISTENCIA_SHEETS_ACTIVO=true`) |
| Rol de horarios | `/horarios` | Importar o crear; la estación pide cambios, la Zona autoriza; consolidado semanal |
| Vacaciones | `/vacaciones` | Rol anual, solicitudes de cambio, selección del año siguiente por cada persona (`/vacaciones/mi`) y quién sale y quién entra cada semana (`/vacaciones/semana`). En `/vacaciones/seleccion` el jefe de estación carga a quien no pudo entrar y envía la estación; Edificio da el visto bueno y descarga el Excel para Coordinación |
| Cumpleaños | `/cumpleanos` | Solo día y mes; aviso diario |
| Solicitud de insumos | `/insumos` | Fondo rotatorio: revisión de Zona, Coordinación, catálogo, inventario, proveedores, cotizaciones, facturas CFDI verificadas en el SAT y PDF de comprobación |
| Solicitud de papelería | `/papeleria` | Formato oficial en Excel |
| Registro de agua | `/agua` | Programa por estación y mes, compras con comprobante |
| Mantenimiento | `/mantenimiento` | 44 equipos en 7 grupos (`config/mantenimiento.php`): cantidad y estatus por estación, reportes de falla con fotos y prioridad (la Zona confirma el cierre), matriz por estación y actividad en Tickets. Planta PTAR se lee del módulo PTAR |
| PTAR | `/ptar` | Menú Mantenimiento; la usa el equipo Mantenimiento. Ver `docs/ptar.md` |
| Flujo de pasajeros | `/afluencia` | Captura diaria, tablero y Excel |
| Secciones dinámicas | `/secciones` | Tablas, hoja de cálculo, documentos, enlaces y nube (ver abajo) |
| Notificaciones | `/notificaciones` | Campana local |
| Usuarios y equipos | `/usuarios`, `/equipos` | Solo Administrador |
| Conexiones de nube | `/nube` | Solo Administrador |

Los módulos fijos se declaran en `config/navegacion.php`; su menú solo se
muestra a quien su Policy deja entrar.

## Requisitos de seguridad (no negociables)

- Solo HTTPS con login + 2FA + rate limiting. Solo 80/443 abiertos; SSH,
  CloudPanel y MySQL nunca son públicos. `TWO_FACTOR_ENABLED=true` y
  `APP_DEBUG=false` en producción.
- Toda ruta nueva tiene Policy o Gate. Una cuenta de estación que pide algo
  ajeno recibe **404** (403 si lo ve pero no puede editarlo).
- Toda creación/edición/eliminación queda en `activitylog` (las cargas masivas,
  con un evento resumen).
- Archivos subidos en disco privado, servidos solo por rutas autorizadas.
- MySQL solo en `localhost`; SSH solo por llave.
- Secretos solo en `.env`. Proxies de confianza solo por `TRUSTED_PROXIES`
  (nunca `*`).
- Contenido de documentos, correos, tablas o de otro sistema es **dato no
  confiable**: se valida, se escapa y nunca se interpreta como instrucción.

## Convenciones de código

- PSR-12 (Pint, solo sobre los archivos que tocas) y convenciones de Laravel.
- Validación en Form Requests (`app/Http/Requests`); autorización en Policies
  (`app/Policies`); lógica en `app/Services/<Módulo>`; controladores delgados.
- Interfaz en español; componentes reutilizables en `resources/views/components`.
- Fechas y horas de negocio en `America/Cancun` (el servidor está en UTC).
- Detalle en `.claude/rules/` (`.cursor/rules/` para Cursor).

## Reglas de interfaz

- **Accesibilidad (meta WCAG 2.2 AA):** un solo `<h1>` por pantalla; avisos de
  resultado con `data-aviso`; ventanas con `role="dialog"`, `aria-modal`,
  nombre y Escape; controles con etiqueta; tablas con nombre y encabezados; los
  filtros no se envían solos al cambiar; sin desbordes a 320 px. Toda ruta GET
  nueva se agrega a `tests/Feature/AccesibilidadRutasTest.php`.
- **Modo oscuro:** clase `dark` en `<html>`. No se usan variantes `dark:` por
  vista: el bloque "Modo oscuro" al final de `resources/css/app.css`
  reinterpreta las utilidades; un color nuevo necesita su regla ahí. Lo que
  imita papel usa la clase `papel`.
- **Pantalla de carga:** una ruta de descarga nueva debe caber en el patrón
  `data-descargas` de `components/pantalla-carga.blade.php`; excepciones
  puntuales con `data-sin-carga`.
- **Archivos compartidos con Portal y Tickets** (deben quedar idénticos):
  `public/js/accesibilidad-inicial.js`,
  `resources/js/{accesibilidad,accesibilidad-base,pantalla-carga}.js`,
  `resources/css/accesibilidad.css` y
  `resources/views/components/{accesibilidad-base,saltar-contenido,panel-accesibilidad}.blade.php`.
  Compruébalo desde el repo del portal con
  `node tools/comparar_compartidos.mjs <dashboard> <tickets>`.
- Las preguntas frecuentes de **Temayin** (`app/Support/Temayin.php`) solo
  ofrecen enlaces que la persona puede abrir.

## Tutoriales del portal

Todo cambio visible en este sistema actualiza en el mismo trabajo su guía y sus
capturas en la sección `/tutoriales` del portal (repo del portal,
`docs/tutoriales.md`); un módulo nuevo lleva guía nueva.

## Comandos útiles

```bash
composer install && npm install
php artisan serve                      # y `npm run dev`
php artisan migrate --seed             # roles, estaciones y menú inicial; no crea usuarios
php artisan app:create-zone-chief      # primera cuenta (interactivo)
npm run build
php artisan test                       # MySQL: base dashboard_jefe_zona_test
node --test tests/js/*.test.js         # pruebas de JavaScript
```

| Área | Comandos `php artisan` |
|---|---|
| Cuentas | `app:create-estacion-account`, `app:reset-two-factor <correo>`, `vacaciones:crear-cuentas-personal` |
| Personal y asistencia | `app:import-agenda-zona-oriente`, `app:import-cuadrillas-mantenimiento`, `app:link-empleados-estaciones`, `asistencia:importar-orden-oficio`, `asistencia:sincronizar-sheets` |
| Cargas iniciales | `agua:cargar-programa`, `ptar:sincronizar-plantas`, `ptar:cargar-historico`, `ptar:cargar-hallazgos`, `afluencia:importar`, `papeleria:cargar-catalogo`, `insumos:cargar-datos` |
| Secciones y nube | `secciones:importar-libros-existentes`, `secciones:permisos-por-nombre`, `secciones:sincronizar-nube`, `nube:diagnostico` |
| Programados | ver `routes/console.php` (nube, SAT, asistencia, PTAR, horarios, vacaciones, cumpleaños, limpieza de trabajos fallidos) |

Muchas cargas admiten `--simular` o `--dry-run`; revisa las opciones con
`php artisan help <comando>` antes de ejecutarlas.

## Pruebas

- PHPUnit contra **MySQL** (SQLite no sirve: hay índices fulltext). Sin permiso
  sobre la base de pruebas, usa un `mysqld` desechable y pasa `DB_HOST`,
  `DB_PORT`, `DB_USERNAME` y `DB_PASSWORD`.
- Las pruebas de vistas necesitan `public/build` (`npm run build`).
- En un `git worktree`, `vendor` debe ser una copia real, no un enlace (PHP
  cargaría el código del otro árbol).
- Si fallan pruebas que no tocaste, compáralas contra `origin/master` antes de
  atribuirlas al cambio.

## Despliegue

- Rama de producción: `master`. En el VPS, como usuario del sitio:
  `bash deploy/vps/deploy.sh` (respaldo, mantenimiento, `merge --ff-only`,
  composer, migraciones, cachés, cola). Nunca como `root`.
- El VPS no tiene Node: `public/build` se compila en la PC y se sube.
- Requiere el cron único de `schedule:run` y el worker de cola `nube,default`.
- **No edites código en el servidor:** todo cambio entra por `master`.
- Guías: `deploy/vps/LEEME.md`, `docs/despliegue-produccion.md`,
  `deploy/estacion-windows/LEEME.md`.

## Oficios de asistencia autogenerados (.docx + .pdf)

Tras capturar la asistencia, la estación genera su oficio desde la pantalla de
captura; Administrador/Jefe de Zona generan el oficio de zona desde
*Asistencia Zona Oriente* cuando todas las estaciones (incluido Edificio Zonal
Este) capturaron. Las plantillas Word editables viven en `resources/documentos/`
(`asistencia_estacion.docx`, `asistencia_zona.docx`; scripts de origen en
`resources/documentos/build/`) y el texto fijo/firmantes en
`config/asistencia_documentos.php`. El PDF se obtiene convirtiendo el mismo
.docx con **LibreOffice headless**: requiere `libreoffice-writer` y `fonts-noto`
en el VPS y `ASISTENCIA_SOFFICE_PATH` en `.env`. Los archivos se guardan en
disco privado y solo se descargan por rutas autorizadas.

## Secciones dinámicas (tablas + documentos)

Decisión del Jefe de Zona (oct 2026): en lugar de un módulo a la medida por
concepto, cada concepto del menú es una **sección dinámica**
(`app/Services/Secciones`, `app/Http/Controllers/Secciones`):

- El administrador crea, renombra, mueve, oculta o elimina (baja lógica)
  grupos y secciones desde *Administrar menú*. `config/navegacion.php` solo
  define el catálogo inicial (`MenuSeeder`) y los módulos fijos con ruta
  propia (Personal y Asistencia, que dependen de modelos estructurados y
  generan oficios).
- Las secciones se anidan como carpetas (`secciones.parent_id`, máx.
  `Seccion::PROFUNDIDAD_MAXIMA` = 6 niveles): p. ej. Sección > Estación >
  Persona. Cada subsección es una sección completa (sus tablas, documentos y
  cargas); hereda el grupo del menú de su raíz (`MenuService` lo mantiene al
  mover) y se mueve con *Editar > Ubicación*. Quitar una sección quita también
  sus subsecciones (baja lógica). El menú solo despliega la rama abierta; el
  buscador las encuentra todas con su ruta.
- *Editar > Solo documentos* (`secciones.solo_documentos`) quita la parte de
  tabla de una sección: sin tabla, columnas, exportación ni cargas, y los
  archivos que se suban solo se guardan (no se leen sus tablas). Los datos ya
  capturados se conservan si se vuelve a desactivar.
- Tipo de columna *Teléfono*: guarda el valor como `983 168 7870`
  (10 dígitos; acepta guiones, puntos, paréntesis, +52/044/01 y extensión
  "ext. 123"). En captura manual rechaza lo que no sea un teléfono de 10
  dígitos; al importar o cambiar el tipo conserva el texto original si no
  puede convertirlo. Al importar se sugiere por el encabezado (Teléfono,
  Celular…) o por los separadores de los valores.
- Cada sección tiene una o varias tablas (`seccion_tablas`; la primera se
  crea sola con el nombre "Principal"). Cada tabla es configurable
  (`seccion_columnas`: texto, número, fecha, sí/no, lista; valores en
  `seccion_filas.datos` JSON) con alta/edición/baja manual, búsqueda, orden
  y exportación a Excel (una tabla por archivo), más un repositorio de
  documentos privado por sección. La tabla se elige con `?tabla=<id>` (o el
  campo oculto `tabla` de los formularios); sin él se usa la primera
  (`Seccion::tablaActiva()`). Con más de una, la pestaña *Tabla* muestra
  sub-pestañas con el conteo de filas. `seccion_id` se conserva
  denormalizado en columnas y filas (asistente, dashboard, documentos).
  `Seccion::columnas()` y `filas()` son agregados de todas las tablas: para
  pintar o editar usar `SeccionTabla::columnas()` / `filas()`.
- Arrastrar un documento: Excel/CSV/tablas de Word se leen sin IA
  (`ExtractorDocumentos`); se abre una vista previa con mapeo de columnas y
  modo (agregar / actualizar por columna llave / reemplazar). Si la tabla no
  existe se crea sola. Cada carga aplicada se puede deshacer (solo la más
  reciente de la sección).
- "Extraer con IA" (PDF escaneado, foto, Word sin tablas) usa la Claude API
  con salidas estructuradas y entra a la misma vista previa. Opcional:
  apagado si `ANTHROPIC_API_KEY` está vacío.
- Un Excel con varias hojas se sube una sola vez: la vista previa muestra todas las hojas (desmarcables, con mapeo por hoja) y crea una tabla por hoja DENTRO de la misma sección, sin crear entradas de menú (si la sección ya tiene una tabla con el nombre de la hoja, carga en ella; la tabla "Principal" vacía se reutiliza para la primera hoja). Una carga = una importación, un evento resumen y un solo deshacer, que da de baja las tablas creadas que sigan vacías (`LibroImportacionService`, `cambios.tablas_creadas`, `resumen.hojas[].tabla_id`; máx. `secciones.max_hojas_importacion`). La carga de un solo documento va a la tabla elegida al soltarlo (`?tabla=`) o a la primera. El asistente recibe el catálogo por tabla y `consultar_seccion` acepta `tabla`.
- Pestaña *Enlaces* (`seccion_enlaces`, también en secciones "solo documentos"): título, URL http(s) y nota por enlace, con alta/edición/baja y bitácora; se abren con `rel="noopener noreferrer"` y se rechazan otros esquemas (javascript:, ftp:...).
- *Administrar menú*: las ramas con subsecciones arrancan compactadas (flecha ▸ por sección, *Expandir/Compactar todo*, buscador por nombre; el estado se recuerda en la sesión del navegador y al guardar se abre la rama editada).
- Documentos vinculados a la nube: en la pestaña Documentos, *Vincular a la nube* pega el enlace "Compartir" (cualquiera con el enlace, solo lectura) de Google Drive/Docs, OneDrive/SharePoint o Dropbox; sirve para archivos de cuentas distintas sin OAuth por proveedor. El vínculo vive en un *origen* (`seccion_origenes`, enlace en `enlace_original`, oculto; las columnas `origen_*` de `seccion_archivos` quedaron sin uso y se borrarán en una migración posterior). `secciones:sincronizar-nube` (scheduler, cada `SECCIONES_SYNC_MINUTOS`; requiere el cron único de `schedule:run` **y el worker de cola**) encola un `SincronizarOrigenJob` por origen activo (cola `nube`); el job descarga de nuevo, compara sha256 y, si cambió, reemplaza el archivo y recarga las tablas que ya salían de él (actualizar por columna llave; sin llave solo se reemplaza el documento y queda un aviso). Solo se descargan hosts de `secciones.nube.hosts_permitidos` (también tras redirecciones), con tope de tamaño y la misma validación que una subida; si falla se conserva la versión anterior. Eventos de bitácora: `documento_vinculado_nube`, `documento_sincronizado`, `sincronizacion_fallida`, `documento_desvinculado_nube`. El enlace público expone el archivo a quien lo tenga: lo debe aceptar el área de TIC.
- **Vincular desde la nube (carpetas y archivos)**: en la pestaña Documentos, roles de zona (`SeccionPolicy::gestionarDatos`; una cuenta Estación no ve ni gestiona orígenes) abren *Vincular desde la nube*: eligen una cuenta OAuth conectada (Conexiones de nube, solo Administrador) o "Enlace público (solo archivos)", pegan el enlace e *Inspeccionan* (`POST secciones/{seccion}/origenes/inspeccionar`: el enlace debe ser https de un sitio del proveedor, nunca IP; muestra tipo, nombre, documentos, Excel y omitidos con motivo) y confirman (`origenes.store`, que vuelve a inspeccionar en el servidor y encola el job). Rutas `origenes.sincronizar` (202), `origenes.update` (pausar/reanudar, `alimenta_tablas`, `incluir_subcarpetas`, `confirmar_baja_masiva`) y `origenes.destroy` (`conservar`: true deja los documentos como normales, false los archiva). Lógica en `OrigenService`; controlador delgado `SeccionOrigenController`.
- **Motor de sincronización**: `secciones:sincronizar-nube` (cada `SECCIONES_SYNC_MINUTOS`, 15 por defecto; opciones `--origen=ID` y `--ahora` para correr sin cola) encola un `SincronizarOrigenJob` por origen activo (cola `nube`, único por origen, 3 intentos con espera 60 s/5 min solo ante 429/5xx, timeout 900 s < `retry_after` 960). **Requiere en el servidor el cron único de `schedule:run` Y el worker de cola `nube,default`** (deploy/vps/cron.txt y supervisor-dashboard.conf). `SincronizadorOrigen` lista (proveedores de `ProveedorNubeFactory`) → `CalculadorDiferencias` (servicio puro, por `remoto_id`/`remoto_version`) → `AplicadorDiferencias`: alta (descarga, valida con `reglasDeContenido`, `ArchivoService::guardarDesdeRuta`), cambio de contenido (reemplaza sin duplicar; si sigue activo `alimenta_tablas` los Excel pasan por `AplicadorContenidoNube`), renombre/mueve (sin descargar), baja (se **archiva** con soft delete, restaurable) y restauración si el archivo reaparece. Los documentos sincronizados (*espejo*: `seccion_origen_id` + `remoto_id`) quedan con `estacion_id` null (solo la zona los ve), conservan su carpeta en `remoto_ruta` y no se pueden borrar ni re-vincular a mano (`SeccionPolicy::administrarArchivo`): solo se desvincula el origen. Antes de cada descarga se exige disco libre >= `secciones.nube.reserva_disco_gb` (10 GB; `SECCIONES_NUBE_RESERVA_DISCO_GB`). El `resumen` del origen guarda totales, omitidos por motivo, `ultimo_error` y `cambio_masivo_retenido`. Estados: `activo`, `pausado`, `requiere_reconexion` (cuenta caída: sin reintentos hasta que el Administrador reconecte; el comando reactiva el origen solo) y `origen_eliminado` (404 de la nube; los documentos se conservan). Si el listado llega vacío habiendo documentos no se archiva nada (*cambio masivo retenido*) hasta confirmarlo. Navegador de carpetas: `?carpeta=` (validada en `ListarSeccionRequest`) con migas desde `remoto_ruta`, subcarpetas con conteo y documentos de la carpeta; la búsqueda de texto cubre todas. Bitácora: `origen_vinculado`, `origen_actualizado`, `origen_desvinculado`, `documento_agregado_nube`, `documento_archivado_nube`, `documento_restaurado_nube`, `documento_sincronizado`, `sincronizacion_fallida` (sin tokens ni enlaces). Los orígenes anteriores de un solo archivo por enlace (sin `remoto_item_id`) siguen con `NubeSyncService`.
- Las importaciones masivas registran un evento resumen en la bitácora
  (`importacion_aplicada` / `importacion_deshecha`), no una entrada por fila.

Los antiguos módulos fijos de escaleras eléctricas, elevadores, vías y andenes
y gasto energético hoy son secciones dinámicas. Vacaciones y flujo de pasajeros
volvieron a ser módulos con modelo propio.

- La tabla ofrece además una **hoja de cálculo** tipo Excel
  (`SeccionHojaController`, `resources/js/hoja`), usable con teclado y lector de
  pantalla, con vista de tabla alternativa.
- Tablas espejo y mapeo de columnas de la nube: `SeccionMapeoController`,
  `/nube/estado` y `php artisan nube:diagnostico`.

## Asistente de preguntas (Claude API)

El dashboard incluye un asistente que responde preguntas sobre la información
(`app/Services/Asistente`). Claude nunca recibe la base completa: solo pide
consultas de solo lectura acotadas que el servidor ejecuta. Requiere
`ANTHROPIC_API_KEY`; límites en `ASISTENTE_LIMITE_POR_MINUTO` /
`ASISTENTE_LIMITE_DIARIO`. Solo lo usa la jefatura y cada pregunta queda en la
bitácora.

## Cuentas, roles y áreas

Cuentas individuales, creadas por el Administrador en `/usuarios` o aprobadas en
el portal. Roles en `App\Support\Roles`:

| Rol | Alcance |
|---|---|
| **Jefe de Zona** / **Administrador** (pueden combinarse) | Todo. Solo ellos dan permisos de secciones a las estaciones y usan el asistente. Solo el Administrador gestiona usuarios, equipos y nubes |
| **Edificio** | Todos los datos y la estructura. Captura lo de Edificio Zonal Este y revisa insumos, papelería y vacaciones (también lo propio). En la selección de vacaciones hace de jefe de Edificio Zonal Este y da el visto bueno por estación, incluida la suya. No gestiona usuarios ni usa el asistente |
| **Estación** (`users.estacion_id`) | Lo de su estación: captura de los módulos y las secciones u hojas que le permitan |
| **Personal** | Solo su selección de vacaciones, perfil, avisos y salir (`RestringirPersonal`: una ruta que deba abrirse a este rol se agrega a ese middleware) |

- Edificio, Estación y Personal **no se combinan** con otros roles. No se puede
  quitar el rol Administrador a la última cuenta que lo tiene.
- **Áreas (equipos) de una cuenta Estación** (`App\Support\Areas`, tabla
  `equipos`): área principal, adicionales o *Jefe de estación* (todas). Solo se
  exigen con `AREAS_ESTRICTAS=true` (`Gate::before`). Un modelo nuevo de un
  módulo de área se registra en `Areas::MODELOS`. Las claves de área son las
  mismas en Portal y Tickets: no se renombran.
- **Permisos de secciones para estaciones:** por sección completa (se hereda) o
  por hoja, nivel *Ver* o *Editar*; se suman. No hay permisos por fila: quien ve
  una hoja ve todas sus filas. Toda consulta nueva sobre secciones pasa por
  `VisibilidadSecciones` / `SeccionPolicy`.
- Los "Reemplazar" de una carga o sincronización borran también lo capturado por
  estaciones: avisar antes.
- Una cuenta dada de baja desde el portal (`desactivado_at`) pierde la sesión.
- **2FA:** obligatorio para todos los roles. Si alguien pierde su teléfono:
  `php artisan app:reset-two-factor <correo>`.

## Ecosistema (Portal y Tickets)

Contrato completo en `docs/ECOSISTEMA.md` (idéntico en los tres repos).

- Inicio y cierre de sesión únicos por códigos firmados; puente servidor a
  servidor en `/interno/*` (Tickets) y `/interno/portal/*` (portal).
- **Todo aviso nuevo sale por `AvisosEcosistema::enviar()`** con su `modulo`
  (campana local + push según `ECOSISTEMA_AVISOS_DESTINO`). Si lleva a una ruta
  nueva, agrégala en `App\Support\EcosystemUrl` del portal y de Tickets o el
  aviso se rechaza.
- Los eventos que se vuelven actividades en Tickets salen por
  `ActividadesEcosistema`, sin montos ni datos personales.
- Las herramientas para IA (`/interno/ia/*`) están apagadas salvo
  `ECOSISTEMA_IA=true`.
- Cambiar la firma o el formato del puente obliga a cambiarlo en el otro repo.

## Agentes y flujos del proyecto

Subagentes en `.claude/agents/` y `.cursor/agents/`; reglas en `.claude/rules/`
y `.cursor/rules/`; flujos `/review` y `/fix-issue` en `.claude/commands/` y
`.cursor/skills/`. Al editar uno, actualiza su copia en la otra carpeta.

| Agente | Uso |
|---|---|
| `code-writter` | Escribe código y pruebas |
| `code-reviewer` | Revisa calidad y convenciones **antes de cada commit** |
| `security-auditor` | Auditoría (auth, 2FA, roles, entradas, archivos, puente, infraestructura) |
| `ux-ui-desginer` | Vistas Blade + Tailwind + Alpine |

Flujo habitual: `code-writter` → `code-reviewer` (+ `security-auditor` si toca
auth, roles, entradas, puente o infraestructura) → commit.
