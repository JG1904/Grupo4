<?php
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/saldos_semestre_i_2027.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
if (!isset($usuario['rol_id']) || (int) $usuario['rol_id'] !== 1) {
    http_response_code(403);
    exit('Solo administradores pueden confirmar movimientos.');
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

$revision = isset($_SESSION['saldos_imagen_revision']) && is_array($_SESSION['saldos_imagen_revision'])
    ? $_SESSION['saldos_imagen_revision']
    : null;
$idRevision = isset($_POST['revision']) && is_string($_POST['revision']) ? $_POST['revision'] : '';
if ($revision === null || !isset($revision['id']) || !is_string($revision['id'])
    || !hash_equals($revision['id'], $idRevision)) {
    $_SESSION['saldos_estado_flash'] = array('tipo' => 'danger', 'mensaje' => 'La vista previa venció o ya fue procesada. Vuelve a cargar la imagen.');
    header('Location: ' . $volver);
    exit;
}

$directorio = __DIR__ . '/../storage/private/saldos_semestre_i_2027';
$directorioImagenes = $directorio . DIRECTORY_SEPARATOR . 'imagenes';
$rutaImagen = isset($revision['archivo']) && is_string($revision['archivo'])
    && preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png)$/i', $revision['archivo'])
    ? $directorioImagenes . DIRECTORY_SEPARATOR . $revision['archivo']
    : '';

if (isset($_POST['accion']) && $_POST['accion'] === 'cancelar') {
    if ($rutaImagen !== '' && is_file($rutaImagen)) {
        unlink($rutaImagen);
    }
    unset($_SESSION['saldos_imagen_revision']);
    $_SESSION['saldos_estado_flash'] = array('tipo' => 'info', 'mensaje' => 'Se descartó la vista previa; no se incorporó ningún movimiento.');
    header('Location: ' . $volver);
    exit;
}

try {
    $cuenta = isset($revision['cuenta']) ? $revision['cuenta'] : '';
    if (!in_array($cuenta, array('100% TAR', '100% TRANSFERENCIA'), true)
        || $rutaImagen === '' || !is_file($rutaImagen)) {
        throw new RuntimeException('No se encontró la imagen privada de la vista previa.');
    }
    $filas = isset($_POST['movimientos']) && is_array($_POST['movimientos']) ? $_POST['movimientos'] : array();
    if (count($filas) > 500) {
        throw new RuntimeException('La vista previa supera el límite de 500 movimientos.');
    }

    $movimientos = array();
    foreach ($filas as $fila) {
        if (!is_array($fila) || !isset($fila['incluir']) || $fila['incluir'] !== '1') {
            continue;
        }
        $fecha = isset($fila['fecha']) && is_string($fila['fecha']) ? trim($fila['fecha']) : '';
        $fechaObjeto = DateTime::createFromFormat('!Y-m-d', $fecha);
        if (!$fechaObjeto instanceof DateTime || $fechaObjeto->format('Y-m-d') !== $fecha
            || $fecha > date('Y-m-d')) {
            throw new RuntimeException('Hay una fecha inválida o futura. Corrígela antes de confirmar.');
        }

        $montoTexto = isset($fila['monto']) && is_string($fila['monto']) ? trim($fila['monto']) : '';
        if (!preg_match('/^-?\d+(?:\.\d{1,2})?$/', $montoTexto) || !is_numeric($montoTexto)) {
            throw new RuntimeException('Cada movimiento seleccionado debe tener un importe numérico con hasta dos decimales.');
        }
        $monto = round((float) $montoTexto, 2);
        if (abs($monto) < 0.005 || abs($monto) > 1000000000000) {
            throw new RuntimeException('Cada movimiento seleccionado debe tener un importe distinto de cero y válido.');
        }

        $saldoTexto = isset($fila['saldo']) && is_string($fila['saldo']) ? trim($fila['saldo']) : '';
        if ($saldoTexto !== '' && (!preg_match('/^\d+(?:\.\d{1,2})?$/', $saldoTexto) || !is_numeric($saldoTexto))) {
            throw new RuntimeException('Los saldos deben ser numéricos, positivos y tener hasta dos decimales.');
        }
        $saldo = $saldoTexto === '' ? null : round((float) $saldoTexto, 2);
        if ($saldo !== null && $saldo > 1000000000000) {
            throw new RuntimeException('Hay un saldo fuera del rango permitido.');
        }

        $referencia = isset($fila['referencia']) && is_string($fila['referencia'])
            ? trim(mb_substr($fila['referencia'], 0, 120, 'UTF-8'))
            : '';
        $descripcion = isset($fila['descripcion']) && is_string($fila['descripcion'])
            ? trim(mb_substr($fila['descripcion'], 0, 240, 'UTF-8'))
            : '';
        $movimiento = saldos_semestre_i_movimiento($fecha, $monto, $saldo, null, array(
            'referencia' => $referencia,
            'descripcion' => $descripcion,
            'tipo' => $monto > 0 ? 'Crédito' : 'Débito',
        ));
        if ($movimiento === null) {
            throw new RuntimeException('No se pudo validar uno de los movimientos seleccionados.');
        }
        $movimientos[] = array(
            'fecha' => $movimiento['fecha'],
            'referencia' => $movimiento['referencia'],
            'descripcion' => $movimiento['descripcion'],
            'monto' => $movimiento['monto'],
            'saldo' => $movimiento['saldo'],
            'tipo' => $movimiento['tipo'],
        );
    }
    if (count($movimientos) === 0) {
        throw new RuntimeException('Selecciona al menos un movimiento válido para confirmar.');
    }

    $rutaManifest = $directorio . DIRECTORY_SEPARATOR . 'movimientos_imagenes.json';
    $rutaBloqueo = $rutaManifest . '.lock';
    $manejador = fopen($rutaBloqueo, 'c');
    if ($manejador === false) {
        throw new RuntimeException('No se pudo bloquear el registro privado de movimientos por imagen.');
    }
    $rutaTemporal = null;
    try {
        if (!flock($manejador, LOCK_EX)) {
            throw new RuntimeException('No se pudo bloquear el registro de movimientos para actualizarlo.');
        }
        $contenido = is_file($rutaManifest) ? file_get_contents($rutaManifest) : '';
        $manifest = $contenido === false || trim($contenido) === '' ? array() : json_decode($contenido, true);
        if (!is_array($manifest)) {
            throw new RuntimeException('El registro de movimientos por imagen está dañado y no se modificó.');
        }
        $registroCuenta = isset($manifest[$cuenta]) ? $manifest[$cuenta] : array('imagenes' => array());
        if (!is_array($registroCuenta) || !isset($registroCuenta['imagenes']) || !is_array($registroCuenta['imagenes'])) {
            throw new RuntimeException('El registro previo de imágenes de ' . $cuenta . ' está dañado.');
        }
        $fechas = array_column($movimientos, 'fecha');
        $registroCuenta['imagenes'][] = array(
            'archivo' => $revision['archivo'],
            'nombre_original' => isset($revision['nombre_original']) ? $revision['nombre_original'] : 'Imagen 100% Banco',
            'desde' => min($fechas),
            'hasta' => max($fechas),
            'cargado_en' => date(DATE_ATOM),
            'movimientos' => $movimientos,
        );
        $manifest[$cuenta] = $registroCuenta;
        $json = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if ($json === false) {
            throw new RuntimeException('No se pudo serializar el registro privado de movimientos.');
        }
        $rutaTemporal = tempnam($directorio, 'imagenes_');
        if ($rutaTemporal === false || file_put_contents($rutaTemporal, $json, LOCK_EX) === false
            || !rename($rutaTemporal, $rutaManifest)) {
            throw new RuntimeException('No se pudo guardar el registro privado de movimientos.');
        }
    } finally {
        if (is_string($rutaTemporal) && is_file($rutaTemporal)) {
            unlink($rutaTemporal);
        }
        flock($manejador, LOCK_UN);
        fclose($manejador);
    }

    unset($_SESSION['saldos_imagen_revision']);
    $_SESSION['saldos_estado_flash'] = array(
        'tipo' => 'success',
        'mensaje' => count($movimientos) . ' movimientos de ' . $cuenta . ' confirmados. Las fechas fuera del período de la imagen se conservaron.',
    );
} catch (Throwable $excepcion) {
    error_log('Error al confirmar movimientos OCR de 100% Banco: ' . $excepcion->getMessage());
    $_SESSION['saldos_estado_flash'] = array('tipo' => 'danger', 'mensaje' => $excepcion->getMessage());
}

header('Location: ' . $volver);
exit;
