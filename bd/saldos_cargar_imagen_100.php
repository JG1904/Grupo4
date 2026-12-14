<?php
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/saldos_semestre_i_2027.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
if (!isset($usuario['rol_id']) || (int) $usuario['rol_id'] !== 1) {
    http_response_code(403);
    exit('Solo administradores pueden cargar imágenes de movimientos.');
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

$volver = '../views/saldos_semestre_i_2027.php';
$token = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
if (!isset($_SESSION['saldos_estado_csrf']) || !hash_equals($_SESSION['saldos_estado_csrf'], $token)) {
    $_SESSION['saldos_estado_flash'] = array('tipo' => 'danger', 'mensaje' => 'La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.');
    header('Location: ' . $volver);
    exit;
}

try {
    $cuenta = isset($_POST['cuenta']) && is_string($_POST['cuenta'])
        ? mb_strtoupper(trim($_POST['cuenta']), 'UTF-8')
        : '';
    if (!in_array($cuenta, array('100% TAR', '100% TRANSFERENCIA'), true)) {
        throw new RuntimeException('Selecciona una cuenta válida de 100% Banco.');
    }
    if (!isset($_FILES['imagen']) || !is_array($_FILES['imagen'])) {
        throw new RuntimeException('Selecciona una imagen del estado de cuenta.');
    }

    $archivo = $_FILES['imagen'];
    if (!isset($archivo['error']) || $archivo['error'] !== UPLOAD_ERR_OK || !isset($archivo['tmp_name'])
        || !is_string($archivo['tmp_name']) || !isset($archivo['name']) || !is_string($archivo['name'])
        || !is_uploaded_file($archivo['tmp_name'])) {
        throw new RuntimeException('La carga de la imagen no terminó correctamente.');
    }
    if (!isset($archivo['size']) || (int) $archivo['size'] <= 0 || (int) $archivo['size'] > 15 * 1024 * 1024) {
        throw new RuntimeException('La imagen debe pesar más de 0 y como máximo 15 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($archivo['tmp_name']);
    $mimeExtensiones = array('image/jpeg' => 'jpg', 'image/png' => 'png');
    if (!isset($mimeExtensiones[$mime])) {
        throw new RuntimeException('Solo se aceptan imágenes JPEG o PNG.');
    }
    $dimensiones = getimagesize($archivo['tmp_name']);
    if ($dimensiones === false || $dimensiones[0] <= 0 || $dimensiones[1] <= 0
        || $dimensiones[0] > 12000 || $dimensiones[1] > 12000
        || $dimensiones[0] * $dimensiones[1] > 40000000) {
        throw new RuntimeException('La imagen no es válida o supera el límite de resolución permitido.');
    }

    set_time_limit(90);
    $tsv = saldos_semestre_i_tesseract_tsv($archivo['tmp_name']);
    $movimientos = saldos_semestre_i_parsear_ocr_100($tsv);
    if (count($movimientos) > 500) {
        throw new RuntimeException('La imagen generó más de 500 filas. Sube páginas individuales del estado.');
    }

    $directorio = __DIR__ . '/../storage/private/saldos_semestre_i_2027';
    $directorioImagenes = $directorio . DIRECTORY_SEPARATOR . 'imagenes';
    if (!is_dir($directorioImagenes) && !mkdir($directorioImagenes, 0750, true) && !is_dir($directorioImagenes)) {
        throw new RuntimeException('No se pudo preparar el almacenamiento privado de imágenes.');
    }
    $nombreAlmacenado = bin2hex(random_bytes(16)) . '.' . $mimeExtensiones[$mime];
    $idRevision = bin2hex(random_bytes(16));
    $rutaImagen = $directorioImagenes . DIRECTORY_SEPARATOR . $nombreAlmacenado;
    if (!move_uploaded_file($archivo['tmp_name'], $rutaImagen)) {
        throw new RuntimeException('No se pudo guardar la imagen en el almacenamiento privado.');
    }

    $revisionAnterior = isset($_SESSION['saldos_imagen_revision']) && is_array($_SESSION['saldos_imagen_revision'])
        ? $_SESSION['saldos_imagen_revision']
        : null;
    $nombreOriginal = basename((string) $archivo['name']);
    $nombreOriginal = preg_replace('/[\x00-\x1F\x7F]/', '', $nombreOriginal);
    $nombreOriginal = mb_substr($nombreOriginal, 0, 180, 'UTF-8');
    $_SESSION['saldos_imagen_revision'] = array(
        'id' => $idRevision,
        'cuenta' => $cuenta,
        'archivo' => $nombreAlmacenado,
        'nombre_original' => $nombreOriginal,
        'creado_en' => time(),
        'movimientos' => $movimientos,
    );
    if ($revisionAnterior !== null && isset($revisionAnterior['archivo'])
        && is_string($revisionAnterior['archivo'])
        && preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png)$/i', $revisionAnterior['archivo'])) {
        $rutaAnterior = $directorioImagenes . DIRECTORY_SEPARATOR . $revisionAnterior['archivo'];
        if (is_file($rutaAnterior)) {
            unlink($rutaAnterior);
        }
    }

    $_SESSION['saldos_estado_flash'] = array(
        'tipo' => 'info',
        'mensaje' => 'El OCR detectó ' . count($movimientos) . ' filas de ' . $cuenta . '. Revísalas y confirma antes de incorporarlas a los saldos.',
    );
} catch (Throwable $excepcion) {
    error_log('Error al procesar imagen de 100% Banco: ' . $excepcion->getMessage());
    $_SESSION['saldos_estado_flash'] = array('tipo' => 'danger', 'mensaje' => $excepcion->getMessage());
}

header('Location: ' . $volver);
exit;
