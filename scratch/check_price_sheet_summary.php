<?php
$pricePath = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1794925102753_a5b81ea2.xlsx';
require_once __DIR__ . '/../bd/concreto_importador.php';
require_once __DIR__ . '/../bd/conexion.php';

$conn = (new cone())->connect();
$imp = new concreto_importador($conn);
$ref = new ReflectionClass($imp);
$m = $ref->getMethod('leerHoja');
$m->setAccessible(true);
$sheet = $m->invoke($imp, $pricePath, 'RESUMEN CONCRETO MA11-NOV10');

echo "Row 47-56:\n";
for ($r = 45; $r <= 60; $r++) {
    if (isset($sheet[$r])) {
        $nonEmpty = array_filter($sheet[$r], function($v) { return trim((string)$v) !== ''; });
        if ($nonEmpty) echo "Row $r: " . json_encode($nonEmpty) . "\n";
    }
}
