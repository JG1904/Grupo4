<?php
$path = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1794925102753_a5b81ea2.xlsx';
require_once __DIR__ . '/../bd/concreto_importador.php';
require_once __DIR__ . '/../bd/conexion.php';

$conn = (new cone())->connect();
$importador = new concreto_importador($conn);

// Try to import just the prices from the new file (dry run analysis)
try {
    $reflection = new ReflectionClass($importador);
    $leerPrecios = $reflection->getMethod('leerPrecios');
    $leerPrecios->setAccessible(true);
    $precios = $leerPrecios->invoke($importador, $path);
    
    echo "Total prices parsed: " . count($precios) . "\n\n";
    
    // Group by type
    $byType = array();
    $concretoTypes = array();
    foreach ($precios as $p) {
        $byType[$p['tipo']][] = $p;
        if ($p['tipo'] === 'concreto' && strpos($p['codigo'], 'COSTO|') !== 0) {
            $key = $p['anio'] . '-' . str_pad($p['mes'], 2, '0', STR_PAD_LEFT) . ' ' . $p['codigo'];
            $concretoTypes[$key] = $p['precio_unitario'];
        }
    }
    
    echo "=== BY TYPE ===\n";
    foreach ($byType as $type => $items) {
        echo "  $type: " . count($items) . " entries\n";
    }
    
    echo "\n=== CONCRETE TYPES WITH PRICES ===\n";
    ksort($concretoTypes);
    foreach ($concretoTypes as $key => $price) {
        echo "  $key => $$price\n";
    }
    
    // Show unique concrete type codes (normalized names)
    echo "\n=== UNIQUE CONCRETE TYPE CODES ===\n";
    $uniqueCodes = array();
    foreach ($precios as $p) {
        if ($p['tipo'] === 'concreto' && strpos($p['codigo'], 'COSTO|') !== 0) {
            $uniqueCodes[$p['codigo']] = true;
        }
    }
    ksort($uniqueCodes);
    foreach (array_keys($uniqueCodes) as $code) {
        echo "  $code\n";
    }
    
    // Show cost components found 
    echo "\n=== COST COMPONENT TYPES ===\n";
    $componentNames = array();
    foreach ($precios as $p) {
        if (strpos($p['codigo'], 'COSTO|') === 0) {
            $componentNames[$p['nombre']] = true;
        }
    }
    ksort($componentNames);
    foreach (array_keys($componentNames) as $name) {
        echo "  $name\n";
    }
    
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
