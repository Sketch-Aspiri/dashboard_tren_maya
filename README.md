# Dashboard Jefe de Zona — Tren Maya

Sistema de operación y consulta de la Zona Oriente: personal, asistencia,
horarios, vacaciones, insumos, papelería, agua, PTAR, flujo de pasajeros y
secciones dinámicas. Forma parte del Sistema de Gestión Territorial junto con
el Portal y Tickets.

## Documentación

| Tema | Archivo |
|---|---|
| Módulos, roles, reglas y comandos (guía principal) | [`AGENTS.md`](AGENTS.md) |
| Integración entre los tres sistemas | [`docs/ECOSISTEMA.md`](docs/ECOSISTEMA.md) |
| Despliegue en el VPS | [`deploy/vps/LEEME.md`](deploy/vps/LEEME.md), [`docs/despliegue-produccion.md`](docs/despliegue-produccion.md) |
| Instalación en una estación con Windows | [`deploy/estacion-windows/LEEME.md`](deploy/estacion-windows/LEEME.md) |
| Conexiones de nube | [`docs/nube-oauth.md`](docs/nube-oauth.md) |
| PTAR | [`docs/ptar.md`](docs/ptar.md) |

## Arranque local

Requiere PHP 8.3+, Composer, Node y MySQL 8.

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan app:create-zone-chief
npm run build && php artisan serve
```

> Repositorio público: no subas datos personales, archivos reales ni secretos.
