<?php

/*
 * Menú principal según "Dashboard Tren Maya.pptx".
 *
 * - 'items': módulos FIJOS con ruta propia (Personal y Asistencia, que
 *   generan oficios y dependen de modelos estructurados). 'patron' /
 *   'excepto' son patrones de routeIs() para marcar el enlace activo;
 *   'roles' quién lo ve.
 * - 'secciones': catálogo INICIAL de secciones dinámicas. MenuSeeder las
 *   crea en la base (tablas menu_grupos / secciones) una sola vez; después
 *   el administrador las renombra, mueve, oculta, elimina o agrega desde
 *   "Administrar menú". Cambiar esta lista no altera una base ya sembrada.
 * - 'patrones': patrones de routeIs() que marcan activo el grupo.
 */

use App\Support\Roles;

return [
    'grupos' => [
        [
            'slug' => 'cronograma-de-informes',
            'nombre' => 'Cronograma de informes',
            'patrones' => [],
            'items' => [],
            'secciones' => [
                'Distribución de trabajo y funciones',
                'Seguimiento a documentos recibidos (Mesa de entrada)',
                'Seguimiento de actividades (correo y pend.)',
                'Cronograma de actividades',
            ],
        ],
        [
            'slug' => 'rrhh',
            'nombre' => 'RR.HH.',
            'patrones' => ['agenda.*', 'asistencia.*', 'horarios.*', 'vacaciones.*', 'cumpleanos.*'],
            'items' => [
                ['label' => 'Personal', 'ruta' => 'agenda.personal.index', 'patron' => 'agenda.personal.*', 'roles' => Roles::ZONA],
                ['label' => 'Asistencia Zona Oriente', 'ruta' => 'asistencia.zona.index', 'patron' => 'asistencia.zona.*', 'roles' => Roles::ZONA],
                ['label' => 'Captura de asistencia', 'ruta' => 'asistencia.captura.index', 'patron' => 'asistencia.captura.*', 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Rol de horarios', 'ruta' => 'horarios.index', 'patron' => 'horarios.*', 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                // Una sola entrada: las pestañas del módulo (x-vacaciones.nav) llevan al rol, la selección y las propias.
                ['label' => 'Vacaciones', 'ruta' => 'vacaciones.index', 'patron' => 'vacaciones.*', 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Mis vacaciones', 'ruta' => 'vacaciones.mi.show', 'patron' => 'vacaciones.mi.*', 'roles' => [Roles::PERSONAL], 'requiere_empleado' => true],
                ['label' => 'Cumpleaños', 'ruta' => 'cumpleanos.index', 'patron' => 'cumpleanos.*', 'roles' => [...Roles::ZONA, Roles::ESTACION]],
            ],
            'secciones' => [
                'Relación nominal',
                'Hojas de datos del personal',
                'Organigrama corporativo',
                'Organigrama estaciones',
                'Bases de datos ZO',
                'Expedientes',
                'Cursos',
            ],
        ],
        [
            'slug' => 'recursos-materiales',
            'nombre' => 'Recursos materiales',
            'patrones' => ['insumos.*', 'papeleria.*', 'agua.*'],
            'items' => [
                ['label' => 'Solicitud de insumos', 'ruta' => 'insumos.index', 'patron' => 'insumos.*', 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Solicitud de papelería', 'ruta' => 'papeleria.index', 'patron' => 'papeleria.*', 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Registro de agua', 'ruta' => 'agua.index', 'patron' => 'agua.*', 'roles' => [...Roles::ZONA, Roles::ESTACION]],
            ],
            'secciones' => [
                'Inventario edificio',
                'Resguardos individuales',
                'Entrega y recepción edificio',
                'Relación del material donado',
                'Relación del material sobrante de obra',
                'Drive de observaciones infraestructura ZO',
                'Drive de observaciones de equipo electromecánico de la ZO',
                'Drive trabajos realizados por AIFA',
                'Drive vehículos, material',
                'Drive de act. de mantenimiento de estaciones General',
                'Drive de apoyo de cuadrillas militares a estaciones',
            ],
        ],
        [
            'slug' => 'recursos-financieros',
            'nombre' => 'Recursos financieros',
            'patrones' => ['afluencia.*'],
            'items' => [
                ['label' => 'Flujo de pasajeros', 'ruta' => 'afluencia.index', 'patron' => 'afluencia.*', 'roles' => [...Roles::ZONA, Roles::ESTACION]],
            ],
            'secciones' => [
                'Gasto energético',
                'Drive comprobaciones Diesel',
                'Drive comprobaciones agua purificada',
                'Drive de expediente de recursos ejercidos por esta dirección',
                'Drive de comprobaciones de fondo de mantenimiento',
                'Drive de observaciones de los equipos electromagnéticos',
                'Drive del estatus de los equipos electromagnéticos',
                'Estatus locales comerciales',
                'Drive excursiones',
            ],
        ],
        [
            'slug' => 'sgd-fis',
            'nombre' => 'SGD. Fis',
            'patrones' => [],
            'items' => [],
            'secciones' => [
                'Directorio telefónico',
                'Drive fumigación',
                'Drive de verificación extintores',
                'Programa capacitación anual',
                'Drive estatus siniestros',
                'Drive de check list',
                'Despliegue de la GN',
            ],
        ],
        [
            'slug' => 'mantenimiento',
            'nombre' => 'Mantenimiento',
            'patrones' => ['mantenimiento.*', 'ptar.*'],
            'items' => [
                ['label' => 'Tablero de mantenimiento', 'ruta' => 'mantenimiento.index', 'patron' => ['mantenimiento.index', 'mantenimiento.estacion'], 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Reportes de falla', 'ruta' => 'mantenimiento.reportes.index', 'patron' => 'mantenimiento.reportes.*', 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Accesos y transporte vertical', 'ruta' => 'mantenimiento.grupo', 'parametros' => ['grupo' => 'accesos'], 'patron' => ['mantenimiento.grupo', 'mantenimiento.equipo'], 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Clima y ventilación', 'ruta' => 'mantenimiento.grupo', 'parametros' => ['grupo' => 'clima'], 'patron' => ['mantenimiento.grupo', 'mantenimiento.equipo'], 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Hidrosanitario', 'ruta' => 'mantenimiento.grupo', 'parametros' => ['grupo' => 'hidrosanitario'], 'patron' => ['mantenimiento.grupo', 'mantenimiento.equipo'], 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Eléctrico y energía', 'ruta' => 'mantenimiento.grupo', 'parametros' => ['grupo' => 'electrico'], 'patron' => ['mantenimiento.grupo', 'mantenimiento.equipo'], 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Obra civil y áreas', 'ruta' => 'mantenimiento.grupo', 'parametros' => ['grupo' => 'obra-civil'], 'patron' => ['mantenimiento.grupo', 'mantenimiento.equipo'], 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Contra incendios y señalética', 'ruta' => 'mantenimiento.grupo', 'parametros' => ['grupo' => 'contra-incendios'], 'patron' => ['mantenimiento.grupo', 'mantenimiento.equipo'], 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'TIC y vigilancia', 'ruta' => 'mantenimiento.grupo', 'parametros' => ['grupo' => 'tic'], 'patron' => ['mantenimiento.grupo', 'mantenimiento.equipo'], 'roles' => [...Roles::ZONA, Roles::ESTACION]],
                ['label' => 'Reporte de Estatus PTAR', 'ruta' => 'ptar.index', 'patron' => 'ptar.*', 'roles' => [...Roles::ZONA, Roles::ESTACION]],
            ],
            'secciones' => [
                'Escaleras eléctricas',
                'Elevadores',
                'Estatus de vías y andenes',
            ],
        ],
        [
            'slug' => 'otros',
            'nombre' => 'Otros',
            'patrones' => [],
            'items' => [],
            'secciones' => [
                'Manuales y reglamentos',
                'Esquemas de vías',
                'Mapa del Tren Maya',
            ],
        ],
    ],
];
