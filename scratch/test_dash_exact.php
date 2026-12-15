<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

$importacionId = 5;
$fechaInicio = '2026-05-11';
$fechaFin    = '2026-11-10';

$baseWhere = "importacion_id = $importacionId AND upper(trim(concepto)) != 'DESCUENTO' AND ((fecha >= '$fechaInicio' AND fecha <= '$fechaFin') OR (mes >= 5 AND mes <= 11 AND (fecha <= '$fechaFin' OR fecha IS NULL)))";
$condConcreto = "(upper(trim(concepto)) = 'CONCRETO' OR upper(trim(tipo_concreto)) LIKE '%MORTERO%' OR upper(trim(concepto)) LIKE '%MORTERO%')";

$q = pg_query($conn, "SELECT COALESCE(SUM(cantidad), 0) as m3, COALESCE(SUM(monto_despacho), 0) as facturado, count(*) as despachos FROM concreto_movimiento WHERE $baseWhere AND $condConcreto");
$row = pg_fetch_assoc($q);
echo "Import 5 con filtro de lote y mortero:\n";
print_r($row);

// Mes por mes
$qMes = pg_query($conn, "SELECT mes, mes_nombre, SUM(cantidad) as m3, count(*) as c, SUM(monto_despacho) as monto FROM concreto_movimiento WHERE $baseWhere AND $condConcreto GROUP BY mes, mes_nombre ORDER BY mes");
while ($r = pg_fetch_assoc($qMes)) {
    echo "  Mes {$r['mes']} ({$r['mes_nombre']}): {$r['m3']} m3 ({$r['c']} despachos, \${$r['monto']})\n";
}
