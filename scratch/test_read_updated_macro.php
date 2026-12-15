<?php
require_once 'bd/conexion.php';
require_once 'bd/concreto_importador.php';
$conn = (new cone())->connect();
$imp = new concreto_importador($conn);
$ref = new ReflectionClass($imp);
$m = $ref->getMethod('leerMovimientos');
$m->setAccessible(true);
$movs = $m->invoke($imp, 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1795096090179_28502de1.xlsm');
echo "Total leidos: " . count($movs) . "\n";
