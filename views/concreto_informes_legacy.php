<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../bd/concreto_importador.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$acmPortalUrl = $esAdministrador ? 'acm_portal.php' : 'acm_portal.php';
$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
  header('Location: ../views_usuario/concreto_informes.php');
  exit;
}

if (!isset($_SESSION['concreto_csrf'])) {
  $_SESSION['concreto_csrf'] = bin2hex(random_bytes(32));
}

function concreto_ui_escape($value)
{
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function concreto_ui_normalizar($value)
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

function concreto_ui_es_divisa_bolivares($value)
{
  $currency = preg_replace('/[^A-Z0-9]/', '', concreto_ui_normalizar($value));
  return in_array($currency, array('BS', 'VES', 'BOLIVAR', 'BOLIVARES', 'BSF'), true);
}

function concreto_ui_es_moneda_usd($value)
{
  $currency = preg_replace('/[^A-Z0-9]/', '', concreto_ui_normalizar($value));
  return in_array($currency, array('USD', 'US', 'DOLAR', 'DOLARES', 'DOLARAMERICANO', 'DOLARESAMERICANOS'), true) ||
    trim((string) $value) === '$';
}

function concreto_ui_numero($value)
{
  return $value === null || $value === '' ? 0.0 : (float) $value;
}

function concreto_ui_dinero($value)
{
  return number_format((float) $value, 2, ',', '.');
}

function concreto_ui_dinero_con_moneda($value)
{
  return '$ ' . concreto_ui_dinero($value);
}

function concreto_ui_csv_decimal($value, $decimals = 2)
{
  return number_format((float) $value, $decimals, ',', '');
}

function concreto_ui_csv_usd($value)
{
  return '$ ' . number_format((float) $value, 2, ',', '.');
}

function concreto_ui_csv_bolivares($value)
{
  return 'Bs. ' . number_format((float) $value, 2, ',', '.');
}

function concreto_ui_xml($value)
{
  return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function concreto_ui_columna_excel($number)
{
  $column = '';
  while ($number > 0) {
    $number--;
    $column = chr(65 + ($number % 26)) . $column;
    $number = intdiv($number, 26);
  }
  return $column;
}

function concreto_ui_texto_pdf($value)
{
  $value = str_replace(array('−', '³', 'á', 'é', 'í', 'ó', 'ú'), array('-', '3', 'a', 'e', 'i', 'o', 'u'), (string) $value);
  $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $value);
  return $encoded === false ? $value : $encoded;
}

function concreto_ui_mes($month)
{
  $names = array(
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
  );
  return $names[(int) $month] ?? 'Sin mes';
}

function concreto_ui_tipo_base($type)
{
  $type = preg_replace('/\s+/', '', concreto_ui_normalizar($type));
  if (!preg_match('/^RCC(\d+)(.*)$/', $type, $matches) ||
      concreto_ui_codigos_modificadores($type) === null) {
    return null;
  }
  return 'RCC' . $matches[1] . (strpos($matches[2], 'TB') !== false ? 'TB' : 'N');
}

function concreto_ui_precio_cemento($type, $year, $month, $prices)
{
  $base = concreto_ui_tipo_base($type);
  $modifierCodes = concreto_ui_codigos_modificadores($type);
  if ($base === null || $modifierCodes === null) {
    return null;
  }

  $baseKey = 'concreto:' . (int) $year . ':' . (int) $month . ':' . $base;
  if (!isset($prices[$baseKey])) {
    return null;
  }

  $unitPrice = $prices[$baseKey];
  foreach ($modifierCodes as $code) {
    $unitPrice += concreto_ui_datos_adicional($code)['precio'];
  }
  return $unitPrice;
}

function concreto_ui_codigos_modificadores($type)
{
  $type = preg_replace('/\s+/', '', concreto_ui_normalizar($type));
  if (!preg_match('/^RCC\d+(.*)$/', $type, $matches)) {
    return null;
  }
  $modifiers = str_replace(array('TB', 'N'), '', $matches[1]);
  preg_match_all('/MF|AC|M|P|H/', $modifiers, $modifierMatches);
  if (implode('', $modifierMatches[0]) !== $modifiers) {
    return null;
  }

  $codes = array();
  foreach ($modifierMatches[0] as $modifier) {
    $code = array(
      'H' => 'HIDROFUGO',
      'P' => 'MACROFIBRA',
      'M' => 'MICROFIBRA',
      'MF' => 'MICROFIBRA',
      'AC' => 'ACELERANTE'
    )[$modifier] ?? null;
    if ($code !== null) {
      $codes[] = $code;
    }
  }
  return $codes;
}

function concreto_ui_datos_adicional($code)
{
  $addons = array(
    'HIDROFUGO' => array('nombre' => 'Hidrófugo', 'precio' => 18),
    'MACROFIBRA' => array('nombre' => 'Macrofibra', 'precio' => 10),
    'MICROFIBRA' => array('nombre' => 'Microfibra', 'precio' => 15),
    'ACELERANTE' => array('nombre' => 'Acelerante', 'precio' => 30),
    'SERVICIO_BOMBEO' => array('nombre' => 'Servicio de bombeo', 'precio' => 550),
    'RECARGO_PEDIDO' => array('nombre' => 'Recargo pedido', 'precio' => 20),
    'RECARGO_DISTANCIA' => array('nombre' => 'Recargo distancia', 'precio' => 12.5),
    'RECARGO_PEAJE' => array('nombre' => 'Recargo peaje', 'precio' => 10),
    'ADICIONAL_BOMBEADORA' => array('nombre' => 'Adicional bombeadora', 'precio' => 333)
  );
  return $addons[$code] ?? null;
}

function concreto_ui_codigo_adicional($concept)
{
  $concept = concreto_ui_normalizar($concept);
  $codes = array(
    'RECARGO PEDIDO' => 'RECARGO_PEDIDO',
    'RECARGO DISTANCIA' => 'RECARGO_DISTANCIA',
    'RECARGO PEAJE' => 'RECARGO_PEAJE',
    'SERVICIO BOMBEADORA' => 'SERVICIO_BOMBEO',
    'SERVICIO DE BOMBEO' => 'SERVICIO_BOMBEO',
    'ADICIONAL BOMBEADORA' => 'ADICIONAL_BOMBEADORA',
    'FIBRA' => 'MACROFIBRA'
  );
  return $codes[$concept] ?? null;
}

$connection = (new cone())->connect();
$importador = new concreto_importador($connection);
$mensaje = '';
$tipoMensaje = 'info';
$selectedImport = isset($_GET['lote']) && is_string($_GET['lote']) ? trim($_GET['lote']) : '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['importar_concreto'])) {
  $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
  if (!$esAdministrador) {
    http_response_code(403);
    $mensaje = 'Solo una persona administradora puede importar libros de concreto.';
    $tipoMensaje = 'danger';
  } elseif (!hash_equals($_SESSION['concreto_csrf'], $csrf)) {
    $mensaje = 'La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.';
    $tipoMensaje = 'danger';
  } else {
    $uploads = array(
      'movimientos' => isset($_FILES['archivo_movimientos']) ? $_FILES['archivo_movimientos'] : null,
      'precios' => isset($_FILES['archivo_precios']) ? $_FILES['archivo_precios'] : null
    );
    $valid = true;
    foreach ($uploads as $label => $upload) {
      if (!is_array($upload) || !isset($upload['error']) || $upload['error'] !== UPLOAD_ERR_OK) {
        $mensaje = 'Selecciona los dos archivos Excel y verifica que terminaron de cargarse.';
        $tipoMensaje = 'danger';
        $valid = false;
        break;
      }
      $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
      if (!in_array($extension, array('xlsx', 'xlsm'), true) || !is_uploaded_file($upload['tmp_name'])) {
        $mensaje = 'Solo se aceptan archivos .xlsx o .xlsm cargados mediante este formulario.';
        $tipoMensaje = 'danger';
        $valid = false;
        break;
      }
      if ((int) $upload['size'] > 15 * 1024 * 1024) {
        $mensaje = 'Cada archivo debe pesar como máximo 15 MB.';
        $tipoMensaje = 'danger';
        $valid = false;
        break;
      }
    }

    if ($valid) {
      try {
        $result = $importador->importar(
          $uploads['movimientos']['tmp_name'],
          $uploads['movimientos']['name'],
          $uploads['precios']['tmp_name'],
          $uploads['precios']['name'],
          isset($usuario['cedula']) ? (string) $usuario['cedula'] : '0'
        );
        $selectedImport = (string) $result['id'];
        $mensaje = 'Importación guardada como versión ' . $result['id'] . ': ' .
          $result['registros'] . ' movimientos y ' . $result['precios'] . ' precios de referencia.';
        $tipoMensaje = 'success';
      } catch (Throwable $exception) {
        error_log('Error al importar los libros de concreto: ' . $exception->getMessage());
        $mensaje = $exception->getMessage();
        $tipoMensaje = 'danger';
      }
    }
  }
}

$importaciones = array();
$datosImportacion = array('movimientos' => array(), 'precios' => array());
$errorConsulta = '';
try {
  $importaciones = $importador->obtenerImportaciones();
  if ($selectedImport === '' && count($importaciones) > 0) {
    $selectedImport = (string) $importaciones[0]['id'];
  }
  if ($selectedImport !== '') {
    $datosImportacion = $importador->obtenerDatosImportacion($selectedImport);
  }
} catch (Throwable $exception) {
  error_log('Error al consultar los informes de concreto: ' . $exception->getMessage());
  $errorConsulta = 'No se pudieron cargar los datos de informes. Verifica que la migración del módulo haya sido aplicada.';
}

$reportTypes = array(
  'all_movements' => 'Todos los movimientos (subtotal como Excel)',
  'cement_month' => 'Cemento por mes y tipo',
  'cement_month_totals' => 'Totales de concreto por mes',
  'cement_general' => 'Cemento general por tipo',
  'cement_cost' => 'Costos por mes y tipo de cemento',
  'cement_total' => 'Total general (distribución del libro)',
  'fx_payments' => 'Pagos en divisas y Zelle',
  'credit_movements' => 'Abonos identificados en la macro',
  'addons_month' => 'Adicionales por mes',
  'addon_month_totals' => 'Totales de adicionales por mes',
  'addon_detail' => 'Adicionales individuales por mes',
  'discount_explicit' => 'Descuentos explícitos',
  'discount_unit' => 'Descuentos por precio unitario'
);
$reportType = isset($_GET['informe']) && isset($reportTypes[$_GET['informe']]) ? $_GET['informe'] : 'cement_month';
$isCementReport = in_array($reportType, array('cement_month', 'cement_month_totals', 'cement_general', 'cement_cost', 'discount_unit'), true);
$isAddonReport = in_array($reportType, array('addons_month', 'addon_month_totals', 'addon_detail', 'discount_unit'), true);
$fxPaymentFilter = isset($_GET['tipo_pago']) && in_array($_GET['tipo_pago'], array('todos', 'divisas', 'zelle'), true)
  ? $_GET['tipo_pago'] : 'todos';
$statusFilter = isset($_GET['estado']) && in_array($_GET['estado'], array('normal', 'cruce', 'incobrable', 'todos'), true)
  ? $_GET['estado'] : 'normal';
$monthFilter = isset($_GET['mes']) && preg_match('/^(?:[1-9]|1[0-2])$/', (string) $_GET['mes'])
  ? (int) $_GET['mes'] : 0;
$yearFilter = isset($_GET['anio']) && preg_match('/^\d{4}$/', (string) $_GET['anio'])
  ? (int) $_GET['anio'] : 0;
$startDateFilter = isset($_GET['desde']) && is_string($_GET['desde']) ? trim($_GET['desde']) : '';
$endDateFilter = isset($_GET['hasta']) && is_string($_GET['hasta']) ? trim($_GET['hasta']) : '';
$dateFilterError = '';
foreach (array('desde' => &$startDateFilter, 'hasta' => &$endDateFilter) as $dateLabel => &$dateValue) {
  if ($dateValue === '') {
    continue;
  }
  if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateValue, $dateParts) ||
      !checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1])) {
    $dateValue = '';
    $dateFilterError = 'La fecha ingresada no es válida; usa el selector de calendario.';
  }
}
unset($dateValue);
if ($startDateFilter !== '' && $endDateFilter !== '' && $startDateFilter > $endDateFilter) {
  $dateFilterError = 'La fecha inicial no puede ser posterior a la fecha final.';
}
$cementFilter = isset($_GET['cemento']) && is_string($_GET['cemento']) ? trim($_GET['cemento']) : '';
$addonFilter = isset($_GET['adicional']) && is_string($_GET['adicional']) ? trim($_GET['adicional']) : '';
$bankFilter = isset($_GET['banco']) && is_string($_GET['banco']) ? trim($_GET['banco']) : '';
$paymentFilter = isset($_GET['abono']) && in_array($_GET['abono'], array('todos', 'sin_abono', 'con_abono'), true)
  ? $_GET['abono'] : 'todos';

$months = array();
$years = array();
$cementTypes = array();
$banks = array();
$hasMovementsWithoutBank = false;
$addons = array(
  'HIDROFUGO' => 'Hidrófugo',
  'MACROFIBRA' => 'Macrofibra',
  'MICROFIBRA' => 'Microfibra',
  'ACELERANTE' => 'Acelerante'
);
foreach ($datosImportacion['movimientos'] as $movement) {
  $bankName = trim((string) $movement['banco']);
  if ($bankName === '') {
    $hasMovementsWithoutBank = true;
  } else {
    $banks[concreto_ui_normalizar($bankName)] = $bankName;
  }
  if (!empty($movement['mes'])) {
    $months[(int) $movement['mes']] = concreto_ui_mes($movement['mes']);
  }
  if (!empty($movement['anio'])) {
    $years[(int) $movement['anio']] = (int) $movement['anio'];
  }
  if (concreto_ui_normalizar($movement['concepto']) === 'CONCRETO' && trim((string) $movement['tipo_concreto']) !== '') {
    $cementTypes[concreto_ui_normalizar($movement['tipo_concreto'])] = trim((string) $movement['tipo_concreto']);
  }
  $addonCode = concreto_ui_codigo_adicional($movement['concepto']);
  if ($addonCode !== null) {
    $addonData = concreto_ui_datos_adicional($addonCode);
    $addons[$addonCode] = $addonData['nombre'];
  }
  if (concreto_ui_normalizar($movement['concepto']) === 'CONCRETO') {
    foreach (concreto_ui_codigos_modificadores($movement['tipo_concreto']) ?: array() as $modifierCode) {
      $addonData = concreto_ui_datos_adicional($modifierCode);
      $addons[$modifierCode] = $addonData['nombre'];
    }
  }
}
asort($months);
ksort($years);
asort($cementTypes);
asort($addons);
asort($banks);
if ($bankFilter !== '__sin_banco__' && !array_key_exists($bankFilter, $banks)) {
  $bankFilter = '';
}

$zelleEvidenceByCustomerDate = array();
$directZelleByCustomerDate = array();
$positivePaymentsByCustomerDate = array();
foreach ($datosImportacion['movimientos'] as $movement) {
  $customer = concreto_ui_normalizar($movement['cliente']);
  $date = (string) ($movement['fecha'] ?? '');
  if ($customer === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    continue;
  }
  $key = $customer . '|' . $date;
  $bank = concreto_ui_normalizar($movement['banco']);
  $credit = concreto_ui_normalizar($movement['tipo_abono']);
  if (strpos($bank, 'ZELLE') !== false || strpos($credit, 'ZELLE') !== false) {
    $zelleEvidenceByCustomerDate[$key] = true;
    if (($movement['monto_despacho'] !== null && (float) $movement['monto_despacho'] > 0) ||
        ($movement['monto_abono'] !== null && (float) $movement['monto_abono'] > 0)) {
      $directZelleByCustomerDate[$key] = true;
    }
  }
  if (strpos($credit, 'ABONO') !== false &&
      $movement['monto_abono'] !== null && (float) $movement['monto_abono'] > 0) {
    $positivePaymentsByCustomerDate[$key][] = $movement['fila_origen'];
  }
}
$zelleLinkedPaymentRows = array();
foreach ($positivePaymentsByCustomerDate as $key => $paymentRows) {
  if (isset($zelleEvidenceByCustomerDate[$key]) &&
      !isset($directZelleByCustomerDate[$key]) &&
      count($paymentRows) === 1) {
    $zelleLinkedPaymentRows[(string) $paymentRows[0]] = true;
  }
}

$filtered = array();
foreach ($datosImportacion['movimientos'] as $movement) {
  $classification = $movement['clasificacion'];
  $movementBank = trim((string) $movement['banco']);
  if ($bankFilter === '__sin_banco__' && $movementBank !== '') {
    continue;
  }
  if ($bankFilter !== '' && $bankFilter !== '__sin_banco__' &&
      concreto_ui_normalizar($movementBank) !== $bankFilter) {
    continue;
  }
  if ($statusFilter !== 'todos' && $statusFilter !== $classification) {
    continue;
  }
  if ($monthFilter > 0 && (int) $movement['mes'] !== $monthFilter) {
    continue;
  }
  if ($yearFilter > 0 && (int) $movement['anio'] !== $yearFilter) {
    continue;
  }
  $movementDate = (string) ($movement['fecha'] ?? '');
  if (($startDateFilter !== '' || $endDateFilter !== '') &&
      ($movementDate === '' ||
       ($startDateFilter !== '' && $movementDate < $startDateFilter) ||
       ($endDateFilter !== '' && $movementDate > $endDateFilter))) {
    continue;
  }
  if ($dateFilterError !== '' && $startDateFilter > $endDateFilter &&
      $startDateFilter !== '' && $endDateFilter !== '') {
    continue;
  }
  if (!in_array($reportType, array('cement_total', 'fx_payments', 'credit_movements'), true) && $cementFilter !== '' &&
      concreto_ui_normalizar($movement['tipo_concreto']) !== $cementFilter) {
    continue;
  }
  $concept = concreto_ui_normalizar($movement['concepto']);
  $credit = concreto_ui_normalizar($movement['tipo_abono']);
  if (!in_array($reportType, array('cement_total', 'fx_payments', 'credit_movements'), true) &&
      (($paymentFilter === 'sin_abono' && trim((string) $movement['tipo_abono']) !== '') ||
       ($paymentFilter === 'con_abono' && trim((string) $movement['tipo_abono']) === ''))) {
    continue;
  }
  $explicitDiscount = $concept === 'DESCUENTO' && $credit !== 'DESCUENTO ZELLE';
  $isCement = $concept === 'CONCRETO';
  $addonCode = concreto_ui_codigo_adicional($movement['concepto']);
  $modifierCodes = $isCement
    ? (concreto_ui_codigos_modificadores($movement['tipo_concreto']) ?: array())
    : array();
  $availableAddonCodes = $addonCode !== null ? array($addonCode) : $modifierCodes;
  $includePumpingSurchargeForAddonFilter =
    in_array($reportType, array('addons_month', 'addon_month_totals', 'addon_detail'), true) &&
    $addonFilter === 'ADICIONAL_BOMBEADORA' && $addonCode === 'SERVICIO_BOMBEO';
  if (!in_array($reportType, array('cement_total', 'fx_payments'), true) && $addonFilter !== '' &&
      !in_array($addonFilter, $availableAddonCodes, true) && !$includePumpingSurchargeForAddonFilter) {
    continue;
  }
  $isAddon = $addonCode !== null;
  $referencePrice = null;
  if ($isCement) {
    $referencePrice = concreto_ui_precio_cemento(
      $movement['tipo_concreto'],
      $movement['anio'],
      $movement['mes'],
      $datosImportacion['precios']
    );
  } elseif ($isAddon) {
    $key = 'adicional:0:0:' . $addonCode;
    if (isset($datosImportacion['precios'][$key])) {
      $referencePrice = $datosImportacion['precios'][$key];
    }
  }

  $quantity = concreto_ui_numero($movement['cantidad']);
  $dispatch = $movement['monto_despacho'] === null ? null : (float) $movement['monto_despacho'];
  $expected = null;
  $unitDiscount = 0.0;
  $aboveReference = 0.0;
  if (!$explicitDiscount && $referencePrice !== null && $movement['cantidad'] !== null && $dispatch !== null) {
    $expected = $quantity * $referencePrice;
    $unitDiscount = max(0, $expected - $dispatch);
    $aboveReference = max(0, $dispatch - $expected);
  }

  $movement['_concept_norm'] = $concept;
  $movement['_is_cement'] = $isCement;
  $movement['_is_addon'] = $isAddon;
  $movement['_addon_codes'] = $availableAddonCodes;
  $movement['_is_explicit_discount'] = $explicitDiscount;
  $movement['_addon_code'] = $addonCode;
  $movement['_reference_price'] = $referencePrice;
  $movement['_expected_amount'] = $expected;
  $movement['_unit_discount'] = $unitDiscount;
  $movement['_above_reference'] = $aboveReference;
  $movement['_unpriced'] = (!$explicitDiscount && ($isCement || $isAddon) && $referencePrice === null);
  $bank = concreto_ui_normalizar($movement['banco']);
  $movement['_zelle_linked'] = isset($zelleLinkedPaymentRows[(string) $movement['fila_origen']]);
  $movement['_zoily_duno_zelle_payment'] =
    concreto_importador::esClienteAbonosZelle($movement['cliente']) &&
    $movement['monto_abono'] !== null &&
    (float) $movement['monto_abono'] > 0 &&
    !concreto_ui_es_divisa_bolivares($movement['divisa']);
  $movement['_is_zelle'] = strpos($credit, 'ZELLE') !== false ||
    strpos($bank, 'ZELLE') !== false || $movement['_zelle_linked'] ||
    $movement['_zoily_duno_zelle_payment'];
  $creditIdentification = array();
  if (strpos($concept, 'ABONO') !== false) {
    $creditIdentification[] = 'Concepto ABONO';
  }
  if (strpos($concept, 'REINTEGRO') !== false) {
    $creditIdentification[] = 'Concepto REINTEGRO';
  }
  if (trim((string) $movement['tipo_abono']) !== '') {
    $creditIdentification[] = 'Tipo de abono';
  }
  if ($movement['monto_abono'] !== null) {
    $creditIdentification[] = 'Monto de abono registrado';
  }
  if ($movement['_is_zelle']) {
    $creditIdentification[] = 'Identificado como Zelle';
  }
  $movement['_credit_identification'] = implode(', ', $creditIdentification);
  $movement['_fx_amount'] = $movement['_zoily_duno_zelle_payment']
    ? (float) $movement['monto_abono']
    : ($movement['_is_zelle'] &&
      $movement['monto_despacho'] !== null && (float) $movement['monto_despacho'] > 0
        ? (float) $movement['monto_despacho']
        : concreto_ui_numero($movement['monto_abono']));
  $movement['_is_foreign_currency'] = trim((string) $movement['divisa']) !== '' &&
    !concreto_ui_es_divisa_bolivares($movement['divisa']);
  $movement['_is_usd'] = $movement['_is_zelle'] || concreto_ui_es_moneda_usd($movement['divisa']);
  $filtered[] = $movement;
}

$matchingRows = array_values(array_filter($filtered, function ($movement) use ($reportType, $fxPaymentFilter) {
  if ($reportType === 'credit_movements') {
    return $movement['_credit_identification'] !== '';
  }
  if ($reportType === 'fx_payments') {
    $matchesPaymentType = $fxPaymentFilter === 'todos' ||
      ($fxPaymentFilter === 'divisas' && $movement['_is_foreign_currency']) ||
      ($fxPaymentFilter === 'zelle' && $movement['_is_zelle']);
    return $movement['_fx_amount'] > 0 &&
      ($movement['_is_foreign_currency'] || $movement['_is_zelle']) && $matchesPaymentType;
  }
  if ($reportType === 'all_movements') {
    return true;
  }
  if ($reportType === 'cement_month' || $reportType === 'cement_month_totals' || $reportType === 'cement_general' ||
      $reportType === 'cement_cost' || $reportType === 'cement_total') {
    return $movement['_is_cement'];
  }
  if ($reportType === 'addons_month' || $reportType === 'addon_month_totals' || $reportType === 'addon_detail') {
    return $movement['_is_addon'] || count($movement['_addon_codes']) > 0;
  }
  if ($reportType === 'discount_explicit') {
    return $movement['_is_explicit_discount'];
  }
  return ($movement['_is_cement'] || $movement['_is_addon']) && !$movement['_is_explicit_discount'];
}));
$displayRows = array();
foreach ($matchingRows as $movement) {
  if (($reportType === 'addons_month' || $reportType === 'addon_month_totals' || $reportType === 'addon_detail') &&
      $movement['_is_cement'] && count($movement['_addon_codes']) > 0) {
    foreach ($movement['_addon_codes'] as $addonCode) {
      if ($addonFilter !== '' && $addonFilter !== $addonCode) {
        continue;
      }
      $addonData = concreto_ui_datos_adicional($addonCode);
      $addonRow = $movement;
      $addonRow['_is_addon'] = true;
      $addonRow['_derived_addon'] = true;
      $addonRow['_addon_code'] = $addonCode;
      $addonRow['_reference_price'] = $addonData['precio'];
      $addonRow['_expected_amount'] = $movement['cantidad'] === null
        ? null
        : concreto_ui_numero($movement['cantidad']) * $addonData['precio'];
      $addonRow['_unit_discount'] = 0.0;
      $addonRow['_above_reference'] = 0.0;
      $addonRow['_unpriced'] = $movement['cantidad'] === null;
      $addonRow['concepto'] = $addonData['nombre'] . ' (incluido en cemento)';
      $addonRow['precio_unitario'] = null;
      $addonRow['monto_despacho'] = $addonRow['_expected_amount'];
      $addonRow['monto_abono'] = null;
      $addonRow['tipo_abono'] = null;
      $displayRows[] = $addonRow;
    }
    continue;
  }
  if (($reportType === 'addons_month' || $reportType === 'addon_month_totals' || $reportType === 'addon_detail') &&
      $movement['_is_addon'] && $addonFilter !== '' && $movement['_addon_code'] !== $addonFilter &&
      !($addonFilter === 'ADICIONAL_BOMBEADORA' && $movement['_addon_code'] === 'SERVICIO_BOMBEO')) {
    continue;
  }
  $movement['_derived_addon'] = false;
  if (in_array($reportType, array('addons_month', 'addon_month_totals', 'addon_detail'), true) &&
      $movement['_is_addon'] && $movement['_addon_code'] === 'SERVICIO_BOMBEO' &&
      $movement['cantidad'] !== null && concreto_ui_numero($movement['cantidad']) > 0) {
    $baseAmount = concreto_ui_numero($movement['cantidad']) *
      concreto_ui_datos_adicional('SERVICIO_BOMBEO')['precio'];
    $dispatchAmount = concreto_ui_numero($movement['monto_despacho']);
    $pumpingSurcharge = max(0.0, $dispatchAmount - $baseAmount);
    $movement['_reference_price'] = concreto_ui_datos_adicional('SERVICIO_BOMBEO')['precio'];
    $movement['_expected_amount'] = $baseAmount;
    $movement['_unit_discount'] = max(0.0, $baseAmount - $dispatchAmount);
    $movement['_above_reference'] = 0.0;
    $movement['monto_despacho'] = $dispatchAmount - $pumpingSurcharge;

    if ($addonFilter !== 'ADICIONAL_BOMBEADORA') {
      $displayRows[] = $movement;
    }
    if ($pumpingSurcharge > 0) {
      $surchargeRow = $movement;
      $surchargeRow['_derived_addon'] = true;
      $surchargeRow['_pumping_surcharge'] = true;
      $surchargeRow['_addon_code'] = 'ADICIONAL_BOMBEADORA';
      $surchargeRow['_reference_price'] = null;
      $surchargeRow['_expected_amount'] = $pumpingSurcharge;
      $surchargeRow['_unit_discount'] = 0.0;
      $surchargeRow['_above_reference'] = 0.0;
      $surchargeRow['_unpriced'] = false;
      $surchargeRow['_is_addon'] = true;
      $surchargeRow['concepto'] = 'Adicional bombeadora (diferencia del servicio de bombeo)';
      $surchargeRow['cantidad'] = null;
      $surchargeRow['precio_unitario'] = null;
      $surchargeRow['monto_despacho'] = $pumpingSurcharge;
      $surchargeRow['monto_abono'] = null;
      $surchargeRow['tipo_abono'] = null;
      $displayRows[] = $surchargeRow;
    }
    continue;
  }
  $displayRows[] = $movement;
}

$cementMonthlyTotals = array();
if ($reportType === 'cement_month_totals') {
  foreach ($displayRows as $movement) {
    $year = (int) $movement['anio'];
    $month = (int) $movement['mes'];
    if ($year <= 0 || $month <= 0) {
      continue;
    }
    $period = sprintf('%04d-%02d', $year, $month);
    if (!isset($cementMonthlyTotals[$period])) {
      $cementMonthlyTotals[$period] = array(
        'anio' => $year,
        'mes' => $month,
        'movimientos' => 0,
        'cantidad' => 0.0,
        'despacho' => 0.0,
        'abonos' => 0.0
      );
    }
    $cementMonthlyTotals[$period]['movimientos']++;
    $cementMonthlyTotals[$period]['cantidad'] += concreto_ui_numero($movement['cantidad']);
    $cementMonthlyTotals[$period]['despacho'] += concreto_ui_numero($movement['monto_despacho']);
    $cementMonthlyTotals[$period]['abonos'] += concreto_ui_numero($movement['monto_abono']);
  }
  ksort($cementMonthlyTotals);
}
$cementMonthlySummary = array('movimientos' => 0, 'cantidad' => 0.0, 'despacho' => 0.0, 'abonos' => 0.0);
foreach ($cementMonthlyTotals as $monthlyTotal) {
  $cementMonthlySummary['movimientos'] += $monthlyTotal['movimientos'];
  $cementMonthlySummary['cantidad'] += $monthlyTotal['cantidad'];
  $cementMonthlySummary['despacho'] += $monthlyTotal['despacho'];
  $cementMonthlySummary['abonos'] += $monthlyTotal['abonos'];
}

$addonMonthlyTotals = array();
$addonMonthlySummary = array('registros' => 0, 'sin_monto' => 0, 'despacho' => 0.0, 'abonos' => 0.0);
if ($reportType === 'addon_month_totals') {
  foreach ($displayRows as $movement) {
    $year = (int) $movement['anio'];
    $month = (int) $movement['mes'];
    $code = $movement['_addon_code'];
    if ($year <= 0 || $month <= 0 || $code === null) {
      continue;
    }
    $period = sprintf('%04d-%02d', $year, $month);
    if (!isset($addonMonthlyTotals[$period][$code])) {
      $addonData = concreto_ui_datos_adicional($code);
      $addonMonthlyTotals[$period][$code] = array(
        'anio' => $year,
        'mes' => $month,
        'codigo' => $code,
        'nombre' => $addonData !== null ? $addonData['nombre'] : $movement['concepto'],
        'registros' => 0,
        'sin_monto' => 0,
        'despacho' => 0.0,
        'abonos' => 0.0
      );
    }
    $addonMonthlyTotals[$period][$code]['registros']++;
    if ($movement['monto_despacho'] === null) {
      $addonMonthlyTotals[$period][$code]['sin_monto']++;
    } else {
      $addonMonthlyTotals[$period][$code]['despacho'] += concreto_ui_numero($movement['monto_despacho']);
    }
    $addonMonthlyTotals[$period][$code]['abonos'] += concreto_ui_numero($movement['monto_abono']);
  }
  ksort($addonMonthlyTotals);
  foreach ($addonMonthlyTotals as &$periodTotals) {
    uasort($periodTotals, function ($left, $right) {
      return strcmp($left['nombre'], $right['nombre']);
    });
    foreach ($periodTotals as $addonTotal) {
      $addonMonthlySummary['registros'] += $addonTotal['registros'];
      $addonMonthlySummary['sin_monto'] += $addonTotal['sin_monto'];
      $addonMonthlySummary['despacho'] += $addonTotal['despacho'];
      $addonMonthlySummary['abonos'] += $addonTotal['abonos'];
    }
  }
  unset($periodTotals);
}

$costComponentNames = array();
$costAllocationRows = array();
$costSummary = array(
  'quantity' => 0.0,
  'priced_quantity' => 0.0,
  'unpriced_quantity' => 0.0,
  'cost' => 0.0,
  'revenue' => 0.0,
  'difference' => 0.0,
  'unpriced' => 0
);
if ($reportType === 'cement_cost' || $reportType === 'cement_total') {
  $costGroups = array();
  foreach ($displayRows as $movement) {
    $year = (int) $movement['anio'];
    $month = (int) $movement['mes'];
    $baseType = concreto_ui_tipo_base($movement['tipo_concreto']);
    $groupType = $baseType ?? concreto_ui_normalizar($movement['tipo_concreto']);
    $groupKey = $year . ':' . $month . ':' . $groupType;
    if (!isset($costGroups[$groupKey])) {
      $componentKey = $year . ':' . $month . ':' . $groupType;
      $componentReferences = $baseType !== null
        ? ($datosImportacion['componentes_costo'][$componentKey] ?? array())
        : array();
      $costGroups[$groupKey] = array(
        'anio' => $year,
        'mes' => $month,
        'cemento' => $groupType !== '' ? $groupType : 'Tipo no identificado',
        'cantidad' => 0.0,
        'despacho' => 0.0,
        'venta_referencia' => 0.0,
        'tiene_referencia_venta' => true,
        'tiene_referencia_costo' => count($componentReferences) > 0,
        'componentes' => array(),
        'cantidad_faltante' => false,
        'movimientos' => 0
      );
      foreach ($componentReferences as $component) {
        $costGroups[$groupKey]['componentes'][$component['nombre']] = array(
          'precio_unitario' => $component['precio_unitario'],
          'monto' => 0.0
        );
        $costComponentNames[$component['nombre']] = $component['nombre'];
      }
    }

    $group = &$costGroups[$groupKey];
    $group['movimientos']++;
    if ($movement['cantidad'] === null) {
      $group['cantidad_faltante'] = true;
    } else {
      $quantity = concreto_ui_numero($movement['cantidad']);
      $group['cantidad'] += $quantity;
      foreach ($group['componentes'] as &$component) {
        $component['monto'] += $quantity * $component['precio_unitario'];
      }
      unset($component);
    }
    $group['despacho'] += concreto_ui_numero($movement['monto_despacho']);
    if ($movement['_expected_amount'] === null && $movement['cantidad'] !== null) {
      $group['tiene_referencia_venta'] = false;
    } elseif ($movement['_expected_amount'] !== null) {
      $group['venta_referencia'] += $movement['_expected_amount'];
    }
    unset($group);
  }

  $componentOrder = array(
    'MATERIALES', 'EQUIPOS', 'MANO OBRA', 'ADM', 'UTILIDAD', 'IVA MATER', 'DIFERENCIAL ADM'
  );
  uksort($costComponentNames, function ($left, $right) use ($componentOrder) {
    $leftOrder = array_search($left, $componentOrder, true);
    $rightOrder = array_search($right, $componentOrder, true);
    $leftOrder = $leftOrder === false ? count($componentOrder) : $leftOrder;
    $rightOrder = $rightOrder === false ? count($componentOrder) : $rightOrder;
    return $leftOrder === $rightOrder ? strcmp($left, $right) : $leftOrder - $rightOrder;
  });

  foreach ($costGroups as $group) {
    $group['_cost_total'] = 0.0;
    foreach ($costComponentNames as $componentName) {
      if (isset($group['componentes'][$componentName])) {
        $group['_cost_total'] += $group['componentes'][$componentName]['monto'];
      } else {
        $group['componentes'][$componentName] = null;
      }
    }
    $group['_has_cost_reference'] = $group['tiene_referencia_costo'] && !$group['cantidad_faltante'];
    $group['_has_sales_reference'] = $group['tiene_referencia_venta'] && !$group['cantidad_faltante'];
    $group['_difference'] = $group['_has_cost_reference'] && $group['_has_sales_reference']
      ? $group['venta_referencia'] - $group['_cost_total']
      : null;
    $costAllocationRows[] = $group;

    $costSummary['quantity'] += $group['cantidad'];
    if ($group['_has_sales_reference'] && $group['_has_cost_reference']) {
      $costSummary['priced_quantity'] += $group['cantidad'];
    } else {
      $costSummary['unpriced_quantity'] += $group['cantidad'];
    }
    if ($group['_has_cost_reference']) {
      $costSummary['cost'] += $group['_cost_total'];
    }
    if ($group['_has_sales_reference']) {
      $costSummary['revenue'] += $group['venta_referencia'];
    }
    if ($group['_difference'] !== null) {
      $costSummary['difference'] += $group['_difference'];
    }
    if (!$group['_has_cost_reference'] || !$group['_has_sales_reference']) {
      $costSummary['unpriced']++;
    }
  }
}

$totalReportRows = array();
$totalReportMonths = array();
$totalReportSummary = array('real' => 0.0, 'discount' => 0.0, 'complete' => true);
if ($reportType === 'cement_total') {
  $componentAmounts = array();
  $monthHasCompleteCosts = array();
  $monthHasCostReference = array();
  $lastPricedPeriod = '';
  foreach (array_keys($datosImportacion['componentes_costo']) as $componentKey) {
    $parts = explode(':', $componentKey, 3);
    if (count($parts) === 3) {
      $period = sprintf('%04d-%02d', (int) $parts[0], (int) $parts[1]);
      $lastPricedPeriod = max($lastPricedPeriod, $period);
    }
  }
  foreach ($costAllocationRows as $group) {
    $period = sprintf('%04d-%02d', $group['anio'], $group['mes']);
    if ($lastPricedPeriod !== '' && $period > $lastPricedPeriod) {
      continue;
    }
    $totalReportMonths[$period] = array('anio' => $group['anio'], 'mes' => $group['mes']);
    $hasAllComponents = count(array_filter($group['componentes'], function ($component) {
      return $component !== null;
    })) === 7;
    $monthHasCostReference[$period] = ($monthHasCostReference[$period] ?? false) ||
      $group['_has_cost_reference'];
    $monthHasCompleteCosts[$period] = ($monthHasCompleteCosts[$period] ?? true) &&
      $group['_has_cost_reference'] && $hasAllComponents;
    foreach ($group['componentes'] as $name => $component) {
      if ($component !== null) {
        $componentAmounts[$period][$name] = ($componentAmounts[$period][$name] ?? 0.0) + $component['monto'];
      } else {
        $monthHasCompleteCosts[$period] = false;
      }
    }
  }

  $addonLineByCode = array(
    'RECARGO_PEDIDO' => 'RECARGO PEDIDO',
    'HIDROFUGO' => 'HIDROFUGO',
    'RECARGO_DISTANCIA' => 'RECARGO DISTANCIA',
    'SERVICIO_BOMBEO' => 'SERVICIO DE BOMBEO',
    'MICROFIBRA' => 'MICROFIBRA',
    'MACROFIBRA' => 'MACROFIBRA',
    'ACELERANTE' => 'ACELERANTE',
    'ADICIONAL_BOMBEADORA' => 'ADICIONAL BOMBEADORA',
    'RECARGO_PEAJE' => 'RECARGO PEAJE'
  );
  $addonAmounts = array();
  $explicitDiscountAmounts = array();
  $unitDiscountAmounts = array();
  $aboveReferenceAmounts = array();
  $concreteQuantityAmounts = array();
  $missingConcreteQuantityPeriods = array();
  foreach ($filtered as $movement) {
    $year = (int) $movement['anio'];
    $month = (int) $movement['mes'];
    if ($year <= 0 || $month <= 0) {
      continue;
    }
    $period = sprintf('%04d-%02d', $year, $month);
    $concept = concreto_ui_normalizar($movement['concepto']);
    $paymentType = concreto_ui_normalizar($movement['tipo_abono']);
    if (($lastPricedPeriod !== '' && $period > $lastPricedPeriod) ||
        $concept === '' || in_array($concept, array('ABONO', 'REINTEGRO'), true) ||
        in_array($paymentType, array('ABONO', 'REINTEGRO'), true)) {
      continue;
    }
    $totalReportMonths[$period] = array('anio' => $year, 'mes' => $month);
    if ($movement['_is_cement']) {
      if ($movement['cantidad'] === null) {
        $missingConcreteQuantityPeriods[$period] = true;
      } else {
        $concreteQuantityAmounts[$period] = ($concreteQuantityAmounts[$period] ?? 0.0) +
          concreto_ui_numero($movement['cantidad']);
      }
      $quantity = concreto_ui_numero($movement['cantidad']);
      foreach ($movement['_addon_codes'] as $code) {
        if (isset($addonLineByCode[$code])) {
          $price = concreto_ui_datos_adicional($code)['precio'];
          $addonAmounts[$period][$code] = ($addonAmounts[$period][$code] ?? 0.0) + $quantity * $price;
        }
      }
      $unitDiscountAmounts[$period] = ($unitDiscountAmounts[$period] ?? 0.0) + $movement['_unit_discount'];
      $aboveReference = round($movement['_above_reference'], 2);
      $aboveReferenceAmounts[$period] = ($aboveReferenceAmounts[$period] ?? 0.0) + $aboveReference;
    } elseif ($movement['_is_addon'] && isset($addonLineByCode[$movement['_addon_code']])) {
      $code = $movement['_addon_code'];
      $dispatchAmount = concreto_ui_numero($movement['monto_despacho']);
      if ($code === 'SERVICIO_BOMBEO' && $movement['cantidad'] !== null &&
          concreto_ui_numero($movement['cantidad']) > 0) {
        $baseAmount = concreto_ui_numero($movement['cantidad']) *
          concreto_ui_datos_adicional($code)['precio'];
        $pumpingSurcharge = max(0.0, $dispatchAmount - $baseAmount);
        $addonAmounts[$period][$code] = ($addonAmounts[$period][$code] ?? 0.0) +
          ($dispatchAmount - $pumpingSurcharge);
        if ($pumpingSurcharge > 0) {
          $addonAmounts[$period]['ADICIONAL_BOMBEADORA'] =
            ($addonAmounts[$period]['ADICIONAL_BOMBEADORA'] ?? 0.0) + $pumpingSurcharge;
        }
      } else {
        $addonAmounts[$period][$code] = ($addonAmounts[$period][$code] ?? 0.0) + $dispatchAmount;
      }
    }
    if ($movement['_is_explicit_discount']) {
      $explicitDiscountAmounts[$period] = ($explicitDiscountAmounts[$period] ?? 0.0) +
        abs(concreto_ui_numero($movement['monto_despacho']));
    }
  }

  ksort($totalReportMonths);
  $componentLineNames = array(
    1 => 'MATERIALES', 2 => 'EQUIPOS', 3 => 'MANO OBRA', 4 => 'ADM',
    5 => 'UTILIDAD', 6 => 'IVA MATER', 7 => 'DIFERENCIAL ADM'
  );
  $addonLineNames = array(
    10 => array('RECARGO_PEDIDO', 'RECARGO PEDIDO'),
    11 => array('HIDROFUGO', 'HIDROFUGO'),
    12 => array('RECARGO_DISTANCIA', 'RECARGO DISTANCIA'),
    13 => array('SERVICIO_BOMBEO', 'SERVICIO DE BOMBEO'),
    14 => array('MICROFIBRA', 'MICROFIBRA'),
    15 => array('MACROFIBRA', 'MACROFIBRA'),
    16 => array('ACELERANTE', 'ACELERANTE'),
    17 => array('ADICIONAL_BOMBEADORA', 'ADICIONAL BOMBEADORA'),
    18 => array('RECARGO_PEAJE', 'RECARGO PEAJE')
  );
  foreach ($totalReportMonths as $period => $periodData) {
    $values = array(0 => $concreteQuantityAmounts[$period] ?? 0.0);
    $hasConcreteGroups = array_key_exists($period, $monthHasCompleteCosts);
    $monthIsComplete = !$hasConcreteGroups || $monthHasCompleteCosts[$period];
    $monthHasCostData = !$hasConcreteGroups || ($monthHasCostReference[$period] ?? false);
    $costsAvailable = $monthHasCostData && count($costComponentNames) === 7;
    foreach ($componentLineNames as $line => $name) {
      $values[$line] = $costsAvailable ? ($componentAmounts[$period][$name] ?? 0.0) : null;
    }
    $values[8] = $costsAvailable
      ? array_sum(array_intersect_key($values, array_flip(range(1, 7))))
      : null;
    foreach ($addonLineNames as $line => $definition) {
      $values[$line] = $addonAmounts[$period][$definition[0]] ?? 0.0;
    }
    $values[19] = array_sum(array_intersect_key($values, array_flip(range(10, 18))));
    $values[21] = $costsAvailable
      ? $values[1] + $values[11] + $values[14] + $values[15] + $values[16] + $values[6]
      : null;
    $values[22] = $costsAvailable ? $values[2] + $values[10] + $values[12] + $values[18] : null;
    $values[23] = $costsAvailable ? $values[3] : null;
    $values[24] = $costsAvailable ? $values[4] + $values[7] : null;
    $values[25] = $costsAvailable ? $values[5] : null;
    if ($costsAvailable) {
      $amountCents = (int) round(($aboveReferenceAmounts[$period] ?? 0.0) * 100);
      if ($amountCents > 0) {
        $sectorLines = array(21, 22, 23, 24, 25);
        $totalWeight = 0.0;
        foreach ($sectorLines as $line) {
          $totalWeight += max(0.0, (float) $values[$line]);
        }
        if ($totalWeight > 0.0) {
          $shares = array();
          $allocatedCents = 0;
          foreach ($sectorLines as $line) {
            $exactCents = $amountCents * max(0.0, (float) $values[$line]) / $totalWeight;
            $shareCents = (int) floor($exactCents);
            $shares[$line] = array(
              'cents' => $shareCents,
              'remainder' => $exactCents - $shareCents
            );
            $allocatedCents += $shareCents;
          }
          uasort($shares, function ($left, $right) {
            return $right['remainder'] <=> $left['remainder'];
          });
          $remainingCents = $amountCents - $allocatedCents;
          foreach (array_keys($shares) as $line) {
            if ($remainingCents <= 0) {
              break;
            }
            $shares[$line]['cents']++;
            $remainingCents--;
          }
          foreach ($shares as $line => $share) {
            $values[$line] += $share['cents'] / 100;
          }
        } else {
          $values[21] += $amountCents / 100;
        }
      }
    }
    $values[26] = $costsAvailable
      ? $values[21] + $values[22] + $values[23] + $values[24] + $values[25]
      : null;
    $values[27] = $values[13];
    $values[28] = $values[17];
    $discountAmount = ($explicitDiscountAmounts[$period] ?? 0.0) + ($unitDiscountAmounts[$period] ?? 0.0);
    $values[29] = -$discountAmount;
    $values[31] = $costsAvailable
      ? $values[26] + $values[27] + $values[28] + $values[29]
      : null;
    foreach ($values as $line => $amount) {
      $totalReportRows[$line]['label'] = $totalReportRows[$line]['label'] ?? '';
      $totalReportRows[$line]['values'][$period] = $amount;
      if ($line === 0 && !empty($missingConcreteQuantityPeriods[$period])) {
        $totalReportRows[$line]['partial_periods'][$period] = true;
        $totalReportRows[$line]['incomplete'] = true;
      }
      if (!$monthIsComplete && in_array($line, array(1, 2, 3, 4, 5, 6, 7, 8, 21, 22, 23, 24, 25, 26), true)) {
        $totalReportRows[$line]['partial_periods'][$period] = true;
        $totalReportRows[$line]['incomplete'] = true;
      }
      if ($amount === null) {
        $totalReportRows[$line]['incomplete'] = true;
      } else {
        $totalReportRows[$line]['total'] = ($totalReportRows[$line]['total'] ?? 0.0) + $amount;
      }
    }
    if ($values[31] !== null) {
      $totalReportSummary['real'] += $values[31];
    } else {
      $totalReportSummary['complete'] = false;
    }
    $totalReportSummary['discount'] += -$values[29];
  }
  $totalLineLabels = array(
    0 => 'Metros cúbicos de concreto (m³)',
    1 => 'Materiales', 2 => 'Equipos', 3 => 'Mano de obra', 4 => 'ADM',
    5 => 'Utilidad', 6 => 'IVA materiales', 7 => 'Diferencial ADM', 8 => 'TOTAL COSTOS',
    10 => 'Recargo pedido', 11 => 'Hidrófugo', 12 => 'Recargo distancia',
    13 => 'Servicio de bombeo', 14 => 'Microfibra', 15 => 'Macrofibra',
    16 => 'Acelerante', 17 => 'Adicional bombeadora', 18 => 'Recargo peaje',
    19 => 'TOTAL ADICIONALES', 21 => 'Materiales + adicionales e IVA',
    22 => 'Equipos + recargos', 23 => 'Mano de obra', 24 => 'ADM + diferencial ADM',
    25 => 'Utilidad', 26 => 'TOTAL COMPONENTES', 27 => 'Servicio de bombeo',
    28 => 'Adicional bombeadora', 29 => 'Descuentos (explícitos + diferencia)',
    31 => 'TOTAL REAL'
  );
  foreach ($totalLineLabels as $line => $label) {
    $totalReportRows[$line]['label'] = $label;
    $totalReportRows[$line]['total'] = $totalReportRows[$line]['total'] ?? 0.0;
  }
}

$summary = array('count' => count($displayRows), 'dispatch' => 0.0, 'paid' => 0.0, 'combined' => 0.0, 'explicit' => 0.0, 'unit_discount' => 0.0, 'above' => 0.0, 'unpriced' => 0);
$creditSummary = array('rows' => 0, 'rows_with_amount' => 0, 'abonos' => 0.0, 'dispatch' => 0.0);
if ($reportType === 'credit_movements') {
  foreach ($displayRows as $movement) {
    $creditSummary['rows']++;
    if ($movement['monto_abono'] !== null) {
      $creditSummary['rows_with_amount']++;
      $creditSummary['abonos'] += concreto_ui_numero($movement['monto_abono']);
    }
    $creditSummary['dispatch'] += concreto_ui_numero($movement['monto_despacho']);
  }
}
foreach ($displayRows as $movement) {
  $includeAbonoInSummary = $paymentFilter !== 'sin_abono' ||
    trim((string) $movement['tipo_abono']) !== '';
  $summaryAbono = $includeAbonoInSummary ? concreto_ui_numero($movement['monto_abono']) : 0.0;
  $excludePumpingSurchargeFromDispatchSummary = !empty($movement['_pumping_surcharge']) &&
    in_array($reportType, array('addons_month', 'addon_detail'), true) &&
    $addonFilter !== 'ADICIONAL_BOMBEADORA';
  if (!$excludePumpingSurchargeFromDispatchSummary) {
    $summary['dispatch'] += concreto_ui_numero($movement['monto_despacho']);
  }
  $summary['paid'] += $summaryAbono;
  if ($movement['_is_explicit_discount']) {
    $summary['explicit'] += abs(concreto_ui_numero($movement['monto_despacho']));
  }
  $summary['combined'] += concreto_ui_numero($movement['monto_despacho']) + $summaryAbono;
  $summary['unit_discount'] += $movement['_unit_discount'];
  $summary['above'] += $movement['_above_reference'];
  if ($movement['_unpriced']) {
    $summary['unpriced']++;
  }
}

if ($reportType === 'cement_total' && isset($_GET['exportar']) &&
    in_array($_GET['exportar'], array('xlsx', 'pdf'), true)) {
  $monthHeaders = array();
  foreach ($totalReportMonths as $periodData) {
    $monthHeaders[] = concreto_ui_mes($periodData['mes']) . ' ' . $periodData['anio'];
  }

  if ($_GET['exportar'] === 'xlsx') {
    if (!class_exists('ZipArchive')) {
      throw new RuntimeException('La extensión ZIP de PHP es necesaria para exportar a Excel.');
    }

    $lastColumn = concreto_ui_columna_excel(count($monthHeaders) + 3);
    $worksheetRows = array();
    $appendRow = function ($rowNumber, $cells) use (&$worksheetRows) {
      $xmlCells = '';
      foreach ($cells as $cell) {
        $reference = $cell[0];
        $value = $cell[1];
        $style = isset($cell[2]) ? (int) $cell[2] : 0;
        $type = isset($cell[3]) ? $cell[3] : 'string';
        if ($type === 'number' && $value !== null) {
          $numericValue = rtrim(rtrim(number_format((float) $value, 10, '.', ''), '0'), '.');
          if ($numericValue === '') {
            $numericValue = '0';
          }
          $xmlCells .= '<c r="' . $reference . '" s="' . $style . '"><v>' .
            $numericValue . '</v></c>';
        } elseif ($value !== null && $value !== '') {
          $xmlCells .= '<c r="' . $reference . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' .
            concreto_ui_xml($value) . '</t></is></c>';
        } else {
          $xmlCells .= '<c r="' . $reference . '" s="' . $style . '"/>';
        }
      }
      $worksheetRows[] = '<row r="' . $rowNumber . '">' . $xmlCells . '</row>';
    };

    $appendRow(1, array(array('C1', 'INFORME TOTAL DE CONCRETO', 1)));
    $appendRow(2, array(array('C2', 'Distribución mensual de costos y adicionales', 2)));
    $appendRow(3, array(array('C3', 'Generado el ' . date('d/m/Y H:i:s'), 3)));

    $headerCells = array(
      array('A5', 'Fila', 3),
      array('B5', 'Concepto', 3)
    );
    foreach ($monthHeaders as $index => $monthHeader) {
      $headerCells[] = array(concreto_ui_columna_excel($index + 3) . '5', $monthHeader, 3);
    }
    $headerCells[] = array($lastColumn . '5', 'Total', 3);
    $appendRow(5, $headerCells);

    $rowNumber = 6;
    foreach ($totalReportRows as $line => $row) {
      $isSubtotal = in_array($line, array(8, 19), true);
      $isComponentTotal = $line === 26;
      $isGrandTotal = $line === 31;
      $labelStyle = $isComponentTotal ? 8 : ($isGrandTotal ? 10 : ($isSubtotal ? 6 : 0));
      $numberStyle = $isComponentTotal ? 9 : ($isGrandTotal ? 11 : ($isSubtotal ? 7 : 4));
      $currencyNumberStyles = array(4 => 12, 5 => 13, 7 => 14, 9 => 15, 11 => 16);
      $cells = array(
        array('A' . $rowNumber, $line === 0 ? '' : $line, $labelStyle, $line === 0 ? 'string' : 'number'),
        array('B' . $rowNumber, $row['label'], $labelStyle)
      );
      foreach ($totalReportMonths as $period => $periodData) {
        $column = concreto_ui_columna_excel(count($cells) + 1);
        $amount = $row['values'][$period] ?? null;
        if ($amount === null) {
          $cells[] = array($column . $rowNumber, 'Sin referencia', 5);
        } else {
          $style = $numberStyle;
          if (!$isComponentTotal && !$isGrandTotal && !$isSubtotal && !empty($row['partial_periods'][$period])) {
            $style = 5;
          }
          if ($line !== 0) {
            $style = $currencyNumberStyles[$style];
          }
          $cells[] = array($column . $rowNumber, $amount, $style, 'number');
        }
      }
      if ($line === 0) {
        $totalStyle = !empty($row['incomplete']) ? 5 : $numberStyle;
        $cells[] = array($lastColumn . $rowNumber, $row['total'], $totalStyle, 'number');
      } elseif (!empty($row['incomplete']) && count($costComponentNames) === 0) {
        $cells[] = array($lastColumn . $rowNumber, 'Sin referencia', 5);
      } else {
        $totalStyle = $numberStyle;
        if (!$isComponentTotal && !$isGrandTotal && !$isSubtotal && !empty($row['incomplete'])) {
          $totalStyle = 5;
        }
        $totalStyle = $currencyNumberStyles[$totalStyle];
        $cells[] = array($lastColumn . $rowNumber, $row['total'], $totalStyle, 'number');
      }
      $appendRow($rowNumber, $cells);
      $rowNumber++;
    }

    $xmlRows = implode('', $worksheetRows);
    $lastDataRow = max(5, $rowNumber - 1);
    $columnDefinitions = '<col min="1" max="1" width="8" customWidth="1"/>' .
      '<col min="2" max="2" width="42" customWidth="1"/>' .
      '<col min="3" max="' . (count($monthHeaders) + 3) . '" width="16" customWidth="1"/>';
    $logoPath = __DIR__ . '/../images/acm-logo.jpeg';
    $logoContent = file_get_contents($logoPath);
    if ($logoContent === false) {
      throw new RuntimeException('No se pudo leer el logo ACM para el archivo Excel.');
    }
    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
      '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" ' .
      'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
      '<dimension ref="A1:' . $lastColumn . $lastDataRow . '"/>' .
      '<sheetViews><sheetView workbookViewId="0"><pane xSplit="2" ySplit="5" topLeftCell="C6" activePane="bottomRight" state="frozen"/>' .
      '<selection pane="bottomRight" activeCell="C6" sqref="C6"/></sheetView></sheetViews>' .
      '<sheetFormatPr defaultRowHeight="24"/><cols>' . $columnDefinitions . '</cols>' .
      '<sheetData>' . $xmlRows . '</sheetData>' .
      '<autoFilter ref="A5:' . $lastColumn . $lastDataRow . '"/>' .
      '<mergeCells count="4"><mergeCell ref="A1:B4"/>' .
      '<mergeCell ref="C1:' . $lastColumn . '1"/><mergeCell ref="C2:' . $lastColumn . '2"/>' .
      '<mergeCell ref="C3:' . $lastColumn . '3"/></mergeCells>' .
      '<pageMargins left="0.25" right="0.25" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>' .
      '<drawing r:id="rId1"/>' .
      '</worksheet>';
    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
      '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
      '<numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0.00;(#,##0.00)"/>' .
      '<numFmt numFmtId="165" formatCode="&quot;$&quot; #,##0.00;(&quot;$&quot; #,##0.00)"/></numFmts>' .
      '<fonts count="6"><font><sz val="12"/><color rgb="FF263746"/><name val="Times New Roman"/><family val="1"/></font>' .
      '<font><b/><sz val="18"/><color rgb="FF263746"/><name val="Times New Roman"/><family val="1"/></font>' .
      '<font><b/><sz val="12"/><color rgb="FF263746"/><name val="Times New Roman"/><family val="1"/></font>' .
      '<font><b/><sz val="12"/><color rgb="FF263746"/><name val="Times New Roman"/><family val="1"/></font>' .
      '<font><b/><sz val="12"/><color rgb="FF263746"/><name val="Times New Roman"/><family val="1"/></font>' .
      '<font><b/><sz val="12"/><color rgb="FF263746"/><name val="Times New Roman"/><family val="1"/></font></fonts>' .
      '<fills count="7"><fill><patternFill patternType="none"/></fill>' .
      '<fill><patternFill patternType="gray125"/></fill>' .
      '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>' .
      '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>' .
      '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>' .
      '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>' .
      '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill></fills>' .
      '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' .
      '<border><left/><right/><top/><bottom style="thin"><color rgb="FFD7DEE5"/></bottom><diagonal/></border></borders>' .
      '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
      '<cellXfs count="17"><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0"/>' .
      '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>' .
      '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>' .
      '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' .
      '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>' .
      '<xf numFmtId="164" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"/>' .
      '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' .
      '<xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' .
      '<xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' .
      '<xf numFmtId="164" fontId="4" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' .
      '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' .
      '<xf numFmtId="164" fontId="3" fillId="2" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' .
      '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>' .
      '<xf numFmtId="165" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"/>' .
      '<xf numFmtId="165" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' .
      '<xf numFmtId="165" fontId="4" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' .
      '<xf numFmtId="165" fontId="3" fillId="2" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/></cellXfs>' .
      '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
      '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" ' .
      'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
      '<sheets><sheet name="Total concreto" sheetId="1" r:id="rId1"/></sheets></workbook>';
    $files = array(
      '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
        '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
        '<Default Extension="xml" ContentType="application/xml"/>' .
        '<Default Extension="jpeg" ContentType="image/jpeg"/>' .
        '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
        '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
        '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
        '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/></Types>',
      '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
        '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
      'xl/workbook.xml' => $workbookXml,
      'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
        '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
        '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
      'xl/worksheets/sheet1.xml' => $sheetXml,
      'xl/worksheets/_rels/sheet1.xml.rels' =>
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
        '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/></Relationships>',
      'xl/drawings/drawing1.xml' =>
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" ' .
        'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" ' .
        'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
        '<xdr:oneCellAnchor><xdr:from><xdr:col>0</xdr:col><xdr:colOff>0</xdr:colOff>' .
        '<xdr:row>0</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from>' .
        '<xdr:ext cx="1238250" cy="695325"/><xdr:pic><xdr:nvPicPr>' .
        '<xdr:cNvPr id="1" name="Logo ACM"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>' .
        '<xdr:blipFill><a:blip r:embed="rId1"/><a:stretch>></a:stretch></xdr:blipFill>' .
        '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="1238250" cy="695325"/></a:xfrm>' .
        '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor></xdr:wsDr>',
      'xl/drawings/_rels/drawing1.xml.rels' =>
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
        '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/image1.jpeg"/></Relationships>',
      'xl/media/image1.jpeg' => $logoContent,
      'xl/styles.xml' => $stylesXml
    );

    $temporaryFile = tempnam(sys_get_temp_dir(), 'concreto-xlsx-');
    if ($temporaryFile === false) {
      throw new RuntimeException('No se pudo crear el archivo Excel temporal.');
    }
    $zip = new ZipArchive();
    $zipOpen = false;
    try {
      if ($zip->open($temporaryFile, ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('No se pudo iniciar el archivo Excel.');
      }
      $zipOpen = true;
      foreach ($files as $path => $content) {
        if (!$zip->addFromString($path, $content)) {
          throw new RuntimeException('No se pudo agregar contenido al archivo Excel.');
        }
      }
      if (!$zip->close()) {
        throw new RuntimeException('No se pudo finalizar el archivo Excel.');
      }
      $zipOpen = false;
      $xlsxContent = file_get_contents($temporaryFile);
      if ($xlsxContent === false) {
        throw new RuntimeException('No se pudo leer el archivo Excel generado.');
      }
    } finally {
      if ($zipOpen) {
        $zip->close();
      }
      if (is_file($temporaryFile) && !unlink($temporaryFile)) {
        error_log('No se pudo eliminar el archivo temporal de Excel: ' . $temporaryFile);
      }
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="informe_total_concreto_' . (int) $selectedImport . '.xlsx"');
    header('Content-Length: ' . strlen($xlsxContent));
    echo $xlsxContent;
    exit;
  }

  require_once __DIR__ . '/../vendor/setasign/fpdf/fpdf.php';
  if (!class_exists('ConcretoTotalPdf', false)) {
    class ConcretoTotalPdf extends FPDF
    {
      public $logoPath;

      public function Header()
      {
        if (is_file($this->logoPath)) {
          $this->Image($this->logoPath, 10, 7, 32);
        }
        $this->SetTextColor(34, 52, 68);
        $this->SetFont('Times', 'B', 16);
        $this->SetXY(50, 7);
        $this->Cell(0, 8, concreto_ui_texto_pdf('INFORME TOTAL DE CONCRETO'), 0, 1, 'L');
        $this->SetX(50);
        $this->SetFont('Times', '', 11);
        $this->Cell(0, 6, concreto_ui_texto_pdf('Distribucion mensual de costos y adicionales'), 0, 1, 'L');
        $this->SetDrawColor(240, 120, 43);
        $this->SetLineWidth(0.6);
        $this->Line(10, 27, 287, 27);
        $this->SetLineWidth(0.2);
      }

      public function Footer()
      {
        $this->SetY(-10);
        $this->SetTextColor(90, 100, 110);
        $this->SetFont('Times', '', 9);
        $this->Cell(0, 5, concreto_ui_texto_pdf('ACM | Asfaltos-Concretos Manto 2016, C.A. | Página ' . $this->PageNo() . '/{nb}'), 0, 0, 'R');
      }
    }
  }

  $pdf = new ConcretoTotalPdf('L', 'mm', 'A4');
  $pdf->logoPath = __DIR__ . '/../images/acm-logo.jpeg';
  $pdf->SetMargins(10, 10, 10);
  $pdf->SetAutoPageBreak(true, 14);
  $pdf->AliasNbPages();
  $pdf->AddPage();
  $pdf->SetDrawColor(215, 222, 229);
  $pdf->SetLineWidth(0.2);
  $pdf->SetY(30);
  $pdf->SetFont('Times', '', 10);
  $pdf->SetTextColor(80, 91, 103);
  $pdf->SetFont('Times', 'B', 11);
  $pdf->SetTextColor(34, 52, 68);
  $pdf->Cell(138, 7, concreto_ui_texto_pdf(
    ($totalReportSummary['complete'] ? 'Total real calculado: ' : 'Total real parcial: ') .
    concreto_ui_dinero_con_moneda($totalReportSummary['real'])
  ), 0, 0);
  $pdf->Cell(0, 7, concreto_ui_texto_pdf(
    'Descuentos aplicados: ' . concreto_ui_dinero_con_moneda($totalReportSummary['discount'])
  ), 0, 1);
  $pdf->Ln(5);

  $numberWidth = 9;
  $labelWidth = 69;
  $totalWidth = 25;
  $monthWidth = (277 - $numberWidth - $labelWidth - $totalWidth) /
    max(1, count($monthHeaders));
  $pdf->SetFillColor(255, 255, 255);
  $pdf->SetDrawColor(200, 210, 220);
  $pdf->SetTextColor(34, 52, 68);
  $pdf->SetFont('Times', 'B', 10);
  $pdf->Cell($numberWidth, 8, concreto_ui_texto_pdf('Fila'), 1, 0, 'C', true);
  $pdf->Cell($labelWidth, 8, concreto_ui_texto_pdf('Concepto'), 1, 0, 'L', true);
  foreach ($monthHeaders as $monthHeader) {
    $monthLabel = explode(' ', $monthHeader);
    $shortMonth = substr(concreto_ui_texto_pdf($monthLabel[0]), 0, 3);
    $pdf->Cell($monthWidth, 8, $shortMonth . ' ' . ($monthLabel[1] ?? ''), 1, 0, 'C', true);
  }
  $pdf->Cell($totalWidth, 8, concreto_ui_texto_pdf('Total'), 1, 1, 'R', true);

  $pdf->SetFont('Times', '', 8);
  foreach ($totalReportRows as $line => $row) {
    $isGrandTotal = $line === 31;
    $isSubtotal = in_array($line, array(8, 19, 26), true);
    if ($isGrandTotal) {
      $pdf->SetFillColor(255, 255, 255);
      $pdf->SetTextColor(34, 52, 68);
      $pdf->SetFont('Times', 'B', 9);
    } elseif ($isSubtotal) {
      $pdf->SetFillColor(255, 255, 255);
      $pdf->SetTextColor(34, 52, 68);
      $pdf->SetFont('Times', 'B', 8);
    } else {
      $pdf->SetFillColor(255, 255, 255);
      $pdf->SetTextColor(53, 66, 84);
      $pdf->SetFont('Times', '', 8);
    }

    $pdf->Cell($numberWidth, 7, $line === 0 ? '' : (string) $line, 1, 0, 'C', true);
    $pdf->Cell($labelWidth, 7, concreto_ui_texto_pdf($row['label']), 1, 0, 'L', true);
    foreach ($totalReportMonths as $period => $periodData) {
      $amount = $row['values'][$period] ?? null;
      if ($amount === null) {
        $displayAmount = 'Sin ref.';
      } elseif ($line === 0) {
        $displayAmount = number_format($amount, 2, ',', '.') . ' m³';
      } else {
        $displayAmount = concreto_ui_dinero_con_moneda($amount);
      }
      $pdf->Cell($monthWidth, 7, concreto_ui_texto_pdf($displayAmount), 1, 0, 'R', true);
    }
    if ($line === 0) {
      $totalText = number_format($row['total'], 2, ',', '.') . ' m³';
    } elseif (!empty($row['incomplete']) && count($costComponentNames) === 0) {
      $totalText = 'Sin referencia';
    } else {
      $totalText = concreto_ui_dinero_con_moneda($row['total']);
    }
    $pdf->Cell($totalWidth, 7, concreto_ui_texto_pdf($totalText), 1, 1, 'R', true);
  }
  $pdf->Ln(2);
  $pdfContent = $pdf->Output('S');
  header('Content-Type: application/pdf');
  header('Content-Disposition: attachment; filename="informe_total_concreto_' . (int) $selectedImport . '.pdf"');
  header('Content-Length: ' . strlen($pdfContent));
  echo $pdfContent;
  exit;
}

if (isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
  header('Content-Type: text/csv; charset=UTF-8');
  header('Content-Disposition: attachment; filename="informe_concreto_' . $reportType . '.csv"');
  $output = fopen('php://output', 'w');
  fwrite($output, "\xEF\xBB\xBF");
  if ($reportType === 'credit_movements') {
    fputcsv($output, array(
      'Fila Excel', 'Fecha', 'Mes', 'Año', 'Cliente', 'Boleta', 'Banco',
      'Concepto', 'Tipo de abono', 'Identificado por', 'Monto despacho ($)',
      'Monto abono ($)', 'Por cancelar ($)', 'Divisa', 'Referencia', 'Estado', 'Observación'
    ), ';');
    $formatCreditAmount = function ($value) {
      return $value === null ? '' : concreto_ui_csv_usd($value);
    };
    foreach ($displayRows as $row) {
      fputcsv($output, array(
        $row['fila_origen'], $row['fecha'], $row['mes_nombre'], $row['anio'],
        $row['cliente'], $row['boleta'], $row['banco'], $row['concepto'],
        $row['tipo_abono'], $row['_credit_identification'],
        $formatCreditAmount($row['monto_despacho']),
        $formatCreditAmount($row['monto_abono']),
        $formatCreditAmount($row['por_cancelar']),
        $row['divisa'], $row['referencia'], $row['clasificacion'], $row['observacion']
      ), ';');
    }
    fputcsv($output, array(
      '', '', '', '', '', '', '', 'RESUMEN', 'Filas: ' . $creditSummary['rows'],
      'Los montos se mantienen separados',
      concreto_ui_csv_usd($creditSummary['dispatch']),
      concreto_ui_csv_usd($creditSummary['abonos']),
      '', '', '', '', ''
    ), ';');
    fclose($output);
    exit;
  }
  if ($reportType === 'cement_total') {
    $headers = array('Fila', 'Concepto');
    foreach ($totalReportMonths as $period => $periodData) {
      $headers[] = concreto_ui_mes($periodData['mes']) . ' ' . $periodData['anio'];
    }
    $headers[] = 'Total';
    fputcsv($output, $headers, ';');
    foreach ($totalReportRows as $line => $row) {
      $csvRow = array($line === 0 ? '' : $line, $row['label']);
      foreach ($totalReportMonths as $period => $periodData) {
        $monthValue = $row['values'][$period] ?? null;
        $csvRow[] = $monthValue === null
          ? 'Sin referencia'
          : ($line === 0
            ? number_format($monthValue, 2, ',', '.') . ' m³' .
              (!empty($row['partial_periods'][$period]) ? '*' : '')
            : (!empty($row['partial_periods'][$period])
              ? 'Parcial: ' . concreto_ui_dinero_con_moneda($monthValue)
              : concreto_ui_dinero_con_moneda($monthValue)));
      }
      $csvRow[] = $line === 0
        ? number_format($row['total'], 2, ',', '.') . ' m³' . (!empty($row['incomplete']) ? '*' : '')
        : (!empty($row['incomplete'])
          ? 'Parcial: ' . concreto_ui_dinero_con_moneda($row['total'])
          : concreto_ui_dinero_con_moneda($row['total']));
      fputcsv($output, $csvRow, ';');
    }
    fclose($output);
    exit;
  }
  if ($reportType === 'cement_month_totals') {
    fputcsv($output, array(
      'Año', 'Mes', 'Movimientos de concreto', 'Cantidad (m³)',
      'Monto despachado ($)', 'Abonos ($)'
    ), ';');
    $monthlyTotals = array('movimientos' => 0, 'cantidad' => 0.0, 'despacho' => 0.0, 'abonos' => 0.0);
    foreach ($cementMonthlyTotals as $row) {
      fputcsv($output, array(
        $row['anio'], concreto_ui_mes($row['mes']), $row['movimientos'],
        number_format($row['cantidad'], 3, ',', '.') . ' m³',
        concreto_ui_csv_usd($row['despacho']), concreto_ui_csv_usd($row['abonos'])
      ), ';');
      $monthlyTotals['movimientos'] += $row['movimientos'];
      $monthlyTotals['cantidad'] += $row['cantidad'];
      $monthlyTotals['despacho'] += $row['despacho'];
      $monthlyTotals['abonos'] += $row['abonos'];
    }
    fputcsv($output, array(
      '', 'TOTAL', $monthlyTotals['movimientos'],
      number_format($monthlyTotals['cantidad'], 3, ',', '.') . ' m³',
      concreto_ui_csv_usd($monthlyTotals['despacho']),
      concreto_ui_csv_usd($monthlyTotals['abonos'])
    ), ';');
    fclose($output);
    exit;
  }
  if ($reportType === 'addon_month_totals') {
    fputcsv($output, array(
      'Año', 'Mes', 'Adicional', 'Registros de adicional', 'Sin monto calculable',
      'Monto despachado ($)', 'Abonos ($)'
    ), ';');
    foreach ($addonMonthlyTotals as $periodTotals) {
      $periodSummary = array('registros' => 0, 'sin_monto' => 0, 'despacho' => 0.0, 'abonos' => 0.0);
      foreach ($periodTotals as $row) {
        fputcsv($output, array(
          $row['anio'], concreto_ui_mes($row['mes']), $row['nombre'], $row['registros'], $row['sin_monto'],
          concreto_ui_csv_usd($row['despacho']), concreto_ui_csv_usd($row['abonos'])
        ), ';');
        $periodSummary['registros'] += $row['registros'];
        $periodSummary['sin_monto'] += $row['sin_monto'];
        $periodSummary['despacho'] += $row['despacho'];
        $periodSummary['abonos'] += $row['abonos'];
      }
      fputcsv($output, array(
        '', 'Subtotal del mes', '', $periodSummary['registros'], $periodSummary['sin_monto'],
        concreto_ui_csv_usd($periodSummary['despacho']),
        concreto_ui_csv_usd($periodSummary['abonos'])
      ), ';');
    }
    fputcsv($output, array(
      '', 'TOTAL GENERAL', '', $addonMonthlySummary['registros'], $addonMonthlySummary['sin_monto'],
      concreto_ui_csv_usd($addonMonthlySummary['despacho']),
      concreto_ui_csv_usd($addonMonthlySummary['abonos'])
    ), ';');
    fclose($output);
    exit;
  }
  if ($reportType === 'cement_cost') {
    $headers = array('Año', 'Mes', 'Cemento base', 'Movimientos', 'Metros cúbicos', 'P.U venta referencia', 'Venta referencia', 'Despacho macro');
    foreach ($costComponentNames as $componentName) {
      $headers[] = $componentName . ' P.U por m³';
      $headers[] = $componentName . ' total';
    }
    $headers[] = 'Costo total';
    $headers[] = 'Diferencia venta referencia menos componentes';
    $headers[] = 'Referencia';
    fputcsv($output, $headers, ';');
    foreach ($costAllocationRows as $row) {
      $unitPrice = $row['cantidad'] > 0 && $row['_has_sales_reference']
        ? $row['venta_referencia'] / $row['cantidad']
        : null;
      $csvRow = array(
        $row['anio'], concreto_ui_mes($row['mes']), $row['cemento'], $row['movimientos'],
        $row['cantidad'], $unitPrice, $row['_has_sales_reference'] ? $row['venta_referencia'] : null,
        $row['despacho']
      );
      foreach ($costComponentNames as $componentName) {
        $component = $row['componentes'][$componentName];
        $csvRow[] = $component === null ? null : $component['precio_unitario'];
        $csvRow[] = $component === null ? null : $component['monto'];
      }
      $csvRow[] = $row['_has_cost_reference'] ? $row['_cost_total'] : null;
      $csvRow[] = $row['_difference'];
      $csvRow[] = $row['_has_cost_reference'] && $row['_has_sales_reference'] ? 'Disponible' : 'Sin referencia';
      fputcsv($output, $csvRow, ';');
    }
    fclose($output);
    exit;
  }
  if ($reportType === 'discount_explicit') {
    fputcsv($output, array(
      'Fila Excel', 'Fecha', 'Mes', 'Año', 'Cliente', 'Concepto',
      'Tipo de abono', 'Descuento explícito ($)', 'Estado', 'Observación'
    ), ';');
    foreach ($displayRows as $row) {
      $discountAmount = $row['_is_explicit_discount'] && $row['monto_despacho'] !== null
        ? concreto_ui_dinero_con_moneda(abs(concreto_ui_numero($row['monto_despacho'])))
        : '';
      fputcsv($output, array(
        $row['fila_origen'], $row['fecha'], $row['mes_nombre'], $row['anio'],
        $row['cliente'], $row['concepto'], $row['tipo_abono'], $discountAmount,
        $row['clasificacion'], $row['observacion']
      ), ';');
    }
    fclose($output);
    exit;
  }
  if (in_array($reportType, array('cement_month', 'cement_general'), true)) {
    fputcsv($output, array(
      'Fila Excel', 'Fecha', 'Mes', 'Año', 'Cliente', 'Boleta', 'Banco',
      'Concepto', 'Tipo de concreto', 'Cantidad (m³)', 'P.U registrado ($/m³)',
      'P.U referencia ($/m³)', 'Monto esperado ($)', 'Monto despacho ($)',
      'Tipo de abono', 'Monto abono ($)', 'Descuento explícito ($)',
      'Descuento por diferencia ($)', 'Sobreprecio ($)', 'Estado', 'Observación'
    ), ';');
    $formatAmount = function ($value) {
      return $value === null ? '' : concreto_ui_csv_usd($value);
    };
    foreach ($displayRows as $row) {
      $explicit = $row['_is_explicit_discount'] && $row['monto_despacho'] !== null
        ? concreto_ui_csv_usd(abs(concreto_ui_numero($row['monto_despacho'])))
        : concreto_ui_csv_usd(0);
      $quantity = $row['cantidad'] === null
        ? ''
        : number_format(concreto_ui_numero($row['cantidad']), 3, ',', '.') . ' m³';
      fputcsv($output, array(
        $row['fila_origen'], $row['fecha'], $row['mes_nombre'], $row['anio'],
        $row['cliente'], $row['boleta'], $row['banco'], $row['concepto'],
        $row['tipo_concreto'], $quantity, $formatAmount($row['precio_unitario']),
        $formatAmount($row['_reference_price']), $formatAmount($row['_expected_amount']),
        $formatAmount($row['monto_despacho']), $row['tipo_abono'],
        $formatAmount($row['monto_abono']), $explicit,
        concreto_ui_csv_usd($row['_unit_discount']),
        concreto_ui_csv_usd($row['_above_reference']),
        $row['clasificacion'], $row['observacion']
      ), ';');
    }
    fclose($output);
    exit;
  }
  if ($reportType === 'fx_payments') {
    require_once __DIR__ . '/../bd/tasa_historica.php';
    $ratesByPaymentDate = array();
    $paymentDates = array();
    foreach ($displayRows as $row) {
      if ($row['_is_usd'] && $row['_fx_amount'] > 0 &&
          is_string($row['fecha']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['fecha'])) {
        $paymentDates[$row['fecha']] = $row['fecha'];
      }
    }

    foreach ($paymentDates as $paymentDate) {
      $lookupDate = new DateTimeImmutable($paymentDate);
      for ($daysBack = 0; $daysBack <= 7; $daysBack++) {
        $date = $lookupDate->modify('-' . $daysBack . ' days')->format('Y-m-d');
        $rateResult = consultar_tasa_bcv_historica($date);
        if ($rateResult['ok']) {
          $ratesByPaymentDate[$paymentDate] = array(
            'fecha' => $date,
            'tasa' => (float) $rateResult['tasa']
          );
          break;
        }
      }
    }

    fputcsv($output, array(
      'Tipo de registro', 'Fecha', 'Cliente', 'Boleta', 'Tipo de abono', 'Divisa', 'Importe USD ($)',
      'Origen del importe', 'Tasa BCV (Bs/USD)', 'Fecha tasa BCV',
      'Equivalente (Bs.)', 'Banco', 'Referencia', 'Fila Excel', 'Pagos convertidos'
    ), ';');
    $convertedUsdTotal = 0.0;
    $convertedBsTotal = 0.0;
    $convertedPaymentCount = 0;
    foreach ($displayRows as $row) {
      $hasPositiveAmount = $row['_fx_amount'] > 0;
      $rateResult = $ratesByPaymentDate[$row['fecha']] ?? null;
      $isConvertible = $row['_is_usd'] && $hasPositiveAmount && $rateResult !== null;
      $amountSource = $row['_is_zelle'] &&
        $row['monto_despacho'] !== null && (float) $row['monto_despacho'] > 0
          ? 'Despacho de fila Zelle'
          : ($row['_zelle_linked'] ? 'Abono asociado por cliente y fecha' : 'Monto de abono');
      $equivalent = $isConvertible ? $row['_fx_amount'] * $rateResult['tasa'] : null;
      $bank = trim((string) $row['banco']) !== ''
        ? $row['banco']
        : ($row['_zelle_linked'] ? 'Zelle (asociado por cliente y fecha)' : '');
      if ($isConvertible) {
        $convertedUsdTotal += $row['_fx_amount'];
        $convertedBsTotal += $equivalent;
        $convertedPaymentCount++;
      }

      fputcsv($output, array(
        'Pago', $row['fecha'], $row['cliente'], $row['boleta'],
        trim((string) $row['tipo_abono']) !== ''
          ? $row['tipo_abono']
          : ($row['_is_zelle'] ? 'Zelle' : ''),
        $row['divisa'] ?: ($row['_is_zelle'] ? 'USD (Zelle)' : ''),
        $hasPositiveAmount ? concreto_ui_csv_usd($row['_fx_amount']) : null,
        $hasPositiveAmount ? $amountSource : 'Sin monto positivo',
        $isConvertible ? 'Bs. ' . concreto_ui_csv_decimal($rateResult['tasa'], 4) . ' / USD' : 'Sin tasa',
        $isConvertible ? $rateResult['fecha'] : '',
        $isConvertible ? concreto_ui_csv_bolivares($equivalent) : 'Sin conversión',
        $bank, $row['referencia'], $row['fila_origen'], ''
      ), ';');
    }
    $weightedRate = $convertedUsdTotal > 0 ? $convertedBsTotal / $convertedUsdTotal : null;
    fputcsv($output, array(
      'RESUMEN', '', '', '', '', '', concreto_ui_csv_usd($convertedUsdTotal),
      'Tasa ponderada = SUMA(monto USD x tasa BCV aplicada) / SUMA(monto USD)',
      $weightedRate === null ? 'Sin conversiones' : 'Bs. ' . concreto_ui_csv_decimal($weightedRate, 4) . ' / USD',
      '', concreto_ui_csv_bolivares($convertedBsTotal), '', '', '', $convertedPaymentCount
    ), ';');
    fclose($output);
    exit;
  }
  fputcsv($output, array('Fila Excel', 'Fecha', 'Mes', 'Año', 'Cliente', 'Concepto', 'Tipo', 'Cantidad', 'P.U registrado', 'P.U referencia', 'Monto esperado', 'Monto despacho', 'Abono', 'Monto abono', 'Descuento explícito', 'Descuento por diferencia', 'Sobreprecio', 'Precio de referencia', 'Cruce / incobrable', 'Observación'), ';');
  foreach ($displayRows as $row) {
    $explicit = $row['_is_explicit_discount'] ? abs(concreto_ui_numero($row['monto_despacho'])) : 0;
    fputcsv($output, array(
      $row['fila_origen'], $row['fecha'], $row['mes_nombre'], $row['anio'], $row['cliente'],
      $row['concepto'], $row['tipo_concreto'], $row['cantidad'], $row['precio_unitario'],
      $row['_reference_price'], $row['_expected_amount'], $row['monto_despacho'],
      $row['tipo_abono'], $row['monto_abono'], $explicit, $row['_unit_discount'], $row['_above_reference'],
      $row['_unpriced'] ? 'Sin referencia' : 'Disponible',
      $row['clasificacion'], $row['observacion']
    ), ';');
  }
  fclose($output);
  exit;
}

$queryFilters = array(
  'lote' => $selectedImport,
  'informe' => $reportType,
  'estado' => $statusFilter,
  'anio' => $yearFilter,
  'mes' => $monthFilter,
  'desde' => $startDateFilter,
  'hasta' => $endDateFilter,
  'cemento' => $cementFilter,
  'adicional' => $addonFilter,
  'banco' => $bankFilter,
  'abono' => $paymentFilter
);
if ($reportType === 'fx_payments') {
  $queryFilters['tipo_pago'] = $fxPaymentFilter;
}
$exportUrl = '?' . http_build_query($queryFilters + array('exportar' => 'csv'));
$excelUrl = '?' . http_build_query($queryFilters + array('exportar' => 'xlsx'));
$pdfUrl = '?' . http_build_query($queryFilters + array('exportar' => 'pdf'));
$excelCompareUrl = '?' . http_build_query(array(
  'lote' => $selectedImport,
  'informe' => 'all_movements',
  'estado' => 'normal',
  'abono' => 'sin_abono'
));
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Informes de concreto | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <script src="../plugins/jQuery/jquery.min.js"></script>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo concreto_ui_escape($acmPortalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Informes de concreto</strong><small>Asfaltos-Concretos Manto 2016, C.A.</small></span>
    </a>
    <nav aria-label="Navegación del módulo ACM">
      <a href="<?php echo concreto_ui_escape($acmPortalUrl); ?>"><i class="fas fa-th-large"></i> Portal ACM</a>
      <a href="<?php echo concreto_ui_escape($inicioUrl); ?>"><i class="fas fa-arrow-left"></i> Grupo 4</a>
      <a href="<?php echo concreto_ui_escape($logoutUrl); ?>">Cerrar sesión</a>
    </nav>
  </div>
</header>

<main class="container concrete-page">
  <div class="concrete-heading">
    <div>
      <p class="concrete-eyebrow">Control y análisis</p>
      <h1>Informes de concreto</h1>
      <p><?php echo $esAdministrador
        ? 'Importa movimientos y precios de referencia; compara despachos, ventas y costos por período.'
        : 'Consulta los movimientos y el análisis de precios/costos del período seleccionado.'; ?></p>
    </div>
  </div>

  <?php if ($mensaje !== ''): ?>
    <div class="alert alert-<?php echo concreto_ui_escape($tipoMensaje); ?>" role="alert"><?php echo concreto_ui_escape($mensaje); ?></div>
  <?php endif; ?>
  <?php if ($errorConsulta !== ''): ?>
    <div class="alert alert-danger" role="alert"><?php echo concreto_ui_escape($errorConsulta); ?></div>
  <?php endif; ?>

  <?php if ($esAdministrador): ?>
  <section class="concrete-panel" aria-labelledby="import-title">
    <div class="concrete-panel-heading">
      <div>
        <p class="concrete-eyebrow">Cargar versión</p>
        <h2 id="import-title">Importar libros de Excel</h2>
      </div>
      <span class="concrete-badge">Las cargas anteriores se conservan</span>
    </div>
    <p class="concrete-help">Selecciona la macro con la hoja <strong>MACRO</strong> y el libro de precios unitarios. Se leen las celdas; las macros de Excel no se ejecutan.</p>
    <form method="post" enctype="multipart/form-data" class="concrete-upload-form">
      <input type="hidden" name="csrf" value="<?php echo concreto_ui_escape($_SESSION['concreto_csrf']); ?>">
      <label>
        <span>Macro de movimientos (.xlsm o .xlsx)</span>
        <input type="file" name="archivo_movimientos" accept=".xlsm,.xlsx" required>
      </label>
      <label>
        <span>Precios unitarios (.xlsx o .xlsm)</span>
        <input type="file" name="archivo_precios" accept=".xlsx,.xlsm" required>
      </label>
      <button class="btn concrete-button" type="submit" name="importar_concreto" value="1">
        <i class="fas fa-file-import" aria-hidden="true"></i> Importar como nueva versión
      </button>
    </form>
  </section>
  <?php endif; ?>

  <?php if (count($importaciones) > 0 && $errorConsulta === ''): ?>
    <section class="concrete-panel" aria-labelledby="filter-title">
      <div class="concrete-panel-heading">
        <div>
          <p class="concrete-eyebrow">Exploración</p>
          <h2 id="filter-title">Filtros e informe</h2>
        </div>
        <div class="concrete-heading-actions">
          <a class="btn concrete-compare" href="<?php echo concreto_ui_escape($excelCompareUrl); ?>">
            <i class="fas fa-table" aria-hidden="true"></i> Comparar con subtotal de Excel
          </a>
          <a class="btn concrete-export" href="<?php echo concreto_ui_escape($exportUrl); ?>">
            <i class="fas fa-file-csv" aria-hidden="true"></i> Descargar CSV
          </a>
          <?php if ($reportType === 'cement_total'): ?>
            <a class="btn concrete-export" href="<?php echo concreto_ui_escape($excelUrl); ?>">
              <i class="fas fa-file-excel" aria-hidden="true"></i> Descargar Excel
            </a>
            <a class="btn concrete-export" href="<?php echo concreto_ui_escape($pdfUrl); ?>">
              <i class="fas fa-file-pdf" aria-hidden="true"></i> Descargar PDF
            </a>
          <?php endif; ?>
        </div>
      </div>
      <form method="get" class="concrete-filter-grid">
        <?php if ($dateFilterError !== ''): ?>
          <div class="alert alert-warning" role="alert"><?php echo concreto_ui_escape($dateFilterError); ?></div>
        <?php endif; ?>
        <?php if ($reportType === 'all_movements'): ?>
          <div class="alert alert-info" role="status">Para cotejar el subtotal de Excel, usa Estado: Normal, Abono: Sin abono y deja las fechas, mes, año y tipo de cemento en Todos.</div>
        <?php endif; ?>
        <?php if ($paymentFilter === 'sin_abono'): ?>
          <div class="alert alert-info" role="status">Los montos de abono de las filas con el campo “Abono” vacío se conservan en el detalle, pero no se suman en el resumen de Abonos.</div>
        <?php endif; ?>
        <div class="concrete-filter-primary">
          <label>Versión importada
            <select name="lote">
              <?php foreach ($importaciones as $batch): ?>
                <option value="<?php echo (int) $batch['id']; ?>" <?php echo (string) $batch['id'] === $selectedImport ? 'selected' : ''; ?>>
                  #<?php echo (int) $batch['id']; ?> · <?php echo concreto_ui_escape($batch['archivo_movimientos']); ?> · <?php echo concreto_ui_escape($batch['fecha_carga']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Informe
            <select name="informe">
              <?php foreach ($reportTypes as $key => $label): ?>
                <option value="<?php echo concreto_ui_escape($key); ?>" <?php echo $reportType === $key ? 'selected' : ''; ?>><?php echo concreto_ui_escape($label); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Clasificación
            <select name="estado">
              <option value="normal" <?php echo $statusFilter === 'normal' ? 'selected' : ''; ?>>Normal (excluye cruces e incobrables)</option>
              <option value="todos" <?php echo $statusFilter === 'todos' ? 'selected' : ''; ?>>Todos</option>
              <option value="cruce" <?php echo $statusFilter === 'cruce' ? 'selected' : ''; ?>>Cruce</option>
              <option value="incobrable" <?php echo $statusFilter === 'incobrable' ? 'selected' : ''; ?>>Cuenta incobrable</option>
            </select>
          </label>
          <label>Fecha desde
            <input type="date" name="desde" value="<?php echo concreto_ui_escape($startDateFilter); ?>">
          </label>
          <label>Fecha hasta
            <input type="date" name="hasta" value="<?php echo concreto_ui_escape($endDateFilter); ?>">
          </label>
          <?php if ($reportType === 'all_movements'): ?>
            <label>Tipo de abono en la macro
              <select name="abono">
                <option value="todos" <?php echo $paymentFilter === 'todos' ? 'selected' : ''; ?>>Todos</option>
                <option value="sin_abono" <?php echo $paymentFilter === 'sin_abono' ? 'selected' : ''; ?>>En blanco</option>
                <option value="con_abono" <?php echo $paymentFilter === 'con_abono' ? 'selected' : ''; ?>>Con tipo de abono</option>
              </select>
            </label>
          <?php endif; ?>
          <?php if ($reportType === 'fx_payments'): ?>
            <label>Tipo de pago
              <select name="tipo_pago">
                <option value="todos" <?php echo $fxPaymentFilter === 'todos' ? 'selected' : ''; ?>>Divisas y Zelle</option>
                <option value="divisas" <?php echo $fxPaymentFilter === 'divisas' ? 'selected' : ''; ?>>Solo divisas</option>
                <option value="zelle" <?php echo $fxPaymentFilter === 'zelle' ? 'selected' : ''; ?>>Solo Zelle</option>
              </select>
            </label>
          <?php endif; ?>
        </div>
        <details class="concrete-more-filters" <?php echo ($monthFilter > 0 || $yearFilter > 0 || $cementFilter !== '' || $addonFilter !== '' || $bankFilter !== '') ? 'open' : ''; ?>>
          <summary>Más filtros <span>Mes, año, banco y producto</span></summary>
          <div class="concrete-more-filters-grid">
            <label>Año
              <select name="anio">
                <option value="0">Todos</option>
                <?php foreach ($years as $year): ?>
                  <option value="<?php echo (int) $year; ?>" <?php echo $yearFilter === (int) $year ? 'selected' : ''; ?>><?php echo (int) $year; ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Mes
              <select name="mes">
                <option value="0">Todos</option>
                <?php foreach ($months as $number => $name): ?>
                  <option value="<?php echo (int) $number; ?>" <?php echo $monthFilter === (int) $number ? 'selected' : ''; ?>><?php echo concreto_ui_escape($name); ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Banco
              <select name="banco">
                <option value="" <?php echo $bankFilter === '' ? 'selected' : ''; ?>>Todos</option>
                <?php foreach ($banks as $normalizedBank => $bankName): ?>
                  <option value="<?php echo concreto_ui_escape($normalizedBank); ?>" <?php echo $bankFilter === $normalizedBank ? 'selected' : ''; ?>>
                    <?php echo concreto_ui_escape($bankName); ?>
                  </option>
                <?php endforeach; ?>
                <?php if ($hasMovementsWithoutBank): ?>
                  <option value="__sin_banco__" <?php echo $bankFilter === '__sin_banco__' ? 'selected' : ''; ?>>Sin banco registrado</option>
                <?php endif; ?>
              </select>
            </label>
            <?php if ($isCementReport): ?>
              <label>Tipo de cemento
                <select name="cemento">
                  <option value="">Todos</option>
                  <?php foreach ($cementTypes as $normalized => $name): ?>
                    <option value="<?php echo concreto_ui_escape($normalized); ?>" <?php echo $cementFilter === $normalized ? 'selected' : ''; ?>><?php echo concreto_ui_escape($name); ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
            <?php endif; ?>
            <?php if ($isAddonReport): ?>
              <label>Adicional
                <select name="adicional">
                  <option value="">Todos</option>
                  <?php foreach ($addons as $code => $name): ?>
                    <option value="<?php echo concreto_ui_escape($code); ?>" <?php echo $addonFilter === $code ? 'selected' : ''; ?>><?php echo concreto_ui_escape($name); ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
            <?php endif; ?>
          </div>
          <p>Mes y año se combinan con el rango de fechas; cuando se usan juntos, deben coincidir todos los filtros.</p>
        </details>
        <div class="concrete-filter-actions">
          <button class="btn concrete-button" type="submit"><i class="fas fa-filter" aria-hidden="true"></i> Aplicar filtros</button>
          <a class="btn concrete-reset" href="?lote=<?php echo rawurlencode($selectedImport); ?>">Limpiar</a>
        </div>
      </form>
    </section>

    <?php if ($reportType === 'cement_month_totals'): ?>
      <section class="concrete-summary-grid" aria-label="Totales mensuales de concreto">
        <article><span>Movimientos de concreto</span><strong><?php echo (int) $cementMonthlySummary['movimientos']; ?></strong></article>
        <article><span>Volumen total (m³)</span><strong><?php echo concreto_ui_escape(number_format($cementMonthlySummary['cantidad'], 3, ',', '.')); ?></strong></article>
        <article><span>Monto despachado ($)</span><strong><?php echo concreto_ui_dinero_con_moneda($cementMonthlySummary['despacho']); ?></strong></article>
        <article><span>Abonos ($)</span><strong><?php echo concreto_ui_dinero_con_moneda($cementMonthlySummary['abonos']); ?></strong></article>
      </section>
    <?php elseif ($reportType === 'addon_month_totals'): ?>
      <section class="concrete-summary-grid" aria-label="Totales mensuales de adicionales">
        <article><span>Registros de adicional</span><strong><?php echo (int) $addonMonthlySummary['registros']; ?></strong></article>
        <article><span>Sin monto calculable</span><strong><?php echo (int) $addonMonthlySummary['sin_monto']; ?></strong></article>
        <article><span>Monto despachado ($)</span><strong><?php echo concreto_ui_dinero_con_moneda($addonMonthlySummary['despacho']); ?></strong></article>
        <article><span>Abonos ($)</span><strong><?php echo concreto_ui_dinero_con_moneda($addonMonthlySummary['abonos']); ?></strong></article>
      </section>
    <?php elseif ($reportType === 'cement_total'): ?>
      <section class="concrete-summary-grid" aria-label="Resumen del total calculado">
        <article><span><?php echo $totalReportSummary['complete'] ? 'Total real calculado ($)' : 'Total real parcial ($)'; ?></span><strong><?php echo count($costComponentNames) === 0 ? 'Sin referencia' : concreto_ui_dinero_con_moneda($totalReportSummary['real']); ?></strong></article>
        <article><span>Descuentos aplicados ($)</span><strong><?php echo concreto_ui_dinero_con_moneda($totalReportSummary['discount']); ?></strong></article>
      </section>
      <?php if (count($costComponentNames) === 0): ?>
        <div class="alert alert-warning" role="alert">
          Esta versión no tiene cargado el desglose de costos del libro de precios. Vuelve a importar ambos archivos para calcular el total.
        </div>
      <?php elseif (!$totalReportSummary['complete']): ?>
        <div class="alert alert-warning" role="alert">
          El total real es parcial: hay meses o tipos de cemento sin tarifas de costos completas. Esos importes aparecen como “Sin referencia” y no se estiman.
        </div>
      <?php endif; ?>
    <?php elseif ($reportType === 'cement_cost'): ?>
      <section class="concrete-summary-grid" aria-label="Resumen de costos por cemento">
        <article><span>M³ con precios y costos disponibles</span><strong><?php echo concreto_ui_escape(number_format($costSummary['priced_quantity'], 2, ',', '.')); ?></strong></article>
        <article><span>M³ sin referencia de precio/costo</span><strong><?php echo concreto_ui_escape(number_format($costSummary['unpriced_quantity'], 2, ',', '.')); ?></strong></article>
        <article><span>M³ totales del informe</span><strong><?php echo concreto_ui_escape(number_format($costSummary['quantity'], 2, ',', '.')); ?></strong></article>
        <article><span>Despachos macro ($)</span><strong><?php echo concreto_ui_dinero($summary['dispatch']); ?></strong></article>
        <article><span>Venta de referencia disponible ($)</span><strong><?php echo concreto_ui_dinero($costSummary['revenue']); ?></strong></article>
        <article><span>Total de componentes calculados ($)</span><strong><?php echo concreto_ui_dinero($costSummary['cost']); ?></strong></article>
        <article><span>Diferencia venta ref. − componentes ($)</span><strong><?php echo concreto_ui_dinero($costSummary['difference']); ?></strong></article>
        <article><span>Tipos/mes sin referencia completa</span><strong><?php echo (int) $costSummary['unpriced']; ?></strong></article>
      </section>
      <?php if (count($costComponentNames) === 0): ?>
        <div class="alert alert-warning" role="alert">
          Esta versión no tiene cargado el desglose de costos del libro de precios. Vuelve a importar ambos archivos para calcularlo.
        </div>
      <?php endif; ?>
    <?php elseif ($reportType === 'fx_payments'): ?>
      <section class="concrete-summary-grid" aria-label="Resumen de pagos en divisas y Zelle">
        <article><span>Pagos encontrados</span><strong><?php echo count($displayRows); ?></strong></article>
        <article><span>USD incluidos en la ponderación</span><strong id="fx-total-usd">Consultando tasas…</strong></article>
        <article><span>Equivalente BCV (Bs.)</span><strong id="fx-total-bs">Consultando tasas…</strong></article>
        <article><span>Tasa BCV ponderada (Bs/USD)</span><strong id="fx-weighted-rate">Consultando tasas…</strong></article>
      </section>
      <p class="concrete-help">La tasa ponderada es el total convertido a bolívares dividido entre el total de USD convertidos. Solo participan filas con monto USD y tasa BCV disponibles. Para Zelle se usa el despacho positivo de la fila marcada; si no, se usa el monto del abono. Para otras divisas USD se usa el monto del abono.</p>
    <?php elseif ($reportType === 'credit_movements'): ?>
      <section class="concrete-summary-grid" aria-label="Resumen de abonos identificados">
        <article><span>Filas identificadas</span><strong><?php echo (int) $creditSummary['rows']; ?></strong></article>
        <article><span>Filas con monto de abono</span><strong><?php echo (int) $creditSummary['rows_with_amount']; ?></strong></article>
        <article><span>Montos registrados como abono ($)</span><strong><?php echo concreto_ui_dinero_con_moneda($creditSummary['abonos']); ?></strong></article>
        <article><span>Despachos en esas filas ($)</span><strong><?php echo concreto_ui_dinero_con_moneda($creditSummary['dispatch']); ?></strong></article>
      </section>
      <p class="concrete-help">Los montos de abono y despacho se presentan por separado; no se suman entre sí.</p>
    <?php else: ?>
      <section class="concrete-summary-grid" aria-label="Resumen del filtro">
        <article><span>Movimientos</span><strong><?php echo (int) $summary['count']; ?></strong></article>
        <article><span>Despachos ($)</span><strong><?php echo concreto_ui_dinero($summary['dispatch']); ?></strong></article>
        <article><span>Abonos ($)</span><strong><?php echo concreto_ui_dinero($summary['paid']); ?></strong></article>
        <?php if ($reportType === 'all_movements' || $reportType === 'cement_month' || $reportType === 'cement_general'): ?>
          <article><span>Despachos + abonos ($)</span><strong><?php echo concreto_ui_dinero($summary['combined']); ?></strong></article>
        <?php endif; ?>
        <article><span>Descuento explícito ($)</span><strong><?php echo concreto_ui_dinero($summary['explicit']); ?></strong></article>
        <article><span>Descuento por diferencia ($)</span><strong><?php echo concreto_ui_dinero($summary['unit_discount']); ?></strong></article>
        <article><span>Sobre precio referencia ($)</span><strong><?php echo concreto_ui_dinero($summary['above']); ?></strong></article>
        <article><span>Sin referencia</span><strong><?php echo (int) $summary['unpriced']; ?></strong></article>
      </section>
    <?php endif; ?>

    <section class="concrete-panel concrete-results" aria-labelledby="results-title">
      <div class="concrete-panel-heading">
        <div>
          <p class="concrete-eyebrow">Resultado</p>
          <h2 id="results-title"><?php echo concreto_ui_escape($reportTypes[$reportType]); ?></h2>
        </div>
        <span class="concrete-result-count"><?php echo $reportType === 'cement_month_totals'
          ? count($cementMonthlyTotals) . ' meses'
          : ($reportType === 'addon_month_totals'
            ? array_sum(array_map('count', $addonMonthlyTotals)) . ' grupos mes/adicional'
          : ($reportType === 'cement_total'
            ? count($totalReportRows) . ' filas'
            : ($reportType === 'cement_cost' ? count($costAllocationRows) : count($displayRows)) . ' filas')); ?></span>
      </div>
      <div class="table-responsive">
        <table class="table concrete-table">
          <?php if ($reportType === 'cement_month_totals'): ?>
            <thead>
              <tr><th>Año</th><th>Mes</th><th>Movimientos de concreto</th><th>Cantidad (m³)</th><th>Monto despachado ($)</th><th>Abonos ($)</th></tr>
            </thead>
            <tbody>
              <?php if (count($cementMonthlyTotals) === 0): ?>
                <tr><td colspan="6" class="concrete-empty">No hay movimientos de concreto que coincidan con los filtros.</td></tr>
              <?php else: ?>
                <?php foreach ($cementMonthlyTotals as $row): ?>
                  <tr>
                    <td><?php echo (int) $row['anio']; ?></td>
                    <td><?php echo concreto_ui_escape(concreto_ui_mes($row['mes'])); ?></td>
                    <td><?php echo (int) $row['movimientos']; ?></td>
                    <td><?php echo concreto_ui_escape(number_format($row['cantidad'], 3, ',', '.')); ?></td>
                    <td><?php echo concreto_ui_dinero_con_moneda($row['despacho']); ?></td>
                    <td><?php echo concreto_ui_dinero_con_moneda($row['abonos']); ?></td>
                  </tr>
                <?php endforeach; ?>
                <tr class="font-weight-bold">
                  <td></td><td>TOTAL</td>
                  <td><?php echo (int) $cementMonthlySummary['movimientos']; ?></td>
                  <td><?php echo concreto_ui_escape(number_format($cementMonthlySummary['cantidad'], 3, ',', '.')); ?></td>
                  <td><?php echo concreto_ui_dinero_con_moneda($cementMonthlySummary['despacho']); ?></td>
                  <td><?php echo concreto_ui_dinero_con_moneda($cementMonthlySummary['abonos']); ?></td>
                </tr>
              <?php endif; ?>
            </tbody>
          <?php elseif ($reportType === 'addon_month_totals'): ?>
            <thead>
              <tr><th>Año</th><th>Mes</th><th>Adicional</th><th>Registros</th><th>Sin monto calculable</th><th>Monto despachado ($)</th><th>Abonos ($)</th></tr>
            </thead>
            <tbody>
              <?php if (count($addonMonthlyTotals) === 0): ?>
                <tr><td colspan="7" class="concrete-empty">No hay adicionales que coincidan con los filtros.</td></tr>
              <?php else: ?>
                <?php foreach ($addonMonthlyTotals as $periodTotals): ?>
                  <?php $periodSummary = array('anio' => 0, 'mes' => 0, 'registros' => 0, 'sin_monto' => 0, 'despacho' => 0.0, 'abonos' => 0.0); ?>
                  <?php foreach ($periodTotals as $row): ?>
                    <?php
                      $periodSummary['anio'] = $row['anio'];
                      $periodSummary['mes'] = $row['mes'];
                      $periodSummary['registros'] += $row['registros'];
                      $periodSummary['sin_monto'] += $row['sin_monto'];
                      $periodSummary['despacho'] += $row['despacho'];
                      $periodSummary['abonos'] += $row['abonos'];
                    ?>
                    <tr>
                      <td><?php echo (int) $row['anio']; ?></td>
                      <td><?php echo concreto_ui_escape(concreto_ui_mes($row['mes'])); ?></td>
                      <td><?php echo concreto_ui_escape($row['nombre']); ?></td>
                      <td><?php echo (int) $row['registros']; ?></td>
                      <td><?php echo (int) $row['sin_monto']; ?></td>
                      <td><?php echo concreto_ui_dinero_con_moneda($row['despacho']); ?></td>
                      <td><?php echo concreto_ui_dinero_con_moneda($row['abonos']); ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <tr class="font-weight-bold">
                    <td><?php echo (int) $periodSummary['anio']; ?></td>
                    <td>Subtotal de <?php echo concreto_ui_escape(concreto_ui_mes($periodSummary['mes'])); ?></td>
                    <td></td>
                    <td><?php echo (int) $periodSummary['registros']; ?></td>
                    <td><?php echo (int) $periodSummary['sin_monto']; ?></td>
                    <td><?php echo concreto_ui_dinero_con_moneda($periodSummary['despacho']); ?></td>
                    <td><?php echo concreto_ui_dinero_con_moneda($periodSummary['abonos']); ?></td>
                  </tr>
                <?php endforeach; ?>
                <tr class="font-weight-bold">
                  <td></td><td>TOTAL GENERAL</td><td></td>
                  <td><?php echo (int) $addonMonthlySummary['registros']; ?></td>
                  <td><?php echo (int) $addonMonthlySummary['sin_monto']; ?></td>
                  <td><?php echo concreto_ui_dinero_con_moneda($addonMonthlySummary['despacho']); ?></td>
                  <td><?php echo concreto_ui_dinero_con_moneda($addonMonthlySummary['abonos']); ?></td>
                </tr>
              <?php endif; ?>
            </tbody>
          <?php elseif ($reportType === 'cement_total'): ?>
            <thead>
              <tr><th>Fila</th><th>Concepto</th>
                <?php foreach ($totalReportMonths as $periodData): ?>
                  <th><?php echo concreto_ui_escape(concreto_ui_mes($periodData['mes']) . ' ' . $periodData['anio']); ?></th>
                <?php endforeach; ?>
                <th>Total</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($totalReportRows) === 0): ?>
                <tr><td colspan="<?php echo 3 + count($totalReportMonths); ?>" class="concrete-empty">No hay movimientos que coincidan con los filtros.</td></tr>
              <?php else: ?>
                <?php foreach ($totalReportRows as $line => $row): ?>
                  <?php $isTotalLine = in_array($line, array(8, 19, 26, 31), true); ?>
                  <tr<?php echo $isTotalLine ? ' class="font-weight-bold"' : ''; ?>>
                    <td><?php echo $line === 0 ? '' : (int) $line; ?></td><td><?php echo concreto_ui_escape($row['label']); ?></td>
                    <?php foreach ($totalReportMonths as $period => $periodData): ?>
                      <?php $monthAmount = $row['values'][$period] ?? null; ?>
                      <td><?php echo $monthAmount === null
                        ? 'Sin referencia'
                        : ($line === 0
                          ? number_format($monthAmount, 2, ',', '.') . ' m³' .
                            (!empty($row['partial_periods'][$period]) ? '*' : '')
                          : (!empty($row['partial_periods'][$period])
                            ? 'Parcial: ' . concreto_ui_dinero_con_moneda($monthAmount)
                            : concreto_ui_dinero_con_moneda($monthAmount))); ?></td>
                    <?php endforeach; ?>
                    <td><?php echo $line === 0
                        ? number_format($row['total'], 2, ',', '.') . ' m³' . (!empty($row['incomplete']) ? '*' : '')
                        : (!empty($row['incomplete'])
                          ? (count($costComponentNames) === 0 ? 'Sin referencia' : 'Parcial: ' . concreto_ui_dinero_con_moneda($row['total']))
                          : concreto_ui_dinero_con_moneda($row['total'])); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          <?php elseif ($reportType === 'credit_movements'): ?>
            <thead>
              <tr>
                <th>Fecha</th><th>Mes</th><th>Año</th><th>Cliente</th><th>Boleta</th>
                <th>Banco</th><th>Concepto</th><th>Tipo de abono</th><th>Identificado por</th>
                <th>Despacho ($)</th><th>Abono ($)</th><th>Por cancelar ($)</th>
                <th>Divisa</th><th>Referencia</th><th>Estado</th><th>Fila Excel</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($displayRows) === 0): ?>
                <tr><td colspan="16" class="concrete-empty">No hay movimientos identificados como abono que coincidan con los filtros.</td></tr>
              <?php else: ?>
                <?php foreach ($displayRows as $row): ?>
                  <tr>
                    <td><?php echo concreto_ui_escape($row['fecha'] ?: '—'); ?></td>
                    <td><?php echo concreto_ui_escape($row['mes_nombre'] ?: ($row['mes'] ? concreto_ui_mes($row['mes']) : '—')); ?></td>
                    <td><?php echo concreto_ui_escape($row['anio'] ?: '—'); ?></td>
                    <td><?php echo concreto_ui_escape($row['cliente']); ?></td>
                    <td><?php echo concreto_ui_escape($row['boleta']); ?></td>
                    <td><?php echo concreto_ui_escape($row['banco']); ?></td>
                    <td><?php echo concreto_ui_escape($row['concepto']); ?></td>
                    <td><?php echo concreto_ui_escape($row['tipo_abono']); ?></td>
                    <td><?php echo concreto_ui_escape($row['_credit_identification']); ?></td>
                    <td><?php echo $row['monto_despacho'] === null ? '—' : concreto_ui_dinero_con_moneda($row['monto_despacho']); ?></td>
                    <td><?php echo $row['monto_abono'] === null ? '—' : concreto_ui_dinero_con_moneda($row['monto_abono']); ?></td>
                    <td><?php echo $row['por_cancelar'] === null ? '—' : concreto_ui_dinero_con_moneda($row['por_cancelar']); ?></td>
                    <td><?php echo concreto_ui_escape($row['divisa']); ?></td>
                    <td><?php echo concreto_ui_escape($row['referencia']); ?></td>
                    <td><span class="concrete-status concrete-status--<?php echo concreto_ui_escape($row['clasificacion']); ?>"><?php echo concreto_ui_escape(ucfirst($row['clasificacion'])); ?></span></td>
                    <td><?php echo (int) $row['fila_origen']; ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          <?php elseif ($reportType === 'fx_payments'): ?>
            <thead>
              <tr><th>Fecha</th><th>Cliente</th><th>Boleta</th><th>Tipo de abono</th><th>Divisa</th><th>Importe USD</th><th>Origen del importe</th><th>Tasa BCV (Bs/USD)</th><th>Equivalente (Bs.)</th><th>Banco</th><th>Referencia</th><th>Fila Excel</th></tr>
            </thead>
            <tbody>
              <?php if (count($displayRows) === 0): ?>
                <tr><td colspan="12" class="concrete-empty">No hay pagos en divisas o Zelle que coincidan con los filtros.</td></tr>
              <?php else: ?>
                <?php foreach ($displayRows as $row): ?>
                  <?php
                    $hasValidDate = is_string($row['fecha']) &&
                      preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['fecha']) === 1;
                    $hasPositiveAmount = $row['_fx_amount'] > 0;
                    $canConvert = $row['_is_usd'] && $hasPositiveAmount && $hasValidDate;
                    $amountSource = $row['_is_zelle'] &&
                      $row['monto_despacho'] !== null && (float) $row['monto_despacho'] > 0
                        ? 'Despacho de fila Zelle'
                        : ($row['_zelle_linked'] ? 'Abono asociado por cliente y fecha' : 'Monto de abono');
                  ?>
                  <tr>
                    <td><?php echo concreto_ui_escape($row['fecha'] ?: '—'); ?></td>
                    <td><?php echo concreto_ui_escape($row['cliente']); ?></td>
                    <td><?php echo concreto_ui_escape($row['boleta']); ?></td>
                    <td><?php echo concreto_ui_escape(
                      trim((string) $row['tipo_abono']) !== ''
                        ? $row['tipo_abono']
                        : ($row['_is_zelle'] ? 'Zelle' : '—')
                    ); ?></td>
                    <td><?php echo concreto_ui_escape($row['divisa'] ?: ($row['_is_zelle'] ? 'USD (Zelle)' : '—')); ?></td>
                    <td><?php echo $hasPositiveAmount ? concreto_ui_dinero($row['_fx_amount']) : '—'; ?></td>
                    <td><?php echo $hasPositiveAmount ? concreto_ui_escape($amountSource) : 'Sin monto positivo'; ?></td>
                    <td<?php echo $canConvert ? ' data-bcv-date="' . concreto_ui_escape($row['fecha']) . '"' : ''; ?>>
                      <?php echo !$row['_is_usd']
                        ? 'Moneda no soportada'
                        : (!$hasPositiveAmount ? 'Sin monto positivo en abono' : ($hasValidDate ? 'Consultando…' : 'Sin fecha')); ?>
                    </td>
                    <td<?php echo $canConvert ? ' data-bcv-date="' . concreto_ui_escape($row['fecha']) . '" data-bcv-amount="' . concreto_ui_escape($row['_fx_amount']) . '"' : ''; ?>>
                      <?php echo !$row['_is_usd']
                        ? '—'
                        : (!$hasPositiveAmount ? 'No calculado' : ($hasValidDate ? 'Consultando…' : 'Sin fecha')); ?>
                    </td>
                    <td><?php echo concreto_ui_escape(
                      trim((string) $row['banco']) !== ''
                        ? $row['banco']
                        : ($row['_zelle_linked'] ? 'Zelle (asociado por cliente y fecha)' : '—')
                    ); ?></td>
                    <td><?php echo concreto_ui_escape($row['referencia']); ?></td>
                    <td><?php echo (int) $row['fila_origen']; ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          <?php elseif ($reportType === 'cement_cost'): ?>
            <thead>
              <tr>
                <th>Año</th><th>Mes</th><th>Cemento base</th><th>Movimientos</th><th>M³</th>
                <th>P.U venta referencia ($/m³)</th><th>Venta referencia ($)</th><th>Despacho macro ($)</th>
                <?php foreach ($costComponentNames as $componentName): ?>
                  <th><?php echo concreto_ui_escape($componentName); ?> ($)</th>
                <?php endforeach; ?>
                <th>Total componentes ($)</th><th>Diferencia ref. − componentes ($)</th><th>Referencia</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($costAllocationRows) === 0): ?>
                <tr><td colspan="<?php echo 11 + count($costComponentNames); ?>" class="concrete-empty">No hay movimientos de cemento que coincidan con los filtros.</td></tr>
              <?php else: ?>
                <?php foreach ($costAllocationRows as $row): ?>
                  <?php $unitSalePrice = $row['cantidad'] > 0 && $row['_has_sales_reference'] ? $row['venta_referencia'] / $row['cantidad'] : null; ?>
                  <tr>
                    <td><?php echo concreto_ui_escape($row['anio'] ?: '—'); ?></td>
                    <td><?php echo concreto_ui_escape(concreto_ui_mes($row['mes'])); ?></td>
                    <td><?php echo concreto_ui_escape($row['cemento']); ?></td>
                    <td><?php echo (int) $row['movimientos']; ?></td>
                    <td><?php echo concreto_ui_escape(number_format($row['cantidad'], 2, ',', '.')); ?></td>
                    <td><?php echo $unitSalePrice === null ? 'Sin referencia' : concreto_ui_dinero($unitSalePrice); ?></td>
                    <td><?php echo $row['_has_sales_reference'] ? concreto_ui_dinero($row['venta_referencia']) : 'Sin referencia'; ?></td>
                    <td><?php echo concreto_ui_dinero($row['despacho']); ?></td>
                    <?php foreach ($costComponentNames as $componentName): ?>
                      <?php $component = $row['componentes'][$componentName]; ?>
                      <td title="<?php echo $component === null ? '' : 'Tarifa: $' . concreto_ui_dinero($component['precio_unitario']) . ' por m³'; ?>">
                        <?php echo $component === null ? 'Sin referencia' : concreto_ui_dinero($component['monto']); ?>
                      </td>
                    <?php endforeach; ?>
                    <td><?php echo $row['_has_cost_reference'] ? concreto_ui_dinero($row['_cost_total']) : 'Sin referencia'; ?></td>
                    <td><?php echo $row['_difference'] === null ? 'Sin referencia' : concreto_ui_dinero($row['_difference']); ?></td>
                    <td><?php echo $row['_has_cost_reference'] && $row['_has_sales_reference'] ? 'Disponible' : 'Sin referencia'; ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          <?php else: ?>
            <thead>
              <tr><th>Fecha</th><th>Mes</th><th>Año</th><th>Cliente</th><th>Concepto</th><th>Tipo de cemento</th><th>Cantidad</th><th>P.U macro ($)</th><th>P.U referencia ($)</th><th>Esperado ($)</th><th>Despacho ($)</th><th>Abono</th><th>Monto abono ($)</th><th>Descuento explícito ($)</th><th>Descuento diferencia ($)</th><th>Sobreprecio ($)</th><th>Referencia</th><th>Estado</th><th>Fila Excel</th></tr>
            </thead>
            <tbody>
              <?php if (count($displayRows) === 0): ?>
                <tr><td colspan="19" class="concrete-empty">No hay movimientos que coincidan con los filtros.</td></tr>
            <?php else: ?>
              <?php foreach ($displayRows as $row): ?>
                <?php $explicitValue = $row['_is_explicit_discount'] ? abs(concreto_ui_numero($row['monto_despacho'])) : 0; ?>
                <tr>
                  <td><?php echo concreto_ui_escape($row['fecha'] ?: '—'); ?></td>
                  <td><?php echo concreto_ui_escape($row['mes_nombre'] ?: ($row['mes'] ? concreto_ui_mes($row['mes']) : '—')); ?></td>
                  <td><?php echo concreto_ui_escape($row['anio'] ?: '—'); ?></td>
                  <td><?php echo concreto_ui_escape($row['cliente']); ?></td>
                  <td><?php echo concreto_ui_escape($row['concepto']); ?></td>
                  <td><?php echo concreto_ui_escape($row['tipo_concreto']); ?></td>
                  <td><?php echo concreto_ui_escape($row['cantidad']); ?></td>
                  <td><?php echo $row['precio_unitario'] === null ? '—' : concreto_ui_dinero($row['precio_unitario']); ?></td>
                  <td><?php echo $row['_reference_price'] === null ? 'Sin referencia' : concreto_ui_dinero($row['_reference_price']); ?></td>
                  <td><?php echo $row['_expected_amount'] === null ? '—' : concreto_ui_dinero($row['_expected_amount']); ?></td>
                  <td><?php echo $row['monto_despacho'] === null ? '—' : concreto_ui_dinero($row['monto_despacho']); ?></td>
                  <td><?php echo concreto_ui_escape($row['tipo_abono']); ?></td>
                  <td><?php echo $row['monto_abono'] === null ? '—' : concreto_ui_dinero($row['monto_abono']); ?></td>
                  <td><?php echo concreto_ui_dinero($explicitValue); ?></td>
                  <td><?php echo concreto_ui_dinero($row['_unit_discount']); ?></td>
                  <td><?php echo concreto_ui_dinero($row['_above_reference']); ?></td>
                  <td><?php echo $row['_unpriced'] ? 'Sin referencia' : 'Disponible'; ?></td>
                  <td><span class="concrete-status concrete-status--<?php echo concreto_ui_escape($row['clasificacion']); ?>"><?php echo concreto_ui_escape(ucfirst($row['clasificacion'])); ?></span></td>
                  <td><?php echo (int) $row['fila_origen']; ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          <?php endif; ?>
        </table>
      </div>
    </section>
  <?php else: ?>
    <section class="concrete-panel concrete-empty-state">
      <i class="fas fa-file-excel" aria-hidden="true"></i>
      <h2>Aún no hay versiones importadas</h2>
      <p><?php echo $esAdministrador
        ? 'Sube los libros de movimientos y precios para comenzar a generar informes.'
        : 'Una persona administradora debe cargar los libros de movimientos y precios para habilitar los informes.'; ?></p>
    </section>
  <?php endif; ?>

  <aside class="concrete-note">
    <?php if ($reportType === 'credit_movements'): ?>
      <strong>Reglas aplicadas:</strong> se incluyen filas identificadas por el concepto ABONO o REINTEGRO, por tener un tipo de abono,
      un monto de abono registrado o una marca de Zelle en el banco/tipo o asociada a un abono del mismo cliente y fecha.
      Un reintegro puede aparecer como monto negativo.
      Despachos y abonos se muestran por separado y no deben sumarse como un único total.
    <?php elseif ($reportType === 'cement_month_totals'): ?>
      <strong>Reglas aplicadas:</strong> los movimientos de concreto se agrupan por mes y año después de aplicar los filtros seleccionados.
      Los despachos y abonos se muestran por separado para evitar sumarlos como si fueran conceptos distintos de venta.
    <?php elseif ($reportType === 'addon_month_totals'): ?>
      <strong>Reglas aplicadas:</strong> los adicionales se agrupan por mes y tipo después de aplicar los filtros.
      Los adicionales incluidos en el tipo de concreto se calculan con su tarifa por m³; el bombeo se separa entre servicio base
      y adicional bombeadora para conservar el total sin duplicarlo. Los despachos y abonos se muestran por separado;
      los registros sin monto disponible se cuentan aparte y no se suman como cero.
    <?php elseif ($reportType === 'cement_total'): ?>
      <strong>Reglas aplicadas:</strong> se conserva la distribución de la hoja TOTAL, pero se recalculan los importes con los movimientos y las tarifas importadas.
      El informe llega hasta el último mes con tarifas de costos disponibles. Los componentes se calculan como m³ por tarifa mensual; los adicionales
      incluidos en el tipo de cemento usan las tarifas confirmadas. La fila Descuentos resta únicamente descuentos explícitos (excepto Zelle) y descuentos
      por diferencia. Las filas de distribución agrupan proporcionalmente los importes por sector. Los componentes sin tarifa importada se indican como parciales.
    <?php elseif ($reportType === 'cement_cost'): ?>
      <strong>Reglas aplicadas:</strong> los m³ se suman desde los movimientos de concreto por mes y cemento base.
      Cada componente se calcula como <code>m³ del mes × tarifa unitaria del componente</code>, usando las filas de costos
      del libro de precios. Los tipos con modificadores se asignan a su cemento base; la venta de referencia sí incluye
      los suplementos confirmados. Los meses o tipos sin desglose de costos se marcan sin referencia.
    <?php elseif ($reportType === 'fx_payments'): ?>
      <strong>Reglas aplicadas:</strong> se identifica Zelle cuando el tipo de abono o el banco contiene “Zelle” y pagos en divisas cuando la columna Divisa indica una moneda distinta de bolívares.
      Para Zelle se usa el despacho positivo de la fila marcada; si no existe, se usa el abono asociado. Para otras divisas USD se usa el monto de abono.
      La conversión usa la tasa BCV oficial de la fecha del movimiento; las monedas distintas de USD se listan, pero no se convierten.
      Cuando la fila de abono no trae banco, se asocia a una fila Zelle del mismo cliente y fecha solo si hay un único abono positivo ese día.
      Si ese día no tiene cotización, usa la última tasa oficial publicada en los siete días anteriores e indica la fecha usada.
    <?php else: ?>
      <strong>Reglas aplicadas:</strong> el precio esperado de cemento es el precio mensual del tipo base más los suplementos confirmados
      (H $18, P $10, M/MF $15, AC $30 por m³). El descuento por diferencia es
      <code>máximo(0, cantidad × precio esperado − despacho)</code>. Los descuentos explícitos se reportan aparte.
      Precio de peaje: $10 por unidad; otros adicionales usan la lista unitaria. Los meses o tipos sin precio se marcan sin referencia.
    <?php endif; ?>
    El filtro Normal excluye CRUCE e incobrables.
  </aside>
</main>

<footer class="concrete-footer">
  <div class="container">ACM · Asfaltos-Concretos Manto 2016, C.A.</div>
</footer>

<?php if ($reportType === 'fx_payments'): ?>
  <script>
    (function () {
      var rateCells = Array.prototype.slice.call(document.querySelectorAll('[data-bcv-date]'));
      var totalCell = document.getElementById('fx-total-bs');
      var usdTotalCell = document.getElementById('fx-total-usd');
      var weightedRateCell = document.getElementById('fx-weighted-rate');
      var dates = Array.from(new Set(rateCells.map(function (cell) {
        return cell.getAttribute('data-bcv-date');
      })));

      function money(value) {
        return new Intl.NumberFormat('es-VE', {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2
        }).format(value);
      }

      function fetchRateOnOrBefore(paymentDate, daysBack) {
        var lookupDate = new Date(paymentDate + 'T12:00:00');
        lookupDate.setDate(lookupDate.getDate() - daysBack);
        var date = lookupDate.getFullYear() + '-' +
          String(lookupDate.getMonth() + 1).padStart(2, '0') + '-' +
          String(lookupDate.getDate()).padStart(2, '0');
        return fetch('../bd/tasa_gasto.php?fecha=' + encodeURIComponent(date), {
          credentials: 'same-origin',
          headers: { Accept: 'application/json' }
        }).then(function (response) {
          return response.json().then(function (body) {
            if (response.ok && body.tasa && Number.isFinite(Number(body.tasa)) && Number(body.tasa) > 0) {
              return { fecha: date, tasa: Number(body.tasa) };
            }
            if (daysBack < 7) {
              return fetchRateOnOrBefore(paymentDate, daysBack + 1);
            }
            return { error: true };
          });
        }).catch(function () {
          if (daysBack < 7) {
            return fetchRateOnOrBefore(paymentDate, daysBack + 1);
          }
          return { error: true };
        });
      }

      if (dates.length === 0) {
        totalCell.textContent = 'Sin pagos convertibles';
        usdTotalCell.textContent = '0,00';
        weightedRateCell.textContent = 'Sin conversiones';
        return;
      }

      Promise.all(dates.map(function (date) {
        return fetchRateOnOrBefore(date, 0).then(function (result) {
          result.fechaPago = date;
          return result;
        });
      })).then(function (results) {
        var rates = {};
        var totalBs = 0;
        var totalUsd = 0;
        var convertedRows = 0;
        results.forEach(function (result) {
          if (!result.error) {
            rates[result.fechaPago] = result;
          }
        });
        rateCells.forEach(function (cell) {
          var date = cell.getAttribute('data-bcv-date');
          var rateResult = rates[date];
          if (!cell.hasAttribute('data-bcv-amount')) {
            if (rateResult) {
              cell.textContent = money(rateResult.tasa) +
                (rateResult.fecha !== date ? ' (del ' + rateResult.fecha + ')' : '');
            } else {
              cell.textContent = 'Sin tasa';
            }
            return;
          }
          if (!rateResult) {
            cell.textContent = 'Sin tasa';
            return;
          }
          var equivalent = Number(cell.getAttribute('data-bcv-amount')) * rateResult.tasa;
          cell.textContent = money(equivalent);
          if (rateResult.fecha !== date) {
            cell.title = 'Tasa BCV del ' + rateResult.fecha;
          }
          totalBs += equivalent;
          totalUsd += Number(cell.getAttribute('data-bcv-amount'));
          convertedRows++;
        });
        usdTotalCell.textContent = money(totalUsd);
        totalCell.textContent = convertedRows > 0
          ? money(totalBs) + (results.some(function (result) {
            return result.error || result.fecha !== result.fechaPago;
          }) ? ' (incluye tasas del último día hábil disponible)' : '')
          : 'Sin tasas disponibles';
        weightedRateCell.textContent = totalUsd > 0 ? money(totalBs / totalUsd) : 'Sin conversiones';
      });
    }());
  </script>
<?php endif; ?>
<script src="../plugins/bootstrap/bootstrap.min.js" defer></script>
</body>
</html>
