<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../bd/agregados_importador.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
if (!isset($_SESSION['agregados_estructura_csrf'])) {
    $_SESSION['agregados_estructura_csrf'] = bin2hex(random_bytes(32));
}
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/agregados_estructuras_particulares.php');
    exit;
}

$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$movimientosUrl = $esAdministrador ? 'agregados_movimientos.php' : '../views_usuario/agregados_movimientos.php';
$informesUrl = $esAdministrador ? 'agregados_informes.php' : '../views_usuario/agregados_informes.php';
$costReportUrl = $esAdministrador ? 'agregados_estructuras_particulares.php' : '../views_usuario/agregados_estructuras_particulares.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';

function agregados_particular_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function agregados_particular_monto($value, $currency = '$ ')
{
    if ($value === null || $value === '') {
        return '—';
    }
    $formatted = number_format((float) $value, 4, ',', '.');
    $formatted = rtrim(rtrim($formatted, '0'), ',');
    return $currency . $formatted;
}

function agregados_particular_periodo($movement)
{
    $date = (string) ($movement['fecha'] ?? '');
    $month = isset($movement['mes']) && is_numeric($movement['mes']) ? (int) $movement['mes'] : 0;
    $year = isset($movement['anio']) && is_numeric($movement['anio']) ? (int) $movement['anio'] : 0;
    if (preg_match('/^(\d{4})-(\d{2})-/', $date, $matches)) {
        $year = (int) $matches[1];
        $month = (int) $matches[2];
    }
    $monthName = trim((string) ($movement['mes_nombre'] ?? ''));
    if ($monthName === '') {
        $monthName = agregados_importador::mesNombre($month);
    }
    return array($year, $month, $monthName . ($year > 0 ? ' ' . $year : ''));
}

function agregados_particular_clasificacion($movement)
{
    $customer = agregados_importador::normalizarTexto($movement['cliente'] ?? '');
    if (agregados_importador::esMovimientoCruce($movement)) {
        return 'cruce';
    }
    if (strpos($customer, 'GUAMASIRE SAQUE MATE GRUESO') !== false) {
        return 'incobrable';
    }
    if ($customer === 'ANULADA') {
        return 'anulada';
    }
    return 'normal';
}

function agregados_particular_es_descuento($movement)
{
    return agregados_importador::normalizarTexto($movement['concepto'] ?? '') === 'DESCUENTO';
}

function agregados_particular_material_ajuste($movement)
{
    $material = trim((string) ($movement['material'] ?? ''));
    if (agregados_importador::categoriaMovimientoAgregado($material) !== 'agregado'
        || !agregados_importador::esTipoAgregado($material)) {
        return null;
    }

    return agregados_importador::normalizarMaterial($material);
}

function agregados_particular_fecha_iso($value)
{
    $value = trim((string) $value);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)
        || !checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
        return '';
    }

    return $value;
}

function agregados_particular_detalle($rows)
{
    $columns = array(
        'fecha' => 'Fecha',
        'boleta' => 'Boleta',
        'cliente' => 'Cliente',
        'material' => 'Material',
        'cantidad' => 'Cantidad (m³)',
        'precio_unitario' => 'P.U. fuente',
        'monto_despacho' => 'Despacho',
        'monto_abono' => 'Abono',
        'por_cancelar' => 'Por cancelar fuente',
        'estado_estructura' => 'Estado de estructura',
        'precio_apu' => 'P.U. APU',
        'costo_estimado' => 'Costo estimado',
        'utilidad_estimada' => 'Utilidad estimada',
        'referencia' => 'Referencia',
        'observacion' => 'Observación'
    );
    ob_start();
    ?>
    <div class="cm-table-scroll cm-ag-particular-detail">
      <table class="cm-ag-particular-detail-table">
        <thead><tr><?php foreach ($columns as $label): ?><th><?php echo agregados_particular_escape($label); ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <?php foreach ($columns as $field => $label): ?>
                <?php
                $value = $row[$field] ?? null;
                if ($field === 'boleta' && ($value === null || $value === '')) {
                    $value = 'Fila ' . (int) ($row['fila_origen'] ?? 0);
                } elseif (in_array($field, array('precio_unitario', 'monto_despacho', 'monto_abono', 'por_cancelar', 'precio_apu', 'costo_estimado', 'utilidad_estimada'), true)) {
                    $value = agregados_particular_monto($value);
                } elseif ($field === 'cantidad' && $value !== null && $value !== '') {
                    $value = agregados_particular_monto($value, '');
                }
                ?>
                <td><?php echo agregados_particular_escape($value === null || $value === '' ? '—' : $value); ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
    return ob_get_clean();
}

function agregados_particular_macro_detalle($rows)
{
    $columns = array(
        'fecha' => 'Fecha',
        'boleta' => 'Boleta',
        'cliente' => 'Cliente',
        'concepto' => 'Concepto',
        'material' => 'Material',
        'cantidad' => 'Cantidad (m³)',
        'precio_unitario' => 'P.U. fuente',
        'monto_despacho' => 'Despacho',
        'monto_abono' => 'Abono',
        'por_cancelar' => 'Por cancelar fuente',
        'clasificacion' => 'Clasificación',
        'banco' => 'Banco',
        'referencia' => 'Referencia',
        'observacion' => 'Observación'
    );
    ob_start();
    ?>
    <div class="cm-table-scroll cm-ag-particular-detail">
      <table class="cm-ag-particular-detail-table">
        <thead><tr><?php foreach ($columns as $label): ?><th><?php echo agregados_particular_escape($label); ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <?php foreach ($columns as $field => $label): ?>
                <?php
                $value = $row[$field] ?? null;
                if ($field === 'boleta' && ($value === null || $value === '')) {
                    $value = 'Fila ' . (int) ($row['fila_origen'] ?? 0);
                } elseif (in_array($field, array('precio_unitario', 'monto_despacho', 'monto_abono', 'por_cancelar'), true)) {
                    $value = agregados_particular_monto($value);
                } elseif ($field === 'cantidad' && $value !== null && $value !== '') {
                    $value = agregados_particular_monto($value, '');
                }
                ?>
                <td><?php echo agregados_particular_escape($value === null || $value === '' ? '—' : $value); ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
    return ob_get_clean();
}

function agregados_particular_ajustes_detalle($rows)
{
    ob_start();
    ?>
    <div class="cm-table-scroll cm-ag-particular-detail">
      <table class="cm-ag-particular-detail-table">
        <thead><tr><th>Fecha</th><th>Boleta / fila</th><th>Cliente</th><th>Agregado</th><th>Concepto</th><th>Monto de despacho fuente</th><th>Ajuste considerado</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td><?php echo agregados_particular_escape($row['fecha'] ?? '—'); ?></td>
              <td><?php echo agregados_particular_escape(($row['boleta'] ?? '') !== '' ? $row['boleta'] : 'Fila ' . (int) ($row['fila_origen'] ?? 0)); ?></td>
              <td><?php echo agregados_particular_escape($row['cliente'] ?? '—'); ?></td>
              <td><?php echo agregados_particular_escape($row['material_ajuste']); ?></td>
              <td><?php echo agregados_particular_escape($row['concepto'] ?? '—'); ?></td>
              <td><?php echo agregados_particular_monto($row['monto_despacho'] ?? null); ?></td>
              <td><?php echo agregados_particular_monto($row['monto_ajuste'] ?? 0); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
    return ob_get_clean();
}

function agregados_particular_dentro_periodo($movement, $year, $month)
{
    $date = trim((string) ($movement['fecha'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return $date >= '2026-11-11';
    }
    if ($year <= 0 || $month <= 0) {
        return true;
    }
    return $year > 2026 || ($year === 2026 && $month >= 11);
}

$connection = (new cone())->connect();
$importador = new agregados_importador($connection);
$importaciones = array();
$importacionesMovimientos = array();
$importacionesApu = array();
$datos = array('movimientos' => array(), 'apus' => array());
$error = '';
$selectedImport = isset($_GET['lote']) && is_string($_GET['lote']) ? trim($_GET['lote']) : '';
$selectedApuImport = isset($_GET['apu_lote']) && is_string($_GET['apu_lote']) ? trim($_GET['apu_lote']) : '';
$selectedImportInfo = null;
$selectedApuImportInfo = null;
$classificationCounts = array(
    'normal' => 0,
    'incobrable' => 0,
    'cruce' => 0,
    'descuento' => 0,
    'anulada' => 0,
    'transporte' => 0,
    'no_agregado' => 0
);
$apuByMaterialPrice = array();
$globalApuStructures = array();
$transportRows = array();
$transportStats = array('asociados' => 0, 'ambiguos' => 0, 'pendientes' => 0, 'monto' => 0.0);
$crossRows = array();
$discountRows = array();
$adjustmentByMaterial = array('cruce' => array(), 'descuento' => array());
$adjustmentGlobal = array('cruce' => 0.0, 'descuento' => 0.0);
$monthGroups = array();
$costGroups = array();
$particularGroups = array();
$macroRows = array();
$incobrableGroups = array();
$validViews = array('costos', 'particulares', 'transporte', 'ajustes', 'macro', 'volumen-mensual', 'resumen-total', 'informes', 'aplicados');
$vista = isset($_GET['vista']) && is_string($_GET['vista']) && in_array($_GET['vista'], $validViews, true)
    ? $_GET['vista']
    : 'costos';

try {
    $importaciones = $importador->obtenerImportaciones();
    foreach ($importaciones as $importacion) {
        if (!empty($importacion['archivo_movimientos'])) {
            $importacionesMovimientos[] = $importacion;
        }
        if (!empty($importacion['archivo_apu'])) {
            $importacionesApu[] = $importacion;
        }
    }
    $availableMovementImports = array_column($importacionesMovimientos, 'id');
    $availableApuImports = array_column($importacionesApu, 'id');
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_estructura_apu'])) {
        if (!$esAdministrador) {
            throw new InvalidArgumentException('Solo una persona administradora puede editar estructuras APU.');
        }
        if (!isset($_POST['csrf']) || !is_string($_POST['csrf'])
            || !hash_equals($_SESSION['agregados_estructura_csrf'], $_POST['csrf'])) {
            throw new InvalidArgumentException('La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.');
        }
        $postedApuImport = filter_var($_POST['apu_lote'] ?? null, FILTER_VALIDATE_INT);
        if ($postedApuImport === false
            || !in_array((string) $postedApuImport, array_map('strval', $availableApuImports), true)) {
            throw new InvalidArgumentException('Selecciona una versión APU válida antes de guardar.');
        }
        $savedRows = $importador->guardarEstructuraApu(
            (int) $postedApuImport,
            $_POST['ids'] ?? array(),
            $_POST['valores'] ?? array()
        );
        $_SESSION['agregados_estructura_flash'] = array(
            'message' => 'Estructura global guardada en ' . $savedRows . ' registro(s) de la versión APU #' . (int) $postedApuImport . '. Se aplicará a todos los meses.',
            'type' => 'success'
        );
        $redirect = array('vista' => 'costos', 'apu_lote' => (int) $postedApuImport);
        if (isset($_GET['lote']) && is_string($_GET['lote']) && $_GET['lote'] !== '') {
            $redirect['lote'] = $_GET['lote'];
        }
        header('Location: ' . $costReportUrl . '?' . http_build_query($redirect));
        exit;
    }
    if ($selectedImport === '' || !in_array($selectedImport, array_map('strval', $availableMovementImports), true)) {
        $selectedImport = count($importacionesMovimientos) > 0 ? (string) $importacionesMovimientos[0]['id'] : '';
    }
    if ($selectedApuImport === '' || !in_array($selectedApuImport, array_map('strval', $availableApuImports), true)) {
        $selectedApuImport = count($importacionesApu) > 0 ? (string) $importacionesApu[0]['id'] : '';
    }
    foreach ($importacionesMovimientos as $importacion) {
        if ((string) $importacion['id'] === $selectedImport) {
            $selectedImportInfo = $importacion;
        }
    }
    foreach ($importacionesApu as $importacion) {
        if ((string) $importacion['id'] === $selectedApuImport) {
            $selectedApuImportInfo = $importacion;
        }
    }
    if ($selectedImport !== '') {
        $datos = $importador->obtenerDatosImportacion((int) $selectedImport);
    }
    if ($selectedApuImport !== '') {
        $datosApu = $importador->obtenerDatosImportacion((int) $selectedApuImport);
        $datos['apus'] = $datosApu['apus'];
    }

    $apuByMaterialPrice = agregados_importador::indexarEstructurasApu($datos['apus']);
    foreach ($apuByMaterialPrice as $structuresByPrice) {
        foreach ($structuresByPrice as $structuresByComponents) {
            foreach ($structuresByComponents as $structure) {
                $globalApuStructures[] = $structure;
            }
        }
    }
    usort($globalApuStructures, function ($left, $right) {
        $materialOrder = strcasecmp((string) $left['material'], (string) $right['material']);
        return $materialOrder !== 0
            ? $materialOrder
            : ((float) $left['precio_unitario'] <=> (float) $right['precio_unitario']);
    });
    $freightAssociations = agregados_importador::asociarFletesAMovimientosAgregado($datos['movimientos']);

    foreach ($datos['movimientos'] as $movement) {
        list($year, $month, $periodLabel) = agregados_particular_periodo($movement);
        if (!agregados_particular_dentro_periodo($movement, $year, $month)) {
            continue;
        }

        $classification = agregados_particular_clasificacion($movement);
        $classificationCounts[$classification]++;
        $movement['periodo'] = $periodLabel;
        $movement['clasificacion_key'] = $classification;
        if ($classification === 'cruce') {
            $movement['clasificacion'] = 'Cruce';
            $movement['estado_estructura'] = 'Ajuste separado';
            $movement['monto_ajuste'] = abs((float) ($movement['monto_despacho'] ?? 0));
            $adjustmentMaterial = agregados_particular_material_ajuste($movement);
            $movement['material_ajuste'] = $adjustmentMaterial !== null ? $adjustmentMaterial : 'Global · sin agregado identificable';
            $crossRows[] = $movement;
            if ($adjustmentMaterial !== null) {
                if (!isset($adjustmentByMaterial['cruce'][$adjustmentMaterial])) {
                    $adjustmentByMaterial['cruce'][$adjustmentMaterial] = 0.0;
                }
                $adjustmentByMaterial['cruce'][$adjustmentMaterial] += $movement['monto_ajuste'];
            } else {
                $adjustmentGlobal['cruce'] += $movement['monto_ajuste'];
            }
            $macroRows[] = $movement;
            continue;
        }
        if ($classification === 'anulada') {
            $movement['clasificacion'] = 'Anulada excluida';
            $movement['estado_estructura'] = 'Excluida del cálculo';
            $macroRows[] = $movement;
            continue;
        }

        if (agregados_particular_es_descuento($movement)) {
            $classificationCounts['normal']--;
            $classificationCounts['descuento']++;
            $movement['clasificacion_key'] = 'descuento';
            $movement['clasificacion'] = 'Descuento';
            $movement['estado_estructura'] = 'Ajuste separado';
            $movement['monto_ajuste'] = abs((float) ($movement['monto_despacho'] ?? 0));
            $adjustmentMaterial = agregados_particular_material_ajuste($movement);
            $movement['material_ajuste'] = $adjustmentMaterial !== null ? $adjustmentMaterial : 'Global · sin agregado identificable';
            $discountRows[] = $movement;
            if ($adjustmentMaterial !== null) {
                if (!isset($adjustmentByMaterial['descuento'][$adjustmentMaterial])) {
                    $adjustmentByMaterial['descuento'][$adjustmentMaterial] = 0.0;
                }
                $adjustmentByMaterial['descuento'][$adjustmentMaterial] += $movement['monto_ajuste'];
            } else {
                $adjustmentGlobal['descuento'] += $movement['monto_ajuste'];
            }
            $macroRows[] = $movement;
            continue;
        }

        $material = agregados_importador::normalizarMaterial($movement['material'] ?? '');
        $monthKey = sprintf('%04d-%02d', $year, $month);
        $monthMaterialKey = $monthKey . '|' . ($material !== '' ? $material : 'SIN MATERIAL');
        $customer = trim((string) ($movement['cliente'] ?? ''));
        $quantity = (float) ($movement['cantidad'] ?? 0);
        $dispatch = (float) ($movement['monto_despacho'] ?? 0);

        if ($classification === 'incobrable') {
            $movement['clasificacion'] = 'Cuenta incobrable';
            $movement['estado_estructura'] = 'Excluida del cálculo';
            $macroRows[] = $movement;
            if (!isset($incobrableGroups[$monthMaterialKey])) {
                $incobrableGroups[$monthMaterialKey] = array(
                    'periodo' => $periodLabel,
                    'material' => $material,
                    'filas' => array(),
                    'cantidad' => 0.0,
                    'despacho' => 0.0
                );
            }
            $incobrableGroups[$monthMaterialKey]['filas'][] = $movement;
            $incobrableGroups[$monthMaterialKey]['cantidad'] += $quantity;
            $incobrableGroups[$monthMaterialKey]['despacho'] += $dispatch;
            continue;
        }

        $movementCategory = agregados_importador::categoriaMovimientoAgregado($movement['material'] ?? '');
        if ($movementCategory === 'no_agregado') {
            $classificationCounts['normal']--;
            $classificationCounts['no_agregado']++;
            $movement['clasificacion'] = 'No agregado';
            $movement['clasificacion_key'] = 'no_agregado';
            $movement['estado_estructura'] = 'No aplica en agregados';
            $macroRows[] = $movement;
            continue;
        }
        if ($movementCategory === 'transporte') {
            $classificationCounts['normal']--;
            $classificationCounts['transporte']++;
            $association = $freightAssociations[(int) ($movement['fila_origen'] ?? 0)] ?? array(
                'estado' => 'pendiente',
                'movimiento' => null,
                'candidatos' => 0
            );
            $associationLabels = array(
                'asociada' => 'Asociada al movimiento más cercano',
                'ambigua' => 'Pendiente · empate entre movimientos',
                'pendiente' => 'Pendiente · sin movimiento cercano'
            );
            $movement['clasificacion'] = 'Transporte';
            $movement['clasificacion_key'] = 'transporte';
            $movement['estado_estructura'] = $associationLabels[$association['estado']];
            $movement['tipo_agregado_asociado'] = $association['movimiento']['material'] ?? null;
            $movement['movimiento_asociado'] = $association['movimiento'];
            $transportRows[] = $movement;
            $macroRows[] = $movement;
            $transportStats['monto'] += (float) ($movement['monto_despacho'] ?? 0);
            if ($association['estado'] === 'asociada') {
                $transportStats['asociados']++;
            } elseif ($association['estado'] === 'ambigua') {
                $transportStats['ambiguos']++;
            } else {
                $transportStats['pendientes']++;
            }
            continue;
        }

        $sourcePrice = (float) ($movement['precio_unitario'] ?? 0);
        if ($sourcePrice <= 0 && $quantity > 0 && $dispatch > 0) {
            $sourcePrice = $dispatch / $quantity;
        }
        $priceKey = agregados_importador::clavePrecioUnitario($sourcePrice);
        $sourcePrice = $priceKey !== '' ? (float) $priceKey : null;
        $match = agregados_importador::buscarEstructuraApu($apuByMaterialPrice, $material, $sourcePrice);
        if ($match['estado'] === 'asignada' && $quantity <= 0) {
            $match = array('estado' => 'sin_volumen', 'estructura' => null);
        }
        $apu = $match['estructura'];
        $statusLabels = array(
            'asignada' => 'Asignada',
            'ambigua' => 'Ambigua',
            'sin_costo' => 'Pendiente · estructura sin costo',
            'sin_volumen' => 'Pendiente · sin volumen',
            'pendiente' => 'Pendiente'
        );
        $status = $statusLabels[$match['estado']];
        $costPerM3 = $apu !== null
            ? (float) $apu['costo_total_m3'] - (float) ($apu['costo_utilidad'] ?? 0)
            : null;
        $estimatedCost = $costPerM3 !== null && $quantity > 0 ? $costPerM3 * $quantity : null;
        $estimatedProfit = $estimatedCost !== null ? $dispatch - $estimatedCost : null;
        $movement['estado_estructura'] = $status;
        $movement['precio_apu'] = $apu['precio_unitario'] ?? null;
        $movement['costo_estimado'] = $estimatedCost;
        $movement['utilidad_estimada'] = $estimatedProfit;
        $movement['clasificacion'] = 'Normal';
        $macroRows[] = $movement;

        if ($quantity == 0.0 && $dispatch == 0.0) {
            continue;
        }

        if (!isset($monthGroups[$monthMaterialKey])) {
            $monthGroups[$monthMaterialKey] = array(
                'periodo' => $periodLabel,
                'anio' => $year,
                'mes' => $month,
                'material' => $material,
                'filas' => array(),
                'cantidad' => 0.0,
                'despacho' => 0.0,
                'abono' => 0.0,
                'por_cancelar' => 0.0,
                'costo_estimado' => 0.0,
                'utilidad_estimada' => 0.0,
                'volumen_pendiente' => 0.0,
                'filas_pendientes' => 0
            );
        }
        $monthGroups[$monthMaterialKey]['filas'][] = $movement;
        $monthGroups[$monthMaterialKey]['cantidad'] += $quantity;
        $monthGroups[$monthMaterialKey]['despacho'] += $dispatch;
        $monthGroups[$monthMaterialKey]['abono'] += (float) ($movement['monto_abono'] ?? 0);
        $monthGroups[$monthMaterialKey]['por_cancelar'] += (float) ($movement['por_cancelar'] ?? 0);
        if ($estimatedCost !== null) {
            $monthGroups[$monthMaterialKey]['costo_estimado'] += $estimatedCost;
            $monthGroups[$monthMaterialKey]['utilidad_estimada'] += $estimatedProfit;
        } else {
            $monthGroups[$monthMaterialKey]['volumen_pendiente'] += $quantity;
            $monthGroups[$monthMaterialKey]['filas_pendientes']++;
        }

        if ($quantity == 0.0 && $dispatch == 0.0) {
            continue;
        }

        $priceGroupKey = $monthMaterialKey . '|' . ($priceKey !== '' ? $priceKey : 'SIN-PU') . '|' . $status;
        if (!isset($costGroups[$priceGroupKey])) {
            $costGroups[$priceGroupKey] = array(
                'periodo' => $periodLabel,
                'material' => $material !== '' ? $material : 'SIN MATERIAL',
                'precio_efectivo' => $sourcePrice > 0 ? $sourcePrice : null,
                'estado' => $status,
                'filas' => array(),
                'cantidad' => 0.0,
                'despacho' => 0.0,
                'costo_estimado' => 0.0,
                'utilidad_estimada' => 0.0,
                'apu' => $apu
            );
        }
        $costGroups[$priceGroupKey]['filas'][] = $movement;
        $costGroups[$priceGroupKey]['cantidad'] += $quantity;
        $costGroups[$priceGroupKey]['despacho'] += $dispatch;
        if ($estimatedCost !== null) {
            $costGroups[$priceGroupKey]['costo_estimado'] += $estimatedCost;
            $costGroups[$priceGroupKey]['utilidad_estimada'] += $estimatedProfit;
        }

        $particularKey = $material . '|' . mb_strtoupper($customer, 'UTF-8') . '|' .
            ($priceKey !== '' ? $priceKey : 'SIN-PU') . '|' . $status;
        if (!isset($particularGroups[$particularKey])) {
            $particularGroups[$particularKey] = array(
                'material' => $material !== '' ? $material : 'SIN MATERIAL',
                'cliente' => $customer !== '' ? $customer : 'Sin cliente',
                'precio_efectivo' => $sourcePrice > 0 ? $sourcePrice : null,
                'estado' => $status,
                'filas' => array(),
                'cantidad' => 0.0,
                'despacho' => 0.0,
                'costo_estimado' => 0.0,
                'utilidad_estimada' => 0.0,
                'apu' => $apu
            );
        }
        $particularGroups[$particularKey]['filas'][] = $movement;
        $particularGroups[$particularKey]['cantidad'] += $quantity;
        $particularGroups[$particularKey]['despacho'] += $dispatch;
        if ($estimatedCost !== null) {
            $particularGroups[$particularKey]['costo_estimado'] += $estimatedCost;
            $particularGroups[$particularKey]['utilidad_estimada'] += $estimatedProfit;
        }
    }

    foreach ($particularGroups as $key => $group) {
        if ((float) $group['cantidad'] == 0.0 && (float) $group['despacho'] == 0.0) {
            unset($particularGroups[$key]);
        }
    }

    foreach ($monthGroups as &$group) {
        $group['precio_efectivo'] = $group['cantidad'] > 0 ? $group['despacho'] / $group['cantidad'] : null;
    }
    unset($group);

    usort($monthGroups, function ($left, $right) {
        $leftKey = sprintf('%04d-%02d-%s', $left['anio'], $left['mes'], $left['material']);
        $rightKey = sprintf('%04d-%02d-%s', $right['anio'], $right['mes'], $right['material']);
        return strcmp($leftKey, $rightKey);
    });
    usort($costGroups, function ($left, $right) {
        return strcasecmp($left['periodo'] . $left['material'] . (string) $left['precio_efectivo'], $right['periodo'] . $right['material'] . (string) $right['precio_efectivo']);
    });
    usort($particularGroups, function ($left, $right) {
        return strcasecmp($left['cliente'] . $left['material'] . (string) $left['precio_efectivo'], $right['cliente'] . $right['material'] . (string) $right['precio_efectivo']);
    });
    usort($transportRows, function ($left, $right) {
        return ((int) ($left['fila_origen'] ?? 0)) <=> ((int) ($right['fila_origen'] ?? 0));
    });
    ksort($incobrableGroups, SORT_STRING);
    usort($macroRows, function ($left, $right) {
        return strcmp((string) ($right['fecha'] ?? '') . sprintf('%08d', (int) ($right['fila_origen'] ?? 0)), (string) ($left['fecha'] ?? '') . sprintf('%08d', (int) ($left['fila_origen'] ?? 0)));
    });
} catch (Throwable $exception) {
    error_log('Error al consultar estructuras particulares de agregados: ' . $exception->getMessage());
    $error = $exception->getMessage();
}

$totalIncobrableRows = $classificationCounts['incobrable'];
$totalCrossings = $classificationCounts['cruce'];
$totalCancelled = $classificationCounts['anulada'];
$appliedMonthGroups = array();
$appliedEligibleRows = 0;
$totalPending = 0;
foreach ($monthGroups as $group) {
    $eligibleRows = array();
    $group['cantidad'] = 0.0;
    $group['despacho'] = 0.0;
    $group['abono'] = 0.0;
    $group['por_cancelar'] = 0.0;
    $group['costo_estimado'] = 0.0;
    $group['utilidad_estimada'] = 0.0;
    $group['volumen_pendiente'] = 0.0;
    $group['filas_pendientes'] = 0;
    foreach ($group['filas'] as $movement) {
        $quantity = (float) ($movement['cantidad'] ?? 0);
        $dispatch = (float) ($movement['monto_despacho'] ?? 0);
        if ($quantity == 0.0 && $dispatch == 0.0) {
            continue;
        }

        $eligibleRows[] = $movement;
        $group['cantidad'] += $quantity;
        $group['despacho'] += $dispatch;
        $group['abono'] += (float) ($movement['monto_abono'] ?? 0);
        $group['por_cancelar'] += (float) ($movement['por_cancelar'] ?? 0);
        if (($movement['costo_estimado'] ?? null) !== null) {
            $group['costo_estimado'] += (float) $movement['costo_estimado'];
            $group['utilidad_estimada'] += (float) ($movement['utilidad_estimada'] ?? 0);
        } else {
            $group['volumen_pendiente'] += $quantity;
            $group['filas_pendientes']++;
        }
    }

    if (count($eligibleRows) === 0) {
        continue;
    }

    $group['filas'] = $eligibleRows;
    $appliedMonthGroups[] = $group;
    $appliedEligibleRows += count($eligibleRows);
    $totalPending += (int) $group['filas_pendientes'];
}
$totalAssigned = max(0, $appliedEligibleRows - $totalPending);
$summaryTotals = array(
    'movimientos' => 0,
    'cantidad' => 0.0,
    'despacho' => 0.0,
    'abono' => 0.0,
    'por_cancelar' => 0.0,
    'costo_estimado' => 0.0,
    'utilidad_estimada' => 0.0,
    'volumen_pendiente' => 0.0
);
foreach ($monthGroups as $group) {
    $summaryTotals['movimientos'] += count($group['filas']);
    $summaryTotals['cantidad'] += $group['cantidad'];
    $summaryTotals['despacho'] += $group['despacho'];
    $summaryTotals['abono'] += $group['abono'];
    $summaryTotals['por_cancelar'] += $group['por_cancelar'];
    $summaryTotals['costo_estimado'] += $group['costo_estimado'];
    $summaryTotals['utilidad_estimada'] += $group['utilidad_estimada'];
    $summaryTotals['volumen_pendiente'] += $group['volumen_pendiente'];
}

$monthlyMaterialSummary = array();
$summaryMonths = array();
$transportByMaterial = array();
$transportGlobal = 0.0;
foreach ($monthGroups as $group) {
    $monthKey = sprintf('%04d-%02d', (int) $group['anio'], (int) $group['mes']);
    $summaryMonths[$monthKey] = $group['periodo'];
    $material = $group['material'] !== '' ? $group['material'] : 'SIN MATERIAL';
    if (!isset($monthlyMaterialSummary[$material])) {
        $monthlyMaterialSummary[$material] = array(
            'material' => $material,
            'meses' => array(),
            'despachos' => 0,
            'volumen' => 0.0,
            'total_meses' => 0.0,
            'cruces' => 0.0,
            'transportes' => 0.0,
            'descuentos' => 0.0
        );
    }
    $monthlyMaterialSummary[$material]['meses'][$monthKey] = (float) $group['despacho'];
    $monthlyMaterialSummary[$material]['despachos'] += count($group['filas']);
    $monthlyMaterialSummary[$material]['volumen'] += (float) $group['cantidad'];
    $monthlyMaterialSummary[$material]['total_meses'] += (float) $group['despacho'];
}
foreach ($transportRows as $freight) {
    $amount = abs((float) ($freight['monto_despacho'] ?? 0));
    $linkedMovement = $freight['movimiento_asociado'] ?? null;
    $material = is_array($linkedMovement)
        ? agregados_particular_material_ajuste($linkedMovement)
        : null;
    if ($material === null) {
        $transportGlobal += $amount;
        continue;
    }

    if (!isset($transportByMaterial[$material])) {
        $transportByMaterial[$material] = 0.0;
    }
    $transportByMaterial[$material] += $amount;
}
foreach ($adjustmentByMaterial as $adjustmentType => $materials) {
    foreach ($materials as $material => $amount) {
        if (!isset($monthlyMaterialSummary[$material])) {
            $monthlyMaterialSummary[$material] = array(
                'material' => $material,
                'meses' => array(),
                'despachos' => 0,
                'volumen' => 0.0,
                'total_meses' => 0.0,
                'cruces' => 0.0,
                'transportes' => 0.0,
                'descuentos' => 0.0
            );
        }
        $column = $adjustmentType === 'cruce' ? 'cruces' : 'descuentos';
        $monthlyMaterialSummary[$material][$column] += (float) $amount;
    }
}
foreach ($transportByMaterial as $material => $amount) {
    if (!isset($monthlyMaterialSummary[$material])) {
        $monthlyMaterialSummary[$material] = array(
            'material' => $material,
            'meses' => array(),
            'despachos' => 0,
            'volumen' => 0.0,
            'total_meses' => 0.0,
            'cruces' => 0.0,
            'transportes' => 0.0,
            'descuentos' => 0.0
        );
    }
    if (!isset($monthlyMaterialSummary[$material]['transportes'])) {
        $monthlyMaterialSummary[$material]['transportes'] = 0.0;
    }
    $monthlyMaterialSummary[$material]['transportes'] += (float) $amount;
}
foreach ($monthlyMaterialSummary as &$materialSummary) {
    if (!isset($materialSummary['transportes'])) {
        $materialSummary['transportes'] = 0.0;
    }
}
unset($materialSummary);
ksort($summaryMonths, SORT_STRING);
ksort($monthlyMaterialSummary, SORT_NATURAL | SORT_FLAG_CASE);

$summaryGrandTotals = array(
    'volumen' => 0.0,
    'total_meses' => 0.0,
    'cruces' => 0.0,
    'transportes' => 0.0,
    'descuentos' => 0.0,
    'total_ajustado' => 0.0
);
foreach ($monthlyMaterialSummary as &$materialSummary) {
    $materialSummary['total_ajustado'] = $materialSummary['total_meses']
        + $materialSummary['cruces']
        + $materialSummary['transportes']
        - $materialSummary['descuentos'];
    $summaryGrandTotals['volumen'] += $materialSummary['volumen'];
    $summaryGrandTotals['total_meses'] += $materialSummary['total_meses'];
    $summaryGrandTotals['cruces'] += $materialSummary['cruces'];
    $summaryGrandTotals['transportes'] += $materialSummary['transportes'];
    $summaryGrandTotals['descuentos'] += $materialSummary['descuentos'];
    $summaryGrandTotals['total_ajustado'] += $materialSummary['total_ajustado'];
}
unset($materialSummary);
$summaryGrandTotals['cruces'] += $adjustmentGlobal['cruce'];
$summaryGrandTotals['transportes'] += $transportGlobal;
$summaryGrandTotals['descuentos'] += $adjustmentGlobal['descuento'];
$summaryGrandTotals['total_ajustado'] += $adjustmentGlobal['cruce'] + $transportGlobal - $adjustmentGlobal['descuento'];
$adjustmentCounts = array('cruce' => count($crossRows), 'descuento' => count($discountRows));

$volumeGroups = array();
foreach ($monthGroups as $key => $group) {
    $volumeGroups[$key] = array(
        'periodo' => $group['periodo'],
        'material' => $group['material'],
        'despachos' => count($group['filas']),
        'volumen_normal' => $group['cantidad'],
        'volumen_pendiente' => $group['volumen_pendiente'],
        'filas_incobrables' => 0,
        'volumen_incobrable' => 0.0
    );
}
foreach ($incobrableGroups as $key => $group) {
    if (!isset($volumeGroups[$key])) {
        $volumeGroups[$key] = array(
            'periodo' => $group['periodo'],
            'material' => $group['material'] !== '' ? $group['material'] : 'SIN MATERIAL',
            'despachos' => 0,
            'volumen_normal' => 0.0,
            'volumen_pendiente' => 0.0,
            'filas_incobrables' => 0,
            'volumen_incobrable' => 0.0
        );
    }
    $volumeGroups[$key]['filas_incobrables'] = count($group['filas']);
    $volumeGroups[$key]['volumen_incobrable'] = $group['cantidad'];
}
ksort($volumeGroups, SORT_STRING);

$availableMaterials = array();
$availableMonths = array();
foreach ($macroRows as $movement) {
    if (($movement['clasificacion_key'] ?? '') !== 'normal') {
        continue;
    }
    $material = trim((string) ($movement['material'] ?? ''));
    if ($material !== '') {
        $availableMaterials[agregados_importador::normalizarMaterial($material)] = $material;
    }
    list($year, $month) = agregados_particular_periodo($movement);
    if ($year > 0 && $month > 0) {
        $availableMonths[sprintf('%04d-%02d', $year, $month)] = $movement['periodo'];
    }
}
ksort($availableMaterials, SORT_NATURAL | SORT_FLAG_CASE);
ksort($availableMonths, SORT_STRING);

$reportMonth = isset($_GET['mes']) && is_string($_GET['mes']) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['mes'])
    ? $_GET['mes']
    : '';
$reportMaterial = isset($_GET['material']) && is_string($_GET['material'])
    ? agregados_importador::normalizarMaterial($_GET['material'])
    : '';
$reportClient = isset($_GET['cliente']) && is_string($_GET['cliente'])
    ? trim($_GET['cliente'])
    : '';
$reportStartDate = isset($_GET['desde']) && is_string($_GET['desde'])
    ? agregados_particular_fecha_iso($_GET['desde'])
    : '';
$reportEndDate = isset($_GET['hasta']) && is_string($_GET['hasta'])
    ? agregados_particular_fecha_iso($_GET['hasta'])
    : '';
if ($reportStartDate === '' || $reportStartDate < '2026-11-11') {
    $reportStartDate = '2026-11-11';
}
if ($reportEndDate !== '' && $reportEndDate < $reportStartDate) {
    $reportEndDate = '';
}

$reportRows = array();
$reportGroups = array();
$reportTotals = array(
    'movimientos' => 0,
    'cantidad' => 0.0,
    'despacho' => 0.0,
    'abono' => 0.0,
    'por_cancelar' => 0.0,
    'costo_estimado' => 0.0,
    'utilidad_estimada' => 0.0,
    'volumen_pendiente' => 0.0
);
foreach ($macroRows as $movement) {
    if (($movement['clasificacion_key'] ?? '') !== 'normal') {
        continue;
    }
    $date = agregados_particular_fecha_iso($movement['fecha'] ?? '');
    if ($date !== '' && ($date < $reportStartDate || ($reportEndDate !== '' && $date > $reportEndDate))) {
        continue;
    }
    list($year, $month) = agregados_particular_periodo($movement);
    if ($reportMonth !== '' && sprintf('%04d-%02d', $year, $month) !== $reportMonth) {
        continue;
    }
    $material = agregados_importador::normalizarMaterial($movement['material'] ?? '');
    if ($reportMaterial !== '' && $material !== $reportMaterial) {
        continue;
    }
    if ($reportClient !== '' && stripos((string) ($movement['cliente'] ?? ''), $reportClient) === false) {
        continue;
    }

    $reportRows[] = $movement;
    $groupKey = sprintf('%04d-%02d', $year, $month) . '|' . ($material !== '' ? $material : 'SIN MATERIAL');
    if (!isset($reportGroups[$groupKey])) {
        $reportGroups[$groupKey] = array(
            'periodo' => $movement['periodo'],
            'material' => $material !== '' ? $material : 'SIN MATERIAL',
            'filas' => array(),
            'cantidad' => 0.0,
            'despacho' => 0.0,
            'abono' => 0.0,
            'por_cancelar' => 0.0,
            'costo_estimado' => 0.0,
            'utilidad_estimada' => 0.0,
            'volumen_pendiente' => 0.0
        );
    }
    $reportGroups[$groupKey]['filas'][] = $movement;
    $reportGroups[$groupKey]['cantidad'] += (float) ($movement['cantidad'] ?? 0);
    $reportGroups[$groupKey]['despacho'] += (float) ($movement['monto_despacho'] ?? 0);
    $reportGroups[$groupKey]['abono'] += (float) ($movement['monto_abono'] ?? 0);
    $reportGroups[$groupKey]['por_cancelar'] += (float) ($movement['por_cancelar'] ?? 0);
    if ($movement['costo_estimado'] !== null) {
        $reportGroups[$groupKey]['costo_estimado'] += (float) $movement['costo_estimado'];
        $reportGroups[$groupKey]['utilidad_estimada'] += (float) $movement['utilidad_estimada'];
    } else {
        $reportGroups[$groupKey]['volumen_pendiente'] += (float) ($movement['cantidad'] ?? 0);
    }

    $reportTotals['movimientos']++;
    $reportTotals['cantidad'] += (float) ($movement['cantidad'] ?? 0);
    $reportTotals['despacho'] += (float) ($movement['monto_despacho'] ?? 0);
    $reportTotals['abono'] += (float) ($movement['monto_abono'] ?? 0);
    $reportTotals['por_cancelar'] += (float) ($movement['por_cancelar'] ?? 0);
    if ($movement['costo_estimado'] !== null) {
        $reportTotals['costo_estimado'] += (float) $movement['costo_estimado'];
        $reportTotals['utilidad_estimada'] += (float) $movement['utilidad_estimada'];
    } else {
        $reportTotals['volumen_pendiente'] += (float) ($movement['cantidad'] ?? 0);
    }
}
ksort($reportGroups, SORT_STRING);

if ($vista === 'informes' && isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="informe_costos_agregados_' . date('Ymd_His') . '.csv"');
    $output = fopen('php://output', 'w');
    if ($output === false) {
        throw new RuntimeException('No se pudo generar el archivo CSV del informe.');
    }
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($output, array('Fecha', 'Mes', 'Boleta', 'Cliente', 'Material', 'Cantidad (m3)', 'P.U. fuente', 'Despacho', 'Abono', 'Por cancelar', 'Estado de estructura', 'P.U. APU', 'Costo estimado', 'Utilidad estimada'), ';');
    foreach ($reportRows as $row) {
        fputcsv($output, array(
            $row['fecha'], $row['mes_nombre'], $row['boleta'], $row['cliente'], $row['material'],
            $row['cantidad'], $row['precio_unitario'], $row['monto_despacho'], $row['monto_abono'],
            $row['por_cancelar'], $row['estado_estructura'], $row['precio_apu'],
            $row['costo_estimado'], $row['utilidad_estimada']
        ), ';');
    }
    fclose($output);
    exit;
}

$viewDetails = array(
    'costos' => array(
        'eyebrow' => 'Agregados · estructuras APU globales',
        'title' => 'Estructuras de costo',
        'description' => 'Consulta y edita las estructuras APU. Cada muestra global se aplica a todos los meses.'
    ),
    'particulares' => array(
        'eyebrow' => 'Agregados · tarifas por cliente',
        'title' => 'Estructuras particulares',
        'description' => 'Revisa por cliente las tarifas, componentes APU asignados y movimientos fuente, sin separar las estructuras por mes.'
    ),
    'transporte' => array(
        'eyebrow' => 'Agregados · categoría de transporte',
        'title' => 'Transporte',
        'description' => 'Consulta los fletes por separado y su asociación al despacho de agregado más cercano del mismo cliente y fecha.'
    ),
    'ajustes' => array(
        'eyebrow' => 'Agregados · ajustes de facturación',
        'title' => 'Cruces y descuentos',
        'description' => 'Revisa por separado los movimientos marcados como cruces y los descuentos explícitos. Se usa únicamente el monto de despacho.'
    ),
    'macro' => array(
        'eyebrow' => 'Agregados · movimientos importados',
        'title' => 'Datos de Macro',
        'description' => 'Consulta las filas de la Macro importada y su clasificación. Los cruces y anuladas se identifican aquí, pero no se incorporan a los cálculos.'
    ),
    'volumen-mensual' => array(
        'eyebrow' => 'Agregados · volumen mensual',
        'title' => 'Volumen mensual',
        'description' => 'Consulta los volúmenes normales despachados por mes y tipo de agregado.'
    ),
    'resumen-total' => array(
        'eyebrow' => 'Agregados · resumen consolidado',
        'title' => 'Resumen TOTAL',
        'description' => 'Consolida por agregado los montos de despacho de todos los meses, suma cruces y resta descuentos explícitos. No utiliza abonos.'
    ),
    'informes' => array(
        'eyebrow' => 'Agregados · filtros e informes',
        'title' => 'Informes',
        'description' => 'Filtra los despachos de agregados por período, material y cliente. Los fletes y materiales no agregados se excluyen del volumen y costos; sus movimientos financieros se conservan en los saldos.'
    ),
    'aplicados' => array(
        'eyebrow' => 'Agregados · costos calculados',
        'title' => 'Costos aplicados',
        'description' => 'Consulta el detalle de las estructuras asignadas y los despachos pendientes. Cruces, anuladas e incobrables permanecen fuera del cálculo.'
    )
);
$tabLabels = array(
    'costos' => 'Estructuras de costo',
    'particulares' => 'Estructuras particulares',
    'transporte' => 'Transporte',
    'ajustes' => 'Cruces y descuentos',
    'macro' => 'Datos de Macro',
    'volumen-mensual' => 'Volumen mensual',
    'resumen-total' => 'Resumen TOTAL',
    'informes' => 'Informes',
    'aplicados' => 'Costos aplicados'
);
$tabHref = function ($tab) use ($costReportUrl, $selectedImport, $selectedApuImport) {
    $query = array('vista' => $tab);
    if ($selectedImport !== '') {
        $query['lote'] = $selectedImport;
    }
    if ($selectedApuImport !== '') {
        $query['apu_lote'] = $selectedApuImport;
    }
    return $costReportUrl . '?' . http_build_query($query);
};
$reportExportQuery = array(
    'vista' => 'informes',
    'desde' => $reportStartDate
);
if ($selectedImport !== '') {
    $reportExportQuery['lote'] = $selectedImport;
}
if ($selectedApuImport !== '') {
    $reportExportQuery['apu_lote'] = $selectedApuImport;
}
if ($reportEndDate !== '') {
    $reportExportQuery['hasta'] = $reportEndDate;
}
if ($reportMonth !== '') {
    $reportExportQuery['mes'] = $reportMonth;
}
if ($reportMaterial !== '') {
    $reportExportQuery['material'] = $reportMaterial;
}
if ($reportClient !== '') {
    $reportExportQuery['cliente'] = $reportClient;
}
$reportExportQuery['exportar'] = 'csv';
$reportExportUrl = $costReportUrl . '?' . http_build_query($reportExportQuery);
$apuComponentLabels = array(
    'costo_insumos' => 'Insumos',
    'costo_maquinaria' => 'Maquinaria',
    'costo_mano_obra' => 'Mano de obra',
    'costo_fondos_operaciones' => 'Fondos operativos',
    'costo_impuesto_explotacion' => 'Impuesto de explotación',
    'costo_guia_circulacion' => 'Guía de circulación',
    'costo_minas_lara' => 'Minas Lara',
    'costo_royalty_adelto' => 'Royalty Adelto',
    'costo_transporte_granzon' => 'Transporte granzón',
    'costo_royalty_lavador' => 'Royalty lavador',
    'costo_gasoil' => 'Gasoil',
    'costo_transporte_piedra_papa' => 'Transporte piedra papa',
    'costo_administracion' => 'Administración',
    'costo_utilidad' => 'Utilidad APU'
);
$flash = isset($_SESSION['agregados_estructura_flash']) && is_array($_SESSION['agregados_estructura_flash'])
    ? $_SESSION['agregados_estructura_flash']
    : null;
unset($_SESSION['agregados_estructura_flash']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo agregados_particular_escape($viewDetails[$vista]['title']); ?> | Agregados ACM</title>
  <link rel="stylesheet" href="../css/concreto-movimientos.css?v=<?php echo filemtime(dirname(__DIR__) . '/css/concreto-movimientos.css'); ?>">
</head>
<body>
<header class="cm-header">
  <a class="cm-brand" href="<?php echo agregados_particular_escape($portalUrl); ?>">
    <img src="../images/acm-logo.jpeg" alt="ACM">
    <span><strong>ACM · Agregados</strong><small><?php echo agregados_particular_escape($viewDetails[$vista]['title']); ?></small></span>
  </a>
  <nav aria-label="Navegación">
    <a href="<?php echo agregados_particular_escape($portalUrl); ?>">Portal ACM</a>
    <a href="<?php echo agregados_particular_escape($movimientosUrl); ?>">Movimientos</a>
    <a href="<?php echo agregados_particular_escape($informesUrl); ?>">Agregados y APU</a>
    <a href="<?php echo agregados_particular_escape($logoutUrl); ?>">Cerrar sesión</a>
  </nav>
</header>

<main class="cm-page">
  <section class="cm-intro">
    <p class="cm-eyebrow"><?php echo agregados_particular_escape($viewDetails[$vista]['eyebrow']); ?></p>
    <h1><?php echo agregados_particular_escape($viewDetails[$vista]['title']); ?></h1>
    <p><?php echo agregados_particular_escape($viewDetails[$vista]['description']); ?></p>
  </section>

  <?php if ($error !== ''): ?>
    <div class="cm-alert cm-alert--danger" role="alert"><?php echo agregados_particular_escape($error); ?></div>
  <?php endif; ?>
  <?php if ($flash !== null && isset($flash['message'])): ?>
    <div class="cm-alert cm-alert--success" role="status"><?php echo agregados_particular_escape($flash['message']); ?></div>
  <?php endif; ?>

  <nav class="cm-cost-tabs" aria-label="Apartados de agregados">
    <?php foreach ($tabLabels as $tab => $label): ?>
      <a href="<?php echo agregados_particular_escape($tabHref($tab)); ?>" <?php echo $vista === $tab ? 'aria-current="page"' : ''; ?>><?php echo agregados_particular_escape($label); ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if (count($importaciones) > 0): ?>
    <section class="cm-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Fuente</p><h2>Seleccionar lote</h2></div>
        <span class="cm-badge"><?php echo count($datos['movimientos']); ?> filas · <?php echo count($globalApuStructures); ?> estructuras APU globales</span>
      </div>
      <form class="cm-cost-filters" method="get">
        <input type="hidden" name="vista" value="<?php echo agregados_particular_escape($vista); ?>">
        <label>Lote de movimientos
          <select name="lote">
            <option value="">Sin lote de movimientos</option>
            <?php foreach ($importacionesMovimientos as $importacion): ?>
              <option value="<?php echo (int) $importacion['id']; ?>" <?php echo (string) $importacion['id'] === $selectedImport ? 'selected' : ''; ?>>
                #<?php echo (int) $importacion['id']; ?> · <?php echo agregados_particular_escape($importacion['archivo_movimientos']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Versión APU
          <select name="apu_lote">
            <option value="">Sin estructuras APU</option>
            <?php foreach ($importacionesApu as $importacion): ?>
              <option value="<?php echo (int) $importacion['id']; ?>" <?php echo (string) $importacion['id'] === $selectedApuImport ? 'selected' : ''; ?>>
                #<?php echo (int) $importacion['id']; ?> · <?php echo agregados_particular_escape($importacion['archivo_apu']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="cm-filter-actions"><button type="submit">Aplicar</button></div>
      </form>
      <p class="cm-help">
        Macro: <?php echo agregados_particular_escape($selectedImportInfo['archivo_movimientos'] ?? 'No seleccionada'); ?> ·
        APU: <?php echo agregados_particular_escape($selectedApuImportInfo['archivo_apu'] ?? 'No seleccionado'); ?>.
      </p>
    </section>

    <?php if ($vista === 'costos'): ?>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Catálogo APU global</p><h2>Estructuras por tipo de agregado</h2></div>
          <span class="cm-badge"><?php echo count($globalApuStructures); ?> estructuras · <?php echo count($datos['apus']); ?> filas fuente</span>
        </div>
        <p class="cm-help">Las estructuras se agrupan por material y P.U.; las copias idénticas de distintos meses forman una sola muestra global y se aplican a todos los meses.<?php echo $esAdministrador ? ' Edita los componentes y el P.U. desde cada tarjeta; el cambio se guarda en la versión seleccionada y se propaga a sus copias idénticas.' : ''; ?></p>
        <?php if (count($globalApuStructures) > 0): ?>
          <section class="cm-cost-groups" aria-label="Estructuras APU por material">
            <?php foreach ($globalApuStructures as $structureIndex => $reference): ?>
              <article class="cm-panel cm-cost-group">
                <div class="cm-panel-heading">
                  <div><p class="cm-eyebrow">Muestra global · aplica a todos los meses</p><h2><?php echo agregados_particular_escape($reference['material']); ?></h2></div>
                  <span class="cm-badge"><?php echo agregados_particular_monto($reference['precio_unitario']); ?> / m³</span>
                </div>
                <?php if ($esAdministrador): ?>
                  <form method="post" class="cm-agapu-editor">
                    <input type="hidden" name="csrf" value="<?php echo agregados_particular_escape($_SESSION['agregados_estructura_csrf']); ?>">
                    <input type="hidden" name="guardar_estructura_apu" value="1">
                    <input type="hidden" name="apu_lote" value="<?php echo (int) $selectedApuImport; ?>">
                    <?php foreach ($reference['ids'] as $recordId): ?>
                      <input type="hidden" name="ids[]" value="<?php echo (int) $recordId; ?>">
                    <?php endforeach; ?>
                    <label class="cm-apu-price-field" for="apu-price-<?php echo (int) $structureIndex; ?>">P.U. APU (USD/m³)
                      <input id="apu-price-<?php echo (int) $structureIndex; ?>" type="number" min="0" max="9999999999.9999" step="0.0001" name="valores[precio_unitario]" value="<?php echo number_format((float) $reference['precio_unitario'], 4, '.', ''); ?>" required>
                    </label>
                <?php endif; ?>
                <div class="cm-table-scroll cm-cost-table-scroll">
                  <table class="cm-cost-table">
                    <thead><tr><th>Componente</th><th>Valor</th><th>Unidad</th></tr></thead>
                    <tbody>
                      <?php foreach ($apuComponentLabels as $field => $label): ?>
                        <tr>
                          <td><?php echo agregados_particular_escape($label); ?></td>
                          <td class="cm-number">
                            <?php if ($esAdministrador): ?>
                              <label class="cm-sr-only" for="apu-value-<?php echo (int) $structureIndex; ?>-<?php echo agregados_particular_escape($field); ?>"><?php echo agregados_particular_escape($label); ?> (USD/m³)</label>
                              <input id="apu-value-<?php echo (int) $structureIndex; ?>-<?php echo agregados_particular_escape($field); ?>" type="number" min="0" max="9999999999.9999" step="0.0001" name="valores[<?php echo agregados_particular_escape($field); ?>]" value="<?php echo number_format((float) ($reference[$field] ?? 0), 4, '.', ''); ?>" required>
                            <?php else: ?>
                              <?php echo agregados_particular_monto($reference[$field] ?? null); ?>
                            <?php endif; ?>
                          </td>
                          <td>USD/m³</td>
                        </tr>
                      <?php endforeach; ?>
                      <tr><td>Costo estructurado total</td><td class="cm-number"><?php echo agregados_particular_monto($reference['costo_total_m3']); ?></td><td>USD/m³</td></tr>
                    </tbody>
                  </table>
                </div>
                <?php if ($esAdministrador): ?>
                    <div class="cm-cost-save"><button type="submit">Guardar estructura</button></div>
                  </form>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          </section>
        <?php else: ?>
          <div class="cm-empty">La versión APU seleccionada no contiene estructuras.</div>
        <?php endif; ?>
      </section>

    <?php elseif ($vista === 'particulares'): ?>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Tarifas por cliente y material</p><h2>Asignación de estructuras particulares</h2></div>
          <span class="cm-badge"><?php echo count($particularGroups); ?> grupos</span>
        </div>
        <p class="cm-help">La coincidencia APU se resuelve por material y P.U. exacto a dos decimales, sin depender del mes. Cada tarjeta reúne los movimientos del cliente para ese material y tarifa; si no existe una coincidencia única, queda pendiente y no se asigna un costo arbitrario. Las filas sin volumen ni despacho (por ejemplo, abonos aislados) no generan tarjetas ni se mezclan en sus detalles; siguen disponibles en Datos de Macro y los informes.</p>
        <?php if (count($particularGroups) > 0): ?>
          <section class="cm-cost-groups" aria-label="Estructuras particulares por cliente y material">
            <?php foreach ($particularGroups as $group): ?>
              <?php
              $reference = $group['apu'];
              $matchStatus = $group['estado'] === 'Asignada'
                  ? 'coincidencia'
                  : ($group['estado'] === 'Ambigua' ? 'ambigua' : 'sin_coincidencia');
              $matchLabel = $matchStatus === 'coincidencia'
                  ? 'coincidencia exacta'
                  : ($matchStatus === 'ambigua' ? 'requiere revisión' : 'sin coincidencia');
              ?>
              <article class="cm-panel cm-cost-group cm-cost-particular cm-cost-particular--<?php echo agregados_particular_escape($matchStatus); ?>">
                <div class="cm-panel-heading">
                  <div><p class="cm-eyebrow"><?php echo agregados_particular_escape($group['material']); ?> · <?php echo agregados_particular_escape($matchLabel); ?></p><h2><?php echo agregados_particular_escape($group['cliente']); ?></h2></div>
                  <span class="cm-badge"><?php echo agregados_particular_monto($group['precio_efectivo']); ?> / m³</span>
                </div>
                <p class="cm-help">
                  <?php if ($reference !== null): ?>
                    Coincidencia exacta con la estructura global de <?php echo agregados_particular_escape($reference['material']); ?> · P.U. APU <?php echo agregados_particular_monto($reference['precio_unitario']); ?>/m³. Aplica a todos los meses.
                  <?php elseif ($matchStatus === 'ambigua'): ?>
                    Hay más de una estructura global para este material y P.U.; requiere revisión antes de asignar.
                  <?php else: ?>
                    No existe una estructura global para este material y P.U.; los costos permanecen pendientes.
                  <?php endif; ?>
                  <?php echo count($group['filas']); ?> movimientos · <?php echo agregados_particular_monto($group['cantidad'], ''); ?> m³ ·
                  despacho: <?php echo agregados_particular_monto($group['despacho']); ?> ·
                  costo estimado: <?php echo agregados_particular_monto($group['costo_estimado']); ?> ·
                  utilidad estimada: <?php echo agregados_particular_monto($group['utilidad_estimada']); ?>.
                </p>
                <?php if ($reference !== null): ?>
                  <div class="cm-table-scroll cm-cost-table-scroll">
                    <table class="cm-cost-table">
                      <thead><tr><th>Componente</th><th>Valor unitario</th><th>Unidad</th></tr></thead>
                      <tbody>
                        <?php foreach ($apuComponentLabels as $field => $label): ?>
                          <tr><td><?php echo agregados_particular_escape($label); ?></td><td class="cm-number"><?php echo agregados_particular_monto($reference[$field] ?? null); ?></td><td>USD/m³</td></tr>
                        <?php endforeach; ?>
                        <tr><td>Costo estructurado total</td><td class="cm-number"><?php echo agregados_particular_monto($reference['costo_total_m3']); ?></td><td>USD/m³</td></tr>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
                <details class="cm-ag-particular-details">
                  <summary>Ver <?php echo count($group['filas']); ?> movimientos fuente</summary>
                  <?php echo agregados_particular_detalle($group['filas']); ?>
                </details>
              </article>
            <?php endforeach; ?>
          </section>
        <?php else: ?>
          <div class="cm-empty">No hay despachos normales con cliente para comparar.</div>
        <?php endif; ?>
        <p class="cm-note"><strong>Exclusiones:</strong> los fletes se muestran por separado en Transporte; Gasoil, RC-250 y Cemento Tipo I no se consideran agregados. Incobrables, cruces y anuladas tampoco forman parte de estas estructuras ni de sus costos.</p>
      </section>

    <?php elseif ($vista === 'transporte'): ?>
      <section class="cm-summary" aria-label="Resumen de transporte">
        <article><span>Fletes registrados</span><strong><?php echo number_format(count($transportRows), 0, ',', '.'); ?></strong></article>
        <article><span>Asociados a un agregado</span><strong><?php echo number_format($transportStats['asociados'], 0, ',', '.'); ?></strong></article>
        <article><span>Pendientes por empate</span><strong><?php echo number_format($transportStats['ambiguos'], 0, ',', '.'); ?></strong></article>
        <article><span>Sin movimiento cercano</span><strong><?php echo number_format($transportStats['pendientes'], 0, ',', '.'); ?></strong></article>
        <article><span>Total de fletes</span><strong><?php echo agregados_particular_monto($transportStats['monto']); ?></strong></article>
      </section>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Categoría separada</p><h2>Fletes asociados a agregados</h2></div>
          <span class="cm-badge"><?php echo count($transportRows); ?> registros</span>
        </div>
        <p class="cm-help">Cada flete se asocia al despacho de agregado más cercano por fila de origen, exigiendo mismo cliente y fecha. Si no hay candidato o existe empate, queda pendiente para revisión. Estos montos no se suman al volumen ni al despacho de agregados.</p>
        <?php if (count($transportRows) > 0): ?>
          <div class="cm-table-scroll cm-ag-particular-summary">
            <table class="cm-ag-particular-table">
              <thead><tr><th>Fecha</th><th>Cliente</th><th>Boleta / fila de flete</th><th>Agregado asociado</th><th>Movimiento relacionado</th><th>Cantidad registrada</th><th>P.U. flete</th><th>Monto de transporte</th><th>Estado</th></tr></thead>
              <tbody>
                <?php foreach ($transportRows as $freight): ?>
                  <?php $linkedMovement = $freight['movimiento_asociado']; ?>
                  <tr>
                    <td><?php echo agregados_particular_escape($freight['fecha'] ?? '—'); ?></td>
                    <td><?php echo agregados_particular_escape($freight['cliente'] ?? '—'); ?></td>
                    <td><?php echo agregados_particular_escape(($freight['boleta'] ?? '') !== '' ? $freight['boleta'] : 'Fila ' . (int) ($freight['fila_origen'] ?? 0)); ?></td>
                    <td><?php echo agregados_particular_escape($linkedMovement['material'] ?? 'Pendiente'); ?></td>
                    <td>
                      <?php if ($linkedMovement !== null): ?>
                        <?php echo agregados_particular_escape(($linkedMovement['boleta'] ?? '') !== '' ? $linkedMovement['boleta'] : 'Fila ' . (int) $linkedMovement['fila_origen']); ?>
                        · <?php echo agregados_particular_escape($linkedMovement['fecha']); ?>
                        · fila <?php echo (int) $linkedMovement['fila_origen']; ?>
                      <?php else: ?>
                        —
                      <?php endif; ?>
                    </td>
                    <td class="cm-number"><?php echo agregados_particular_monto($freight['cantidad'] ?? null, ''); ?></td>
                    <td class="cm-number"><?php echo agregados_particular_monto($freight['precio_unitario'] ?? null); ?></td>
                    <td class="cm-number"><?php echo agregados_particular_monto($freight['monto_despacho'] ?? null); ?></td>
                    <td><?php echo agregados_particular_escape($freight['estado_estructura']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot><tr><th colspan="7">Total transporte</th><th class="cm-number"><?php echo agregados_particular_monto($transportStats['monto']); ?></th><th></th></tr></tfoot>
            </table>
          </div>
        <?php else: ?>
          <div class="cm-empty">No se encontraron movimientos registrados como flete en este lote.</div>
        <?php endif; ?>
      </section>

    <?php elseif ($vista === 'ajustes'): ?>
      <section class="cm-summary" aria-label="Resumen de cruces y descuentos">
        <article><span>Cruces encontrados</span><strong><?php echo number_format($adjustmentCounts['cruce'], 0, ',', '.'); ?></strong></article>
        <article><span>Monto de cruces a sumar</span><strong><?php echo agregados_particular_monto(array_sum($adjustmentByMaterial['cruce']) + $adjustmentGlobal['cruce']); ?></strong></article>
        <article><span>Descuentos encontrados</span><strong><?php echo number_format($adjustmentCounts['descuento'], 0, ',', '.'); ?></strong></article>
        <article><span>Monto de descuentos a restar</span><strong><?php echo agregados_particular_monto(array_sum($adjustmentByMaterial['descuento']) + $adjustmentGlobal['descuento']); ?></strong></article>
        <article><span>Ajuste neto</span><strong><?php echo agregados_particular_monto(
            array_sum($adjustmentByMaterial['cruce']) + $adjustmentGlobal['cruce']
            - array_sum($adjustmentByMaterial['descuento']) - $adjustmentGlobal['descuento']
        ); ?></strong></article>
      </section>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Se suma al consolidado</p><h2>Cruces</h2></div>
          <span class="cm-badge"><?php echo $adjustmentCounts['cruce']; ?> registros</span>
        </div>
        <p class="cm-help">Se incluye cualquier fila donde aparezca “CRUCE”. El ajuste usa el monto de Despacho (valor absoluto), nunca el Abono. Si se identifica un agregado se asigna a ese material; de lo contrario queda como ajuste global.</p>
        <?php if (count($crossRows) > 0): ?>
          <?php echo agregados_particular_ajustes_detalle($crossRows); ?>
        <?php else: ?>
          <div class="cm-empty">No se encontraron cruces en este lote.</div>
        <?php endif; ?>
      </section>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Se resta del consolidado</p><h2>Descuentos</h2></div>
          <span class="cm-badge"><?php echo $adjustmentCounts['descuento']; ?> registros</span>
        </div>
        <p class="cm-help">Se incluyen las filas cuyo Concepto sea exactamente “DESCUENTO”. El ajuste usa el monto de Despacho (valor absoluto), nunca el Abono. Si se identifica un agregado se descuenta de ese material; de lo contrario queda como ajuste global.</p>
        <?php if (count($discountRows) > 0): ?>
          <?php echo agregados_particular_ajustes_detalle($discountRows); ?>
        <?php else: ?>
          <div class="cm-empty">No se encontraron descuentos explícitos en este lote.</div>
        <?php endif; ?>
      </section>

    <?php elseif ($vista === 'macro'): ?>
      <section class="cm-summary" aria-label="Filas de Macro por clasificación">
        <article><span>Despachos de agregados</span><strong><?php echo number_format($classificationCounts['normal'], 0, ',', '.'); ?></strong></article>
        <article><span>Fletes · Transporte</span><strong><?php echo number_format($classificationCounts['transporte'], 0, ',', '.'); ?></strong></article>
        <article><span>Materiales no agregados</span><strong><?php echo number_format($classificationCounts['no_agregado'], 0, ',', '.'); ?></strong></article>
        <article><span>Descuentos separados</span><strong><?php echo number_format($classificationCounts['descuento'], 0, ',', '.'); ?></strong></article>
        <article><span>Incobrables separados</span><strong><?php echo number_format($totalIncobrableRows, 0, ',', '.'); ?></strong></article>
        <article><span>Cruces excluidos</span><strong><?php echo number_format($totalCrossings, 0, ',', '.'); ?></strong></article>
        <article><span>Anuladas excluidas</span><strong><?php echo number_format($totalCancelled, 0, ',', '.'); ?></strong></article>
        <article><span>Filas mostradas</span><strong><?php echo number_format(count($macroRows), 0, ',', '.'); ?></strong></article>
      </section>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Archivo fuente</p><h2>Datos de Macro desde el 11/11/2026</h2></div>
          <span class="cm-badge"><?php echo agregados_particular_escape($selectedImportInfo['archivo_movimientos'] ?? 'Sin lote'); ?></span>
        </div>
        <p class="cm-help">Esta vista conserva las filas importadas para consulta y señala su clasificación. La presencia aquí de un cruce o anulación no significa que se incluya en los cálculos.</p>
        <?php if (count($macroRows) > 0): ?>
          <?php echo agregados_particular_macro_detalle($macroRows); ?>
        <?php else: ?>
          <div class="cm-empty">No hay filas de Macro en el período considerado.</div>
        <?php endif; ?>
      </section>

    <?php elseif ($vista === 'volumen-mensual'): ?>
      <section class="cm-summary" aria-label="Volumen agregado del período">
        <article><span>Volumen normal</span><strong><?php echo agregados_particular_monto($summaryTotals['cantidad'], ''); ?> m³</strong></article>
        <article><span>Despachos de agregados</span><strong><?php echo number_format($summaryTotals['movimientos'], 0, ',', '.'); ?></strong></article>
        <article><span>Volumen incobrable separado</span><strong><?php echo agregados_particular_monto(array_sum(array_column($incobrableGroups, 'cantidad')), ''); ?> m³</strong></article>
        <article><span>Cruces excluidos</span><strong><?php echo number_format($totalCrossings, 0, ',', '.'); ?></strong></article>
        <article><span>Anuladas excluidas</span><strong><?php echo number_format($totalCancelled, 0, ',', '.'); ?></strong></article>
      </section>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Por mes y material</p><h2>Volumen despachado</h2></div>
          <span class="cm-badge"><?php echo count($volumeGroups); ?> grupos</span>
        </div>
        <div class="cm-table-scroll cm-ag-particular-summary">
          <table class="cm-ag-particular-table">
            <thead><tr><th>Mes</th><th>Tipo de agregado</th><th>Despachos</th><th>Volumen (m³)</th><th>Volumen pendiente de estructura (m³)</th><th>Volumen incobrable separado (m³)</th><th>Filas incobrables</th></tr></thead>
            <tbody>
              <?php foreach ($volumeGroups as $group): ?>
                <tr>
                  <td><?php echo agregados_particular_escape($group['periodo']); ?></td>
                  <td><?php echo agregados_particular_escape($group['material']); ?></td>
                  <td class="cm-number"><?php echo $group['despachos']; ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($group['volumen_normal'], ''); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($group['volumen_pendiente'], ''); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($group['volumen_incobrable'], ''); ?></td>
                  <td class="cm-number"><?php echo $group['filas_incobrables']; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2">Total</th><th class="cm-number"><?php echo number_format($summaryTotals['movimientos'], 0, ',', '.'); ?></th><th class="cm-number"><?php echo agregados_particular_monto($summaryTotals['cantidad'], ''); ?></th><th class="cm-number"><?php echo agregados_particular_monto($summaryTotals['volumen_pendiente'], ''); ?></th><th class="cm-number"><?php echo agregados_particular_monto(array_sum(array_column($incobrableGroups, 'cantidad')), ''); ?></th><th class="cm-number"><?php echo number_format($totalIncobrableRows, 0, ',', '.'); ?></th></tr></tfoot>
          </table>
        </div>
        <?php if (count($volumeGroups) === 0): ?><div class="cm-empty">No hay volúmenes en el período considerado.</div><?php endif; ?>
      </section>

    <?php elseif ($vista === 'resumen-total'): ?>
      <section class="cm-summary" aria-label="Resumen total de agregados">
        <article><span>Despachos de agregados</span><strong><?php echo number_format($summaryTotals['movimientos'], 0, ',', '.'); ?></strong></article>
        <article><span>Volumen despachado</span><strong><?php echo agregados_particular_monto($summaryGrandTotals['volumen'], ''); ?> m³</strong></article>
        <article><span>Total de los meses</span><strong><?php echo agregados_particular_monto($summaryGrandTotals['total_meses']); ?></strong></article>
        <article><span>Cruces a sumar</span><strong><?php echo agregados_particular_monto($summaryGrandTotals['cruces']); ?></strong></article>
        <article><span>Transportes a sumar</span><strong><?php echo agregados_particular_monto($summaryGrandTotals['transportes']); ?></strong></article>
        <article><span>Descuentos a restar</span><strong><?php echo agregados_particular_monto($summaryGrandTotals['descuentos']); ?></strong></article>
        <article><span>Total ajustado</span><strong><?php echo agregados_particular_monto($summaryGrandTotals['total_ajustado']); ?></strong></article>
      </section>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Control consolidado · desde 11/11/2026</p><h2>Total por agregado, con desglose mensual</h2></div>
          <span class="cm-badge"><?php echo count($monthlyMaterialSummary); ?> agregados</span>
        </div>
        <p class="cm-help">El total ajustado se calcula así: suma de los montos de Despacho de todos los meses + cruces + transportes − descuentos. Los abonos no se utilizan. Los fletes se asignan al agregado relacionado cuando existe una asociación; los ajustes sin agregado identificable se muestran en una fila global, sin repartirlos entre materiales.</p>
        <div class="cm-table-scroll cm-ag-particular-summary">
          <table class="cm-ag-particular-table">
            <thead>
              <tr>
                <th>Tipo de agregado</th>
                <?php foreach ($summaryMonths as $monthKey => $monthLabel): ?><th><?php echo agregados_particular_escape($monthLabel); ?> ($)</th><?php endforeach; ?>
                <th>Despachos</th><th>Volumen acumulado (m³)</th><th>Suma de meses ($)</th><th>Cruces (+) ($)</th><th>Transportes (+) ($)</th><th>Descuentos (-) ($)</th><th>Total ajustado ($)</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($monthlyMaterialSummary as $materialSummary): ?>
                <tr>
                  <td><?php echo agregados_particular_escape($materialSummary['material']); ?></td>
                  <?php foreach ($summaryMonths as $monthKey => $monthLabel): ?>
                    <td class="cm-number"><?php echo agregados_particular_monto($materialSummary['meses'][$monthKey] ?? 0); ?></td>
                  <?php endforeach; ?>
                  <td class="cm-number"><?php echo number_format($materialSummary['despachos'], 0, ',', '.'); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($materialSummary['volumen'], ''); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($materialSummary['total_meses']); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($materialSummary['cruces']); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($materialSummary['transportes']); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($materialSummary['descuentos']); ?></td>
                  <td class="cm-number"><strong><?php echo agregados_particular_monto($materialSummary['total_ajustado']); ?></strong></td>
                </tr>
              <?php endforeach; ?>
            <?php if ($adjustmentGlobal['cruce'] > 0 || $transportGlobal > 0 || $adjustmentGlobal['descuento'] > 0): ?>
              <tr>
                <th>Ajustes y transportes globales · sin agregado identificable</th>
                <?php foreach ($summaryMonths as $monthKey => $monthLabel): ?><td class="cm-number">—</td><?php endforeach; ?>
                <td class="cm-number">—</td>
                <td class="cm-number">—</td>
                <td class="cm-number"><?php echo agregados_particular_monto(0); ?></td>
                <td class="cm-number"><?php echo agregados_particular_monto($adjustmentGlobal['cruce']); ?></td>
                <td class="cm-number"><?php echo agregados_particular_monto($transportGlobal); ?></td>
                <td class="cm-number"><?php echo agregados_particular_monto($adjustmentGlobal['descuento']); ?></td>
                <td class="cm-number"><strong><?php echo agregados_particular_monto($adjustmentGlobal['cruce'] + $transportGlobal - $adjustmentGlobal['descuento']); ?></strong></td>
              </tr>
            <?php endif; ?>
            </tbody>
            <tfoot>
              <tr>
                <th>TOTAL</th>
                <?php foreach ($summaryMonths as $monthKey => $monthLabel): ?>
                  <?php $monthTotal = 0.0; foreach ($monthlyMaterialSummary as $materialSummary) { $monthTotal += (float) ($materialSummary['meses'][$monthKey] ?? 0); } ?>
                  <th class="cm-number"><?php echo agregados_particular_monto($monthTotal); ?></th>
                <?php endforeach; ?>
                <th class="cm-number"><?php echo number_format($summaryTotals['movimientos'], 0, ',', '.'); ?></th>
                <th class="cm-number"><?php echo agregados_particular_monto($summaryGrandTotals['volumen'], ''); ?></th>
                <th class="cm-number"><?php echo agregados_particular_monto($summaryGrandTotals['total_meses']); ?></th>
                <th class="cm-number"><?php echo agregados_particular_monto($summaryGrandTotals['cruces']); ?></th>
                <th class="cm-number"><?php echo agregados_particular_monto($summaryGrandTotals['transportes']); ?></th>
                <th class="cm-number"><?php echo agregados_particular_monto($summaryGrandTotals['descuentos']); ?></th>
                <th class="cm-number"><?php echo agregados_particular_monto($summaryGrandTotals['total_ajustado']); ?></th>
              </tr>
            </tfoot>
          </table>
        </div>
      </section>

    <?php elseif ($vista === 'informes'): ?>
      <section class="cm-panel">
        <div class="cm-panel-heading">
          <div><p class="cm-eyebrow">Filtros</p><h2>Generar informe de agregados</h2></div>
          <a class="cm-export" href="<?php echo agregados_particular_escape($reportExportUrl); ?>">Descargar CSV</a>
        </div>
        <form class="cm-cost-filters" method="get">
          <input type="hidden" name="vista" value="informes">
          <input type="hidden" name="lote" value="<?php echo agregados_particular_escape($selectedImport); ?>">
          <input type="hidden" name="apu_lote" value="<?php echo agregados_particular_escape($selectedApuImport); ?>">
          <label>Desde
            <input type="date" name="desde" min="2026-11-11" value="<?php echo agregados_particular_escape($reportStartDate); ?>">
          </label>
          <label>Hasta
            <input type="date" name="hasta" min="2026-11-11" value="<?php echo agregados_particular_escape($reportEndDate); ?>">
          </label>
          <label>Mes
            <select name="mes">
              <option value="">Todos los meses</option>
              <?php foreach ($availableMonths as $monthKey => $monthLabel): ?>
                <option value="<?php echo agregados_particular_escape($monthKey); ?>" <?php echo $reportMonth === $monthKey ? 'selected' : ''; ?>><?php echo agregados_particular_escape($monthLabel); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Material
            <select name="material">
              <option value="">Todos los materiales</option>
              <?php foreach ($availableMaterials as $materialKey => $materialLabel): ?>
                <option value="<?php echo agregados_particular_escape($materialKey); ?>" <?php echo $reportMaterial === $materialKey ? 'selected' : ''; ?>><?php echo agregados_particular_escape($materialLabel); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Cliente
            <input type="search" name="cliente" value="<?php echo agregados_particular_escape($reportClient); ?>" placeholder="Buscar cliente">
          </label>
          <div class="cm-filter-actions"><button type="submit">Aplicar filtros</button></div>
        </form>
        <p class="cm-help">El informe calcula únicamente despachos de agregados desde el 11/11/2026. Fletes, Gasoil, RC-250 y Cemento Tipo I no se incluyen en el volumen ni en los costos por agregado; los importes financieros permanecen en los saldos. Cruces, anuladas e incobrables se excluyen de este informe.</p>
      </section>
      <section class="cm-summary" aria-label="Indicadores del informe">
        <article><span>Despachos de agregados</span><strong><?php echo number_format($reportTotals['movimientos'], 0, ',', '.'); ?></strong></article>
        <article><span>Volumen</span><strong><?php echo agregados_particular_monto($reportTotals['cantidad'], ''); ?> m³</strong></article>
        <article><span>Facturado</span><strong><?php echo agregados_particular_monto($reportTotals['despacho']); ?></strong></article>
        <article><span>Costo estimado</span><strong><?php echo agregados_particular_monto($reportTotals['costo_estimado']); ?></strong></article>
        <article><span>Utilidad estimada</span><strong><?php echo agregados_particular_monto($reportTotals['utilidad_estimada']); ?></strong></article>
        <article><span>Volumen pendiente</span><strong><?php echo agregados_particular_monto($reportTotals['volumen_pendiente'], ''); ?> m³</strong></article>
      </section>
      <section class="cm-panel">
        <div class="cm-panel-heading"><div><p class="cm-eyebrow">Resultado filtrado</p><h2>Informe por mes y tipo de agregado</h2></div><span class="cm-badge"><?php echo count($reportGroups); ?> grupos</span></div>
        <?php if (count($reportGroups) > 0): ?>
          <div class="cm-table-scroll cm-ag-particular-summary">
            <table class="cm-ag-particular-table">
              <thead><tr><th>Mes</th><th>Material</th><th>Despachos</th><th>Volumen (m³)</th><th>Facturado ($)</th><th>Abonado ($)</th><th>Por cobrar ($)</th><th>Costo ($)</th><th>Utilidad ($)</th><th>Pendiente (m³)</th><th>Detalle</th></tr></thead>
              <tbody>
                <?php foreach ($reportGroups as $group): ?>
                  <tr>
                    <td><?php echo agregados_particular_escape($group['periodo']); ?></td>
                    <td><?php echo agregados_particular_escape($group['material']); ?></td>
                    <td class="cm-number"><?php echo count($group['filas']); ?></td>
                    <td class="cm-number"><?php echo agregados_particular_monto($group['cantidad'], ''); ?></td>
                    <td class="cm-number"><?php echo agregados_particular_monto($group['despacho']); ?></td>
                    <td class="cm-number"><?php echo agregados_particular_monto($group['abono']); ?></td>
                    <td class="cm-number"><?php echo agregados_particular_monto($group['por_cancelar']); ?></td>
                    <td class="cm-number"><?php echo agregados_particular_monto($group['costo_estimado']); ?></td>
                    <td class="cm-number"><?php echo agregados_particular_monto($group['utilidad_estimada']); ?></td>
                    <td class="cm-number"><?php echo agregados_particular_monto($group['volumen_pendiente'], ''); ?></td>
                    <td><details class="cm-ag-particular-details"><summary>Ver filas</summary><?php echo agregados_particular_detalle($group['filas']); ?></details></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="cm-empty">No hay despachos normales que coincidan con los filtros seleccionados.</div>
        <?php endif; ?>
      </section>

    <?php elseif ($vista === 'aplicados'): ?>
    <section class="cm-summary" aria-label="Estado de asignación de estructuras">
      <article><span>Despachos con estructura</span><strong><?php echo number_format($totalAssigned, 0, ',', '.'); ?></strong></article>
      <article><span>Despachos pendientes</span><strong><?php echo number_format($totalPending, 0, ',', '.'); ?></strong></article>
      <article><span>Cuenta incobrable · Guamasire</span><strong><?php echo number_format($totalIncobrableRows, 0, ',', '.'); ?></strong></article>
      <article><span>Cruces excluidos</span><strong><?php echo number_format($totalCrossings, 0, ',', '.'); ?></strong></article>
      <article><span>Anuladas excluidas</span><strong><?php echo number_format($totalCancelled, 0, ',', '.'); ?></strong></article>
    </section>

    <section class="cm-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Control de asignación</p><h2>Resumen mensual por material</h2></div>
        <span class="cm-badge"><?php echo count($appliedMonthGroups); ?> grupos</span>
      </div>
      <p class="cm-help">
        Solo se consideran despachos de agregados desde el 11/11/2026. Los abonos sin volumen ni despacho no se incluyen en estas estructuras; siguen disponibles en Macro e Informes. Fletes, Gasoil, RC-250 y Cemento Tipo I quedan fuera de estos costos. El P.U. de la Macro (o despacho ÷ volumen si falta) se compara con el P.U. de la estructura global, redondeado a dos decimales y aplicable a todos los meses. Sin coincidencia única, el despacho queda pendiente. Los cruces, anuladas e incobrables no generan costos.
      </p>
      <?php if (count($appliedMonthGroups) > 0): ?>
        <div class="cm-table-scroll cm-ag-particular-summary">
          <table class="cm-ag-particular-table">
            <thead><tr><th>Mes</th><th>Material</th><th>Movimientos</th><th>Volumen (m³)</th><th>Despacho ($)</th><th>Costo estimado ($)</th><th>Utilidad estimada ($)</th><th>Volumen pendiente (m³)</th><th>Detalle</th></tr></thead>
            <tbody>
              <?php foreach ($appliedMonthGroups as $group): ?>
                <tr>
                  <td><?php echo agregados_particular_escape($group['periodo']); ?></td>
                  <td><?php echo agregados_particular_escape($group['material']); ?></td>
                  <td class="cm-number"><?php echo count($group['filas']); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($group['cantidad'], ''); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($group['despacho']); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($group['costo_estimado']); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($group['utilidad_estimada']); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($group['volumen_pendiente'], ''); ?></td>
                  <td><details class="cm-ag-particular-details"><summary>Ver filas</summary><?php echo agregados_particular_detalle($group['filas']); ?></details></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="cm-empty">No hay despachos normales con volumen para comparar en este lote.</div>
      <?php endif; ?>
    </section>

    <section class="cm-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Detalle por tarifa</p><h2>Estructuras aplicadas y pendientes</h2></div>
        <span class="cm-badge"><?php echo count($costGroups); ?> grupos</span>
      </div>
      <?php if (count($costGroups) > 0): ?>
        <section class="cm-cost-groups" aria-label="Estructuras de costos aplicadas y pendientes">
          <?php foreach ($costGroups as $group): ?>
            <?php
            $reference = $group['apu'];
            $components = array(
                'costo_insumos' => 'Insumos',
                'costo_maquinaria' => 'Maquinaria',
                'costo_mano_obra' => 'Mano de obra',
                'costo_fondos_operaciones' => 'Fondos operativos',
                'costo_impuesto_explotacion' => 'Impuesto de explotación',
                'costo_guia_circulacion' => 'Guía de circulación',
                'costo_minas_lara' => 'Minas Lara',
                'costo_royalty_adelto' => 'Royalty Adelto',
                'costo_transporte_granzon' => 'Transporte granzón',
                'costo_royalty_lavador' => 'Royalty lavador',
                'costo_gasoil' => 'Gasoil',
                'costo_transporte_piedra_papa' => 'Transporte piedra papa',
                'costo_administracion' => 'Administración',
                'costo_utilidad' => 'Utilidad APU'
            );
            ?>
            <article class="cm-panel cm-cost-group cm-ag-particular-card">
              <div class="cm-panel-heading">
                <div><p class="cm-eyebrow"><?php echo agregados_particular_escape($group['periodo']); ?> · estructura APU</p><h2><?php echo agregados_particular_escape($group['material']); ?></h2></div>
                <span class="cm-badge"><?php echo agregados_particular_monto($group['precio_efectivo']); ?> / m³</span>
              </div>
              <p class="cm-help">
                Estado: <?php echo agregados_particular_escape($group['estado']); ?> ·
                <?php echo count($group['filas']); ?> despachos · <?php echo agregados_particular_monto($group['cantidad'], ''); ?> m³ ·
                facturado: <?php echo agregados_particular_monto($group['despacho']); ?>.
                <?php if ($reference !== null): ?>
                  P.U. APU: <?php echo agregados_particular_monto($reference['precio_unitario']); ?>/m³ ·
                  costo estimado: <?php echo agregados_particular_monto($group['costo_estimado']); ?> ·
                  utilidad estimada: <?php echo agregados_particular_monto($group['utilidad_estimada']); ?>.
                <?php else: ?>
                  Sin una estructura global única para el mismo material y P.U.; este grupo queda pendiente y no se calcula su costo.
                <?php endif; ?>
              </p>
              <?php if ($reference !== null): ?>
              <div class="cm-table-scroll cm-cost-table-scroll">
                <table class="cm-cost-table">
                  <thead><tr><th>Componente de referencia</th><th>Valor unitario</th><th>Unidad</th></tr></thead>
                  <tbody>
                    <?php foreach ($components as $field => $label): ?>
                      <tr><td><?php echo agregados_particular_escape($label); ?></td><td class="cm-number"><?php echo agregados_particular_monto($reference[$field] ?? null); ?></td><td>USD/m³</td></tr>
                    <?php endforeach; ?>
                    <tr><td>Costo estructurado total</td><td class="cm-number"><?php echo agregados_particular_monto($reference['costo_total_m3']); ?></td><td>USD/m³</td></tr>
                  </tbody>
                </table>
              </div>
              <?php endif; ?>
              <details class="cm-ag-particular-details">
                <summary>Ver <?php echo count($group['filas']); ?> movimientos fuente</summary>
                <?php echo agregados_particular_detalle($group['filas']); ?>
              </details>
            </article>
          <?php endforeach; ?>
        </section>
      <?php else: ?>
        <div class="cm-empty">No hay despachos normales que deban asociarse a una estructura en el período seleccionado.</div>
      <?php endif; ?>
    </section>

    <section class="cm-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Clasificación separada</p><h2>Cuenta incobrable · Guamasire saque mate grueso</h2></div>
        <span class="cm-badge"><?php echo $totalIncobrableRows; ?> filas · fuera de estructuras</span>
      </div>
      <p class="cm-help">Estas filas se identifican como cuenta incobrable y no participan en el resumen normal ni en el cálculo de costos.</p>
      <?php if (count($incobrableGroups) > 0): ?>
        <div class="cm-table-scroll cm-ag-particular-summary">
          <table class="cm-ag-particular-table">
            <thead><tr><th>Mes</th><th>Material</th><th>Filas</th><th>Volumen (m³)</th><th>Despacho ($)</th><th>Detalle</th></tr></thead>
            <tbody>
              <?php foreach ($incobrableGroups as $group): ?>
                <tr>
                  <td><?php echo agregados_particular_escape($group['periodo']); ?></td>
                  <td><?php echo agregados_particular_escape($group['material']); ?></td>
                  <td class="cm-number"><?php echo count($group['filas']); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($group['cantidad'], ''); ?></td>
                  <td class="cm-number"><?php echo agregados_particular_monto($group['despacho']); ?></td>
                  <td><details class="cm-ag-particular-details"><summary>Ver filas</summary><?php echo agregados_particular_detalle($group['filas']); ?></details></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="cm-empty">No se encontraron filas de esta cuenta en el lote seleccionado.</div>
      <?php endif; ?>
    </section>
    <p class="cm-note"><strong>Reglas aplicadas:</strong> análisis desde el 11/11/2026; asignación global por material y P.U. exacto a dos decimales, válida para todos los meses. La utilidad estimada descuenta la partida “Utilidad APU”. Si hay estructuras distintas para el mismo material y P.U. o no hay coincidencia, el grupo queda pendiente. Guamasire se separa como cuenta incobrable y los cruces/anuladas se excluyen.</p>
    <?php endif; ?>
  <?php elseif ($error === ''): ?>
    <section class="cm-panel cm-empty-state">
      <h2>Aún no hay una importación de agregados</h2>
      <p>Importa la macro de despachos y el libro APU desde Agregados ACM para generar las estructuras particulares.</p>
      <a class="cm-secondary-button" href="<?php echo agregados_particular_escape($informesUrl); ?>">Abrir Agregados y APU</a>
    </section>
  <?php endif; ?>
</main>
</body>
</html>
