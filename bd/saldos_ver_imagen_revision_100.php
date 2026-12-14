<?php
require_once __DIR__ . '/sesion.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
if (!isset($usuario['rol_id']) || (int) $usuario['rol_id'] !== 1) {
    http_response_code(403);
    exit('Solo administradores pueden ver esta imagen.');
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Método no permitido.');
}

$revision = isset($_SESSION['saldos_imagen_revision']) && is_array($_SESSION['saldos_imagen_revision'])
    ? $_SESSION['saldos_imagen_revision']
    : null;
$idRevision = isset($_GET['revision']) && is_string($_GET['revision']) ? $_GET['revision'] : '';
if ($revision === null || !isset($revision['id'], $revision['archivo']) || !is_string($revision['id'])
    || !is_string($revision['archivo']) || !hash_equals($revision['id'], $idRevision)
    || !preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png)$/i', $revision['archivo'])) {
    http_response_code(404);
    exit('La vista previa de la imagen venció o no existe.');
}

$rutaImagen = __DIR__ . '/../storage/private/saldos_semestre_i_2027/imagenes/' . $revision['archivo'];
if (!is_file($rutaImagen) || !is_readable($rutaImagen)) {
    http_response_code(404);
    exit('No se encontró la imagen privada.');
}
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($rutaImagen);
if (!in_array($mime, array('image/jpeg', 'image/png'), true)) {
    http_response_code(415);
    exit('El tipo de imagen no está permitido.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($rutaImagen));
header('Content-Disposition: inline; filename="captura-100-banco"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($rutaImagen);
exit;
