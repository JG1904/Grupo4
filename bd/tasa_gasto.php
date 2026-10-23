<?php

require_once __DIR__ . '/tasa_historica.php';
include_once "../bd/sesion.php"; // O incluye tu archivo de sesión

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

session_start();

// Validar según la variable real de sesión de tu sistema (ej. si usas 'usuario' o validas con la clase sesion)
if (!isset($_SESSION['user']) && !isset($_SESSION['usuario'])) {
  http_response_code(401);
  echo json_encode(array('error' => 'unauthorized'));
  exit();
}

$fecha = isset($_GET['fecha']) && is_string($_GET['fecha']) ? trim($_GET['fecha']) : '';
$resultado = consultar_tasa_bcv_historica($fecha);

if (!$resultado['ok']) {
  $codigo = $resultado['error'] === 'invalid_date' ? 400 : 502;
  http_response_code($codigo);
  echo json_encode(array('error' => $resultado['error']));
  exit();
}

echo json_encode(array('tasa' => $resultado['tasa']));