<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

// Check latest import (id 4)
echo "=== IMPORT ID 4 (LATEST IN DB) ===\n";
$res = pg_query($conn, "
    SELECT 
        COUNT(*) as total_filas,
        SUM(CASE WHEN upper(trim(concepto)) = 'CONCRETO' OR upper(trim(tipo_concreto)) LIKE '%MORTERO%' THEN cantidad ELSE 0 END) as m3_concreto,
        SUM(cantidad) as m3_total,
        SUM(monto_despacho) as monto_total
    FROM concreto_movimiento 
    WHERE importacion_id = (SELECT max(id) FROM concreto_importacion)
      AND upper(trim(concepto)) != 'DESCUENTO'
      AND fecha >= '2026-05-11' AND fecha <= '2026-11-10'
");
echo json_encode(pg_fetch_assoc($res)) . "\n";

// Let's check month by month for import 4
echo "\n=== MES POR MES EN IMPORTACION 4 ===\n";
$resMes = pg_query($conn, "
    SELECT mes, mes_nombre, 
           COUNT(*) as filas,
           SUM(cantidad) as m3,
           SUM(monto_despacho) as monto
    FROM concreto_movimiento
    WHERE importacion_id = (SELECT max(id) FROM concreto_importacion)
      AND upper(trim(concepto)) = 'CONCRETO'
      AND upper(trim(concepto)) != 'DESCUENTO'
      AND fecha >= '2026-05-11' AND fecha <= '2026-11-10'
    GROUP BY mes, mes_nombre
    ORDER BY mes
");
while ($r = pg_fetch_assoc($resMes)) {
    echo json_encode($r) . "\n";
}
