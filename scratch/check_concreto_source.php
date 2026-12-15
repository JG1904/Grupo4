<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

echo "=== TABLA concreto_importacion ===\n";
$res = pg_query($conn, 'SELECT id, cargado_por, archivo_movimientos, archivo_precios, cantidad_registros, fecha_carga FROM concreto_importacion ORDER BY id');
while ($row = pg_fetch_assoc($res)) {
    echo json_encode($row) . "\n";
}

echo "\n=== CONTEO POR IMPORTACION_ID EN concreto_movimiento ===\n";
$res2 = pg_query($conn, 'SELECT importacion_id, count(*) as count, sum(cantidad) as total_m3 FROM concreto_movimiento GROUP BY importacion_id ORDER BY importacion_id');
while ($row = pg_fetch_assoc($res2)) {
    echo json_encode($row) . "\n";
}
