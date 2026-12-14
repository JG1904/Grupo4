<?php
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/saldos_semestre_i_2027.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
if (!isset($usuario['rol_id']) || (int) $usuario['rol_id'] !== 1) {
    http_response_code(403);
    exit('Solo administradores pueden cargar estados de cuenta.');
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

$archivoMovido = null;
try {
    $cuenta = isset($_POST['cuenta']) && is_string($_POST['cuenta'])
        ? mb_strtoupper(trim($_POST['cuenta']), 'UTF-8')
        : '';
    $configuracion = saldos_semestre_i_configuracion_cuenta($cuenta);
    if (!isset($_FILES['estado']) || !is_array($_FILES['estado'])) {
        throw new RuntimeException('Selecciona el archivo del estado de cuenta.');
    }

    $archivo = $_FILES['estado'];
    if (!isset($archivo['error']) || $archivo['error'] !== UPLOAD_ERR_OK || !isset($archivo['tmp_name'])
        || !is_string($archivo['tmp_name']) || !isset($archivo['name']) || !is_string($archivo['name'])
        || !is_uploaded_file($archivo['tmp_name'])) {
        throw new RuntimeException('La carga del archivo no terminó correctamente.');
    }
    if (!isset($archivo['size']) || (int) $archivo['size'] <= 0 || (int) $archivo['size'] > 15 * 1024 * 1024) {
        throw new RuntimeException('El archivo debe pesar más de 0 y como máximo 15 MB.');
    }

    $extension = strtolower(pathinfo((string) $archivo['name'], PATHINFO_EXTENSION));
    $extensionEsperada = $configuracion['formato'] === 'html'
        ? 'xls'
        : ($configuracion['formato'] === 'pdf' ? 'pdf' : 'xlsx');
    if ($extension !== $extensionEsperada) {
        throw new RuntimeException('Para esta cuenta solo se acepta el formato .' . $extensionEsperada . ' con la estructura del estado actual.');
    }

    if ($extension === 'pdf') {
        $firma = file_get_contents($archivo['tmp_name'], false, null, 0, 5);
        if ($firma !== '%PDF-') {
            throw new RuntimeException('El archivo no tiene una firma PDF válida.');
        }
    } elseif ($extension === 'xls') {
        $inicio = file_get_contents($archivo['tmp_name'], false, null, 0, 2048);
        if ($inicio === false || stripos($inicio, '<html') === false && stripos($inicio, '<table') === false) {
            throw new RuntimeException('El archivo .xls no tiene el formato de tabla HTML esperado para esta cuenta.');
        }
    } else {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('No está disponible la validación segura de archivos .xlsx en este servidor.');
        }
        $zip = new ZipArchive();
        $zipAbierto = $zip->open($archivo['tmp_name']);
        if ($zipAbierto !== true) {
            throw new RuntimeException('El archivo no es un libro .xlsx válido.');
        }
        $libroValido = $zip->locateName('[Content_Types].xml') !== false
            && $zip->locateName('xl/workbook.xml') !== false;
        if ($zip->numFiles > 2000 || $zip->locateName('xl/vbaProject.bin') !== false) {
            $libroValido = false;
        }
        $bytesDescomprimidos = 0;
        for ($indiceZip = 0; $libroValido && $indiceZip < $zip->numFiles; $indiceZip++) {
            $estadisticaZip = $zip->statIndex($indiceZip);
            if ($estadisticaZip === false || !isset($estadisticaZip['size'])) {
                $libroValido = false;
                break;
            }
            $bytesDescomprimidos += (int) $estadisticaZip['size'];
            if ($bytesDescomprimidos > 50 * 1024 * 1024) {
                $libroValido = false;
            }
        }
        $zip->close();
        if (!$libroValido) {
            throw new RuntimeException('El archivo .xlsx no es válido, contiene macros o supera el límite de tamaño descomprimido de 50 MB.');
        }
    }

    $saldoInicialEstado = null;
    $fechaSaldoInicialEstado = null;
    $movimientos = saldos_semestre_i_cargar_archivo_cuenta(
        dirname($archivo['tmp_name']),
        $cuenta,
        basename($archivo['tmp_name']),
        $saldoInicialEstado,
        $fechaSaldoInicialEstado
    );
    if (count($movimientos) === 0) {
        throw new RuntimeException('El archivo no contiene movimientos reconocibles con la estructura de esta cuenta.');
    }
    $fechas = array_column($movimientos, 'fecha');
    $fechaDesde = min($fechas);
    if ($fechaSaldoInicialEstado !== null && $fechaSaldoInicialEstado < $fechaDesde) {
        $fechaDesde = $fechaSaldoInicialEstado;
    }
    $fechaHasta = max($fechas);
    if ($fechaHasta > date('Y-m-d')) {
        throw new RuntimeException('El estado contiene movimientos con fechas futuras. Verifica el archivo antes de cargarlo.');
    }

    $directorio = __DIR__ . '/../storage/private/saldos_semestre_i_2027';
    $directorioSubidas = $directorio . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($directorioSubidas) && !mkdir($directorioSubidas, 0750, true) && !is_dir($directorioSubidas)) {
        throw new RuntimeException('No se pudo preparar el almacenamiento privado de estados.');
    }
    $nombreAlmacenado = bin2hex(random_bytes(16)) . '.' . $extension;
    $archivoMovido = $directorioSubidas . DIRECTORY_SEPARATOR . $nombreAlmacenado;
    if (!move_uploaded_file($archivo['tmp_name'], $archivoMovido)) {
        throw new RuntimeException('No se pudo guardar el archivo en el almacenamiento privado.');
    }

    $rutaManifest = $directorio . DIRECTORY_SEPARATOR . 'estados_cargados.json';
    $rutaBloqueo = $rutaManifest . '.lock';
    $manejador = fopen($rutaBloqueo, 'c');
    $rutaTemporal = null;
    if ($manejador === false) {
        throw new RuntimeException('No se pudo bloquear el registro privado de estados.');
    }
    try {
        if (!flock($manejador, LOCK_EX)) {
            throw new RuntimeException('No se pudo bloquear el registro de estados para actualizarlo.');
        }
        $contenidoManifest = is_file($rutaManifest) ? file_get_contents($rutaManifest) : '';
        $manifest = $contenidoManifest === false || trim($contenidoManifest) === '' ? array() : json_decode($contenidoManifest, true);
        if (!is_array($manifest)) {
            throw new RuntimeException('El registro de estados cargados está dañado y no se modificó.');
        }
        $nombreOriginal = basename((string) $archivo['name']);
        $nombreOriginal = preg_replace('/[\x00-\x1F\x7F]/', '', $nombreOriginal);
        $nombreOriginal = substr($nombreOriginal, 0, 180);
        $registroExistente = isset($manifest[$cuenta]) ? $manifest[$cuenta] : array();
        if (!is_array($registroExistente)) {
            throw new RuntimeException('El registro previo de esta cuenta está dañado y no se modificó.');
        }
        if (isset($registroExistente['estados']) && is_array($registroExistente['estados'])) {
            $estadosPrevios = $registroExistente['estados'];
        } elseif (isset($registroExistente['archivo'])) {
            $estadosPrevios = array($registroExistente);
        } else {
            $estadosPrevios = array();
        }
        $estadosPrevios[] = array(
            'archivo' => $nombreAlmacenado,
            'nombre_original' => $nombreOriginal,
            'desde' => $fechaDesde,
            'hasta' => $fechaHasta,
            'cargado_en' => date(DATE_ATOM),
            'saldo_inicial_estado' => $saldoInicialEstado,
            'fecha_saldo_inicial_estado' => $fechaSaldoInicialEstado,
        );
        $manifest[$cuenta] = array('estados' => $estadosPrevios);
        $json = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if ($json === false) {
            throw new RuntimeException('No se pudo serializar el registro de estados.');
        }
        $rutaTemporal = tempnam($directorio, 'estados_');
        if ($rutaTemporal === false || file_put_contents($rutaTemporal, $json, LOCK_EX) === false
            || !rename($rutaTemporal, $rutaManifest)) {
            throw new RuntimeException('No se pudo guardar el registro de estados.');
        }
    } finally {
        if (is_string($rutaTemporal) && is_file($rutaTemporal)) {
            unlink($rutaTemporal);
        }
        flock($manejador, LOCK_UN);
        fclose($manejador);
    }

    $_SESSION['saldos_estado_flash'] = array(
        'tipo' => 'success',
        'mensaje' => 'Estado de ' . $cuenta . ' cargado y validado (' . date('d/m/Y', strtotime($fechaDesde))
            . '–' . date('d/m/Y', strtotime($fechaHasta)) . '). Se conservaron las demás fechas cargadas; si hay días repetidos, prevalece este estado.',
    );
} catch (Throwable $excepcion) {
    if ($archivoMovido !== null && is_file($archivoMovido)) {
        unlink($archivoMovido);
    }
    error_log('Error al cargar estado bancario: ' . $excepcion->getMessage());
    $_SESSION['saldos_estado_flash'] = array('tipo' => 'danger', 'mensaje' => $excepcion->getMessage());
}

header('Location: ' . $volver);
exit;
