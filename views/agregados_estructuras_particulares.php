<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../bd/agregados_importador.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/agregados_estructuras_particulares.php');
    exit;
}

$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$movimientosUrl = $esAdministrador ? 'agregados_movimientos.php' : '../views_usuario/agregados_movimientos.php';
$informesUrl = $esAdministrador ? 'agregados_informes.php' : '../views_usuario/agregados_informes.php';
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
$classificationCounts = array('normal' => 0, 'incobrable' => 0, 'cruce' => 0, 'anulada' => 0);
$apuByMaterialMonthPrice = array();
$monthGroups = array();
$costGroups = array();
$incobrableGroups = array();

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

    $apuByMaterialMonthPrice = agregados_importador::indexarEstructurasApu($datos['apus']);

    foreach ($datos['movimientos'] as $movement) {
        list($year, $month, $periodLabel) = agregados_particular_periodo($movement);
        if (!agregados_particular_dentro_periodo($movement, $year, $month)) {
            continue;
        }

        $classification = agregados_particular_clasificacion($movement);
        $classificationCounts[$classification]++;
        if ($classification === 'cruce' || $classification === 'anulada') {
            continue;
        }

        $material = agregados_importador::normalizarMaterial($movement['material'] ?? '');
        $monthKey = sprintf('%04d-%02d', $year, $month);
        $monthMaterialKey = $monthKey . '|' . ($material !== '' ? $material : 'SIN MATERIAL');
        $customer = trim((string) ($movement['cliente'] ?? ''));
        $quantity = (float) ($movement['cantidad'] ?? 0);
        $dispatch = (float) ($movement['monto_despacho'] ?? 0);

        if ($classification === 'incobrable') {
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

        $sourcePrice = (float) ($movement['precio_unitario'] ?? 0);
        if ($sourcePrice <= 0 && $quantity > 0 && $dispatch > 0) {
            $sourcePrice = $dispatch / $quantity;
        }
        $priceKey = agregados_importador::clavePrecioUnitario($sourcePrice);
        $sourcePrice = $priceKey !== '' ? (float) $priceKey : null;
        $hasDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) ($movement['fecha'] ?? ''))) === 1;
        $match = $hasDate
            ? agregados_importador::buscarEstructuraApu($apuByMaterialMonthPrice, $material, $month, $sourcePrice)
            : array('estado' => 'pendiente', 'estructura' => null);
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

        if (!isset($monthGroups[$monthMaterialKey])) {
            $monthGroups[$monthMaterialKey] = array(
                'periodo' => $periodLabel,
                'anio' => $year,
                'mes' => $month,
                'material' => $material,
                'filas' => array(),
                'cantidad' => 0.0,
                'despacho' => 0.0,
                'costo_estimado' => 0.0,
                'utilidad_estimada' => 0.0,
                'volumen_pendiente' => 0.0,
                'filas_pendientes' => 0
            );
        }
        $monthGroups[$monthMaterialKey]['filas'][] = $movement;
        $monthGroups[$monthMaterialKey]['cantidad'] += $quantity;
        $monthGroups[$monthMaterialKey]['despacho'] += $dispatch;
        if ($estimatedCost !== null) {
            $monthGroups[$monthMaterialKey]['costo_estimado'] += $estimatedCost;
            $monthGroups[$monthMaterialKey]['utilidad_estimada'] += $estimatedProfit;
        } else {
            $monthGroups[$monthMaterialKey]['volumen_pendiente'] += $quantity;
            $monthGroups[$monthMaterialKey]['filas_pendientes']++;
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
    ksort($incobrableGroups, SORT_STRING);
} catch (Throwable $exception) {
    error_log('Error al consultar estructuras particulares de agregados: ' . $exception->getMessage());
    $error = $exception->getMessage();
}

$totalIncobrableRows = $classificationCounts['incobrable'];
$totalCrossings = $classificationCounts['cruce'];
$totalCancelled = $classificationCounts['anulada'];
$totalPending = 0;
foreach ($monthGroups as $group) {
    $totalPending += (int) $group['filas_pendientes'];
}
$totalAssigned = max(0, $classificationCounts['normal'] - $totalPending);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Estructura de costos de agregados | ACM</title>
  <link rel="stylesheet" href="../css/concreto-movimientos.css">
</head>
<body>
<header class="cm-header">
  <a class="cm-brand" href="<?php echo agregados_particular_escape($portalUrl); ?>">
    <img src="../images/acm-logo.jpeg" alt="ACM">
    <span><strong>ACM · Agregados</strong><small>Estructura de costos</small></span>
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
    <p class="cm-eyebrow">Aplicación de APU a despachos · desde el 11/11/2026</p>
    <h1>Estructura de costos de agregados</h1>
    <p>Calcula el costo y la utilidad estimada por despacho usando los rubros bajo “ESTIMADO/M³”. Para estimar el margen, el costo base excluye el componente “Utilidad APU”, que sigue visible en la estructura. La asignación exige coincidencia exacta de material, mes y P.U.; los casos sin una estructura única quedan pendientes.</p>
  </section>

  <?php if ($error !== ''): ?>
    <div class="cm-alert cm-alert--danger" role="alert"><?php echo agregados_particular_escape($error); ?></div>
  <?php endif; ?>

  <?php if (count($importaciones) > 0): ?>
    <section class="cm-panel">
      <div class="cm-panel-heading">
        <div><p class="cm-eyebrow">Fuente</p><h2>Seleccionar lote</h2></div>
        <span class="cm-badge"><?php echo count($datos['movimientos']); ?> filas · <?php echo count($datos['apus']); ?> estructuras APU</span>
      </div>
      <form class="cm-cost-filters" method="get">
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
        <span class="cm-badge"><?php echo count($monthGroups); ?> grupos</span>
      </div>
      <p class="cm-help">
        Se consideran los movimientos desde el 11/11/2026. El P.U. de la Macro (o despacho ÷ volumen si falta) se compara con el P.U. del APU, redondeado a dos decimales. No se sustituye una estructura de otro mes; sin coincidencia única, el despacho queda pendiente. Los cruces, anuladas e incobrables no generan costos.
      </p>
      <?php if (count($monthGroups) > 0): ?>
        <div class="cm-table-scroll cm-ag-particular-summary">
          <table class="cm-ag-particular-table">
            <thead><tr><th>Mes</th><th>Material</th><th>Movimientos</th><th>Volumen (m³)</th><th>Despacho ($)</th><th>Costo estimado ($)</th><th>Utilidad estimada ($)</th><th>Volumen pendiente (m³)</th><th>Detalle</th></tr></thead>
            <tbody>
              <?php foreach ($monthGroups as $group): ?>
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
                <div><p class="cm-eyebrow"><?php echo agregados_particular_escape($group['periodo']); ?> · <?php echo agregados_particular_escape($group['material']); ?></p><h2><?php echo agregados_particular_escape($group['estado']); ?></h2></div>
                <span class="cm-badge"><?php echo agregados_particular_monto($group['precio_efectivo']); ?> / m³</span>
              </div>
              <p class="cm-help">
                <?php echo count($group['filas']); ?> despachos · <?php echo agregados_particular_monto($group['cantidad'], ''); ?> m³ ·
                facturado: <?php echo agregados_particular_monto($group['despacho']); ?>.
                <?php if ($reference !== null): ?>
                  P.U. APU: <?php echo agregados_particular_monto($reference['precio_unitario']); ?>/m³ ·
                  costo base estimado: <?php echo agregados_particular_monto($group['costo_estimado']); ?> ·
                  utilidad estimada: <?php echo agregados_particular_monto($group['utilidad_estimada']); ?>.
                <?php else: ?>
                  Sin una estructura única para el mismo material, mes y P.U.; este grupo queda pendiente y no se calcula su costo.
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
                    <tr class="cm-cost-unit-price"><td>Costo base estimado (sin utilidad APU)</td><td class="cm-number"><?php echo agregados_particular_monto((float) $reference['costo_total_m3'] - (float) ($reference['costo_utilidad'] ?? 0)); ?></td><td>USD/m³</td></tr>
                    <tr><td>P.U. de venta</td><td class="cm-number"><?php echo agregados_particular_monto($reference['precio_unitario']); ?></td><td>USD/m³</td></tr>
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
    <p class="cm-note"><strong>Reglas aplicadas:</strong> análisis desde el 11/11/2026; asignación por material, mes y P.U. exacto a dos decimales; no se reutiliza el APU de meses anteriores. El costo base para el margen excluye la partida “Utilidad APU”. Las estructuras duplicadas y los despachos sin coincidencia quedan pendientes. Guamasire se separa como cuenta incobrable y los cruces/anuladas se excluyen.</p>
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
