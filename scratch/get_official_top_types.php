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

// Map column letters to numbers
function col2num($col) {
    $n = 0;
    foreach (str_split($col) as $c) $n = $n * 26 + ord($c) - 64;
    return $n;
}
function num2col($n) {
    $s = '';
    while ($n > 0) {
        $n--;
        $s = chr(65 + ($n % 26)) . $s;
        $n = intdiv($n, 26);
    }
    return $s;
}

$tiposTotales = [];
$totalM3 = 0;

foreach ($sheet[5] as $col => $header) {
    if (trim($header) === 'M3') {
        $colNum = col2num($col);
        $puCol = num2col($colNum - 1);
        $rawTipo = trim($sheet[4][$puCol] ?? $sheet[4][$col] ?? '');
        $m3 = (float) ($sheet[6][$col] ?? 0);
        
        // Clean tipo name
        // e.g. "RCC250N ($200)" -> "RCC 250N", "RCC180N ok" -> "RCC 180N"
        $cleanTipo = preg_replace('/\s+/', ' ', $rawTipo);
        $cleanTipo = preg_replace('/\s*\(.*?\)/', '', $cleanTipo);
        $cleanTipo = preg_replace('/\s*(ok|corregido)/i', '', $cleanTipo);
        $cleanTipo = trim($cleanTipo);
        // Normalize spacing like RCC250N -> RCC 250N
        if (preg_match('/^RCC(\d+)([A-Z]+)$/', $cleanTipo, $matches)) {
            $cleanTipo = 'RCC ' . $matches[1] . $matches[2];
        }
        
        if (!isset($tiposTotales[$cleanTipo])) $tiposTotales[$cleanTipo] = 0;
        $tiposTotales[$cleanTipo] += $m3;
        $totalM3 += $m3;
    }
}

arsort($tiposTotales);
echo "Total M3 sumarizado de tipos: $totalM3\n";
echo "Top tipos en la hoja oficial:\n";
foreach ($tiposTotales as $t => $v) {
    $pct = $totalM3 > 0 ? ($v / $totalM3 * 100) : 0;
    echo "  $t: " . number_format($v, 2) . " m3 (" . number_format($pct, 2) . "%)\n";
}
