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

$mayoAOctubre = 0;
$novHasta10 = 0;
$novDespues10 = 0;

for ($r = 8; $r <= max(array_keys($rows)); $r++) {
    $row = $rows[$r] ?? [];
    $concepto = trim(strtoupper($row['F'] ?? ''));
    $tipo = trim(strtoupper($row['H'] ?? ''));
    $cant = (float) str_replace(',', '.', str_replace(' ', '', (string)($row['J'] ?? 0)));
    $mes = trim(strtoupper($row['C'] ?? ''));
    
    $rawDate = $row['B'] ?? null;
    $dateStr = '';
    if ($rawDate) {
        $days = (int) floor((float) $rawDate);
        $dt = (new DateTimeImmutable('1899-12-30'))->modify('+' . $days . ' days');
        $dateStr = $dt->format('Y-m-d');
    }
    
    if ($concepto === 'CONCRETO' && $cant > 0) {
        if ($mes !== 'NOVIEMBRE') {
            $mayoAOctubre++;
        } else {
            if ($dateStr <= '2026-11-10' && $dateStr !== '') {
                $novHasta10++;
                echo "Noviembre fila $r: fecha=$dateStr, cant=$cant, tipo=$tipo\n";
            } else {
                $novDespues10++;
            }
        }
    }
}

echo "\nMayo a Octubre (cant > 0): $mayoAOctubre\n";
echo "Noviembre hasta 10-nov: $novHasta10\n";
echo "Total Mayo a 10-Noviembre: " . ($mayoAOctubre + $novHasta10) . "\n";
echo "Noviembre despues de 10-nov: $novDespues10\n";
