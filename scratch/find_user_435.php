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

$matches435 = [];

for ($novDay = 1; $novDay <= 15; $novDay++) {
    foreach ([false, true] as $noInc) {
        foreach ([false, true] as $noCruce) {
            foreach ([false, true] as $cantPos) {
                foreach ([false, true] as $withMortero) {
                    $cnt = 0;
                    $sumM3 = 0;
                    for ($r = 8; $r <= max(array_keys($rows)); $r++) {
                        $row = $rows[$r] ?? [];
                        $concepto = trim(strtoupper($row['F'] ?? ''));
                        $tipo = trim(strtoupper($row['H'] ?? ''));
                        $cant = (float) str_replace(',', '.', str_replace(' ', '', (string)($row['J'] ?? 0)));
                        $obra = trim(strtoupper($row['S'] ?? ''));
                        $mes = trim(strtoupper($row['C'] ?? ''));
                        
                        $isMortero = (strpos($tipo, 'MORTERO') !== false || strpos($tipo, '80TB') !== false);
                        $isConc = ($concepto === 'CONCRETO') || ($withMortero && $isMortero);
                        if (!$isConc) continue;
                        
                        if ($cantPos && $cant <= 0) continue;
                        if ($noInc && strpos($obra, 'CUENTA INCOBRABLE') !== false) continue;
                        if ($noCruce && strpos($obra, 'CRUCE') !== false) continue;
                        
                        $rawDate = $row['B'] ?? null;
                        $dateStr = '';
                        if ($rawDate && is_numeric($rawDate)) {
                            $days = (int) floor((float) $rawDate);
                            $dt = (new DateTimeImmutable('1899-12-30'))->modify('+' . $days . ' days');
                            $dateStr = $dt->format('Y-m-d');
                        }
                        
                        // nov cutoff
                        if ($mes === 'NOVIEMBRE') {
                            $limitStr = '2026-11-' . str_pad($novDay, 2, '0', STR_PAD_LEFT);
                            if ($dateStr > $limitStr && $dateStr !== '') continue;
                        }
                        
                        $cnt++;
                        $sumM3 += $cant;
                    }
                    if ($cnt === 435) {
                        $matches435[] = "MATCH: novDay=$novDay, noInc=" . ($noInc?'SI':'NO') . ", noCruce=" . ($noCruce?'SI':'NO') . ", cantPos=" . ($cantPos?'SI':'NO') . ", withMortero=" . ($withMortero?'SI':'NO') . " -> sumM3=" . $sumM3;
                    }
                }
            }
        }
    }
}

echo "Combinaciones que dan EXACTAMENTE 435 filas:\n";
foreach ($matches435 as $match) {
    echo "  $match\n";
}
if (empty($matches435)) {
    echo "No hubo combinación exacta con corte de noviembre. Probando otros criterios...\n";
}
