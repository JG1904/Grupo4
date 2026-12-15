<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

echo "=== RANGO DE FECHAS ===\n";
$r = pg_query($conn, "SELECT min(fecha) as desde, max(fecha) as hasta, count(*) as total FROM concreto_movimiento WHERE upper(trim(concepto)) != 'DESCUENTO'");
echo json_encode(pg_fetch_assoc($r)) . "\n";

echo "\n=== DATOS DEL SEMESTRE (11-MAY a 10-NOV 2026) ===\n";
$r = pg_query($conn, "SELECT count(*) as filas, 
  count(DISTINCT cliente) as clientes,
  count(DISTINCT tipo_concreto) as tipos_concreto,
  COALESCE(SUM(cantidad),0)::text as m3_total,
  COALESCE(SUM(monto_despacho),0)::text as facturado,
  COALESCE(SUM(monto_abono),0)::text as abonado,
  COALESCE(SUM(por_cancelar),0)::text as saldo
  FROM concreto_movimiento 
  WHERE upper(trim(concepto)) != 'DESCUENTO'
  AND fecha >= '2026-05-11' AND fecha <= '2026-11-10'");
echo json_encode(pg_fetch_assoc($r)) . "\n";

echo "\n=== CONCEPTOS EN SEMESTRE ===\n";
$r = pg_query($conn, "SELECT concepto, count(*) as c, COALESCE(SUM(cantidad),0)::text as m3, COALESCE(SUM(monto_despacho),0)::text as monto
  FROM concreto_movimiento 
  WHERE upper(trim(concepto)) != 'DESCUENTO'
  AND fecha >= '2026-05-11' AND fecha <= '2026-11-10'
  GROUP BY concepto ORDER BY c DESC");
while ($row = pg_fetch_assoc($r)) echo "  " . json_encode($row) . "\n";

echo "\n=== TOP TIPOS CONCRETO (solo concepto=CONCRETO) ===\n";
$r = pg_query($conn, "SELECT tipo_concreto, count(*) as despachos, COALESCE(SUM(cantidad),0)::text as m3, COALESCE(SUM(monto_despacho),0)::text as monto
  FROM concreto_movimiento 
  WHERE upper(trim(concepto)) = 'CONCRETO'
  AND fecha >= '2026-05-11' AND fecha <= '2026-11-10'
  GROUP BY tipo_concreto ORDER BY SUM(cantidad) DESC");
while ($row = pg_fetch_assoc($r)) echo "  " . json_encode($row) . "\n";

echo "\n=== TOP CLIENTES (por m3) ===\n";
$r = pg_query($conn, "SELECT cliente, count(*) as despachos, COALESCE(SUM(cantidad),0)::text as m3, COALESCE(SUM(monto_despacho),0)::text as monto
  FROM concreto_movimiento 
  WHERE upper(trim(concepto)) = 'CONCRETO'
  AND fecha >= '2026-05-11' AND fecha <= '2026-11-10'
  AND cliente IS NOT NULL
  GROUP BY cliente ORDER BY SUM(cantidad) DESC LIMIT 10");
while ($row = pg_fetch_assoc($r)) echo "  " . json_encode($row) . "\n";

echo "\n=== VOLUMEN POR MES ===\n";
$r = pg_query($conn, "SELECT mes_nombre, mes, COALESCE(SUM(cantidad),0)::text as m3, count(*) as despachos, COALESCE(SUM(monto_despacho),0)::text as monto
  FROM concreto_movimiento 
  WHERE upper(trim(concepto)) = 'CONCRETO'
  AND fecha >= '2026-05-11' AND fecha <= '2026-11-10'
  GROUP BY mes_nombre, mes ORDER BY mes");
while ($row = pg_fetch_assoc($r)) echo "  " . json_encode($row) . "\n";

echo "\n=== ESTADO DE COBRANZA POR MES ===\n";
$r = pg_query($conn, "SELECT mes_nombre, mes,
  COALESCE(SUM(monto_despacho),0)::text as facturado,
  COALESCE(SUM(monto_abono),0)::text as abonado,
  COALESCE(SUM(por_cancelar),0)::text as pendiente
  FROM concreto_movimiento 
  WHERE upper(trim(concepto)) != 'DESCUENTO'
  AND fecha >= '2026-05-11' AND fecha <= '2026-11-10'
  GROUP BY mes_nombre, mes ORDER BY mes");
while ($row = pg_fetch_assoc($r)) echo "  " . json_encode($row) . "\n";

echo "\n=== CLASIFICACION ===\n";
$r = pg_query($conn, "SELECT clasificacion, count(*) as c FROM concreto_movimiento 
  WHERE fecha >= '2026-05-11' AND fecha <= '2026-11-10' GROUP BY clasificacion");
while ($row = pg_fetch_assoc($r)) echo "  " . json_encode($row) . "\n";

echo "\n=== DIVISAS / TIPO PAGO ===\n";
$r = pg_query($conn, "SELECT divisa, count(*) as c FROM concreto_movimiento 
  WHERE fecha >= '2026-05-11' AND fecha <= '2026-11-10' AND divisa IS NOT NULL GROUP BY divisa");
while ($row = pg_fetch_assoc($r)) echo "  " . json_encode($row) . "\n";
