<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

// Ver qué valores únicos tiene la columna 'concepto' (donde suelen ir los descuentos)
$r = pg_query($conn, "SELECT DISTINCT concepto, count(*) as c FROM concreto_movimiento WHERE concepto IS NOT NULL GROUP BY concepto ORDER BY c DESC LIMIT 40");
echo "=== CONCEPTO ===\n";
while ($row = pg_fetch_assoc($r)) echo json_encode($row) . "\n";

// Ver 'tipo_concreto'
$r2 = pg_query($conn, "SELECT DISTINCT tipo_concreto, count(*) as c FROM concreto_movimiento WHERE tipo_concreto IS NOT NULL GROUP BY tipo_concreto ORDER BY c DESC LIMIT 40");
echo "\n=== TIPO_CONCRETO ===\n";
while ($row = pg_fetch_assoc($r2)) echo json_encode($row) . "\n";

// Ver 'observacion'
$r3 = pg_query($conn, "SELECT DISTINCT observacion, count(*) as c FROM concreto_movimiento WHERE observacion IS NOT NULL GROUP BY observacion ORDER BY c DESC LIMIT 20");
echo "\n=== OBSERVACION ===\n";
while ($row = pg_fetch_assoc($r3)) echo json_encode($row) . "\n";

// Ver 'clasificacion'
$r4 = pg_query($conn, "SELECT DISTINCT clasificacion, count(*) as c FROM concreto_movimiento GROUP BY clasificacion ORDER BY c DESC");
echo "\n=== CLASIFICACION ===\n";
while ($row = pg_fetch_assoc($r4)) echo json_encode($row) . "\n";

// Ver si hay algo con descuento en cualquier campo
$r5 = pg_query($conn, "SELECT fila_origen, concepto, tipo_concreto, obra, observacion, monto_despacho::text FROM concreto_movimiento WHERE lower(concepto) LIKE '%descuento%' OR lower(tipo_concreto) LIKE '%descuento%' OR lower(obra) LIKE '%descuento%' OR lower(observacion) LIKE '%descuento%' LIMIT 20");
echo "\n=== FILAS CON 'DESCUENTO' ===\n";
while ($row = pg_fetch_assoc($r5)) echo json_encode($row) . "\n";
