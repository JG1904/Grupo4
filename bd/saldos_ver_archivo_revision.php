<?php
require_once __DIR__ . '/sesion.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
if (!isset($usuario['rol_id']) || (int) $usuario['rol_id'] !== 1) {
    http_response_code(403);
    exit('Solo administradores pueden ver este archivo.');
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Método no permitido.');
}

$revision = isset($_SESSION['saldos_archivo_revision']) && is_array($_SESSION['saldos_archivo_revision'])
    ? $_SESSION['saldos_archivo_revision']
    : null;
$idRevision = isset($_GET['revision']) && is_string($_GET['revision']) ? $_GET['revision'] : '';
if ($revision === null || !isset($revision['id'], $revision['archivo'], $revision['extension'])
    || !is_string($revision['id']) || !is_string($revision['archivo']) || !is_string($revision['extension'])
    || !hash_equals($revision['id'], $idRevision)
    || !preg_match('/^[a-f0-9]{32}\.(pdf|xls|xlsx)$/i', $revision['archivo'])
    || !in_array(strtolower($revision['extension']), array('pdf', 'xls', 'xlsx'), true)) {
    http_response_code(404);
    exit('La vista previa del archivo venció o no existe.');
}

$rutaArchivo = __DIR__ . '/../storage/private/saldos_semestre_i_2027/uploads_genericos/' . $revision['archivo'];
if (!is_file($rutaArchivo) || !is_readable($rutaArchivo)) {
    http_response_code(404);
    exit('No se encontró el archivo privado.');
}
$extension = strtolower($revision['extension']);
$tiposMime = array(
    'pdf' => 'application/pdf',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
);
header('Content-Type: ' . $tiposMime[$extension]);
header('Content-Length: ' . (string) filesize($rutaArchivo));
header('Content-Disposition: ' . ($extension === 'pdf' ? 'inline' : 'attachment') . '; filename="estado-cuenta.' . $extension . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($rutaArchivo);
exit;
