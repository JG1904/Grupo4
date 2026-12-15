<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../bd/agregados_importador.php';
require_once __DIR__ . '/../bd/cuentas_cobrar_dashboard.php';
require_once __DIR__ . '/../bd/cuentas_cobrar_reporte.php';
require_once __DIR__ . '/../bd/tasa_historica.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/agregados_movimientos.php');
    exit;
}

const AGREGADOS_MOVIMIENTO_DESDE = '2026-11-11';

function agregados_mov_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function agregados_mov_fecha_valida($value)
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }
    $parts = explode('-', $value);
    return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

function agregados_mov_normalizar($value)
{
    $text = trim((string) $value);
    if (function_exists('iconv')) {
        $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
    }
    return strtoupper(preg_replace('/\s+/', ' ', $text));
}

function agregados_mov_es_agregados($movement)
{
    $material = trim((string) ($movement['material'] ?? ''));
    $concepto = agregados_mov_normalizar($movement['concepto'] ?? '');
    return $material !== '' && !in_array($concepto, array('ABONO', 'DESCUENTO'), true);
}

function agregados_mov_clasificacion($movement)
{
    $cliente = agregados_mov_normalizar($movement['cliente'] ?? '');
    if (agregados_importador::esMovimientoCruce($movement)) {
        return 'cruce';
    }
    if (strpos($cliente, 'GUAMASIRE SAQUE MATE GRUESO') !== false) {
        return 'incobrable';
    }
    if ($cliente === 'ANULADA') {
        return 'anulada';
    }
    return 'normal';
}

function agregados_mov_clasificacion_nombre($classification)
{
    $labels = array(
        'normal' => 'Normal',
        'incobrable' => 'Cuenta incobrable',
        'cruce' => 'Cruce',
        'anulada' => 'Anulada'
    );
    return isset($labels[$classification]) ? $labels[$classification] : 'Sin clasificar';
}

function agregados_mov_es_descuento_explicito($movement)
{
    return agregados_mov_normalizar($movement['concepto'] ?? '') === 'DESCUENTO' &&
        agregados_mov_normalizar($movement['tipo_abono'] ?? '') !== 'DESCUENTO ZELLE';
}

function agregados_mov_es_abono_usd_efectivo_zelle($movement)
{
    $canal = agregados_mov_normalizar(implode(' ', array(
        (string) ($movement['banco'] ?? ''),
        (string) ($movement['tipo_abono'] ?? ''),
        (string) ($movement['concepto'] ?? '')
    )));
    if (strpos($canal, 'ZELLE') === false && strpos($canal, 'EFECTIVO') === false) {
        return false;
    }

    $divisa = preg_replace('/[^A-Z0-9]/', '', agregados_mov_normalizar($movement['divisa'] ?? ''));
    return !in_array($divisa, array('BS', 'VES', 'BOLIVAR', 'BOLIVARES', 'BSF'), true);
}

function agregados_mov_agrupar($movements, $field)
{
    $groups = array();
    foreach ($movements as $movement) {
        $label = trim((string) ($movement[$field] ?? ''));
        $label = $label !== '' ? $label : 'Sin dato';
        $key = agregados_mov_normalizar($label);
        if (!isset($groups[$key])) {
            $groups[$key] = array(
                'label' => $label,
                'count' => 0,
                'volume' => 0.0,
                'dispatch_usd' => 0.0
            );
        }
        $groups[$key]['count']++;
        if (agregados_mov_es_agregados($movement) &&
            $movement['cantidad'] !== null && $movement['cantidad'] !== '') {
            $groups[$key]['volume'] += (float) $movement['cantidad'];
        }
        if ($movement['monto_despacho'] !== null && $movement['monto_despacho'] !== '') {
            $groups[$key]['dispatch_usd'] += (float) $movement['monto_despacho'];
        }
    }

    $groups = array_values($groups);
    usort($groups, function ($left, $right) {
        if ($left['volume'] === $right['volume']) {
            return strcasecmp($left['label'], $right['label']);
        }
        return $right['volume'] <=> $left['volume'];
    });
    return $groups;
}

function agregados_mov_numero($value, $decimals = 2)
{
    if ($value === null || $value === '') {
        return '—';
    }
    return number_format((float) $value, $decimals, ',', '.');
}

function agregados_mov_money($value, $currency)
{
    return $value === null || $value === ''
        ? '—'
        : $currency . ' ' . agregados_mov_numero($value);
}

function agregados_mov_csv_value($value, $text = false)
{
    $value = (string) ($value ?? '');
    if ($text && preg_match('/^\s*[=+\-@]/', $value)) {
        return "'" . $value;
    }
    return $value;
}

if (!isset($_SESSION['agregados_movimientos_csrf'])) {
    $_SESSION['agregados_movimientos_csrf'] = bin2hex(random_bytes(32));
}

$connection = (new cone())->connect();
$cuentasCobrarResumen = null;
$cuentasCobrarError = '';
try {
    $cuentasCobrarResumen = acm_cxc_dashboard_resumen('agregados', '2026-II', $connection);
} catch (Throwable $error) {
    error_log('No se pudo cargar el resumen de cuentas por cobrar de agregados: ' . $error->getMessage());
    $cuentasCobrarError = $error->getMessage();
}
$importador = new agregados_importador($connection);
$mensaje = '';
$tipoMensaje = 'info';
$selectedImport = isset($_GET['lote']) && is_string($_GET['lote']) ? trim($_GET['lote']) : '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['importar_agregados'])) {
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!$esAdministrador) {
        http_response_code(403);
        $mensaje = 'Solo una persona administradora puede importar movimientos.';
        $tipoMensaje = 'danger';
    } elseif (!hash_equals($_SESSION['agregados_movimientos_csrf'], $csrf)) {
        $mensaje = 'La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.';
        $tipoMensaje = 'danger';
    } else {
        $uploads = array(
            'movimientos' => array('file' => isset($_FILES['archivo_movimientos']) ? $_FILES['archivo_movimientos'] : null, 'label' => 'libro de movimientos'),
            'apu' => array('file' => isset($_FILES['archivo_precios']) ? $_FILES['archivo_precios'] : null, 'label' => 'libro APU')
        );
        $validUploads = array();
        $uploadError = '';
        foreach ($uploads as $key => $uploadInfo) {
            $upload = $uploadInfo['file'];
            if ($upload === null) {
                continue;
            }
            if (!is_array($upload) || !isset($upload['error'])) {
                $uploadError = 'No se pudo verificar la carga del ' . $uploadInfo['label'] . '.';
                break;
            }
            if ((int) $upload['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ((int) $upload['error'] !== UPLOAD_ERR_OK) {
                $erroresCarga = array(
                    UPLOAD_ERR_INI_SIZE => 'supera el límite permitido por el servidor',
                    UPLOAD_ERR_FORM_SIZE => 'supera el límite permitido por el formulario',
                    UPLOAD_ERR_PARTIAL => 'se cargó parcialmente',
                    UPLOAD_ERR_NO_TMP_DIR => 'no tiene un directorio temporal disponible',
                    UPLOAD_ERR_CANT_WRITE => 'no se pudo guardar en el servidor',
                    UPLOAD_ERR_EXTENSION => 'fue bloqueado por el servidor'
                );
                $detalleError = isset($erroresCarga[(int) $upload['error']])
                    ? $erroresCarga[(int) $upload['error']]
                    : 'falló por un error desconocido';
                $uploadError = 'La carga del ' . $uploadInfo['label'] . ' ' . $detalleError . '.';
                break;
            }
            if (!isset($upload['tmp_name'], $upload['name'], $upload['size']) ||
                !is_uploaded_file($upload['tmp_name'])) {
                $uploadError = 'El ' . $uploadInfo['label'] . ' no es una carga válida.';
                break;
            }
            if (!in_array(strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)), array('xlsx', 'xlsm'), true)) {
                $uploadError = 'Solo se aceptan libros .xlsx o .xlsm.';
                break;
            }
            if ((int) $upload['size'] > 20 * 1024 * 1024) {
                $uploadError = 'Cada libro debe pesar como máximo 20 MB.';
                break;
            }
            $validUploads[$key] = $upload;
        }

        if ($uploadError !== '') {
            $mensaje = $uploadError;
            $tipoMensaje = 'danger';
        } elseif (count($validUploads) === 0) {
            $mensaje = 'Selecciona al menos el libro de movimientos o el APU.';
            $tipoMensaje = 'danger';
        } else {
            try {
                $upload = isset($validUploads['movimientos']) ? $validUploads['movimientos'] : null;
                $priceUpload = isset($validUploads['apu']) ? $validUploads['apu'] : null;
                $result = $importador->importar(
                    $upload === null ? null : $upload['tmp_name'],
                    $upload === null ? null : $upload['name'],
                    $priceUpload === null ? null : $priceUpload['tmp_name'],
                    $priceUpload === null ? null : $priceUpload['name'],
                    isset($usuario['cedula']) ? (string) $usuario['cedula'] : '0'
                );
                $detallesImportados = array();
                if ($result['registros'] > 0) {
                    $detallesImportados[] = $result['registros'] . ' movimientos válidos desde el 11/11/2026';
                }
                if ($result['apus'] > 0) {
                    $detallesImportados[] = $result['apus'] . ' referencias APU';
                }
                $mensaje = 'Lote ' . $result['id'] . ': se importaron ' . implode(' y ', $detallesImportados) . '.';
                $tipoMensaje = 'success';
                $_SESSION['agregados_movimientos_flash'] = array(
                    'mensaje' => $mensaje,
                    'tipo' => $tipoMensaje
                );
                header('Location: agregados_movimientos.php?lote=' . rawurlencode((string) $result['id']));
                exit;
            } catch (Throwable $exception) {
                error_log('Error al importar movimientos de agregados: ' . $exception->getMessage());
                $mensaje = $exception->getMessage();
                $tipoMensaje = 'danger';
            }
        }
    }
}

if (isset($_SESSION['agregados_movimientos_flash']) && is_array($_SESSION['agregados_movimientos_flash'])) {
    $mensaje = (string) ($_SESSION['agregados_movimientos_flash']['mensaje'] ?? '');
    $tipoMensaje = (string) ($_SESSION['agregados_movimientos_flash']['tipo'] ?? 'info');
    unset($_SESSION['agregados_movimientos_flash']);
}

$importaciones = array();
$datosImportacion = array('movimientos' => array(), 'apus' => array());
$errorConsulta = '';
try {
    $importaciones = $importador->obtenerImportaciones();
    $availableImports = array();
    foreach ($importaciones as $importacion) {
        $availableImports[(string) $importacion['id']] = true;
    }
    if ($selectedImport === '' || !isset($availableImports[$selectedImport])) {
        $selectedImport = count($importaciones) > 0 ? (string) $importaciones[0]['id'] : '';
    }
    if ($selectedImport !== '') {
        $datosImportacion = $importador->obtenerDatosImportacion($selectedImport);
    }
} catch (Throwable $exception) {
    error_log('Error al consultar movimientos de agregados: ' . $exception->getMessage());
    $errorConsulta = 'No se pudieron cargar los movimientos. Verifica que la migración del módulo haya sido aplicada.';
}

$startDate = isset($_GET['desde']) && is_string($_GET['desde']) ? trim($_GET['desde']) : AGREGADOS_MOVIMIENTO_DESDE;
$endDate = isset($_GET['hasta']) && is_string($_GET['hasta']) ? trim($_GET['hasta']) : '';
$search = isset($_GET['buscar']) && is_string($_GET['buscar']) ? trim($_GET['buscar']) : '';
$conceptFilter = isset($_GET['concepto']) && is_string($_GET['concepto']) ? trim($_GET['concepto']) : '';
$materialFilter = isset($_GET['material']) && is_string($_GET['material']) ? trim($_GET['material']) : '';
$classificationOptions = array('actual', 'normal', 'incobrable', 'cruce', 'anulada', 'todas');
$classificationFilter = isset($_GET['clasificacion']) && is_string($_GET['clasificacion']) &&
    in_array($_GET['clasificacion'], $classificationOptions, true)
    ? $_GET['clasificacion']
    : 'actual';
$filterWarnings = array();
$invalidDateRange = false;

if (!agregados_mov_fecha_valida($startDate)) {
    $startDate = AGREGADOS_MOVIMIENTO_DESDE;
    $filterWarnings[] = 'La fecha inicial no era válida; se usó el 11/11/2026.';
} elseif ($startDate < AGREGADOS_MOVIMIENTO_DESDE) {
    $startDate = AGREGADOS_MOVIMIENTO_DESDE;
    $filterWarnings[] = 'El período comienza el 11/11/2026; se ajustó la fecha inicial.';
}
if ($endDate !== '' && !agregados_mov_fecha_valida($endDate)) {
    $endDate = '';
    $filterWarnings[] = 'La fecha final no era válida; se muestra hasta la última fecha cargada.';
}
if ($endDate !== '' && $endDate < $startDate) {
    $filterWarnings[] = 'La fecha final no puede ser anterior a la fecha inicial.';
    $invalidDateRange = true;
}
$filterError = implode(' ', $filterWarnings);

$concepts = array();
$materials = array();
$latestMovementDate = '';
foreach ($datosImportacion['movimientos'] as $movement) {
    $date = (string) ($movement['fecha'] ?? '');
    if ($date === '' || $date < AGREGADOS_MOVIMIENTO_DESDE) {
        continue;
    }
    if ($date > $latestMovementDate) {
        $latestMovementDate = $date;
    }
    $concept = trim((string) ($movement['concepto'] ?? ''));
    $material = trim((string) ($movement['material'] ?? ''));
    if ($concept !== '') {
        $concepts[agregados_mov_normalizar($concept)] = $concept;
    }
    if ($material !== '') {
        $materials[agregados_mov_normalizar($material)] = $material;
    }
}
asort($concepts);
asort($materials);

$filteredMovements = array();
$allClassifiedMovements = array();
$classificationCounts = array('normal' => 0, 'incobrable' => 0, 'cruce' => 0, 'anulada' => 0);
if (!$invalidDateRange) {
    foreach ($datosImportacion['movimientos'] as $movement) {
        $date = (string) ($movement['fecha'] ?? '');
        if ($date === '' || $date < AGREGADOS_MOVIMIENTO_DESDE ||
            $date < $startDate || ($endDate !== '' && $date > $endDate)) {
            continue;
        }
        if ($conceptFilter !== '' && agregados_mov_normalizar($movement['concepto']) !== $conceptFilter) {
            continue;
        }
        if ($materialFilter !== '' && agregados_mov_normalizar($movement['material']) !== $materialFilter) {
            continue;
        }
        if ($search !== '') {
            $haystack = agregados_mov_normalizar(implode(' ', array(
                $movement['boleta'], $movement['cliente'], $movement['concepto'],
                $movement['material'], $movement['banco'], $movement['referencia'],
                $movement['obra'], $movement['observacion']
            )));
            if (strpos($haystack, agregados_mov_normalizar($search)) === false) {
                continue;
            }
        }
        $classification = agregados_mov_clasificacion($movement);
        $classificationCounts[$classification]++;
        $movement['clasificacion'] = $classification;
        $allClassifiedMovements[] = $movement;
        if ($classification === 'cruce' || $classification === 'anulada') {
            continue;
        }
        $filteredMovements[] = $movement;
    }
}

$detailMovements = $classificationFilter === 'actual'
    ? $filteredMovements
    : array_values(array_filter($allClassifiedMovements, function ($movement) use ($classificationFilter) {
        return $classificationFilter === 'todas' || $movement['clasificacion'] === $classificationFilter;
    }));
$detailHeading = array(
    'actual' => 'Movimientos normales e incobrables',
    'normal' => 'Movimientos normales',
    'incobrable' => 'Cuentas incobrables',
    'cruce' => 'Movimientos de cruce',
    'anulada' => 'Movimientos anulados',
    'todas' => 'Movimientos de todas las clasificaciones'
);

$analysisMovements = array_values(array_filter($filteredMovements, function ($movement) {
    return ($movement['clasificacion'] ?? 'normal') === 'normal';
}));

$agregadosAbonoEsUsd = function ($movement) {
    $montoUsd = is_numeric($movement['monto_abono'] ?? null)
        ? (float) $movement['monto_abono']
        : 0.0;
    $divisa = preg_replace('/[^A-Z0-9]/', '', agregados_mov_normalizar($movement['divisa'] ?? ''));
    return $montoUsd > 0 && !in_array($divisa, array('BS', 'VES', 'BOLIVAR', 'BOLIVARES', 'BOLIVARIANO'), true);
};
$fechasAbonosParaTasa = array();
if (!$invalidDateRange) {
    foreach ($datosImportacion['movimientos'] as $movement) {
        $fechaAbono = (string) ($movement['fecha'] ?? '');
        $clasificacionAbono = agregados_mov_clasificacion($movement);
        if (agregados_mov_fecha_valida($fechaAbono)
            && $fechaAbono >= AGREGADOS_MOVIMIENTO_DESDE
            && $fechaAbono >= $startDate
            && ($endDate === '' || $fechaAbono <= $endDate)
            && $clasificacionAbono !== 'cruce'
            && $clasificacionAbono !== 'anulada'
            && !agregados_mov_es_descuento_explicito($movement)
            && $agregadosAbonoEsUsd($movement)) {
            $fechasAbonosParaTasa[] = $fechaAbono;
        }
    }
}
$fechasAbonosParaTasa = array_values(array_unique($fechasAbonosParaTasa));
$tasasAbonosPorFecha = array();
$fechasAbonosSinTasa = array();
if (!empty($fechasAbonosParaTasa)) {
    $resultadoTasasAbonos = consultar_tasas_bcv_historicas($fechasAbonosParaTasa);
    if (!empty($resultadoTasasAbonos['ok'])) {
        $tasasAbonosPorFecha = $resultadoTasasAbonos['tasas'];
    } else {
        $fechasAbonosSinTasa = $fechasAbonosParaTasa;
    }
    $fechasAbonosSinTasa = array_values(array_diff($fechasAbonosSinTasa, array_keys($tasasAbonosPorFecha)));
}

$usdSettlementGroups = array();
$unassignedUsdPaymentRows = 0;
if (!$invalidDateRange) {
    foreach ($datosImportacion['movimientos'] as $movement) {
        $date = (string) ($movement['fecha'] ?? '');
        if ($date === '' || $date < $startDate || ($endDate !== '' && $date > $endDate)) {
            continue;
        }
        if (agregados_mov_clasificacion($movement) !== 'normal') {
            continue;
        }
        $paymentAmount = $movement['monto_abono'] === null ? 0.0 : (float) $movement['monto_abono'];
        $isUsdPayment = $paymentAmount > 0 && agregados_mov_es_abono_usd_efectivo_zelle($movement);
        $client = trim((string) ($movement['cliente'] ?? ''));
        $clientKey = agregados_mov_normalizar($client);
        if ($clientKey === '') {
            if ($isUsdPayment) {
                $unassignedUsdPaymentRows++;
            }
            continue;
        }

        if (!isset($usdSettlementGroups[$clientKey])) {
            $usdSettlementGroups[$clientKey] = array(
                'cliente' => $client,
                'despacho_usd' => 0.0,
                'despachos' => array(),
                'abono_usd' => 0.0,
                'abonos' => array()
            );
        }

        if (!agregados_mov_es_descuento_explicito($movement) &&
            $movement['monto_despacho'] !== null && $movement['monto_despacho'] !== '') {
            $dispatchAmount = (float) $movement['monto_despacho'];
            if ($dispatchAmount != 0.0) {
                $usdSettlementGroups[$clientKey]['despacho_usd'] += $dispatchAmount;
                $usdSettlementGroups[$clientKey]['despachos'][] = array(
                    'fecha' => $date,
                    'monto' => $dispatchAmount
                );
            }
        }
        if ($isUsdPayment) {
            $usdSettlementGroups[$clientKey]['abono_usd'] += $paymentAmount;
            $usdSettlementGroups[$clientKey]['abonos'][] = array(
                'fecha' => $date,
                'monto' => $paymentAmount
            );
        }
    }
}

$usdSettlementClients = array_values(array_filter($usdSettlementGroups, function ($group) {
    return count($group['abonos']) > 0;
}));
usort($usdSettlementClients, function ($left, $right) {
    return strcasecmp($left['cliente'], $right['cliente']);
});

$summary = array(
    'count' => count($analysisMovements),
    'volume' => 0.0,
    'volume_rows' => 0,
    'dispatch_usd' => 0.0,
    'dispatch_rows' => 0,
    'credit_usd' => 0.0,
    'credit_usd_rows' => 0,
    'credit_bs' => 0.0,
    'credit_bs_rows' => 0,
    'credit_bs_equivalente_bcv' => 0.0,
    'credit_bs_bcv_rows' => 0
);
$despachosDetalle = array();
$abonosDetalle = array();
foreach ($analysisMovements as $movement) {
    if (agregados_mov_es_agregados($movement) &&
        $movement['cantidad'] !== null && $movement['cantidad'] !== '') {
        $summary['volume'] += (float) $movement['cantidad'];
        $summary['volume_rows']++;
    }
    if ($movement['monto_despacho'] !== null && $movement['monto_despacho'] !== '') {
        $summary['dispatch_usd'] += (float) $movement['monto_despacho'];
        $summary['dispatch_rows']++;
        $despachosDetalle[] = array(
            'fecha' => (string) ($movement['fecha'] ?? ''),
            'cliente' => trim((string) ($movement['cliente'] ?? '')) ?: 'Sin cliente',
            'boleta' => trim((string) ($movement['boleta'] ?? '')),
            'detalle' => trim(implode(' · ', array_filter(array(
                (string) ($movement['concepto'] ?? ''),
                (string) ($movement['material'] ?? ''),
                (string) ($movement['obra'] ?? '')
            )))),
            'cantidad' => is_numeric($movement['cantidad'] ?? null) ? (float) $movement['cantidad'] : null,
            'monto_usd' => (float) $movement['monto_despacho']
        );
    }
    $montoAbonoUsd = is_numeric($movement['monto_abono'] ?? null)
        ? (float) $movement['monto_abono']
        : 0.0;
    $montoAbonoBs = is_numeric($movement['monto_bs'] ?? null)
        ? (float) $movement['monto_bs']
        : 0.0;
    $fechaAbono = (string) ($movement['fecha'] ?? '');
    $tasaBcv = $agregadosAbonoEsUsd($movement) && isset($tasasAbonosPorFecha[$fechaAbono])
        ? (float) $tasasAbonosPorFecha[$fechaAbono]
        : null;
    $equivalenteBcvBs = $tasaBcv !== null ? $montoAbonoUsd * $tasaBcv : null;
    $montoBsResumen = $montoAbonoBs > 0 ? $montoAbonoBs : $equivalenteBcvBs;
    if ($equivalenteBcvBs !== null) {
        $summary['credit_bs_equivalente_bcv'] += $equivalenteBcvBs;
        $summary['credit_bs_bcv_rows']++;
    }
    if ($montoAbonoUsd > 0) {
        $summary['credit_usd'] += $montoAbonoUsd;
        $summary['credit_usd_rows']++;
    }
    if ($montoAbonoBs > 0) {
        $summary['credit_bs'] += $montoAbonoBs;
        $summary['credit_bs_rows']++;
    } elseif ($equivalenteBcvBs !== null) {
        $summary['credit_bs'] += $equivalenteBcvBs;
        $summary['credit_bs_rows']++;
    }
    if ($montoAbonoUsd > 0 || $montoAbonoBs > 0) {
        $referenciaAbono = trim(implode(' · ', array_filter(array(
            trim((string) ($movement['boleta'] ?? '')) !== '' ? 'Boleta ' . trim((string) $movement['boleta']) : '',
            (string) ($movement['banco'] ?? ''),
            (string) ($movement['referencia'] ?? '')
        ))));
        $abonosDetalle[] = array(
            'fecha' => $fechaAbono,
            'cliente' => trim((string) ($movement['cliente'] ?? '')) ?: 'Sin cliente',
            'referencia' => $referenciaAbono !== '' ? $referenciaAbono : 'Sin referencia registrada',
            'monto_usd' => $montoAbonoUsd > 0 ? $montoAbonoUsd : null,
            'monto_bs_fuente' => $montoAbonoBs > 0 ? $montoAbonoBs : null,
            'tasa_bcv' => $tasaBcv,
            'equivalente_bcv_bs' => $equivalenteBcvBs,
            'monto_bs_resumen' => $montoBsResumen,
            'metodo_bs' => $montoAbonoBs > 0 ? 'Monto Bs. registrado' : ($equivalenteBcvBs !== null ? 'USD × tasa BCV' : 'Sin tasa BCV')
        );
    }
}
usort($despachosDetalle, function ($left, $right) {
    $ordenFecha = strcmp((string) $left['fecha'], (string) $right['fecha']);
    return $ordenFecha !== 0 ? $ordenFecha : strcasecmp($left['cliente'], $right['cliente']);
});
usort($abonosDetalle, function ($left, $right) {
    $ordenFecha = strcmp((string) $left['fecha'], (string) $right['fecha']);
    return $ordenFecha !== 0 ? $ordenFecha : strcasecmp((string) $left['cliente'], (string) $right['cliente']);
});

$monthlyStats = array();
foreach ($analysisMovements as $movement) {
    $monthKey = substr((string) $movement['fecha'], 0, 7);
    if (!isset($monthlyStats[$monthKey])) {
        $monthlyStats[$monthKey] = array(
            'label' => date('m/Y', strtotime($movement['fecha'])),
            'volume' => 0.0,
            'dispatch_usd' => 0.0,
            'count' => 0
        );
    }
    $monthlyStats[$monthKey]['count']++;
    if (agregados_mov_es_agregados($movement) && $movement['cantidad'] !== null && $movement['cantidad'] !== '') {
        $monthlyStats[$monthKey]['volume'] += (float) $movement['cantidad'];
    }
    if ($movement['monto_despacho'] !== null && $movement['monto_despacho'] !== '') {
        $monthlyStats[$monthKey]['dispatch_usd'] += (float) $movement['monto_despacho'];
    }
}
ksort($monthlyStats);
$monthlyStats = array_values($monthlyStats);
$clientStats = agregados_mov_agrupar($analysisMovements, 'cliente');
$workStats = agregados_mov_agrupar($analysisMovements, 'obra');
$materialStats = agregados_mov_agrupar($analysisMovements, 'material');

$quality = array(
    'missing_ticket' => 0,
    'missing_client' => 0,
    'missing_quantity' => 0,
    'payments_without_details' => 0,
    'duplicate_rows' => 0
);
$movementFingerprints = array();
foreach ($analysisMovements as $movement) {
    if (trim((string) ($movement['boleta'] ?? '')) === '') {
        $quality['missing_ticket']++;
    }
    if (trim((string) ($movement['cliente'] ?? '')) === '') {
        $quality['missing_client']++;
    }
    if (agregados_mov_es_agregados($movement) &&
        ($movement['cantidad'] === null || $movement['cantidad'] === '')) {
        $quality['missing_quantity']++;
    }
    $hasPayment = ($movement['monto_abono'] !== null && (float) $movement['monto_abono'] != 0.0) ||
        ($movement['monto_bs'] !== null && (float) $movement['monto_bs'] != 0.0);
    if ($hasPayment &&
        (trim((string) ($movement['banco'] ?? '')) === '' ||
         trim((string) ($movement['referencia'] ?? '')) === '')) {
        $quality['payments_without_details']++;
    }

    $fingerprintFields = array(
        'fecha', 'boleta', 'cliente', 'concepto', 'material',
        'cantidad', 'precio_unitario', 'monto_despacho', 'monto_abono', 'monto_bs'
    );
    $fingerprint = array();
    foreach ($fingerprintFields as $field) {
        $fingerprint[] = agregados_mov_normalizar((string) ($movement[$field] ?? ''));
    }
    if (implode('|', $fingerprint) !== '') {
        $fingerprintKey = hash('sha256', implode('|', $fingerprint));
        $movementFingerprints[$fingerprintKey] = ($movementFingerprints[$fingerprintKey] ?? 0) + 1;
    }
}
foreach ($movementFingerprints as $copies) {
    if ($copies > 1) {
        $quality['duplicate_rows'] += $copies - 1;
    }
}

$selectedImportInfo = null;
foreach ($importaciones as $importacion) {
    if ((string) $importacion['id'] === $selectedImport) {
        $selectedImportInfo = $importacion;
        break;
    }
}
$priceReferenceCount = count($datosImportacion['apus']);
$qualityLabels = array(
    'missing_ticket' => 'Sin número de boleta',
    'missing_client' => 'Sin cliente',
    'missing_quantity' => 'Agregado sin cantidad',
    'payments_without_details' => 'Abono sin banco o referencia',
    'duplicate_rows' => 'Filas idénticas posibles'
);
$qualityNotes = array();
foreach ($qualityLabels as $key => $label) {
    if ($quality[$key] > 0) {
        $qualityNotes[] = $label . ': ' . $quality[$key];
    }
}
$cxcSemanalFilas = array();
$cxcSemanalFechasInvalidas = 0;
if (!$invalidDateRange) {
    foreach ($datosImportacion['movimientos'] as $movement) {
        $fecha = (string) ($movement['fecha'] ?? '');
        if (!agregados_mov_fecha_valida($fecha)) {
            $tieneDespacho = is_numeric($movement['monto_despacho'] ?? null) && (float) $movement['monto_despacho'] > 0;
            $tieneAbono = (is_numeric($movement['monto_abono'] ?? null) && (float) $movement['monto_abono'] > 0) ||
                (is_numeric($movement['monto_bs'] ?? null) && (float) $movement['monto_bs'] > 0);
            if ($tieneDespacho || $tieneAbono) {
                $cxcSemanalFechasInvalidas++;
            }
            continue;
        }
        if ($fecha < AGREGADOS_MOVIMIENTO_DESDE || $fecha < $startDate || ($endDate !== '' && $fecha > $endDate)) {
            continue;
        }
        $clasificacion = agregados_mov_clasificacion($movement);
        if ($clasificacion === 'cruce' || $clasificacion === 'anulada' || agregados_mov_es_descuento_explicito($movement)) {
            continue;
        }

        $clienteFuente = trim((string) ($movement['cliente'] ?? ''));
        $cliente = $clienteFuente !== '' ? $clienteFuente : 'Sin cliente';
        $montoDespacho = is_numeric($movement['monto_despacho'] ?? null)
            ? (float) $movement['monto_despacho']
            : 0.0;
        if ($montoDespacho > 0) {
            $detalleDespacho = trim(implode(' · ', array_filter(array(
                (string) ($movement['concepto'] ?? ''),
                (string) ($movement['material'] ?? ''),
                is_numeric($movement['cantidad'] ?? null) ? number_format((float) $movement['cantidad'], 3, ',', '.') . ' m³' : ''
            ))));
            $cxcSemanalFilas[] = array(
                'tipo' => 'despacho',
                'fecha' => $fecha,
                'boleta' => trim((string) ($movement['boleta'] ?? '')),
                'cliente' => $cliente,
                'cliente_clave' => $clienteFuente !== '' ? agregados_mov_normalizar($clienteFuente) : '',
                'detalle' => $detalleDespacho,
                'referencia' => '',
                'monto_usd' => $montoDespacho,
                'monto_bs' => null,
                'monto_bs_tipo' => '',
                'tasa_bcv' => null
            );
        }

        $montoAbonoUsd = is_numeric($movement['monto_abono'] ?? null)
            ? (float) $movement['monto_abono']
            : 0.0;
        $montoAbonoBsFuente = is_numeric($movement['monto_bs'] ?? null)
            ? (float) $movement['monto_bs']
            : 0.0;
        if ($montoAbonoUsd > 0 || $montoAbonoBsFuente > 0) {
            $tasaAbono = isset($tasasAbonosPorFecha[$fecha])
                ? (float) $tasasAbonosPorFecha[$fecha]
                : null;
            $montoAbonoBs = $montoAbonoBsFuente > 0
                ? $montoAbonoBsFuente
                : ($tasaAbono !== null ? $montoAbonoUsd * $tasaAbono : null);
            $cxcSemanalFilas[] = array(
                'tipo' => 'abono',
                'fecha' => $fecha,
                'boleta' => trim((string) ($movement['boleta'] ?? '')),
                'cliente' => $cliente,
                'cliente_clave' => $clienteFuente !== '' ? agregados_mov_normalizar($clienteFuente) : '',
                'detalle' => '',
                'referencia' => trim(implode(' · ', array_filter(array(
                    (string) ($movement['banco'] ?? ''),
                    (string) ($movement['referencia'] ?? ''),
                    (string) ($movement['divisa'] ?? '')
                )))),
                'monto_usd' => $montoAbonoUsd > 0 ? $montoAbonoUsd : null,
                'monto_bs' => $montoAbonoBs,
                'monto_bs_tipo' => $montoAbonoBsFuente > 0 ? 'Monto Bs. registrado' : ($tasaAbono !== null ? 'USD × tasa BCV' : ''),
                'tasa_bcv' => $tasaAbono
            );
        }
    }
}

$cxcSemanalResultado = acm_cxc_semanal_resumir_por_cliente($cxcSemanalFilas);
$cxcSemanalResultado['fechas_invalidas'] += $cxcSemanalFechasInvalidas;
$cxcSemanalArea = 'Agregados';
$cxcSemanalId = 'agregados';
$cxcSemanalModoCliente = true;
$cxcSemanalNota = 'Por cliente y semana: CxC = máximo(despachado USD − abonado USD, 0). Los abonos se comparan solo dentro de la misma semana y no compensan despachos de otros clientes o semanas.';

$reporteMovimientos = array();
foreach ($allClassifiedMovements as $movement) {
    $reporteMovimientos[] = array(
        'fecha' => (string) ($movement['fecha'] ?? ''),
        'cliente' => (string) ($movement['cliente'] ?? ''),
        'detalle' => trim(implode(' · ', array_filter(array(
            (string) ($movement['concepto'] ?? ''),
            (string) ($movement['material'] ?? '')
        )))),
        'cantidad' => agregados_mov_es_agregados($movement) && is_numeric($movement['cantidad'] ?? null)
            ? (float) $movement['cantidad']
            : 0.0,
        'facturado_usd' => is_numeric($movement['monto_despacho'] ?? null)
            ? (float) $movement['monto_despacho']
            : 0.0,
        'clasificacion' => (string) ($movement['clasificacion'] ?? 'normal')
    );
}
$reporteAbonos = array();
foreach ($abonosDetalle as $abono) {
    $reporteAbonos[] = array(
        'fecha' => $abono['fecha'],
        'cliente' => $abono['cliente'],
        'referencia' => $abono['referencia'],
        'monto_usd' => $abono['monto_usd'],
        'monto_bs' => $abono['monto_bs_fuente'] !== null
            ? $abono['monto_bs_fuente']
            : $abono['equivalente_bcv_bs'],
        'tasa_bcv' => $abono['tasa_bcv']
    );
}
$reporteProducto = acm_cxc_reporte_compilar(
    'agregados',
    'Agregados',
    'm³',
    $startDate,
    $endDate,
    $reporteMovimientos,
    $reporteAbonos
);
if (isset($_GET['informe']) && in_array($_GET['informe'], array('pdf', 'xlsx'), true)) {
    if ($errorConsulta !== '' || $selectedImport === '') {
        http_response_code(503);
        exit('No se puede generar el informe porque no hay una importación de agregados disponible.');
    }
    if ($invalidDateRange) {
        http_response_code(422);
        exit('No se puede generar el informe porque el rango de fechas no es válido.');
    }
    acm_cxc_reporte_generar($reporteProducto, $_GET['informe'], $connection);
}

if (isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="movimientos_agregados_desde_2026-11-11.csv"');
    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'w');
    fputcsv($output, array(
        'Fecha', 'Fila macro', 'Boleta', 'Cliente', 'Concepto', 'Material', 'Clasificación', 'Cantidad',
        'P.U. USD', 'Despacho USD', 'Abono USD', 'Abono Bs', 'Por cancelar fuente',
        'Tasa', 'Banco', 'Referencia', 'Divisa', 'Obra', 'Observación'
    ), ';');
    foreach ($detailMovements as $movement) {
        $row = array(
            $movement['fecha'], $movement['fila_origen'], $movement['boleta'], $movement['cliente'],
            $movement['concepto'], $movement['material'], $movement['clasificacion'], $movement['cantidad'],
            $movement['precio_unitario'], $movement['monto_despacho'], $movement['monto_abono'],
            $movement['monto_bs'], $movement['por_cancelar'], $movement['tasa'], $movement['banco'],
            $movement['referencia'], $movement['divisa'], $movement['obra'], $movement['observacion']
        );
        foreach ($row as $index => $value) {
            if (in_array($index, array(2, 3, 4, 5, 6, 14, 15, 16, 17, 18), true)) {
                $row[$index] = agregados_mov_csv_value($value, true);
            }
        }
        fputcsv($output, $row, ';');
    }
    fclose($output);
    exit;
}

$exportQuery = $_GET;
$exportQuery['exportar'] = 'csv';
$exportUrl = '?' . http_build_query($exportQuery);
$reportePdfQuery = $_GET;
$reportePdfQuery['informe'] = 'pdf';
$reportePdfUrl = '?' . http_build_query($reportePdfQuery);
$reporteExcelQuery = $_GET;
$reporteExcelQuery['informe'] = 'xlsx';
$reporteExcelUrl = '?' . http_build_query($reporteExcelQuery);
$chartData = array(
    'monthlyLabels' => array_column($monthlyStats, 'label'),
    'monthlyVolumes' => array_map(function ($row) { return round($row['volume'], 3); }, $monthlyStats),
    'monthlyDispatches' => array_map(function ($row) { return round($row['dispatch_usd'], 2); }, $monthlyStats),
    'materialLabels' => array_column(array_slice($materialStats, 0, 8), 'label'),
    'materialVolumes' => array_map(function ($row) { return round($row['volume'], 3); }, array_slice($materialStats, 0, 8)),
    'clientLabels' => array_column(array_slice($clientStats, 0, 8), 'label'),
    'clientVolumes' => array_map(function ($row) { return round($row['volume'], 3); }, array_slice($clientStats, 0, 8))
);
$portalUrl = 'acm_portal.php';
$cuentasCobrarUrl = $esAdministrador
    ? 'cuentas_cobrar.php?semestre=2026-II&area=agregados'
    : '../views_usuario/cuentas_cobrar.php?semestre=2026-II&area=agregados';
$estructurasParticularesPath = $esAdministrador
    ? 'agregados_estructuras_particulares.php'
    : '../views_usuario/agregados_estructuras_particulares.php';
$costReportUrl = $estructurasParticularesPath . ($selectedImport !== '' ? '?lote=' . rawurlencode($selectedImport) : '');
$informesUrl = $esAdministrador ? 'agregados_informes.php' : '../views_usuario/agregados_informes.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Movimientos de agregados | ACM</title>
  <link rel="stylesheet" href="../css/concreto-movimientos.css">
  <link rel="stylesheet" href="../css/cuentas-cobrar-semanal.css">
</head>
<body>
<header class="cm-header">
  <a class="cm-brand" href="<?php echo agregados_mov_escape($portalUrl); ?>">
    <img src="../images/acm-logo.jpeg" alt="ACM">
    <span><strong>ACM · Agregados</strong><small>Control de movimientos y despachos</small></span>
  </a>
  <nav aria-label="Navegación">
    <a href="<?php echo agregados_mov_escape($portalUrl); ?>">Portal ACM</a>
    <a href="<?php echo agregados_mov_escape($costReportUrl); ?>">Estructura de costos</a>
    <a href="<?php echo agregados_mov_escape($informesUrl); ?>">Agregados y APU</a>
    <a href="<?php echo agregados_mov_escape($logoutUrl); ?>">Cerrar sesión</a>
  </nav>
</header>

<main class="cm-page">
  <section class="cm-intro">
    <p class="cm-eyebrow">Período de trabajo · Semestre I 2027</p>
    <h1>Movimientos de agregados</h1>
    <p>La hoja <strong>MACRO</strong> es la fuente de despachos, abonos y demás movimientos de cantera. El reporte comienza el 11/11/2026; Guamasire se separa como incobrable y los cruces no se contabilizan.</p>
  </section>

  <section class="cm-panel" aria-label="Cuentas por cobrar de agregados">
    <div class="cm-panel-heading">
      <div><p class="cm-eyebrow">Semestre II 2026 · Agregados</p><h2>Cuentas por cobrar</h2></div>
      <?php if ($cuentasCobrarResumen !== null): ?>
      <span class="cm-badge"><?php echo agregados_mov_escape(acm_cxc_dashboard_formatear_saldo($cuentasCobrarResumen['saldo'], $cuentasCobrarResumen['moneda'])); ?></span>
      <?php else: ?>
      <span class="cm-badge"><?php echo $cuentasCobrarError !== '' ? 'No disponible' : 'Sin relación importada'; ?></span>
      <?php endif; ?>
    </div>
    <?php if ($cuentasCobrarError !== ''): ?>
    <p class="cm-help" role="alert">No se pudieron consultar las cuentas por cobrar: <?php echo agregados_mov_escape($cuentasCobrarError); ?></p>
    <?php elseif ($cuentasCobrarResumen !== null): ?>
    <p class="cm-help">Saldo de la última relación importada · <?php echo (int) $cuentasCobrarResumen['cantidad_clientes']; ?> clientes · Carga del <?php echo agregados_mov_escape(date('d/m/Y', strtotime($cuentasCobrarResumen['fecha_carga']))); ?>. No es un cálculo en vivo de despachos menos abonos.</p>
    <?php else: ?>
    <p class="cm-help">No hay una relación de cuentas por cobrar importada para este semestre.</p>
    <?php endif; ?>
    <a class="cm-secondary-button" href="<?php echo agregados_mov_escape($cuentasCobrarUrl); ?>">Ver detalle por cliente</a>
  </section>
  <?php require __DIR__ . '/partials/cuentas_cobrar_semanal.php'; ?>

  <?php if ($mensaje !== ''): ?>
    <div class="cm-alert cm-alert--<?php echo agregados_mov_escape($tipoMensaje); ?>" role="status"><?php echo agregados_mov_escape($mensaje); ?></div>
  <?php endif; ?>
  <?php if ($errorConsulta !== ''): ?>
    <div class="cm-alert cm-alert--danger" role="alert"><?php echo agregados_mov_escape($errorConsulta); ?></div>
  <?php endif; ?>
  <?php if ($filterError !== ''): ?>
    <div class="cm-alert cm-alert--warning" role="status"><?php echo agregados_mov_escape($filterError); ?></div>
  <?php endif; ?>

  <?php if ($esAdministrador): ?>
    <section class="cm-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Carga de fuente</p><h2>Importar archivos de agregados</h2></div>
        <span class="cm-badge">Solo administradores</span>
      </div>
      <form class="cm-upload" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?php echo agregados_mov_escape($_SESSION['agregados_movimientos_csrf']); ?>">
        <label for="archivo_movimientos">Libro Excel de movimientos con la hoja MACRO (opcional)</label>
        <input id="archivo_movimientos" name="archivo_movimientos" type="file" accept=".xlsx,.xlsm">
        <label for="archivo_precios">Libro APU de agregados (opcional)</label>
        <input id="archivo_precios" name="archivo_precios" type="file" accept=".xlsx,.xlsm">
        <button type="submit" name="importar_agregados" value="1">Importar selección</button>
      </form>
      <p class="cm-help">Selecciona uno o ambos libros .xlsx o .xlsm, hasta 20 MB cada uno. Se leen los datos guardados; las macros no se ejecutan. Puedes cargar el otro libro en una importación posterior.</p>
    </section>
  <?php endif; ?>

  <?php if (count($importaciones) > 0): ?>
    <section class="cm-panel cm-filters-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Informe</p><h2>Filtrar movimientos</h2></div>
        <span class="cm-badge"><?php echo count($analysisMovements); ?> normales · <?php echo $classificationCounts['incobrable']; ?> incobrables</span>
      </div>
      <form class="cm-filters" method="get">
        <label>Lote
          <select name="lote">
            <?php foreach ($importaciones as $importacion): ?>
              <?php
              $fuentesLote = array();
              if (!empty($importacion['archivo_movimientos'])) {
                  $fuentesLote[] = 'Movimientos: ' . $importacion['archivo_movimientos'];
              }
              if (!empty($importacion['archivo_apu'])) {
                  $fuentesLote[] = 'APU: ' . $importacion['archivo_apu'];
              }
              ?>
              <option value="<?php echo agregados_mov_escape($importacion['id']); ?>" <?php echo (string) $importacion['id'] === $selectedImport ? 'selected' : ''; ?>>
                #<?php echo agregados_mov_escape($importacion['id']); ?> · <?php echo agregados_mov_escape(implode(' + ', $fuentesLote)); ?> ·
                <?php echo agregados_mov_escape($importacion['cantidad_registros']); ?> movimientos
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Desde
          <input type="date" name="desde" min="2026-11-11" value="<?php echo agregados_mov_escape($startDate); ?>">
        </label>
        <label>Hasta
          <input type="date" name="hasta" min="2026-11-11" value="<?php echo agregados_mov_escape($endDate); ?>">
        </label>
        <label>Concepto
          <select name="concepto">
            <option value="">Todos</option>
            <?php foreach ($concepts as $normalized => $concept): ?>
              <option value="<?php echo agregados_mov_escape($normalized); ?>" <?php echo $normalized === agregados_mov_normalizar($conceptFilter) ? 'selected' : ''; ?>>
                <?php echo agregados_mov_escape($concept); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Material
          <select name="material">
            <option value="">Todos</option>
            <?php foreach ($materials as $normalized => $material): ?>
              <option value="<?php echo agregados_mov_escape($normalized); ?>" <?php echo $normalized === agregados_mov_normalizar($materialFilter) ? 'selected' : ''; ?>>
                <?php echo agregados_mov_escape($material); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Clasificación
          <select name="clasificacion">
            <option value="actual" <?php echo $classificationFilter === 'actual' ? 'selected' : ''; ?>>Vista actual</option>
            <option value="normal" <?php echo $classificationFilter === 'normal' ? 'selected' : ''; ?>>Solo normales</option>
            <option value="incobrable" <?php echo $classificationFilter === 'incobrable' ? 'selected' : ''; ?>>Solo cuentas incobrables</option>
            <option value="cruce" <?php echo $classificationFilter === 'cruce' ? 'selected' : ''; ?>>Solo cruces</option>
            <option value="anulada" <?php echo $classificationFilter === 'anulada' ? 'selected' : ''; ?>>Solo anuladas</option>
            <option value="todas" <?php echo $classificationFilter === 'todas' ? 'selected' : ''; ?>>Todas las clasificaciones</option>
          </select>
        </label>
        <label class="cm-search">Buscar
          <input type="search" name="buscar" value="<?php echo agregados_mov_escape($search); ?>" placeholder="Boleta, cliente, banco, obra…">
        </label>
        <div class="cm-filter-actions">
          <button type="submit">Aplicar filtros</button>
          <a class="cm-secondary-button" href="?lote=<?php echo agregados_mov_escape($selectedImport); ?>">Limpiar</a>
        </div>
      </form>
      <p class="cm-help">
        Período disponible: 11/11/2026<?php echo $latestMovementDate !== '' ? ' a ' . agregados_mov_escape(date('d/m/Y', strtotime($latestMovementDate))) : ''; ?>.
        <?php if ($endDate === ''): ?>Sin fecha final, se muestran los movimientos hasta la última fecha cargada.<?php endif; ?>
      </p>
      <?php if ($errorConsulta === ''): ?>
        <p class="cm-help">El informe consolida el rango seleccionado e incluye el detalle de abonos y la última relación histórica de CxC, separada del saldo del período.</p>
        <div class="cm-filter-actions">
          <a class="cm-export" href="<?php echo agregados_mov_escape($reportePdfUrl); ?>">Informe PDF</a>
          <a class="cm-export" href="<?php echo agregados_mov_escape($reporteExcelUrl); ?>">Informe Excel</a>
        </div>
      <?php endif; ?>
    </section>

    <?php
    $summaryCards = array(
        array('Movimientos normales', number_format($summary['count'], 0, ',', '.')),
        array('Volumen de agregados', $summary['volume_rows'] > 0 ? agregados_mov_numero($summary['volume'], 3) . ' m³' : '—'),
        array('Despachos registrados', $summary['dispatch_rows'] > 0 ? agregados_mov_money($summary['dispatch_usd'], '$') : '—'),
        array('Abonos registrados (USD)', $summary['credit_usd_rows'] > 0 ? agregados_mov_money($summary['credit_usd'], '$') : '—'),
        array('Equivalente en Bs. (BCV)', $summary['credit_bs_rows'] > 0 ? agregados_mov_money($summary['credit_bs'], 'Bs.') : '—')
    );
    ?>
    <?php if ($selectedImportInfo !== null): ?>
      <section class="cm-panel cm-reference-panel">
        <div>
          <p class="cm-eyebrow">Estructuras APU</p>
          <h2><?php echo $priceReferenceCount > 0 ? 'Referencias cargadas' : 'Sin libro de precios en este lote'; ?></h2>
          <p class="cm-help">
            <?php if ($priceReferenceCount > 0): ?>
              Se encontraron <?php echo $priceReferenceCount; ?> referencias en
              <strong><?php echo agregados_mov_escape($selectedImportInfo['archivo_apu']); ?></strong>.
              <a class="cm-inline-link" href="<?php echo agregados_mov_escape($costReportUrl); ?>">Abrir estructuras particulares</a>
            <?php else: ?>
              Este lote no tiene referencias APU. Puedes cargar el libro APU en una importación aparte; el lote actual se conserva.
            <?php endif; ?>
          </p>
        </div>
        <span class="cm-badge"><?php echo $priceReferenceCount > 0 ? 'USD · por período' : 'Pendiente de fuente'; ?></span>
      </section>
    <?php endif; ?>

    <section class="cm-summary" aria-label="Resumen del período filtrado">
      <?php foreach ($summaryCards as $index => $card): ?>
        <article>
          <?php if ($index === 2 && $summary['dispatch_rows'] > 0): ?>
            <button type="button" class="cm-summary-trigger" data-despachos-detalle-toggle aria-expanded="false" aria-controls="cm-despachos-detail">
              <span><?php echo agregados_mov_escape($card[0]); ?></span>
              <strong><?php echo agregados_mov_escape($card[1]); ?></strong>
              <small data-dispatch-card-bs>Equivalente BCV: calculando…</small>
              <small>Presiona para ver el desglose</small>
            </button>
          <?php elseif ($index >= 3): ?>
            <button type="button" class="cm-summary-trigger" data-abonos-detalle-toggle aria-expanded="false" aria-controls="cm-abonos-detail">
              <span><?php echo agregados_mov_escape($card[0]); ?></span>
              <strong><?php echo agregados_mov_escape($card[1]); ?></strong>
              <small>Presiona para ver el desglose</small>
            </button>
          <?php else: ?>
            <span><?php echo agregados_mov_escape($card[0]); ?></span>
            <strong><?php echo agregados_mov_escape($card[1]); ?></strong>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </section>
    <section class="cm-panel cm-abonos-detail" id="cm-despachos-detail" aria-labelledby="cm-despachos-detail-title" hidden>
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Desglose verificable</p><h2 id="cm-despachos-detail-title">Despachos y conversión a bolívares</h2></div>
        <button type="button" class="cm-export" data-despachos-detalle-close>Ocultar desglose</button>
      </div>
      <p class="cm-help">Cada despacho se convierte individualmente: monto USD × tasa oficial BCV de la fecha. En fines de semana o feriados se usa la última tasa disponible de los 7 días previos. El total en Bs. suma los importes convertidos por línea y respeta los filtros aplicados.</p>
      <p class="cm-help" data-dispatch-detail-status role="status" aria-live="polite">Consultando tasas BCV…</p>
      <div class="cm-table-scroll">
        <table class="cm-abonos-detail-table">
          <thead><tr><th>Fecha despacho</th><th>Cliente</th><th>Boleta</th><th>Concepto / material / obra</th><th>Cantidad (m³)</th><th>Despacho (USD)</th><th>Tasa BCV (Bs./USD)</th><th>Fecha de tasa</th><th>Equivalente (Bs.)</th></tr></thead>
          <tbody>
            <?php if (empty($despachosDetalle)): ?>
              <tr><td colspan="9">No hay despachos en el período y filtros seleccionados.</td></tr>
            <?php else: ?>
              <?php foreach ($despachosDetalle as $indiceDespacho => $despachoDetalle): ?>
                <tr data-dispatch-detail-row="<?php echo (int) $indiceDespacho; ?>">
                  <td><?php echo agregados_mov_escape(date('d/m/Y', strtotime($despachoDetalle['fecha']))); ?></td>
                  <td><?php echo agregados_mov_escape($despachoDetalle['cliente']); ?></td>
                  <td><?php echo agregados_mov_escape($despachoDetalle['boleta'] !== '' ? $despachoDetalle['boleta'] : 'Sin boleta'); ?></td>
                  <td><?php echo agregados_mov_escape($despachoDetalle['detalle'] !== '' ? $despachoDetalle['detalle'] : 'Despacho registrado'); ?></td>
                  <td class="cm-number"><?php echo $despachoDetalle['cantidad'] !== null ? agregados_mov_escape(agregados_mov_numero($despachoDetalle['cantidad'], 3)) : '—'; ?></td>
                  <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_money($despachoDetalle['monto_usd'], 'US$')); ?></td>
                  <td class="cm-number" data-dispatch-rate>Calculando…</td>
                  <td data-dispatch-rate-date>—</td>
                  <td class="cm-number" data-dispatch-bs>Calculando…</td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <tfoot><tr>
            <td colspan="5">Total de despachos del período</td>
            <td class="cm-number"><?php echo $summary['dispatch_rows'] > 0 ? agregados_mov_escape(agregados_mov_money($summary['dispatch_usd'], 'US$')) : '—'; ?></td>
            <td colspan="2">Conversión por tasa BCV de cada fecha</td>
            <td class="cm-number" data-dispatch-total-bs>Calculando…</td>
          </tr></tfoot>
        </table>
      </div>
    </section>
    <section class="cm-panel cm-abonos-detail" id="cm-abonos-detail" aria-labelledby="cm-abonos-detail-title" hidden>
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Desglose verificable</p><h2 id="cm-abonos-detail-title">Abonos y conversión a bolívares</h2></div>
        <button type="button" class="cm-export" data-abonos-detalle-close>Ocultar desglose</button>
      </div>
      <p class="cm-help">El total en Bs. suma el monto en bolívares registrado cuando existe; de lo contrario, calcula el abono USD × tasa oficial BCV de la fecha. La tabla respeta el lote y las fechas seleccionadas, igual que las tarjetas; solo incluye movimientos normales.</p>
      <div class="cm-table-scroll">
        <table class="cm-abonos-detail-table">
          <thead><tr><th>Fecha</th><th>Cliente</th><th>Boleta / referencia</th><th>Abono (USD)</th><th>Tasa BCV (Bs./USD)</th><th>Cálculo del equivalente BCV</th><th>Bs. sumados al indicador</th></tr></thead>
          <tbody>
            <?php if (empty($abonosDetalle)): ?>
              <tr><td colspan="7">No hay abonos en el período y filtros seleccionados.</td></tr>
            <?php else: ?>
              <?php foreach ($abonosDetalle as $abonoDetalle): ?>
                <tr>
                  <td><?php echo agregados_mov_escape(date('d/m/Y', strtotime($abonoDetalle['fecha']))); ?></td>
                  <td><?php echo agregados_mov_escape($abonoDetalle['cliente']); ?></td>
                  <td><?php echo agregados_mov_escape($abonoDetalle['referencia']); ?></td>
                  <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_money($abonoDetalle['monto_usd'], '$')); ?></td>
                  <td class="cm-number"><?php echo $abonoDetalle['tasa_bcv'] !== null ? agregados_mov_escape(number_format($abonoDetalle['tasa_bcv'], 4, ',', '.')) : 'No disponible'; ?></td>
                  <td class="cm-number">
                    <?php if ($abonoDetalle['equivalente_bcv_bs'] !== null): ?>
                      <?php echo agregados_mov_escape(agregados_mov_money($abonoDetalle['monto_usd'], '$')); ?>
                      × <?php echo agregados_mov_escape(number_format($abonoDetalle['tasa_bcv'], 4, ',', '.')); ?>
                      = <?php echo agregados_mov_escape(agregados_mov_money($abonoDetalle['equivalente_bcv_bs'], 'Bs.')); ?>
                    <?php elseif ($abonoDetalle['monto_usd'] !== null): ?>
                      No disponible
                    <?php else: ?>
                      No aplica
                    <?php endif; ?>
                  </td>
                  <td class="cm-number">
                    <?php echo agregados_mov_escape(agregados_mov_money($abonoDetalle['monto_bs_resumen'], 'Bs.')); ?>
                    <small><?php echo agregados_mov_escape($abonoDetalle['metodo_bs']); ?></small>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <tfoot><tr>
            <td colspan="3">Totales del resumen</td>
            <td class="cm-number"><?php echo $summary['credit_usd_rows'] > 0 ? agregados_mov_escape(agregados_mov_money($summary['credit_usd'], '$')) : '—'; ?></td>
            <td>—</td>
            <td class="cm-number"><?php echo $summary['credit_bs_bcv_rows'] > 0 ? agregados_mov_escape(agregados_mov_money($summary['credit_bs_equivalente_bcv'], 'Bs.')) : '—'; ?></td>
            <td class="cm-number"><?php echo $summary['credit_bs_rows'] > 0 ? agregados_mov_escape(agregados_mov_money($summary['credit_bs'], 'Bs.')) : '—'; ?></td>
          </tr></tfoot>
        </table>
      </div>
    </section>
    <script>
      (function () {
        function bindPanel(panelId, toggleSelector, closeSelector) {
          var panel = document.getElementById(panelId);
          if (!panel) return;
          var toggles = document.querySelectorAll(toggleSelector);
          var closeButton = document.querySelector(closeSelector);

          function setOpen(open) {
            panel.hidden = !open;
            Array.prototype.forEach.call(toggles, function (toggle) {
              toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
          }

          Array.prototype.forEach.call(toggles, function (toggle) {
            toggle.addEventListener('click', function () {
              var open = panel.hidden;
              setOpen(open);
              if (open) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
          });
          if (closeButton) closeButton.addEventListener('click', function () {
            setOpen(false);
          });
        }

        bindPanel('cm-despachos-detail', '[data-despachos-detalle-toggle]', '[data-despachos-detalle-close]');
        bindPanel('cm-abonos-detail', '[data-abonos-detalle-toggle]', '[data-abonos-detalle-close]');
      })();
    </script>
    <?php if (!empty($despachosDetalle)): ?>
    <script>
      (function () {
        var dispatches = <?php echo json_encode($despachosDetalle, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        var status = document.querySelector('[data-dispatch-detail-status]');
        var cardTotal = document.querySelector('[data-dispatch-card-bs]');
        var tableTotal = document.querySelector('[data-dispatch-total-bs]');

        function dateBefore(date, days) {
          var value = new Date(date + 'T12:00:00');
          value.setDate(value.getDate() - days);
          return value.getFullYear() + '-' +
            String(value.getMonth() + 1).padStart(2, '0') + '-' +
            String(value.getDate()).padStart(2, '0');
        }

        function formatDate(date) {
          var parts = date.split('-');
          return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : date;
        }

        function money(value) {
          return new Intl.NumberFormat('es-VE', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
          }).format(value);
        }

        function rate(value) {
          return new Intl.NumberFormat('es-VE', {
            minimumFractionDigits: 4,
            maximumFractionDigits: 4
          }).format(value);
        }

        function fetchRateOnOrBefore(targetDate, daysBack) {
          var requestDate = dateBefore(targetDate, daysBack);
          return fetch('../bd/tasa_gasto.php?fecha=' + encodeURIComponent(requestDate), {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
          }).then(function (response) {
            return response.json().then(function (body) {
              var exchangeRate = Number(body.tasa);
              if (response.ok && Number.isFinite(exchangeRate) && exchangeRate > 0) {
                return { targetDate: targetDate, date: requestDate, rate: exchangeRate };
              }
              if (daysBack < 7) return fetchRateOnOrBefore(targetDate, daysBack + 1);
              return { targetDate: targetDate, error: true };
            });
          }).catch(function () {
            if (daysBack < 7) return fetchRateOnOrBefore(targetDate, daysBack + 1);
            return { targetDate: targetDate, error: true };
          });
        }

        var dates = {};
        dispatches.forEach(function (dispatch) {
          dates[dispatch.fecha] = true;
        });
        Promise.all(Object.keys(dates).map(function (date) {
          return fetchRateOnOrBefore(date, 0);
        })).then(function (results) {
          var ratesByDate = {};
          results.forEach(function (result) {
            ratesByDate[result.targetDate] = result;
          });

          var totalBs = 0;
          var missingRates = 0;
          var fallbackDates = {};
          dispatches.forEach(function (dispatch, index) {
            var result = ratesByDate[dispatch.fecha];
            var row = document.querySelector('[data-dispatch-detail-row="' + index + '"]');
            if (!result || result.error) {
              missingRates++;
              if (row) {
                row.querySelector('[data-dispatch-rate]').textContent = 'No disponible';
                row.querySelector('[data-dispatch-rate-date]').textContent = '—';
                row.querySelector('[data-dispatch-bs]').textContent = 'No disponible';
              }
              return;
            }

            var equivalenteBs = Math.round(Number(dispatch.monto_usd) * result.rate * 100) / 100;
            totalBs += equivalenteBs;
            if (result.date !== dispatch.fecha) fallbackDates[dispatch.fecha] = true;
            if (row) {
              row.querySelector('[data-dispatch-rate]').textContent = rate(result.rate);
              row.querySelector('[data-dispatch-rate-date]').textContent = formatDate(result.date);
              row.querySelector('[data-dispatch-bs]').textContent = 'Bs. ' + money(equivalenteBs);
            }
          });

          var totalLabel = missingRates > 0
            ? 'Equivalente parcial: Bs. ' + money(totalBs) + ' · faltan tasas para ' + missingRates + ' despacho(s)'
            : 'Equivalente BCV: Bs. ' + money(totalBs);
          if (cardTotal) cardTotal.textContent = totalLabel;
          if (tableTotal) tableTotal.textContent = missingRates > 0
            ? 'Parcial Bs. ' + money(totalBs)
            : 'Bs. ' + money(totalBs);
          if (status) {
            status.textContent = missingRates > 0
              ? 'Conversión incompleta: falta la tasa BCV para ' + missingRates + ' despacho(s); el total mostrado es parcial.'
              : 'Conversión BCV completa.' + (Object.keys(fallbackDates).length > 0
                ? ' Se usó la tasa disponible de un día previo para ' + Object.keys(fallbackDates).length + ' fecha(s).'
                : '');
          }
        }).catch(function (error) {
          console.error('Error al convertir despachos a bolívares:', error);
          if (cardTotal) cardTotal.textContent = 'Equivalente en Bs.: no disponible';
          if (tableTotal) tableTotal.textContent = 'No disponible';
          if (status) status.textContent = 'No se pudieron consultar las tasas BCV. Recarga la página para intentarlo nuevamente.';
        });
      })();
    </script>
    <?php endif; ?>
    <p class="cm-help">“Abonos registrados (USD)” son pagos anotados en dólares. Su equivalente en Bs. se calcula con la tasa oficial BCV de la fecha del abono; no significa que ese monto se haya recibido en bolívares.</p>
    <?php if (!empty($fechasAbonosSinTasa)): ?>
    <p class="cm-help" role="status">No se pudo consultar la tasa BCV de <?php echo (int) count($fechasAbonosSinTasa); ?> fecha(s); los abonos de esas fechas aparecen sin equivalente en Bs. disponible.</p>
    <?php endif; ?>
    <p class="cm-help">
      Según la regla actual: <?php echo $classificationCounts['incobrable']; ?> filas clasificadas como incobrables para Guamasire ·
      <?php echo $classificationCounts['cruce']; ?> cruces ·
      <?php echo $classificationCounts['anulada']; ?> anuladas. Usa el filtro de clasificación para consultar sus filas. Los indicadores y gráficos solo suman movimientos normales; esta clasificación no confirma por sí sola una incobrabilidad contable.
    </p>

    <section class="cm-panel cm-fx-panel" aria-labelledby="cm-fx-title">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Abonos en dólares</p><h2 id="cm-fx-title">Despachos BCV por cliente</h2></div>
        <?php if (count($usdSettlementClients) > 0): ?>
          <div class="cm-report-actions">
            <button type="button" class="cm-export" id="cm-download-fx-pdf" disabled>Descargar informe BCV (PDF)</button>
          </div>
        <?php endif; ?>
      </div>
      <p class="cm-help">
        Se convierten los montos de despacho del cliente dentro del rango, excluyendo los descuentos explícitos,
        usando el BCV de cada fecha. La tasa efectiva es despacho convertido ÷ abonos USD por Zelle/efectivo.
        En feriados o fines de semana se usa la última tasa disponible de los 7 días previos.
      </p>
      <p class="cm-help cm-fx-definitions">
        <strong>BCV ponderado de abonos:</strong> suma de (cada abono USD × BCV de su fecha) ÷ total abonado USD.
        <strong>Diferencia (Bs/USD):</strong> tasa efectiva menos BCV ponderado; es una diferencia entre tasas, no un saldo adeudado.
        Este análisis respeta el lote y las fechas Desde/Hasta seleccionadas arriba; usa el filtro de cliente para limitar la tabla y el PDF.
      </p>
      <?php if ($unassignedUsdPaymentRows > 0): ?>
        <p class="cm-alert cm-alert--warning">
          Se omitieron <?php echo (int) $unassignedUsdPaymentRows; ?> abonos en dólares por Zelle/efectivo sin cliente asignado.
        </p>
      <?php endif; ?>
      <?php if (count($usdSettlementClients) > 0): ?>
        <div class="cm-fx-controls">
          <label for="cm-fx-client-filter">Filtrar clientes del análisis
            <input id="cm-fx-client-filter" type="search" placeholder="Escribe el nombre del cliente">
          </label>
          <span id="cm-fx-filter-count" role="status"><?php echo count($usdSettlementClients); ?> clientes</span>
        </div>
        <p id="cm-fx-analysis-status" class="cm-help" role="status" aria-live="polite">Consultando tasas BCV históricas…</p>
        <div class="cm-table-scroll">
          <table class="cm-fx-table">
            <thead><tr>
              <th>Cliente</th><th>Despacho ($)</th><th>Despacho convertido (Bs.)</th>
              <th>Abonos Zelle/efectivo ($)</th><th>Tasa efectiva (Bs/USD)</th>
              <th>BCV ponderado de abonos</th><th>Diferencia (Bs/USD)</th><th>Estado</th>
            </tr></thead>
            <tbody>
              <?php foreach ($usdSettlementClients as $index => $client): ?>
                <tr data-fx-client-row="<?php echo (int) $index; ?>">
                  <td><?php echo agregados_mov_escape($client['cliente']); ?></td>
                  <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_money($client['despacho_usd'], '$')); ?></td>
                  <td class="cm-number" data-fx-dispatch-bs>Calculando…</td>
                  <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_money($client['abono_usd'], '$')); ?></td>
                  <td class="cm-number" data-fx-effective-rate>Calculando…</td>
                  <td class="cm-number" data-fx-payment-rate>Calculando…</td>
                  <td class="cm-number" data-fx-rate-difference>Calculando…</td>
                  <td data-fx-status>Consultando BCV…</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="cm-empty">No se identificaron abonos en dólares por Zelle o efectivo en el rango seleccionado.</div>
      <?php endif; ?>
    </section>

    <section class="cm-panel cm-quality-panel" aria-labelledby="cm-quality-title">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Control de calidad</p><h2 id="cm-quality-title">Revisiones sugeridas</h2></div>
        <span class="cm-badge">No se modifica ningún movimiento</span>
      </div>
      <div class="cm-quality-grid">
        <?php
        foreach ($qualityLabels as $key => $label):
            if ($quality[$key] < 1) {
                continue;
            }
        ?>
          <article><strong><?php echo (int) $quality[$key]; ?></strong><span><?php echo agregados_mov_escape($label); ?></span></article>
        <?php endforeach; ?>
        <?php if (array_sum($quality) === 0): ?>
          <p class="cm-quality-clear">No se detectaron datos faltantes ni filas idénticas entre los movimientos filtrados.</p>
        <?php endif; ?>
      </div>
      <p class="cm-help">Las coincidencias idénticas son alertas para revisión, no se eliminan automáticamente. Los conteos de esta sección respetan los filtros aplicados.</p>
    </section>

    <section class="cm-panel cm-analytics-panel" aria-labelledby="cm-analytics-title">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Panel analítico</p><h2 id="cm-analytics-title">Volumen, clientes y obras</h2></div>
        <div class="cm-report-actions">
          <button type="button" class="cm-export" id="cm-download-pdf">Descargar reporte PDF</button>
          <a class="cm-export" href="<?php echo agregados_mov_escape($exportUrl); ?>">Descargar CSV</a>
        </div>
      </div>
      <div class="cm-charts">
        <article class="cm-chart-card"><h3>Volumen mensual de agregados</h3><div class="cm-chart"><canvas id="cm-chart-monthly" role="img" aria-label="Volumen mensual de agregados en metros cúbicos"></canvas></div></article>
        <article class="cm-chart-card"><h3>Volumen por material</h3><div class="cm-chart"><canvas id="cm-chart-types" role="img" aria-label="Distribución del volumen por material"></canvas></div></article>
        <article class="cm-chart-card"><h3>Principales clientes por volumen</h3><div class="cm-chart"><canvas id="cm-chart-clients" role="img" aria-label="Principales clientes por metros cúbicos"></canvas></div></article>
        <article class="cm-chart-card"><h3>Despachos mensuales (USD)</h3><div class="cm-chart"><canvas id="cm-chart-dispatches" role="img" aria-label="Montos de despacho en dólares estadounidenses por mes"></canvas></div></article>
      </div>
    </section>

    <div class="cm-breakdowns">
      <?php
      $breakdownTables = array(
          array('Materiales por volumen', array_slice($materialStats, 0, 10)),
          array('Clientes por volumen', array_slice($clientStats, 0, 10)),
          array('Obras por volumen', array_slice($workStats, 0, 10))
      );
      foreach ($breakdownTables as $table):
      ?>
        <section class="cm-panel cm-breakdown-panel">
          <h2><?php echo agregados_mov_escape($table[0]); ?></h2>
          <p class="cm-help">Top 10 en el filtro actual · volúmenes de agregados y despachos en USD se muestran por separado.</p>
          <?php if (count($table[1]) > 0): ?>
            <div class="cm-table-scroll cm-breakdown-scroll">
              <table>
                <thead><tr><th>Nombre</th><th>Movimientos</th><th>Volumen (m³)</th><th>Despachos (USD)</th></tr></thead>
                <tbody>
                <?php foreach ($table[1] as $group): ?>
                  <tr>
                    <td><?php echo agregados_mov_escape($group['label']); ?></td>
                    <td class="cm-number"><?php echo number_format($group['count'], 0, ',', '.'); ?></td>
                    <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_numero($group['volume'], 3)); ?></td>
                    <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_money($group['dispatch_usd'], '$')); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="cm-empty">No hay datos disponibles para este desglose.</div>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
    </div>

    <section class="cm-panel cm-table-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Detalle · <?php echo count($detailMovements); ?> filas</p><h2><?php echo agregados_mov_escape($detailHeading[$classificationFilter]); ?></h2></div>
        <?php if (count($detailMovements) > 0): ?>
          <div class="cm-report-actions">
            <a class="cm-export" href="<?php echo agregados_mov_escape($exportUrl); ?>">Descargar CSV</a>
          </div>
        <?php endif; ?>
      </div>
      <?php if (count($detailMovements) > 0): ?>
        <div class="cm-table-scroll">
          <table>
            <thead><tr>
              <th>Fecha</th><th>Boleta</th><th>Cliente</th><th>Concepto</th><th>Material</th><th>Clasificación</th>
              <th>Cantidad</th><th>P.U. ($)</th><th>Despacho ($)</th><th>Abono ($)</th>
              <th>Por cancelar (fuente)</th>
              <th>Abono (Bs.)</th><th>Tasa</th><th>Banco</th><th>Referencia</th>
              <th>Divisa</th><th>Obra</th><th>Observación</th>
            </tr></thead>
            <tbody>
              <?php foreach ($detailMovements as $movement): ?>
                <tr>
                  <td><?php echo agregados_mov_escape(date('d/m/Y', strtotime($movement['fecha']))); ?></td>
                  <td><?php echo agregados_mov_escape($movement['boleta'] ?: '—'); ?></td>
                  <td><?php echo agregados_mov_escape($movement['cliente'] ?: '—'); ?></td>
                  <td><?php echo agregados_mov_escape($movement['concepto'] ?: '—'); ?></td>
                  <td><?php echo agregados_mov_escape($movement['material'] ?: '—'); ?></td>
                  <td><?php echo agregados_mov_escape(agregados_mov_clasificacion_nombre($movement['clasificacion'])); ?></td>
                  <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_numero($movement['cantidad'], 3)); ?></td>
                  <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_money($movement['precio_unitario'], '$')); ?></td>
                  <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_money($movement['monto_despacho'], '$')); ?></td>
                  <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_money($movement['monto_abono'], '$')); ?></td>
                  <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_numero($movement['por_cancelar'])); ?></td>
                  <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_money($movement['monto_bs'], 'Bs.')); ?></td>
                  <td class="cm-number"><?php echo agregados_mov_escape(agregados_mov_numero($movement['tasa'], 4)); ?></td>
                  <td><?php echo agregados_mov_escape($movement['banco'] ?: '—'); ?></td>
                  <td><?php echo agregados_mov_escape($movement['referencia'] ?: '—'); ?></td>
                  <td><?php echo agregados_mov_escape($movement['divisa'] ?: '—'); ?></td>
                  <td><?php echo agregados_mov_escape($movement['obra'] ?: '—'); ?></td>
                  <td><?php echo agregados_mov_escape($movement['observacion'] ?: '—'); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="cm-empty">No hay filas de esta clasificación para los filtros seleccionados desde el 11/11/2026.</div>
      <?php endif; ?>
    </section>
    <p class="cm-note"><strong>Nota de lectura:</strong> “Por cancelar” se conserva tal como viene en MACRO por movimiento y no se toma como saldo conciliado. El análisis BCV de Zelle/efectivo compara tasas por cliente; no determina por sí solo una deuda pendiente.</p>
  <?php elseif ($errorConsulta === ''): ?>
    <section class="cm-panel cm-empty-state">
      <h2>Aún no hay un lote de movimientos</h2>
      <p><?php echo $esAdministrador ? 'Carga el libro con la hoja MACRO para iniciar el reporte desde el 11/11/2026.' : 'Una persona administradora debe cargar el libro de movimientos para habilitar el reporte.'; ?></p>
    </section>
  <?php endif; ?>
</main>
<script>
window.agregadosFxAnalysisReady = <?php echo count($usdSettlementClients) === 0 ? 'true' : 'false'; ?>;
window.agregadosFxReportRows = [];
window.agregadosFxReportClientNames = [];
</script>
<?php if (count($usdSettlementClients) > 0): ?>
<script>
(function () {
  'use strict';
  var clients = <?php echo json_encode($usdSettlementClients, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var status = document.getElementById('cm-fx-analysis-status');
  var pdfButton = document.getElementById('cm-download-pdf');
  var fxPdfButton = document.getElementById('cm-download-fx-pdf');
  var clientFilter = document.getElementById('cm-fx-client-filter');
  var filterCount = document.getElementById('cm-fx-filter-count');
  if (pdfButton) pdfButton.disabled = true;
  if (fxPdfButton) fxPdfButton.disabled = true;

  function normalizeSearch(value) {
    return String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  }

  function applyClientFilter() {
    var query = normalizeSearch(clientFilter ? clientFilter.value : '');
    var visibleCount = 0;
    clients.forEach(function (client, index) {
      var row = document.querySelector('[data-fx-client-row="' + index + '"]');
      var matches = normalizeSearch(client.cliente).indexOf(query) !== -1;
      if (row) row.hidden = !matches;
      if (matches) visibleCount++;
    });
    if (filterCount) {
      filterCount.textContent = 'Mostrando ' + visibleCount + ' de ' + clients.length + ' clientes';
    }
  }

  if (clientFilter) {
    clientFilter.addEventListener('input', applyClientFilter);
    applyClientFilter();
  }

  function dateBefore(date, days) {
    var value = new Date(date + 'T12:00:00');
    value.setDate(value.getDate() - days);
    return value.getFullYear() + '-' +
      String(value.getMonth() + 1).padStart(2, '0') + '-' +
      String(value.getDate()).padStart(2, '0');
  }

  function fetchRateOnOrBefore(targetDate, daysBack) {
    var requestDate = dateBefore(targetDate, daysBack);
    return fetch('../bd/tasa_gasto.php?fecha=' + encodeURIComponent(requestDate), {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' }
    }).then(function (response) {
      return response.json().then(function (body) {
        var rate = Number(body.tasa);
        if (response.ok && Number.isFinite(rate) && rate > 0) {
          return { targetDate: targetDate, date: requestDate, rate: rate };
        }
        if (daysBack < 7) return fetchRateOnOrBefore(targetDate, daysBack + 1);
        return { targetDate: targetDate, error: true };
      });
    }).catch(function () {
      if (daysBack < 7) return fetchRateOnOrBefore(targetDate, daysBack + 1);
      return { targetDate: targetDate, error: true };
    });
  }

  function money(value) {
    return new Intl.NumberFormat('es-VE', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    }).format(value);
  }

  function rate(value) {
    return new Intl.NumberFormat('es-VE', {
      minimumFractionDigits: 4,
      maximumFractionDigits: 4
    }).format(value);
  }

  function roundMoney(value) {
    return Math.round(value * 100) / 100;
  }

  var dates = {};
  clients.forEach(function (client) {
    client.despachos.forEach(function (movement) { dates[movement.fecha] = true; });
    client.abonos.forEach(function (payment) { dates[payment.fecha] = true; });
  });
  var dateList = Object.keys(dates);
  Promise.all(dateList.map(function (date) {
    return fetchRateOnOrBefore(date, 0);
  })).then(function (results) {
    var ratesByDate = {};
    results.forEach(function (result) {
      ratesByDate[result.targetDate] = result;
    });

    var incompleteClients = 0;
    var fallbackDatesUsed = {};
    clients.forEach(function (client, index) {
      var dispatchBs = 0;
      var paymentBs = 0;
      var missingDates = {};
      var fallbackDates = {};
      client.despachos.forEach(function (movement) {
        var rateResult = ratesByDate[movement.fecha];
        if (!rateResult || rateResult.error) {
          missingDates[movement.fecha] = true;
          return;
        }
        dispatchBs += roundMoney(Number(movement.monto) * rateResult.rate);
        if (rateResult.date !== movement.fecha) fallbackDates[movement.fecha] = true;
      });
      client.abonos.forEach(function (payment) {
        var rateResult = ratesByDate[payment.fecha];
        if (!rateResult || rateResult.error) {
          missingDates[payment.fecha] = true;
          return;
        }
        paymentBs += roundMoney(Number(payment.monto) * rateResult.rate);
        if (rateResult.date !== payment.fecha) fallbackDates[payment.fecha] = true;
      });
      Object.keys(fallbackDates).forEach(function (date) {
        fallbackDatesUsed[date] = true;
      });

      var hasDispatches = client.despachos.length > 0;
      var dispatchRatesComplete = hasDispatches &&
        client.despachos.every(function (movement) {
          return ratesByDate[movement.fecha] && !ratesByDate[movement.fecha].error;
        });
      var paymentRatesComplete = client.abonos.every(function (payment) {
        return ratesByDate[payment.fecha] && !ratesByDate[payment.fecha].error;
      });
      var effectiveRate = dispatchRatesComplete && client.abono_usd > 0
        ? dispatchBs / Number(client.abono_usd)
        : null;
      var paymentRate = paymentRatesComplete && client.abono_usd > 0
        ? paymentBs / Number(client.abono_usd)
        : null;
      var difference = effectiveRate !== null && paymentRate !== null
        ? effectiveRate - paymentRate
        : null;
      var row = document.querySelector('[data-fx-client-row="' + index + '"]');
      var statusText;

      if (row) {
        row.querySelector('[data-fx-dispatch-bs]').textContent = !hasDispatches
          ? 'Sin despachos'
          : (dispatchRatesComplete ? 'Bs. ' + money(dispatchBs) : 'Tasa no disponible');
        row.querySelector('[data-fx-effective-rate]').textContent = effectiveRate === null
          ? '—'
          : rate(effectiveRate);
        row.querySelector('[data-fx-payment-rate]').textContent = paymentRate === null
          ? '—'
          : rate(paymentRate);
        var differenceCell = row.querySelector('[data-fx-rate-difference]');
        differenceCell.textContent = difference === null
          ? '—'
          : (difference > 0 ? '+' : '') + rate(difference);
        differenceCell.classList.remove('cm-fx-rate-positive', 'cm-fx-rate-negative');
        if (difference > 0) {
          differenceCell.classList.add('cm-fx-rate-positive');
        } else if (difference < 0) {
          differenceCell.classList.add('cm-fx-rate-negative');
        }

        if (Object.keys(missingDates).length > 0) {
          statusText = 'Falta tasa BCV (' + Object.keys(missingDates).length + ' fecha(s))';
          row.querySelector('[data-fx-status]').classList.add('cm-fx-status-incomplete');
          incompleteClients++;
        } else if (!hasDispatches) {
          statusText = 'Sin despachos en el rango';
        } else if (Object.keys(fallbackDates).length > 0) {
          statusText = 'Calculado; ' + Object.keys(fallbackDates).length + ' tasa(s) de día hábil previo';
        } else {
          statusText = 'Calculado';
        }
        row.querySelector('[data-fx-status]').textContent = statusText;
      } else {
        statusText = Object.keys(missingDates).length > 0
          ? 'Falta tasa BCV'
          : (!hasDispatches ? 'Sin despachos en el rango' : 'Calculado');
      }

      window.agregadosFxReportRows.push([
        client.cliente,
        '$ ' + money(Number(client.despacho_usd)),
        !hasDispatches ? 'Sin despachos' : (dispatchRatesComplete ? 'Bs. ' + money(dispatchBs) : 'Tasa no disponible'),
        '$ ' + money(Number(client.abono_usd)),
        effectiveRate === null ? '—' : rate(effectiveRate),
        paymentRate === null ? '—' : rate(paymentRate),
        difference === null ? '—' : (difference > 0 ? '+' : '') + rate(difference),
        statusText
      ]);
      window.agregadosFxReportClientNames.push(client.cliente);
    });

    status.textContent = incompleteClients > 0
      ? incompleteClients + ' cliente(s) con conversión incompleta: falta una tasa BCV histórica.'
      : 'Conversión BCV completa.' + (Object.keys(fallbackDatesUsed).length > 0
        ? ' Se usó la tasa disponible del día hábil previo para ' + Object.keys(fallbackDatesUsed).length + ' fecha(s).'
        : '');
    window.agregadosFxAnalysisReady = true;
    if (pdfButton) pdfButton.disabled = false;
    if (fxPdfButton) fxPdfButton.disabled = false;
  }).catch(function (error) {
    console.error('Error al calcular despachos convertidos a BCV:', error);
    status.textContent = 'No se pudo completar el cálculo de tasas BCV. Recarga el informe para intentarlo nuevamente.';
    window.agregadosFxAnalysisReady = false;
    if (pdfButton) pdfButton.disabled = true;
    if (fxPdfButton) fxPdfButton.disabled = true;
  });
}());
</script>
<?php endif; ?>

<?php if (count($importaciones) > 0 && (count($detailMovements) > 0 || count($usdSettlementClients) > 0)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.4/dist/jspdf.plugin.autotable.min.js"></script>
<script>
(function () {
  'use strict';
  var data = <?php echo json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var summary = <?php echo json_encode(array(
      array('Movimientos', number_format($summary['count'], 0, ',', '.')),
      array('Volumen de agregados', $summary['volume_rows'] > 0 ? agregados_mov_numero($summary['volume'], 3) . ' m³' : '—'),
      array('Despachos USD', $summary['dispatch_rows'] > 0 ? agregados_mov_money($summary['dispatch_usd'], '$') : '—'),
      array('Abonos registrados (USD)', $summary['credit_usd_rows'] > 0 ? agregados_mov_money($summary['credit_usd'], '$') : '—'),
      array('Equivalente en Bs. (BCV)', $summary['credit_bs_rows'] > 0 ? agregados_mov_money($summary['credit_bs'], 'Bs.') : '—')
  ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var monthlyRows = <?php echo json_encode(array_map(function ($row) {
      return array($row['label'], number_format($row['volume'], 3, ',', '.'), number_format($row['dispatch_usd'], 2, ',', '.'));
  }, $monthlyStats), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var materialRows = <?php echo json_encode(array_map(function ($row) {
      return array($row['label'], (string) $row['count'], number_format($row['volume'], 3, ',', '.'), '$ ' . number_format($row['dispatch_usd'], 2, ',', '.'));
  }, $materialStats), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var clientRows = <?php echo json_encode(array_map(function ($row) {
      return array($row['label'], (string) $row['count'], number_format($row['volume'], 3, ',', '.'), '$ ' . number_format($row['dispatch_usd'], 2, ',', '.'));
  }, $clientStats), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var workRows = <?php echo json_encode(array_map(function ($row) {
      return array($row['label'], (string) $row['count'], number_format($row['volume'], 3, ',', '.'), '$ ' . number_format($row['dispatch_usd'], 2, ',', '.'));
  }, $workStats), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var qualityNotes = <?php echo json_encode($qualityNotes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var movementRows = <?php echo json_encode(array_map(function ($movement) {
      return array(
          date('d/m/Y', strtotime($movement['fecha'])),
          $movement['boleta'] ?: '—',
          $movement['cliente'] ?: '—',
          $movement['material'] ?: '—',
          agregados_mov_clasificacion_nombre($movement['clasificacion']),
          agregados_mov_numero($movement['cantidad'], 3),
          agregados_mov_money($movement['precio_unitario'], '$'),
          agregados_mov_money($movement['monto_despacho'], '$'),
          agregados_mov_money($movement['monto_abono'], '$'),
          agregados_mov_money($movement['monto_bs'], 'Bs.'),
          agregados_mov_numero($movement['por_cancelar'])
      );
  }, $detailMovements), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var movementPaymentRows = <?php echo json_encode(array_map(function ($movement) {
      return array(
          date('d/m/Y', strtotime($movement['fecha'])),
          $movement['boleta'] ?: '—',
          $movement['divisa'] ?: '—',
          agregados_mov_numero($movement['tasa'], 4),
          $movement['banco'] ?: '—',
          $movement['referencia'] ?: '—',
          $movement['obra'] ?: '—',
          $movement['observacion'] ?: '—'
      );
  }, $detailMovements), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var filterText = <?php echo json_encode(
      'Lote #' . $selectedImport . ' · ' . $startDate . ($endDate !== '' ? ' a ' . $endDate : ' hasta la última fecha cargada') .
      ($conceptFilter !== '' ? ' · Concepto: ' . $conceptFilter : '') .
      ($materialFilter !== '' ? ' · Material: ' . $materialFilter : '') .
      ' · Clasificación: ' . $detailHeading[$classificationFilter] .
      ($search !== '' ? ' · Búsqueda: ' . $search : ''),
      JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
  ); ?>;
  var fxFilterText = <?php echo json_encode(
      'Lote #' . $selectedImport . ' · ' . date('d/m/Y', strtotime($startDate)) .
      ($endDate !== '' ? ' a ' . date('d/m/Y', strtotime($endDate)) : ' hasta la última fecha cargada'),
      JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
  ); ?>;
  var pageTitle = 'ACM · Reporte de agregados';

  if (typeof Chart !== 'undefined') {
    var chartOptions = {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, grid: { color: '#edf0f3' } },
        x: { grid: { display: false } }
      }
    };
    var monthlyCanvas = document.getElementById('cm-chart-monthly');
    if (monthlyCanvas) new Chart(monthlyCanvas, {
      type: 'bar',
      data: { labels: data.monthlyLabels, datasets: [{ label: 'm³', data: data.monthlyVolumes, backgroundColor: '#783e46cc', borderColor: '#783e46', borderWidth: 1, borderRadius: 4 }] },
      options: chartOptions
    });
    var typeCanvas = document.getElementById('cm-chart-types');
    if (typeCanvas) new Chart(typeCanvas, {
      type: 'doughnut',
      data: { labels: data.materialLabels, datasets: [{ data: data.materialVolumes, backgroundColor: ['#783e46', '#be711a', '#36566f', '#009e73', '#e69f00', '#0072b2', '#d55e00', '#56b4e9'], borderColor: '#fff', borderWidth: 2 }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
    var clientCanvas = document.getElementById('cm-chart-clients');
    if (clientCanvas) new Chart(clientCanvas, {
      type: 'bar',
      data: { labels: data.clientLabels, datasets: [{ label: 'm³', data: data.clientVolumes, backgroundColor: '#be711acc', borderColor: '#be711a', borderWidth: 1, borderRadius: 4 }] },
      options: Object.assign({}, chartOptions, {
        indexAxis: 'y',
        scales: {
          x: { type: 'linear', beginAtZero: true, grid: { color: '#edf0f3' } },
          y: { type: 'category', grid: { display: false } }
        }
      })
    });
    var dispatchCanvas = document.getElementById('cm-chart-dispatches');
    if (dispatchCanvas) new Chart(dispatchCanvas, {
      type: 'line',
      data: { labels: data.monthlyLabels, datasets: [{ label: 'USD', data: data.monthlyDispatches, borderColor: '#36566f', backgroundColor: 'rgba(54,86,111,.12)', fill: true, tension: .25 }] },
      options: chartOptions
    });
  } else {
    setPdfError('No se pudo cargar la librería de gráficos. Los datos tabulares siguen disponibles.');
  }

  function setPdfError(message) {
    var status = document.getElementById('cm-pdf-status');
    if (status) status.textContent = message;
  }
  function normalizeFxSearch(value) {
    return String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  }
  function getFilteredFxReportRows() {
    var query = normalizeFxSearch(document.getElementById('cm-fx-client-filter') ?
      document.getElementById('cm-fx-client-filter').value : '');
    return window.agregadosFxReportRows.filter(function (row, index) {
      return normalizeFxSearch(window.agregadosFxReportClientNames[index]).indexOf(query) !== -1;
    });
  }
  function addPdfHeader(pdf, logoData, title, subtitle) {
    var width = pdf.internal.pageSize.getWidth();
    pdf.addImage(logoData, 'JPEG', 10, 8, 24, 16);
    pdf.setFont('helvetica', 'bold');
    pdf.setFontSize(14);
    pdf.setTextColor(38, 52, 61);
    pdf.text(title, 39, 15);
    pdf.setFont('helvetica', 'normal');
    pdf.setFontSize(8);
    pdf.setTextColor(91, 105, 115);
    pdf.text(pdf.splitTextToSize(subtitle, width - 55), 39, 21);
    pdf.setDrawColor(225, 229, 231);
    pdf.line(10, 29, width - 10, 29);
  }
  function downloadFxPdf() {
    if (!window.jspdf || typeof window.jspdf.jsPDF !== 'function') {
      setPdfError('No se pudo cargar el generador PDF. Verifica tu conexión e inténtalo nuevamente.');
      return;
    }
    if (!window.agregadosFxAnalysisReady) {
      setPdfError('Espera a que termine el cálculo BCV antes de generar el informe.');
      return;
    }
    var rows = getFilteredFxReportRows();
    if (rows.length === 0) {
      setPdfError('No hay clientes que coincidan con el filtro aplicado al análisis BCV.');
      return;
    }
    var pdf = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    if (typeof pdf.autoTable !== 'function') {
      setPdfError('No se pudo cargar el componente de tablas PDF. Verifica tu conexión e inténtalo nuevamente.');
      return;
    }
    var logo = document.querySelector('.cm-brand img');
    if (!logo || !logo.complete || logo.naturalWidth === 0) {
      setPdfError('No se pudo cargar el logo de ACM para el PDF.');
      return;
    }

    try {
      var logoCanvas = document.createElement('canvas');
      logoCanvas.width = logo.naturalWidth;
      logoCanvas.height = logo.naturalHeight;
      var logoContext = logoCanvas.getContext('2d');
      if (!logoContext) throw new Error('No fue posible preparar el logo de ACM.');
      logoContext.drawImage(logo, 0, 0);
      var logoData = logoCanvas.toDataURL('image/jpeg', 0.92);
      var title = 'ACM · Análisis de despachos BCV';
      var clientFilterValue = document.getElementById('cm-fx-client-filter').value.trim();
      var subtitle = fxFilterText + (clientFilterValue ? ' · Cliente: ' + clientFilterValue : '');
      pdf.setProperties({ title: title, subject: 'Despachos BCV y abonos en dólares por cliente', author: 'ACM' });
      addPdfHeader(pdf, logoData, title, subtitle);
      pdf.setFont('helvetica', 'normal');
      pdf.setFontSize(8);
      pdf.setTextColor(91, 105, 115);
      var definitions = 'BCV ponderado: suma de cada abono USD por el BCV de su fecha, dividida entre el total abonado USD. Diferencia (Bs/USD): tasa efectiva menos BCV ponderado; no es un saldo adeudado.';
      pdf.text(pdf.splitTextToSize(definitions, pdf.internal.pageSize.getWidth() - 24), 12, 35);
      pdf.autoTable({
        startY: 43,
        head: [['Cliente', 'Despacho USD', 'Despacho BCV (Bs.)', 'Abono Zelle/efectivo USD', 'Tasa efectiva (Bs/USD)', 'BCV ponderado (Bs/USD)', 'Diferencia (Bs/USD)', 'Estado']],
        body: rows,
        theme: 'grid',
        margin: { left: 12, right: 12, top: 34, bottom: 12 },
        styles: { font: 'helvetica', fontSize: 7, cellPadding: 2, overflow: 'linebreak' },
        headStyles: { fillColor: [120, 62, 70], textColor: [255, 255, 255] },
        didDrawPage: function () { addPdfHeader(pdf, logoData, title, subtitle); }
      });
      pdf.save('informe_bcv_agregados_lote_' + <?php echo json_encode($selectedImport); ?> + '.pdf');
      setPdfError('');
    } catch (error) {
      setPdfError(error && error.message ? 'No se pudo generar el PDF: ' + error.message : 'No se pudo generar el PDF.');
    }
  }
  function downloadPdf() {
    if (!window.jspdf || typeof window.jspdf.jsPDF !== 'function') {
      setPdfError('No se pudo cargar el generador PDF. Verifica tu conexión e inténtalo nuevamente.');
      return;
    }
    if (!window.agregadosFxAnalysisReady) {
      setPdfError('Espera a que termine el cálculo BCV antes de generar el PDF.');
      return;
    }
    var pdf = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    if (typeof pdf.autoTable !== 'function') {
      setPdfError('No se pudo cargar el componente de tablas PDF. Verifica tu conexión e inténtalo nuevamente.');
      return;
    }
    var logo = document.querySelector('.cm-brand img');
    if (!logo || !logo.complete || logo.naturalWidth === 0) {
      setPdfError('No se pudo cargar el logo de ACM para el PDF.');
      return;
    }

    try {
      var logoCanvas = document.createElement('canvas');
      logoCanvas.width = logo.naturalWidth;
      logoCanvas.height = logo.naturalHeight;
      var logoContext = logoCanvas.getContext('2d');
      if (!logoContext) throw new Error('No fue posible preparar el logo de ACM.');
      logoContext.drawImage(logo, 0, 0);
      var logoData = logoCanvas.toDataURL('image/jpeg', 0.92);
      var pageWidth = pdf.internal.pageSize.getWidth();
      pdf.setProperties({ title: pageTitle, subject: 'Movimientos de agregados y resumen del período', author: 'ACM' });
      pdf.setFont('helvetica', 'bold');
      pdf.setFontSize(15);
      pdf.text(pageTitle, 12, 14);
      pdf.setFont('helvetica', 'normal');
      pdf.setFontSize(8);
      pdf.text(pdf.splitTextToSize(filterText, pageWidth - 24), 12, 21);
      pdf.addImage(logoData, 'JPEG', pageWidth - 38, 8, 25, 16);
      pdf.setDrawColor(225, 229, 231);
      pdf.line(12, 29, pageWidth - 12, 29);
      var cardWidth = (pageWidth - 24) / summary.length;
      summary.forEach(function (item, index) {
        var x = 12 + index * cardWidth;
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(8);
        pdf.setTextColor(101, 113, 122);
        pdf.text(item[0], x, 38);
        pdf.setFontSize(10);
        pdf.setTextColor(38, 52, 61);
        pdf.text(pdf.splitTextToSize(item[1], cardWidth - 3), x, 45);
      });
      pdf.setFont('helvetica', 'normal');
      pdf.setFontSize(7);
      pdf.setTextColor(114, 87, 0);
      var qualityText = qualityNotes.length > 0 ? 'Revisar: ' + qualityNotes.join(' · ') : 'Control de calidad: sin alertas en los movimientos filtrados.';
      pdf.text(pdf.splitTextToSize(qualityText, pageWidth - 24), 12, 52);

      var chartIds = ['cm-chart-monthly', 'cm-chart-types', 'cm-chart-clients', 'cm-chart-dispatches'];
      var chartTitles = ['Volumen mensual (m³)', 'Volumen por material', 'Principales clientes (m³)', 'Despachos por mes (USD)'];
      chartIds.forEach(function (id, index) {
        var canvas = document.getElementById(id);
        if (!canvas || canvas.width === 0 || canvas.height === 0) return;
        var column = index % 2;
        var row = Math.floor(index / 2);
        var x = 12 + column * 138;
        var y = 59 + row * 66;
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(8);
        pdf.text(chartTitles[index], x, y);
        pdf.addImage(canvas.toDataURL('image/png', 1), 'PNG', x, y + 3, 132, 58);
      });

      function addReportTable(title, headers, rows, columns) {
        var y = pdf.lastAutoTable ? pdf.lastAutoTable.finalY + 10 : 36;
        if (y > 175) {
          pdf.addPage();
          y = 36;
        }
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(10);
        pdf.setTextColor(38, 52, 61);
        pdf.text(title, 12, y);
        pdf.autoTable({
          startY: y + 3,
          head: [headers],
          body: rows,
          theme: 'grid',
          margin: { left: 12, right: 12, top: 34, bottom: 12 },
          styles: { font: 'helvetica', fontSize: 7, cellPadding: 2, overflow: 'linebreak' },
          headStyles: { fillColor: [120, 62, 70], textColor: [255, 255, 255] },
          columnStyles: columns || {},
          didDrawPage: function () {
            if (pdf.internal.getNumberOfPages() > 1) {
              addPdfHeader(pdf, logoData, pageTitle, filterText);
            }
          }
        });
      }

      pdf.addPage();
      addPdfHeader(pdf, logoData, pageTitle, filterText);
      pdf.autoTable({
        startY: 34,
        head: [['Mes', 'Volumen agregados (m³)', 'Despachos (USD)']],
        body: monthlyRows,
        theme: 'grid',
        margin: { left: 12, right: 12, top: 34, bottom: 12 },
        styles: { font: 'helvetica', fontSize: 8, cellPadding: 2 },
        headStyles: { fillColor: [120, 62, 70], textColor: [255, 255, 255] },
        didDrawPage: function () { addPdfHeader(pdf, logoData, pageTitle, filterText); }
      });
      addReportTable('Materiales por volumen', ['Material', 'Movimientos', 'Volumen (m³)', 'Despachos (USD)'], materialRows);
      addReportTable('Clientes por volumen', ['Cliente', 'Movimientos', 'Volumen (m³)', 'Despachos (USD)'], clientRows);
      addReportTable('Obras por volumen', ['Obra', 'Movimientos', 'Volumen (m³)', 'Despachos (USD)'], workRows);
      var filteredFxReportRows = getFilteredFxReportRows();
      if (filteredFxReportRows.length > 0) {
        var clientFilterValue = document.getElementById('cm-fx-client-filter').value.trim();
        addReportTable(
          'Despachos BCV por cliente' + (clientFilterValue ? ' · Filtro: ' + clientFilterValue : ''),
          ['Cliente', 'Despacho USD', 'Despacho BCV (Bs.)', 'Abono Zelle/efectivo USD', 'Tasa efectiva', 'BCV ponderado', 'Diferencia', 'Estado'],
          filteredFxReportRows
        );
      }

      pdf.addPage();
      pdf.autoTable({
        startY: 34,
        head: [['Fecha', 'Boleta', 'Cliente', 'Material', 'Clasificación', 'Cantidad (m³)', 'P.U. USD', 'Despacho USD', 'Abono USD', 'Abono Bs.', 'Por cancelar*']],
        body: movementRows,
        theme: 'grid',
        margin: { left: 8, right: 8, top: 34, bottom: 12 },
        styles: { font: 'helvetica', fontSize: 6, cellPadding: 1.6, overflow: 'linebreak' },
        headStyles: { fillColor: [120, 62, 70], textColor: [255, 255, 255] },
        columnStyles: { 0: { cellWidth: 18 }, 1: { cellWidth: 18 }, 2: { cellWidth: 31 }, 3: { cellWidth: 22 }, 4: { cellWidth: 23 }, 5: { cellWidth: 17 }, 6: { cellWidth: 17 }, 7: { cellWidth: 19 }, 8: { cellWidth: 19 }, 9: { cellWidth: 18 }, 10: { cellWidth: 20 } },
        didDrawPage: function () { addPdfHeader(pdf, logoData, pageTitle, filterText); }
      });
      pdf.addPage();
      pdf.autoTable({
        startY: 34,
        head: [['Fecha', 'Boleta', 'Divisa', 'Tasa', 'Banco', 'Referencia', 'Obra', 'Observación']],
        body: movementPaymentRows,
        theme: 'grid',
        margin: { left: 8, right: 8, top: 34, bottom: 12 },
        styles: { font: 'helvetica', fontSize: 6, cellPadding: 1.6, overflow: 'linebreak' },
        headStyles: { fillColor: [120, 62, 70], textColor: [255, 255, 255] },
        columnStyles: { 0: { cellWidth: 18 }, 1: { cellWidth: 20 }, 2: { cellWidth: 18 }, 3: { cellWidth: 18 }, 4: { cellWidth: 28 }, 5: { cellWidth: 33 }, 6: { cellWidth: 34 }, 7: { cellWidth: 60 } },
        didDrawPage: function () { addPdfHeader(pdf, logoData, pageTitle, filterText); }
      });
      var pageCount = pdf.internal.getNumberOfPages();
      for (var page = 1; page <= pageCount; page++) {
        pdf.setPage(page);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(7);
        pdf.setTextColor(101, 113, 122);
        pdf.text('ACM · *Por cancelar se muestra según la fuente MACRO, sin conversión ni conciliación.', 10, pdf.internal.pageSize.getHeight() - 6);
        pdf.text('Página ' + page + ' de ' + pageCount, pdf.internal.pageSize.getWidth() - 10, pdf.internal.pageSize.getHeight() - 6, { align: 'right' });
      }
      pdf.save('reporte_agregados_lote_' + <?php echo json_encode($selectedImport); ?> + '.pdf');
      setPdfError('');
    } catch (error) {
      setPdfError(error && error.message ? 'No se pudo generar el PDF: ' + error.message : 'No se pudo generar el PDF.');
    }
  }
  var button = document.getElementById('cm-download-pdf');
  if (button) button.addEventListener('click', downloadPdf);
  var fxButton = document.getElementById('cm-download-fx-pdf');
  if (fxButton) fxButton.addEventListener('click', downloadFxPdf);
})();
</script>
<?php endif; ?>
<p id="cm-pdf-status" class="cm-help cm-pdf-status" role="status" aria-live="polite"></p>
</body>
</html>
