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
    $cuenta = isset($_POST['cuenta_generica']) && is_string($_POST['cuenta_generica'])
        ? saldos_semestre_i_normalizar_cuenta_archivo($_POST['cuenta_generica'])
        : '';
    if ($cuenta === '') {
        throw new RuntimeException('Escribe o selecciona una cuenta para el estado.');
    }
    if (!isset($_FILES['archivo_generico']) || !is_array($_FILES['archivo_generico'])) {
        throw new RuntimeException('Selecciona el archivo del estado de cuenta.');
    }

    $archivo = $_FILES['archivo_generico'];
    if (!isset($archivo['error']) || $archivo['error'] !== UPLOAD_ERR_OK || !isset($archivo['tmp_name'])
        || !is_string($archivo['tmp_name']) || !isset($archivo['name']) || !is_string($archivo['name'])
        || !is_uploaded_file($archivo['tmp_name'])) {
        throw new RuntimeException('La carga del archivo no terminó correctamente.');
    }
    if (!isset($archivo['size']) || (int) $archivo['size'] <= 0 || (int) $archivo['size'] > 15 * 1024 * 1024) {
        throw new RuntimeException('El archivo debe pesar más de 0 y como máximo 15 MB.');
    }

    $extension = strtolower(pathinfo((string) $archivo['name'], PATHINFO_EXTENSION));
    $esImagen = in_array($extension, array('jpg', 'jpeg', 'png'), true);
    if (!$esImagen && !in_array($extension, array('pdf', 'xls', 'xlsx'), true)) {
        throw new RuntimeException('Solo se aceptan archivos PDF, XLS, XLSX, JPG o PNG.');
    }

    if ($esImagen) {
        if (!in_array($cuenta, array('100% TAR', '100% TRANSFERENCIA'), true)) {
            throw new RuntimeException('Las imágenes solo se admiten para 100% TAR o 100% TRANSFERENCIA.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($archivo['tmp_name']);
        $mimeExtensiones = array('image/jpeg' => 'jpg', 'image/png' => 'png');
        if (!isset($mimeExtensiones[$mime])) {
            throw new RuntimeException('El archivo no es una imagen JPEG o PNG válida.');
        }
        $dimensiones = getimagesize($archivo['tmp_name']);
        if ($dimensiones === false || $dimensiones[0] <= 0 || $dimensiones[1] <= 0
            || $dimensiones[0] > 12000 || $dimensiones[1] > 12000
            || $dimensiones[0] * $dimensiones[1] > 40000000) {
            throw new RuntimeException('La imagen no es válida o supera el límite de resolución permitido.');
        }
        $extension = $mimeExtensiones[$mime];
        set_time_limit(90);
        $tsv = saldos_semestre_i_tesseract_tsv($archivo['tmp_name']);
        $movimientos = saldos_semestre_i_parsear_ocr_100($tsv);
    } elseif ($extension === 'pdf') {
        $firma = file_get_contents($archivo['tmp_name'], false, null, 0, 5);
        if ($firma !== '%PDF-') {
            throw new RuntimeException('El archivo no tiene una firma PDF válida.');
        }
    } elseif ($extension === 'xlsx') {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('No está disponible la validación segura de archivos .xlsx en este servidor.');
        }
        $zip = new ZipArchive();
        $zipAbierto = $zip->open($archivo['tmp_name']);
        if ($zipAbierto !== true) {
            throw new RuntimeException('El archivo no es un libro .xlsx válido.');
        }
        $libroValido = $zip->locateName('[Content_Types].xml') !== false
            && $zip->locateName('xl/workbook.xml') !== false
            && $zip->locateName('xl/vbaProject.bin') === false
            && $zip->numFiles <= 2000;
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
            throw new RuntimeException('El archivo .xlsx no es válido, contiene macros o supera el límite descomprimido de 50 MB.');
        }
    } else {
        $inicio = file_get_contents($archivo['tmp_name'], false, null, 0, 2048);
        $firmaExcel = $inicio !== false && substr($inicio, 0, 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
        $tablaHtml = $inicio !== false && (stripos($inicio, '<html') !== false || stripos($inicio, '<table') !== false);
        if (!$firmaExcel && !$tablaHtml) {
            throw new RuntimeException('El archivo .xls no tiene una firma de Excel o una tabla HTML reconocida.');
        }
    }

    if (!$esImagen) {
        try {
            $movimientos = saldos_semestre_i_extraer_filas_archivo_generico($archivo['tmp_name'], $extension, $cuenta);
        } catch (Throwable $errorGenerico) {
            try {
                $configuracion = saldos_semestre_i_configuracion_cuenta($cuenta);
            } catch (InvalidArgumentException $errorConfiguracion) {
                throw $errorGenerico;
            }
            $extensionEsperada = $configuracion['formato'] === 'html'
                ? 'xls'
                : ($configuracion['formato'] === 'pdf' ? 'pdf' : 'xlsx');
            if ($extension !== $extensionEsperada) {
                throw $errorGenerico;
            }

            try {
                $saldoInicialEstado = null;
                $fechaSaldoInicialEstado = null;
                $movimientosEspecificos = saldos_semestre_i_cargar_archivo_cuenta(
                    dirname($archivo['tmp_name']),
                    $cuenta,
                    basename($archivo['tmp_name']),
                    $saldoInicialEstado,
                    $fechaSaldoInicialEstado
                );
                $movimientos = array();
                foreach ($movimientosEspecificos as $movimientoEspecifico) {
                    $movimientos[] = array(
                        'fecha' => $movimientoEspecifico['fecha'],
                        'referencia' => $movimientoEspecifico['referencia'],
                        'descripcion' => $movimientoEspecifico['descripcion'],
                        'monto' => $movimientoEspecifico['monto'],
                        'saldo' => $movimientoEspecifico['saldo'],
                        'nota' => '',
                    );
                }
            } catch (Throwable $errorEspecifico) {
                throw new RuntimeException($errorGenerico->getMessage() . ' El lector de la plantilla conocida tampoco pudo procesar el archivo: ' . $errorEspecifico->getMessage());
            }
        }
    }
    if (count($movimientos) > 2000) {
        throw new RuntimeException('El archivo generó más de 2.000 filas. Cárgalo en partes más pequeñas.');
    }
    $movimientosConfirmados = array();
    foreach ($movimientos as $indice => $fila) {
        $numeroFila = $indice + 1;
        if (!is_array($fila) || !empty($fila['nota'])) {
            $detalle = is_array($fila) && !empty($fila['nota']) ? ': ' . $fila['nota'] : '';
            throw new RuntimeException('No se cargó el archivo porque la fila ' . $numeroFila . ' no se pudo interpretar con seguridad' . $detalle);
        }
        $fecha = isset($fila['fecha']) && is_string($fila['fecha']) ? $fila['fecha'] : '';
        $fechaObjeto = DateTime::createFromFormat('!Y-m-d', $fecha);
        if (!$fechaObjeto instanceof DateTime || $fechaObjeto->format('Y-m-d') !== $fecha || $fecha > date('Y-m-d')) {
            throw new RuntimeException('No se cargó el archivo: la fecha de la fila ' . $numeroFila . ' es inválida o futura.');
        }
        if (!isset($fila['monto']) || !is_numeric($fila['monto'])) {
            throw new RuntimeException('No se cargó el archivo: falta un importe válido en la fila ' . $numeroFila . '.');
        }
        $monto = round((float) $fila['monto'], 2);
        if (abs($monto) < 0.005 || abs($monto) > 1000000000000) {
            throw new RuntimeException('No se cargó el archivo: el importe de la fila ' . $numeroFila . ' no es válido.');
        }
        $saldo = isset($fila['saldo']) && is_numeric($fila['saldo']) ? round((float) $fila['saldo'], 2) : null;
        if ($saldo !== null && abs($saldo) > 1000000000000) {
            throw new RuntimeException('No se cargó el archivo: el saldo de la fila ' . $numeroFila . ' no es válido.');
        }
        $movimiento = saldos_semestre_i_movimiento($fecha, $monto, $saldo, null, array(
            'referencia' => isset($fila['referencia']) ? $fila['referencia'] : '',
            'descripcion' => isset($fila['descripcion']) ? $fila['descripcion'] : '',
            'tipo' => $monto > 0 ? 'Crédito' : 'Débito',
        ));
        if ($movimiento === null) {
            throw new RuntimeException('No se pudo validar la fila ' . $numeroFila . '. No se guardó ningún movimiento.');
        }
        $movimientosConfirmados[] = array(
            'fecha' => $movimiento['fecha'],
            'referencia' => $movimiento['referencia'],
            'descripcion' => $movimiento['descripcion'],
            'monto' => $movimiento['monto'],
            'saldo' => $movimiento['saldo'],
            'tipo' => $movimiento['tipo'],
        );
    }
    if (count($movimientosConfirmados) === 0) {
        throw new RuntimeException('El estado no contiene movimientos válidos para incorporar.');
    }

    $directorio = __DIR__ . '/../storage/private/saldos_semestre_i_2027';
    $nombreDirectorioSubidas = $esImagen ? 'imagenes' : 'uploads_genericos';
    $directorioSubidas = $directorio . DIRECTORY_SEPARATOR . $nombreDirectorioSubidas;
    if (!is_dir($directorioSubidas) && !mkdir($directorioSubidas, 0750, true) && !is_dir($directorioSubidas)) {
        throw new RuntimeException('No se pudo preparar el almacenamiento privado de estados.');
    }
    $nombreAlmacenado = bin2hex(random_bytes(16)) . '.' . $extension;
    $archivoMovido = $directorioSubidas . DIRECTORY_SEPARATOR . $nombreAlmacenado;
    if (!move_uploaded_file($archivo['tmp_name'], $archivoMovido)) {
        throw new RuntimeException('No se pudo guardar el archivo en el almacenamiento privado.');
    }

    $nombreOriginal = basename((string) $archivo['name']);
    $nombreOriginal = preg_replace('/[\x00-\x1F\x7F]/', '', $nombreOriginal);
    $nombreOriginal = mb_substr($nombreOriginal, 0, 180, 'UTF-8');
    $nombreManifest = $esImagen ? 'movimientos_imagenes.json' : 'movimientos_genericos.json';
    $coleccionCargas = $esImagen ? 'imagenes' : 'cargas';
    $rutaManifest = $directorio . DIRECTORY_SEPARATOR . $nombreManifest;
    $manejador = fopen($rutaManifest . '.lock', 'c');
    if ($manejador === false) {
        throw new RuntimeException('No se pudo bloquear el registro privado de movimientos.');
    }
    $rutaTemporal = null;
    try {
        if (!flock($manejador, LOCK_EX)) {
            throw new RuntimeException('No se pudo bloquear el registro privado para actualizarlo.');
        }
        $contenido = is_file($rutaManifest) ? file_get_contents($rutaManifest) : '';
        $manifest = $contenido === false || trim($contenido) === '' ? array() : json_decode($contenido, true);
        if (!is_array($manifest)) {
            throw new RuntimeException('El registro privado está dañado y no se modificó.');
        }
        $registroCuenta = isset($manifest[$cuenta]) ? $manifest[$cuenta] : array($coleccionCargas => array());
        if (!is_array($registroCuenta) || !isset($registroCuenta[$coleccionCargas])
            || !is_array($registroCuenta[$coleccionCargas])) {
            throw new RuntimeException('El registro previo de ' . $cuenta . ' está dañado.');
        }
        $fechas = array_column($movimientosConfirmados, 'fecha');
        $registroCuenta[$coleccionCargas][] = array(
            'archivo' => $nombreAlmacenado,
            'extension' => $extension,
            'nombre_original' => $nombreOriginal,
            'desde' => min($fechas),
            'hasta' => max($fechas),
            'cargado_en' => date(DATE_ATOM),
            'movimientos' => $movimientosConfirmados,
        );
        $manifest[$cuenta] = $registroCuenta;
        $json = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if ($json === false) {
            throw new RuntimeException('No se pudo serializar el registro privado de movimientos.');
        }
        $rutaTemporal = tempnam($directorio, 'genericos_');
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

    $archivoMovido = null;
    $desde = min($fechas);
    $hasta = max($fechas);
    $_SESSION['saldos_estado_flash'] = array(
        'tipo' => 'success',
        'mensaje' => count($movimientosConfirmados) . ' movimientos de ' . $cuenta . ' extraídos e incorporados automáticamente (' . date('d/m/Y', strtotime($desde)) . '–' . date('d/m/Y', strtotime($hasta)) . ').',
    );
} catch (Throwable $excepcion) {
    if ($archivoMovido !== null && is_file($archivoMovido)) {
        unlink($archivoMovido);
    }
    error_log('Error al procesar estado de cuenta genérico: ' . $excepcion->getMessage());
    $_SESSION['saldos_estado_flash'] = array('tipo' => 'danger', 'mensaje' => $excepcion->getMessage());
}

header('Location: ' . $volver);
exit;
