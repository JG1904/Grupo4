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
foreach ($rows[7] as $colLetter => $cellVal) {
    $norm = trim(preg_replace('/\s+/', ' ', strtoupper((string)$cellVal)));
    if ($norm !== '') $colMap[$norm] = $colLetter;
}

$colFecha = $colMap['FECHA'];
$colConcepto = $colMap['CONCEPTO'];
$colTipo = $colMap['TIPO'];
$colCantidad = $colMap['CANTIDAD'] ?? $colMap['CANTIDAD '] ?? 'J';
$colMes = $colMap['MES'];

// Difference between 2429.20 and 2412.90 is 16.30 m3!
// Let's check which concrete rows were excluded by the date filter!
for ($r = 8; $r <= max(array_keys($rows)); $r++) {
    $row = $rows[$r] ?? [];
    $concepto = trim(preg_replace('/\s+/', ' ', strtoupper((string)($row[$colConcepto] ?? ''))));
    $tipo = trim(preg_replace('/\s+/', ' ', strtoupper((string)($row[$colTipo] ?? ''))));
    $cant = (float) str_replace(',', '.', str_replace(' ', '', (string)($row[$colCantidad] ?? 0)));
    $mes = strtoupper(trim($row[$colMes] ?? ''));
    
    $rawDate = $row[$colFecha] ?? null;
    $dateStr = '';
    if ($rawDate) {
        $days = (int) floor((float) $rawDate);
        $dt = (new DateTimeImmutable('1899-12-30'))->modify('+' . $days . ' days');
        $dateStr = $dt->format('Y-m-d');
    }
    
    $esConcreto = ($concepto === 'CONCRETO') || (strpos($tipo, 'MORTERO') !== false) || (strpos($concepto, 'MORTERO') !== false);
    if (!$esConcreto) continue;
    
    // Check if excluded by date
    if ($dateStr < '2026-05-11' || $dateStr > '2026-11-10') {
        echo "Excluida fila $r: Fecha=$dateStr ($rawDate), Mes=$mes, Cant=$cant, Tipo=$tipo, Concepto=$concepto\n";
    }
}
