<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

// Latest import
$q = pg_query($conn, "SELECT max(id) as id FROM concreto_importacion");
$latestId = (int) pg_fetch_result($q, 0, 'id');
echo "Latest import id: $latestId\n";

$baseWhere = "importacion_id = $latestId AND fecha >= '2026-05-11' AND fecha <= '2026-11-10' AND upper(trim(concepto)) != 'DESCUENTO'";
$concreteCondition = "(upper(trim(concepto)) = 'CONCRETO' OR upper(trim(tipo_concreto)) LIKE '%MORTERO%' OR upper(trim(concepto)) LIKE '%MORTERO%')";

$q1 = pg_query($conn, "SELECT COALESCE(SUM(cantidad), 0) as m3, COALESCE(SUM(monto_despacho), 0) as facturado, COUNT(*) as despachos FROM concreto_movimiento WHERE $baseWhere AND $concreteCondition");
echo "Concreto en Import $latestId:\n";
print_r(pg_fetch_assoc($q1));

// Let's check all 4 imports individually
for ($i = 1; $i <= $latestId; $i++) {
    $qw = pg_query($conn, "SELECT COALESCE(SUM(cantidad), 0) as m3 FROM concreto_movimiento WHERE importacion_id = $i AND fecha >= '2026-05-11' AND fecha <= '2026-11-10' AND upper(trim(concepto)) != 'DESCUENTO' AND $concreteCondition");
    echo "Import $i m3: " . pg_fetch_result($qw, 0, 'm3') . "\n";
}
