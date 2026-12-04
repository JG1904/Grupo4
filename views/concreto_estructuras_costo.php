<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../bd/concreto_importador.php';
require_once __DIR__ . '/../bd/concreto_estructuras_costo.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/concreto_estructuras_costo.php');
    exit;
}

$conn = (new cone())->connect();
$estructuras = new concreto_estructuras_costo($conn);
$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$concretoUrl = $esAdministrador ? 'concreto_movimientos.php' : '../views_usuario/concreto_movimientos.php';
$selfUrl = $esAdministrador ? 'concreto_estructuras_costo.php' : '../views_usuario/concreto_estructuras_costo.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$userId = (string) ($usuario['cedula'] ?? ($usuario['id'] ?? '0'));
$message = '';
$messageType = 'success';
$loadError = '';

function concreto_estructura_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function concreto_estructura_activa($value)
{
    return $value === true || $value === 1 || $value === '1' || $value === 't';
}

function concreto_estructura_tipo_nombre($code)
{
    $code = strtoupper(trim((string) $code));
    if (preg_match('/^RCC(\d+)_(NORMAL|BOMBA)$/', $code, $matches)) {
        return 'RCC ' . $matches[1] . ' · ' . ucfirst(strtolower($matches[2]));
    }
    if (preg_match('/^RCC(\d+)(N|TB)(.*)$/', $code, $matches)) {
        $suffix = trim($matches[3]);
        if (in_array($suffix, array('OK', 'CORREGIDO'), true)) {
            $suffix = '';
        }
        return 'RCC ' . $matches[1] . ' ' . $matches[2] . ($suffix !== '' ? ' ' . $suffix : '');
    }
    return $code;
}

function concreto_estructura_partida_nombre($row)
{
    if ($row['tipo_registro'] === 'precio_unitario') {
        return 'P. Unitario (valor fuente)';
    }
    $labels = array(
        'MATERIALES' => 'Materiales',
        'EQUIPOS' => 'Equipos',
        'MANO_OBRA' => 'Mano de obra',
        'ADM' => 'Administración (ADM)',
        'UTILIDAD' => 'Utilidad',
        'IVA_MATER' => 'IVA de materiales',
        'DIFERENCIAL_ADM' => 'Diferencial ADM'
    );
    return $labels[$row['codigo']] ?? $row['nombre'];
}

function concreto_estructura_monto($value)
{
    $formatted = number_format((float) $value, 4, ',', '.');
    $formatted = rtrim(rtrim($formatted, '0'), ',');
    return '$ ' . $formatted;
}

function concreto_estructura_mes_nombre($month)
{
    $months = array(
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
    );
    return $months[(int) $month] ?? '';
}

function concreto_estructura_macro_numero($value, $prefix = '', $decimals = 4)
{
    if ($value === null || $value === '') {
        return '—';
    }
    $formatted = number_format((float) $value, $decimals, ',', '.');
    $formatted = rtrim(rtrim($formatted, '0'), ',');
    return $prefix . $formatted;
}

function concreto_estructura_macro_dinero($value)
{
    if ($value === null || $value === '') {
        return '—';
    }
    return '$ ' . number_format((float) $value, 2, ',', '.');
}

function concreto_estructura_validacion_precio($status)
{
    $labels = array(
        'estandar' => 'A precio estándar',
        'asignacion_excepcional' => 'Asignación excepcional autorizada',
        'sin_coincidencia' => 'Sin coincidencia exacta',
        'sin_precio' => 'Sin precio facturado',
        'sin_estructura' => 'Sin estructura para el tipo',
        'ambigua' => 'Coincidencia ambigua',
        'incompleta' => 'Estructura incompleta'
    );
    return $labels[$status] ?? 'No validado';
}

function concreto_estructura_macro_periodo($row)
{
    $year = isset($row['anio']) && is_numeric($row['anio']) ? (int) $row['anio'] : null;
    $month = isset($row['mes']) && is_numeric($row['mes']) ? (int) $row['mes'] : null;
    if (!empty($row['fecha']) && preg_match('/^(\d{4})-(\d{2})-/', $row['fecha'], $matches)) {
        $year = (int) $matches[1];
        $month = (int) $matches[2];
    }
    $monthName = trim((string) ($row['mes_nombre'] ?? ''));
    if ($monthName === '') {
        $monthName = concreto_estructura_mes_nombre($month);
    }
    $label = $monthName !== '' && $year !== null
        ? $monthName . ' ' . $year
        : ($year !== null ? (string) $year : 'Sin período');
    return array($year, $month, $label);
}

function concreto_estructura_macro_agrupar($rows)
{
    $porTipo = array();
    $otros = array();
    $sumFields = array('cantidad', 'monto_despacho', 'monto_abono', 'monto_abono_bs', 'por_cancelar');

    foreach ($rows as $row) {
        list($year, $month, $periodLabel) = concreto_estructura_macro_periodo($row);
        $periodKey = sprintf('%04d-%02d', $year ?? 0, $month ?? 0);
        $type = trim((string) ($row['tipo_concreto'] ?? ''));
        $isConcreteDelivery = strtoupper(trim((string) ($row['concepto'] ?? ''))) === 'CONCRETO' && $type !== '';
        $label = $isConcreteDelivery
            ? $type
            : (trim((string) ($row['concepto'] ?? '')) !== ''
                ? trim((string) $row['concepto'])
                : (trim((string) ($row['tipo_abono'] ?? '')) !== ''
                    ? trim((string) $row['tipo_abono'])
                    : 'Sin concepto'));
        $key = $periodKey . '|' . strtoupper($label);

        if ($isConcreteDelivery && !isset($porTipo[$key])) {
            $porTipo[$key] = array(
                'periodo' => $periodLabel,
                'tipo' => $type,
                'filas' => array(),
                'cantidad_registros' => 0,
                'totales' => array_fill_keys($sumFields, 0),
                'disponibles' => array_fill_keys($sumFields, false)
            );
        } elseif (!$isConcreteDelivery && !isset($otros[$key])) {
            $otros[$key] = array(
                'periodo' => $periodLabel,
                'concepto' => $label,
                'filas' => array(),
                'cantidad_registros' => 0,
                'totales' => array_fill_keys($sumFields, 0),
                'disponibles' => array_fill_keys($sumFields, false)
            );
        }

        $group = $isConcreteDelivery ? $porTipo[$key] : $otros[$key];
        $group['filas'][] = $row;
        $group['cantidad_registros']++;
        foreach ($sumFields as $field) {
            if ($row[$field] !== null && $row[$field] !== '') {
                $group['totales'][$field] += (float) $row[$field];
                $group['disponibles'][$field] = true;
            }
        }
        if ($isConcreteDelivery) {
            $porTipo[$key] = $group;
        } else {
            $otros[$key] = $group;
        }
    }

    ksort($porTipo, SORT_STRING);
    ksort($otros, SORT_STRING);
    return array($porTipo, $otros);
}

function concreto_estructura_macro_agrupar_volumen_mensual($rows)
{
    $monthly = array();
    $total = 0.0;
    foreach ($rows as $row) {
        if (strtoupper(trim((string) ($row['concepto'] ?? ''))) !== 'CONCRETO' ||
            !is_numeric($row['cantidad'] ?? null)) {
            continue;
        }

        list($year, $month, $periodLabel) = concreto_estructura_macro_periodo($row);
        $periodKey = sprintf('%04d-%02d', $year ?? 0, $month ?? 0);
        if (!isset($monthly[$periodKey])) {
            $monthly[$periodKey] = array(
                'periodo' => $periodLabel,
                'cantidad_registros' => 0,
                'volumen' => 0.0
            );
        }
        $quantity = (float) $row['cantidad'];
        $monthly[$periodKey]['cantidad_registros']++;
        $monthly[$periodKey]['volumen'] += $quantity;
        $total += $quantity;
    }

    ksort($monthly, SORT_STRING);
    return array(array_values($monthly), $total);
}

function concreto_estructura_macro_adicional_codigo($concept)
{
    $concept = trim((string) $concept);
    if (function_exists('iconv')) {
        $normalized = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $concept);
        if ($normalized !== false) {
            $concept = $normalized;
        }
    }
    $concept = strtoupper(preg_replace('/\s+/', ' ', $concept));
    $aliases = array(
        'RECARGO PEDIDO' => 'RECARGO_PEDIDO_MINIMO',
        'RECARGO DE PEDIDO' => 'RECARGO_PEDIDO_MINIMO',
        'RECARGO PEDIDO MINIMO' => 'RECARGO_PEDIDO_MINIMO',
        'RECARGO PEAJE' => 'RECARGO_PEAJE',
        'RECARGO DISTANCIA' => 'RECARGO_DISTANCIA',
        'SERVICIO DE BOMBEADORA' => 'SERVICIO_BOMBEADORA',
        'SERVICIO BOMBEADORA' => 'SERVICIO_BOMBEADORA',
        'SERVICIO DE BOMBEO' => 'SERVICIO_BOMBEADORA',
        'SERV BOMBO' => 'SERVICIO_BOMBEADORA',
        'ADICIONAL BOMBEADORA' => 'ADICIONAL_BOMBEADORA'
    );
    return $aliases[$concept] ?? null;
}

function concreto_estructura_macro_agrupar_adicionales($rows, $startDate)
{
    $monthly = array();
    $categoryTotals = array(
        'RECARGO_PEDIDO_MINIMO' => 0.0,
        'RECARGO_PEAJE' => 0.0,
        'RECARGO_DISTANCIA' => 0.0,
        'SERVICIO_BOMBEADORA' => 0.0
    );
    $grandTotal = 0.0;

    foreach ($rows as $row) {
        $date = (string) ($row['fecha'] ?? '');
        if ($date === '' || $date < $startDate) {
            continue;
        }
        $category = concreto_estructura_macro_adicional_codigo($row['concepto'] ?? '');
        if ($category === null || !is_numeric($row['monto_despacho'] ?? null)) {
            continue;
        }

        list($year, $month, $periodLabel) = concreto_estructura_macro_periodo($row);
        if ($year === null || $month === null) {
            continue;
        }
        $periodKey = sprintf('%04d-%02d', $year, $month);
        if (!isset($monthly[$periodKey])) {
            $monthly[$periodKey] = array(
                'periodo' => $periodLabel,
                'montos' => array_fill_keys(array_keys($categoryTotals), 0.0),
                'total' => 0.0
            );
        }

        $amount = (float) $row['monto_despacho'];
        $monthly[$periodKey]['montos'][$category] += $amount;
        $monthly[$periodKey]['total'] += $amount;
        $categoryTotals[$category] += $amount;
        $grandTotal += $amount;
    }

    ksort($monthly, SORT_STRING);
    return array(array_values($monthly), $categoryTotals, $grandTotal);
}

function concreto_estructura_macro_adicionales_incluidos($type)
{
    $type = strtoupper(trim((string) $type));
    if (function_exists('iconv')) {
        $normalized = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $type);
        if ($normalized !== false) {
            $type = $normalized;
        }
    }
    $type = preg_replace('/\([^)]*\)/', '', $type);
    $type = preg_replace('/(?:CORREGIDO|OK)$/', '', $type);
    $type = preg_replace('/\s+/', '', $type);
    if (preg_match('/^(?:RCC)?\d+_(?:NORMAL|BOMBA)$/', $type)) {
        return array();
    }
    $type = preg_replace('/[^A-Z0-9]/', '', $type);
    if (strpos($type, 'RCC') === 0) {
        $type = substr($type, 3);
    }
    if (!preg_match('/^\d+(.*)$/', $type, $matches)) {
        return null;
    }

    $modifiers = str_replace(array('TB', 'N'), '', $matches[1]);
    if ($modifiers === '') {
        return array();
    }
    if ($modifiers === 'ACF') {
        return array('ACELERANTE', 'MICROFIBRA');
    }

    $codes = array();
    while ($modifiers !== '') {
        if (strpos($modifiers, 'AC') === 0) {
            $codes[] = 'ACELERANTE';
            $modifiers = substr($modifiers, 2);
        } elseif (strpos($modifiers, 'MF') === 0) {
            $codes[] = 'MICROFIBRA';
            $modifiers = substr($modifiers, 2);
        } elseif ($modifiers[0] === 'H') {
            $codes[] = 'HIDROFUGO';
            $modifiers = substr($modifiers, 1);
        } elseif ($modifiers[0] === 'P') {
            $codes[] = 'MACROFIBRA';
            $modifiers = substr($modifiers, 1);
        } elseif ($modifiers[0] === 'M') {
            $codes[] = 'MICROFIBRA';
            $modifiers = substr($modifiers, 1);
        } else {
            return null;
        }
    }

    return array_values(array_unique($codes));
}

function concreto_estructura_macro_tipo_estructura($type)
{
    $type = strtoupper(trim((string) $type));
    if (function_exists('iconv')) {
        $normalized = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $type);
        if ($normalized !== false) {
            $type = $normalized;
        }
    }
    $type = preg_replace('/\([^)]*\)/', '', $type);
    $type = preg_replace('/(?:CORREGIDO|OK)$/', '', $type);
    $type = preg_replace('/\s+/', '', $type);
    if (preg_match('/^(?:RCC)?(\d+)_(NORMAL|BOMBA)$/', $type, $specialMatches)) {
        return $specialMatches[1] . '_' . $specialMatches[2];
    }
    $type = preg_replace('/[^A-Z0-9]/', '', $type);
    if (strpos($type, 'RCC') === 0) {
        $type = substr($type, 3);
    }
    if (!preg_match('/^(\d+)(.*)$/', $type, $matches) ||
        concreto_estructura_macro_adicionales_incluidos($type) === null) {
        return null;
    }

    return $matches[1] . (strpos($matches[2], 'TB') !== false ? 'TB' : 'N');
}

function concreto_estructura_macro_calcular_adicionales_mezcla($rows, $startDate, $prices)
{
    $codes = array('HIDROFUGO', 'MICROFIBRA', 'MACROFIBRA', 'ACELERANTE');
    $pricesByCode = array();
    foreach ($codes as $code) {
        if (!isset($prices[$code]) || !is_numeric($prices[$code]) || (float) $prices[$code] < 0) {
            throw new RuntimeException('Falta el precio vigente de ' . $code . ' para calcular los adicionales por mezcla.');
        }
        $pricesByCode[$code] = (float) $prices[$code];
    }

    $monthly = array();
    $volumeTotals = array_fill_keys($codes, 0.0);
    $amountTotals = array_fill_keys($codes, 0.0);
    $grandTotal = 0.0;
    $unrecognizedTypes = array();

    foreach ($rows as $row) {
        $date = (string) ($row['fecha'] ?? '');
        if ($date === '' || $date < $startDate || strtoupper(trim((string) ($row['concepto'] ?? ''))) !== 'CONCRETO') {
            continue;
        }
        $type = trim((string) ($row['tipo_concreto'] ?? ''));
        if ($type === '' || !is_numeric($row['cantidad'] ?? null) || (float) $row['cantidad'] <= 0) {
            continue;
        }

        $includedCodes = concreto_estructura_macro_adicionales_incluidos($type);
        if ($includedCodes === null) {
            $unrecognizedTypes[$type] = ($unrecognizedTypes[$type] ?? 0.0) + (float) $row['cantidad'];
            continue;
        }
        if (count($includedCodes) === 0) {
            continue;
        }

        list($year, $month, $periodLabel) = concreto_estructura_macro_periodo($row);
        if ($year === null || $month === null) {
            continue;
        }
        $periodKey = sprintf('%04d-%02d', $year, $month);
        if (!isset($monthly[$periodKey])) {
            $monthly[$periodKey] = array(
                'periodo' => $periodLabel,
                'volumenes' => array_fill_keys($codes, 0.0),
                'montos' => array_fill_keys($codes, 0.0),
                'total' => 0.0
            );
        }

        $quantity = (float) $row['cantidad'];
        foreach ($includedCodes as $code) {
            $amount = $quantity * $pricesByCode[$code];
            $monthly[$periodKey]['volumenes'][$code] += $quantity;
            $monthly[$periodKey]['montos'][$code] += $amount;
            $monthly[$periodKey]['total'] += $amount;
            $volumeTotals[$code] += $quantity;
            $amountTotals[$code] += $amount;
            $grandTotal += $amount;
        }
    }

    ksort($monthly, SORT_STRING);
    ksort($unrecognizedTypes, SORT_STRING);
    return array(array_values($monthly), $volumeTotals, $amountTotals, $grandTotal, $unrecognizedTypes);
}

function concreto_estructura_macro_agrupar_resumen_adicionales($rows, $startDate, $prices)
{
    $codes = array(
        'RECARGO_PEDIDO_MINIMO',
        'HIDROFUGO',
        'RECARGO_DISTANCIA',
        'SERVICIO_BOMBEADORA',
        'MICROFIBRA',
        'MACROFIBRA',
        'ACELERANTE',
        'ADICIONAL_BOMBEADORA',
        'RECARGO_PEAJE'
    );
    foreach (array('HIDROFUGO', 'MICROFIBRA', 'MACROFIBRA', 'ACELERANTE', 'SERVICIO_BOMBEO') as $requiredPrice) {
        if (!isset($prices[$requiredPrice]) || !is_numeric($prices[$requiredPrice]) || (float) $prices[$requiredPrice] < 0) {
            throw new RuntimeException('Falta el precio vigente de ' . $requiredPrice . ' para consolidar los adicionales.');
        }
    }

    $monthly = array();
    $categoryTotals = array_fill_keys($codes, 0.0);
    $grandTotal = 0.0;
    $unrecognizedTypes = array();
    $addAmount = function($row, $code, $amount) use (&$monthly, &$categoryTotals, &$grandTotal) {
        list($year, $month, $periodLabel) = concreto_estructura_macro_periodo($row);
        if ($year === null || $month === null) {
            return;
        }
        $periodKey = sprintf('%04d-%02d', $year, $month);
        if (!isset($monthly[$periodKey])) {
            $monthly[$periodKey] = array(
                'periodo' => $periodLabel,
                'montos' => array_fill_keys(array_keys($categoryTotals), 0.0),
                'total' => 0.0
            );
        }
        $monthly[$periodKey]['montos'][$code] += $amount;
        $monthly[$periodKey]['total'] += $amount;
        $categoryTotals[$code] += $amount;
        $grandTotal += $amount;
    };

    foreach ($rows as $row) {
        $date = (string) ($row['fecha'] ?? '');
        if ($date === '' || $date < $startDate) {
            continue;
        }

        $concept = strtoupper(trim((string) ($row['concepto'] ?? '')));
        if ($concept === 'CONCRETO') {
            $type = trim((string) ($row['tipo_concreto'] ?? ''));
            if ($type === '' || !is_numeric($row['cantidad'] ?? null) || (float) $row['cantidad'] <= 0) {
                continue;
            }
            $includedCodes = concreto_estructura_macro_adicionales_incluidos($type);
            if ($includedCodes === null) {
                $unrecognizedTypes[$type] = ($unrecognizedTypes[$type] ?? 0.0) + (float) $row['cantidad'];
                continue;
            }
            foreach ($includedCodes as $code) {
                $addAmount($row, $code, (float) $row['cantidad'] * (float) $prices[$code]);
            }
            continue;
        }

        $conceptCode = concreto_estructura_macro_adicional_codigo($concept);
        if ($conceptCode === null || !is_numeric($row['monto_despacho'] ?? null)) {
            continue;
        }
        $amount = (float) $row['monto_despacho'];
        if ($conceptCode === 'SERVICIO_BOMBEADORA') {
            $quantity = is_numeric($row['cantidad'] ?? null) ? (float) $row['cantidad'] : 0.0;
            $baseAmount = $quantity > 0 ? $quantity * (float) $prices['SERVICIO_BOMBEO'] : 0.0;
            $pumpingAdditional = max(0.0, $amount - $baseAmount);
            $addAmount($row, 'SERVICIO_BOMBEADORA', $amount - $pumpingAdditional);
            if ($pumpingAdditional > 0) {
                $addAmount($row, 'ADICIONAL_BOMBEADORA', $pumpingAdditional);
            }
            continue;
        }

        if (isset($categoryTotals[$conceptCode])) {
            $addAmount($row, $conceptCode, $amount);
        }
    }

    ksort($monthly, SORT_STRING);
    ksort($unrecognizedTypes, SORT_STRING);
    return array(array_values($monthly), $categoryTotals, $grandTotal, $unrecognizedTypes);
}

function concreto_estructura_macro_reporte_agrupar($rows, $groupBy)
{
    $groups = array();
    $summary = array(
        'cantidad_registros' => 0,
        'volumen' => 0.0,
        'volumen_asignado' => 0.0,
        'volumen_pendiente' => 0.0,
        'despacho' => 0.0,
        'costo_estimado' => 0.0
    );

    foreach ($rows as $row) {
        $quantity = (float) $row['cantidad'];
        $status = (string) ($row['estado_asignacion'] ?? '');
        $isAssigned = in_array($status, array('estandar', 'asignacion_excepcional'), true);
        $dispatch = is_numeric($row['monto_despacho'] ?? null) ? (float) $row['monto_despacho'] : 0.0;
        $cost = $isAssigned && is_numeric($row['costo_total_componentes'] ?? null)
            ? (float) $row['costo_total_componentes']
            : 0.0;
        list($year, $month, $periodLabel) = concreto_estructura_macro_periodo($row);

        if ($groupBy === 'cliente') {
            $label = trim((string) ($row['cliente'] ?? '')) ?: 'Sin cliente';
            $key = strtoupper($label);
        } elseif ($groupBy === 'tipo') {
            $label = trim((string) ($row['tipo_concreto'] ?? '')) ?: 'Sin tipo';
            $key = strtoupper($label);
        } else {
            $label = $periodLabel;
            $key = sprintf('%04d-%02d', $year ?? 0, $month ?? 0);
        }

        if (!isset($groups[$key])) {
            $groups[$key] = array(
                'grupo' => $label,
                'cantidad_registros' => 0,
                'volumen' => 0.0,
                'volumen_asignado' => 0.0,
                'volumen_pendiente' => 0.0,
                'despacho' => 0.0,
                'costo_estimado' => 0.0
            );
        }

        $summary['cantidad_registros']++;
        $summary['volumen'] += $quantity;
        $summary['despacho'] += $dispatch;
        $groups[$key]['cantidad_registros']++;
        $groups[$key]['volumen'] += $quantity;
        $groups[$key]['despacho'] += $dispatch;
        if ($isAssigned) {
            $summary['volumen_asignado'] += $quantity;
            $summary['costo_estimado'] += $cost;
            $groups[$key]['volumen_asignado'] += $quantity;
            $groups[$key]['costo_estimado'] += $cost;
        } else {
            $summary['volumen_pendiente'] += $quantity;
            $groups[$key]['volumen_pendiente'] += $quantity;
        }
    }

    ksort($groups, SORT_STRING);
    return array(array_values($groups), $summary);
}

function concreto_estructura_macro_csv_texto($value)
{
    $text = (string) $value;
    return preg_match('/^\s*[=+\-@]/', $text) ? "'" . $text : $text;
}

function concreto_estructura_macro_csv_numero($value)
{
    if ($value === null || $value === '' || !is_numeric($value)) {
        return '';
    }
    $formatted = number_format((float) $value, 4, ',', '');
    return rtrim(rtrim($formatted, '0'), ',');
}

function concreto_estructura_macro_exportar_csv($filename, $headers, $rows)
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $output = fopen('php://output', 'w');
    if (!$output) {
        throw new RuntimeException('No se pudo preparar la descarga CSV del informe.');
    }
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, $headers, ';');
    foreach ($rows as $row) {
        fputcsv($output, $row, ';');
    }
    fclose($output);
}

function concreto_estructura_macro_regla_asignacion_especial($row, $rules)
{
    $client = strtoupper(trim((string) ($row['cliente'] ?? '')));
    $type = strtoupper(trim((string) ($row['tipo_concreto'] ?? '')));
    $date = trim((string) ($row['fecha'] ?? ''));
    $quantity = (float) ($row['cantidad'] ?? 0);
    $dispatch = $row['monto_despacho'] ?? null;
    $price = is_numeric($row['precio_unitario'] ?? null) && (float) $row['precio_unitario'] > 0
        ? (float) $row['precio_unitario']
        : (($dispatch !== null && is_numeric($dispatch) && (float) $dispatch > 0 && $quantity > 0)
            ? (float) $dispatch / $quantity
            : null);
    if ($client === '' || $type === '' || $price === null || !empty($row['_fecha_inferida_por_periodo']) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return null;
    }

    $selectedRule = null;
    foreach ($rules as $rule) {
        if ($client !== strtoupper(trim((string) ($rule['cliente'] ?? ''))) ||
            $type !== strtoupper(trim((string) ($rule['tipo_concreto'] ?? ''))) ||
            !is_numeric($rule['precio_facturado'] ?? null) ||
            round($price, 2) !== round((float) $rule['precio_facturado'], 2) ||
            $date < (string) ($rule['vigente_desde'] ?? '')) {
            continue;
        }
        if ($selectedRule === null ||
            $rule['vigente_desde'] > $selectedRule['vigente_desde'] ||
            ($rule['vigente_desde'] === $selectedRule['vigente_desde'] && (int) $rule['id'] > (int) $selectedRule['id'])) {
            $selectedRule = $rule;
        }
    }
    return $selectedRule;
}

function concreto_estructura_calcular_costos_macro($rows, $referenceGroups, $componentCodes, $additionalCostCodes, $additionalPrices, $specialAssignmentRules = array())
{
    $groups = array();
    $summary = array(
        'volumen_total' => 0.0,
        'volumen_asignado' => 0.0,
        'volumen_pendiente' => 0.0,
        'component_totals' => array_fill_keys($componentCodes, 0.0),
        'additional_totals' => array_fill_keys($additionalCostCodes, 0.0),
        'costo_total' => 0.0,
        'despacho_total' => 0.0,
        'despacho_disponible' => false
    );
    foreach ($additionalCostCodes as $requiredAdditional) {
        if (!isset($additionalPrices[$requiredAdditional]) || !is_numeric($additionalPrices[$requiredAdditional])) {
            throw new RuntimeException('Falta el precio vigente de ' . $requiredAdditional . ' para calcular las estructuras adicionales.');
        }
    }
    $validationStatuses = array('estandar', 'asignacion_excepcional', 'sin_coincidencia', 'sin_precio', 'sin_estructura', 'ambigua', 'incompleta');
    $structuresByType = array();
    $structuresByTypeGlobal = array();
    foreach ($referenceGroups as $structureCode => $structureRows) {
        $structureCode = strtoupper(trim((string) $structureCode));
        if (strpos($structureCode, 'RCC') !== 0) {
            continue;
        }
        $baseType = concreto_estructura_macro_tipo_estructura($structureCode);
        if ($baseType === null) {
            continue;
        }
        $structuresByPeriod = array();
        foreach ($structureRows as $structureRow) {
            $year = is_numeric($structureRow['anio'] ?? null) ? (int) $structureRow['anio'] : 0;
            $month = is_numeric($structureRow['mes'] ?? null) ? (int) $structureRow['mes'] : 0;
            if ($year < 1 || $month < 1 || $month > 12) {
                continue;
            }
            $periodKey = sprintf('%04d-%02d', $year, $month);
            if (!isset($structuresByPeriod[$periodKey])) {
                $structuresByPeriod[$periodKey] = array(
                    'rates' => array(),
                    'standard_unit_price' => null
                );
            }
            if (strtoupper(trim((string) ($structureRow['periodo_etiqueta'] ?? ''))) ===
                'MUESTRA APLICABLE A TODOS LOS MESES') {
                $structuresByPeriod[$periodKey]['applies_to_all_months'] = true;
            }
            if ($structureRow['tipo_registro'] === 'componente') {
                $structuresByPeriod[$periodKey]['rates'][$structureRow['codigo']] = (float) $structureRow['valor_unitario'];
            } elseif ($structureRow['codigo'] === 'P_UNITARIO') {
                $structuresByPeriod[$periodKey]['standard_unit_price'] = (float) $structureRow['valor_unitario'];
            }
        }
        foreach ($structuresByPeriod as $periodKey => $structure) {
            $candidate = array(
                'structure_code' => $structureCode,
                'rates' => $structure['rates'],
                'standard_unit_price' => $structure['standard_unit_price'],
                'missing_components' => array_values(array_diff($componentCodes, array_keys($structure['rates'])))
            );
            if (!empty($structure['applies_to_all_months'])) {
                $structuresByTypeGlobal[$baseType][] = $candidate;
            } else {
                $structuresByType[$baseType][$periodKey][] = $candidate;
            }
        }
    }

    foreach ($rows as $row) {
        if (strtoupper(trim((string) ($row['concepto'] ?? ''))) !== 'CONCRETO' ||
            !is_numeric($row['cantidad'] ?? null)) {
            continue;
        }

        $quantity = (float) $row['cantidad'];
        if ($quantity == 0.0) {
            continue;
        }

        $type = trim((string) ($row['tipo_concreto'] ?? ''));
        $typeKey = strtoupper(preg_replace('/\s+/', '', $type));
        $baseType = concreto_estructura_macro_tipo_estructura($type);
        $dispatch = $row['monto_despacho'] ?? null;
        $actualUnitPrice = is_numeric($row['precio_unitario'] ?? null) && (float) $row['precio_unitario'] > 0
            ? (float) $row['precio_unitario']
            : (($dispatch !== null && is_numeric($dispatch) && (float) $dispatch > 0 && $quantity > 0)
                ? (float) $dispatch / $quantity
                : null);
        list($year, $month, $periodLabel) = concreto_estructura_macro_periodo($row);
        $periodKey = sprintf('%04d-%02d', $year ?? 0, $month ?? 0);
        $includedAdditionalCodes = concreto_estructura_macro_adicionales_incluidos($type);
        $additionalRates = array_fill_keys($additionalCostCodes, 0.0);
        foreach (($includedAdditionalCodes ?? array()) as $code) {
            if (array_key_exists($code, $additionalRates)) {
                $additionalRates[$code] = (float) $additionalPrices[$code];
            }
        }

        $periodCandidates = $baseType !== null && isset($structuresByType[$baseType][$periodKey])
            ? $structuresByType[$baseType][$periodKey]
            : array();
        $globalCandidates = $baseType !== null && isset($structuresByTypeGlobal[$baseType])
            ? $structuresByTypeGlobal[$baseType]
            : array();
        $candidates = array();
        $candidateCodes = array();
        foreach (array_merge($periodCandidates, $globalCandidates) as $candidate) {
            if (!isset($candidateCodes[$candidate['structure_code']])) {
                $candidates[] = $candidate;
                $candidateCodes[$candidate['structure_code']] = true;
            }
        }
        $availableOptions = array();
        $matchingCandidates = array();
        foreach ($candidates as $candidate) {
            $candidatePrice = $candidate['standard_unit_price'] !== null
                ? $candidate['standard_unit_price'] + array_sum($additionalRates)
                : null;
            if ($candidatePrice !== null) {
                $availableOptions[] = array(
                    'structure_code' => $candidate['structure_code'],
                    'price' => $candidatePrice
                );
                if ($actualUnitPrice !== null && round($actualUnitPrice, 2) === round($candidatePrice, 2)) {
                    $matchingCandidates[] = $candidate;
                }
            }
        }

        $specialAssignmentRule = concreto_estructura_macro_regla_asignacion_especial($row, $specialAssignmentRules);
        $specialCandidate = null;
        if ($specialAssignmentRule !== null) {
            foreach ($candidates as $candidate) {
                if ($candidate['structure_code'] === strtoupper(trim($specialAssignmentRule['estructura_codigo']))) {
                    $specialCandidate = $candidate;
                    break;
                }
            }
        }
        $selectedCandidate = $specialAssignmentRule !== null
            ? $specialCandidate
            : (count($matchingCandidates) === 1 ? $matchingCandidates[0] : null);
        if ($specialAssignmentRule !== null && $specialCandidate === null) {
            $mappingStatus = 'sin_estructura';
            $pendingReason = 'La regla especial requiere la estructura ' . $specialAssignmentRule['estructura_codigo'] . ', que no está disponible en la versión seleccionada.';
        } elseif ($specialAssignmentRule !== null && count($specialCandidate['missing_components']) > 0) {
            $mappingStatus = 'incompleta';
            $pendingReason = 'La estructura indicada por la regla especial no tiene todos los componentes.';
        } elseif ($specialAssignmentRule !== null) {
            $mappingStatus = 'asignacion_excepcional';
            $pendingReason = 'Asignación autorizada desde ' . $specialAssignmentRule['vigente_desde'] .
                ': tarifa facturada a ' . concreto_estructura_macro_dinero($actualUnitPrice) .
                ' con la estructura ' . $specialAssignmentRule['estructura_codigo'] . '.';
        } elseif (count($candidates) === 0) {
            $mappingStatus = 'sin_estructura';
            $pendingReason = 'No hay estructura para el tipo base ' .
                ($baseType !== null && $baseType !== '' ? $baseType : '(sin tipo)') . '.';
        } elseif ($actualUnitPrice === null) {
            $mappingStatus = 'sin_precio';
            $pendingReason = 'Falta un P. Unitario facturado para seleccionar la estructura.';
        } elseif (count($matchingCandidates) > 1) {
            $mappingStatus = 'ambigua';
            $pendingReason = 'Hay más de una estructura con el mismo P. Unitario.';
        } elseif ($selectedCandidate === null) {
            $mappingStatus = 'sin_coincidencia';
            $pendingReason = 'El P. Unitario facturado no coincide con una estructura disponible.';
        } elseif (count($selectedCandidate['missing_components']) > 0) {
            $mappingStatus = 'incompleta';
            $pendingReason = 'La estructura coincidente no tiene todos los componentes.';
        } else {
            $mappingStatus = 'estandar';
            $pendingReason = '';
        }

        $mapping = array(
            'structure_code' => $selectedCandidate !== null ? $selectedCandidate['structure_code'] : '',
            'rates' => $selectedCandidate !== null ? $selectedCandidate['rates'] : array(),
            'additional_rates' => $additionalRates,
            'standard_unit_price_with_additions' => $selectedCandidate !== null && $selectedCandidate['standard_unit_price'] !== null
                ? $selectedCandidate['standard_unit_price'] + array_sum($additionalRates)
                : null,
            'missing_components' => $selectedCandidate !== null ? $selectedCandidate['missing_components'] : array(),
            'mapped' => in_array($mappingStatus, array('estandar', 'asignacion_excepcional'), true),
            'status' => $mappingStatus,
            'pending_reason' => $pendingReason,
            'available_options' => $availableOptions
        );

        $assignmentKey = $mapping['mapped']
            ? $mapping['structure_code']
            : $mapping['status'] . '|' . ($actualUnitPrice !== null ? number_format($actualUnitPrice, 2, '.', '') : 'SIN-PRECIO');
        $groupKey = $periodKey . '|' . ($typeKey !== '' ? $typeKey : '(SIN TIPO)') . '|' . $assignmentKey;
        if (!isset($groups[$groupKey])) {
            $groups[$groupKey] = array(
                'periodo' => $periodLabel,
                'tipo' => $type !== '' ? $type : 'Sin tipo',
                'structure_code' => $mapping['structure_code'],
                'mapped' => $mapping['mapped'],
                'mapping_status' => $mapping['status'],
                'pending_reason' => $mapping['pending_reason'],
                'available_options' => $mapping['available_options'],
                'missing_components' => $mapping['missing_components'],
                'standard_unit_price' => $mapping['standard_unit_price_with_additions'],
                'cantidad_registros' => 0,
                'volumen' => 0.0,
                'component_totals' => array_fill_keys($componentCodes, 0.0),
                'additional_totals' => array_fill_keys($additionalCostCodes, 0.0),
                'costo_total' => 0.0,
                'despacho_total' => 0.0,
                'despacho_disponible' => false,
                'actual_unit_price_weighted_total' => 0.0,
                'actual_unit_price_volume' => 0.0,
                'validation_counts' => array_fill_keys($validationStatuses, 0),
                'unit_price' => $actualUnitPrice,
                'filas' => array()
            );
        }

        $rowCosts = array();
        $rowAdditionalCosts = array();
        $rowCostTotal = null;
        if ($mapping['mapped']) {
            $rowCostTotal = 0.0;
            foreach ($componentCodes as $code) {
                $componentCost = $quantity * $mapping['rates'][$code];
                $rowCosts[$code] = $componentCost;
                $groups[$groupKey]['component_totals'][$code] += $componentCost;
                $summary['component_totals'][$code] += $componentCost;
                $rowCostTotal += $componentCost;
            }
            foreach ($additionalCostCodes as $code) {
                $additionalCost = $quantity * $mapping['additional_rates'][$code];
                $rowAdditionalCosts[$code] = $additionalCost;
                $groups[$groupKey]['additional_totals'][$code] += $additionalCost;
                $summary['additional_totals'][$code] += $additionalCost;
                $rowCostTotal += $additionalCost;
            }
            $groups[$groupKey]['costo_total'] += $rowCostTotal;
            $summary['volumen_asignado'] += $quantity;
            $summary['costo_total'] += $rowCostTotal;
        } else {
            $summary['volumen_pendiente'] += $quantity;
            foreach ($componentCodes as $code) {
                $rowCosts[$code] = null;
            }
            foreach ($additionalCostCodes as $code) {
                $rowAdditionalCosts[$code] = null;
            }
        }

        $groups[$groupKey]['cantidad_registros']++;
        $groups[$groupKey]['volumen'] += $quantity;
        $summary['volumen_total'] += $quantity;

        if ($dispatch !== null && $dispatch !== '') {
            $groups[$groupKey]['despacho_total'] += (float) $dispatch;
            $groups[$groupKey]['despacho_disponible'] = true;
            $summary['despacho_total'] += (float) $dispatch;
            $summary['despacho_disponible'] = true;
        }

        $priceStatus = $mapping['status'];
        $groups[$groupKey]['validation_counts'][$priceStatus]++;
        if ($actualUnitPrice !== null) {
            $groups[$groupKey]['actual_unit_price_weighted_total'] += $actualUnitPrice * $quantity;
            $groups[$groupKey]['actual_unit_price_volume'] += $quantity;
        }

        $detail = $row;
        $detail['costos_componentes'] = $rowCosts;
        $detail['costos_adicionales'] = $rowAdditionalCosts;
        $detail['costo_total_componentes'] = $rowCostTotal;
        $detail['precio_estandar'] = $mapping['standard_unit_price_with_additions'];
        $detail['precio_facturado'] = $actualUnitPrice;
        $detail['validacion_precio'] = $priceStatus;
        $groups[$groupKey]['filas'][] = $detail;
    }

    ksort($groups, SORT_STRING);
    foreach ($groups as &$group) {
        $group['precio_facturado_ponderado'] = $group['actual_unit_price_volume'] > 0
            ? $group['actual_unit_price_weighted_total'] / $group['actual_unit_price_volume']
            : null;
        unset($group['actual_unit_price_weighted_total'], $group['actual_unit_price_volume']);
    }
    unset($group);
    return array(array_values($groups), $summary);
}

function concreto_estructura_macro_cliente_tipo_clave($client, $type)
{
    return strtoupper(trim((string) $client)) . '|' . strtoupper(trim((string) $type));
}

function concreto_estructura_macro_detalles($rows)
{
    $columns = array(
        'fecha' => 'Fecha',
        'boleta' => 'Boleta',
        'cliente' => 'Cliente',
        'concepto' => 'Concepto',
        'tipo_concreto' => 'Tipo de concreto',
        'tipo_abono' => 'Tipo de abono',
        'cantidad' => 'Cantidad (m³)',
        'precio_unitario' => 'P. unitario ($)',
        'monto_despacho' => 'Despacho ($)',
        'monto_abono' => 'Abono ($)',
        'monto_abono_bs' => 'Abono (Bs)',
        'por_cancelar' => 'Por cancelar ($)',
        'tasa' => 'Tasa',
        'banco' => 'Banco',
        'referencia' => 'Referencia',
        'divisa' => 'Divisa',
        'obra' => 'Obra',
        'observacion' => 'Observación',
        'clasificacion' => 'Clasificación'
    );
    $currencyFields = array(
        'precio_unitario' => '$ ',
        'monto_despacho' => '$ ',
        'monto_abono' => '$ ',
        'monto_abono_bs' => 'Bs ',
        'por_cancelar' => '$ '
    );

    ob_start();
    ?>
    <div class="cm-table-scroll cm-macro-detail-scroll">
      <table class="cm-macro-detail-table">
        <thead><tr><?php foreach ($columns as $label): ?><th><?php echo concreto_estructura_escape($label); ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <?php foreach ($columns as $field => $label): ?>
                <?php
                $value = $row[$field] ?? null;
                if ($field === 'boleta' && ($value === null || $value === '')) {
                    $value = 'Fila ' . (int) $row['fila_origen'];
                } elseif (isset($currencyFields[$field])) {
                    $value = concreto_estructura_macro_numero($value, $currencyFields[$field]);
                } elseif (in_array($field, array('cantidad', 'tasa'), true)) {
                    $value = concreto_estructura_macro_numero($value, '', $field === 'tasa' ? 6 : 4);
                }
                ?>
                <td><?php echo concreto_estructura_escape($value === null || $value === '' ? '—' : $value); ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
    return ob_get_clean();
}

if (!isset($_SESSION['concreto_estructura_csrf'])) {
    $_SESSION['concreto_estructura_csrf'] = bin2hex(random_bytes(32));
}

if (isset($_SESSION['concreto_estructura_flash']) && is_array($_SESSION['concreto_estructura_flash'])) {
    $message = (string) ($_SESSION['concreto_estructura_flash']['message'] ?? '');
    $messageType = (string) ($_SESSION['concreto_estructura_flash']['type'] ?? 'success');
    unset($_SESSION['concreto_estructura_flash']);
}

$versiones = array();
$versionActiva = null;
$versionSeleccionada = null;
$versionId = null;
$typeFilter = '';
$types = array();
$records = array();
$groups = array();
$history = array();
$preciosAdicionales = array();
$historialPreciosAdicionales = array();
$additionalPricesByCode = array();
$macroImportaciones = array();
$reportFilters = array(
    'importacion' => '',
    'desde' => '',
    'hasta' => '',
    'cliente' => '',
    'tipo' => '',
    'estado' => '',
    'agrupar' => 'mes'
);
$reportClientOptions = array();
$reportTypeOptions = array();
$reportRows = array();
$reportRowsFiltered = array();
$reportGroups = array();
$reportSummary = array(
    'cantidad_registros' => 0,
    'volumen' => 0.0,
    'volumen_asignado' => 0.0,
    'volumen_pendiente' => 0.0,
    'despacho' => 0.0,
    'costo_estimado' => 0.0
);
$totalStructureVersion = null;
$totalRowsWithoutDate = 0;
$totalRowsWithoutDateVolume = 0.0;
$totalRowsWithMonthOnly = 0;
$totalRowsMissingAmount = 0;
$totalComponentSubtotal = 0.0;
$totalSectorRows = array();
$totalComponentsSubtotal = 0.0;
$totalReal = null;
$totalRealComplete = false;
$editable = false;
$vista = isset($_GET['vista']) && in_array($_GET['vista'], array('macro', 'volumen-mensual', 'calculo-adicionales', 'resumen-adicionales', 'resumen-total', 'informes', 'particulares', 'aplicados', 'adicionales'), true)
    ? $_GET['vista']
    : 'costos';
$macroImportacion = null;
$macroPorTipo = array();
$macroOtros = array();
$macroVolumenMensual = array();
$macroVolumenTotalMensual = 0.0;
$macroAdicionalesStartDate = '2026-11-11';
$macroAdicionalesEtiquetas = array(
    'RECARGO_PEDIDO_MINIMO' => 'Recargo por pedido mínimo',
    'RECARGO_PEAJE' => 'Recargo por peaje',
    'RECARGO_DISTANCIA' => 'Recargo por distancia',
    'SERVICIO_BOMBEADORA' => 'Servicio de bombeadora'
);
$macroAdicionalesMensuales = array();
$macroAdicionalesTotales = array_fill_keys(array_keys($macroAdicionalesEtiquetas), 0.0);
$macroAdicionalesTotalGeneral = 0.0;
$macroMezclaAdicionalCodes = array('HIDROFUGO', 'MICROFIBRA', 'MACROFIBRA', 'ACELERANTE');
$macroMezclaAdicionalEtiquetas = array(
    'HIDROFUGO' => 'Hidrófugo',
    'MICROFIBRA' => 'Microfibra',
    'MACROFIBRA' => 'Macrofibra',
    'ACELERANTE' => 'Acelerante'
);
$macroMezclaAdicionalMensual = array();
$macroMezclaAdicionalVolumenes = array_fill_keys($macroMezclaAdicionalCodes, 0.0);
$macroMezclaAdicionalMontos = array_fill_keys($macroMezclaAdicionalCodes, 0.0);
$macroMezclaAdicionalTotal = 0.0;
$macroMezclaTiposNoReconocidos = array();
$macroResumenAdicionalCodes = array(
    'RECARGO_PEDIDO_MINIMO',
    'HIDROFUGO',
    'RECARGO_DISTANCIA',
    'SERVICIO_BOMBEADORA',
    'MICROFIBRA',
    'MACROFIBRA',
    'ACELERANTE',
    'ADICIONAL_BOMBEADORA',
    'RECARGO_PEAJE'
);
$macroResumenAdicionalEtiquetas = array(
    'RECARGO_PEDIDO_MINIMO' => 'Recargo pedido',
    'HIDROFUGO' => 'Hidrófugo',
    'RECARGO_DISTANCIA' => 'Recargo distancia',
    'SERVICIO_BOMBEADORA' => 'Servicio de bombeo',
    'MICROFIBRA' => 'Microfibra',
    'MACROFIBRA' => 'Macrofibra',
    'ACELERANTE' => 'Acelerante',
    'ADICIONAL_BOMBEADORA' => 'Adicional bombeadora',
    'RECARGO_PEAJE' => 'Recargo peaje'
);
$macroResumenAdicionalFormulas = array(
    'RECARGO_PEDIDO_MINIMO' => 'Suma del monto de despacho registrado en Macro',
    'HIDROFUGO' => 'Precio unitario vigente × m³ de mezclas con H',
    'RECARGO_DISTANCIA' => 'Suma del monto de despacho registrado en Macro',
    'SERVICIO_BOMBEADORA' => 'MIN(monto de Macro, tarifa de bombeo × unidades)',
    'MICROFIBRA' => 'Precio unitario vigente × m³ de mezclas M/MF o ACF',
    'MACROFIBRA' => 'Precio unitario vigente × m³ de mezclas con P',
    'ACELERANTE' => 'Precio unitario vigente × m³ de mezclas AC o ACF',
    'ADICIONAL_BOMBEADORA' => 'MAX(0, monto de Macro − tarifa de bombeo × unidades); suma directa si viene explícito',
    'RECARGO_PEAJE' => 'Suma del monto de despacho registrado en Macro'
);
$macroResumenAdicionalMensual = array();
$macroResumenAdicionalTotales = array_fill_keys($macroResumenAdicionalCodes, 0.0);
$macroResumenAdicionalTotalGeneral = 0.0;
$macroResumenAdicionalTiposNoReconocidos = array();
$macroParticulares = array();
$macroParticularesResumen = array(
    'coincidencia' => 0,
    'asignacion_excepcional' => 0,
    'sin_coincidencia' => 0,
    'ambigua' => 0,
    'sin_estructura' => 0
);
$macroTiposSinReferencia = array();
$costComponentCodes = array(
    'MATERIALES',
    'EQUIPOS',
    'MANO_OBRA',
    'ADM',
    'UTILIDAD',
    'IVA_MATER',
    'DIFERENCIAL_ADM'
);
$additionalCostCodes = array('HIDROFUGO', 'MICROFIBRA', 'MACROFIBRA', 'ACELERANTE');
$macroCostGroups = array();
$macroCostSummary = array(
    'volumen_total' => 0.0,
    'volumen_asignado' => 0.0,
    'volumen_pendiente' => 0.0,
    'component_totals' => array_fill_keys($costComponentCodes, 0.0),
    'costo_total' => 0.0,
    'despacho_total' => 0.0,
    'despacho_disponible' => false
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$esAdministrador) {
        $loadError = 'Solo una persona administradora puede importar estructuras, agregar nuevas o editar precios.';
    } elseif (!isset($_POST['csrf']) || !is_string($_POST['csrf']) ||
        !hash_equals($_SESSION['concreto_estructura_csrf'], $_POST['csrf'])) {
        $loadError = 'La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.';
    } else {
        try {
            if (isset($_POST['importar_estructuras'])) {
                $file = $_FILES['archivo_estructuras'] ?? null;
                if (!is_array($file) || !isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
                    throw new InvalidArgumentException('Selecciona el libro de estructuras de costo que deseas importar.');
                }
                if ((int) ($file['size'] ?? 0) < 1 || (int) $file['size'] > 15 * 1024 * 1024) {
                    throw new InvalidArgumentException('El archivo debe tener contenido y no superar 15 MB.');
                }
                $fileName = (string) ($file['name'] ?? '');
                if (!preg_match('/\.xlsx$/i', $fileName) && !preg_match('/\.xlsm$/i', $fileName)) {
                    throw new InvalidArgumentException('El archivo debe tener formato .xlsx o .xlsm.');
                }
                if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
                    throw new InvalidArgumentException('No se pudo validar la carga del libro. Selecciona nuevamente el archivo.');
                }
                $importer = new concreto_importador($conn);
                $sourceRows = $importer->leerEstructurasCosto($file['tmp_name']);
                $result = $estructuras->importarVersion($sourceRows, $fileName, $userId);
                $_SESSION['concreto_estructura_flash'] = array(
                    'message' => 'Se guardó la versión #' . $result['version_id'] . ' con ' . $result['partidas'] . ' valores unitarios. Los volúmenes del libro no se importaron.',
                    'type' => 'success'
                );
                header('Location: ' . $selfUrl . '?version=' . $result['version_id']);
                exit;
            }

            if (isset($_POST['guardar_estructuras'])) {
                $postedVersionId = filter_var($_POST['version_id'] ?? null, FILTER_VALIDATE_INT);
                if ($postedVersionId === false || $postedVersionId < 1) {
                    throw new InvalidArgumentException('La versión seleccionada no es válida.');
                }
                $changes = $estructuras->guardarValores(
                    (int) $postedVersionId,
                    $userId,
                    $_POST['valores'] ?? array()
                );
                $_SESSION['concreto_estructura_flash'] = array(
                    'message' => $changes > 0
                        ? 'Se guardaron ' . $changes . ' cambio(s) y quedaron registrados en el historial.'
                        : 'No había cambios nuevos que guardar.',
                    'type' => 'success'
                );
                $redirectParams = array('version' => (int) $postedVersionId);
                foreach (array('tipo') as $filterName) {
                    if (isset($_POST[$filterName]) && is_string($_POST[$filterName]) && $_POST[$filterName] !== '') {
                        $redirectParams[$filterName] = $_POST[$filterName];
                    }
                }
                header('Location: ' . $selfUrl . '?' . http_build_query($redirectParams));
                exit;
            }

            if (isset($_POST['marcar_estructura_global'])) {
                $postedVersionId = filter_var($_POST['version_id'] ?? null, FILTER_VALIDATE_INT);
                if ($postedVersionId === false || $postedVersionId < 1 ||
                    !isset($_POST['anio'], $_POST['mes']) ||
                    !isset($_POST['tipo_concreto']) || !is_string($_POST['tipo_concreto'])) {
                    throw new InvalidArgumentException('La versión o el tipo de estructura seleccionado no es válido.');
                }
                $updated = $estructuras->marcarEstructuraAplicableTodosMeses(
                    (int) $postedVersionId,
                    $_POST['anio'],
                    $_POST['mes'],
                    $_POST['tipo_concreto']
                );
                $_SESSION['concreto_estructura_flash'] = array(
                    'message' => $updated > 0
                        ? 'La estructura ' . strtoupper(trim($_POST['tipo_concreto'])) . ' de ' .
                            concreto_estructura_mes_nombre($_POST['mes']) . ' ' . (int) $_POST['anio'] .
                            ' quedó marcada como muestra aplicable a todos los meses.'
                        : 'La estructura ya estaba marcada como aplicable a todos los meses.',
                    'type' => 'success'
                );
                header('Location: ' . $selfUrl . '?' . http_build_query(array(
                    'version' => (int) $postedVersionId,
                    'tipo' => strtoupper(trim($_POST['tipo_concreto']))
                )));
                exit;
            }

            if (isset($_POST['agregar_estructura'])) {
                $result = $estructuras->agregarEstructura(
                    $_POST['version_id'] ?? null,
                    $userId,
                    $_POST['nueva_estructura'] ?? array()
                );
                $_SESSION['concreto_estructura_flash'] = array(
                    'message' => 'Se agregó ' . $result['tipo_concreto'] .
                        ' como estructura aplicable a todos los meses de la versión activa #' .
                        $result['version_id'] . ' (' . $result['partidas'] . ' partidas).',
                    'type' => 'success'
                );
                header('Location: ' . $selfUrl . '?' . http_build_query(array(
                    'version' => $result['version_id'],
                    'tipo' => $result['tipo_concreto']
                )));
                exit;
            }

            if (isset($_POST['guardar_precios_adicionales'])) {
                $changes = $estructuras->guardarPreciosAdicionales(
                    $userId,
                    $_POST['precios_adicionales'] ?? array()
                );
                $_SESSION['concreto_estructura_flash'] = array(
                    'message' => $changes > 0
                        ? 'Se actualizaron ' . $changes . ' precio(s) y quedaron registrados en el historial.'
                        : 'No había cambios nuevos que guardar.',
                    'type' => 'success'
                );
                header('Location: ' . $selfUrl . '?vista=adicionales');
                exit;
            }
        } catch (InvalidArgumentException $exception) {
            $loadError = $exception->getMessage();
        } catch (RuntimeException $exception) {
            $loadError = $exception->getMessage();
        }
    }
}

try {
    $versiones = $estructuras->obtenerVersiones();
    foreach ($versiones as $version) {
        if (concreto_estructura_activa($version['activa'])) {
            $versionActiva = $version;
            break;
        }
    }
    $requestedVersion = filter_var($_GET['version'] ?? null, FILTER_VALIDATE_INT);
    if ($requestedVersion !== false && $requestedVersion !== null) {
        foreach ($versiones as $version) {
            if ((int) $version['id'] === (int) $requestedVersion) {
                $versionSeleccionada = $version;
                break;
            }
        }
    }
    if ($versionSeleccionada === null) {
        $versionSeleccionada = $versionActiva;
    }

    if ($vista === 'informes' || $vista === 'resumen-total') {
        $macroImportaciones = $estructuras->obtenerImportacionesMacro();
        if (count($macroImportaciones) > 0) {
            $requestedImport = $_GET['importacion'] ?? null;
            if ($requestedImport === null && $vista === 'resumen-total') {
                $requestedImport = $macroImportaciones[0]['id'];
            } elseif ($requestedImport === null) {
                $requestedImport = $macroImportaciones[0]['id'];
            }
            $requestedImportId = is_scalar($requestedImport) ? filter_var((string) $requestedImport, FILTER_VALIDATE_INT) : false;
            if ($requestedImportId === false || $requestedImportId < 1) {
                $loadError = 'La importación seleccionada para el informe TOTAL no es válida.';
            } else {
                foreach ($macroImportaciones as $macroBatch) {
                    if ((int) $macroBatch['id'] === (int) $requestedImportId) {
                        $macroImportacion = $macroBatch;
                        $reportFilters['importacion'] = (string) $macroBatch['id'];
                        break;
                    }
                }
                if ($macroImportacion === null) {
                    $loadError = 'La importación seleccionada no está disponible.';
                }
            }
        }

        if ($vista === 'resumen-total') {
            $reportFilters['desde'] = $macroAdicionalesStartDate;
            $reportFilters['hasta'] = '';
        }
        $filterNames = $vista === 'informes'
            ? array('desde', 'hasta', 'cliente', 'tipo', 'estado', 'agrupar')
            : array('desde', 'hasta');
        foreach ($filterNames as $filterName) {
            if (isset($_GET[$filterName]) && !is_string($_GET[$filterName])) {
                $loadError = 'Uno de los filtros del informe no tiene un formato válido.';
                break;
            }
            if (isset($_GET[$filterName])) {
                $reportFilters[$filterName] = trim($_GET[$filterName]);
            }
        }

        foreach (array('desde', 'hasta') as $dateFilter) {
            $dateValue = $reportFilters[$dateFilter];
            if ($dateValue === '') {
                continue;
            }
            $parsedDate = DateTime::createFromFormat('!Y-m-d', $dateValue);
            if (!$parsedDate || $parsedDate->format('Y-m-d') !== $dateValue) {
                $loadError = 'Las fechas del informe deben tener un formato válido.';
                break;
            }
        }
        if ($loadError === '' && $reportFilters['desde'] !== '' && $reportFilters['hasta'] !== '' &&
            $reportFilters['desde'] > $reportFilters['hasta']) {
            $loadError = 'La fecha inicial del informe no puede ser posterior a la fecha final.';
        }

        if ($vista === 'informes') {
            $reportStatuses = array('', 'estandar', 'asignacion_excepcional', 'sin_coincidencia', 'sin_precio', 'sin_estructura', 'ambigua', 'incompleta');
            if (!in_array($reportFilters['estado'], $reportStatuses, true)) {
                $loadError = 'El estado de asignación seleccionado no es válido.';
            }
            if (!in_array($reportFilters['agrupar'], array('mes', 'cliente', 'tipo'), true)) {
                $loadError = 'El criterio de agrupación del informe no es válido.';
            }
        }
    }

    if ($vista === 'resumen-total') {
        $requestedTotalVersion = filter_var($_GET['version'] ?? null, FILTER_VALIDATE_INT);
        if (isset($_GET['version']) && ($requestedTotalVersion === false || $requestedTotalVersion < 1)) {
            $loadError = 'La versión de estructuras seleccionada para el resumen TOTAL no es válida.';
        } elseif ($requestedTotalVersion !== false && $requestedTotalVersion !== null) {
            foreach ($versiones as $version) {
                if ((int) $version['id'] === (int) $requestedTotalVersion) {
                    $totalStructureVersion = $version;
                    break;
                }
            }
            if ($totalStructureVersion === null) {
                $loadError = 'La versión de estructuras seleccionada no está disponible.';
            }
        } elseif ($reportFilters['desde'] >= $macroAdicionalesStartDate && $versionActiva !== null) {
            $totalStructureVersion = $versionActiva;
        } else {
            $mostCompletePeriodCount = -1;
            foreach ($versiones as $version) {
                $periodCount = count($estructuras->obtenerPeriodos((int) $version['id']));
                if ($periodCount > $mostCompletePeriodCount) {
                    $mostCompletePeriodCount = $periodCount;
                    $totalStructureVersion = $version;
                }
            }
        }
    }

    if ($versionSeleccionada !== null) {
        $versionId = (int) $versionSeleccionada['id'];
        $editable = $esAdministrador && concreto_estructura_activa($versionSeleccionada['activa']);
        $types = $estructuras->obtenerTipos($versionId);
        $availableTypes = array_column($types, 'tipo_concreto');
        $requestedType = isset($_GET['tipo']) && is_string($_GET['tipo']) ? $_GET['tipo'] : '';
        $typeFilter = in_array($requestedType, $availableTypes, true) ? $requestedType : '';
        $records = $estructuras->obtenerRegistros($versionId, null, null, $typeFilter);
        foreach ($records as $record) {
            $type = $record['tipo_concreto'];
            $periodLabel = trim((string) ($record['periodo_etiqueta'] ?? ''));
            if ($periodLabel === '') {
                $periodLabel = concreto_estructura_mes_nombre($record['mes']) . ' ' . $record['anio'];
            }
            $groupKey = $record['anio'] . '-' . $record['mes'] . '-' . $type;
            if (!isset($groups[$groupKey])) {
                $groups[$groupKey] = array(
                    'label' => concreto_estructura_tipo_nombre($type),
                    'period_label' => $periodLabel,
                    'records' => array()
                );
            }
            $groups[$groupKey]['records'][] = $record;
        }
        $history = $estructuras->obtenerHistorial($versionId);
    }

    if ($vista === 'adicionales' || $vista === 'aplicados' || $vista === 'informes' ||
        $vista === 'calculo-adicionales' || $vista === 'resumen-adicionales' || $vista === 'resumen-total') {
        $preciosAdicionales = $estructuras->obtenerPreciosAdicionales();
        foreach ($preciosAdicionales as $additionalPrice) {
            $additionalPricesByCode[$additionalPrice['codigo']] = (float) $additionalPrice['precio_usd'];
        }
        if ($vista === 'adicionales') {
            $historialPreciosAdicionales = $estructuras->obtenerHistorialPreciosAdicionales();
        }
    }

    if ($vista === 'macro' || $vista === 'volumen-mensual' || $vista === 'calculo-adicionales' ||
        $vista === 'resumen-adicionales' || $vista === 'resumen-total' || $vista === 'informes' ||
        $vista === 'particulares' || $vista === 'aplicados') {
        if ($vista !== 'informes' && $vista !== 'resumen-total') {
            $macroImportacion = $estructuras->obtenerUltimaImportacionMacro();
        }
        if ($macroImportacion !== null && $loadError === '') {
            $macroRows = $estructuras->obtenerMovimientosMacro($macroImportacion['id']);
            if ($vista === 'macro') {
                list($macroPorTipo, $macroOtros) = concreto_estructura_macro_agrupar($macroRows);
            } elseif ($vista === 'volumen-mensual') {
                list($macroVolumenMensual, $macroVolumenTotalMensual) = concreto_estructura_macro_agrupar_volumen_mensual($macroRows);
            } elseif ($vista === 'calculo-adicionales') {
                list($macroAdicionalesMensuales, $macroAdicionalesTotales, $macroAdicionalesTotalGeneral) =
                    concreto_estructura_macro_agrupar_adicionales($macroRows, $macroAdicionalesStartDate);
                list(
                    $macroMezclaAdicionalMensual,
                    $macroMezclaAdicionalVolumenes,
                    $macroMezclaAdicionalMontos,
                    $macroMezclaAdicionalTotal,
                    $macroMezclaTiposNoReconocidos
                ) = concreto_estructura_macro_calcular_adicionales_mezcla(
                    $macroRows,
                    $macroAdicionalesStartDate,
                    $additionalPricesByCode
                );
                list(
                    $macroResumenAdicionalMensual,
                    $macroResumenAdicionalTotales,
                    $macroResumenAdicionalTotalGeneral,
                    $macroResumenAdicionalTiposNoReconocidos
                ) = concreto_estructura_macro_agrupar_resumen_adicionales(
                    $macroRows,
                    $macroAdicionalesStartDate,
                    $additionalPricesByCode
                );
            } elseif ($vista === 'resumen-adicionales') {
                list(
                    $macroResumenAdicionalMensual,
                    $macroResumenAdicionalTotales,
                    $macroResumenAdicionalTotalGeneral,
                    $macroResumenAdicionalTiposNoReconocidos
                ) = concreto_estructura_macro_agrupar_resumen_adicionales(
                    $macroRows,
                    $macroAdicionalesStartDate,
                    $additionalPricesByCode
                );
            } elseif ($vista === 'informes') {
                $referenceRows = $versionActiva !== null
                    ? $estructuras->obtenerRegistros((int) $versionActiva['id'], null, null)
                    : array();
                $referenceGroups = array();
                foreach ($referenceRows as $referenceRow) {
                    $referenceGroups[$referenceRow['tipo_concreto']][] = $referenceRow;
                }
                $specialAssignmentRules = $estructuras->obtenerReglasAsignacionEspeciales();
                list($reportCostGroups) = concreto_estructura_calcular_costos_macro(
                    $macroRows,
                    $referenceGroups,
                    $costComponentCodes,
                    $additionalCostCodes,
                    $additionalPricesByCode,
                    $specialAssignmentRules
                );
                foreach ($reportCostGroups as $costGroup) {
                    foreach ($costGroup['filas'] as $detail) {
                        $detail['estado_asignacion'] = $detail['validacion_precio'];
                        $detail['estructura_asignada'] = $costGroup['structure_code'];
                        $reportRows[] = $detail;
                    }
                }

                $clientOptions = array();
                $typeOptions = array();
                foreach ($reportRows as $detail) {
                    $client = trim((string) ($detail['cliente'] ?? ''));
                    $type = trim((string) ($detail['tipo_concreto'] ?? ''));
                    if ($client !== '') {
                        $clientOptions[strtoupper($client)] = $client;
                    }
                    if ($type !== '') {
                        $typeOptions[strtoupper($type)] = $type;
                    }
                }
                asort($clientOptions, SORT_NATURAL | SORT_FLAG_CASE);
                asort($typeOptions, SORT_NATURAL | SORT_FLAG_CASE);
                $reportClientOptions = $clientOptions;
                $reportTypeOptions = $typeOptions;

                $reportClientKey = strtoupper($reportFilters['cliente']);
                $reportTypeKey = strtoupper($reportFilters['tipo']);
                if ($reportFilters['cliente'] !== '' && !isset($reportClientOptions[$reportClientKey])) {
                    $loadError = 'El cliente seleccionado no aparece en esta importación.';
                } elseif ($reportFilters['tipo'] !== '' && !isset($reportTypeOptions[$reportTypeKey])) {
                    $loadError = 'El tipo seleccionado no aparece en esta importación.';
                } else {
                    foreach ($reportRows as $detail) {
                        if ($reportFilters['desde'] !== '' &&
                            (($detail['fecha'] ?? '') === '' || $detail['fecha'] < $reportFilters['desde'])) {
                            continue;
                        }
                        if ($reportFilters['hasta'] !== '' &&
                            (($detail['fecha'] ?? '') === '' || $detail['fecha'] > $reportFilters['hasta'])) {
                            continue;
                        }
                        if ($reportClientKey !== '' &&
                            strtoupper(trim((string) ($detail['cliente'] ?? ''))) !== $reportClientKey) {
                            continue;
                        }
                        if ($reportTypeKey !== '' &&
                            strtoupper(trim((string) ($detail['tipo_concreto'] ?? ''))) !== $reportTypeKey) {
                            continue;
                        }
                        if ($reportFilters['estado'] !== '' &&
                            $detail['estado_asignacion'] !== $reportFilters['estado']) {
                            continue;
                        }
                        $reportRowsFiltered[] = $detail;
                    }
                    usort($reportRowsFiltered, function ($left, $right) {
                        $dateOrder = strcmp((string) ($left['fecha'] ?? ''), (string) ($right['fecha'] ?? ''));
                        return $dateOrder !== 0
                            ? $dateOrder
                            : ((int) ($left['fila_origen'] ?? 0) <=> (int) ($right['fila_origen'] ?? 0));
                    });
                    list($reportGroups, $reportSummary) = concreto_estructura_macro_reporte_agrupar(
                        $reportRowsFiltered,
                        $reportFilters['agrupar']
                    );
                }
            } elseif ($vista === 'resumen-total' && $totalStructureVersion !== null) {
                $totalRows = array();
                foreach ($macroRows as $macroRow) {
                    $date = (string) ($macroRow['fecha'] ?? '');
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                        $concept = strtoupper(trim((string) ($macroRow['concepto'] ?? '')));
                        if ($concept === 'CONCRETO' ||
                            concreto_estructura_macro_adicional_codigo($concept) !== null ||
                            $concept === 'DESCUENTO') {
                            $year = is_numeric($macroRow['anio'] ?? null) ? (int) $macroRow['anio'] : 0;
                            $month = is_numeric($macroRow['mes'] ?? null) ? (int) $macroRow['mes'] : 0;
                            $monthStart = $year > 0 && $month > 0 && $month <= 12
                                ? sprintf('%04d-%02d-01', $year, $month)
                                : '';
                            $monthDate = $monthStart !== ''
                                ? DateTime::createFromFormat('!Y-m-d', $monthStart)
                                : false;
                            $monthEnd = $monthDate ? $monthDate->format('Y-m-t') : '';
                            $monthInsideFilter = $monthStart !== '' &&
                                ($reportFilters['desde'] === '' || $monthStart >= $reportFilters['desde']) &&
                                ($reportFilters['hasta'] === '' || $monthEnd <= $reportFilters['hasta']);
                            if ($monthInsideFilter) {
                                $macroRow['fecha'] = $monthStart;
                                $macroRow['_fecha_inferida_por_periodo'] = true;
                                $date = $monthStart;
                                $totalRowsWithMonthOnly++;
                            } else {
                                $totalRowsWithoutDate++;
                                if ($concept === 'CONCRETO' && is_numeric($macroRow['cantidad'] ?? null)) {
                                    $totalRowsWithoutDateVolume += max(0.0, (float) $macroRow['cantidad']);
                                }
                                continue;
                            }
                        } else {
                            continue;
                        }
                    }
                    if (($reportFilters['desde'] !== '' && $date < $reportFilters['desde']) ||
                        ($reportFilters['hasta'] !== '' && $date > $reportFilters['hasta'])) {
                        continue;
                    }
                    $totalRows[] = $macroRow;
                    if (strtoupper(trim((string) ($macroRow['concepto'] ?? ''))) === 'CONCRETO' &&
                        !is_numeric($macroRow['cantidad'] ?? null)) {
                        $totalRowsMissingAmount++;
                    }
                    if (concreto_estructura_macro_adicional_codigo($macroRow['concepto'] ?? '') !== null &&
                        !is_numeric($macroRow['monto_despacho'] ?? null)) {
                        $totalRowsMissingAmount++;
                    }
                }

                $referenceRows = $estructuras->obtenerRegistros((int) $totalStructureVersion['id'], null, null);
                $referenceGroups = array();
                foreach ($referenceRows as $referenceRow) {
                    $referenceGroups[$referenceRow['tipo_concreto']][] = $referenceRow;
                }
                list($macroCostGroups, $macroCostSummary) = concreto_estructura_calcular_costos_macro(
                    $totalRows,
                    $referenceGroups,
                    $costComponentCodes,
                    $additionalCostCodes,
                    $additionalPricesByCode,
                    $estructuras->obtenerReglasAsignacionEspeciales()
                );
                list(
                    $macroResumenAdicionalMensual,
                    $macroResumenAdicionalTotales,
                    $macroResumenAdicionalTotalGeneral,
                    $macroResumenAdicionalTiposNoReconocidos
                ) = concreto_estructura_macro_agrupar_resumen_adicionales(
                    $totalRows,
                    '0001-01-01',
                    $additionalPricesByCode
                );

                $totalComponentSubtotal = array_sum($macroCostSummary['component_totals']);
                $components = $macroCostSummary['component_totals'];
                $additional = $macroResumenAdicionalTotales;
                $totalSectorRows = array(
                    array(
                        'label' => 'Materiales + IVA y adicionales de mezcla',
                        'formula' => 'Materiales + IVA materiales + hidrófugo + microfibra + macrofibra + acelerante',
                        'amount' => $components['MATERIALES'] + $components['IVA_MATER'] +
                            $additional['HIDROFUGO'] + $additional['MICROFIBRA'] +
                            $additional['MACROFIBRA'] + $additional['ACELERANTE']
                    ),
                    array(
                        'label' => 'Equipos + recargos',
                        'formula' => 'Equipos + recargo pedido + recargo distancia + recargo peaje',
                        'amount' => $components['EQUIPOS'] + $additional['RECARGO_PEDIDO_MINIMO'] +
                            $additional['RECARGO_DISTANCIA'] + $additional['RECARGO_PEAJE']
                    ),
                    array(
                        'label' => 'Mano de obra',
                        'formula' => 'Mano de obra',
                        'amount' => $components['MANO_OBRA']
                    ),
                    array(
                        'label' => 'Administración',
                        'formula' => 'ADM + diferencial ADM',
                        'amount' => $components['ADM'] + $components['DIFERENCIAL_ADM']
                    ),
                    array(
                        'label' => 'Utilidad',
                        'formula' => 'Utilidad',
                        'amount' => $components['UTILIDAD']
                    )
                );
                $totalComponentsSubtotal = array_sum(array_column($totalSectorRows, 'amount'));
                $totalRealComplete = $macroCostSummary['volumen_pendiente'] < 0.00001 &&
                    count($macroResumenAdicionalTiposNoReconocidos) === 0 &&
                    $totalRowsWithoutDate === 0 &&
                    $totalRowsMissingAmount === 0;
                if ($totalRealComplete) {
                    $totalReal = $totalComponentsSubtotal +
                        $additional['SERVICIO_BOMBEADORA'] +
                        $additional['ADICIONAL_BOMBEADORA'];
                }
            } elseif ($versionActiva !== null) {
                $activeVersionId = (int) $versionActiva['id'];
                $referenceRows = $estructuras->obtenerRegistros($activeVersionId, null, null);
                $referenceGroups = array();
                $referenceTypesAvailable = array();
                foreach ($referenceRows as $referenceRow) {
                    $referenceGroups[$referenceRow['tipo_concreto']][] = $referenceRow;
                    $referenceCode = strtoupper(trim((string) $referenceRow['tipo_concreto']));
                    if (strpos($referenceCode, 'RCC') === 0) {
                        $referenceTypesAvailable[preg_replace('/\s*\([^)]*\)/', '', substr($referenceCode, 3))] = true;
                    }
                }

                if ($vista === 'aplicados') {
                    $specialAssignmentRules = $estructuras->obtenerReglasAsignacionEspeciales();
                    list($macroCostGroups, $macroCostSummary) = concreto_estructura_calcular_costos_macro(
                        $macroRows,
                        $referenceGroups,
                        $costComponentCodes,
                        $additionalCostCodes,
                        $additionalPricesByCode,
                        $specialAssignmentRules
                    );
                } else {
                    $macroParticulares = $estructuras->obtenerEstructurasParticulares(
                        $macroImportacion['id'],
                        $activeVersionId
                    );
                    foreach ($macroRows as $macroRow) {
                        $type = trim((string) ($macroRow['tipo_concreto'] ?? ''));
                        $referenceType = in_array(strtoupper($type), array('250AC', '250ACF'), true)
                            ? 'RCC250N'
                            : 'RCC' . strtoupper($type);
                        if (strtoupper(trim((string) ($macroRow['concepto'] ?? ''))) === 'CONCRETO' &&
                            $type !== '' && !isset($referenceTypesAvailable[substr($referenceType, 3)])) {
                            $macroTiposSinReferencia[$type] = true;
                        }
                    }

                    foreach ($macroParticulares as &$particular) {
                        $particularType = strtoupper($particular['tipo_concreto']);
                        $referenceType = in_array($particularType, array('250AC', '250ACF'), true)
                            ? 'RCC250N'
                            : 'RCC' . $particularType;
                        $componentType = in_array($particular['estado_coincidencia'], array('coincidencia', 'asignacion_excepcional'), true)
                            ? $particular['estructura_coincidente']
                            : $referenceType;
                        $particular['componentes_codigo'] = $componentType;
                        $particular['componentes'] = $referenceGroups[$componentType] ?? array();
                        $particularKey = concreto_estructura_macro_cliente_tipo_clave(
                            $particular['cliente'],
                            $particular['tipo_concreto']
                        );
                        $particular['filas'] = array_values(array_filter($macroRows, function ($row) use ($particularKey) {
                            return strtoupper(trim((string) ($row['concepto'] ?? ''))) === 'CONCRETO' &&
                                concreto_estructura_macro_cliente_tipo_clave(
                                    $row['cliente'] ?? '',
                                    $row['tipo_concreto'] ?? ''
                                ) === $particularKey;
                        }));
                        if (isset($macroParticularesResumen[$particular['estado_coincidencia']])) {
                            $macroParticularesResumen[$particular['estado_coincidencia']]++;
                        }
                    }
                    unset($particular);
                    ksort($macroTiposSinReferencia, SORT_STRING);
                }
            }
        }
    }
} catch (RuntimeException $exception) {
    $loadError = $loadError !== '' ? $loadError : $exception->getMessage();
}

if ($vista === 'informes' && isset($_GET['exportar']) && is_string($_GET['exportar']) &&
    in_array($_GET['exportar'], array('resumen', 'detalle'), true) &&
    $loadError === '' && $macroImportacion !== null) {
    if ($_GET['exportar'] === 'resumen') {
        $csvRows = array();
        foreach ($reportGroups as $group) {
            $csvRows[] = array(
                concreto_estructura_macro_csv_texto($group['grupo']),
                (int) $group['cantidad_registros'],
                concreto_estructura_macro_csv_numero($group['volumen']),
                concreto_estructura_macro_csv_numero($group['volumen_asignado']),
                concreto_estructura_macro_csv_numero($group['volumen_pendiente']),
                concreto_estructura_macro_csv_numero($group['despacho']),
                concreto_estructura_macro_csv_numero($group['costo_estimado'])
            );
        }
        concreto_estructura_macro_exportar_csv(
            'concreto-resumen-' . (int) $macroImportacion['id'] . '.csv',
            array('Agrupación', 'Movimientos', 'Volumen m³', 'Asignado m³', 'Pendiente m³', 'Despacho informado USD', 'Costo estimado USD'),
            $csvRows
        );
    } else {
        $csvRows = array();
        foreach ($reportRowsFiltered as $detail) {
            $csvRows[] = array(
                (string) ($detail['fecha'] ?? ''),
                concreto_estructura_macro_csv_texto($detail['boleta'] ?? ''),
                concreto_estructura_macro_csv_texto($detail['cliente'] ?? ''),
                concreto_estructura_macro_csv_texto($detail['tipo_concreto'] ?? ''),
                concreto_estructura_macro_csv_numero($detail['cantidad']),
                concreto_estructura_macro_csv_numero($detail['precio_facturado'] ?? null),
                concreto_estructura_macro_csv_numero($detail['monto_despacho'] ?? null),
                concreto_estructura_macro_csv_texto($detail['estructura_asignada'] ?? ''),
                concreto_estructura_macro_csv_numero($detail['precio_estandar'] ?? null),
                concreto_estructura_macro_csv_texto(concreto_estructura_validacion_precio($detail['estado_asignacion'])),
                concreto_estructura_macro_csv_numero($detail['costo_total_componentes'] ?? null)
            );
        }
        concreto_estructura_macro_exportar_csv(
            'concreto-detalle-' . (int) $macroImportacion['id'] . '.csv',
            array('Fecha', 'Boleta', 'Cliente', 'Tipo', 'Volumen m³', 'Precio facturado USD/m³', 'Despacho informado USD', 'Estructura asignada', 'Precio estándar USD/m³', 'Estado de asignación', 'Costo estimado de componentes USD'),
            $csvRows
        );
    }
    exit;
}

$viewText = array(
    'macro' => array(
        'eyebrow' => 'Concreto premezclado · movimientos importados',
        'title' => 'Datos de Macro de concreto',
        'description' => 'Consulta el resumen mensual por tipo y abre el detalle de las filas importadas. Esta información se muestra sin aplicar ni recalcular estructuras de costo.'
    ),
    'volumen-mensual' => array(
        'eyebrow' => 'Concreto premezclado · volumen mensual',
        'title' => 'Volumen mensual de concreto',
        'description' => 'Consulta los metros cúbicos de concreto despachados en cada mes y la sumatoria del lote importado.'
    ),
    'calculo-adicionales' => array(
        'eyebrow' => 'Concreto premezclado · cargos adicionales',
        'title' => 'Cálculo de adicionales',
        'description' => 'Consulta los cargos registrados en Macro y calcula hidrófugo, microfibra, macrofibra y acelerante según el precio unitario por m³, agrupados por mes.'
    ),
    'resumen-adicionales' => array(
        'eyebrow' => 'Concreto premezclado · resumen de adicionales',
        'title' => 'Resumen de todos los adicionales',
        'description' => 'Consulta los nueve rubros de adicionales, las fórmulas aplicadas y el total consolidado de la importación más reciente.'
    ),
    'resumen-total' => array(
        'eyebrow' => 'Concreto premezclado · recálculo de la hoja TOTAL',
        'title' => 'Resumen TOTAL de costos y adicionales',
        'description' => 'Recalcula los componentes, los nueve adicionales, la distribución por rubro y el total real con una importación de Macro y tarifas mensuales importadas.'
    ),
    'informes' => array(
        'eyebrow' => 'Concreto premezclado · informes y filtros',
        'title' => 'Informes de concreto',
        'description' => 'Filtra una importación de Macro y resume volúmenes, despachos, asignaciones y pendientes por período, cliente o tipo.'
    ),
    'particulares' => array(
        'eyebrow' => 'Concreto premezclado · comparación por cliente',
        'title' => 'Estructuras particulares',
        'description' => 'Consulta todas las tarifas por cliente y tipo: se muestran tanto las que coinciden con una estructura existente como las excepciones que requieren revisión.'
    ),
    'aplicados' => array(
        'eyebrow' => 'Concreto premezclado · cálculo de componentes',
        'title' => 'Costos aplicados a los despachos',
        'description' => 'Los metros cúbicos de la Macro se asignan por tipo y P. Unitario a la estructura activa. Los adicionales registrados se usan según la regla definida para cada tipo.'
    ),
    'adicionales' => array(
        'eyebrow' => 'Concreto premezclado · catálogo de adicionales',
        'title' => 'Precios de adicionales',
        'description' => 'Catálogo de precios manejados para futuros desgloses de adicionales. Las modificaciones administrativas quedan registradas en el historial.'
    ),
    'costos' => array(
        'eyebrow' => 'Concreto premezclado · muestra de estructuras por tipo',
        'title' => 'Estructuras de costo',
        'description' => 'Cada tipo de concreto se muestra una sola vez como referencia aplicable a todos los meses. Puedes filtrar por tipo. Antes de guardar un cambio se pedirá confirmación; el P. Unitario se conserva como valor fuente y no se recalcula.'
    )
);
$messageClass = $messageType === 'success' ? 'success' : 'warning';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Estructuras de costo de concreto | ACM</title>
  <link rel="stylesheet" href="../css/concreto-movimientos.css?v=<?php echo filemtime(dirname(__DIR__) . '/css/concreto-movimientos.css'); ?>">
</head>
<body>
<header class="cm-header">
  <a class="cm-brand" href="<?php echo concreto_estructura_escape($portalUrl); ?>">
    <img src="../images/acm-logo.jpeg" alt="ACM">
    <span><strong>ACM · Concreto</strong><small>Estructuras de costo</small></span>
  </a>
  <nav aria-label="Navegación">
    <a href="<?php echo concreto_estructura_escape($portalUrl); ?>">Portal ACM</a>
    <a href="<?php echo concreto_estructura_escape($concretoUrl); ?>">Movimientos de concreto</a>
    <a href="<?php echo concreto_estructura_escape($logoutUrl); ?>">Cerrar sesión</a>
  </nav>
</header>

<main class="cm-page">
  <section class="cm-intro">
    <p class="cm-eyebrow"><?php echo concreto_estructura_escape($viewText[$vista]['eyebrow']); ?></p>
    <h1><?php echo concreto_estructura_escape($viewText[$vista]['title']); ?></h1>
    <p><?php echo concreto_estructura_escape($viewText[$vista]['description']); ?></p>
  </section>

  <?php if ($message !== ''): ?>
    <div class="cm-alert cm-alert--<?php echo concreto_estructura_escape($messageClass); ?>" role="status"><?php echo concreto_estructura_escape($message); ?></div>
  <?php endif; ?>
  <?php if ($loadError !== ''): ?>
    <div class="cm-alert cm-alert--danger" role="alert"><?php echo concreto_estructura_escape($loadError); ?></div>
  <?php endif; ?>

  <nav class="cm-cost-tabs" aria-label="Apartados de concreto">
    <a href="<?php echo concreto_estructura_escape($selfUrl); ?>?vista=costos" <?php echo $vista === 'costos' ? 'aria-current="page"' : ''; ?>>Estructuras de costo</a>
    <a href="<?php echo concreto_estructura_escape($selfUrl); ?>?vista=particulares" <?php echo $vista === 'particulares' ? 'aria-current="page"' : ''; ?>>Estructuras particulares</a>
    <a href="<?php echo concreto_estructura_escape($selfUrl); ?>?vista=macro" <?php echo $vista === 'macro' ? 'aria-current="page"' : ''; ?>>Datos de Macro</a>
    <a href="<?php echo concreto_estructura_escape($selfUrl); ?>?vista=volumen-mensual" <?php echo $vista === 'volumen-mensual' ? 'aria-current="page"' : ''; ?>>Volumen mensual</a>
    <a href="<?php echo concreto_estructura_escape($selfUrl); ?>?vista=calculo-adicionales" <?php echo $vista === 'calculo-adicionales' ? 'aria-current="page"' : ''; ?>>Cálculo de adicionales</a>
    <a href="<?php echo concreto_estructura_escape($selfUrl); ?>?vista=resumen-adicionales" <?php echo $vista === 'resumen-adicionales' ? 'aria-current="page"' : ''; ?>>Resumen de adicionales</a>
    <a href="<?php echo concreto_estructura_escape($selfUrl); ?>?vista=resumen-total" <?php echo $vista === 'resumen-total' ? 'aria-current="page"' : ''; ?>>Resumen TOTAL</a>
    <a href="<?php echo concreto_estructura_escape($selfUrl); ?>?vista=informes" <?php echo $vista === 'informes' ? 'aria-current="page"' : ''; ?>>Informes</a>
    <a href="<?php echo concreto_estructura_escape($selfUrl); ?>?vista=aplicados" <?php echo $vista === 'aplicados' ? 'aria-current="page"' : ''; ?>>Costos aplicados</a>
    <a href="<?php echo concreto_estructura_escape($selfUrl); ?>?vista=adicionales" <?php echo $vista === 'adicionales' ? 'aria-current="page"' : ''; ?>>Precios de adicionales</a>
  </nav>

  <?php if ($vista === 'resumen-total'): ?>
    <?php if ($loadError !== ''): ?>
      <section class="cm-panel cm-empty-state">
        <h2>No se pudo generar el resumen TOTAL</h2>
        <p>Revisa los filtros seleccionados e inténtalo de nuevo.</p>
      </section>
    <?php elseif ($macroImportacion === null || $totalStructureVersion === null): ?>
      <section class="cm-panel cm-empty-state">
        <h2>No hay datos suficientes para el resumen TOTAL</h2>
        <p>Selecciona una importación de Macro y una versión de estructuras de costo para calcular el reporte.</p>
      </section>
    <?php else: ?>
      <section class="cm-panel cm-report-filter-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Reporte dinámico de la hoja TOTAL</p><h2>Selecciona período y fuentes</h2></div>
          <span class="cm-badge">Una importación por reporte</span>
        </div>
        <p class="cm-help">Se recalculan los importes desde una sola importación de Macro y las tarifas mensuales de la versión elegida. Por defecto se selecciona la importación más reciente; para fechas desde el 11/11/2026 se usa la versión activa y, para períodos anteriores, la de mayor cobertura histórica. Ninguna versión se activa ni modifica.</p>
        <form method="get" class="cm-cost-filters cm-report-filters">
          <input type="hidden" name="vista" value="resumen-total">
          <label>Importación de Macro
            <select name="importacion" required>
              <?php foreach ($macroImportaciones as $macroBatch): ?>
                <option value="<?php echo (int) $macroBatch['id']; ?>" <?php echo (string) $macroBatch['id'] === $reportFilters['importacion'] ? 'selected' : ''; ?>>
                  #<?php echo (int) $macroBatch['id']; ?> · <?php echo concreto_estructura_escape($macroBatch['archivo_movimientos']); ?> · <?php echo concreto_estructura_escape($macroBatch['fecha_carga']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Desde
            <input type="date" name="desde" value="<?php echo concreto_estructura_escape($reportFilters['desde']); ?>">
          </label>
          <label>Hasta
            <input type="date" name="hasta" value="<?php echo concreto_estructura_escape($reportFilters['hasta']); ?>">
          </label>
          <label>Versión de estructuras
            <select name="version" required>
              <?php foreach ($versiones as $version): ?>
                <option value="<?php echo (int) $version['id']; ?>" <?php echo (int) $version['id'] === (int) $totalStructureVersion['id'] ? 'selected' : ''; ?>>
                  #<?php echo (int) $version['id']; ?> · <?php echo concreto_estructura_escape($version['archivo_origen']); ?><?php echo concreto_estructura_activa($version['activa']) ? ' · activa' : ''; ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="cm-filter-actions cm-report-actions">
            <button type="submit" class="cm-primary-button">Generar resumen</button>
          </div>
        </form>
      </section>

      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div>
            <p class="cm-eyebrow">Importación #<?php echo (int) $macroImportacion['id']; ?> · versión de estructuras #<?php echo (int) $totalStructureVersion['id']; ?></p>
            <h2><?php echo concreto_estructura_escape($macroImportacion['archivo_movimientos']); ?></h2>
          </div>
          <span class="cm-badge"><?php echo concreto_estructura_escape($reportFilters['desde']); ?> a <?php echo concreto_estructura_escape($reportFilters['hasta']); ?></span>
        </div>
        <p class="cm-help">
          Los costos de componentes usan solo movimientos con estructura y tarifa coincidentes o una asignación especial autorizada.
          <?php echo concreto_estructura_escape($macroCostSummary['volumen_pendiente']); ?> m³ quedan pendientes y no se extrapolan.
          Los adicionales se calculan con las fórmulas indicadas en la tabla. Los precios de adicionales corresponden al catálogo vigente.
        </p>
      </section>

      <section class="cm-summary" aria-label="Resumen de costos TOTAL">
        <article><span>Volumen total</span><strong><?php echo concreto_estructura_escape(concreto_estructura_macro_numero($macroCostSummary['volumen_total'])); ?> m³</strong></article>
        <article><span>Volumen asignado</span><strong><?php echo concreto_estructura_escape(concreto_estructura_macro_numero($macroCostSummary['volumen_asignado'])); ?> m³</strong></article>
        <article><span>Pendiente de asignación</span><strong><?php echo concreto_estructura_escape(concreto_estructura_macro_numero($macroCostSummary['volumen_pendiente'])); ?> m³</strong></article>
        <article><span>Componentes asignados</span><strong><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($totalComponentSubtotal)); ?></strong></article>
        <article><span>Total de adicionales</span><strong><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroResumenAdicionalTotalGeneral)); ?></strong></article>
      </section>

      <?php if ($macroCostSummary['volumen_pendiente'] > 0 || count($macroResumenAdicionalTiposNoReconocidos) > 0 || $totalRowsWithoutDate > 0 || $totalRowsWithMonthOnly > 0 || $totalRowsMissingAmount > 0): ?>
        <div class="cm-alert cm-alert--warning" role="status">
          El TOTAL REAL solo se muestra cuando costos y datos del período están completos.
          <?php if ($macroCostSummary['volumen_pendiente'] > 0): ?>
            Quedan <?php echo concreto_estructura_escape(concreto_estructura_macro_numero($macroCostSummary['volumen_pendiente'])); ?> m³ sin estructura exacta o autorizada.
          <?php endif; ?>
          <?php if (count($macroResumenAdicionalTiposNoReconocidos) > 0): ?>
            Hay mezclas con modificadores no reconocidos para calcular sus adicionales.
          <?php endif; ?>
          <?php if ($totalRowsWithoutDate > 0): ?>
            Se excluyeron <?php echo (int) $totalRowsWithoutDate; ?> filas sin fecha exacta utilizable para el filtro
            (falta año/mes o el filtro no cubre el mes completo)
            (<?php echo concreto_estructura_escape(concreto_estructura_macro_numero($totalRowsWithoutDateVolume)); ?> m³ de concreto).
          <?php endif; ?>
          <?php if ($totalRowsWithMonthOnly > 0): ?>
            Se incluyeron <?php echo (int) $totalRowsWithMonthOnly; ?> filas sin día exacto usando año/mes, porque el filtro cubre el mes completo.
          <?php endif; ?>
          <?php if ($totalRowsMissingAmount > 0): ?>
            Hay <?php echo (int) $totalRowsMissingAmount; ?> cargos o descuentos sin monto.
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Componentes de costo</p><h2>Tarifa mensual × volumen asignado</h2></div>
          <span class="cm-badge">Subtotal asignado: <?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($totalComponentSubtotal)); ?></span>
        </div>
        <div class="cm-table-scroll cm-macro-summary-scroll">
          <table class="cm-macro-summary-table">
            <thead><tr><th>Componente</th><th>Fórmula</th><th>Importe asignado ($)</th></tr></thead>
            <tbody>
              <?php foreach ($costComponentCodes as $code): ?>
                <tr>
                  <td><?php echo concreto_estructura_escape(concreto_estructura_partida_nombre(array('tipo_registro' => 'componente', 'codigo' => $code, 'nombre' => $code))); ?></td>
                  <td>Σ (m³ asignados × tarifa mensual de <?php echo concreto_estructura_escape(concreto_estructura_partida_nombre(array('tipo_registro' => 'componente', 'codigo' => $code, 'nombre' => $code))); ?>)</td>
                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroCostSummary['component_totals'][$code])); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2">Subtotal de componentes asignados</th><th class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($totalComponentSubtotal)); ?></th></tr></tfoot>
          </table>
        </div>
      </section>

      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Nueve adicionales</p><h2>Importes recalculados</h2></div>
          <span class="cm-badge"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroResumenAdicionalTotalGeneral)); ?></span>
        </div>
        <div class="cm-table-scroll cm-macro-summary-scroll">
          <table class="cm-macro-summary-table">
            <thead><tr><th>Adicional</th><th>Fórmula</th><th>Total calculado ($)</th></tr></thead>
            <tbody>
              <?php foreach ($macroResumenAdicionalCodes as $code): ?>
                <tr>
                  <td><?php echo concreto_estructura_escape($macroResumenAdicionalEtiquetas[$code]); ?></td>
                  <td><?php echo concreto_estructura_escape($macroResumenAdicionalFormulas[$code]); ?></td>
                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroResumenAdicionalTotales[$code])); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2">TOTAL ADICIONALES</th><th class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroResumenAdicionalTotalGeneral)); ?></th></tr></tfoot>
          </table>
        </div>
      </section>

      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Consolidación final</p><h2>Distribución y TOTAL REAL</h2></div>
          <span class="cm-badge"><?php echo $totalRealComplete ? concreto_estructura_escape(concreto_estructura_macro_dinero($totalReal)) : 'Pendiente de asignación'; ?></span>
        </div>
        <p class="cm-help">Por ahora, el TOTAL REAL no resta movimientos con concepto DESCUENTO ni aplica ajustes por diferencias entre la tarifa estándar y el despacho. Los componentes se calculan con la estructura asignada; servicio y adicional de bombeadora se agregan por separado.</p>
        <div class="cm-table-scroll cm-macro-summary-scroll">
          <table class="cm-macro-summary-table">
            <thead><tr><th>Rubro</th><th>Fórmula</th><th>Importe ($)</th></tr></thead>
            <tbody>
              <?php foreach ($totalSectorRows as $sectorRow): ?>
                <tr>
                  <td><?php echo concreto_estructura_escape($sectorRow['label']); ?></td>
                  <td><?php echo concreto_estructura_escape($sectorRow['formula']); ?></td>
                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($sectorRow['amount'])); ?></td>
                </tr>
              <?php endforeach; ?>
              <tr class="cm-total-row">
                <th>TOTAL COMPONENTES disponibles</th>
                <td>Subtotal de componentes y adicionales incluidos; excluye servicio y adicional de bombeadora</td>
                <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($totalComponentsSubtotal)); ?></td>
              </tr>
              <tr>
                <td>Servicio de bombeo</td>
                <td>MIN(monto de Macro, tarifa de bombeo × unidades)</td>
                <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroResumenAdicionalTotales['SERVICIO_BOMBEADORA'])); ?></td>
              </tr>
              <tr>
                <td>Adicional bombeadora</td>
                <td>MAX(0, monto de Macro − tarifa de bombeo × unidades)</td>
                <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroResumenAdicionalTotales['ADICIONAL_BOMBEADORA'])); ?></td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <th>TOTAL REAL</th>
                <td>TOTAL COMPONENTES + servicio de bombeo + adicional bombeadora</td>
                <th class="cm-number"><?php echo $totalRealComplete ? concreto_estructura_escape(concreto_estructura_macro_dinero($totalReal)) : 'Pendiente de asignar costos'; ?></th>
              </tr>
            </tfoot>
          </table>
        </div>
      </section>

      <?php
        $pendingCostGroups = array_values(array_filter($macroCostGroups, function ($group) {
            return !$group['mapped'];
        }));
      ?>
      <?php if (count($pendingCostGroups) > 0): ?>
        <section class="cm-panel">
          <div class="cm-panel-heading">
            <div><p class="cm-eyebrow">Sin extrapolaciones</p><h2>Movimientos pendientes de estructura</h2></div>
            <span class="cm-badge"><?php echo count($pendingCostGroups); ?> grupos</span>
          </div>
          <div class="cm-table-scroll cm-macro-summary-scroll">
            <table class="cm-macro-summary-table">
              <thead><tr><th>Mes</th><th>Tipo</th><th>Estado</th><th>Volumen (m³)</th><th>P. unitario facturado ($)</th><th>Estructuras disponibles</th></tr></thead>
              <tbody>
                <?php foreach ($pendingCostGroups as $group): ?>
                  <tr>
                    <td><?php echo concreto_estructura_escape($group['periodo']); ?></td>
                    <td><?php echo concreto_estructura_escape($group['tipo']); ?></td>
                    <td><?php echo concreto_estructura_escape(concreto_estructura_validacion_precio($group['mapping_status'])); ?></td>
                    <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_numero($group['volumen'])); ?></td>
                    <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($group['unit_price'])); ?></td>
                    <td>
                      <?php if (count($group['available_options']) === 0): ?>
                        No hay una estructura del tipo base en esta versión.
                      <?php else: ?>
                        <?php foreach ($group['available_options'] as $optionIndex => $option): ?>
                          <?php echo concreto_estructura_escape($option['structure_code']); ?> (<?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($option['price'])); ?>)<?php echo $optionIndex < count($group['available_options']) - 1 ? ', ' : ''; ?>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      <?php endif; ?>
      <?php if (count($macroResumenAdicionalTiposNoReconocidos) > 0): ?>
        <p class="cm-help">No se calcularon los adicionales de estas mezclas por código no reconocido:
          <?php $unknownTypeIndex = 0; ?>
          <?php foreach ($macroResumenAdicionalTiposNoReconocidos as $type => $volume): ?>
            <?php $unknownTypeIndex++; ?>
            <?php echo concreto_estructura_escape($type); ?> (<?php echo concreto_estructura_escape(concreto_estructura_macro_numero($volume)); ?> m³)<?php echo $unknownTypeIndex < count($macroResumenAdicionalTiposNoReconocidos) ? ', ' : ''; ?>
          <?php endforeach; ?>
        </p>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($vista === 'informes'): ?>
    <?php if (count($macroImportaciones) === 0): ?>
      <section class="cm-panel cm-empty-state">
        <h2>No hay importaciones de Macro</h2>
        <p>Importa una Macro de concreto para filtrar y generar informes.</p>
      </section>
    <?php else: ?>
      <section class="cm-panel cm-report-filter-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Filtros del informe</p><h2>Selecciona los datos a consultar</h2></div>
          <span class="cm-badge">Una importación por informe</span>
        </div>
        <p class="cm-help">Elige una sola importación para evitar sumar dos veces movimientos que puedan estar repetidos en distintos archivos. El rango de fechas se aplica a la fecha del despacho.</p>
        <form method="get" class="cm-cost-filters cm-report-filters">
          <input type="hidden" name="vista" value="informes">
          <label>Importación de Macro
            <select name="importacion" required>
              <?php foreach ($macroImportaciones as $macroBatch): ?>
                <option value="<?php echo (int) $macroBatch['id']; ?>" <?php echo (string) $macroBatch['id'] === $reportFilters['importacion'] ? 'selected' : ''; ?>>
                  #<?php echo (int) $macroBatch['id']; ?> · <?php echo concreto_estructura_escape($macroBatch['archivo_movimientos']); ?> · <?php echo concreto_estructura_escape($macroBatch['fecha_carga']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Desde
            <input type="date" name="desde" value="<?php echo concreto_estructura_escape($reportFilters['desde']); ?>">
          </label>
          <label>Hasta
            <input type="date" name="hasta" value="<?php echo concreto_estructura_escape($reportFilters['hasta']); ?>">
          </label>
          <label>Cliente
            <select name="cliente">
              <option value="">Todos los clientes</option>
              <?php foreach ($reportClientOptions as $clientKey => $clientName): ?>
                <option value="<?php echo concreto_estructura_escape($clientName); ?>" <?php echo $clientKey === strtoupper($reportFilters['cliente']) ? 'selected' : ''; ?>>
                  <?php echo concreto_estructura_escape($clientName); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Tipo de concreto
            <select name="tipo">
              <option value="">Todos los tipos</option>
              <?php foreach ($reportTypeOptions as $typeKey => $typeName): ?>
                <option value="<?php echo concreto_estructura_escape($typeName); ?>" <?php echo $typeKey === strtoupper($reportFilters['tipo']) ? 'selected' : ''; ?>>
                  <?php echo concreto_estructura_escape($typeName); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Estado de asignación
            <select name="estado">
              <option value="">Todos los estados</option>
              <?php foreach (array('estandar', 'asignacion_excepcional', 'sin_coincidencia', 'sin_precio', 'sin_estructura', 'ambigua', 'incompleta') as $status): ?>
                <option value="<?php echo concreto_estructura_escape($status); ?>" <?php echo $reportFilters['estado'] === $status ? 'selected' : ''; ?>>
                  <?php echo concreto_estructura_escape(concreto_estructura_validacion_precio($status)); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Agrupar resultados por
            <select name="agrupar">
              <option value="mes" <?php echo $reportFilters['agrupar'] === 'mes' ? 'selected' : ''; ?>>Mes</option>
              <option value="cliente" <?php echo $reportFilters['agrupar'] === 'cliente' ? 'selected' : ''; ?>>Cliente</option>
              <option value="tipo" <?php echo $reportFilters['agrupar'] === 'tipo' ? 'selected' : ''; ?>>Tipo de concreto</option>
            </select>
          </label>
          <div class="cm-filter-actions cm-report-actions">
            <button type="submit">Generar informe</button>
            <button type="submit" name="exportar" value="resumen" class="cm-secondary-button">CSV resumen</button>
            <button type="submit" name="exportar" value="detalle" class="cm-secondary-button">CSV detalle</button>
            <button type="button" id="cm-report-print" class="cm-secondary-button">Imprimir / Guardar PDF</button>
          </div>
        </form>
      </section>

      <?php if ($macroImportacion !== null && $loadError === ''): ?>
        <section class="cm-panel cm-report-meta">
          <div class="cm-panel-heading">
            <div><p class="cm-eyebrow">Fuente del informe · importación #<?php echo (int) $macroImportacion['id']; ?></p><h2><?php echo concreto_estructura_escape($macroImportacion['archivo_movimientos']); ?></h2></div>
            <span class="cm-badge">Estructura activa #<?php echo $versionActiva !== null ? (int) $versionActiva['id'] : '—'; ?></span>
          </div>
          <p class="cm-help">
            Fechas: <?php echo $reportFilters['desde'] !== '' ? concreto_estructura_escape($reportFilters['desde']) : 'todas'; ?>
            <?php if ($reportFilters['hasta'] !== ''): ?> a <?php echo concreto_estructura_escape($reportFilters['hasta']); ?><?php endif; ?> ·
            Cliente: <?php echo $reportFilters['cliente'] !== '' ? concreto_estructura_escape($reportFilters['cliente']) : 'todos'; ?> ·
            Tipo: <?php echo $reportFilters['tipo'] !== '' ? concreto_estructura_escape($reportFilters['tipo']) : 'todos'; ?> ·
            Estado: <?php echo $reportFilters['estado'] !== ''
                ? concreto_estructura_escape(concreto_estructura_validacion_precio($reportFilters['estado']))
                : 'todos'; ?>
          </p>
        </section>

        <section class="cm-report-metrics" aria-label="Resumen del informe">
          <article class="cm-panel"><span>Movimientos</span><strong><?php echo (int) $reportSummary['cantidad_registros']; ?></strong></article>
          <article class="cm-panel"><span>Volumen total</span><strong><?php echo concreto_estructura_macro_numero($reportSummary['volumen']); ?> m³</strong></article>
          <article class="cm-panel"><span>Volumen asignado</span><strong><?php echo concreto_estructura_macro_numero($reportSummary['volumen_asignado']); ?> m³</strong></article>
          <article class="cm-panel"><span>Volumen pendiente</span><strong><?php echo concreto_estructura_macro_numero($reportSummary['volumen_pendiente']); ?> m³</strong></article>
          <article class="cm-panel"><span>Despacho informado</span><strong><?php echo concreto_estructura_macro_dinero($reportSummary['despacho']); ?></strong></article>
          <article class="cm-panel"><span>Costo estimado asignado</span><strong><?php echo concreto_estructura_macro_dinero($reportSummary['costo_estimado']); ?></strong></article>
        </section>

        <section class="cm-panel cm-report-results">
          <div class="cm-panel-heading">
            <div><p class="cm-eyebrow">Resumen agrupado por <?php echo $reportFilters['agrupar'] === 'mes' ? 'mes' : ($reportFilters['agrupar'] === 'cliente' ? 'cliente' : 'tipo'); ?></p><h2>Totales del informe</h2></div>
            <span class="cm-badge"><?php echo count($reportGroups); ?> grupos</span>
          </div>
          <?php if (count($reportGroups) > 0): ?>
            <div class="cm-table-scroll cm-macro-summary-scroll">
              <table class="cm-macro-summary-table">
                <thead><tr><th>Agrupación</th><th>Movimientos</th><th>Volumen (m³)</th><th>Asignado (m³)</th><th>Pendiente (m³)</th><th>Despacho informado ($)</th><th>Costo estimado ($)</th></tr></thead>
                <tbody>
                  <?php foreach ($reportGroups as $group): ?>
                    <tr>
                      <td><?php echo concreto_estructura_escape($group['grupo']); ?></td>
                      <td class="cm-number"><?php echo (int) $group['cantidad_registros']; ?></td>
                      <td class="cm-number"><?php echo concreto_estructura_macro_numero($group['volumen']); ?></td>
                      <td class="cm-number"><?php echo concreto_estructura_macro_numero($group['volumen_asignado']); ?></td>
                      <td class="cm-number"><?php echo concreto_estructura_macro_numero($group['volumen_pendiente']); ?></td>
                      <td class="cm-number"><?php echo concreto_estructura_macro_dinero($group['despacho']); ?></td>
                      <td class="cm-number"><?php echo concreto_estructura_macro_dinero($group['costo_estimado']); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot>
                  <tr>
                    <th>Total</th>
                    <th class="cm-number"><?php echo (int) $reportSummary['cantidad_registros']; ?></th>
                    <th class="cm-number"><?php echo concreto_estructura_macro_numero($reportSummary['volumen']); ?></th>
                    <th class="cm-number"><?php echo concreto_estructura_macro_numero($reportSummary['volumen_asignado']); ?></th>
                    <th class="cm-number"><?php echo concreto_estructura_macro_numero($reportSummary['volumen_pendiente']); ?></th>
                    <th class="cm-number"><?php echo concreto_estructura_macro_dinero($reportSummary['despacho']); ?></th>
                    <th class="cm-number"><?php echo concreto_estructura_macro_dinero($reportSummary['costo_estimado']); ?></th>
                  </tr>
                </tfoot>
              </table>
            </div>
          <?php else: ?>
            <p class="cm-empty">No hay movimientos que coincidan con los filtros seleccionados.</p>
          <?php endif; ?>
        </section>

        <?php if (count($reportRowsFiltered) > 0): ?>
          <section class="cm-panel">
            <div class="cm-panel-heading">
              <div><p class="cm-eyebrow">Trazabilidad</p><h2>Detalle de movimientos</h2></div>
              <span class="cm-badge"><?php echo count($reportRowsFiltered); ?> filas</span>
            </div>
            <div class="cm-table-scroll cm-report-detail-scroll">
              <table class="cm-macro-summary-table">
                <thead><tr><th>Fecha</th><th>Boleta</th><th>Cliente</th><th>Tipo</th><th>Volumen (m³)</th><th>Facturado ($/m³)</th><th>Despacho ($)</th><th>Estructura</th><th>Estándar ($/m³)</th><th>Estado</th><th>Costo estimado ($)</th></tr></thead>
                <tbody>
                  <?php foreach ($reportRowsFiltered as $detail): ?>
                    <tr>
                      <td><?php echo concreto_estructura_escape($detail['fecha'] ?? '—'); ?></td>
                      <td><?php echo concreto_estructura_escape(($detail['boleta'] ?? '') !== '' ? $detail['boleta'] : 'Fila ' . (int) ($detail['fila_origen'] ?? 0)); ?></td>
                      <td><?php echo concreto_estructura_escape($detail['cliente'] ?? '—'); ?></td>
                      <td><?php echo concreto_estructura_escape($detail['tipo_concreto'] ?? '—'); ?></td>
                      <td class="cm-number"><?php echo concreto_estructura_macro_numero($detail['cantidad']); ?></td>
                      <td class="cm-number"><?php echo concreto_estructura_macro_dinero($detail['precio_facturado']); ?></td>
                      <td class="cm-number"><?php echo concreto_estructura_macro_dinero($detail['monto_despacho'] ?? null); ?></td>
                      <td><?php echo concreto_estructura_escape($detail['estructura_asignada'] !== '' ? $detail['estructura_asignada'] : '—'); ?></td>
                      <td class="cm-number"><?php echo concreto_estructura_macro_dinero($detail['precio_estandar']); ?></td>
                      <td><span class="cm-price-status cm-price-status--<?php echo concreto_estructura_escape($detail['estado_asignacion']); ?>"><?php echo concreto_estructura_escape(concreto_estructura_validacion_precio($detail['estado_asignacion'])); ?></span></td>
                      <td class="cm-number"><?php echo concreto_estructura_macro_dinero($detail['costo_total_componentes']); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($vista === 'adicionales' && $loadError === ''): ?>
    <section class="cm-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Catálogo de referencia</p><h2>Precios manejados</h2></div>
        <span class="cm-badge"><?php echo count($preciosAdicionales); ?> adicionales</span>
      </div>
      <p class="cm-help">
        Estos valores centralizan los precios compartidos. Acelerante y microfibra ya se consultan desde este catálogo en los cálculos de 250AC/250ACF;
        los demás cargos se incorporarán a los cálculos cuando definamos cómo se asignan por boleta.
      </p>
      <?php if ($esAdministrador): ?>
        <form id="cm-additional-prices-form" method="post">
          <input type="hidden" name="csrf" value="<?php echo concreto_estructura_escape($_SESSION['concreto_estructura_csrf']); ?>">
          <input type="hidden" name="guardar_precios_adicionales" value="1">
          <div class="cm-table-scroll cm-cost-table-scroll">
            <table class="cm-cost-table">
              <thead><tr><th>Adicional</th><th>Precio manejado (USD)</th><th>Última actualización</th><th>Actualizado por</th></tr></thead>
              <tbody>
                <?php foreach ($preciosAdicionales as $additionalPrice): ?>
                  <tr>
                    <td><?php echo concreto_estructura_escape($additionalPrice['nombre']); ?></td>
                    <td>
                      <label class="cm-sr-only" for="additional-price-<?php echo concreto_estructura_escape($additionalPrice['codigo']); ?>">
                        Precio de <?php echo concreto_estructura_escape($additionalPrice['nombre']); ?> en USD
                      </label>
                      <input id="additional-price-<?php echo concreto_estructura_escape($additionalPrice['codigo']); ?>"
                             type="number" min="0" step="0.0001"
                             name="precios_adicionales[<?php echo concreto_estructura_escape($additionalPrice['codigo']); ?>]"
                             value="<?php echo concreto_estructura_escape(number_format((float) $additionalPrice['precio_usd'], 4, '.', '')); ?>"
                             required>
                    </td>
                    <td><?php echo concreto_estructura_escape($additionalPrice['actualizado_en']); ?></td>
                    <td><?php echo concreto_estructura_escape($additionalPrice['actualizado_por']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div class="cm-cost-save"><button type="submit">Guardar precios</button></div>
        </form>
      <?php else: ?>
        <div class="cm-table-scroll cm-cost-table-scroll">
          <table class="cm-cost-table">
            <thead><tr><th>Adicional</th><th>Precio manejado (USD)</th><th>Última actualización</th></tr></thead>
            <tbody>
              <?php foreach ($preciosAdicionales as $additionalPrice): ?>
                <tr>
                  <td><?php echo concreto_estructura_escape($additionalPrice['nombre']); ?></td>
                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($additionalPrice['precio_usd'])); ?></td>
                  <td><?php echo concreto_estructura_escape($additionalPrice['actualizado_en']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="cm-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Auditoría</p><h2>Historial de precios</h2></div>
        <span class="cm-badge"><?php echo count($historialPreciosAdicionales); ?> cambios recientes</span>
      </div>
      <?php if (count($historialPreciosAdicionales) > 0): ?>
        <div class="cm-table-scroll cm-cost-history-scroll">
          <table class="cm-cost-table">
            <thead><tr><th>Fecha</th><th>Adicional</th><th>Valor anterior (USD)</th><th>Valor nuevo (USD)</th><th>Modificado por</th></tr></thead>
            <tbody>
              <?php foreach ($historialPreciosAdicionales as $change): ?>
                <tr>
                  <td><?php echo concreto_estructura_escape($change['fecha_cambio']); ?></td>
                  <td><?php echo concreto_estructura_escape($change['nombre']); ?></td>
                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($change['valor_anterior'])); ?></td>
                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($change['valor_nuevo'])); ?></td>
                  <td><?php echo concreto_estructura_escape($change['editado_por']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="cm-empty">Aún no se han modificado los precios de referencia.</p>
      <?php endif; ?>
    </section>
    <p class="cm-note"><strong>Alcance:</strong> los cambios de precio quedan auditados. No todos los adicionales se agregan automáticamente a los despachos; su aplicación dependerá de las reglas que definamos por boleta.</p>
  <?php endif; ?>

  <?php if ($esAdministrador && $vista === 'costos'): ?>
    <section class="cm-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Nueva versión</p><h2>Importar libro de estructuras</h2></div>
        <span class="cm-badge">Solo administradores</span>
      </div>
      <form class="cm-cost-upload" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?php echo concreto_estructura_escape($_SESSION['concreto_estructura_csrf']); ?>">
        <label for="archivo_estructuras">Libro Excel con la hoja RESUMEN CONCRETO</label>
        <div class="cm-cost-upload-actions">
          <input id="archivo_estructuras" name="archivo_estructuras" type="file" accept=".xlsx,.xlsm" required>
          <button type="submit" name="importar_estructuras" value="1">Importar nueva versión</button>
        </div>
      </form>
      <p class="cm-help">Se conserva una estructura por tipo, tomando la aparición más reciente del libro y aplicándola como muestra a todos los meses. Los metros cúbicos no se importan y las versiones anteriores se conservan.</p>
    </section>

    <?php if ($versionActiva !== null): ?>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Nueva estructura</p><h2>Agregar estructura de costo</h2></div>
          <span class="cm-badge">Versión activa #<?php echo (int) $versionActiva['id']; ?></span>
        </div>
        <p class="cm-help">Completa el código del tipo de concreto, los siete componentes y el precio unitario. La estructura se aplicará a todos los meses de esta versión.</p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?php echo concreto_estructura_escape($_SESSION['concreto_estructura_csrf']); ?>">
          <input type="hidden" name="agregar_estructura" value="1">
          <input type="hidden" name="version_id" value="<?php echo (int) $versionActiva['id']; ?>">
          <div class="cm-new-structure-grid">
            <label class="cm-new-structure-type">Código del tipo de concreto
              <input type="text" name="nueva_estructura[tipo_concreto]" maxlength="80" placeholder="RCC280P" required>
            </label>
            <?php foreach (array_merge($costComponentCodes, array('P_UNITARIO')) as $code): ?>
              <?php
              $recordType = $code === 'P_UNITARIO' ? 'precio_unitario' : 'componente';
              $label = concreto_estructura_partida_nombre(array(
                  'tipo_registro' => $recordType,
                  'codigo' => $code,
                  'nombre' => $code
              ));
              ?>
              <label><?php echo concreto_estructura_escape($label); ?> (USD/m³)
                <input type="number" name="nueva_estructura[valores][<?php echo concreto_estructura_escape($code); ?>]" min="0" step="0.0001" required>
              </label>
            <?php endforeach; ?>
          </div>
          <div class="cm-cost-save"><button type="submit">Agregar estructura</button></div>
        </form>
      </section>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($vista === 'costos' && $versionSeleccionada !== null): ?>
    <section class="cm-panel">
      <div class="cm-panel-heading">
        <div>
          <p class="cm-eyebrow">Libro fuente</p>
          <h2><?php echo concreto_estructura_escape($versionSeleccionada['archivo_origen']); ?></h2>
        </div>
        <span class="cm-badge"><?php echo concreto_estructura_activa($versionSeleccionada['activa']) ? 'Versión activa' : 'Versión histórica · solo lectura'; ?></span>
      </div>
      <p class="cm-help">
        Versión #<?php echo (int) $versionSeleccionada['id']; ?> · Importada <?php echo concreto_estructura_escape($versionSeleccionada['fecha_carga']); ?>.
        <?php if (!$editable): ?>Los valores de versiones anteriores se conservan para consulta y no se pueden editar.<?php endif; ?>
      </p>
      <form class="cm-cost-filters" method="get">
        <input type="hidden" name="vista" value="costos">
        <label>Versión del libro
          <select name="version">
            <?php foreach ($versiones as $version): ?>
              <option value="<?php echo (int) $version['id']; ?>" <?php echo (int) $version['id'] === $versionId ? 'selected' : ''; ?>>
                #<?php echo (int) $version['id']; ?> · <?php echo concreto_estructura_escape($version['archivo_origen']); ?><?php echo concreto_estructura_activa($version['activa']) ? ' · activa' : ''; ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Tipo de concreto
          <select name="tipo">
            <option value="">Todos los tipos</option>
            <?php foreach ($types as $type): ?>
              <option value="<?php echo concreto_estructura_escape($type['tipo_concreto']); ?>" <?php echo $typeFilter === $type['tipo_concreto'] ? 'selected' : ''; ?>>
                <?php echo concreto_estructura_escape(concreto_estructura_tipo_nombre($type['tipo_concreto'])); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="cm-filter-actions"><button type="submit">Aplicar filtros</button></div>
      </form>
    </section>

    <?php if (count($groups) > 0): ?>
      <section class="cm-cost-groups" aria-label="Estructuras de costo por período">
        <?php foreach ($groups as $group): ?>
          <article class="cm-panel cm-cost-group">
            <div class="cm-panel-heading">
              <div><p class="cm-eyebrow"><?php echo concreto_estructura_escape($group['period_label']); ?></p><h2><?php echo concreto_estructura_escape($group['label']); ?></h2></div>
              <span class="cm-badge">Valores por m³ · USD</span>
            </div>
            <?php if ($editable && $group['period_label'] !== 'Muestra aplicable a todos los meses'): ?>
              <form method="post" class="cm-cost-save">
                <input type="hidden" name="csrf" value="<?php echo concreto_estructura_escape($_SESSION['concreto_estructura_csrf']); ?>">
                <input type="hidden" name="marcar_estructura_global" value="1">
                <input type="hidden" name="version_id" value="<?php echo (int) $versionId; ?>">
                <input type="hidden" name="anio" value="<?php echo (int) $group['records'][0]['anio']; ?>">
                <input type="hidden" name="mes" value="<?php echo (int) $group['records'][0]['mes']; ?>">
                <input type="hidden" name="tipo_concreto" value="<?php echo concreto_estructura_escape($group['records'][0]['tipo_concreto']); ?>">
                <button type="submit">Marcar esta muestra para todos los meses</button>
              </form>
            <?php endif; ?>
            <?php if ($editable): ?>
              <form method="post" class="cm-cost-editor">
                <input type="hidden" name="csrf" value="<?php echo concreto_estructura_escape($_SESSION['concreto_estructura_csrf']); ?>">
                <input type="hidden" name="guardar_estructuras" value="1">
                <input type="hidden" name="version_id" value="<?php echo (int) $versionId; ?>">
                <input type="hidden" name="tipo" value="<?php echo concreto_estructura_escape($typeFilter); ?>">
            <?php endif; ?>
            <div class="cm-table-scroll cm-cost-table-scroll">
              <table class="cm-cost-table">
                <thead><tr><th>Componente</th><th>Valor unitario</th><th>Unidad</th></tr></thead>
                <tbody>
                  <?php foreach ($group['records'] as $record): ?>
                    <tr class="<?php echo $record['tipo_registro'] === 'precio_unitario' ? 'cm-cost-unit-price' : ''; ?>">
                      <td><?php echo concreto_estructura_escape(concreto_estructura_partida_nombre($record)); ?></td>
                      <td class="cm-number">
                        <?php if ($editable): ?>
                          <label class="cm-sr-only" for="costo-<?php echo (int) $record['id']; ?>">Valor de <?php echo concreto_estructura_escape(concreto_estructura_partida_nombre($record)); ?></label>
                          <input id="costo-<?php echo (int) $record['id']; ?>" type="number" min="0" step="0.0001" name="valores[<?php echo (int) $record['id']; ?>]" value="<?php echo number_format((float) $record['valor_unitario'], 4, '.', ''); ?>" required>
                        <?php else: ?>
                          <?php echo concreto_estructura_escape(concreto_estructura_monto($record['valor_unitario'])); ?>
                        <?php endif; ?>
                      </td>
                      <td>USD/m³</td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php if ($editable): ?>
                <div class="cm-cost-save"><button type="submit">Guardar cambios</button></div>
              </form>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </section>
    <?php else: ?>
      <div class="cm-panel cm-empty">No hay estructuras para los filtros seleccionados en este libro.</div>
    <?php endif; ?>

    <?php if (count($history) > 0): ?>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Auditoría</p><h2>Últimos cambios de esta versión</h2></div>
          <span class="cm-badge"><?php echo count($history); ?> registros</span>
        </div>
        <div class="cm-table-scroll cm-cost-history-scroll">
          <table>
            <thead><tr><th>Fecha</th><th>Tipo</th><th>Partida</th><th>Anterior</th><th>Nuevo</th><th>Editor</th></tr></thead>
            <tbody>
              <?php foreach ($history as $change): ?>
                <tr>
                  <td><?php echo concreto_estructura_escape($change['fecha_cambio']); ?></td>
                  <td><?php echo concreto_estructura_escape(concreto_estructura_tipo_nombre($change['tipo_concreto'])); ?></td>
                  <td><?php echo concreto_estructura_escape($change['nombre']); ?></td>
                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_monto($change['valor_anterior'])); ?></td>
                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_monto($change['valor_nuevo'])); ?></td>
                  <td><?php echo concreto_estructura_escape($change['editado_por']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>
  <?php elseif ($vista === 'costos' && $loadError === ''): ?>
    <section class="cm-panel cm-empty-state">
      <h2>Aún no hay estructuras guardadas</h2>
      <p><?php echo $esAdministrador ? 'Importa el libro de precios unitarios para guardar la primera versión.' : 'Una persona administradora debe importar el libro de estructuras de costo.'; ?></p>
    </section>
  <?php endif; ?>

  <?php if ($vista === 'macro'): ?>
    <?php if ($macroImportacion === null): ?>
      <section class="cm-panel cm-empty-state">
        <h2>Aún no hay datos de Macro importados</h2>
        <p>Cuando se importe la Macro de concreto, sus movimientos aparecerán aquí.</p>
      </section>
    <?php else: ?>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div>
            <p class="cm-eyebrow">Consulta · lote más reciente</p>
            <h2><?php echo concreto_estructura_escape($macroImportacion['archivo_movimientos']); ?></h2>
          </div>
          <span class="cm-badge">Importación #<?php echo (int) $macroImportacion['id']; ?></span>
        </div>
        <p class="cm-help">
          Cargada <?php echo concreto_estructura_escape($macroImportacion['fecha_carga']); ?> ·
          <?php echo (int) $macroImportacion['cantidad_registros']; ?> movimientos.
          Se consulta únicamente este lote, sin sumar importaciones históricas.
        </p>
        <p class="cm-help">
          El resumen por tipo incluye solo filas cuyo concepto es CONCRETO; el despacho no incluye descuentos ni recargos.
          Los abonos, descuentos y otros movimientos se muestran por separado porque la Macro no los asocia de forma directa a un tipo.
          Los valores en $ y Bs se conservan como aparecen en el archivo, sin conversión ni suma entre monedas.
          El saldo por cancelar solo se muestra si está informado en las filas.
        </p>
      </section>

      <?php if (count($macroPorTipo) > 0): ?>
        <section class="cm-panel">
          <div class="cm-panel-heading">
            <div><p class="cm-eyebrow">Despachos de concreto</p><h2>Resumen mensual por tipo</h2></div>
            <span class="cm-badge"><?php echo count($macroPorTipo); ?> grupos</span>
          </div>
          <div class="cm-table-scroll cm-macro-summary-scroll">
            <table class="cm-macro-summary-table">
              <thead><tr><th>Mes</th><th>Tipo en Macro</th><th>Filas</th><th>Volumen (m³)</th><th>Despacho ($)</th><th>Detalle</th></tr></thead>
              <tbody>
                <?php foreach ($macroPorTipo as $group): ?>
                  <tr>
                    <td><?php echo concreto_estructura_escape($group['periodo']); ?></td>
                    <td><?php echo concreto_estructura_escape($group['tipo']); ?></td>
                    <td class="cm-number"><?php echo (int) $group['cantidad_registros']; ?></td>
                    <td class="cm-number"><?php echo concreto_estructura_macro_numero($group['totales']['cantidad']); ?></td>
                    <td class="cm-number"><?php echo concreto_estructura_macro_numero($group['totales']['monto_despacho'], '$ '); ?></td>
                    <td>
                      <details class="cm-macro-details">
                        <summary>Ver <?php echo (int) $group['cantidad_registros']; ?> filas</summary>
                        <?php echo concreto_estructura_macro_detalles($group['filas']); ?>
                      </details>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      <?php endif; ?>

      <?php if (count($macroOtros) > 0): ?>
        <section class="cm-panel">
          <div class="cm-panel-heading">
            <div><p class="cm-eyebrow">Sin tipo de concreto asociado</p><h2>Abonos y otros movimientos</h2></div>
            <span class="cm-badge"><?php echo count($macroOtros); ?> grupos</span>
          </div>
          <div class="cm-table-scroll cm-macro-summary-scroll">
            <table class="cm-macro-summary-table cm-macro-other-table">
              <thead><tr><th>Mes</th><th>Concepto</th><th>Filas</th><th>Despacho ($)</th><th>Abono ($)</th><th>Abono (Bs)</th><th>Por cancelar ($)</th><th>Detalle</th></tr></thead>
              <tbody>
                <?php foreach ($macroOtros as $group): ?>
                  <tr>
                    <td><?php echo concreto_estructura_escape($group['periodo']); ?></td>
                    <td><?php echo concreto_estructura_escape($group['concepto']); ?></td>
                    <td class="cm-number"><?php echo (int) $group['cantidad_registros']; ?></td>
                    <td class="cm-number"><?php echo $group['disponibles']['monto_despacho'] ? concreto_estructura_macro_numero($group['totales']['monto_despacho'], '$ ') : '—'; ?></td>
                    <td class="cm-number"><?php echo $group['disponibles']['monto_abono'] ? concreto_estructura_macro_numero($group['totales']['monto_abono'], '$ ') : '—'; ?></td>
                    <td class="cm-number"><?php echo $group['disponibles']['monto_abono_bs'] ? concreto_estructura_macro_numero($group['totales']['monto_abono_bs'], 'Bs ') : '—'; ?></td>
                    <td class="cm-number"><?php echo $group['disponibles']['por_cancelar'] ? concreto_estructura_macro_numero($group['totales']['por_cancelar'], '$ ') : '—'; ?></td>
                    <td>
                      <details class="cm-macro-details">
                        <summary>Ver <?php echo (int) $group['cantidad_registros']; ?> filas</summary>
                        <?php echo concreto_estructura_macro_detalles($group['filas']); ?>
                      </details>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      <?php endif; ?>

      <?php if (count($macroPorTipo) === 0 && count($macroOtros) === 0): ?>
        <section class="cm-panel cm-empty">La última importación no contiene movimientos para mostrar.</section>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($vista === 'volumen-mensual'): ?>
    <?php if ($macroImportacion === null): ?>
      <section class="cm-panel cm-empty-state">
        <h2>Aún no hay datos de Macro importados</h2>
        <p>Cuando se importe la Macro de concreto, aquí aparecerá el volumen despachado por mes.</p>
      </section>
    <?php else: ?>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div>
            <p class="cm-eyebrow">Importación más reciente · #<?php echo (int) $macroImportacion['id']; ?></p>
            <h2><?php echo concreto_estructura_escape($macroImportacion['archivo_movimientos']); ?></h2>
          </div>
          <span class="cm-badge">Total: <?php echo concreto_estructura_macro_numero($macroVolumenTotalMensual); ?> m³</span>
        </div>
        <p class="cm-help">
          Cargada <?php echo concreto_estructura_escape($macroImportacion['fecha_carga']); ?>.
          Se incluyen únicamente las filas con concepto CONCRETO; no se suman abonos ni otros movimientos.
        </p>
        <?php if (count($macroVolumenMensual) > 0): ?>
          <div class="cm-table-scroll cm-macro-summary-scroll">
            <table class="cm-macro-summary-table">
              <thead><tr><th>Mes</th><th>Filas de concreto</th><th>Volumen total (m³)</th></tr></thead>
              <tbody>
                <?php foreach ($macroVolumenMensual as $monthGroup): ?>
                  <tr>
                    <td><?php echo concreto_estructura_escape($monthGroup['periodo']); ?></td>
                    <td class="cm-number"><?php echo (int) $monthGroup['cantidad_registros']; ?></td>
                    <td class="cm-number"><?php echo concreto_estructura_macro_numero($monthGroup['volumen']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="2">Sumatoria del lote</th>
                  <th class="cm-number"><?php echo concreto_estructura_macro_numero($macroVolumenTotalMensual); ?> m³</th>
                </tr>
              </tfoot>
            </table>
          </div>
        <?php else: ?>
          <p class="cm-empty">La última importación no contiene filas de concreto con volumen numérico.</p>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($vista === 'calculo-adicionales'): ?>
    <?php if ($macroImportacion === null): ?>
      <section class="cm-panel cm-empty-state">
        <h2>Aún no hay datos de Macro importados</h2>
        <p>Cuando se importe la Macro de concreto, aquí aparecerán los cargos adicionales registrados.</p>
      </section>
    <?php else: ?>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div>
            <p class="cm-eyebrow">Importación más reciente · #<?php echo (int) $macroImportacion['id']; ?></p>
            <h2><?php echo concreto_estructura_escape($macroImportacion['archivo_movimientos']); ?></h2>
          </div>
          <span class="cm-badge">Cargos registrados: <?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroAdicionalesTotalGeneral)); ?></span>
        </div>
        <p class="cm-help">
          Cargada <?php echo concreto_estructura_escape($macroImportacion['fecha_carga']); ?>.
          Se suman los importes de despacho de los conceptos seleccionados desde el 11/11/2026.
          Son montos reales de Macro; no se recalculan con los precios del catálogo.
        </p>
        <?php if (count($macroAdicionalesMensuales) > 0): ?>
          <div class="cm-table-scroll cm-macro-summary-scroll">
            <table class="cm-macro-summary-table">
              <thead>
                <tr>
                  <th>Adicional</th>
                  <?php foreach ($macroAdicionalesMensuales as $monthGroup): ?>
                    <th><?php echo concreto_estructura_escape($monthGroup['periodo']); ?> (USD)</th>
                  <?php endforeach; ?>
                  <th>Total del período (USD)</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($macroAdicionalesEtiquetas as $code => $label): ?>
                  <tr>
                    <td><?php echo concreto_estructura_escape($label); ?></td>
                    <?php foreach ($macroAdicionalesMensuales as $monthGroup): ?>
                      <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($monthGroup['montos'][$code])); ?></td>
                    <?php endforeach; ?>
                    <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroAdicionalesTotales[$code])); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th>Total de adicionales</th>
                  <?php foreach ($macroAdicionalesMensuales as $monthGroup): ?>
                    <th class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($monthGroup['total'])); ?></th>
                  <?php endforeach; ?>
                  <th class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroAdicionalesTotalGeneral)); ?></th>
                </tr>
              </tfoot>
            </table>
          </div>
        <?php else: ?>
          <p class="cm-empty">La última importación no contiene cargos de estos tipos desde el 11/11/2026.</p>
        <?php endif; ?>
      </section>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div>
            <p class="cm-eyebrow">Estimación según la mezcla · desde el 11/11/2026</p>
            <h2>Hidrófugo, microfibra, macrofibra y acelerante</h2>
          </div>
          <span class="cm-badge">Total calculado: <?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroMezclaAdicionalTotal)); ?></span>
        </div>
        <p class="cm-help">
          Se multiplica el precio unitario vigente del catálogo por los m³ de cada mezcla.
          Los modificadores H, P, M/MF y AC agregan hidrófugo, macrofibra, microfibra y acelerante, respectivamente.
          Esta estimación se muestra aparte de los cargos reales registrados en Macro.
        </p>
        <?php if (count($macroMezclaAdicionalMensual) > 0): ?>
          <div class="cm-table-scroll cm-macro-summary-scroll">
            <table class="cm-macro-summary-table">
              <thead>
                <tr>
                  <th rowspan="2">Adicional</th>
                  <th rowspan="2">Precio unitario ($/m³)</th>
                  <?php foreach ($macroMezclaAdicionalMensual as $monthGroup): ?>
                    <th colspan="2"><?php echo concreto_estructura_escape($monthGroup['periodo']); ?></th>
                  <?php endforeach; ?>
                  <th rowspan="2">Volumen período (m³)</th>
                  <th rowspan="2">Total calculado ($)</th>
                </tr>
                <tr>
                  <?php foreach ($macroMezclaAdicionalMensual as $monthGroup): ?>
                    <th>Volumen (m³)</th>
                    <th>Importe ($)</th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($macroMezclaAdicionalEtiquetas as $code => $label): ?>
                  <tr>
                    <td><?php echo concreto_estructura_escape($label); ?></td>
                    <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($additionalPricesByCode[$code])); ?></td>
                    <?php foreach ($macroMezclaAdicionalMensual as $monthGroup): ?>
                      <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_numero($monthGroup['volumenes'][$code])); ?></td>
                      <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($monthGroup['montos'][$code])); ?></td>
                    <?php endforeach; ?>
                    <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_numero($macroMezclaAdicionalVolumenes[$code])); ?></td>
                    <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroMezclaAdicionalMontos[$code])); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="2">Total calculado</th>
                  <?php foreach ($macroMezclaAdicionalMensual as $monthGroup): ?>
                    <th>—</th>
                    <th class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($monthGroup['total'])); ?></th>
                  <?php endforeach; ?>
                  <th>—</th>
                  <th class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroMezclaAdicionalTotal)); ?></th>
                </tr>
              </tfoot>
            </table>
          </div>
        <?php else: ?>
          <p class="cm-empty">La última importación no contiene mezclas con estos adicionales desde el 11/11/2026.</p>
        <?php endif; ?>
        <?php if (count($macroMezclaTiposNoReconocidos) > 0): ?>
          <p class="cm-help">
            No se calcularon estos tipos de mezcla porque no se reconoció su código:
            <?php $unknownTypeIndex = 0; ?>
            <?php foreach ($macroMezclaTiposNoReconocidos as $type => $volume): ?>
              <?php $unknownTypeIndex++; ?>
              <?php echo concreto_estructura_escape($type); ?> (<?php echo concreto_estructura_escape(concreto_estructura_macro_numero($volume)); ?> m³)<?php echo $unknownTypeIndex < count($macroMezclaTiposNoReconocidos) ? ', ' : ''; ?>
            <?php endforeach; ?>
          </p>
        <?php endif; ?>
      </section>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div>
            <p class="cm-eyebrow">Total consolidado</p>
            <h2>Total entre todos los adicionales</h2>
          </div>
          <span class="cm-badge"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroResumenAdicionalTotalGeneral)); ?></span>
        </div>
        <p class="cm-help">Suma los cargos reales de Macro y los adicionales calculados según el tipo de mezcla. El detalle de los nueve rubros y sus fórmulas está en la pestaña Resumen de adicionales.</p>
      </section>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($vista === 'resumen-adicionales'): ?>
    <?php if ($macroImportacion === null): ?>
      <section class="cm-panel cm-empty-state">
        <h2>Aún no hay datos de Macro importados</h2>
        <p>Cuando se importe la Macro de concreto, aquí aparecerá el resumen de los nueve adicionales.</p>
      </section>
    <?php else: ?>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div>
            <p class="cm-eyebrow">Importación más reciente · #<?php echo (int) $macroImportacion['id']; ?> · desde el 11/11/2026</p>
            <h2><?php echo concreto_estructura_escape($macroImportacion['archivo_movimientos']); ?></h2>
          </div>
          <span class="cm-badge">Total de todos los adicionales: <?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroResumenAdicionalTotalGeneral)); ?></span>
        </div>
        <p class="cm-help">
          Los recargos se suman desde sus montos reales en Macro; hidrófugo, microfibra, macrofibra y acelerante se calculan con precio unitario × m³.
          Servicio y adicional de bombeadora se desglosan entre sí para no duplicar el monto real.
          Códigos reconocidos: H (hidrófugo), P (macrofibra), M/MF (microfibra), AC (acelerante), ACF (acelerante + microfibra).
        </p>
        <?php if (count($macroResumenAdicionalMensual) > 0): ?>
          <div class="cm-table-scroll cm-macro-summary-scroll">
            <table class="cm-macro-summary-table">
              <thead>
                <tr>
                  <th>Adicional</th>
                  <th>Fórmula aplicada</th>
                  <th>Tarifa base</th>
                  <?php foreach ($macroResumenAdicionalMensual as $monthGroup): ?>
                    <th><?php echo concreto_estructura_escape($monthGroup['periodo']); ?> (USD)</th>
                  <?php endforeach; ?>
                  <th>Total del período (USD)</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($macroResumenAdicionalCodes as $code): ?>
                  <tr>
                    <td><?php echo concreto_estructura_escape($macroResumenAdicionalEtiquetas[$code]); ?></td>
                    <td><?php echo concreto_estructura_escape($macroResumenAdicionalFormulas[$code]); ?></td>
                    <td class="cm-number">
                      <?php if (in_array($code, array('HIDROFUGO', 'MICROFIBRA', 'MACROFIBRA', 'ACELERANTE'), true)): ?>
                        <?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($additionalPricesByCode[$code])); ?>/m³
                      <?php elseif ($code === 'SERVICIO_BOMBEADORA' || $code === 'ADICIONAL_BOMBEADORA'): ?>
                        <?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($additionalPricesByCode['SERVICIO_BOMBEO'])); ?>/unidad
                      <?php else: ?>
                        —
                      <?php endif; ?>
                    </td>
                    <?php foreach ($macroResumenAdicionalMensual as $monthGroup): ?>
                      <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($monthGroup['montos'][$code])); ?></td>
                    <?php endforeach; ?>
                    <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroResumenAdicionalTotales[$code])); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="3">TOTAL DE TODOS LOS ADICIONALES</th>
                  <?php foreach ($macroResumenAdicionalMensual as $monthGroup): ?>
                    <th class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($monthGroup['total'])); ?></th>
                  <?php endforeach; ?>
                  <th class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($macroResumenAdicionalTotalGeneral)); ?></th>
                </tr>
              </tfoot>
            </table>
          </div>
        <?php else: ?>
          <p class="cm-empty">La última importación no contiene adicionales identificables desde el 11/11/2026.</p>
        <?php endif; ?>
        <?php if (count($macroResumenAdicionalTiposNoReconocidos) > 0): ?>
          <p class="cm-help">
            No se calcularon estos tipos de mezcla porque no se reconoció su código:
            <?php $unknownTypeIndex = 0; ?>
            <?php foreach ($macroResumenAdicionalTiposNoReconocidos as $type => $volume): ?>
              <?php $unknownTypeIndex++; ?>
              <?php echo concreto_estructura_escape($type); ?> (<?php echo concreto_estructura_escape(concreto_estructura_macro_numero($volume)); ?> m³)<?php echo $unknownTypeIndex < count($macroResumenAdicionalTiposNoReconocidos) ? ', ' : ''; ?>
            <?php endforeach; ?>
          </p>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($vista === 'aplicados'): ?>
    <?php if ($macroImportacion === null): ?>
      <section class="cm-panel cm-empty-state">
        <h2>No hay datos de Macro importados</h2>
        <p>Cuando se importe la Macro de concreto, sus volúmenes se podrán asignar a las estructuras activas.</p>
      </section>
    <?php elseif ($versionActiva === null): ?>
      <section class="cm-panel cm-empty-state">
        <h2>No hay una estructura activa</h2>
        <p>Activa una versión de estructuras de costo para calcular los componentes por m³.</p>
      </section>
    <?php else: ?>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div>
            <p class="cm-eyebrow">Importación más reciente · versión activa #<?php echo (int) $versionActiva['id']; ?></p>
            <h2><?php echo concreto_estructura_escape($macroImportacion['archivo_movimientos']); ?></h2>
          </div>
          <span class="cm-badge">Importación #<?php echo (int) $macroImportacion['id']; ?></span>
        </div>
        <p class="cm-help">
          Volumen de concreto: <?php echo concreto_estructura_macro_numero($macroCostSummary['volumen_total']); ?> m³ ·
          asignado a estructura: <?php echo concreto_estructura_macro_numero($macroCostSummary['volumen_asignado']); ?> m³ ·
          pendiente de asignación: <?php echo concreto_estructura_macro_numero($macroCostSummary['volumen_pendiente']); ?> m³.
          El costo calculado de componentes es <?php echo $macroCostSummary['volumen_asignado'] != 0
              ? concreto_estructura_macro_dinero($macroCostSummary['costo_total'])
              : '—'; ?>.
        </p>
        <p class="cm-help">
          Se usa la estructura base por tipo y se agregan los suplementos reconocidos en la mezcla (H, P, M/MF, AC o ACF) con sus precios vigentes.
          La asignación normal exige coincidencia exacta entre tipo base y P. Unitario facturado (incluidos los adicionales). También se aplica la excepción autorizada para Ing. Rodrigo Yañes: 210N facturado a $145 se asigna a RCC210N($180) desde el 11/11/2026, conservando el precio facturado.
          Sin coincidencia, el volumen queda pendiente y se muestran las estructuras disponibles. El despacho real se muestra aparte, sin calcular margen.
        </p>
      </section>

      <?php if (count($macroCostGroups) > 0): ?>
        <section class="cm-panel">
          <div class="cm-panel-heading">
            <div><p class="cm-eyebrow">Asignación automática</p><h2>Volumen y componentes por mes y tipo</h2></div>
            <span class="cm-badge"><?php echo count($macroCostGroups); ?> grupos</span>
          </div>
          <div class="cm-table-scroll cm-macro-summary-scroll">
            <table class="cm-macro-summary-table cm-cost-calculation-table">
              <thead>
                <tr>
                  <th>Mes</th>
                  <th>Tipo en Macro</th>
                  <th>Asignación</th>
                  <th>Volumen (m³)</th>
                  <?php foreach ($costComponentCodes as $code): ?>
                    <th><?php echo concreto_estructura_escape(concreto_estructura_partida_nombre(array(
                        'tipo_registro' => 'componente',
                        'codigo' => $code,
                        'nombre' => $code
                    ))); ?> ($)</th>
                  <?php endforeach; ?>
                  <?php foreach ($additionalCostCodes as $code): ?>
                    <th><?php echo concreto_estructura_escape($macroMezclaAdicionalEtiquetas[$code] ?? $code); ?> ($)</th>
                  <?php endforeach; ?>
                  <th>Total costo estándar ($)</th>
                  <th>Precio estándar ($/m³)</th>
                  <th>Precio facturado ($/m³)</th>
                  <th>Validación</th>
                  <th>Despacho real ($)</th>
                  <th>Detalle</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($macroCostGroups as $group): ?>
                  <?php
                  $groupStatuses = array();
                  foreach ($group['validation_counts'] as $status => $count) {
                      if ($count > 0) {
                          $groupStatuses[] = $status;
                      }
                  }
                  $groupStatus = count($groupStatuses) === 1
                      ? $groupStatuses[0]
                      : (count($groupStatuses) > 1 ? 'mixto' : 'sin_precio');
                  $groupStatusLabel = $groupStatus === 'mixto'
                      ? 'Tarifas mixtas'
                      : concreto_estructura_validacion_precio($groupStatus);
                  ?>
                  <tr>
                    <td><?php echo concreto_estructura_escape($group['periodo']); ?></td>
                    <td><?php echo concreto_estructura_escape($group['tipo']); ?></td>
                    <td>
                      <?php if ($group['mapped']): ?>
                        <?php echo concreto_estructura_escape(concreto_estructura_tipo_nombre($group['structure_code'])); ?>
                      <?php elseif ($group['mapping_status'] === 'incompleta'): ?>
                        Estructura incompleta · faltan:
                        <?php
                        $missingNames = array_map(function ($code) {
                            return concreto_estructura_partida_nombre(array(
                                'tipo_registro' => 'componente',
                                'codigo' => $code,
                                'nombre' => $code
                            ));
                        }, $group['missing_components']);
                        echo concreto_estructura_escape(implode(', ', $missingNames));
                        ?>
                      <?php else: ?>
                        Pendiente · <?php echo concreto_estructura_escape($group['pending_reason']); ?>
                        <?php if (count($group['available_options']) > 0): ?>
                          <small class="cm-cost-available-options">Disponibles:
                            <?php foreach ($group['available_options'] as $optionIndex => $option): ?>
                              <?php echo concreto_estructura_escape(concreto_estructura_tipo_nombre($option['structure_code'])); ?>
                              (<?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($option['price'])); ?>/m³)<?php echo $optionIndex < count($group['available_options']) - 1 ? ' · ' : ''; ?>
                            <?php endforeach; ?>
                          </small>
                        <?php endif; ?>
                      <?php endif; ?>
                    </td>
                    <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_numero($group['volumen'])); ?></td>
                    <?php foreach ($costComponentCodes as $code): ?>
                      <td class="cm-number"><?php echo $group['mapped']
                          ? concreto_estructura_escape(concreto_estructura_macro_dinero($group['component_totals'][$code]))
                          : '—'; ?></td>
                    <?php endforeach; ?>
                    <?php foreach ($additionalCostCodes as $code): ?>
                      <td class="cm-number"><?php echo $group['mapped'] && $group['additional_totals'][$code] > 0
                          ? concreto_estructura_escape(concreto_estructura_macro_dinero($group['additional_totals'][$code]))
                          : '—'; ?></td>
                    <?php endforeach; ?>
                    <td class="cm-number"><?php echo $group['mapped']
                        ? concreto_estructura_escape(concreto_estructura_macro_dinero($group['costo_total']))
                        : '—'; ?></td>
                    <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($group['standard_unit_price'])); ?></td>
                    <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($group['precio_facturado_ponderado'])); ?></td>
                    <td><span class="cm-price-status cm-price-status--<?php echo concreto_estructura_escape($groupStatus); ?>"><?php echo concreto_estructura_escape($groupStatusLabel); ?></span></td>
                    <td class="cm-number"><?php echo $group['despacho_disponible']
                        ? concreto_estructura_escape(concreto_estructura_macro_dinero($group['despacho_total']))
                        : '—'; ?></td>
                    <td>
                      <details class="cm-macro-details">
                        <summary>Ver <?php echo (int) $group['cantidad_registros']; ?> despachos</summary>
                        <div class="cm-table-scroll cm-macro-detail-scroll">
                          <table class="cm-macro-detail-table cm-cost-applied-detail-table">
                            <thead>
                              <tr>
                                <th>Fecha</th><th>Boleta</th><th>Cliente</th><th>m³</th>
                                <?php foreach ($costComponentCodes as $code): ?>
                                  <th><?php echo concreto_estructura_escape(concreto_estructura_partida_nombre(array(
                                      'tipo_registro' => 'componente',
                                      'codigo' => $code,
                                      'nombre' => $code
                                  ))); ?> ($)</th>
                                <?php endforeach; ?>
                                <?php foreach ($additionalCostCodes as $code): ?>
                                  <th><?php echo concreto_estructura_escape($macroMezclaAdicionalEtiquetas[$code] ?? $code); ?> ($)</th>
                                <?php endforeach; ?>
                                <th>Total costo estándar ($)</th>
                                <th>Precio estándar ($/m³)</th>
                                <th>Precio facturado ($/m³)</th>
                                <th>Validación</th>
                                <th>Despacho real ($)</th>
                              </tr>
                            </thead>
                            <tbody>
                              <?php foreach ($group['filas'] as $detail): ?>
                                <tr>
                                  <td><?php echo concreto_estructura_escape($detail['fecha'] ?? '—'); ?></td>
                                  <td><?php echo concreto_estructura_escape(
                                      ($detail['boleta'] ?? '') !== '' ? $detail['boleta'] : 'Fila ' . (int) ($detail['fila_origen'] ?? 0)
                                  ); ?></td>
                                  <td><?php echo concreto_estructura_escape($detail['cliente'] ?? '—'); ?></td>
                                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_numero($detail['cantidad'])); ?></td>
                                  <?php foreach ($costComponentCodes as $code): ?>
                                    <td class="cm-number"><?php echo $detail['costos_componentes'][$code] !== null
                                        ? concreto_estructura_escape(concreto_estructura_macro_dinero($detail['costos_componentes'][$code]))
                                        : '—'; ?></td>
                                  <?php endforeach; ?>
                                  <?php foreach ($additionalCostCodes as $code): ?>
                                    <td class="cm-number"><?php echo $detail['costos_adicionales'][$code] !== null && $detail['costos_adicionales'][$code] > 0
                                        ? concreto_estructura_escape(concreto_estructura_macro_dinero($detail['costos_adicionales'][$code]))
                                        : '—'; ?></td>
                                  <?php endforeach; ?>
                                  <td class="cm-number"><?php echo $detail['costo_total_componentes'] !== null
                                      ? concreto_estructura_escape(concreto_estructura_macro_dinero($detail['costo_total_componentes']))
                                      : '—'; ?></td>
                                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($detail['precio_estandar'])); ?></td>
                                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($detail['precio_facturado'])); ?></td>
                                  <td><span class="cm-price-status cm-price-status--<?php echo concreto_estructura_escape($detail['validacion_precio']); ?>"><?php echo concreto_estructura_escape(concreto_estructura_validacion_precio($detail['validacion_precio'])); ?></span></td>
                                  <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_dinero($detail['monto_despacho'] ?? null)); ?></td>
                                </tr>
                              <?php endforeach; ?>
                            </tbody>
                          </table>
                        </div>
                      </details>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="3">Totales · costos solo para tipos asignados</th>
                  <th class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_macro_numero($macroCostSummary['volumen_total'])); ?></th>
                  <?php foreach ($costComponentCodes as $code): ?>
                    <td class="cm-number"><?php echo $macroCostSummary['volumen_asignado'] != 0
                        ? concreto_estructura_escape(concreto_estructura_macro_dinero($macroCostSummary['component_totals'][$code]))
                        : '—'; ?></td>
                  <?php endforeach; ?>
                  <?php foreach ($additionalCostCodes as $code): ?>
                    <td class="cm-number"><?php echo $macroCostSummary['additional_totals'][$code] > 0
                        ? concreto_estructura_escape(concreto_estructura_macro_dinero($macroCostSummary['additional_totals'][$code]))
                        : '—'; ?></td>
                  <?php endforeach; ?>
                  <td class="cm-number"><?php echo $macroCostSummary['volumen_asignado'] != 0
                      ? concreto_estructura_escape(concreto_estructura_macro_dinero($macroCostSummary['costo_total']))
                      : '—'; ?></td>
                  <td>—</td>
                  <td>—</td>
                  <td>—</td>
                  <td class="cm-number"><?php echo $macroCostSummary['despacho_disponible']
                      ? concreto_estructura_escape(concreto_estructura_macro_dinero($macroCostSummary['despacho_total']))
                      : '—'; ?></td>
                  <td>—</td>
                </tr>
              </tfoot>
            </table>
          </div>
        </section>
      <?php else: ?>
        <section class="cm-panel cm-empty">La última importación no contiene despachos de concreto con volumen distinto de cero.</section>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($vista === 'particulares'): ?>
    <?php if ($macroImportacion === null): ?>
      <section class="cm-panel cm-empty-state">
        <h2>No hay datos de Macro importados</h2>
        <p>Las estructuras particulares se detectan a partir del lote más reciente de la Macro de concreto.</p>
      </section>
    <?php elseif ($versionActiva === null): ?>
      <section class="cm-panel cm-empty-state">
        <h2>No hay una estructura de referencia activa</h2>
        <p>Importa o activa una versión de estructuras para comparar las tarifas por cliente.</p>
      </section>
    <?php else: ?>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div>
            <p class="cm-eyebrow">Comparación con referencia activa</p>
            <h2><?php echo concreto_estructura_escape($macroImportacion['archivo_movimientos']); ?></h2>
          </div>
          <span class="cm-badge"><?php echo count($macroParticulares); ?> tarifas comparadas</span>
        </div>
        <p class="cm-help">
          Importación #<?php echo (int) $macroImportacion['id']; ?> · versión de referencia #<?php echo (int) $versionActiva['id']; ?>.
          El precio ponderado (despacho ÷ m³) se compara con las estructuras del mismo tipo; las coincidencias y las excepciones se muestran para auditoría.
        </p>
        <p class="cm-help">
          <?php echo $macroParticularesResumen['coincidencia']; ?> coincidencias exactas ·
          <?php echo $macroParticularesResumen['asignacion_excepcional']; ?> asignación excepcional autorizada ·
          <?php echo $macroParticularesResumen['sin_coincidencia']; ?> sin coincidencia ·
          <?php echo $macroParticularesResumen['ambigua']; ?> ambiguas ·
          <?php echo $macroParticularesResumen['sin_estructura']; ?> sin estructura de referencia.
          Las excepciones no se asignan automáticamente.
        </p>
        <?php if (count($macroTiposSinReferencia) > 0): ?>
          <p class="cm-help">
            No se comparan estos tipos porque no tienen una estructura base activa:
            <?php echo concreto_estructura_escape(implode(', ', array_keys($macroTiposSinReferencia))); ?>.
          </p>
        <?php endif; ?>
      </section>

      <?php if (count($macroParticulares) > 0): ?>
        <section class="cm-cost-groups" aria-label="Tarifas por cliente y tipo">
          <?php foreach ($macroParticulares as $particular): ?>
            <?php
            $matchStatus = (string) $particular['estado_coincidencia'];
            $matchDescription = 'No existe una coincidencia exacta; se deja como excepción para revisión.';
            if ($matchStatus === 'coincidencia') {
                $matchDescription = 'Coincidencia exacta con ' . $particular['estructura_coincidente'] . '.';
            } elseif ($matchStatus === 'asignacion_excepcional') {
                $matchDescription = 'Asignación autorizada desde el 11/11/2026: ' .
                    concreto_estructura_macro_numero($particular['precio_particular'], '$ ') .
                    '/m³ facturados se calculan con ' . $particular['estructura_coincidente'] .
                    ' (P. Unitario estructural ' . concreto_estructura_macro_numero($particular['precio_estructura_especial'], '$ ') . '/m³).';
            } elseif ($matchStatus === 'ambigua') {
                $matchDescription = 'El precio coincide con ' . $particular['cantidad_coincidencias'] . ' estructuras; requiere revisión antes de asignar.';
            } elseif ($matchStatus === 'sin_estructura') {
                $matchDescription = 'No hay estructura de referencia activa para este tipo.';
            }
            ?>
            <article class="cm-panel cm-cost-group cm-cost-particular cm-cost-particular--<?php echo concreto_estructura_escape($matchStatus); ?>">
              <div class="cm-panel-heading">
                <div>
                  <p class="cm-eyebrow"><?php echo concreto_estructura_escape($particular['tipo_concreto']); ?> ·
                    <?php echo $matchStatus === 'coincidencia'
                        ? 'coincidencia exacta'
                        : ($matchStatus === 'asignacion_excepcional' ? 'asignación excepcional' : 'requiere revisión'); ?>
                  </p>
                  <h2><?php echo concreto_estructura_escape($particular['cliente']); ?></h2>
                </div>
                <span class="cm-badge"><?php echo concreto_estructura_macro_numero($particular['precio_particular'], '$ '); ?> / m³</span>
              </div>
              <p class="cm-help"><?php echo concreto_estructura_escape($matchDescription); ?></p>
              <p class="cm-help">
                <?php if ($matchStatus === 'asignacion_excepcional'): ?>
                  Estructura <?php echo concreto_estructura_escape($particular['componentes_codigo']); ?>:
                  <?php echo concreto_estructura_macro_numero($particular['precio_estructura_especial'], '$ '); ?>/m³ ·
                  Tarifa Macro: <?php echo concreto_estructura_macro_numero($particular['precio_particular'], '$ '); ?>/m³
                <?php elseif ($matchStatus === 'coincidencia'): ?>
                  Estructura <?php echo concreto_estructura_escape($particular['componentes_codigo']); ?> ·
                  Tarifa Macro: <?php echo concreto_estructura_macro_numero($particular['precio_particular'], '$ '); ?>/m³
                <?php else: ?>
                  Estructura base <?php echo concreto_estructura_escape($particular['componentes_codigo']); ?>:
                  <?php echo concreto_estructura_macro_numero($particular['precio_referencia'], '$ '); ?>/m³
                <?php endif; ?> ·
                <?php echo (int) $particular['cantidad_movimientos']; ?> filas ·
                <?php echo concreto_estructura_macro_numero($particular['cantidad_total']); ?> m³ ·
                Despacho: <?php echo concreto_estructura_macro_numero($particular['despacho_total'], '$ '); ?>
              </p>
              <div class="cm-table-scroll cm-cost-table-scroll">
                <table class="cm-cost-table">
                  <thead><tr><th>Componente</th><th>Valor unitario</th><th>Unidad</th></tr></thead>
                  <tbody>
                    <?php foreach ($particular['componentes'] as $component): ?>
                      <?php $isUnitPrice = $component['tipo_registro'] === 'precio_unitario'; ?>
                      <tr class="<?php echo $isUnitPrice ? 'cm-cost-unit-price' : ''; ?>">
                        <td><?php echo $isUnitPrice
                            ? ($matchStatus === 'asignacion_excepcional' ? 'P. Unitario de la estructura' : 'P. Unitario particular')
                            : concreto_estructura_escape(concreto_estructura_partida_nombre($component)); ?></td>
                        <td class="cm-number"><?php echo concreto_estructura_escape(concreto_estructura_monto(
                            $isUnitPrice && $matchStatus !== 'asignacion_excepcional'
                                ? $particular['precio_particular']
                                : $component['valor_unitario']
                        )); ?></td>
                        <td>USD/m³</td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <?php if (count($particular['filas']) > 0): ?>
                <details class="cm-macro-details cm-particular-source">
                  <summary>Ver <?php echo count($particular['filas']); ?> movimientos fuente</summary>
                  <?php echo concreto_estructura_macro_detalles($particular['filas']); ?>
                </details>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </section>
      <?php else: ?>
        <section class="cm-panel cm-empty">No se encontraron tarifas de concreto con cliente y tipo identificables en este lote.</section>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($vista === 'macro'): ?>
    <p class="cm-note"><strong>Solo consulta:</strong> esta sección muestra los movimientos importados de la Macro. No modifica la información original ni la cruza con las estructuras o sus costos.</p>
  <?php elseif ($vista === 'volumen-mensual'): ?>
    <p class="cm-note"><strong>Alcance:</strong> el volumen se calcula sumando la cantidad de las filas con concepto CONCRETO de la última importación, agrupadas por mes y año.</p>
  <?php elseif ($vista === 'calculo-adicionales'): ?>
    <p class="cm-note"><strong>Alcance:</strong> los recargos se suman con sus montos reales registrados en Macro; hidrófugo, microfibra, macrofibra y acelerante se estiman multiplicando los m³ de cada mezcla por el precio vigente del catálogo. Ambos cálculos abarcan movimientos desde el 11/11/2026 y se muestran por separado.</p>
  <?php elseif ($vista === 'resumen-adicionales'): ?>
    <p class="cm-note"><strong>Fórmulas:</strong> los recargos usan la suma de despacho de Macro; los adicionales por mezcla usan precio vigente × m³; bombeo se desglosa con MIN(monto real, tarifa × unidades) y MAX(0, monto real − tarifa × unidades). El total suma los nueve rubros sin duplicar la bombeadora.</p>
  <?php elseif ($vista === 'resumen-total'): ?>
    <p class="cm-note"><strong>Alcance:</strong> se calcula desde una sola importación de Macro y la versión de estructuras seleccionada. Los costos solo se suman cuando hay coincidencia exacta o una asignación especial autorizada; el volumen pendiente se informa, no se estima. TOTAL REAL queda pendiente mientras existan costos, importes o códigos sin resolver.</p>
  <?php elseif ($vista === 'informes'): ?>
    <p class="cm-note"><strong>Alcance:</strong> cada informe consulta una sola importación de Macro y la versión activa de estructuras. El costo estimado incluye solo movimientos asignados; el despacho informado se mantiene separado y no se calcula margen.</p>
  <?php elseif ($vista === 'particulares'): ?>
    <p class="cm-note"><strong>Alcance:</strong> las estructuras particulares son vistas generadas desde la última Macro y la versión activa. Solo sustituyen el P. Unitario; las partidas restantes se muestran como referencia y no cambian la estructura general.</p>
  <?php elseif ($vista === 'aplicados'): ?>
    <p class="cm-note"><strong>Alcance:</strong> este cálculo se genera al consultar, usando la última importación de Macro y la versión activa de estructuras. No modifica las boletas ni guarda importes calculados; las tarifas reales de despacho se muestran aparte y no se calcula margen.</p>
  <?php elseif ($vista === 'adicionales'): ?>
    <p class="cm-note"><strong>Alcance:</strong> los precios actuales se usan para los cálculos de acelerante y microfibra ya definidos. Los demás adicionales permanecen como referencia hasta que definamos sus reglas de aplicación. El historial registra cada modificación, pero los cálculos usan el precio vigente.</p>
  <?php else: ?>
    <p class="cm-note"><strong>Alcance actual:</strong> se guardan importes fuente por m³. El P. Unitario se mantiene separado y sin recálculo; los volúmenes mensuales, descuentos y conciliaciones quedan fuera de esta etapa.</p>
  <?php endif; ?>
</main>
<?php if ($vista === 'informes'): ?>
<script>
var reportPrintButton = document.getElementById('cm-report-print');
if (reportPrintButton) {
  reportPrintButton.addEventListener('click', function () {
    window.print();
  });
}
</script>
<?php endif; ?>
<?php if ($editable || ($esAdministrador && $vista === 'adicionales')): ?>
<script>
document.querySelectorAll('.cm-cost-editor').forEach(function (form) {
  form.addEventListener('submit', function (event) {
    var fields = form.querySelectorAll('input[name^="valores["]');
    var changed = Array.prototype.some.call(fields, function (field) {
      return Number(field.value) !== Number(field.defaultValue);
    });
    if (changed && !window.confirm('Vas a modificar una estructura de costo. El P. Unitario no se recalculará automáticamente. ¿Deseas guardar el cambio?')) {
      event.preventDefault();
    }
  });
});
var additionalPricesForm = document.getElementById('cm-additional-prices-form');
if (additionalPricesForm) {
  additionalPricesForm.addEventListener('submit', function (event) {
    var changed = Array.prototype.some.call(
      additionalPricesForm.querySelectorAll('input[name^="precios_adicionales["]'),
      function (field) {
        return Number(field.value) !== Number(field.defaultValue);
      }
    );
    if (changed && !window.confirm('Vas a actualizar los precios manejados de los adicionales. El cambio quedará registrado en el historial y los cálculos futuros usarán los nuevos valores. ¿Deseas continuar?')) {
      event.preventDefault();
    }
  });
}
</script>
<?php endif; ?>
</body>
</html>
