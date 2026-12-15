<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

$importId = 5;

// Let's check concrete volume
$q = pg_query($conn, "
    SELECT 
        COUNT(*) as total_movs,
        SUM(CASE WHEN upper(trim(concepto)) = 'CONCRETO' OR upper(trim(tipo_concreto)) LIKE '%MORTERO%' OR upper(trim(concepto)) LIKE '%MORTERO%' THEN cantidad ELSE 0 END) as m3_concreto,
        SUM(CASE WHEN upper(trim(concepto)) = 'CONCRETO' OR upper(trim(tipo_concreto)) LIKE '%MORTERO%' OR upper(trim(concepto)) LIKE '%MORTERO%' THEN monto_despacho ELSE 0 END) as facturado_concreto
    FROM concreto_movimiento
    WHERE importacion_id = $importId
      AND upper(trim(concepto)) != 'DESCUENTO'
      AND ((fecha >= '2026-05-11' AND fecha <= '2026-11-10') OR (mes >= 5 AND mes <= 11 AND (fecha <= '2026-11-10' OR fecha IS NULL)))
");
echo "Stats Import 5 (Semester):\n";
print_r(pg_fetch_assoc($q));

// Mes por mes
$qMes = pg_query($conn, "
    SELECT mes, mes_nombre,
           COUNT(*) as despachos,
           SUM(CASE WHEN upper(trim(concepto)) = 'CONCRETO' OR upper(trim(tipo_concreto)) LIKE '%MORTERO%' OR upper(trim(concepto)) LIKE '%MORTERO%' THEN cantidad ELSE 0 END) as m3,
           SUM(CASE WHEN upper(trim(concepto)) = 'CONCRETO' OR upper(trim(tipo_concreto)) LIKE '%MORTERO%' OR upper(trim(concepto)) LIKE '%MORTERO%' THEN monto_despacho ELSE 0 END) as facturado
    FROM concreto_movimiento
    WHERE importacion_id = $importId
      AND upper(trim(concepto)) != 'DESCUENTO'
      AND mes >= 5 AND mes <= 11
    GROUP BY mes, mes_nombre
    ORDER BY mes
");
echo "\nMes por mes:\n";
while ($r = pg_fetch_assoc($qMes)) {
    echo "  Mes {$r['mes']} ({$r['mes_nombre']}): {$r['m3']} m3 ({$r['despachos']} movs, \${$r['facturado']})\n";
}
