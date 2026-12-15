<?php
require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

$concretoStats = pg_fetch_assoc(pg_query($conn, '
    SELECT 
        COUNT(*) as total_movimientos,
        COALESCE(SUM(cantidad), 0) as volumen_total,
        COALESCE(SUM(monto_despacho), 0) as facturado_total,
        COALESCE(SUM(monto_abono), 0) as abonado_total,
        COALESCE(SUM(por_cancelar), 0) as saldo_pendiente
    FROM concreto_movimiento
'));

$agregadosStats = pg_fetch_assoc(pg_query($conn, '
    SELECT 
        COUNT(*) as total_movimientos,
        COALESCE(SUM(cantidad), 0) as volumen_total,
        COALESCE(SUM(monto_despacho), 0) as facturado_total,
        COALESCE(SUM(monto_abono), 0) as abonado_total,
        COALESCE(SUM(por_cancelar), 0) as saldo_pendiente
    FROM agregados_movimiento
'));

echo "Concreto: " . json_encode($concretoStats) . "\n";
echo "Agregados: " . json_encode($agregadosStats) . "\n";
