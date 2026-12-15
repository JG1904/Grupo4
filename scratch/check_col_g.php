<?php
$path = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795096090179_28502de1.xlsm';
require_once __DIR__ . '/../bd/concreto_importador.php';
require_once __DIR__ . '/../bd/conexion.php';

$conn = (new cone())->connect();
$imp = new concreto_importador($conn);
$ref = new ReflectionClass($imp);
$m = $ref->getMethod('leerHoja');
$m->setAccessible(true);
$rows = $m->invoke($imp, $path, 'MACRO');

$nonEmptyG = 0;
for ($r = 8; $r <= count($rows) + 8; $r++) {
    if (isset($rows[$r]['G']) && trim($rows[$r]['G']) !== '') {
        $nonEmptyG++;
        if ($nonEmptyG <= 5) {
            echo "Row $r Col G: " . $rows[$r]['G'] . "\n";
        }
    }
}
echo "Total non-empty G: $nonEmptyG\n";
