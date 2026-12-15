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

$colMap = [];
foreach ($rows[7] as $col => $name) {
    $clean = strtoupper(trim($name));
    $colMap[$clean] = $col;
}

$fechaCol = $colMap['FECHA'];
$conceptoCol = $colMap['CONCEPTO'];
$tipoCol = $colMap['TIPO'];
$cantCol = $colMap['CANTIDAD'] ?? $colMap['CANTIDAD '];
$mesCol = $colMap['MES'];

$mesTotals = [];
$totalM3 = 0;

for ($r = 8; $r <= max(array_keys($rows)); $r++) {
    if (!isset($rows[$r])) continue;
    $row = $rows[$r];
    $mes = strtoupper(trim($row[$mesCol] ?? ''));
    if (!$mes) continue;
    
    $concepto = strtoupper(trim($row[$conceptoCol] ?? ''));
    $tipo = strtoupper(trim($row[$tipoCol] ?? ''));
    $cant = (float) str_replace(',', '.', str_replace(' ', '', $row[$cantCol] ?? 0));
    
    if ($concepto === 'DESCUENTO') continue;
    
    $esConcreto = ($concepto === 'CONCRETO') || (strpos($tipo, 'MORTERO') !== false) || (strpos($concepto, 'MORTERO') !== false);
    
    if ($esConcreto) {
        $totalM3 += $cant;
        if (!isset($mesTotals[$mes])) $mesTotals[$mes] = 0;
        $mesTotals[$mes] += $cant;
    }
}

echo "TOTAL M3 agrupado por columna MES (sin filtro de fecha estricto):\n";
echo "Total: " . number_format($totalM3, 2) . "\n";
foreach ($mesTotals as $mes => $v) {
    echo "  $mes: " . number_format($v, 2) . "\n";
}
