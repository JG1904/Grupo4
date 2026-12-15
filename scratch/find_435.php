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
    $clean = trim(preg_replace('/\s+/', ' ', strtoupper((string)$name)));
    if ($clean) $colMap[$clean] = $col;
}

$colFecha = $colMap['FECHA'];
$colConcepto = $colMap['CONCEPTO'];
$colTipo = $colMap['TIPO'];
$colCantidad = $colMap['CANTIDAD'] ?? $colMap['CANTIDAD '] ?? 'J';
$colMes = $colMap['MES'];

// Test 1: strictly CONCEPTO = 'CONCRETO' (within May 11 - Nov 10)
$c1 = 0; $m3_1 = 0;
// Test 2: CONCEPTO = 'CONCRETO' by MES column (May..Oct + Nov <= 10)
$c2 = 0; $m3_2 = 0;
// Test 3: CONCEPTO = 'CONCRETO' (any date in 2026?)
$c3 = 0; $m3_3 = 0;
// Test 4: strictly CONCEPTO = 'CONCRETO' excluding any specific condition?
// Test 5: How many rows of CONCRETO in each month?
$byMonthStrict = [];
$byMonthAll = [];

for ($r = 8; $r <= max(array_keys($rows)); $r++) {
    $row = $rows[$r] ?? [];
    $concepto = trim(strtoupper($row[$colConcepto] ?? ''));
    $tipo = trim(strtoupper($row[$colTipo] ?? ''));
    $mes = trim(strtoupper($row[$colMes] ?? ''));
    $cant = (float) str_replace(',', '.', str_replace(' ', '', (string)($row[$colCantidad] ?? 0)));
    
    $rawDate = $row[$colFecha] ?? null;
    $dateStr = '';
    if ($rawDate) {
        $days = (int) floor((float) $rawDate);
        $dt = (new DateTimeImmutable('1899-12-30'))->modify('+' . $days . ' days');
        $dateStr = $dt->format('Y-m-d');
    }
    
    // Check if Noviembre > 10
    $isAfterNov10 = ($mes === 'NOVIEMBRE' && $dateStr > '2026-11-10');
    $isNovMortero = (strpos($tipo, 'MORTERO') !== false || strpos($tipo, '80TB') !== false);
    
    if ($concepto === 'CONCRETO' && !$isAfterNov10) {
        $c1++;
        $m3_1 += $cant;
        $byMonthStrict[$mes] = ($byMonthStrict[$mes] ?? 0) + 1;
    }
    
    $esConcretoPlusMortero = ($concepto === 'CONCRETO' || $isNovMortero);
    if ($esConcretoPlusMortero && !$isAfterNov10) {
        $c2++;
        $m3_2 += $cant;
        $byMonthAll[$mes] = ($byMonthAll[$mes] ?? 0) + 1;
    }
}

echo "Test 1: Concepto estrictamente 'CONCRETO' (sin mortero): Filas = $c1, M3 = $m3_1\n";
echo "Test 2: Concepto 'CONCRETO' + mortero: Filas = $c2, M3 = $m3_2\n";

echo "\nFilas por mes con solo concepto='CONCRETO':\n";
foreach ($byMonthStrict as $mes => $count) {
    echo "  $mes: $count filas\n";
}

echo "\nFilas por mes con CONCRETO + mortero:\n";
foreach ($byMonthAll as $mes => $count) {
    echo "  $mes: $count filas\n";
}
