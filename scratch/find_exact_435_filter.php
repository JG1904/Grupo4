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

// Check the old file too:
$oldPath = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795096090179_28502de1.xlsm'; // wait, what was the first file?

// Let's find all files in .user_uploaded:
$allFiles = glob('C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/*.xlsm');
foreach ($allFiles as $f) {
    echo "Testing file: " . basename($f) . "\n";
    $rData = $m->invoke($imp, $f, 'MACRO');
    if (!$rData) continue;
    
    // Check various filters
    $cConcrete = 0;
    $cConcreteCantGt0 = 0;
    $cMayOct = 0;
    $cStrictDate = 0;
    
    foreach ($rData as $idx => $row) {
        if ($idx < 8) continue;
        $concepto = trim(strtoupper($row['F'] ?? ''));
        $cant = (float) str_replace(',', '.', str_replace(' ', '', (string)($row['J'] ?? $row['I'] ?? 0)));
        $mes = trim(strtoupper($row['C'] ?? ''));
        
        $rawDate = $row['B'] ?? null;
        $dateStr = '';
        if ($rawDate && is_numeric($rawDate)) {
            $days = (int) floor((float) $rawDate);
            $dt = (new DateTimeImmutable('1899-12-30'))->modify('+' . $days . ' days');
            $dateStr = $dt->format('Y-m-d');
        }
        
        if ($concepto === 'CONCRETO') {
            $cConcrete++;
            if ($cant > 0) $cConcreteCantGt0++;
            if ($mes !== 'NOVIEMBRE') $cMayOct++;
            if ($dateStr >= '2026-05-11' && $dateStr <= '2026-11-10') $cStrictDate++;
        }
    }
    echo "  Total CONCRETO: $cConcrete\n";
    echo "  CONCRETO cant > 0: $cConcreteCantGt0\n";
    echo "  CONCRETO May-Oct: $cMayOct\n";
    echo "  CONCRETO 11 May - 10 Nov: $cStrictDate\n";
}
