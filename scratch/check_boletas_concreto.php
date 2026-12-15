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

$sampleRows = 0;
$withBoleta = 0;
$withoutBoleta = 0;

for ($r = 8; $r <= max(array_keys($rows)); $r++) {
    $row = $rows[$r] ?? [];
    $concepto = trim(strtoupper($row['F'] ?? ''));
    if ($concepto === 'CONCRETO') {
        $bol = trim($row['D'] ?? '');
        if ($bol !== '') {
            $withBoleta++;
        } else {
            $withoutBoleta++;
        }
        if ($sampleRows < 5) {
            echo "Row $r: Boleta='{$row['D']}', Cliente='{$row['E']}', Tipo='{$row['H']}', Cant='{$row['J']}'\n";
            $sampleRows++;
        }
    }
}

echo "\nFilas con concepto=CONCRETO:\n";
echo "  Con número de boleta: $withBoleta\n";
echo "  Sin número de boleta: $withoutBoleta\n";
echo "  Total: " . ($withBoleta + $withoutBoleta) . "\n";
