<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../bd/cuentas_cobrar_dashboard.php';
require_once __DIR__ . '/../bd/cuentas_cobrar_reporte.php';

$sesion = new sesion();
$sesion->sesion();

$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/asfalto_semestre_i_2027.php');
    exit;
}

$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$concretoUrl = $esAdministrador ? 'concreto_movimientos.php' : '../views_usuario/concreto_movimientos.php';
$agregadosUrl = $esAdministrador ? 'agregados_movimientos.php' : '../views_usuario/agregados_movimientos.php';
$fuente = 'MACRO DE MEZCLA ASFALTICA 2026 07DIC.xlsm';
$rutaFuente = __DIR__ . '/../uploads/asfalto/' . $fuente;
$rutaHistorialTarifas = __DIR__ . '/../uploads/asfalto/asfalto_tarifas_semestre_i_2027.json';
$fechaInicioPeriodo = '2026-11-11';
$fechaDesde = $fechaInicioPeriodo;
$fechaHasta = '';
$fechaVigenciaFormulario = '2026-12-07';
$errorFuente = '';
$errorFiltro = '';
$errorTarifas = '';
$avisoTarifas = '';
$mensajeCarga = '';
$tipoMensajeCarga = 'info';
$movimientosFuente = array();
$movimientos = array();
$abonosFuente = array();
$clientes = array();
$clientesTarifa = array();
$historialTarifas = array();
$categorias = array();
$meses = array();
$volumenTotal = 0.0;
$montoTotal = 0.0;
$clientesActivos = 0;
$despachosSinTarifa = array();
$despachosInvalidos = 0;
$seleccionesTarifaFormulario = array();

if (!isset($_SESSION['asfalto_i2027_csrf'])) {
    $_SESSION['asfalto_i2027_csrf'] = bin2hex(random_bytes(32));
}

function asfalto_i2027_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function asfalto_i2027_num($value, $decimales = 2)
{
    return number_format((float) $value, $decimales, ',', '.');
}

function asfalto_i2027_normalizar($value)
{
    $value = strtr(trim((string) $value), array(
        'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
        'á' => 'A', 'é' => 'E', 'í' => 'I', 'ó' => 'O', 'ú' => 'U', 'ü' => 'U', 'ñ' => 'N'
    ));
    $value = strtoupper($value);
    $value = preg_replace('/[^A-Z0-9]+/', ' ', $value);
    return trim(preg_replace('/\s+/', ' ', $value));
}

function asfalto_i2027_fecha($valor)
{
    if ($valor instanceof DateTimeInterface) {
        return $valor->format('Y-m-d');
    }
    if (is_numeric($valor) && (float) $valor > 0) {
        return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $valor)->format('Y-m-d');
    }
    if (is_string($valor) && trim($valor) !== '') {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', trim($valor));
        if ($fecha instanceof DateTimeImmutable && $fecha->format('Y-m-d') === trim($valor)) {
            return $fecha->format('Y-m-d');
        }
    }
    return null;
}

function asfalto_i2027_fecha_valida($valor)
{
    if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
        return false;
    }
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    return $fecha instanceof DateTimeImmutable && $fecha->format('Y-m-d') === $valor;
}

function asfalto_i2027_tarifa_base($cliente, $ente, $tarifaFuente)
{
    $clienteNormalizado = asfalto_i2027_normalizar($cliente);
    $tarifasClientes = array(
        'LARA TRUJILLO' => 35,
        'MINISTERIO DE TRANSPORTE' => 35,
        'INVILARA' => 35,
        'ALCALDIA INDEPENDENCIA' => 45,
        'INGENIERIA GRUPO 4' => 35,
        'GRUPO 4' => 35,
        'ALCALDIA COCOROTE' => 45,
        'ACM MINISTERIO' => 35
    );
    if (isset($tarifasClientes[$clienteNormalizado])) {
        return (float) $tarifasClientes[$clienteNormalizado];
    }
    if (asfalto_i2027_normalizar($ente) === 'PNA') {
        return 35.0;
    }
    if (is_numeric($tarifaFuente)) {
        $tarifa = (float) $tarifaFuente;
        if (in_array($tarifa, array(35.0, 43.0, 45.0), true) ||
            ($tarifa >= 60 && $tarifa <= 95 && floor($tarifa) === $tarifa)) {
            return $tarifa;
        }
    }
    return null;
}

function asfalto_i2027_tarifa_valida($tarifa)
{
    if (!is_numeric($tarifa)) {
        return false;
    }
    $tarifa = (float) $tarifa;
    return in_array($tarifa, array(35.0, 43.0, 45.0), true) ||
        ($tarifa >= 60 && $tarifa <= 95 && floor($tarifa) === $tarifa);
}

function asfalto_i2027_evento_tarifa($cliente, $fecha, $historial)
{
    $clienteClave = asfalto_i2027_normalizar($cliente);
    $eventoElegido = null;
    foreach ($historial as $evento) {
        if ($evento['cliente_clave'] === $clienteClave &&
            $evento['desde'] <= $fecha &&
            ($eventoElegido === null || $evento['desde'] >= $eventoElegido['desde'])) {
            $eventoElegido = $evento;
        }
    }
    return $eventoElegido;
}

function asfalto_i2027_tarifa($cliente, $ente, $tarifaFuente, $fecha, $historial)
{
    $evento = asfalto_i2027_evento_tarifa($cliente, $fecha, $historial);
    if ($evento !== null && $evento['tarifa'] !== null) {
        return (float) $evento['tarifa'];
    }
    return asfalto_i2027_tarifa_base($cliente, $ente, $tarifaFuente);
}

function asfalto_i2027_leer_historial_tarifas($ruta)
{
    if (!is_file($ruta)) {
        return array();
    }
    $contenido = file_get_contents($ruta);
    if ($contenido === false) {
        throw new RuntimeException('No se pudo leer el historial de tarifas de Asfalto.');
    }
    $datos = json_decode($contenido, true);
    if (!is_array($datos) || !isset($datos['historial']) || !is_array($datos['historial'])) {
        throw new RuntimeException('El historial de tarifas de Asfalto tiene un formato inválido.');
    }
    foreach ($datos['historial'] as $evento) {
        if (!is_array($evento) ||
            !isset($evento['cliente_clave'], $evento['cliente'], $evento['desde'], $evento['registrado_en']) ||
            !is_string($evento['cliente_clave']) ||
            !is_string($evento['cliente']) ||
            $evento['cliente_clave'] !== asfalto_i2027_normalizar($evento['cliente']) ||
            !is_string($evento['desde']) ||
            !asfalto_i2027_fecha_valida($evento['desde']) ||
            !is_string($evento['registrado_en']) ||
            !array_key_exists('tarifa', $evento) ||
            ($evento['tarifa'] !== null && !asfalto_i2027_tarifa_valida($evento['tarifa'])) ||
            !isset($evento['anterior_modo'], $evento['nueva_modo']) ||
            !in_array($evento['anterior_modo'], array('auto', 'manual'), true) ||
            !in_array($evento['nueva_modo'], array('auto', 'manual'), true) ||
            !array_key_exists('anterior', $evento) ||
            !array_key_exists('nueva', $evento) ||
            ($evento['anterior'] !== null && !asfalto_i2027_tarifa_valida($evento['anterior'])) ||
            ($evento['nueva'] !== null && !asfalto_i2027_tarifa_valida($evento['nueva'])) ||
            ($evento['nueva_modo'] === 'auto' && $evento['tarifa'] !== null) ||
            ($evento['nueva_modo'] === 'manual' && $evento['tarifa'] === null)) {
            throw new RuntimeException('El historial de tarifas de Asfalto contiene un cambio inválido.');
        }
    }
    return $datos['historial'];
}

function asfalto_i2027_guardar_historial_tarifas($ruta, $historial)
{
    $directorio = dirname($ruta);
    if (!is_dir($directorio) || !is_writable($directorio)) {
        throw new RuntimeException('La carpeta del historial de tarifas no existe o no permite escritura.');
    }
    $contenido = json_encode(
        array('version' => 1, 'historial' => array_values($historial)),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );
    if ($contenido === false) {
        throw new RuntimeException('No se pudo preparar el historial de tarifas para guardarlo.');
    }

    $temporal = $ruta . '.tmp-' . bin2hex(random_bytes(8));
    if (file_put_contents($temporal, $contenido, LOCK_EX) === false) {
        throw new RuntimeException('No se pudo guardar el archivo temporal de tarifas.');
    }
    $respaldo = null;
    if (is_file($ruta)) {
        $respaldo = $ruta . '.backup-' . bin2hex(random_bytes(8));
        if (!rename($ruta, $respaldo)) {
            unlink($temporal);
            throw new RuntimeException('No se pudo resguardar el historial actual de tarifas.');
        }
    }
    if (!rename($temporal, $ruta)) {
        if ($respaldo !== null && is_file($respaldo) && !rename($respaldo, $ruta)) {
            throw new RuntimeException('No se pudo guardar ni restaurar el historial anterior; el respaldo permanece en la carpeta de Asfalto.');
        }
        if (is_file($temporal)) {
            unlink($temporal);
        }
        throw new RuntimeException('No se pudo instalar el historial nuevo de tarifas.');
    }
    if ($respaldo !== null && is_file($respaldo) && !unlink($respaldo)) {
        return ' Los cambios se guardaron, pero el respaldo anterior no pudo eliminarse.';
    }
    return '';
}

function asfalto_i2027_nombre_empresa($cliente)
{
    $nombres = array(
        'LARA TRUJILLO' => 'PNA LARA TRUJILLO',
        'INGENIERIA GRUPO 4' => 'GRUPO 4',
        'ACM MINISTERIO' => 'MINISTERIO'
    );
    $clave = asfalto_i2027_normalizar($cliente);
    return isset($nombres[$clave]) ? $nombres[$clave] : trim((string) $cliente);
}

function asfalto_i2027_categoria($tarifa)
{
    if ($tarifa === 35.0) {
        return 'MEZCLA 35';
    }
    if ($tarifa === 43.0) {
        return 'MEZCLA 43';
    }
    if ($tarifa === 45.0) {
        return 'MEZCLA 45';
    }
    if ($tarifa >= 60 && $tarifa <= 95) {
        return 'OTROS 60-95';
    }
    return null;
}

function asfalto_i2027_valor_numerico($hoja, $columna, $fila, $etiqueta)
{
    $valor = $hoja->getCell($columna . $fila)->getCalculatedValue();
    if (!is_numeric($valor)) {
        throw new RuntimeException('La fila ' . $fila . ' tiene un valor no numérico en ' . $etiqueta . '.');
    }
    return (float) $valor;
}

function asfalto_i2027_mensaje_error_carga($codigo)
{
    $mensajes = array(
        UPLOAD_ERR_INI_SIZE => 'El archivo supera el límite configurado en el servidor.',
        UPLOAD_ERR_FORM_SIZE => 'El archivo supera el límite permitido por el formulario.',
        UPLOAD_ERR_PARTIAL => 'El archivo se cargó parcialmente; vuelve a intentarlo.',
        UPLOAD_ERR_NO_FILE => 'No seleccionaste una Macro.',
        UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene una carpeta temporal disponible.',
        UPLOAD_ERR_CANT_WRITE => 'El servidor no pudo guardar el archivo cargado.',
        UPLOAD_ERR_EXTENSION => 'Una extensión del servidor bloqueó la carga.'
    );
    return isset($mensajes[$codigo]) ? $mensajes[$codigo] : 'No se pudo cargar el archivo. Verifica e inténtalo nuevamente.';
}

function asfalto_i2027_validar_estructura_macro($hoja)
{
    $encabezadosEsperados = array(
        'B' => 'FECHA',
        'D' => 'CLIENTE',
        'F' => 'NRO BOLETO',
        'G' => 'ENTE',
        'L' => 'APLICA/NO APLICA',
        'N' => 'CANTIDAD'
    );
    foreach ($encabezadosEsperados as $columna => $encabezado) {
        $actual = asfalto_i2027_normalizar($hoja->getCell($columna . '7')->getValue());
        if (strpos($actual, asfalto_i2027_normalizar($encabezado)) === false) {
            throw new RuntimeException('La estructura de la hoja MACRO no coincide con la esperada (columna ' . $columna . ').');
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['actualizar_macro'])) {
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!$esAdministrador) {
        http_response_code(403);
        $mensajeCarga = 'Solo una persona administradora puede actualizar la Macro de Asfalto.';
        $tipoMensajeCarga = 'error';
    } elseif (!hash_equals($_SESSION['asfalto_i2027_csrf'], $csrf)) {
        $mensajeCarga = 'La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.';
        $tipoMensajeCarga = 'error';
    } else {
        $upload = isset($_FILES['macro_asfalto']) ? $_FILES['macro_asfalto'] : null;
        if (!is_array($upload) || !isset($upload['error'])) {
            $mensajeCarga = 'No se recibió el archivo de la Macro.';
            $tipoMensajeCarga = 'error';
        } elseif ((int) $upload['error'] !== UPLOAD_ERR_OK) {
            $mensajeCarga = asfalto_i2027_mensaje_error_carga((int) $upload['error']);
            $tipoMensajeCarga = 'error';
        } elseif (!isset($upload['tmp_name'], $upload['name'], $upload['size']) ||
            !is_uploaded_file($upload['tmp_name']) ||
            strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)) !== 'xlsm') {
            $mensajeCarga = 'Solo se aceptan archivos .xlsm cargados mediante este formulario.';
            $tipoMensajeCarga = 'error';
        } elseif ((int) $upload['size'] <= 0 || (int) $upload['size'] > 15 * 1024 * 1024) {
            $mensajeCarga = 'La Macro debe pesar más de 0 bytes y como máximo 15 MB.';
            $tipoMensajeCarga = 'error';
        } else {
            $directorioFuente = dirname($rutaFuente);
            $archivoTemporal = null;
            $archivoRespaldo = null;
            try {
                if (!is_dir($directorioFuente) || !is_writable($directorioFuente)) {
                    throw new RuntimeException('La carpeta de fuentes de Asfalto no existe o no permite escritura.');
                }
                $archivoTemporal = $directorioFuente . DIRECTORY_SEPARATOR .
                    '.asfalto-macro-' . bin2hex(random_bytes(12)) . '.xlsm';
                if (!move_uploaded_file($upload['tmp_name'], $archivoTemporal)) {
                    throw new RuntimeException('No se pudo guardar la Macro temporalmente para validarla.');
                }

                $lectorTemporal = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($archivoTemporal);
                $lectorTemporal->setReadDataOnly(true);
                $libroTemporal = $lectorTemporal->load($archivoTemporal);
                $hojaTemporal = $libroTemporal->getSheetByName('MACRO');
                if ($hojaTemporal === null) {
                    $libroTemporal->disconnectWorksheets();
                    throw new RuntimeException('El archivo no contiene la hoja MACRO.');
                }
                asfalto_i2027_validar_estructura_macro($hojaTemporal);
                $libroTemporal->disconnectWorksheets();
                unset($libroTemporal);

                if (is_file($rutaFuente)) {
                    $archivoRespaldo = $directorioFuente . DIRECTORY_SEPARATOR .
                        '.asfalto-macro-respaldo-' . bin2hex(random_bytes(12)) . '.xlsm';
                    if (!rename($rutaFuente, $archivoRespaldo)) {
                        throw new RuntimeException('No se pudo resguardar la Macro actual; no se reemplazó ningún archivo.');
                    }
                }
                if (!rename($archivoTemporal, $rutaFuente)) {
                    if ($archivoRespaldo !== null && is_file($archivoRespaldo) && !rename($archivoRespaldo, $rutaFuente)) {
                        throw new RuntimeException('No se pudo instalar la Macro nueva ni restaurar la anterior; el respaldo permanece en la carpeta de fuentes.');
                    }
                    $archivoRespaldo = null;
                    throw new RuntimeException('No se pudo reemplazar la Macro actual.');
                }
                $archivoTemporal = null;

                $tipoMensajeCarga = 'success';
                $mensajeCarga = 'Macro actualizada y validada correctamente.';
                if ($archivoRespaldo !== null && is_file($archivoRespaldo)) {
                    if (unlink($archivoRespaldo)) {
                        $archivoRespaldo = null;
                    } else {
                        $tipoMensajeCarga = 'warning';
                        $mensajeCarga .= ' El archivo anterior quedó como respaldo porque no se pudo eliminar.';
                    }
                }
                $_SESSION['asfalto_i2027_flash'] = array(
                    'mensaje' => $mensajeCarga,
                    'tipo' => $tipoMensajeCarga
                );
                header('Location: asfalto_semestre_i_2027.php?macro_actualizada=1');
                exit;
            } catch (Throwable $e) {
                if ($archivoTemporal !== null && is_file($archivoTemporal)) {
                    unlink($archivoTemporal);
                }
                $mensajeCarga = $e->getMessage();
                if ($archivoRespaldo !== null && is_file($archivoRespaldo) && !is_file($rutaFuente)) {
                    if (!rename($archivoRespaldo, $rutaFuente)) {
                        $mensajeCarga .= ' El respaldo de la Macro anterior permanece en la carpeta de fuentes.';
                    }
                }
                $tipoMensajeCarga = 'error';
            }
        }
    }
}

if (isset($_SESSION['asfalto_i2027_flash']) && is_array($_SESSION['asfalto_i2027_flash'])) {
    $mensajeCarga = (string) ($_SESSION['asfalto_i2027_flash']['mensaje'] ?? '');
    $tipoMensajeCarga = (string) ($_SESSION['asfalto_i2027_flash']['tipo'] ?? 'info');
    unset($_SESSION['asfalto_i2027_flash']);
}

$guardarTarifas = (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_tarifas']));
if ($guardarTarifas) {
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!$esAdministrador) {
        http_response_code(403);
        $errorTarifas = 'Solo una persona administradora puede modificar las tarifas de Asfalto.';
        $guardarTarifas = false;
    } elseif (!hash_equals($_SESSION['asfalto_i2027_csrf'], $csrf)) {
        http_response_code(403);
        $errorTarifas = 'La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.';
        $guardarTarifas = false;
    } elseif (isset($_POST['fecha_vigencia']) && is_string($_POST['fecha_vigencia']) &&
        asfalto_i2027_fecha_valida($_POST['fecha_vigencia']) &&
        $_POST['fecha_vigencia'] >= $fechaInicioPeriodo) {
        $fechaVigenciaFormulario = $_POST['fecha_vigencia'];
    } else {
        $errorTarifas = 'Indica una fecha de vigencia válida desde el 11/11/2026.';
        $guardarTarifas = false;
    }
    if (isset($_POST['tarifas']) && is_array($_POST['tarifas'])) {
        $seleccionesTarifaFormulario = $_POST['tarifas'];
    }
} elseif (isset($_GET['vigencia']) && is_string($_GET['vigencia']) &&
    asfalto_i2027_fecha_valida($_GET['vigencia']) &&
    $_GET['vigencia'] >= $fechaInicioPeriodo) {
    $fechaVigenciaFormulario = $_GET['vigencia'];
}

try {
    $historialTarifas = asfalto_i2027_leer_historial_tarifas($rutaHistorialTarifas);
    if (!is_file($rutaFuente)) {
        throw new RuntimeException('No se encontró la Macro en uploads/asfalto.');
    }
    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($rutaFuente);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($rutaFuente);
    $hoja = $libro->getSheetByName('MACRO');
    if ($hoja === null) {
        throw new RuntimeException('El libro no contiene la hoja MACRO.');
    }

    asfalto_i2027_validar_estructura_macro($hoja);

    $ultimaFila = $hoja->getHighestDataRow();
    for ($fila = 8; $fila <= $ultimaFila; $fila++) {
        $cliente = trim((string) $hoja->getCell('D' . $fila)->getValue());
        $estado = asfalto_i2027_normalizar($hoja->getCell('L' . $fila)->getValue());
        $tipoMovimiento = asfalto_i2027_normalizar($hoja->getCell('M' . $fila)->getValue());
        if ($tipoMovimiento === 'ABONO') {
            $fechaAbono = asfalto_i2027_fecha($hoja->getCell('B' . $fila)->getValue());
            if ($fechaAbono === null) {
                throw new RuntimeException('La fila ' . $fila . ' está marcada como ABONO, pero no tiene una fecha válida.');
            }
            if ($fechaAbono >= $fechaInicioPeriodo) {
                $montoAbono = $hoja->getCell('Q' . $fila)->getCalculatedValue();
                if (!is_numeric($montoAbono) || (float) $montoAbono < 0) {
                    throw new RuntimeException('La fila ' . $fila . ' tiene un monto de abono inválido.');
                }
                if ((float) $montoAbono > 0) {
                    $boletoAbono = $hoja->getCell('F' . $fila)->getCalculatedValue();
                    $abonosFuente[] = array(
                        'fecha' => $fechaAbono,
                        'boleta' => is_numeric($boletoAbono) ? (string) (int) $boletoAbono : trim((string) $boletoAbono),
                        'cliente' => $cliente !== '' ? $cliente : 'Sin cliente',
                        'referencia' => trim(implode(' ', array_filter(array(
                            trim((string) $hoja->getCell('R' . $fila)->getValue()),
                            trim((string) $hoja->getCell('S' . $fila)->getValue())
                        )))),
                        'monto_usd' => (float) $montoAbono,
                        'monto_bs' => null
                    );
                }
            }
            continue;
        }
        if ($estado !== 'APLICA' || $cliente === '' || asfalto_i2027_normalizar($cliente) === 'ANULADA') {
            continue;
        }

        $fecha = asfalto_i2027_fecha($hoja->getCell('B' . $fila)->getValue());
        if ($fecha === null) {
            throw new RuntimeException('La fila ' . $fila . ' está marcada APLICA, pero no tiene una fecha válida.');
        }
        if ($fecha < $fechaInicioPeriodo) {
            continue;
        }

        $cantidad = asfalto_i2027_valor_numerico($hoja, 'N', $fila, 'CANTIDAD');
        if ($cantidad <= 0) {
            $despachosInvalidos++;
            continue;
        }
        $boleto = $hoja->getCell('F' . $fila)->getCalculatedValue();
        $ente = trim((string) $hoja->getCell('G' . $fila)->getValue());
        $tarifaFuente = $hoja->getCell('O' . $fila)->getCalculatedValue();
        $clienteClaveTarifa = asfalto_i2027_normalizar($cliente);
        if (!isset($clientesTarifa[$clienteClaveTarifa])) {
            $clientesTarifa[$clienteClaveTarifa] = array(
                'clave' => $clienteClaveTarifa,
                'nombre' => $cliente,
                'ente' => $ente,
                'tarifa_fuente' => $tarifaFuente
            );
        }
        $tarifa = asfalto_i2027_tarifa($cliente, $ente, $tarifaFuente, $fecha, $historialTarifas);
        $categoria = $tarifa === null ? null : asfalto_i2027_categoria($tarifa);
        $mes = substr($fecha, 0, 7);
        $movimientosFuente[] = array(
            'fecha' => $fecha,
            'mes' => $mes,
            'cliente' => $cliente,
            'ente' => $ente,
            'boleto' => is_numeric($boleto) ? (string) (int) $boleto : trim((string) $boleto),
            'cantidad' => $cantidad,
            'tarifa' => $tarifa,
            'categoria' => $categoria,
            'monto' => $tarifa === null ? 0.0 : round($cantidad * $tarifa, 2)
        );
    }
    $libro->disconnectWorksheets();
    unset($libro);

    uasort($clientesTarifa, function ($a, $b) {
        return strcasecmp($a['nombre'], $b['nombre']);
    });

    if ($guardarTarifas) {
        try {
            $clientesEnviados = isset($_POST['clientes_tarifa']) && is_array($_POST['clientes_tarifa']) ? $_POST['clientes_tarifa'] : array();
            $tarifasEnviadas = isset($_POST['tarifas']) && is_array($_POST['tarifas']) ? $_POST['tarifas'] : array();
            if (count($clientesEnviados) !== count($clientesTarifa) || count($tarifasEnviadas) !== count($clientesTarifa)) {
                throw new RuntimeException('La lista de clientes cambió. Actualiza la página antes de guardar las tarifas.');
            }

            $historialNuevo = $historialTarifas;
            $clientesProcesados = array();
            foreach ($clientesEnviados as $indice => $clienteClave) {
                if (!is_string($clienteClave) ||
                    !isset($clientesTarifa[$clienteClave]) ||
                    !array_key_exists($indice, $tarifasEnviadas) ||
                    !is_string($tarifasEnviadas[$indice]) ||
                    isset($clientesProcesados[$clienteClave])) {
                    throw new RuntimeException('La selección de tarifas contiene datos inválidos. Revisa el formulario e inténtalo nuevamente.');
                }
                $clientesProcesados[$clienteClave] = true;
                $seleccion = $tarifasEnviadas[$indice];
                if ($seleccion !== 'auto' && !asfalto_i2027_tarifa_valida($seleccion)) {
                    throw new RuntimeException('Selecciona una tarifa válida para cada cliente.');
                }

                $clienteTarifa = $clientesTarifa[$clienteClave];
                $eventoActual = asfalto_i2027_evento_tarifa($clienteTarifa['nombre'], $fechaVigenciaFormulario, $historialTarifas);
                $tieneTarifaPersonalizada = $eventoActual !== null && $eventoActual['tarifa'] !== null;
                $reiniciarTarifa = $seleccion === 'auto' && $tieneTarifaPersonalizada;
                $tarifaSeleccionada = $seleccion === 'auto' ? null : (float) $seleccion;
                $tarifaAnterior = asfalto_i2027_tarifa(
                    $clienteTarifa['nombre'],
                    $clienteTarifa['ente'],
                    $clienteTarifa['tarifa_fuente'],
                    $fechaVigenciaFormulario,
                    $historialTarifas
                );
                $cambiarTarifa = $seleccion !== 'auto' &&
                    ($tarifaAnterior === null || (float) $tarifaAnterior !== $tarifaSeleccionada);
                if (!$reiniciarTarifa && !$cambiarTarifa) {
                    continue;
                }

                $historialNuevo[] = array(
                    'cliente_clave' => $clienteClave,
                    'cliente' => $clienteTarifa['nombre'],
                    'desde' => $fechaVigenciaFormulario,
                    'tarifa' => $tarifaSeleccionada,
                    'anterior' => $tieneTarifaPersonalizada ? $tarifaAnterior : null,
                    'anterior_modo' => $tieneTarifaPersonalizada ? 'manual' : 'auto',
                    'nueva' => $seleccion === 'auto' ? null : $tarifaSeleccionada,
                    'nueva_modo' => $seleccion === 'auto' ? 'auto' : 'manual',
                    'registrado_en' => date('c'),
                    'registrado_por' => isset($usuario['nombre']) ? (string) $usuario['nombre'] : 'Administrador'
                );
            }

            if (count($clientesProcesados) !== count($clientesTarifa)) {
                throw new RuntimeException('No se recibieron tarifas para todos los clientes. Actualiza la página e inténtalo nuevamente.');
            }

            $cantidadCambios = count($historialNuevo) - count($historialTarifas);
            if ($cantidadCambios > 0) {
                $avisoRespaldo = asfalto_i2027_guardar_historial_tarifas($rutaHistorialTarifas, $historialNuevo);
                $_SESSION['asfalto_i2027_flash'] = array(
                    'mensaje' => $cantidadCambios . ' cambio(s) guardado(s), vigente(s) desde ' .
                        date('d/m/Y', strtotime($fechaVigenciaFormulario)) . '. Los despachos anteriores conservan su tarifa.' . $avisoRespaldo,
                    'tipo' => 'success'
                );
            } else {
                $_SESSION['asfalto_i2027_flash'] = array(
                    'mensaje' => 'No hubo cambios: las tarifas seleccionadas ya estaban vigentes desde esa fecha.',
                    'tipo' => 'info'
                );
            }
            $parametrosRedireccion = array('vigencia' => $fechaVigenciaFormulario);
            foreach (array('desde', 'hasta') as $filtro) {
                if (isset($_GET[$filtro]) && is_string($_GET[$filtro]) && asfalto_i2027_fecha_valida($_GET[$filtro])) {
                    $parametrosRedireccion[$filtro] = $_GET[$filtro];
                }
            }
            header('Location: asfalto_semestre_i_2027.php?' . http_build_query($parametrosRedireccion));
            exit;
        } catch (Throwable $e) {
            $errorTarifas = $e->getMessage();
        }
    }

    if ($despachosInvalidos > 0) {
        $avisoTarifas = $despachosInvalidos . ' despacho(s) marcado(s) APLICA tienen cantidad igual a cero o negativa y no se sumaron.';
    }
    foreach ($movimientosFuente as $movimiento) {
        if ($movimiento['tarifa'] === null) {
            $despachosSinTarifa[$movimiento['cliente']] = true;
        }
    }
    if (!empty($despachosSinTarifa)) {
        $avisoTarifas .= ($avisoTarifas !== '' ? ' ' : '') . 'Falta tarifa para: ' . implode(', ', array_keys($despachosSinTarifa)) . '. Esos importes no se suman.';
    }

    $fechasFuente = array_column($movimientosFuente, 'fecha');
    sort($fechasFuente);
    $fechaMaxima = !empty($fechasFuente) ? end($fechasFuente) : $fechaInicioPeriodo;
    $solicitadaDesde = isset($_GET['desde']) && is_string($_GET['desde']) ? trim($_GET['desde']) : '';
    $solicitadaHasta = isset($_GET['hasta']) && is_string($_GET['hasta']) ? trim($_GET['hasta']) : '';
    if ($solicitadaDesde !== '' && !asfalto_i2027_fecha_valida($solicitadaDesde)) {
        $errorFiltro = 'La fecha inicial no es válida; se muestra el período completo disponible.';
    } elseif ($solicitadaDesde !== '') {
        $fechaDesde = max($fechaInicioPeriodo, $solicitadaDesde);
    }
    if ($solicitadaHasta !== '' && !asfalto_i2027_fecha_valida($solicitadaHasta)) {
        $errorFiltro = 'La fecha final no es válida; se muestra el período completo disponible.';
    } elseif ($solicitadaHasta !== '') {
        $fechaHasta = $solicitadaHasta;
    } else {
        $fechaHasta = $fechaMaxima;
    }
    if ($fechaDesde > $fechaHasta) {
        $errorFiltro = 'El rango de fechas no es válido; se muestra el período completo disponible.';
        $fechaDesde = $fechaInicioPeriodo;
        $fechaHasta = $fechaMaxima;
    }

    $categorias = array(
        'MEZCLA 35' => array('tarifa' => '$35/t', 'meses' => array(), 'volumen' => 0.0, 'monto' => 0.0),
        'MEZCLA 43' => array('tarifa' => '$43/t', 'meses' => array(), 'volumen' => 0.0, 'monto' => 0.0),
        'MEZCLA 45' => array('tarifa' => '$45/t', 'meses' => array(), 'volumen' => 0.0, 'monto' => 0.0),
        'OTROS 60-95' => array('tarifa' => '$60–$95/t', 'meses' => array(), 'volumen' => 0.0, 'monto' => 0.0)
    );
    foreach ($movimientosFuente as $movimiento) {
        if ($movimiento['fecha'] < $fechaDesde || $movimiento['fecha'] > $fechaHasta) {
            continue;
        }
        $movimientos[] = $movimiento;
        $mes = $movimiento['mes'];
        if (!isset($meses[$mes])) {
            $fechaMes = DateTimeImmutable::createFromFormat('!Y-m', $mes);
            $meses[$mes] = array(
                'nombre' => $fechaMes->format('F Y'),
                'volumen' => 0.0,
                'monto' => 0.0
            );
            $meses[$mes]['nombre'] = array(
                'January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo',
                'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio',
                'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre',
                'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'
            )[$fechaMes->format('F')] . ' ' . $fechaMes->format('Y');
            if ($mes === '2026-11') {
                $meses[$mes]['nombre'] .= ' (desde el 11)';
            }
        }
        $meses[$mes]['volumen'] += $movimiento['cantidad'];
        $meses[$mes]['monto'] += $movimiento['monto'];
        $volumenTotal += $movimiento['cantidad'];
        $montoTotal += $movimiento['monto'];

        $nombreEmpresa = asfalto_i2027_nombre_empresa($movimiento['cliente']);
        $clienteClave = asfalto_i2027_normalizar($nombreEmpresa);
        if (!isset($clientes[$clienteClave])) {
            $clientes[$clienteClave] = array(
                'nombre' => $nombreEmpresa,
                'tarifa' => $movimiento['tarifa'],
                'categoria' => $movimiento['categoria'],
                'meses' => array(),
                'volumen' => 0.0,
                'monto' => 0.0,
                'tarifas' => array(),
                'tiene_sin_tarifa' => false
            );
        }
        if ($movimiento['tarifa'] === null) {
            $clientes[$clienteClave]['tiene_sin_tarifa'] = true;
        } else {
            $clientes[$clienteClave]['tarifas'][(string) $movimiento['tarifa']] = $movimiento['tarifa'];
        }
        if (!isset($clientes[$clienteClave]['meses'][$mes])) {
            $clientes[$clienteClave]['meses'][$mes] = 0.0;
        }
        $clientes[$clienteClave]['meses'][$mes] += $movimiento['cantidad'];
        $clientes[$clienteClave]['volumen'] += $movimiento['cantidad'];
        $clientes[$clienteClave]['monto'] += $movimiento['monto'];

        if ($movimiento['categoria'] !== null) {
            $categorias[$movimiento['categoria']]['volumen'] += $movimiento['cantidad'];
            $categorias[$movimiento['categoria']]['monto'] += $movimiento['monto'];
            if (!isset($categorias[$movimiento['categoria']]['meses'][$mes])) {
                $categorias[$movimiento['categoria']]['meses'][$mes] = 0.0;
            }
            $categorias[$movimiento['categoria']]['meses'][$mes] += $movimiento['cantidad'];
        }
    }
    foreach ($clientes as &$clienteResumen) {
        if ($clienteResumen['tiene_sin_tarifa'] || count($clienteResumen['tarifas']) !== 1) {
            $clienteResumen['tarifa'] = null;
            $clienteResumen['categoria'] = empty($clienteResumen['tarifas']) ? null : 'Tarifas mixtas';
        } else {
            $clienteResumen['tarifa'] = reset($clienteResumen['tarifas']);
            $clienteResumen['categoria'] = asfalto_i2027_categoria($clienteResumen['tarifa']);
        }
    }
    unset($clienteResumen);
    ksort($meses);
    usort($movimientos, function ($a, $b) {
        $ordenFecha = strcmp($b['fecha'], $a['fecha']);
        return $ordenFecha !== 0 ? $ordenFecha : ((int) $b['boleto'] <=> (int) $a['boleto']);
    });
    uasort($clientes, function ($a, $b) {
        return $b['volumen'] <=> $a['volumen'];
    });
    $clientesActivos = count($clientes);
} catch (Throwable $e) {
    $errorFuente = $e->getMessage();
}

$mesesClaves = array_keys($meses);
$chartMeses = array_map(function ($mes) {
    return $mes['nombre'];
}, array_values($meses));
$chartVolumenes = array_map(function ($mes) {
    return round($mes['volumen'], 2);
}, array_values($meses));
$chartMontos = array_map(function ($mes) {
    return round($mes['monto'], 2);
}, array_values($meses));
$chartCategorias = array_keys($categorias);
$chartVolumenesCategorias = array_map(function ($categoria) {
    return round($categoria['volumen'], 2);
}, array_values($categorias));
$chartClientes = array_slice(array_values($clientes), 0, 5);
$chartNombresClientes = array_column($chartClientes, 'nombre');
$chartVolumenesClientes = array_map(function ($cliente) {
    return round($cliente['volumen'], 2);
}, $chartClientes);
$cxcSemanalFilas = array();
foreach ($movimientos as $movimiento) {
    $cxcSemanalFilas[] = array(
        'tipo' => 'despacho',
        'fecha' => $movimiento['fecha'],
        'boleta' => $movimiento['boleto'],
        'cliente' => $movimiento['cliente'],
        'detalle' => $movimiento['categoria'] !== null ? $movimiento['categoria'] : 'Mezcla asfáltica',
        'monto_usd' => $movimiento['tarifa'] !== null ? $movimiento['monto'] : null,
        'saldo_usd' => null,
        'monto_bs' => null,
        'referencia' => ''
    );
}
foreach ($abonosFuente as $abono) {
    if ($abono['fecha'] < $fechaDesde || $abono['fecha'] > $fechaHasta) {
        continue;
    }
    $cxcSemanalFilas[] = array_merge($abono, array(
        'tipo' => 'abono',
        'detalle' => '',
        'saldo_usd' => null
    ));
}
$cxcSemanalResultado = acm_cxc_semanal_agrupar($cxcSemanalFilas);
$cxcSemanalArea = 'Asfalto';
$cxcSemanalId = 'asfalto';
$cxcSemanalNota = 'Los despachos se calculan con la tarifa del historial vigente. La Macro no incluye un saldo pendiente por boleta; el importe despachado no debe interpretarse como saldo confirmado. Los abonos, cuando estén en el rango, se listan por separado.';

$reporteMovimientos = array();
foreach ($movimientos as $movimiento) {
    $reporteMovimientos[] = array(
        'fecha' => $movimiento['fecha'],
        'cliente' => asfalto_i2027_nombre_empresa($movimiento['cliente']),
        'detalle' => $movimiento['categoria'] !== null ? $movimiento['categoria'] : 'Mezcla asfáltica',
        'cantidad' => (float) $movimiento['cantidad'],
        'facturado_usd' => $movimiento['tarifa'] !== null ? (float) $movimiento['monto'] : 0.0,
        'clasificacion' => 'normal'
    );
}
$reporteAbonos = array();
foreach ($abonosFuente as $abono) {
    if ($abono['fecha'] < $fechaDesde || $abono['fecha'] > $fechaHasta) {
        continue;
    }
    $reporteAbonos[] = array(
        'fecha' => $abono['fecha'],
        'cliente' => asfalto_i2027_nombre_empresa($abono['cliente']),
        'referencia' => trim(implode(' · ', array_filter(array($abono['boleta'], $abono['referencia'])))),
        'monto_usd' => (float) $abono['monto_usd'],
        'monto_bs' => null,
        'tasa_bcv' => null
    );
}
$reporteProducto = acm_cxc_reporte_compilar(
    'asfalto',
    'Asfalto',
    't',
    $fechaDesde,
    $fechaHasta,
    $reporteMovimientos,
    $reporteAbonos
);
if (isset($_GET['informe']) && in_array($_GET['informe'], array('pdf', 'xlsx'), true)) {
    if ($errorFuente !== '') {
        http_response_code(503);
        exit('No se puede generar el informe porque no se pudo cargar la fuente de Asfalto.');
    }
    acm_cxc_reporte_generar($reporteProducto, $_GET['informe']);
}
$reportePdfQuery = $_GET;
$reportePdfQuery['informe'] = 'pdf';
$reportePdfUrl = '?' . http_build_query($reportePdfQuery);
$reporteExcelQuery = $_GET;
$reporteExcelQuery['informe'] = 'xlsx';
$reporteExcelUrl = '?' . http_build_query($reporteExcelQuery);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Asfalto · Semestre I 2027 | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <link rel="stylesheet" href="../css/cuentas-cobrar-semanal.css">
  <style>
    :root { --asphalt-primary:#36566f; --asphalt-bg:#f4f6f8; --asphalt-border:#e2e8f0; }
    body { background:var(--asphalt-bg); }
    .asphalt-i-page { padding-top:24px; padding-bottom:30px; }
    .asphalt-i-hero { margin-bottom:22px; padding:28px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#36566f,#243746); box-shadow:0 10px 25px rgba(36,55,70,.18); }
    .asphalt-i-hero h1 { margin:5px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .asphalt-i-hero p { margin:0; opacity:.94; }
    .asphalt-i-nav { display:flex; flex-wrap:wrap; gap:7px; }
    .asphalt-i-nav .portal-nav-link.active { background:var(--asphalt-primary); }
    .asphalt-i-panel,.asphalt-i-source,.asphalt-i-alert { margin-bottom:20px; border:1px solid var(--asphalt-border); border-radius:10px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .asphalt-i-source,.asphalt-i-alert { padding:14px 18px; color:#475569; font-size:13px; }
    .asphalt-i-alert { border-color:#f1c5a5; background:#fff8f1; color:#713f12; }
    .asphalt-i-alert.error { border-color:#f1b6b6; background:#fff1f1; color:#842029; }
    .asphalt-i-alert.success { border-color:#a7d7b8; background:#effaf2; color:#17633a; }
    .asphalt-i-upload { display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px; }
    .asphalt-i-upload label { margin:0; color:#475569; font-size:12px; font-weight:700; }
    .asphalt-i-upload input[type="file"] { display:block; max-width:100%; margin-top:5px; }
    .asphalt-i-rate-controls { display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px; margin-bottom:14px; }
    .asphalt-i-rate-controls label { margin:0; color:#475569; font-size:12px; font-weight:700; }
    .asphalt-i-rate-controls input { display:block; min-width:155px; margin-top:5px; padding:7px 9px; border:1px solid #cbd5e1; border-radius:6px; }
    .asphalt-i-rate-table select { min-width:190px; padding:6px 8px; border:1px solid #cbd5e1; border-radius:6px; background:#fff; }
    .asphalt-i-rate-base { color:#64748b; font-size:11px; }
    .asphalt-i-filters { display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px; }
    .asphalt-i-filters label { margin:0; color:#475569; font-size:12px; font-weight:700; }
    .asphalt-i-filters input { display:block; min-width:155px; margin-top:5px; padding:7px 9px; border:1px solid #cbd5e1; border-radius:6px; }
    .asphalt-i-filter-actions { display:flex; flex-wrap:wrap; gap:10px; margin-top:12px; }
    .asphalt-i-filter-actions a { display:inline-block; text-decoration:none; }
    .asphalt-i-button { padding:8px 14px; border:0; border-radius:6px; background:var(--asphalt-primary); color:#fff; font-weight:700; }
    .asphalt-i-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:16px; margin-bottom:20px; }
    .asphalt-i-kpi { min-width:0; padding:17px; border:1px solid var(--asphalt-border); border-radius:11px; background:#fff; box-shadow:0 4px 14px rgba(0,0,0,.04); }
    .asphalt-i-kpi-label { color:#64748b; font-size:11px; font-weight:700; letter-spacing:.4px; text-transform:uppercase; }
    .asphalt-i-kpi-value { margin-top:4px; color:#1e293b; font-size:21px; font-weight:800; overflow-wrap:anywhere; }
    .asphalt-i-panel { min-width:0; padding:20px; }
    .asphalt-i-panel h2 { margin:0 0 4px; color:#1e293b; font-size:16px; font-weight:800; }
    .asphalt-i-subtitle { margin:0 0 14px; color:#64748b; font-size:12px; }
    .asphalt-i-charts { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
    .asphalt-i-chart-card { min-width:0; padding:16px; border:1px solid var(--asphalt-border); border-radius:9px; background:#fff; }
    .asphalt-i-chart-card h3 { margin:0 0 12px; color:#334155; font-size:14px; font-weight:700; }
    .asphalt-i-chart { position:relative; height:270px; }
    .asphalt-i-table-wrap { overflow-x:auto; }
    .asphalt-i-table { margin-bottom:0; font-size:12px; }
    .asphalt-i-table th { color:#475569; font-size:11px; text-transform:uppercase; white-space:nowrap; }
    .asphalt-i-table td,.asphalt-i-table th { vertical-align:middle; }
    .asphalt-i-details summary { margin-bottom:12px; color:var(--asphalt-primary); font-weight:700; cursor:pointer; }
    .asphalt-i-footer { padding:16px 0; color:#64748b; font-size:12px; }
    @media (max-width:767.98px) { .asphalt-i-kpis,.asphalt-i-charts { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:575.98px) { .asphalt-i-kpis,.asphalt-i-charts { grid-template-columns:1fr; } .asphalt-i-hero { padding:22px; } .asphalt-i-hero h1 { font-size:22px; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo asfalto_i2027_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Espacio Empresarial ACM</strong><small>Asfalto · Semestre I 2027</small></span>
    </a>
    <nav class="asphalt-i-nav" aria-label="Navegación del Espacio ACM">
      <a class="portal-nav-link" href="<?php echo asfalto_i2027_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo asfalto_i2027_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Períodos ACM</a>
      <a class="portal-nav-link" href="<?php echo asfalto_i2027_esc($concretoUrl); ?>"><i class="fas fa-cube" aria-hidden="true"></i> Concreto</a>
      <a class="portal-nav-link" href="<?php echo asfalto_i2027_esc($agregadosUrl); ?>"><i class="fas fa-layer-group" aria-hidden="true"></i> Agregados</a>
      <a class="portal-nav-link active" href="asfalto_semestre_i_2027.php" aria-current="page"><i class="fas fa-road" aria-hidden="true"></i> Asfalto</a>
      <a class="btn-return-group4" href="<?php echo asfalto_i2027_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo asfalto_i2027_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page asphalt-i-page">
  <section class="asphalt-i-hero">
    <span class="badge badge-light">Despachos y tarifas por cliente</span>
    <h1>Resumen de Asfalto</h1>
    <p>Semestre I 2027 · desde el 11 de noviembre de 2026. Volumen por empresa y categoría, con importe calculado según la tarifa asignada.</p>
  </section>

  <?php if ($mensajeCarga !== ''): ?>
  <div class="asphalt-i-alert <?php echo asfalto_i2027_esc($tipoMensajeCarga); ?>" role="status"><?php echo asfalto_i2027_esc($mensajeCarga); ?></div>
  <?php endif; ?>

  <?php if ($esAdministrador): ?>
  <section class="asphalt-i-panel" aria-labelledby="asphalt-i-upload-title">
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3">
      <div><h2 id="asphalt-i-upload-title">Actualizar Macro de Asfalto</h2><p class="asphalt-i-subtitle mb-0">Reemplaza la fuente del reporte con la versión más reciente.</p></div>
      <span class="badge badge-secondary">Solo administradores</span>
    </div>
    <form class="asphalt-i-upload" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?php echo asfalto_i2027_esc($_SESSION['asfalto_i2027_csrf']); ?>">
      <label for="macro_asfalto">Libro de Excel con la hoja MACRO
        <input id="macro_asfalto" name="macro_asfalto" type="file" accept=".xlsm" required>
      </label>
      <button type="submit" class="asphalt-i-button" name="actualizar_macro" value="1"><i class="fas fa-upload" aria-hidden="true"></i> Actualizar Macro</button>
    </form>
    <p class="asphalt-i-subtitle mt-3 mb-0">Solo .xlsm, máximo 15 MB. Se valida la hoja y sus encabezados antes de reemplazar la fuente; las macros de Excel no se ejecutan.</p>
  </section>
  <?php endif; ?>

  <?php if ($errorFuente !== ''): ?>
  <div class="asphalt-i-alert error" role="alert"><strong>No se pudo cargar la Macro de Asfalto.</strong><div><?php echo asfalto_i2027_esc($errorFuente); ?></div></div>
  <?php else: ?>
  <section class="asphalt-i-source">
    <strong>Fuente:</strong> <?php echo asfalto_i2027_esc($fuente); ?> · Hoja MACRO.
    Solo se incluyen registros desde 11/11/2026 marcados APLICA; los importes son toneladas × tarifa en dólares por tonelada.
  </section>

  <?php if ($errorFiltro !== ''): ?>
  <div class="asphalt-i-alert error" role="alert"><?php echo asfalto_i2027_esc($errorFiltro); ?></div>
  <?php endif; ?>
  <?php if ($avisoTarifas !== ''): ?>
  <div class="asphalt-i-alert" role="alert"><?php echo asfalto_i2027_esc($avisoTarifas); ?></div>
  <?php endif; ?>

  <?php if ($esAdministrador): ?>
  <section class="asphalt-i-panel" aria-labelledby="asphalt-i-rates-title">
    <h2 id="asphalt-i-rates-title">Tarifas por cliente</h2>
    <p class="asphalt-i-subtitle">Elige una tarifa y su fecha de vigencia. Los despachos anteriores a esa fecha conservarán el cálculo histórico.</p>
    <?php if ($errorTarifas !== ''): ?>
    <div class="asphalt-i-alert error" role="alert"><?php echo asfalto_i2027_esc($errorTarifas); ?></div>
    <?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?php echo asfalto_i2027_esc($_SESSION['asfalto_i2027_csrf']); ?>">
      <div class="asphalt-i-rate-controls">
        <label for="fecha_vigencia">Aplicar desde
          <input id="fecha_vigencia" name="fecha_vigencia" type="date" min="<?php echo asfalto_i2027_esc($fechaInicioPeriodo); ?>" value="<?php echo asfalto_i2027_esc($fechaVigenciaFormulario); ?>" required>
        </label>
        <button type="submit" class="asphalt-i-button" name="guardar_tarifas" value="1"><i class="fas fa-save" aria-hidden="true"></i> Guardar tarifas</button>
      </div>
      <div class="asphalt-i-table-wrap">
        <table class="table table-hover asphalt-i-table asphalt-i-rate-table">
          <thead><tr><th scope="col">Cliente</th><th scope="col">Tarifa vigente en la fecha</th><th scope="col">Nueva tarifa</th></tr></thead>
          <tbody>
          <?php $indiceTarifa = 0; ?>
          <?php foreach ($clientesTarifa as $clienteTarifa): ?>
            <?php
              $eventoTarifaVista = asfalto_i2027_evento_tarifa($clienteTarifa['nombre'], $fechaVigenciaFormulario, $historialTarifas);
              $tieneTarifaPersonalizadaVista = $eventoTarifaVista !== null && $eventoTarifaVista['tarifa'] !== null;
              $seleccionTarifaVista = $eventoTarifaVista !== null && $eventoTarifaVista['tarifa'] !== null
                  ? (string) (int) $eventoTarifaVista['tarifa']
                  : 'auto';
              if (isset($seleccionesTarifaFormulario[$indiceTarifa]) &&
                  is_string($seleccionesTarifaFormulario[$indiceTarifa]) &&
                  ($seleccionesTarifaFormulario[$indiceTarifa] === 'auto' ||
                   asfalto_i2027_tarifa_valida($seleccionesTarifaFormulario[$indiceTarifa]))) {
                  $seleccionTarifaVista = $seleccionesTarifaFormulario[$indiceTarifa];
              }
            ?>
            <tr>
              <th scope="row">
                <?php echo asfalto_i2027_esc($clienteTarifa['nombre']); ?>
                <input type="hidden" name="clientes_tarifa[<?php echo $indiceTarifa; ?>]" value="<?php echo asfalto_i2027_esc($clienteTarifa['clave']); ?>">
              </th>
              <td>
                <?php if ($tieneTarifaPersonalizadaVista): ?>$<?php echo asfalto_i2027_num($eventoTarifaVista['tarifa']); ?>/t <span class="asphalt-i-rate-base">· personalizada</span><?php else: ?>Automática (regla vigente)<?php endif; ?>
              </td>
              <td>
                <select name="tarifas[<?php echo $indiceTarifa; ?>]" aria-label="Tarifa para <?php echo asfalto_i2027_esc($clienteTarifa['nombre']); ?>">
                  <option value="auto"<?php echo $seleccionTarifaVista === 'auto' ? ' selected' : ''; ?>>Automática (regla vigente)</option>
                  <?php foreach (array(35, 43, 45) as $tarifaOpcion): ?>
                  <option value="<?php echo $tarifaOpcion; ?>"<?php echo $seleccionTarifaVista === (string) $tarifaOpcion ? ' selected' : ''; ?>>MEZCLA <?php echo $tarifaOpcion; ?> · $<?php echo $tarifaOpcion; ?>/t</option>
                  <?php endforeach; ?>
                  <?php for ($tarifaOpcion = 60; $tarifaOpcion <= 95; $tarifaOpcion++): ?>
                  <option value="<?php echo $tarifaOpcion; ?>"<?php echo $seleccionTarifaVista === (string) $tarifaOpcion ? ' selected' : ''; ?>>OTROS · $<?php echo $tarifaOpcion; ?>/t</option>
                  <?php endfor; ?>
                </select>
              </td>
            </tr>
            <?php $indiceTarifa++; ?>
          <?php endforeach; ?>
          <?php if (empty($clientesTarifa)): ?><tr><td colspan="3" class="text-muted">No hay clientes con despachos APLICA en la Macro actual.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </form>

    <details class="asphalt-i-details mt-3">
      <summary>Historial de cambios de tarifa (<?php echo count($historialTarifas); ?>)</summary>
      <div class="asphalt-i-table-wrap">
        <table class="table table-sm table-hover asphalt-i-table">
          <thead><tr><th scope="col">Cliente</th><th scope="col">Vigente desde</th><th scope="col">Anterior</th><th scope="col">Nueva</th><th scope="col">Registrado por</th></tr></thead>
          <tbody>
          <?php foreach (array_reverse($historialTarifas) as $eventoTarifaHistorial): ?>
            <tr>
              <th scope="row"><?php echo asfalto_i2027_esc($eventoTarifaHistorial['cliente']); ?></th>
              <td><?php echo asfalto_i2027_esc(date('d/m/Y', strtotime($eventoTarifaHistorial['desde']))); ?></td>
              <td><?php echo isset($eventoTarifaHistorial['anterior_modo']) && $eventoTarifaHistorial['anterior_modo'] === 'auto' ? 'Automática (regla vigente)' : (isset($eventoTarifaHistorial['anterior']) && $eventoTarifaHistorial['anterior'] !== null ? '$' . asfalto_i2027_num($eventoTarifaHistorial['anterior']) . '/t' : 'Sin tarifa'); ?></td>
              <td><?php echo isset($eventoTarifaHistorial['nueva_modo']) && $eventoTarifaHistorial['nueva_modo'] === 'auto' ? 'Automática (regla vigente)' : (isset($eventoTarifaHistorial['nueva']) && $eventoTarifaHistorial['nueva'] !== null ? '$' . asfalto_i2027_num($eventoTarifaHistorial['nueva']) . '/t' : 'Sin tarifa'); ?></td>
              <td><?php echo asfalto_i2027_esc(isset($eventoTarifaHistorial['registrado_por']) ? $eventoTarifaHistorial['registrado_por'] : 'Administrador'); ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($historialTarifas)): ?><tr><td colspan="5" class="text-muted">Todavía no hay cambios registrados.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </details>
  </section>
  <?php endif; ?>

  <section class="asphalt-i-panel" aria-label="Filtros de fecha">
    <form method="get" class="asphalt-i-filters">
      <label>Desde<input type="date" name="desde" min="<?php echo asfalto_i2027_esc($fechaInicioPeriodo); ?>" value="<?php echo asfalto_i2027_esc($fechaDesde); ?>"></label>
      <label>Hasta<input type="date" name="hasta" min="<?php echo asfalto_i2027_esc($fechaInicioPeriodo); ?>" value="<?php echo asfalto_i2027_esc($fechaHasta); ?>"></label>
      <button type="submit" class="asphalt-i-button"><i class="fas fa-filter" aria-hidden="true"></i> Aplicar filtro</button>
    </form>
    <?php if ($errorFuente === ''): ?>
      <p class="asphalt-i-subtitle">El informe consolida el rango seleccionado e incluye abonos convertidos a Bs. por tasa BCV y la última relación histórica de CxC, separada del saldo del período.</p>
      <div class="asphalt-i-filter-actions">
        <a class="asphalt-i-button" href="<?php echo asfalto_i2027_esc($reportePdfUrl); ?>">Informe PDF</a>
        <a class="asphalt-i-button" href="<?php echo asfalto_i2027_esc($reporteExcelUrl); ?>">Informe Excel</a>
      </div>
    <?php endif; ?>
  </section>

  <section class="asphalt-i-kpis" aria-label="Indicadores de Asfalto">
    <article class="asphalt-i-kpi"><div class="asphalt-i-kpi-label">Toneladas aplicadas</div><div class="asphalt-i-kpi-value"><?php echo asfalto_i2027_num($volumenTotal); ?> t</div></article>
    <article class="asphalt-i-kpi"><div class="asphalt-i-kpi-label">Monto calculado</div><div class="asphalt-i-kpi-value">$<?php echo asfalto_i2027_num($montoTotal); ?></div></article>
    <article class="asphalt-i-kpi"><div class="asphalt-i-kpi-label">Clientes con despachos</div><div class="asphalt-i-kpi-value"><?php echo (int) $clientesActivos; ?></div></article>
    <article class="asphalt-i-kpi"><div class="asphalt-i-kpi-label">Despachos incluidos</div><div class="asphalt-i-kpi-value"><?php echo count($movimientos); ?></div></article>
  </section>
  <?php
    $cxcSemanalArea = 'Asfalto';
    $cxcSemanalId = 'asfalto';
    require __DIR__ . '/partials/cuentas_cobrar_semanal.php';
  ?>

  <section class="asphalt-i-panel" aria-labelledby="asphalt-i-charts-title">
    <h2 id="asphalt-i-charts-title">Panel analítico</h2>
    <p class="asphalt-i-subtitle">Gráficos de volumen, categorías, clientes e importes del rango filtrado.</p>
    <div class="asphalt-i-charts">
      <article class="asphalt-i-chart-card"><h3>Volumen mensual de asfalto</h3><div class="asphalt-i-chart"><canvas id="asphalt-i-chart-monthly" role="img" aria-label="Volumen mensual de asfalto en toneladas"></canvas></div></article>
      <article class="asphalt-i-chart-card"><h3>Volumen por categoría de mezcla</h3><div class="asphalt-i-chart"><canvas id="asphalt-i-chart-categories" role="img" aria-label="Distribución de toneladas por categoría de mezcla"></canvas></div></article>
      <article class="asphalt-i-chart-card"><h3>Principales clientes por volumen</h3><div class="asphalt-i-chart"><canvas id="asphalt-i-chart-clients" role="img" aria-label="Principales clientes por toneladas despachadas"></canvas></div></article>
      <article class="asphalt-i-chart-card"><h3>Despachos mensuales (USD)</h3><div class="asphalt-i-chart"><canvas id="asphalt-i-chart-amounts" role="img" aria-label="Importe mensual de despachos en dólares estadounidenses"></canvas></div></article>
    </div>
    <p id="asphalt-i-chart-status" class="asphalt-i-subtitle mt-3 mb-0" aria-live="polite"></p>
  </section>

  <section class="asphalt-i-panel" aria-labelledby="asphalt-i-category-title">
    <h2 id="asphalt-i-category-title">Resumen por categoría de mezcla</h2>
    <p class="asphalt-i-subtitle">Categorías de la relación de Asfalto; para OTROS 60–95 se usa la tarifa exacta asignada al despacho.</p>
    <div class="asphalt-i-table-wrap">
      <table class="table table-hover asphalt-i-table">
        <thead><tr><th scope="col">Categoría</th><?php foreach ($meses as $mes): ?><th scope="col" class="text-right"><?php echo asfalto_i2027_esc($mes['nombre']); ?> (t)</th><?php endforeach; ?><th scope="col" class="text-right">Total (t)</th><th scope="col" class="text-right">Importe ($)</th></tr></thead>
        <tbody>
        <?php foreach ($categorias as $nombre => $categoria): ?>
          <tr><th scope="row"><?php echo asfalto_i2027_esc($nombre); ?> <small class="text-muted"><?php echo asfalto_i2027_esc($categoria['tarifa']); ?></small></th>
          <?php foreach ($mesesClaves as $mesClave): ?><td class="text-right"><?php echo asfalto_i2027_num(isset($categoria['meses'][$mesClave]) ? $categoria['meses'][$mesClave] : 0); ?></td><?php endforeach; ?>
          <td class="text-right"><?php echo asfalto_i2027_num($categoria['volumen']); ?></td><td class="text-right">$<?php echo asfalto_i2027_num($categoria['monto']); ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr class="font-weight-bold"><th scope="row">Total</th><?php foreach ($meses as $mes): ?><td class="text-right"><?php echo asfalto_i2027_num($mes['volumen']); ?></td><?php endforeach; ?><td class="text-right"><?php echo asfalto_i2027_num($volumenTotal); ?></td><td class="text-right">$<?php echo asfalto_i2027_num($montoTotal); ?></td></tr></tfoot>
      </table>
    </div>
  </section>

  <section class="asphalt-i-panel" aria-labelledby="asphalt-i-client-title">
    <h2 id="asphalt-i-client-title">Relación de despachos por empresa</h2>
    <p class="asphalt-i-subtitle">La tarifa se aplica por cliente; los meses se ajustan al rango seleccionado.</p>
    <div class="asphalt-i-table-wrap">
      <table class="table table-hover asphalt-i-table">
        <thead><tr><th scope="col">Empresa</th><th scope="col">Categoría</th><th scope="col" class="text-right">P.U. ($/t)</th><?php foreach ($meses as $mes): ?><th scope="col" class="text-right"><?php echo asfalto_i2027_esc($mes['nombre']); ?> (t)</th><?php endforeach; ?><th scope="col" class="text-right">Total (t)</th><th scope="col" class="text-right">Importe ($)</th></tr></thead>
        <tbody>
        <?php foreach ($clientes as $cliente): ?>
          <tr><th scope="row"><?php echo asfalto_i2027_esc($cliente['nombre']); ?></th><td><?php echo $cliente['categoria'] !== null ? asfalto_i2027_esc($cliente['categoria']) : 'Sin tarifa'; ?></td><td class="text-right"><?php echo $cliente['tarifa'] !== null ? asfalto_i2027_num($cliente['tarifa']) : (!empty($cliente['tarifas']) ? 'Mixta' : '—'); ?></td>
          <?php foreach ($mesesClaves as $mesClave): ?><td class="text-right"><?php echo asfalto_i2027_num(isset($cliente['meses'][$mesClave]) ? $cliente['meses'][$mesClave] : 0); ?></td><?php endforeach; ?>
          <td class="text-right"><?php echo asfalto_i2027_num($cliente['volumen']); ?></td><td class="text-right"><?php echo empty($cliente['tarifas']) ? 'Pendiente' : (($cliente['tiene_sin_tarifa'] ? 'Parcial ' : '') . '$' . asfalto_i2027_num($cliente['monto'])); ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr class="font-weight-bold"><th scope="row" colspan="3">Total</th><?php foreach ($meses as $mes): ?><td class="text-right"><?php echo asfalto_i2027_num($mes['volumen']); ?></td><?php endforeach; ?><td class="text-right"><?php echo asfalto_i2027_num($volumenTotal); ?></td><td class="text-right">$<?php echo asfalto_i2027_num($montoTotal); ?></td></tr></tfoot>
      </table>
    </div>
  </section>

  <section class="asphalt-i-panel asphalt-i-details">
    <details>
      <summary>Ver detalle de los <?php echo count($movimientos); ?> despachos incluidos</summary>
      <div class="asphalt-i-table-wrap">
        <table class="table table-sm table-hover asphalt-i-table">
          <thead><tr><th scope="col">Fecha</th><th scope="col">Boleto</th><th scope="col">Cliente</th><th scope="col">Ente</th><th scope="col">Categoría</th><th scope="col" class="text-right">Toneladas</th><th scope="col" class="text-right">P.U. ($/t)</th><th scope="col" class="text-right">Monto ($)</th></tr></thead>
          <tbody>
          <?php foreach ($movimientos as $movimiento): ?>
            <tr><td><?php echo asfalto_i2027_esc(date('d/m/Y', strtotime($movimiento['fecha']))); ?></td><td><?php echo asfalto_i2027_esc($movimiento['boleto']); ?></td><td><?php echo asfalto_i2027_esc($movimiento['cliente']); ?></td><td><?php echo asfalto_i2027_esc($movimiento['ente']); ?></td><td><?php echo $movimiento['categoria'] !== null ? asfalto_i2027_esc($movimiento['categoria']) : 'Sin tarifa'; ?></td><td class="text-right"><?php echo asfalto_i2027_num($movimiento['cantidad']); ?></td><td class="text-right"><?php echo $movimiento['tarifa'] !== null ? asfalto_i2027_num($movimiento['tarifa']) : '—'; ?></td><td class="text-right"><?php echo $movimiento['tarifa'] !== null ? '$' . asfalto_i2027_num($movimiento['monto']) : 'Pendiente'; ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </details>
  </section>
  <?php endif; ?>
</main>

<footer class="asphalt-i-footer">
  <div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> · Asfalto Semestre I 2027.</p></div>
</footer>
<script src="../plugins/jQuery/jquery.min.js"></script>
<script src="../plugins/bootstrap/bootstrap.min.js"></script>
<?php if ($errorFuente === ''): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function () {
  'use strict';
  var status = document.getElementById('asphalt-i-chart-status');
  if (typeof Chart === 'undefined') {
    if (status) status.textContent = 'No se pudo cargar la librería de gráficos. Los datos tabulares siguen disponibles.';
    return;
  }

  var months = <?php echo json_encode($chartMeses, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var monthlyVolumes = <?php echo json_encode($chartVolumenes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var monthlyAmounts = <?php echo json_encode($chartMontos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var categories = <?php echo json_encode($chartCategorias, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var categoryVolumes = <?php echo json_encode($chartVolumenesCategorias, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var clients = <?php echo json_encode($chartNombresClientes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var clientVolumes = <?php echo json_encode($chartVolumenesClientes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var baseOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, grid: { color: '#edf0f3' } },
      x: { grid: { display: false } }
    }
  };
  var numberFormat = function (value) {
    return new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
  };
  var monthlyCanvas = document.getElementById('asphalt-i-chart-monthly');
  if (monthlyCanvas) new Chart(monthlyCanvas, {
    type: 'bar',
    data: { labels: months, datasets: [{ label: 'Toneladas', data: monthlyVolumes, backgroundColor: '#783e46cc', borderColor: '#783e46', borderWidth: 1, borderRadius: 4 }] },
    options: Object.assign({}, baseOptions, { plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (context) { return numberFormat(context.raw) + ' t'; } } } } })
  });
  var categoryCanvas = document.getElementById('asphalt-i-chart-categories');
  if (categoryCanvas) new Chart(categoryCanvas, {
    type: 'doughnut',
    data: { labels: categories, datasets: [{ data: categoryVolumes, backgroundColor: ['#783e46', '#be711a', '#36566f', '#009e73'], borderColor: '#fff', borderWidth: 2 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (context) { return context.label + ': ' + numberFormat(context.raw) + ' t'; } } } } }
  });
  var clientCanvas = document.getElementById('asphalt-i-chart-clients');
  if (clientCanvas) new Chart(clientCanvas, {
    type: 'bar',
    data: { labels: clients, datasets: [{ label: 'Toneladas', data: clientVolumes, backgroundColor: '#be711acc', borderColor: '#be711a', borderWidth: 1, borderRadius: 4 }] },
    options: Object.assign({}, baseOptions, {
      indexAxis: 'y',
      scales: {
        x: { type: 'linear', beginAtZero: true, grid: { color: '#edf0f3' } },
        y: { type: 'category', grid: { display: false } }
      },
      plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (context) { return numberFormat(context.raw) + ' t'; } } } }
    })
  });
  var amountCanvas = document.getElementById('asphalt-i-chart-amounts');
  if (amountCanvas) new Chart(amountCanvas, {
    type: 'line',
    data: { labels: months, datasets: [{ label: 'USD', data: monthlyAmounts, borderColor: '#36566f', backgroundColor: 'rgba(54,86,111,.12)', fill: true, tension: .25 }] },
    options: Object.assign({}, baseOptions, { plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (context) { return '$' + numberFormat(context.raw); } } } } })
  });
})();
</script>
<?php endif; ?>
</body>
</html>
