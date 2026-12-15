<?php
$path = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795096090179_28502de1.xlsm';
require_once __DIR__ . '/../bd/concreto_importador.php';
require_once __DIR__ . '/../bd/conexion.php';

$conn = (new cone())->connect();
$imp = new concreto_importador($conn);
$ref = new ReflectionClass($imp);
$m = $ref->getMethod('leerHoja');
$m->setAccessible(true);
$rows = $m->invoke($imp, $path, 'MACRO');

$headerRow = $rows[7];
// Detect columns
$colMap = [];
foreach ($headerRow as $col => $name) {
    $clean = strtoupper(trim($name));
    $colMap[$clean] = $col;
}
echo "Header names:\n";
print_r($colMap);

$fechaCol = $colMap['FECHA'];
$conceptoCol = $colMap['CONCEPTO'];
$tipoCol = $colMap['TIPO'];
$cantCol = $colMap['CANTIDAD'] ?? $colMap['CANTIDAD '];
$montoCol = $colMap['DESPACHO MONTO ($)'];
$mesCol = $colMap['MES'];

$totalM3 = 0;
$mesTotals = [];
$tiposConcreto = [];

for ($r = 8; $r <= max(array_keys($rows)); $r++) {
    if (!isset($rows[$r])) continue;
    $row = $rows[$r];
    
    $rawDate = $row[$fechaCol] ?? null;
    if (!$rawDate) continue;
    
    // Parse date
    $days = (int) floor((float) $rawDate);
    $dt = (new DateTimeImmutable('1899-12-30'))->modify('+' . $days . ' days');
    $dateStr = $dt->format('Y-m-d');
    
    if ($dateStr < '2026-05-11' || $dateStr > '2026-11-10') continue;
    
    $concepto = strtoupper(trim($row[$conceptoCol] ?? ''));
    $tipo = strtoupper(trim($row[$tipoCol] ?? ''));
    $cant = (float) str_replace(',', '.', str_replace(' ', '', $row[$cantCol] ?? 0));
    $mes = strtoupper(trim($row[$mesCol] ?? ''));
    
    if ($concepto === 'DESCUENTO') continue;
    
    // We want concrete dispatches (including mortero in November)
    $esConcreto = ($concepto === 'CONCRETO') || (strpos($tipo, 'MORTERO') !== false) || (strpos($concepto, 'MORTERO') !== false);
    
    if ($esConcreto) {
        $totalM3 += $cant;
        if (!isset($mesTotals[$mes])) $mesTotals[$mes] = 0;
        $mesTotals[$mes] += $cant;
        
        $keyTipo = $tipo ?: 'SIN TIPO';
        if (!isset($tiposConcreto[$keyTipo])) $tiposConcreto[$keyTipo] = 0;
        $tiposConcreto[$keyTipo] += $cant;
    }
}

echo "\nTOTAL M3 (11 May - 10 Nov): " . number_format($totalM3, 2) . "\n";
echo "Desglose por Mes:\n";
foreach ($mesTotals as $mes => $val) {
    echo "  $mes: " . number_format($val, 2) . " m3\n";
}
echo "\nTop tipos:\n";
arsort($tiposConcreto);
foreach ($tiposConcreto as $t => $val) {
    echo "  $t: " . number_format($val, 2) . " m3\n";
}
