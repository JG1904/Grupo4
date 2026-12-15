<?php
// Check all uploaded macro files
$files = [
    'Original (DB imp 1)' => 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795096090179_28502de1.xlsm', // updated
];

require_once __DIR__ . '/../bd/conexion.php';
$conn = (new cone())->connect();

// Check in DB for each import how many CONCRETO rows there are:
for ($i = 1; $i <= 5; $i++) {
    $q = pg_query($conn, "SELECT count(*) as c, sum(cantidad) as m3 FROM concreto_movimiento WHERE importacion_id = $i AND upper(trim(concepto)) = 'CONCRETO'");
    $r = pg_fetch_assoc($q);
    echo "DB Import $i (concepto='CONCRETO'): count = {$r['c']}, m3 = {$r['m3']}\n";
    
    // With date filter May 11 to Nov 10:
    $q2 = pg_query($conn, "SELECT count(*) as c, sum(cantidad) as m3 FROM concreto_movimiento WHERE importacion_id = $i AND upper(trim(concepto)) = 'CONCRETO' AND fecha >= '2026-05-11' AND fecha <= '2026-11-10'");
    $r2 = pg_fetch_assoc($q2);
    echo "  -> con filtro fecha (11-may a 10-nov): count = {$r2['c']}, m3 = {$r2['m3']}\n";
}
