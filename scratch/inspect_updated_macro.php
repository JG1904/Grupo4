<?php
$path = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795096090179_28502de1.xlsm';
require_once __DIR__ . '/../bd/concreto_importador.php';
require_once __DIR__ . '/../bd/conexion.php';

$conn = (new cone())->connect();
$imp = new concreto_importador($conn);

$ref = new ReflectionClass($imp);
$method = $ref->getMethod('leerMovimientos');
$method->setAccessible(true);
$movs = $method->invoke($imp, $path);

echo "Total movimientos leídos del nuevo archivo: " . count($movs) . "\n";

$porMes = array();
$totalM3Concreto = 0;
$totalM3Mortero = 0;
$totalMonto = 0;

foreach ($movs as $m) {
    $concepto = strtoupper(trim($m['concepto'] ?? ''));
    $tipo = strtoupper(trim($m['tipo_concreto'] ?? ''));
    $fecha = $m['fecha'] ?? '';
    $mes = $m['mes_nombre'] ?? 'Sin mes';
    $cant = (float) ($m['cantidad'] ?? 0);
    $monto = (float) ($m['monto_despacho'] ?? 0);

    // Solo semestre 11 mayo a 10 nov
    if ($fecha >= '2026-05-11' && $fecha <= '2026-11-10') {
        if ($concepto === 'CONCRETO' || strpos($tipo, 'MORTERO') !== false || strpos($concepto, 'MORTERO') !== false) {
            if (!isset($porMes[$mes])) $porMes[$mes] = array('m3' => 0, 'monto' => 0, 'cant' => 0);
            $porMes[$mes]['m3'] += $cant;
            $porMes[$mes]['monto'] += $monto;
            $porMes[$mes]['cant']++;
            $totalM3Concreto += $cant;
            $totalMonto += $monto;
        }
    }
}

echo "Total M3 en Semestre (11-may a 10-nov): " . $totalM3Concreto . "\n";
echo "Total Monto en Semestre: " . $totalMonto . "\n";
echo "\nDesglose por mes:\n";
foreach ($porMes as $mes => $d) {
    echo "  $mes: " . $d['m3'] . " m3 (" . $d['cant'] . " despachos, $" . $d['monto'] . ")\n";
}
