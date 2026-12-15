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

$row7 = $rows[7] ?? array();
$colMap = array();
foreach ($row7 as $colLetter => $cellVal) {
    $norm = trim(preg_replace('/\s+/', ' ', strtoupper((string)$cellVal)));
    if ($norm !== '') {
        $colMap[$norm] = $colLetter;
    }
}

$getCol = function($name, $fallback) use ($colMap) {
    return $colMap[$name] ?? $fallback;
};

$colAnio = $getCol('AÑO', 'A');
$colFecha = $getCol('FECHA', 'B');
$colMes = $getCol('MES', 'C');
$colBoleta = $getCol('NUMERO DE BOLETA', 'D');
$colCliente = $getCol('CLIENTE', 'E');
$colConcepto = $getCol('CONCEPTO', 'F');
$colTipo = $getCol('TIPO', 'G');
$colAbono = $getCol('ABONO', 'H');
$colCantidad = $colMap['CANTIDAD'] ?? $colMap['CANTIDAD '] ?? 'I';
$colPU = $colMap['P.U ($)'] ?? $colMap['P.U'] ?? 'J';
$colDespacho = $colMap['DESPACHO MONTO ($)'] ?? $colMap['DESPACHO MONTO'] ?? 'K';
$colMontoAbono = $colMap['ABONO MONTO ($)'] ?? $colMap['ABONO MONTO'] ?? 'L';
$colPorCancelar = $getCol('POR CANCELAR', 'M');
$colTasa = $getCol('TASA', 'N');
$colBanco = $getCol('BANCO', 'O');
$colRef = $getCol('REFERENCIA', 'P');
$colDivisa = $getCol('DIVISA', 'Q');
$colObra = $getCol('OBRA', 'R');
$colObs = $getCol('OBSERVACION', 'S');

echo "Cols mapped:\n";
echo "Fecha: $colFecha, Concepto: $colConcepto, Tipo: $colTipo, Cant: $colCantidad, Despacho: $colDespacho\n";

$count = 0;
$m3Concreto = 0;
$facturado = 0;
$lastRow = max(array_keys($rows));

for ($r = 8; $r <= $lastRow; $r++) {
    $row = $rows[$r] ?? [];
    $rawDate = $row[$colFecha] ?? null;
    if (!$rawDate) continue;
    
    $days = (int) floor((float) $rawDate);
    $dt = (new DateTimeImmutable('1899-12-30'))->modify('+' . $days . ' days');
    $dateStr = $dt->format('Y-m-d');
    
    if ($dateStr < '2026-05-11' || $dateStr > '2026-11-10') continue;
    
    $concepto = trim(preg_replace('/\s+/', ' ', strtoupper((string)($row[$colConcepto] ?? ''))));
    $tipo = trim(preg_replace('/\s+/', ' ', strtoupper((string)($row[$colTipo] ?? ''))));
    if ($concepto === 'DESCUENTO') continue;
    
    $cant = (float) str_replace(',', '.', str_replace(' ', '', (string)($row[$colCantidad] ?? 0)));
    $desp = (float) str_replace(',', '.', str_replace(' ', '', (string)($row[$colDespacho] ?? 0)));
    
    $esConcreto = ($concepto === 'CONCRETO') || (strpos($tipo, 'MORTERO') !== false) || (strpos($concepto, 'MORTERO') !== false);
    
    if ($esConcreto) {
        $count++;
        $m3Concreto += $cant;
        $facturado += $desp;
    }
}

echo "Total despachos de concreto: $count\n";
echo "Total m3 concreto: $m3Concreto\n";
echo "Total facturado concreto: $facturado\n";
