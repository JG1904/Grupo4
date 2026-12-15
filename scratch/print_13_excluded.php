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

echo "Las 13 filas excluidas que diferencian 448 de 435:\n";
$count = 0;
for ($r = 8; $r <= max(array_keys($rows)); $r++) {
    $row = $rows[$r] ?? [];
    $concepto = trim(strtoupper($row['F'] ?? ''));
    $tipo = trim(strtoupper($row['H'] ?? ''));
    $cant = (float) str_replace(',', '.', str_replace(' ', '', (string)($row['J'] ?? 0)));
    $obra = trim(strtoupper($row['S'] ?? ''));
    $cliente = trim($row['E'] ?? '');
    $mes = trim(strtoupper($row['C'] ?? ''));
    
    $isMortero = (strpos($tipo, 'MORTERO') !== false || strpos($tipo, '80TB') !== false);
    $isConc = ($concepto === 'CONCRETO') || $isMortero;
    if (!$isConc) continue;
    
    $rawDate = $row['B'] ?? null;
    $dateStr = '';
    if ($rawDate && is_numeric($rawDate)) {
        $days = (int) floor((float) $rawDate);
        $dt = (new DateTimeImmutable('1899-12-30'))->modify('+' . $days . ' days');
        $dateStr = $dt->format('Y-m-d');
    }
    
    if ($mes === 'NOVIEMBRE' && $dateStr > '2026-11-10' && $dateStr !== '') continue;
    
    $esIncobrable = strpos($obra, 'CUENTA INCOBRABLE') !== false;
    $esCruce = strpos($obra, 'CRUCE') !== false;
    $esCero = ($cant <= 0);
    
    if ($esIncobrable || $esCruce || $esCero) {
        $count++;
        $motivo = $esIncobrable ? 'CUENTA INCOBRABLE' : ($esCruce ? 'CRUCE' : 'CANTIDAD 0');
        echo "$count. Fila $r: Cliente='$cliente', Tipo='$tipo', Cant=$cant m3, Motivo=$motivo, Fecha=$dateStr ($mes)\n";
    }
}
echo "\nTotal filas excluidas: $count\n";
