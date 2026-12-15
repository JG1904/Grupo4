<?php
$macroPath = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795096090179_28502de1.xlsm';
$pricePath = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1794925102753_a5b81ea2.xlsx';

require_once __DIR__ . '/../bd/concreto_importador.php';
require_once __DIR__ . '/../bd/conexion.php';

$conn = (new cone())->connect();
$imp = new concreto_importador($conn);

try {
    echo "Intentando importar nuevo lote actualizado...\n";
    $res = $imp->importar($macroPath, 'MACRO_DE_CONCRETO_2026_II_ISAMAR.xlsm', $pricePath, 'PRECIOS_UNITARIOS_SEMESTRE_II.xlsx', 'admin');
    echo "IMPORTACION EXITOSA: " . json_encode($res) . "\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
