<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../bd/reporte_global.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = false;

$portalUrl = 'acm_portal.php';
$inicioUrl = 'index_usuario.php';
$logoutUrl = 'logout_usuario.php';
$reporteGlobal = array(
    'desde' => '2026-11-11',
    'hasta' => date('Y-m-d'),
    'productos' => array()
);
$reporteGlobalError = '';
try {
    $connection = (new cone())->connect();
    $reporteGlobal = reporte_global_cargar($connection, date('Y-m-d'));
} catch (Throwable $error) {
    error_log('No se pudo generar el reporte global: ' . $error->getMessage());
    $reporteGlobalError = $error->getMessage();
}

require __DIR__ . '/../views/partials/reporte_global.php';
