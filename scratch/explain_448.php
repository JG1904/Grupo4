<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

$importId = 5;
$fechaInicio = '2026-05-11';
$fechaFin    = '2026-11-10';
$baseWhere = "importacion_id = $importId AND upper(trim(concepto)) != 'DESCUENTO' AND ((fecha >= '$fechaInicio' AND fecha <= '$fechaFin') OR (mes >= 5 AND mes <= 11 AND (fecha <= '$fechaFin' OR fecha IS NULL)))";
$condConcreto = "(upper(trim(concepto)) = 'CONCRETO' OR upper(trim(tipo_concreto)) LIKE '%MORTERO%' OR upper(trim(concepto)) LIKE '%MORTERO%')";

// 1. Total filas de concreto
$q1 = pg_query($conn, "SELECT COUNT(*) as total_filas, COUNT(DISTINCT boleta) as boletas_unicas FROM concreto_movimiento WHERE $baseWhere AND $condConcreto");
$r1 = pg_fetch_assoc($q1);
echo "En base de datos (Lote 5):\n";
echo "  Filas de concreto: " . $r1['total_filas'] . "\n";
echo "  Boletas únicas de concreto: " . $r1['boletas_unicas'] . "\n";

// 2. Desglose mes a mes
echo "\nDesglose mes a mes (filas vs boletas únicas):\n";
$q2 = pg_query($conn, "
    SELECT mes, mes_nombre, 
           COUNT(*) as filas, 
           COUNT(DISTINCT boleta) as boletas_unicas,
           SUM(cantidad) as m3
    FROM concreto_movimiento 
    WHERE $baseWhere AND $condConcreto 
    GROUP BY mes, mes_nombre 
    ORDER BY mes
");
while ($r = pg_fetch_assoc($q2)) {
    echo "  Mes {$r['mes']} ({$r['mes_nombre']}): {$r['filas']} filas, {$r['boletas_unicas']} boletas únicas, {$r['m3']} m3\n";
}

// 3. Revisar en el archivo Excel directamente
$path = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795096090179_28502de1.xlsm';
require_once __DIR__ . '/../bd/concreto_importador.php';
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

$boletasExcel = [];
$filasConcretoExcel = 0;
$colBoleta = $colMap['NUMERO DE BOLETA'];
$colConcepto = $colMap['CONCEPTO'];
$colTipo = $colMap['TIPO'];
$colFecha = $colMap['FECHA'];

for ($r = 8; $r <= max(array_keys($rows)); $r++) {
    $row = $rows[$r] ?? [];
    $concepto = trim(preg_replace('/\s+/', ' ', strtoupper((string)($row[$colConcepto] ?? ''))));
    $tipo = trim(preg_replace('/\s+/', ' ', strtoupper((string)($row[$colTipo] ?? ''))));
    if ($concepto === 'DESCUENTO') continue;
    
    $rawDate = $row[$colFecha] ?? null;
    $dateStr = '';
    if ($rawDate) {
        $days = (int) floor((float) $rawDate);
        $dt = (new DateTimeImmutable('1899-12-30'))->modify('+' . $days . ' days');
        $dateStr = $dt->format('Y-m-d');
    }
    
    // Noviembre 10 cutoff
    if ($dateStr > '2026-11-10' && $dateStr <= '2026-12-31') continue;
    
    $esConcreto = ($concepto === 'CONCRETO') || (strpos($tipo, 'MORTERO') !== false) || (strpos($concepto, 'MORTERO') !== false);
    if ($esConcreto) {
        $filasConcretoExcel++;
        $bol = trim((string)($row[$colBoleta] ?? ''));
        if ($bol !== '') $boletasExcel[$bol] = ($boletasExcel[$bol] ?? 0) + 1;
    }
}

echo "\nEn el archivo Excel directo (MACRO actualizada hasta 10-nov):\n";
echo "  Filas de concreto: $filasConcretoExcel\n";
echo "  Boletas distintas: " . count($boletasExcel) . "\n";
