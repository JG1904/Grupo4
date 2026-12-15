<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

$latestId = 4;
// Check all concepts in import 4
$res = pg_query($conn, "
    SELECT concepto, count(*) as count, sum(cantidad) as m3, sum(monto_despacho) as monto
    FROM concreto_movimiento
    WHERE importacion_id = $latestId
    GROUP BY concepto
    ORDER BY count DESC
");
echo "=== CONCEPTOS EN IMPORT 4 ===\n";
while ($r = pg_fetch_assoc($res)) {
    echo json_encode($r) . "\n";
}

// Check dates outside semester
$resDate = pg_query($conn, "
    SELECT min(fecha) as min_f, max(fecha) as max_f,
           sum(case when fecha < '2026-05-11' then cantidad else 0 end) as m3_antes,
           sum(case when fecha > '2026-11-10' then cantidad else 0 end) as m3_despues
    FROM concreto_movimiento
    WHERE importacion_id = $latestId AND concepto = 'CONCRETO'
");
echo "\n=== FECHAS FUERA DEL RANGO EN IMPORT 4 ===\n";
echo json_encode(pg_fetch_assoc($resDate)) . "\n";
