<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

// Test variations on Import 1 (the original file):
echo "=== VARIACIONES EN IMPORT 1 ===\n";

// V1: concepto = CONCRETO and clasificacion = 'normal'
$q = pg_query($conn, "SELECT count(*) as c, sum(cantidad) as m3 FROM concreto_movimiento WHERE importacion_id = 1 AND upper(trim(concepto)) = 'CONCRETO' AND clasificacion = 'normal'");
echo "1. Concepto=CONCRETO y clasificacion='normal': " . pg_fetch_result($q, 0, 'c') . " filas\n";

// V2: concepto = CONCRETO and cantidad > 0
$q = pg_query($conn, "SELECT count(*) as c, sum(cantidad) as m3 FROM concreto_movimiento WHERE importacion_id = 1 AND upper(trim(concepto)) = 'CONCRETO' AND cantidad > 0");
echo "2. Concepto=CONCRETO y cantidad > 0: " . pg_fetch_result($q, 0, 'c') . " filas\n";

// V3: concepto = CONCRETO and monto_despacho > 0
$q = pg_query($conn, "SELECT count(*) as c, sum(cantidad) as m3 FROM concreto_movimiento WHERE importacion_id = 1 AND upper(trim(concepto)) = 'CONCRETO' AND monto_despacho > 0");
echo "3. Concepto=CONCRETO y monto_despacho > 0: " . pg_fetch_result($q, 0, 'c') . " filas\n";

// V4: concepto = CONCRETO excluding cruces e incobrables
$q = pg_query($conn, "SELECT count(*) as c FROM concreto_movimiento WHERE importacion_id = 1 AND upper(trim(concepto)) = 'CONCRETO' AND clasificacion != 'incobrable'");
echo "4. Concepto=CONCRETO excluyendo incobrable: " . pg_fetch_result($q, 0, 'c') . " filas\n";

// V5: In Import 5 (updated macro):
echo "\n=== VARIACIONES EN IMPORT 5 (MACRO ACTUALIZADA) ===\n";
// How many rows have date between 11-May and 10-Nov:
$q = pg_query($conn, "SELECT count(*) as c, sum(cantidad) as m3 FROM concreto_movimiento WHERE importacion_id = 5 AND upper(trim(concepto)) = 'CONCRETO' AND fecha >= '2026-05-11' AND fecha <= '2026-11-10'");
echo "5. Import 5: fecha entre 11-may y 10-nov: " . pg_fetch_result($q, 0, 'c') . " filas\n";

// Exclude amount <= 0 or null
$q = pg_query($conn, "SELECT count(*) as c, sum(cantidad) as m3 FROM concreto_movimiento WHERE importacion_id = 5 AND upper(trim(concepto)) = 'CONCRETO' AND fecha >= '2026-05-11' AND fecha <= '2026-11-10' AND monto_despacho > 0");
echo "6. Import 5: fecha 11-may a 10-nov y monto > 0: " . pg_fetch_result($q, 0, 'c') . " filas\n";

// Check rows with zero or null in import 5
$q = pg_query($conn, "SELECT fila_origen, fecha, cliente, tipo_concreto, cantidad, monto_despacho, concepto FROM concreto_movimiento WHERE importacion_id = 5 AND upper(trim(concepto)) = 'CONCRETO' AND (cantidad = 0 OR cantidad IS NULL OR monto_despacho = 0 OR monto_despacho IS NULL)");
while ($r = pg_fetch_assoc($q)) {
    echo "Fila cero: " . json_encode($r) . "\n";
}

// In Excel MACRO directly: how many rows in Excel when filtered by CONCEPTO=CONCRETO?
$path = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795096090179_28502de1.xlsm';
require_once __DIR__ . '/../bd/concreto_importador.php';
$imp = new concreto_importador($conn);
$ref = new ReflectionClass($imp);
$m = $ref->getMethod('leerHoja');
$m->setAccessible(true);
$rows = $m->invoke($imp, $path, 'MACRO');

$exact435Check = [];
for ($r = 8; $r <= max(array_keys($rows)); $r++) {
    $row = $rows[$r] ?? [];
    $concepto = trim(strtoupper($row['F'] ?? ''));
    $mes = trim(strtoupper($row['C'] ?? ''));
    $tipo = trim(strtoupper($row['H'] ?? ''));
    $cant = (float) str_replace(',', '.', str_replace(' ', '', (string)($row['J'] ?? 0)));
    $desp = (float) str_replace(',', '.', str_replace(' ', '', (string)($row['L'] ?? 0)));
    
    // Check various filters
    if ($concepto === 'CONCRETO') {
        $exact435Check['total_concreto'] = ($exact435Check['total_concreto'] ?? 0) + 1;
        if ($mes !== 'NOVIEMBRE') {
            $exact435Check['sin_noviembre'] = ($exact435Check['sin_noviembre'] ?? 0) + 1;
        }
        if ($cant > 0) {
            $exact435Check['cant_gt_0'] = ($exact435Check['cant_gt_0'] ?? 0) + 1;
        }
    }
}
echo "\nExcel directo checks:\n";
print_r($exact435Check);
