<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

// Let's test on import 4:
$importId = 4;

// If we filter by mes IN ('Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre') or mes 5..11
// AND for Noviembre up to Nov 10?
// Let's see what rows are in import 4:
$res = pg_query($conn, "
    SELECT mes, mes_nombre, 
           SUM(CASE WHEN upper(trim(concepto)) = 'CONCRETO' OR upper(trim(tipo_concreto)) LIKE '%MORTERO%' THEN cantidad ELSE 0 END) as m3_concreto,
           SUM(cantidad) as m3_total
    FROM concreto_movimiento
    WHERE importacion_id = $importId
      AND upper(trim(concepto)) != 'DESCUENTO'
    GROUP BY mes, mes_nombre
    ORDER BY mes
");
while ($r = pg_fetch_assoc($res)) {
    echo json_encode($r) . "\n";
}
