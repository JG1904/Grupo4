<?php
$f = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795095691270_1bc693ad.xlsx';
require_once __DIR__ . '/../bd/concreto_importador.php';
require_once __DIR__ . '/../bd/conexion.php';

$conn = (new cone())->connect();
$imp = new concreto_importador($conn);
$ref = new ReflectionClass($imp);
$m = $ref->getMethod('leerHoja');
$m->setAccessible(true);
$sheet = $m->invoke($imp, $f, 'RESUMEN CONCRETO MA11-NOV10');

// Let's inspect Row 3 (Meses), Row 4 (Tipos), Row 5 (P.U / M3), Row 6 (valores M3)
echo "Row 3:\n";
foreach ($sheet[3] as $col => $v) if (trim($v)) echo "  $col: $v\n";

// Let's sum Row 6 (M3) per month:
// In row 5, where it says M3:
$byMonth = [];
$currMonth = '';
$maxColNum = 0;
foreach ($sheet[5] as $col => $val) {
    if (isset($sheet[3][$col]) && trim($sheet[3][$col])) {
        $currMonth = trim($sheet[3][$col]);
    }
    if (trim($val) === 'M3') {
        $m3 = (float) ($sheet[6][$col] ?? 0);
        $tipo = $sheet[4][self_col_prev($col)] ?? $sheet[4][$col] ?? '';
        if (!isset($byMonth[$currMonth])) $byMonth[$currMonth] = ['total' => 0, 'tipos' => []];
        $byMonth[$currMonth]['total'] += $m3;
        $byMonth[$currMonth]['tipos'][$tipo] = ($byMonth[$currMonth]['tipos'][$tipo] ?? 0) + $m3;
    }
}

function self_col_prev($col) {
    // If col is B, prev is A. If col is C, prev is B
    // In our sheet: col of P.U is previous col of M3!
    $num = 0;
    foreach (str_split($col) as $c) $num = $num * 26 + ord($c) - 64;
    $num--;
    $name = '';
    while ($num > 0) {
        $num--;
        $name = chr(65 + ($num % 26)) . $name;
        $num = intdiv($num, 26);
    }
    return $name;
}

echo "\nSuma de M3 de la fila 6 por mes:\n";
foreach ($byMonth as $mes => $data) {
    echo "  $mes: {$data['total']} m3\n";
}
