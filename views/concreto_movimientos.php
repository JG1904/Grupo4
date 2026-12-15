<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../bd/concreto_importador.php';
require_once __DIR__ . '/../bd/cuentas_cobrar_dashboard.php';
require_once __DIR__ . '/../bd/cuentas_cobrar_reporte.php';
require_once __DIR__ . '/../bd/tasa_historica.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/concreto_movimientos.php');
    exit;
}

const CONCRETO_MOVIMIENTO_DESDE = '2026-11-11';
const CONCRETO_AJUSTE_MANUAL_CARLOS_SUAREZ = 1080.0;
const CONCRETO_AJUSTE_MANUAL_CARLOS_SUAREZ_FECHA = '2026-12-02';
const CONCRETO_FACTURADO_RODRIGO_CLIENTE = 'ING. RODRIGO YAÑES';

function concreto_mov_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function concreto_mov_fecha_valida($value)
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }
    $parts = explode('-', $value);
    return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

function concreto_mov_normalizar($value)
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

function concreto_mov_es_concreto($movement)
{
    return strpos(concreto_mov_normalizar($movement['concepto'] ?? ''), 'CONCRETO') !== false;
}

function concreto_mov_es_descuento_explicito($movement)
{
    return concreto_mov_normalizar($movement['concepto'] ?? '') === 'DESCUENTO' &&
        concreto_mov_normalizar($movement['tipo_abono'] ?? '') !== 'DESCUENTO ZELLE';
}

function concreto_mov_es_diferencial_cambiario($movement)
{
    $descripcion = concreto_mov_normalizar(implode(' ', array(
        (string) ($movement['concepto'] ?? ''),
        (string) ($movement['tipo_concreto'] ?? ''),
        (string) ($movement['tipo_abono'] ?? ''),
        (string) ($movement['observacion'] ?? '')
    )));
    return strpos($descripcion, 'DIFERENCIAL CAMBIARIO') !== false;
}

function concreto_mov_clasificacion($movement)
{
    if (concreto_importador::esClienteIncobrable($movement['cliente'] ?? '')) {
        return 'incobrable';
    }

    $classification = (string) ($movement['clasificacion'] ?? 'normal');
    return in_array($classification, array('normal', 'cruce', 'incobrable'), true)
        ? $classification
        : 'normal';
}

function concreto_mov_clasificacion_nombre($classification)
{
    $labels = array(
        'normal' => 'Normal',
        'incobrable' => 'Cuenta incobrable',
        'cruce' => 'Cruce'
    );
    return $labels[$classification] ?? 'Sin clasificar';
}

function concreto_mov_facturado_usd_manual($movement)
{
    $clientKey = concreto_mov_normalizar($movement['cliente'] ?? '');
    $rodrigoKey = concreto_mov_normalizar(CONCRETO_FACTURADO_RODRIGO_CLIENTE);
    if ($clientKey !== $rodrigoKey) {
        return null;
    }

    $tipo = concreto_mov_normalizar($movement['tipo_concreto'] ?? '');
    $precios = array(
        '210N' => 190.0,
        '210TB' => 200.0
    );
    if (!isset($precios[$tipo]) || !is_numeric($movement['cantidad'] ?? null)) {
        return null;
    }

    $cantidad = (float) $movement['cantidad'];
    if ($cantidad <= 0) {
        return null;
    }

    return round($cantidad * $precios[$tipo], 2);
}

function concreto_mov_es_abono_usd_efectivo_zelle($movement)
{
    $divisa = preg_replace('/[^A-Z0-9]/', '', concreto_mov_normalizar($movement['divisa'] ?? ''));
    if (in_array($divisa, array('BS', 'VES', 'BOLIVAR', 'BOLIVARES', 'BSF'), true)) {
        return false;
    }

    if (concreto_importador::esClienteAbonosZelle($movement['cliente'] ?? '')) {
        return true;
    }

    $canal = concreto_mov_normalizar(implode(' ', array(
        (string) ($movement['banco'] ?? ''),
        (string) ($movement['tipo_abono'] ?? ''),
        (string) ($movement['concepto'] ?? '')
    )));
    return strpos($canal, 'ZELLE') !== false || strpos($canal, 'EFECTIVO') !== false;
}

function concreto_mov_abono_es_usd($movement)
{
    $montoUsd = is_numeric($movement['monto_abono'] ?? null)
        ? (float) $movement['monto_abono']
        : 0.0;
    $divisa = preg_replace('/[^A-Z0-9]/', '', concreto_mov_normalizar($movement['divisa'] ?? ''));
    return $montoUsd > 0 &&
        !in_array($divisa, array('BS', 'VES', 'BOLIVAR', 'BOLIVARES', 'BSF'), true);
}

function concreto_mov_agrupar($movements, $field)
{
    $groups = array();
    foreach ($movements as $movement) {
        $label = trim((string) ($movement[$field] ?? ''));
        $label = $label !== '' ? $label : 'Sin dato';
        $key = concreto_mov_normalizar($label);
        if (!isset($groups[$key])) {
            $groups[$key] = array(
                'label' => $label,
                'count' => 0,
                'volume' => 0.0,
                'dispatch_usd' => 0.0
            );
        }
        $groups[$key]['count']++;
        if (concreto_mov_es_concreto($movement) &&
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

function concreto_mov_numero($value, $decimals = 2)
{
    if ($value === null || $value === '') {
        return '—';
    }
    return number_format((float) $value, $decimals, ',', '.');
}

function concreto_mov_money($value, $currency)
{
    return $value === null || $value === ''
        ? '—'
        : $currency . ' ' . concreto_mov_numero($value);
}

function concreto_mov_csv_value($value, $text = false)
{
    $value = (string) ($value ?? '');
    if ($text && preg_match('/^\s*[=+\-@]/', $value)) {
        return "'" . $value;
    }
    return $value;
}

if (!isset($_SESSION['concreto_movimientos_csrf'])) {
    $_SESSION['concreto_movimientos_csrf'] = bin2hex(random_bytes(32));
}

$connection = (new cone())->connect();
$cuentasCobrarResumen = null;
$cuentasCobrarError = '';
try {
    $cuentasCobrarResumen = acm_cxc_dashboard_resumen('concreto', '2026-II', $connection);
} catch (Throwable $error) {
    error_log('No se pudo cargar el resumen de cuentas por cobrar de concreto: ' . $error->getMessage());
    $cuentasCobrarError = $error->getMessage();
}
$importador = new concreto_importador($connection);
$mensaje = '';
$tipoMensaje = 'info';
$selectedImport = isset($_GET['lote']) && is_string($_GET['lote']) ? trim($_GET['lote']) : '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['importar_concreto'])) {
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!$esAdministrador) {
        http_response_code(403);
        $mensaje = 'Solo una persona administradora puede importar movimientos.';
        $tipoMensaje = 'danger';
    } elseif (!hash_equals($_SESSION['concreto_movimientos_csrf'], $csrf)) {
        $mensaje = 'La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.';
        $tipoMensaje = 'danger';
    } else {
        $upload = isset($_FILES['archivo_movimientos']) ? $_FILES['archivo_movimientos'] : null;
        if (!is_array($upload) || !isset($upload['error']) || $upload['error'] !== UPLOAD_ERR_OK) {
            $mensaje = 'Selecciona el libro de movimientos y verifica que terminó de cargarse.';
            $tipoMensaje = 'danger';
        } elseif (!isset($upload['tmp_name'], $upload['name'], $upload['size']) ||
            !is_uploaded_file($upload['tmp_name']) ||
            !in_array(strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)), array('xlsx', 'xlsm'), true)) {
            $mensaje = 'Solo se aceptan archivos .xlsx o .xlsm cargados mediante este formulario.';
            $tipoMensaje = 'danger';
        } elseif ((int) $upload['size'] > 15 * 1024 * 1024) {
            $mensaje = 'El archivo debe pesar como máximo 15 MB.';
            $tipoMensaje = 'danger';
        } else {
            try {
                $priceUpload = isset($_FILES['archivo_precios']) ? $_FILES['archivo_precios'] : null;
                $pricePath = null;
                $priceName = null;
                if (is_array($priceUpload) && isset($priceUpload['error']) &&
                    $priceUpload['error'] !== UPLOAD_ERR_NO_FILE) {
                    if ($priceUpload['error'] !== UPLOAD_ERR_OK ||
                        !isset($priceUpload['tmp_name'], $priceUpload['name'], $priceUpload['size']) ||
                        !is_uploaded_file($priceUpload['tmp_name']) ||
                        !in_array(strtolower(pathinfo($priceUpload['name'], PATHINFO_EXTENSION)), array('xlsx', 'xlsm'), true)) {
                        throw new RuntimeException('El archivo de precios no terminó de cargarse o no es un .xlsx/.xlsm válido.');
                    }
                    if ((int) $priceUpload['size'] > 15 * 1024 * 1024) {
                        throw new RuntimeException('El libro de precios debe pesar como máximo 15 MB.');
                    }
                    $pricePath = $priceUpload['tmp_name'];
                    $priceName = $priceUpload['name'];
                }

                $result = $importador->importar(
                    $upload['tmp_name'],
                    $upload['name'],
                    $pricePath,
                    $priceName,
                    isset($usuario['cedula']) ? (string) $usuario['cedula'] : '0'
                );
                $mensaje = 'Lote ' . $result['id'] . ': ' . $result['registros'] .
                    ' movimientos válidos desde el 11/11/2026.';
                if ($result['precios'] > 0) {
                    $mensaje .= ' Se cargaron ' . $result['precios'] . ' referencias de precio y costo.';
                }
                if ($result['movimientos_anteriores'] > 0) {
                    $mensaje .= ' Se dejaron fuera ' . $result['movimientos_anteriores'] .
                        ' movimientos anteriores al período.';
                }
                if ($result['fechas_invalidas'] > 0) {
                    $mensaje .= ' Se omitieron ' . $result['fechas_invalidas'] .
                        ' filas con fecha ausente o incompatible con el año/mes de la macro; conviene revisarlas.';
                    $tipoMensaje = 'warning';
                } else {
                    $tipoMensaje = 'success';
                }
                $_SESSION['concreto_movimientos_flash'] = array(
                    'mensaje' => $mensaje,
                    'tipo' => $tipoMensaje
                );
                header('Location: concreto_movimientos.php?lote=' . rawurlencode((string) $result['id']));
                exit;
            } catch (Throwable $exception) {
                error_log('Error al importar movimientos de concreto: ' . $exception->getMessage());
                $mensaje = $exception->getMessage();
                $tipoMensaje = 'danger';
            }
        }
    }
}

if (isset($_SESSION['concreto_movimientos_flash']) && is_array($_SESSION['concreto_movimientos_flash'])) {
    $mensaje = (string) ($_SESSION['concreto_movimientos_flash']['mensaje'] ?? '');
    $tipoMensaje = (string) ($_SESSION['concreto_movimientos_flash']['tipo'] ?? 'info');
    unset($_SESSION['concreto_movimientos_flash']);
}

$importaciones = array();
$datosImportacion = array('movimientos' => array(), 'precios' => array());
$errorConsulta = '';
try {
    $importaciones = $importador->obtenerImportaciones(false);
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
    error_log('Error al consultar movimientos de concreto: ' . $exception->getMessage());
    $errorConsulta = 'No se pudieron cargar los movimientos. Verifica que la migración del módulo haya sido aplicada.';
}

$startDate = isset($_GET['desde']) && is_string($_GET['desde']) ? trim($_GET['desde']) : CONCRETO_MOVIMIENTO_DESDE;
$endDate = isset($_GET['hasta']) && is_string($_GET['hasta']) ? trim($_GET['hasta']) : '';
$search = isset($_GET['buscar']) && is_string($_GET['buscar']) ? trim($_GET['buscar']) : '';
$conceptFilter = isset($_GET['concepto']) && is_string($_GET['concepto']) ? trim($_GET['concepto']) : '';
$typeFilter = isset($_GET['tipo']) && is_string($_GET['tipo']) ? trim($_GET['tipo']) : '';
$filterWarnings = array();
$invalidDateRange = false;

if (!concreto_mov_fecha_valida($startDate)) {
    $startDate = CONCRETO_MOVIMIENTO_DESDE;
    $filterWarnings[] = 'La fecha inicial no era válida; se usó el 11/11/2026.';
} elseif ($startDate < CONCRETO_MOVIMIENTO_DESDE) {
    $startDate = CONCRETO_MOVIMIENTO_DESDE;
    $filterWarnings[] = 'El período comienza el 11/11/2026; se ajustó la fecha inicial.';
}
if ($endDate !== '' && !concreto_mov_fecha_valida($endDate)) {
    $endDate = '';
    $filterWarnings[] = 'La fecha final no era válida; se muestra hasta la última fecha cargada.';
}
if ($endDate !== '' && $endDate < $startDate) {
    $filterWarnings[] = 'La fecha final no puede ser anterior a la fecha inicial.';
    $invalidDateRange = true;
}
$filterError = implode(' ', $filterWarnings);

$concepts = array();
$types = array();
$latestMovementDate = '';
foreach ($datosImportacion['movimientos'] as $movement) {
    $date = (string) ($movement['fecha'] ?? '');
    if ($date === '' || $date < CONCRETO_MOVIMIENTO_DESDE) {
        continue;
    }
    if ($date > $latestMovementDate) {
        $latestMovementDate = $date;
    }
    $concept = trim((string) ($movement['concepto'] ?? ''));
    $type = trim((string) ($movement['tipo_concreto'] ?? ''));
    if ($concept !== '') {
        $concepts[concreto_mov_normalizar($concept)] = $concept;
    }
    if ($type !== '') {
        $types[concreto_mov_normalizar($type)] = $type;
    }
}
asort($concepts);
asort($types);

$allClassifiedMovements = array();
$classificationCounts = array('normal' => 0, 'incobrable' => 0, 'cruce' => 0);
if (!$invalidDateRange) {
    foreach ($datosImportacion['movimientos'] as $movement) {
        $date = (string) ($movement['fecha'] ?? '');
        if ($date === '' || $date < CONCRETO_MOVIMIENTO_DESDE ||
            $date < $startDate || ($endDate !== '' && $date > $endDate)) {
            continue;
        }
        if ($conceptFilter !== '' && concreto_mov_normalizar($movement['concepto']) !== $conceptFilter) {
            continue;
        }
        if ($typeFilter !== '' && concreto_mov_normalizar($movement['tipo_concreto']) !== $typeFilter) {
            continue;
        }
        if ($search !== '') {
            $haystack = concreto_mov_normalizar(implode(' ', array(
                $movement['boleta'], $movement['cliente'], $movement['concepto'],
                $movement['tipo_concreto'], $movement['banco'], $movement['referencia'],
                $movement['obra'], $movement['observacion']
            )));
            if (strpos($haystack, concreto_mov_normalizar($search)) === false) {
                continue;
            }
        }
        $movement['clasificacion'] = concreto_mov_clasificacion($movement);
        $classificationCounts[$movement['clasificacion']]++;
        $allClassifiedMovements[] = $movement;
    }
}

$classificationFilter = isset($_GET['clasificacion']) && in_array(
    $_GET['clasificacion'],
    array('actual', 'normal', 'incobrable', 'cruce', 'todos'),
    true
) ? $_GET['clasificacion'] : 'actual';
$filteredMovements = array_values(array_filter($allClassifiedMovements, function ($movement) use ($classificationFilter) {
    if ($classificationFilter === 'todos') {
        return true;
    }
    if ($classificationFilter === 'actual') {
        return in_array($movement['clasificacion'], array('normal', 'incobrable'), true);
    }
    return $movement['clasificacion'] === $classificationFilter;
}));
$analysisMovements = array_values(array_filter($allClassifiedMovements, function ($movement) {
    return $movement['clasificacion'] === 'normal';
}));
$fechasAbonosParaTasa = array();
if (!$invalidDateRange) {
    foreach ($datosImportacion['movimientos'] as $movement) {
        $fechaAbono = (string) ($movement['fecha'] ?? '');
        if (!concreto_mov_fecha_valida($fechaAbono) ||
            $fechaAbono < CONCRETO_MOVIMIENTO_DESDE ||
            $fechaAbono < $startDate ||
            ($endDate !== '' && $fechaAbono > $endDate) ||
            concreto_mov_clasificacion($movement) === 'cruce' ||
            concreto_mov_es_descuento_explicito($movement) ||
            !concreto_mov_abono_es_usd($movement)) {
            continue;
        }
        $fechasAbonosParaTasa[] = $fechaAbono;
    }
}
$tasasAbonosPorFecha = array();
$fechasAbonosSinTasa = array();
$fechasAbonosParaTasa = array_values(array_unique($fechasAbonosParaTasa));
if (!empty($fechasAbonosParaTasa)) {
    $resultadoTasasAbonos = consultar_tasas_bcv_historicas($fechasAbonosParaTasa);
    if (!empty($resultadoTasasAbonos['ok'])) {
        $tasasAbonosPorFecha = $resultadoTasasAbonos['tasas'];
    } else {
        $fechasAbonosSinTasa = $fechasAbonosParaTasa;
    }
    $fechasAbonosSinTasa = array_values(array_diff($fechasAbonosSinTasa, array_keys($tasasAbonosPorFecha)));
}
$detailHeading = array(
    'actual' => 'Movimientos normales e incobrables',
    'normal' => 'Movimientos normales',
    'incobrable' => 'Cuentas incobrables',
    'cruce' => 'Movimientos de cruce',
    'todos' => 'Movimientos de todas las clasificaciones'
);

$usdSettlementGroups = array();
$unassignedUsdPaymentRows = 0;
if (!$invalidDateRange) {
    foreach ($datosImportacion['movimientos'] as $movement) {
        $date = (string) ($movement['fecha'] ?? '');
        if ($date === '' || $date < $startDate || ($endDate !== '' && $date > $endDate)) {
            continue;
        }
        if (concreto_mov_clasificacion($movement) !== 'normal') {
            continue;
        }
        $paymentAmount = $movement['monto_abono'] === null ? 0.0 : (float) $movement['monto_abono'];
        $isUsdPayment = $paymentAmount > 0 && concreto_mov_es_abono_usd_efectivo_zelle($movement);
        $client = trim((string) ($movement['cliente'] ?? ''));
        $clientKey = concreto_mov_normalizar($client);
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
                'abono_usd' => 0.0
            );
        }

        if (!concreto_mov_es_descuento_explicito($movement) &&
            !concreto_mov_es_diferencial_cambiario($movement) &&
            $movement['monto_despacho'] !== null && $movement['monto_despacho'] !== '') {
            $dispatchAmount = (float) $movement['monto_despacho'];
            $manualDispatchAmount = concreto_mov_facturado_usd_manual($movement);
            if ($manualDispatchAmount !== null) {
                $dispatchAmount = $manualDispatchAmount;
            }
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
        }
    }
}

$manualCarlosSuarezPaymentFound = false;
foreach ($datosImportacion['movimientos'] as $movement) {
    $movementDate = (string) ($movement['fecha'] ?? '');
    $movementClientKey = concreto_mov_normalizar($movement['cliente'] ?? '');
    $manualClientKey = concreto_mov_normalizar('ING. CARLOS SUAREZ');
    $paymentAmount = is_numeric($movement['monto_abono'] ?? null)
        ? (float) $movement['monto_abono']
        : 0.0;
    if ($movementDate === CONCRETO_AJUSTE_MANUAL_CARLOS_SUAREZ_FECHA &&
        $movementClientKey === $manualClientKey &&
        concreto_mov_clasificacion($movement) === 'normal' &&
        concreto_mov_es_abono_usd_efectivo_zelle($movement) &&
        abs($paymentAmount - CONCRETO_AJUSTE_MANUAL_CARLOS_SUAREZ) < 0.001) {
        $manualCarlosSuarezPaymentFound = true;
        break;
    }
}

if (!$invalidDateRange &&
    $startDate <= CONCRETO_AJUSTE_MANUAL_CARLOS_SUAREZ_FECHA &&
    ($endDate === '' || $endDate >= CONCRETO_AJUSTE_MANUAL_CARLOS_SUAREZ_FECHA) &&
    !$manualCarlosSuarezPaymentFound) {
    $manualClientKey = concreto_mov_normalizar('ING. CARLOS SUAREZ');
    if (!isset($usdSettlementGroups[$manualClientKey])) {
        $usdSettlementGroups[$manualClientKey] = array(
            'cliente' => 'ING. CARLOS SUAREZ',
            'despacho_usd' => 0.0,
            'despachos' => array(),
            'abono_usd' => 0.0
        );
    }
    $usdSettlementGroups[$manualClientKey]['abono_usd'] += CONCRETO_AJUSTE_MANUAL_CARLOS_SUAREZ;
}

$usdSettlementClients = array_values(array_filter($usdSettlementGroups, function ($group) {
    return $group['abono_usd'] > 0;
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
    if (concreto_mov_es_concreto($movement) &&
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
                (string) ($movement['tipo_concreto'] ?? ''),
                (string) ($movement['obra'] ?? '')
            )))),
            'cantidad' => is_numeric($movement['cantidad'] ?? null) ? (float) $movement['cantidad'] : null,
            'monto_usd' => (float) $movement['monto_despacho']
        );
    }
    if ($movement['monto_abono'] !== null && $movement['monto_abono'] !== '') {
        $summary['credit_usd'] += (float) $movement['monto_abono'];
        $summary['credit_usd_rows']++;
    }
    $montoAbonoUsd = is_numeric($movement['monto_abono'] ?? null)
        ? (float) $movement['monto_abono']
        : 0.0;
    $montoAbonoBs = is_numeric($movement['monto_abono_bs'] ?? null)
        ? (float) $movement['monto_abono_bs']
        : 0.0;
    $fechaAbono = (string) ($movement['fecha'] ?? '');
    $tasaBcv = concreto_mov_abono_es_usd($movement) && isset($tasasAbonosPorFecha[$fechaAbono])
        ? (float) $tasasAbonosPorFecha[$fechaAbono]
        : null;
    $equivalenteBcvBs = $tasaBcv !== null ? $montoAbonoUsd * $tasaBcv : null;
    $montoBsResumen = $montoAbonoBs > 0 ? $montoAbonoBs : $equivalenteBcvBs;
    if ($equivalenteBcvBs !== null) {
        $summary['credit_bs_equivalente_bcv'] += $equivalenteBcvBs;
        $summary['credit_bs_bcv_rows']++;
    }
    if ($montoBsResumen !== null) {
        $summary['credit_bs'] += $montoBsResumen;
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
    if (concreto_mov_es_concreto($movement) && $movement['cantidad'] !== null && $movement['cantidad'] !== '') {
        $monthlyStats[$monthKey]['volume'] += (float) $movement['cantidad'];
    }
    if ($movement['monto_despacho'] !== null && $movement['monto_despacho'] !== '') {
        $monthlyStats[$monthKey]['dispatch_usd'] += (float) $movement['monto_despacho'];
    }
}
ksort($monthlyStats);
$monthlyStats = array_values($monthlyStats);
$clientStats = concreto_mov_agrupar($analysisMovements, 'cliente');
$workStats = concreto_mov_agrupar($analysisMovements, 'obra');
$typeStats = concreto_mov_agrupar(
    array_values(array_filter($analysisMovements, 'concreto_mov_es_concreto')),
    'tipo_concreto'
);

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
    if (concreto_mov_es_concreto($movement) &&
        ($movement['cantidad'] === null || $movement['cantidad'] === '')) {
        $quality['missing_quantity']++;
    }
    $hasPayment = ($movement['monto_abono'] !== null && (float) $movement['monto_abono'] != 0.0) ||
        ($movement['monto_abono_bs'] !== null && (float) $movement['monto_abono_bs'] != 0.0);
    if ($hasPayment &&
        (trim((string) ($movement['banco'] ?? '')) === '' ||
         trim((string) ($movement['referencia'] ?? '')) === '')) {
        $quality['payments_without_details']++;
    }

    $fingerprintFields = array(
        'fecha', 'boleta', 'cliente', 'concepto', 'tipo_concreto',
        'cantidad', 'precio_unitario', 'monto_despacho', 'monto_abono', 'monto_abono_bs'
    );
    $fingerprint = array();
    foreach ($fingerprintFields as $field) {
        $fingerprint[] = concreto_mov_normalizar((string) ($movement[$field] ?? ''));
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
$priceReferenceCount = count($datosImportacion['precios']);
$qualityLabels = array(
    'missing_ticket' => 'Sin número de boleta',
    'missing_client' => 'Sin cliente',
    'missing_quantity' => 'Concreto sin cantidad',
    'payments_without_details' => 'Abono sin banco o referencia',
    'duplicate_rows' => 'Filas idénticas posibles'
);
$qualityNotes = array();
foreach ($qualityLabels as $key => $label) {
    if ($quality[$key] > 0) {
        $qualityNotes[] = $label . ': ' . $quality[$key];
    }
}
if ((int) ($selectedImportInfo['fechas_invalidas'] ?? 0) > 0) {
    $qualityNotes[] = 'Fechas omitidas: ' . (int) $selectedImportInfo['fechas_invalidas'];
}

$cxcSemanalFilas = array();
$cxcSemanalFechasInvalidas = 0;
if (!$invalidDateRange) {
    foreach ($datosImportacion['movimientos'] as $movement) {
        $fecha = (string) ($movement['fecha'] ?? '');
        if (!concreto_mov_fecha_valida($fecha)) {
            $tieneDespacho = is_numeric($movement['monto_despacho'] ?? null) && (float) $movement['monto_despacho'] > 0;
            $tieneAbono = (is_numeric($movement['monto_abono'] ?? null) && (float) $movement['monto_abono'] > 0) ||
                (is_numeric($movement['monto_abono_bs'] ?? null) && (float) $movement['monto_abono_bs'] > 0);
            if ($tieneDespacho || $tieneAbono) {
                $cxcSemanalFechasInvalidas++;
            }
            continue;
        }
        if ($fecha < CONCRETO_MOVIMIENTO_DESDE || $fecha < $startDate || ($endDate !== '' && $fecha > $endDate)) {
            continue;
        }
        $clasificacion = concreto_mov_clasificacion($movement);
        if ($clasificacion === 'cruce' ||
            concreto_mov_es_descuento_explicito($movement) ||
            concreto_mov_es_diferencial_cambiario($movement)) {
            continue;
        }

        $boleta = trim((string) ($movement['boleta'] ?? ''));
        $clienteFuente = trim((string) ($movement['cliente'] ?? ''));
        $cliente = $clienteFuente !== '' ? $clienteFuente : 'Sin cliente';
        $montoDespacho = is_numeric($movement['monto_despacho'] ?? null)
            ? (float) $movement['monto_despacho']
            : 0.0;
        if ($montoDespacho > 0) {
            $detalle = trim(implode(' · ', array_filter(array(
                (string) ($movement['concepto'] ?? ''),
                (string) ($movement['tipo_concreto'] ?? ''),
                is_numeric($movement['cantidad'] ?? null)
                    ? number_format((float) $movement['cantidad'], 3, ',', '.') . ' m³'
                    : ''
            ))));
            $cxcSemanalFilas[] = array(
                'tipo' => 'despacho',
                'fecha' => $fecha,
                'boleta' => $boleta,
                'cliente' => $cliente,
                'cliente_clave' => $clienteFuente !== '' ? concreto_mov_normalizar($clienteFuente) : '',
                'detalle' => $detalle,
                'monto_usd' => $montoDespacho,
                'monto_bs' => null,
                'monto_bs_tipo' => '',
                'tasa_bcv' => null,
                'referencia' => ''
            );
        }

        $montoAbonoUsd = is_numeric($movement['monto_abono'] ?? null)
            ? (float) $movement['monto_abono']
            : 0.0;
        $montoAbonoBsFuente = is_numeric($movement['monto_abono_bs'] ?? null)
            ? (float) $movement['monto_abono_bs']
            : 0.0;
        if ($montoAbonoUsd > 0 || $montoAbonoBsFuente > 0) {
            $tasaAbono = concreto_mov_abono_es_usd($movement) && isset($tasasAbonosPorFecha[$fecha])
                ? (float) $tasasAbonosPorFecha[$fecha]
                : null;
            $montoAbonoBs = $montoAbonoBsFuente > 0
                ? $montoAbonoBsFuente
                : ($tasaAbono !== null ? $montoAbonoUsd * $tasaAbono : null);
            $cxcSemanalFilas[] = array(
                'tipo' => 'abono',
                'fecha' => $fecha,
                'boleta' => $boleta,
                'cliente' => $cliente,
                'cliente_clave' => $clienteFuente !== '' ? concreto_mov_normalizar($clienteFuente) : '',
                'detalle' => '',
                'monto_usd' => $montoAbonoUsd > 0 ? $montoAbonoUsd : null,
                'monto_bs' => $montoAbonoBs,
                'monto_bs_tipo' => $montoAbonoBsFuente > 0
                    ? 'Monto Bs. registrado'
                    : ($tasaAbono !== null ? 'USD × tasa BCV' : ''),
                'tasa_bcv' => $tasaAbono,
                'referencia' => trim(implode(' ', array_filter(array(
                    (string) ($movement['banco'] ?? ''),
                    (string) ($movement['referencia'] ?? ''),
                    (string) ($movement['divisa'] ?? '')
                ))))
            );
        }
    }
}
$cxcSemanalResultado = acm_cxc_semanal_resumir_por_cliente($cxcSemanalFilas);
$cxcSemanalResultado['fechas_invalidas'] += $cxcSemanalFechasInvalidas;
$cxcSemanalArea = 'Concreto';
$cxcSemanalId = 'concreto';
$cxcSemanalModoCliente = true;
$cxcSemanalNota = 'Por cliente y semana: CxC = máximo(despachado USD − abonado USD, 0). Los abonos se comparan solo dentro de la misma semana y no compensan despachos de otros clientes o semanas.';

$reporteMovimientos = array();
foreach ($allClassifiedMovements as $movement) {
    if (concreto_mov_es_descuento_explicito($movement) || concreto_mov_es_diferencial_cambiario($movement)) {
        continue;
    }
    $reporteMovimientos[] = array(
        'fecha' => (string) ($movement['fecha'] ?? ''),
        'cliente' => (string) ($movement['cliente'] ?? ''),
        'detalle' => trim(implode(' · ', array_filter(array(
            (string) ($movement['concepto'] ?? ''),
            (string) ($movement['tipo_concreto'] ?? '')
        )))),
        'cantidad' => concreto_mov_es_concreto($movement) && is_numeric($movement['cantidad'] ?? null)
            ? (float) $movement['cantidad']
            : 0.0,
        'facturado_usd' => is_numeric($movement['monto_despacho'] ?? null)
            ? (float) $movement['monto_despacho']
            : 0.0,
        'clasificacion' => (string) ($movement['clasificacion'] ?? 'normal')
    );
}
$reporteAbonos = array();
foreach ($analysisMovements as $movement) {
    if (concreto_mov_es_descuento_explicito($movement) || concreto_mov_es_diferencial_cambiario($movement)) {
        continue;
    }
    $montoUsd = is_numeric($movement['monto_abono'] ?? null) && (float) $movement['monto_abono'] > 0
        ? (float) $movement['monto_abono']
        : null;
    $montoBs = is_numeric($movement['monto_abono_bs'] ?? null) && (float) $movement['monto_abono_bs'] > 0
        ? (float) $movement['monto_abono_bs']
        : null;
    if ($montoUsd === null && $montoBs === null) {
        continue;
    }
    $reporteAbonos[] = array(
        'fecha' => (string) ($movement['fecha'] ?? ''),
        'cliente' => (string) ($movement['cliente'] ?? ''),
        'referencia' => trim(implode(' · ', array_filter(array(
            (string) ($movement['boleta'] ?? ''),
            (string) ($movement['banco'] ?? ''),
            (string) ($movement['referencia'] ?? '')
        )))),
        'monto_usd' => $montoUsd,
        'monto_bs' => $montoBs,
        'tasa_bcv' => is_numeric($movement['tasa'] ?? null) && (float) $movement['tasa'] > 0
            ? (float) $movement['tasa']
            : null
    );
}
$reporteProducto = acm_cxc_reporte_compilar(
    'concreto',
    'Concreto',
    'm³',
    $startDate,
    $endDate,
    $reporteMovimientos,
    $reporteAbonos
);
if (isset($_GET['informe']) && in_array($_GET['informe'], array('pdf', 'xlsx'), true)) {
    if ($errorConsulta !== '' || $selectedImport === '') {
        http_response_code(503);
        exit('No se puede generar el informe porque no hay una importación de concreto disponible.');
    }
    if ($invalidDateRange) {
        http_response_code(422);
        exit('No se puede generar el informe porque el rango de fechas no es válido.');
    }
    acm_cxc_reporte_generar($reporteProducto, $_GET['informe'], $connection);
}

if (isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="movimientos_concreto_desde_2026-11-11.csv"');
    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'w');
    fputcsv($output, array(
        'Fecha', 'Fila macro', 'Boleta', 'Cliente', 'Concepto', 'Tipo concreto', 'Cantidad',
        'P.U. USD', 'Despacho USD', 'Abono USD', 'Abono Bs', 'Por cancelar fuente',
        'Tasa', 'Banco', 'Referencia', 'Divisa', 'Obra', 'Observación', 'Clasificación'
    ), ';');
    foreach ($filteredMovements as $movement) {
        $row = array(
            $movement['fecha'], $movement['fila_origen'], $movement['boleta'], $movement['cliente'],
            $movement['concepto'], $movement['tipo_concreto'], $movement['cantidad'],
            $movement['precio_unitario'], $movement['monto_despacho'], $movement['monto_abono'],
            $movement['monto_abono_bs'], $movement['por_cancelar'], $movement['tasa'], $movement['banco'],
            $movement['referencia'], $movement['divisa'], $movement['obra'], $movement['observacion'],
            concreto_mov_clasificacion_nombre($movement['clasificacion'])
        );
        foreach ($row as $index => $value) {
            if (in_array($index, array(2, 3, 4, 5, 13, 14, 15, 16, 17, 18), true)) {
                $row[$index] = concreto_mov_csv_value($value, true);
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
    'typeLabels' => array_column(array_slice($typeStats, 0, 8), 'label'),
    'typeVolumes' => array_map(function ($row) { return round($row['volume'], 3); }, array_slice($typeStats, 0, 8)),
    'clientLabels' => array_column(array_slice($clientStats, 0, 8), 'label'),
    'clientVolumes' => array_map(function ($row) { return round($row['volume'], 3); }, array_slice($clientStats, 0, 8))
);
$portalUrl = 'acm_portal.php';
$cuentasCobrarUrl = $esAdministrador
    ? 'cuentas_cobrar.php?semestre=2026-II&area=concreto'
    : '../views_usuario/cuentas_cobrar.php?semestre=2026-II&area=concreto';
$costReportPath = $esAdministrador
    ? 'concreto_informes_legacy.php'
    : '../views_usuario/concreto_informes_legacy.php';
$costReportParams = array(
    'lote' => $selectedImport,
    'informe' => 'cement_cost'
);
if ($startDate !== CONCRETO_MOVIMIENTO_DESDE) {
    $costReportParams['desde'] = $startDate;
}
if ($endDate !== '') {
    $costReportParams['hasta'] = $endDate;
}
if ($typeFilter !== '') {
    $costReportParams['cemento'] = concreto_mov_normalizar($typeFilter);
}
$costReportUrl = $costReportPath . '?' . http_build_query($costReportParams);
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$estructurasCostoUrl = $esAdministrador
    ? 'concreto_estructuras_costo.php'
    : '../views_usuario/concreto_estructuras_costo.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Movimientos de concreto | ACM</title>
  <link rel="stylesheet" href="../css/concreto-movimientos.css?v=<?php echo filemtime(dirname(__DIR__) . '/css/concreto-movimientos.css'); ?>">
  <link rel="stylesheet" href="../css/cuentas-cobrar-semanal.css">
</head>
<body>
<header class="cm-header">
  <a class="cm-brand" href="<?php echo concreto_mov_escape($portalUrl); ?>">
    <img src="../images/acm-logo.jpeg" alt="ACM">
    <span><strong>ACM · Concreto</strong><small>Control de movimientos y despachos</small></span>
  </a>
  <nav aria-label="Navegación">
    <a href="<?php echo concreto_mov_escape($portalUrl); ?>">Portal ACM</a>
    <a href="<?php echo concreto_mov_escape($estructurasCostoUrl); ?>">Estructuras de costo</a>
    <a href="<?php echo concreto_mov_escape($logoutUrl); ?>">Cerrar sesión</a>
  </nav>
</header>

<main class="cm-page">
  <section class="cm-intro">
    <p class="cm-eyebrow">Período de trabajo · Semestre I 2027</p>
    <h1>Movimientos de concreto</h1>
    <p>La hoja <strong>MACRO</strong> es la fuente de despachos, abonos y demás movimientos. El reporte comienza el 11/11/2026 y no combina importes de monedas distintas.</p>
  </section>

  <section class="cm-panel" aria-label="Cuentas por cobrar de concreto">
    <div class="cm-panel-heading">
      <div><p class="cm-eyebrow">Semestre II 2026 · Concreto</p><h2>Cuentas por cobrar</h2></div>
      <?php if ($cuentasCobrarResumen !== null): ?>
      <span class="cm-badge"><?php echo concreto_mov_escape(acm_cxc_dashboard_formatear_saldo($cuentasCobrarResumen['saldo'], $cuentasCobrarResumen['moneda'])); ?></span>
      <?php else: ?>
      <span class="cm-badge"><?php echo $cuentasCobrarError !== '' ? 'No disponible' : 'Sin relación importada'; ?></span>
      <?php endif; ?>
    </div>
    <?php if ($cuentasCobrarError !== ''): ?>
    <p class="cm-help" role="alert">No se pudieron consultar las cuentas por cobrar: <?php echo concreto_mov_escape($cuentasCobrarError); ?></p>
    <?php elseif ($cuentasCobrarResumen !== null): ?>
    <p class="cm-help">Saldo de la última relación importada · <?php echo (int) $cuentasCobrarResumen['cantidad_clientes']; ?> clientes · Carga del <?php echo concreto_mov_escape(date('d/m/Y', strtotime($cuentasCobrarResumen['fecha_carga']))); ?>. No es un cálculo en vivo de despachos menos abonos.</p>
    <?php else: ?>
    <p class="cm-help">No hay una relación de cuentas por cobrar importada para este semestre.</p>
    <?php endif; ?>
    <a class="cm-secondary-button" href="<?php echo concreto_mov_escape($cuentasCobrarUrl); ?>">Ver detalle por cliente</a>
  </section>
  <?php require __DIR__ . '/partials/cuentas_cobrar_semanal.php'; ?>

  <?php if ($mensaje !== ''): ?>
    <div class="cm-alert cm-alert--<?php echo concreto_mov_escape($tipoMensaje); ?>" role="status"><?php echo concreto_mov_escape($mensaje); ?></div>
  <?php endif; ?>
  <?php if ($errorConsulta !== ''): ?>
    <div class="cm-alert cm-alert--danger" role="alert"><?php echo concreto_mov_escape($errorConsulta); ?></div>
  <?php endif; ?>
  <?php if ($filterError !== ''): ?>
    <div class="cm-alert cm-alert--warning" role="status"><?php echo concreto_mov_escape($filterError); ?></div>
  <?php endif; ?>

  <?php if ($esAdministrador): ?>
    <section class="cm-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Carga de fuente</p><h2>Importar libro de movimientos</h2></div>
        <span class="cm-badge">Solo administradores</span>
      </div>
      <form class="cm-upload" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?php echo concreto_mov_escape($_SESSION['concreto_movimientos_csrf']); ?>">
        <label for="archivo_movimientos">Libro Excel con la hoja MACRO</label>
        <input id="archivo_movimientos" name="archivo_movimientos" type="file" accept=".xlsx,.xlsm" required>
        <label for="archivo_precios">Libro de precios y costos (opcional)</label>
        <input id="archivo_precios" name="archivo_precios" type="file" accept=".xlsx,.xlsm">
        <button type="submit" name="importar_concreto" value="1">Importar movimientos</button>
      </form>
      <p class="cm-help">Ambos libros aceptan .xlsx o .xlsm, hasta 15 MB cada uno. Se leen los datos guardados; las macros no se ejecutan. Las filas anteriores al 11/11/2026 quedan fuera y las fechas incompatibles se informan.</p>
    </section>
  <?php endif; ?>

  <?php if (count($importaciones) > 0): ?>
    <section class="cm-panel cm-filters-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Informe</p><h2>Filtrar movimientos</h2></div>
        <span class="cm-badge">
          <?php echo count($analysisMovements); ?> normales ·
          <?php echo (int) $classificationCounts['incobrable']; ?> incobrables
        </span>
      </div>
      <form class="cm-filters" method="get">
        <label>Lote
          <select name="lote">
            <?php foreach ($importaciones as $importacion): ?>
              <option value="<?php echo concreto_mov_escape($importacion['id']); ?>" <?php echo (string) $importacion['id'] === $selectedImport ? 'selected' : ''; ?>>
                #<?php echo concreto_mov_escape($importacion['id']); ?> · <?php echo concreto_mov_escape($importacion['archivo_movimientos']); ?> ·
                <?php echo concreto_mov_escape($importacion['cantidad_registros']); ?> movimientos ·
                <?php echo concreto_mov_escape($importacion['movimientos_anteriores']); ?> anteriores ·
                <?php echo concreto_mov_escape($importacion['fechas_invalidas']); ?> fechas omitidas
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Desde
          <input type="date" name="desde" min="2026-11-11" value="<?php echo concreto_mov_escape($startDate); ?>">
        </label>
        <label>Hasta
          <input type="date" name="hasta" min="2026-11-11" value="<?php echo concreto_mov_escape($endDate); ?>">
        </label>
        <label>Concepto
          <select name="concepto">
            <option value="">Todos</option>
            <?php foreach ($concepts as $normalized => $concept): ?>
              <option value="<?php echo concreto_mov_escape($normalized); ?>" <?php echo $normalized === concreto_mov_normalizar($conceptFilter) ? 'selected' : ''; ?>>
                <?php echo concreto_mov_escape($concept); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Tipo de concreto
          <select name="tipo">
            <option value="">Todos</option>
            <?php foreach ($types as $normalized => $type): ?>
              <option value="<?php echo concreto_mov_escape($normalized); ?>" <?php echo $normalized === concreto_mov_normalizar($typeFilter) ? 'selected' : ''; ?>>
                <?php echo concreto_mov_escape($type); ?>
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
            <option value="todos" <?php echo $classificationFilter === 'todos' ? 'selected' : ''; ?>>Todas las clasificaciones</option>
          </select>
        </label>
        <label class="cm-search">Buscar
          <input type="search" name="buscar" value="<?php echo concreto_mov_escape($search); ?>" placeholder="Boleta, cliente, banco, obra…">
        </label>
        <div class="cm-filter-actions">
          <button type="submit">Aplicar filtros</button>
          <a class="cm-secondary-button" href="?lote=<?php echo concreto_mov_escape($selectedImport); ?>">Limpiar</a>
        </div>
      </form>
      <p class="cm-help">
        Período disponible: 11/11/2026<?php echo $latestMovementDate !== '' ? ' a ' . concreto_mov_escape(date('d/m/Y', strtotime($latestMovementDate))) : ''; ?>.
        <?php if ($endDate === ''): ?>Sin fecha final, se muestran los movimientos hasta la última fecha cargada.<?php endif; ?>
        Los indicadores, gráficos y el análisis BCV incluyen solo movimientos normales; las cuentas incobrables se identifican en el detalle y quedan fuera de esos cálculos.
      </p>
      <?php if ($errorConsulta === ''): ?>
        <p class="cm-help">El informe consolida el rango seleccionado e incluye abonos en USD/Bs. y la última relación histórica de CxC, separada del saldo del período.</p>
        <div class="cm-filter-actions">
          <a class="cm-export" href="<?php echo concreto_mov_escape($reportePdfUrl); ?>">Informe PDF</a>
          <a class="cm-export" href="<?php echo concreto_mov_escape($reporteExcelUrl); ?>">Informe Excel</a>
        </div>
      <?php endif; ?>
    </section>

    <?php
    $summaryCards = array(
        array('Movimientos normales', number_format($summary['count'], 0, ',', '.')),
        array('Volumen de concreto', $summary['volume_rows'] > 0 ? concreto_mov_numero($summary['volume'], 3) . ' m³' : '—'),
        array('Despachos normales', $summary['dispatch_rows'] > 0 ? concreto_mov_money($summary['dispatch_usd'], '$') : '—'),
        array('Abonos en USD', $summary['credit_usd_rows'] > 0 ? concreto_mov_money($summary['credit_usd'], '$') : '—'),
        array('Abonos Bs. / equivalencia BCV', $summary['credit_bs_rows'] > 0 ? concreto_mov_money($summary['credit_bs'], 'Bs.') : '—')
    );
    ?>
    <?php if ($selectedImportInfo !== null): ?>
      <section class="cm-panel cm-reference-panel">
        <div>
          <p class="cm-eyebrow">Costos y precios</p>
          <h2><?php echo $priceReferenceCount > 0 ? 'Referencias cargadas' : 'Sin libro de precios en este lote'; ?></h2>
          <p class="cm-help">
            <?php if ($priceReferenceCount > 0): ?>
              Se encontraron <?php echo $priceReferenceCount; ?> referencias en
              <strong><?php echo concreto_mov_escape($selectedImportInfo['archivo_precios']); ?></strong>.
              <a class="cm-inline-link" href="<?php echo concreto_mov_escape($costReportUrl); ?>">Abrir análisis de costos por mes y tipo</a>
            <?php else: ?>
              Importa nuevamente la macro junto con el libro de precios para habilitar el análisis de tarifas y componentes de costo. El lote actual se conserva.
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
              <span><?php echo concreto_mov_escape($card[0]); ?></span>
              <strong><?php echo concreto_mov_escape($card[1]); ?></strong>
              <small data-dispatch-card-bs>Equivalente BCV: calculando…</small>
              <small>Presiona para ver el desglose</small>
            </button>
          <?php elseif ($index >= 3): ?>
            <button type="button" class="cm-summary-trigger" data-abonos-detalle-toggle aria-expanded="false" aria-controls="cm-abonos-detail">
              <span><?php echo concreto_mov_escape($card[0]); ?></span>
              <strong><?php echo concreto_mov_escape($card[1]); ?></strong>
              <small>Presiona para ver el desglose</small>
            </button>
          <?php else: ?>
            <span><?php echo concreto_mov_escape($card[0]); ?></span>
            <strong><?php echo concreto_mov_escape($card[1]); ?></strong>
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
          <thead><tr><th>Fecha despacho</th><th>Cliente</th><th>Boleta</th><th>Concepto / tipo / obra</th><th>Cantidad (m³)</th><th>Despacho (USD)</th><th>Tasa BCV (Bs./USD)</th><th>Fecha de tasa</th><th>Equivalente (Bs.)</th></tr></thead>
          <tbody>
            <?php if (empty($despachosDetalle)): ?>
              <tr><td colspan="9">No hay despachos en el período y filtros seleccionados.</td></tr>
            <?php else: ?>
              <?php foreach ($despachosDetalle as $indiceDespacho => $despachoDetalle): ?>
                <tr data-dispatch-detail-row="<?php echo (int) $indiceDespacho; ?>">
                  <td><?php echo concreto_mov_escape(date('d/m/Y', strtotime($despachoDetalle['fecha']))); ?></td>
                  <td><?php echo concreto_mov_escape($despachoDetalle['cliente']); ?></td>
                  <td><?php echo concreto_mov_escape($despachoDetalle['boleta'] !== '' ? $despachoDetalle['boleta'] : 'Sin boleta'); ?></td>
                  <td><?php echo concreto_mov_escape($despachoDetalle['detalle'] !== '' ? $despachoDetalle['detalle'] : 'Despacho registrado'); ?></td>
                  <td class="cm-number"><?php echo $despachoDetalle['cantidad'] !== null ? concreto_mov_escape(concreto_mov_numero($despachoDetalle['cantidad'], 3)) : '—'; ?></td>
                  <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_money($despachoDetalle['monto_usd'], 'US$')); ?></td>
                  <td class="cm-number" data-dispatch-rate>Calculando…</td>
                  <td data-dispatch-rate-date>—</td>
                  <td class="cm-number" data-dispatch-bs>Calculando…</td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <tfoot><tr>
            <td colspan="5">Total de despachos del período</td>
            <td class="cm-number"><?php echo $summary['dispatch_rows'] > 0 ? concreto_mov_escape(concreto_mov_money($summary['dispatch_usd'], 'US$')) : '—'; ?></td>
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
      <p class="cm-help">El total en Bs. suma el monto registrado en bolívares cuando existe; de lo contrario, calcula el abono USD × tasa oficial BCV de la fecha. Un equivalente calculado no significa que ese monto se haya recibido en bolívares.</p>
      <div class="cm-table-scroll">
        <table class="cm-abonos-detail-table">
          <thead><tr><th>Fecha</th><th>Cliente</th><th>Boleta / referencia</th><th>Abono (USD)</th><th>Tasa BCV (Bs./USD)</th><th>Cálculo del equivalente BCV</th><th>Bs. sumados al indicador</th></tr></thead>
          <tbody>
            <?php if (empty($abonosDetalle)): ?>
              <tr><td colspan="7">No hay abonos en el período y filtros seleccionados.</td></tr>
            <?php else: ?>
              <?php foreach ($abonosDetalle as $abonoDetalle): ?>
                <tr>
                  <td><?php echo concreto_mov_escape(date('d/m/Y', strtotime($abonoDetalle['fecha']))); ?></td>
                  <td><?php echo concreto_mov_escape($abonoDetalle['cliente']); ?></td>
                  <td><?php echo concreto_mov_escape($abonoDetalle['referencia']); ?></td>
                  <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_money($abonoDetalle['monto_usd'], '$')); ?></td>
                  <td class="cm-number"><?php echo $abonoDetalle['tasa_bcv'] !== null ? concreto_mov_escape(number_format($abonoDetalle['tasa_bcv'], 4, ',', '.')) : 'No disponible'; ?></td>
                  <td class="cm-number">
                    <?php if ($abonoDetalle['equivalente_bcv_bs'] !== null): ?>
                      <?php echo concreto_mov_escape(concreto_mov_money($abonoDetalle['monto_usd'], '$')); ?>
                      × <?php echo concreto_mov_escape(number_format($abonoDetalle['tasa_bcv'], 4, ',', '.')); ?>
                      = <?php echo concreto_mov_escape(concreto_mov_money($abonoDetalle['equivalente_bcv_bs'], 'Bs.')); ?>
                    <?php elseif ($abonoDetalle['monto_usd'] !== null): ?>
                      No disponible
                    <?php else: ?>
                      No aplica
                    <?php endif; ?>
                  </td>
                  <td class="cm-number">
                    <?php echo concreto_mov_escape(concreto_mov_money($abonoDetalle['monto_bs_resumen'], 'Bs.')); ?>
                    <small><?php echo concreto_mov_escape($abonoDetalle['metodo_bs']); ?></small>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <tfoot><tr>
            <td colspan="3">Totales del resumen</td>
            <td class="cm-number"><?php echo $summary['credit_usd_rows'] > 0 ? concreto_mov_escape(concreto_mov_money($summary['credit_usd'], '$')) : '—'; ?></td>
            <td>—</td>
            <td class="cm-number"><?php echo $summary['credit_bs_bcv_rows'] > 0 ? concreto_mov_escape(concreto_mov_money($summary['credit_bs_equivalente_bcv'], 'Bs.')) : '—'; ?></td>
            <td class="cm-number"><?php echo $summary['credit_bs_rows'] > 0 ? concreto_mov_escape(concreto_mov_money($summary['credit_bs'], 'Bs.')) : '—'; ?></td>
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
    <p class="cm-help">“Abonos en USD” son pagos anotados en dólares. Su equivalente en Bs. se calcula con la tasa oficial BCV de la fecha del abono; no significa que ese monto se haya recibido en bolívares.</p>
    <?php if (!empty($fechasAbonosSinTasa)): ?>
    <p class="cm-help" role="status">No se pudo consultar la tasa BCV de <?php echo (int) count($fechasAbonosSinTasa); ?> fecha(s); esos abonos aparecen sin equivalente en Bs. disponible.</p>
    <?php endif; ?>
    <p class="cm-help">
      Según la clasificación actual: <?php echo (int) $classificationCounts['incobrable']; ?> filas incobrables (incluida ACM Veragacha) ·
      <?php echo (int) $classificationCounts['cruce']; ?> cruces. Usa el filtro de clasificación para consultar esas filas.
      Los indicadores y gráficos solo suman movimientos normales.
    </p>

    <section class="cm-panel cm-fx-panel" aria-labelledby="cm-fx-title">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Abonos en dólares</p><h2 id="cm-fx-title">Facturación y abonos por cliente</h2></div>
        <?php if (count($usdSettlementClients) > 0): ?>
          <div class="cm-report-actions">
          <button type="button" class="cm-export" id="cm-download-fx-pdf" disabled>Descargar informe de tasas y abonos (PDF)</button>
          </div>
        <?php endif; ?>
      </div>
      <p class="cm-help">
        Esta tabla muestra movimientos normales con abonos Zelle/efectivo; las cuentas incobrables se excluyen del análisis BCV.
      </p>
      <p class="cm-help">
        Los despachos se convierten a bolívares con la tasa BCV de cada fecha (en fines de semana o feriados se usa la última disponible de los 7 días previos). Se excluyen del monto facturado los descuentos explícitos y las filas identificadas como diferencial cambiario.
        Tasa facturada = Bs. facturados ÷ facturado en USD; nueva tasa obtenida = Bs. facturados ÷ abonos en USD.
        La relación compara nueva tasa ÷ tasa facturada. Diferencia = facturado − abonado en USD; su equivalente en bolívares es diferencia × nueva tasa.
        El análisis respeta el lote y las fechas seleccionadas; el filtro de cliente actualiza la tabla y sus totales.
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
            <colgroup>
              <col><col><col><col><col><col><col><col><col><col>
            </colgroup>
            <thead><tr>
              <th>Cliente</th><th>Facturado / despacho ($)</th><th>Facturado en Bs.</th>
              <th>Abonos Zelle / efectivo ($)</th><th>Tasa facturada</th>
              <th>Nueva tasa</th><th>Relación de tasas</th>
              <th>Diferencia ($)</th><th>Diferencia en Bs.</th><th>Estado</th>
            </tr></thead>
            <tbody>
              <?php foreach ($usdSettlementClients as $index => $client): ?>
                <tr data-fx-client-row="<?php echo (int) $index; ?>">
                  <td><?php echo concreto_mov_escape($client['cliente']); ?></td>
                  <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_money($client['despacho_usd'], '$')); ?></td>
                  <td class="cm-number" data-fx-dispatch-bs>Calculando…</td>
                  <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_money($client['abono_usd'], '$')); ?></td>
                  <td class="cm-number" data-fx-billed-rate>Calculando…</td>
                  <td class="cm-number" data-fx-effective-rate>Calculando…</td>
                  <td class="cm-number" data-fx-rate-ratio>Calculando…</td>
                  <td class="cm-number" data-fx-payment-difference>Calculando…</td>
                  <td class="cm-number" data-fx-difference-bs>Calculando…</td>
                  <td data-fx-status>Consultando BCV…</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot><tr class="cm-fx-total-row">
              <td>Totales visibles</td>
              <td class="cm-number" data-fx-total="dispatch-usd">Calculando…</td>
              <td class="cm-number" data-fx-total="dispatch-bs">Calculando…</td>
              <td class="cm-number" data-fx-total="payment-usd">Calculando…</td>
              <td class="cm-number" data-fx-total="billed-rate">Calculando…</td>
              <td class="cm-number" data-fx-total="effective-rate">Calculando…</td>
              <td class="cm-number" data-fx-total="rate-ratio">Calculando…</td>
              <td class="cm-number" data-fx-total="difference-usd">Calculando…</td>
              <td class="cm-number" data-fx-total="difference-bs">Calculando…</td>
              <td data-fx-total="clients">Calculando…</td>
            </tr></tfoot>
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
          <article><strong><?php echo (int) $quality[$key]; ?></strong><span><?php echo concreto_mov_escape($label); ?></span></article>
        <?php endforeach; ?>
        <?php if (array_sum($quality) === 0 && (int) ($selectedImportInfo['fechas_invalidas'] ?? 0) === 0): ?>
          <p class="cm-quality-clear">No se detectaron datos faltantes ni filas idénticas entre los movimientos filtrados.</p>
        <?php endif; ?>
      </div>
      <?php if ((int) ($selectedImportInfo['fechas_invalidas'] ?? 0) > 0): ?>
        <p class="cm-alert cm-alert--warning cm-quality-note">
          La importación omitió <?php echo (int) $selectedImportInfo['fechas_invalidas']; ?> fila(s) con fecha ausente o incompatible. Revisa esas filas en el libro fuente.
        </p>
      <?php endif; ?>
      <p class="cm-help">Las coincidencias idénticas son alertas para revisión, no se eliminan automáticamente. Los conteos de esta sección respetan los filtros aplicados.</p>
    </section>

    <section class="cm-panel cm-analytics-panel" aria-labelledby="cm-analytics-title">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Panel analítico</p><h2 id="cm-analytics-title">Volumen, clientes y obras</h2></div>
        <div class="cm-report-actions">
          <button type="button" class="cm-export" id="cm-download-pdf">Descargar reporte PDF</button>
          <a class="cm-export" href="<?php echo concreto_mov_escape($exportUrl); ?>">Descargar CSV</a>
        </div>
      </div>
      <div class="cm-charts">
        <article class="cm-chart-card"><h3>Volumen mensual de concreto</h3><div class="cm-chart"><canvas id="cm-chart-monthly" role="img" aria-label="Volumen mensual de concreto en metros cúbicos"></canvas></div></article>
        <article class="cm-chart-card"><h3>Volumen por tipo de concreto</h3><div class="cm-chart"><canvas id="cm-chart-types" role="img" aria-label="Distribución del volumen por tipo de concreto"></canvas></div></article>
        <article class="cm-chart-card"><h3>Principales clientes por volumen</h3><div class="cm-chart"><canvas id="cm-chart-clients" role="img" aria-label="Principales clientes por metros cúbicos"></canvas></div></article>
        <article class="cm-chart-card"><h3>Despachos mensuales (USD)</h3><div class="cm-chart"><canvas id="cm-chart-dispatches" role="img" aria-label="Montos de despacho en dólares estadounidenses por mes"></canvas></div></article>
      </div>
    </section>

    <div class="cm-breakdowns">
      <?php
      $breakdownTables = array(
          array('Tipos de concreto', array_slice($typeStats, 0, 10)),
          array('Clientes por volumen', array_slice($clientStats, 0, 10)),
          array('Obras por volumen', array_slice($workStats, 0, 10))
      );
      foreach ($breakdownTables as $table):
      ?>
        <section class="cm-panel cm-breakdown-panel">
          <h2><?php echo concreto_mov_escape($table[0]); ?></h2>
          <p class="cm-help">Top 10 en el filtro actual · cantidades de concreto y despachos en USD se muestran por separado.</p>
          <?php if (count($table[1]) > 0): ?>
            <div class="cm-table-scroll cm-breakdown-scroll">
              <table>
                <thead><tr><th>Nombre</th><th>Movimientos</th><th>Volumen (m³)</th><th>Despachos (USD)</th></tr></thead>
                <tbody>
                <?php foreach ($table[1] as $group): ?>
                  <tr>
                    <td><?php echo concreto_mov_escape($group['label']); ?></td>
                    <td class="cm-number"><?php echo number_format($group['count'], 0, ',', '.'); ?></td>
                    <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_numero($group['volume'], 3)); ?></td>
                    <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_money($group['dispatch_usd'], '$')); ?></td>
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
        <div>
          <p class="cm-eyebrow">Detalle · <?php echo count($filteredMovements); ?> filas</p>
          <h2><?php echo concreto_mov_escape($detailHeading[$classificationFilter]); ?></h2>
        </div>
        <?php if (count($filteredMovements) > 0): ?>
          <div class="cm-report-actions">
            <a class="cm-export" href="<?php echo concreto_mov_escape($exportUrl); ?>">Descargar CSV</a>
          </div>
        <?php endif; ?>
      </div>
      <?php if (count($filteredMovements) > 0): ?>
        <div class="cm-table-scroll">
          <table>
            <thead><tr>
              <th>Fecha</th><th>Boleta</th><th>Cliente</th><th>Concepto</th><th>Tipo</th>
              <th>Cantidad</th><th>P.U. ($)</th><th>Despacho ($)</th><th>Abono ($)</th>
              <th>Por cancelar (fuente)</th>
              <th>Abono (Bs.)</th><th>Tasa</th><th>Banco</th><th>Referencia</th>
              <th>Divisa</th><th>Obra</th><th>Observación</th><th>Clasificación</th>
            </tr></thead>
            <tbody>
              <?php foreach ($filteredMovements as $movement): ?>
                <tr>
                  <td><?php echo concreto_mov_escape(date('d/m/Y', strtotime($movement['fecha']))); ?></td>
                  <td><?php echo concreto_mov_escape($movement['boleta'] ?: '—'); ?></td>
                  <td><?php echo concreto_mov_escape($movement['cliente'] ?: '—'); ?></td>
                  <td><?php echo concreto_mov_escape($movement['concepto'] ?: '—'); ?></td>
                  <td><?php echo concreto_mov_escape($movement['tipo_concreto'] ?: '—'); ?></td>
                  <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_numero($movement['cantidad'], 3)); ?></td>
                  <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_money($movement['precio_unitario'], '$')); ?></td>
                  <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_money($movement['monto_despacho'], '$')); ?></td>
                  <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_money($movement['monto_abono'], '$')); ?></td>
                  <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_numero($movement['por_cancelar'])); ?></td>
                  <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_money($movement['monto_abono_bs'], 'Bs.')); ?></td>
                  <td class="cm-number"><?php echo concreto_mov_escape(concreto_mov_numero($movement['tasa'], 4)); ?></td>
                  <td><?php echo concreto_mov_escape($movement['banco'] ?: '—'); ?></td>
                  <td><?php echo concreto_mov_escape($movement['referencia'] ?: '—'); ?></td>
                  <td><?php echo concreto_mov_escape($movement['divisa'] ?: '—'); ?></td>
                  <td><?php echo concreto_mov_escape($movement['obra'] ?: '—'); ?></td>
                  <td><?php echo concreto_mov_escape($movement['observacion'] ?: '—'); ?></td>
                  <td><?php echo concreto_mov_escape(concreto_mov_clasificacion_nombre($movement['clasificacion'])); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="cm-empty">No hay filas de esta clasificación para los filtros seleccionados desde el 11/11/2026.</div>
      <?php endif; ?>
    </section>
    <p class="cm-note"><strong>Nota de lectura:</strong> “Por cancelar” se conserva tal como viene en MACRO por movimiento y no se toma como saldo conciliado. La diferencia entre lo facturado y lo abonado es un cálculo del período seleccionado; debe verificarse con la conciliación correspondiente antes de tratarla como saldo definitivo.</p>
  <?php elseif ($errorConsulta === ''): ?>
    <section class="cm-panel cm-empty-state">
      <h2>Aún no hay un lote de movimientos</h2>
      <p><?php echo $esAdministrador ? 'Carga el libro con la hoja MACRO para iniciar el reporte desde el 11/11/2026.' : 'Una persona administradora debe cargar el libro de movimientos para habilitar el reporte.'; ?></p>
    </section>
  <?php endif; ?>
</main>
<script>
window.concretoFxAnalysisReady = <?php echo count($usdSettlementClients) === 0 ? 'true' : 'false'; ?>;
window.concretoFxReportRows = [];
window.concretoFxReportClientNames = [];
window.concretoFxNumericReportRows = [];
window.concretoFxReportTotals = null;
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
    if (window.concretoFxAnalysisReady) updateFxTotals();
  }

  function updateFxTotals() {
    var query = normalizeSearch(clientFilter ? clientFilter.value : '');
    var indexes = [];
    clients.forEach(function (client, index) {
      if (normalizeSearch(client.cliente).indexOf(query) !== -1) indexes.push(index);
    });
    var totals = {
      dispatchUsd: 0,
      dispatchBs: 0,
      paymentUsd: 0,
      differenceUsd: 0,
      differenceBs: 0,
      dispatchBsComplete: true,
      differenceBsComplete: true
    };

    indexes.forEach(function (index) {
      var row = window.concretoFxNumericReportRows[index];
      if (!row) {
        totals.dispatchBsComplete = false;
        totals.differenceBsComplete = false;
        return;
      }
      totals.dispatchUsd += row.dispatchUsd;
      totals.paymentUsd += row.paymentUsd;
      totals.differenceUsd += row.differenceUsd;
      if (row.dispatchBs === null) {
        totals.dispatchBsComplete = false;
      } else {
        totals.dispatchBs += row.dispatchBs;
      }
      if (row.differenceBs === null) {
        totals.differenceBsComplete = false;
      } else {
        totals.differenceBs += row.differenceBs;
      }
    });

    var billedRate = totals.dispatchBsComplete && totals.dispatchUsd > 0
      ? totals.dispatchBs / totals.dispatchUsd
      : null;
    var effectiveRate = totals.dispatchBsComplete && totals.paymentUsd > 0
      ? totals.dispatchBs / totals.paymentUsd
      : null;
    var rateRatio = billedRate !== null && billedRate > 0 && effectiveRate !== null
      ? effectiveRate / billedRate
      : null;
    var values = indexes.length === 0 ? {
      dispatchUsd: '—',
      dispatchBs: '—',
      paymentUsd: '—',
      billedRate: '—',
      effectiveRate: '—',
      rateRatio: '—',
      differenceUsd: '—',
      differenceBs: '—',
      clients: '0 clientes'
    } : {
      dispatchUsd: '$ ' + money(totals.dispatchUsd),
      dispatchBs: totals.dispatchBsComplete ? 'Bs. ' + money(totals.dispatchBs) : 'Incompleto',
      paymentUsd: '$ ' + money(totals.paymentUsd),
      billedRate: billedRate === null ? '—' : rate(billedRate),
      effectiveRate: effectiveRate === null ? '—' : rate(effectiveRate),
      rateRatio: rateRatio === null ? '—' : rate(rateRatio) + 'x',
      differenceUsd: '$ ' + money(totals.differenceUsd),
      differenceBs: totals.differenceBsComplete ? 'Bs. ' + money(totals.differenceBs) : 'Incompleto',
      clients: indexes.length + (indexes.length === 1 ? ' cliente' : ' clientes')
    };
    Object.keys(values).forEach(function (key) {
      var cell = document.querySelector('[data-fx-total="' + key.replace(/[A-Z]/g, function (letter) {
        return '-' + letter.toLowerCase();
      }) + '"]');
      if (cell) cell.textContent = values[key];
    });
    window.concretoFxReportTotals = [
      'Totales visibles',
      values.dispatchUsd,
      values.dispatchBs,
      values.paymentUsd,
      values.billedRate,
      values.effectiveRate,
      values.rateRatio,
      values.differenceUsd,
      values.differenceBs,
      values.clients
    ];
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
      Object.keys(fallbackDates).forEach(function (date) {
        fallbackDatesUsed[date] = true;
      });

      var hasDispatches = client.despachos.length > 0;
      var dispatchRatesComplete = hasDispatches &&
        client.despachos.every(function (movement) {
          return ratesByDate[movement.fecha] && !ratesByDate[movement.fecha].error;
        });
      var effectiveRate = dispatchRatesComplete && client.abono_usd > 0
        ? dispatchBs / Number(client.abono_usd)
        : null;
      var billedRate = dispatchRatesComplete && Number(client.despacho_usd) > 0
        ? dispatchBs / Number(client.despacho_usd)
        : null;
      var rateRatio = billedRate !== null && billedRate > 0 && effectiveRate !== null
        ? effectiveRate / billedRate
        : null;
      var differenceUsd = Number(client.despacho_usd) - Number(client.abono_usd);
      var differenceBs = effectiveRate === null
        ? null
        : roundMoney(effectiveRate * differenceUsd);
      var dispatchBsForTotals = !hasDispatches ? 0 : (dispatchRatesComplete ? dispatchBs : null);
      var row = document.querySelector('[data-fx-client-row="' + index + '"]');
      var statusText;
      window.concretoFxNumericReportRows[index] = {
        dispatchUsd: Number(client.despacho_usd),
        dispatchBs: dispatchBsForTotals,
        paymentUsd: Number(client.abono_usd),
        differenceUsd: differenceUsd,
        differenceBs: differenceBs
      };

      if (row) {
        row.querySelector('[data-fx-dispatch-bs]').textContent = !hasDispatches
          ? 'Sin despachos'
          : (dispatchRatesComplete ? 'Bs. ' + money(dispatchBs) : 'Tasa no disponible');
        row.querySelector('[data-fx-effective-rate]').textContent = effectiveRate === null
          ? '—'
          : rate(effectiveRate);
        row.querySelector('[data-fx-billed-rate]').textContent = billedRate === null
          ? '—'
          : rate(billedRate);
        row.querySelector('[data-fx-rate-ratio]').textContent = rateRatio === null
          ? '—'
          : rate(rateRatio) + 'x';
        row.querySelector('[data-fx-payment-difference]').textContent = '$ ' + money(differenceUsd);
        row.querySelector('[data-fx-difference-bs]').textContent = differenceBs === null
          ? '—'
          : 'Bs. ' + money(differenceBs);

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

      window.concretoFxReportRows.push([
        client.cliente,
        '$ ' + money(Number(client.despacho_usd)),
        !hasDispatches ? 'Sin despachos' : (dispatchRatesComplete ? 'Bs. ' + money(dispatchBs) : 'Tasa no disponible'),
        '$ ' + money(Number(client.abono_usd)),
        billedRate === null ? '—' : rate(billedRate),
        effectiveRate === null ? '—' : rate(effectiveRate),
        rateRatio === null ? '—' : rate(rateRatio) + 'x',
        '$ ' + money(differenceUsd),
        differenceBs === null ? '—' : 'Bs. ' + money(differenceBs),
        statusText
      ]);
      window.concretoFxReportClientNames.push(client.cliente);
    });

    status.textContent = incompleteClients > 0
      ? incompleteClients + ' cliente(s) con conversión incompleta: falta una tasa BCV histórica.'
      : 'Conversión BCV completa.' + (Object.keys(fallbackDatesUsed).length > 0
        ? ' Se usó la tasa disponible del día hábil previo para ' + Object.keys(fallbackDatesUsed).length + ' fecha(s).'
        : '');
    window.concretoFxAnalysisReady = true;
    updateFxTotals();
    if (pdfButton) pdfButton.disabled = false;
    if (fxPdfButton) fxPdfButton.disabled = false;
  }).catch(function (error) {
    console.error('Error al calcular despachos convertidos a BCV:', error);
    status.textContent = 'No se pudo completar el cálculo de tasas BCV. Recarga el informe para intentarlo nuevamente.';
    window.concretoFxAnalysisReady = false;
    if (pdfButton) pdfButton.disabled = true;
    if (fxPdfButton) fxPdfButton.disabled = true;
  });
}());
</script>
<?php endif; ?>
<?php if (count($importaciones) > 0 && (count($filteredMovements) > 0 || count($usdSettlementClients) > 0)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.4/dist/jspdf.plugin.autotable.min.js"></script>
<script>
(function () {
  'use strict';
  var data = <?php echo json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var summary = <?php echo json_encode(array(
      array('Movimientos normales', number_format($summary['count'], 0, ',', '.')),
      array('Volumen de concreto', $summary['volume_rows'] > 0 ? concreto_mov_numero($summary['volume'], 3) . ' m³' : '—'),
      array('Despachos normales USD', $summary['dispatch_rows'] > 0 ? concreto_mov_money($summary['dispatch_usd'], '$') : '—'),
      array('Abonos USD', $summary['credit_usd_rows'] > 0 ? concreto_mov_money($summary['credit_usd'], '$') : '—'),
      array('Abonos Bs.', $summary['credit_bs_rows'] > 0 ? concreto_mov_money($summary['credit_bs'], 'Bs.') : '—')
  ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var monthlyRows = <?php echo json_encode(array_map(function ($row) {
      return array($row['label'], number_format($row['volume'], 3, ',', '.'), number_format($row['dispatch_usd'], 2, ',', '.'));
  }, $monthlyStats), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var typeRows = <?php echo json_encode(array_map(function ($row) {
      return array($row['label'], (string) $row['count'], number_format($row['volume'], 3, ',', '.'), '$ ' . number_format($row['dispatch_usd'], 2, ',', '.'));
  }, $typeStats), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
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
          trim(($movement['concepto'] ?: '—') . ' / ' . ($movement['tipo_concreto'] ?: '—')),
          concreto_mov_numero($movement['cantidad'], 3),
          concreto_mov_money($movement['precio_unitario'], '$'),
          concreto_mov_money($movement['monto_despacho'], '$'),
          concreto_mov_money($movement['monto_abono'], '$'),
          concreto_mov_money($movement['monto_abono_bs'], 'Bs.'),
          concreto_mov_numero($movement['por_cancelar']),
          concreto_mov_clasificacion_nombre($movement['clasificacion'])
      );
  }, $filteredMovements), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var movementPaymentRows = <?php echo json_encode(array_map(function ($movement) {
      return array(
          date('d/m/Y', strtotime($movement['fecha'])),
          $movement['boleta'] ?: '—',
          $movement['divisa'] ?: '—',
          concreto_mov_numero($movement['tasa'], 4),
          $movement['banco'] ?: '—',
          $movement['referencia'] ?: '—',
          $movement['obra'] ?: '—',
          $movement['observacion'] ?: '—'
      );
  }, $filteredMovements), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var filterText = <?php echo json_encode(
      'Lote #' . $selectedImport . ' · ' . $startDate . ($endDate !== '' ? ' a ' . $endDate : ' hasta la última fecha cargada') .
      ($conceptFilter !== '' ? ' · Concepto: ' . $conceptFilter : '') .
      ($typeFilter !== '' ? ' · Tipo: ' . $typeFilter : '') .
      ($classificationFilter !== 'actual' ? ' · Clasificación: ' . concreto_mov_clasificacion_nombre($classificationFilter) : '') .
      ($search !== '' ? ' · Búsqueda: ' . $search : ''),
      JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
  ); ?>;
  var fxFilterText = <?php echo json_encode(
      'Lote #' . $selectedImport . ' · ' . date('d/m/Y', strtotime($startDate)) .
      ($endDate !== '' ? ' a ' . date('d/m/Y', strtotime($endDate)) : ' hasta la última fecha cargada'),
      JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
  ); ?>;
  var pageTitle = 'ACM · Reporte de concreto';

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
      data: { labels: data.typeLabels, datasets: [{ data: data.typeVolumes, backgroundColor: ['#783e46', '#be711a', '#36566f', '#009e73', '#e69f00', '#0072b2', '#d55e00', '#56b4e9'], borderColor: '#fff', borderWidth: 2 }] },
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
    return window.concretoFxReportRows.filter(function (row, index) {
      return normalizeFxSearch(window.concretoFxReportClientNames[index]).indexOf(query) !== -1;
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
    if (!window.concretoFxAnalysisReady) {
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
      var title = 'ACM · Facturación y abonos por cliente';
      var clientFilterValue = document.getElementById('cm-fx-client-filter').value.trim();
      var subtitle = fxFilterText + (clientFilterValue ? ' · Cliente: ' + clientFilterValue : '');
      pdf.setProperties({ title: title, subject: 'Facturación, abonos y diferencias por cliente', author: 'ACM' });
      addPdfHeader(pdf, logoData, title, subtitle);
      pdf.setFont('helvetica', 'normal');
      pdf.setFontSize(8);
      pdf.setTextColor(91, 105, 115);
      var definitions = 'Tasa facturada = Bs. facturados ÷ facturado USD. Nueva tasa = Bs. facturados ÷ abonos USD. Relación = nueva tasa ÷ tasa facturada. Diferencia USD = facturado − abonado. Diferencia Bs. = diferencia USD × nueva tasa.';
      pdf.text(pdf.splitTextToSize(definitions, pdf.internal.pageSize.getWidth() - 24), 12, 35);
      pdf.autoTable({
        startY: 43,
        head: [['Cliente', 'Facturado/despacho ($)', 'Facturado (Bs.)', 'Abonos USD', 'Tasa facturada', 'Nueva tasa', 'Relación nueva/facturada', 'Diferencia USD', 'Diferencia Bs.', 'Estado']],
        body: rows.concat([window.concretoFxReportTotals || []]),
        theme: 'grid',
        margin: { left: 12, right: 12, top: 34, bottom: 12 },
        styles: { font: 'helvetica', fontSize: 7, cellPadding: 2, overflow: 'linebreak' },
        headStyles: { fillColor: [120, 62, 70], textColor: [255, 255, 255] },
        didDrawPage: function () { addPdfHeader(pdf, logoData, title, subtitle); }
      });
      pdf.save('informe_tasas_abonos_concreto_lote_' + <?php echo json_encode($selectedImport); ?> + '.pdf');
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
    if (!window.concretoFxAnalysisReady) {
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
      pdf.setProperties({ title: pageTitle, subject: 'Movimientos de concreto y resumen del período', author: 'ACM' });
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
      var chartTitles = ['Volumen mensual (m³)', 'Volumen por tipo', 'Principales clientes (m³)', 'Despachos por mes (USD)'];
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
        head: [['Mes', 'Volumen concreto (m³)', 'Despachos (USD)']],
        body: monthlyRows,
        theme: 'grid',
        margin: { left: 12, right: 12, top: 34, bottom: 12 },
        styles: { font: 'helvetica', fontSize: 8, cellPadding: 2 },
        headStyles: { fillColor: [120, 62, 70], textColor: [255, 255, 255] },
        didDrawPage: function () { addPdfHeader(pdf, logoData, pageTitle, filterText); }
      });
      addReportTable('Desglose por tipo de concreto', ['Tipo', 'Movimientos', 'Volumen (m³)', 'Despachos (USD)'], typeRows);
      addReportTable('Clientes por volumen', ['Cliente', 'Movimientos', 'Volumen (m³)', 'Despachos (USD)'], clientRows);
      addReportTable('Obras por volumen', ['Obra', 'Movimientos', 'Volumen (m³)', 'Despachos (USD)'], workRows);
      var filteredFxReportRows = getFilteredFxReportRows();
      if (filteredFxReportRows.length > 0) {
        var clientFilterValue = document.getElementById('cm-fx-client-filter').value.trim();
        addReportTable(
          'Facturación y abonos por cliente' + (clientFilterValue ? ' · Filtro: ' + clientFilterValue : ''),
          ['Cliente', 'Facturado/despacho ($)', 'Facturado (Bs.)', 'Abonos USD', 'Tasa facturada', 'Nueva tasa', 'Relación nueva/facturada', 'Diferencia USD', 'Diferencia Bs.', 'Estado'],
          filteredFxReportRows.concat(window.concretoFxReportTotals ? [window.concretoFxReportTotals] : [])
        );
      }

      pdf.addPage();
      pdf.autoTable({
        startY: 34,
        head: [['Fecha', 'Boleta', 'Cliente', 'Concepto / tipo', 'Cantidad (m³)', 'P.U. USD', 'Despacho USD', 'Abono USD', 'Abono Bs.', 'Por cancelar*', 'Clasificación']],
        body: movementRows,
        theme: 'grid',
        margin: { left: 8, right: 8, top: 34, bottom: 12 },
        styles: { font: 'helvetica', fontSize: 6, cellPadding: 1.6, overflow: 'linebreak' },
        headStyles: { fillColor: [120, 62, 70], textColor: [255, 255, 255] },
        columnStyles: { 0: { cellWidth: 18 }, 1: { cellWidth: 19 }, 2: { cellWidth: 34 }, 3: { cellWidth: 32 }, 4: { cellWidth: 18 }, 5: { cellWidth: 19 }, 6: { cellWidth: 21 }, 7: { cellWidth: 21 }, 8: { cellWidth: 21 }, 9: { cellWidth: 22 } },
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
      pdf.save('reporte_concreto_lote_' + <?php echo json_encode($selectedImport); ?> + '.pdf');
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
