<?php

/*
 * Parámetros del módulo "Mantenimiento": equipamiento por estación según el "Cuadro de equipamiento por
 * coordinación". Cada equipo es un módulo (pestaña) dentro de su grupo. Agregar o quitar un equipo es un
 * cambio aquí; las claves ya capturadas no se renombran.
 *
 * - coordinaciones: dato informativo y filtro (no dan permisos).
 * - modulo: el equipo ya tiene pantalla propia (PTAR); aquí no se capturan estatus ni reportes.
 */

$mif = ['CGMIF'];
$msf = ['CGMSF'];
$tic = ["CGTIC'S"];
$pci = ['CGMIF', 'DSFyPC'];
$mifTic = ['CGMIF', "CGTIC'S"];

$e = fn (string $nombre, array $coordinaciones) => ['nombre' => $nombre, 'coordinaciones' => $coordinaciones];

return [
    'coordinaciones' => ['CGMIF', 'CGMSF', "CGTIC'S", 'DSFyPC'],

    'grupos' => [
        'accesos' => ['nombre' => 'Accesos y transporte vertical', 'equipos' => [
            'elevadores' => $e('Elevadores', $mif),
            'escaleras_electricas' => $e('Escaleras eléctricas', $mif),
            'puertas_automaticas' => $e('Puertas automáticas', $mif),
            'puertas_electricas' => $e('Puertas eléctricas', $mif),
        ]],
        'clima' => ['nombre' => 'Clima y ventilación', 'equipos' => [
            'hvac' => $e('HVAC', $mif),
            'extraccion' => $e('Sistema de extracción', $mif),
            'ventiladores' => $e('Ventiladores', $mif),
        ]],
        'hidrosanitario' => ['nombre' => 'Hidrosanitario', 'equipos' => [
            'bombas_hidroneumaticas' => $e('Bombas hidroneumáticas', $mif),
            'riego' => $e('Sistema de riego', $mif),
            'planta_ptar' => $e('Planta PTAR', $mif) + ['modulo' => 'ptar'],
            'potabilizadora' => $e('Potabilizadora', $mif),
            'calentadores' => $e('Calentadores de agua', $mif),
            'bebederos' => $e('Bebederos', $mif),
            'cisterna' => $e('Cisterna', $mif),
            'red_pluvial' => $e('Red pluvial', $mif),
        ]],
        'electrico' => ['nombre' => 'Eléctrico y energía', 'equipos' => [
            'seccionador' => $e('Seccionador', $msf),
            'transformadores' => $e('Transformadores', $msf),
            'planta_emergencia' => $e('Planta de GEE', $msf),
            'fotovoltaico' => $e('Sistema fotovoltaico', $mif),
            'apartarrayos' => $e('Sistema de apartarrayos', $mif),
            'tableros' => $e('Tableros y centros de carga', $mif),
            'contactos' => $e('Contactos', $mif),
            'apagadores' => $e('Apagadores', $mif),
            'luminarias_anden' => $e('Luminarias de andén', $mif),
            'luminarias_vialidades' => $e('Luminarias en vialidades y registros', $mif),
            'ups' => $e('UPS', $mifTic),
        ]],
        'obra-civil' => ['nombre' => 'Obra civil y áreas', 'equipos' => [
            'puertas' => $e('Puertas', $mif),
            'barandales' => $e('Barandales', $mif),
            'area_juegos' => $e('Área de juegos', $mif),
            'andenes' => $e('Andenes', $mif),
            'celosia' => $e('Celosía', $mif),
            'pisos' => $e('Pisos', $mif),
            'plafon' => $e('Plafón', $mif),
            'azotea' => $e('Azotea', $mif),
            'pintura' => $e('Pintura', $mif),
            'poda' => $e('Poda', $mif),
        ]],
        'contra-incendios' => ['nombre' => 'Contra incendios y señalética', 'equipos' => [
            'pci' => $e('Sistema PCI', $pci),
            'alarmas_dci' => $e('Sistema de alarmas DCI', $pci),
            'hidrantes' => $e('Hidrantes', $pci),
            'registros_pci' => $e('Registros PCI', $pci),
            'senaletica' => $e('Señalética', $pci),
        ]],
        'tic' => ['nombre' => 'TIC y vigilancia', 'equipos' => [
            'sonorizacion' => $e('Sonorización', $tic),
            'video_wall' => $e('Video wall', $mifTic),
            'videovigilancia' => $e('Sistema de videovigilancia', ["CGTIC'S", 'DSFyPC']),
        ]],
    ],

    'max_evidencias' => 6,
    'evidencia_kb' => 8192,
];
