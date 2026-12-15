<?php
$f = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795095691270_1bc693ad.xlsx';
require_once __DIR__ . '/../bd/concreto_importador.php';
require_once __DIR__ . '/../bd/conexion.php';

$conn = (new cone())->connect();
$imp = new concreto_importador($conn);
$ref = new ReflectionClass($imp);
$m = $ref->getMethod('leerHoja');
$m->setAccessible(true);

$zip = new ZipArchive();
$zip->open($f);
$wb = $zip->getFromName('xl/workbook.xml');
$doc = new DOMDocument();
$doc->loadXML($wb);
echo "Hojas en media_1795095691270_1bc693ad.xlsx:\n";
foreach ($doc->getElementsByTagNameNS('http://schemas.openxmlformats.org/spreadsheetml/2006/main', 'sheet') as $s) {
    echo "  - " . $s->getAttribute('name') . "\n";
}
$zip->close();

$sheet = $m->invoke($imp, $f, 'RESUMEN CONCRETO MA11-NOV10');
for ($r = 50; $r <= 65; $r++) {
    if (isset($sheet[$r])) {
        $nonEmpty = array_filter($sheet[$r], function($v) { return trim((string)$v) !== ''; });
        if ($nonEmpty) echo "Row $r: " . json_encode($nonEmpty) . "\n";
    }
}
