<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/conciliacion_ingresos_semestre_ii.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/conciliacion_ingresos_semestre_ii.php');
    exit;
}

$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';

function conciliacion_ingresos_semestre_ii_esc($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function conciliacion_ingresos_semestre_ii_monto($valor)
{
    return $valor === null || $valor === '' ? '—' : 'Bs. ' . number_format((float) $valor, 2, ',', '.');
}

function conciliacion_ingresos_semestre_ii_monto_usd($valor)
{
    return $valor === null || $valor === '' ? '—' : '$ ' . number_format((float) $valor, 2, ',', '.');
}

function conciliacion_ingresos_semestre_ii_fecha($valor)
{
    $fecha = DateTime::createFromFormat('!Y-m-d', (string) $valor);

    return $fecha instanceof DateTime ? $fecha->format('d/m/Y') : (string) $valor;
}

function conciliacion_ingresos_semestre_ii_estado($estado)
{
    $nombres = array(
        'coincide' => 'Coincide',
        'coincide_agrupado' => 'Coincide agrupado',
        'coincide_revision_usuario' => 'Coincide (revisión del usuario)',
        'coincide_comprobante' => 'Coincide (comprobante)',
        'revisar_referencia' => 'Revisar referencia',
        'revisar_monto' => 'Revisar diferencia de monto',
        'revisar_fecha' => 'Monto coincide; revisar fecha',
        'revisar_transferencia_interna' => 'Revisar posible traspaso interno',
        'solo_estado' => 'Solo en el banco',
        'solo_libro' => 'Solo en ingresos desglosados',
        'sin_estado' => 'Sin estado de cuenta',
        'error_estado' => 'Error al leer el estado',
        'requiere_conversion' => 'Zelle / efectivo: convertir USD a Bs',
        'no_bancario' => 'Efectivo / Zelle',
        'requiere_identificar_banco' => 'Banco Cruce: identificar cuenta',
        'banco_no_identificado' => 'Banco sin identificar',
        'sin_monto' => 'Sin monto',
        'monto_no_valido' => 'Monto no válido',
        'fuera_rango_visible' => 'Fuera del corte del 10/11',
    );

    return isset($nombres[$estado]) ? $nombres[$estado] : (string) $estado;
}

function conciliacion_ingresos_semestre_ii_clase_estado($estado)
{
    if (strpos($estado, 'coincide') === 0) {
        return 'match';
    }
    if (strpos($estado, 'revisar_') === 0 || strpos($estado, 'requiere_') === 0) {
        return 'review';
    }
    if (in_array($estado, array('no_bancario', 'fuera_rango_visible'), true)) {
        return 'muted';
    }
    if (strpos($estado, 'error_') === 0) {
        return 'error';
    }

    return 'pending';
}

$rutaIngresos = __DIR__ . '/../storage/private/conciliacion_ingresos_semestre_ii_2026/INGRESOS DESGLOSADOS SEMESTRE II VENTAS.xlsx';
$meses = ingresos_semestre_ii_meses();
$cruce = null;
$errorCruce = '';
try {
    $cruce = ingresos_semestre_ii_cargar_cruce($rutaIngresos);
} catch (Exception $e) {
    $errorCruce = $e->getMessage();
}

$mesSeleccionado = isset($_GET['mes']) && is_string($_GET['mes']) ? $_GET['mes'] : 'todos';
$estadoSeleccionado = isset($_GET['estado']) && is_string($_GET['estado']) ? $_GET['estado'] : 'pendientes';
$bancoSeleccionado = isset($_GET['banco']) && is_string($_GET['banco']) ? $_GET['banco'] : 'todos';
$areaSeleccionada = isset($_GET['area']) && is_string($_GET['area']) ? $_GET['area'] : 'productos';
$mesesPermitidos = array_merge(array('todos'), array_keys($meses));
$estadosPermitidos = array('pendientes', 'todos', 'coinciden', 'revision', 'solo_banco', 'solo_ingresos', 'sin_estado', 'requiere_conversion', 'fuera_rango');
$areasPermitidas = array('productos', 'sin_area', 'ASFALTO', 'CONCRETO', 'AGREGADOS');
if (!in_array($mesSeleccionado, $mesesPermitidos, true)) {
    $mesSeleccionado = 'todos';
}
if (!in_array($estadoSeleccionado, $estadosPermitidos, true)) {
    $estadoSeleccionado = 'pendientes';
}
if (!in_array($areaSeleccionada, $areasPermitidas, true)) {
    $areaSeleccionada = 'todas';
}

$filas = $cruce === null ? array() : $cruce['filas'];
$bancosDisponibles = array();
foreach ($filas as $fila) {
    $claveBanco = $fila['banco_key'] === '' ? 'sin_identificar' : $fila['banco_key'];
    $bancosDisponibles[$claveBanco] = $fila['banco'];
}
if ($bancoSeleccionado !== 'todos' && !isset($bancosDisponibles[$bancoSeleccionado])) {
    $bancoSeleccionado = 'todos';
}

$filasVisibles = array_values(array_filter($filas, function ($fila) use ($mesSeleccionado, $estadoSeleccionado, $bancoSeleccionado, $areaSeleccionada) {
    if ($mesSeleccionado !== 'todos' && $fila['mes'] !== $mesSeleccionado) {
        return false;
    }
    $claveBanco = $fila['banco_key'] === '' ? 'sin_identificar' : $fila['banco_key'];
    if ($bancoSeleccionado !== 'todos' && $claveBanco !== $bancoSeleccionado) {
        return false;
    }
    if ($areaSeleccionada === 'productos' && count($fila['areas']) === 0) {
        return false;
    }
    if ($areaSeleccionada === 'sin_area' && count($fila['areas']) > 0) {
        return false;
    }
    if (!in_array($areaSeleccionada, array('productos', 'sin_area'), true)
        && !in_array($areaSeleccionada, $fila['areas'], true)) {
        return false;
    }

    $estado = $fila['estado'];
    if ($estadoSeleccionado === 'todos') {
        return true;
    }
    if ($estadoSeleccionado === 'coinciden') {
        return strpos($estado, 'coincide') === 0;
    }
    if ($estadoSeleccionado === 'revision') {
        return strpos($estado, 'revisar_') === 0
            || strpos($estado, 'requiere_') === 0
            || in_array($estado, array('banco_no_identificado', 'sin_monto', 'monto_no_valido'), true);
    }
    if ($estadoSeleccionado === 'solo_banco') {
        return in_array($estado, array('solo_estado', 'revisar_transferencia_interna'), true);
    }
    if ($estadoSeleccionado === 'solo_ingresos') {
        return in_array($estado, array(
            'solo_libro', 'sin_estado', 'error_estado', 'requiere_identificar_banco',
            'banco_no_identificado', 'sin_monto', 'monto_no_valido', 'requiere_conversion',
        ), true);
    }
    if ($estadoSeleccionado === 'sin_estado') {
        return in_array($estado, array('sin_estado', 'error_estado'), true);
    }
    if ($estadoSeleccionado === 'requiere_conversion') {
        return $estado === 'requiere_conversion';
    }
    if ($estadoSeleccionado === 'fuera_rango') {
        return $estado === 'fuera_rango_visible';
    }

    return strpos($estado, 'coincide') !== 0
        && !in_array($estado, array('no_bancario', 'fuera_rango_visible'), true);
}));

$fuentesVisibles = $cruce === null ? array() : array_values(array_filter($cruce['fuentes'], function ($fuente) use ($mesSeleccionado) {
    return $mesSeleccionado === 'todos' || $fuente['mes'] === $mesSeleccionado;
}));
$resumenAreas = array(
    'coinciden' => 0,
    'revision' => 0,
    'solo_ingresos' => 0,
    'sin_estado' => 0,
    'requiere_conversion' => 0,
    'fuera_rango' => 0,
);
$movimientosSinArea = 0;
foreach ($filas as $fila) {
    if (count($fila['areas']) === 0) {
        $movimientosSinArea++;
        continue;
    }

    if (strpos($fila['estado'], 'coincide') === 0) {
        $resumenAreas['coinciden']++;
    } elseif ($fila['estado'] === 'requiere_conversion') {
        $resumenAreas['requiere_conversion']++;
    } elseif (strpos($fila['estado'], 'revisar_') === 0) {
        $resumenAreas['revision']++;
    } elseif ($fila['estado'] === 'fuera_rango_visible') {
        $resumenAreas['fuera_rango']++;
    } else {
        $resumenAreas['solo_ingresos']++;
        if (in_array($fila['estado'], array('sin_estado', 'error_estado'), true)) {
            $resumenAreas['sin_estado']++;
        }
    }
}
$nombresEstadoFiltro = array(
    'pendientes' => 'Pendientes y revisiones',
    'todos' => 'Todos los movimientos',
    'coinciden' => 'Coincidencias',
    'revision' => 'Revisar',
    'solo_banco' => 'Solo en banco / posible traspaso',
    'solo_ingresos' => 'Solo en ingresos / sin estado',
    'sin_estado' => 'Sin estado o con error',
    'requiere_conversion' => 'Zelle / efectivo (pendiente de conversión)',
    'fuera_rango' => 'Fuera del corte de noviembre',
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cruce de ingresos · Semestre II 2026</title>
  <link rel="stylesheet" href="../css/portal.css">
  <style>
    .cross-page{max-width:1500px;margin:32px auto;padding:0 20px 48px;color:#243247}
    .cross-nav{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:22px}
    .cross-nav a{color:#155b91;text-decoration:none;font-weight:600}
    .cross-heading{margin-bottom:20px}
    .cross-heading h1{margin:0 0 8px;font-size:clamp(1.7rem,3vw,2.4rem)}
    .cross-heading p{margin:0;color:#526174;line-height:1.55}
    .cross-note{margin:18px 0;padding:14px 18px;border-left:5px solid #d99a1a;background:#fff8e6;border-radius:6px;line-height:1.55}
    .cross-error{padding:14px 18px;background:#fff0f0;border:1px solid #e6a8a8;border-radius:8px;color:#8f2020}
    .cross-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:22px 0}
    .cross-card{padding:16px;background:#fff;border:1px solid #dce4ed;border-radius:9px;box-shadow:0 3px 12px rgba(21,46,74,.05)}
    .cross-card strong{display:block;font-size:1.45rem;color:#173c60}
    .cross-card span{display:block;margin-top:3px;color:#526174;font-size:.9rem}
    .cross-panel{margin:18px 0;padding:18px;background:#fff;border:1px solid #dce4ed;border-radius:10px}
    .cross-panel h2{margin:0 0 12px;font-size:1.25rem}
    .cross-filters{display:flex;gap:12px;align-items:end;flex-wrap:wrap}
    .cross-filters label{display:flex;flex-direction:column;gap:5px;color:#526174;font-weight:600;font-size:.88rem}
    .cross-filters select,.cross-filters button{min-height:38px;padding:7px 10px;border:1px solid #bdc9d6;border-radius:6px;background:#fff;color:#243247}
    .cross-filters button{background:#155b91;border-color:#155b91;color:#fff;font-weight:700;cursor:pointer}
    .cross-table-wrap{overflow:auto}
    .cross-table{width:100%;border-collapse:collapse;min-width:1000px}
    .cross-table th,.cross-table td{padding:10px 11px;text-align:left;vertical-align:top;border-bottom:1px solid #e4e9ef}
    .cross-table th{position:sticky;top:0;background:#f1f5f9;color:#364b62;font-size:.82rem}
    .cross-table td{font-size:.9rem}
    .cross-table small{display:block;margin-top:4px;color:#64748b;line-height:1.4}
    .cross-table .money{white-space:nowrap;text-align:right}
    .cross-badge{display:inline-block;padding:4px 8px;border-radius:999px;font-size:.78rem;font-weight:700;white-space:nowrap}
    .cross-badge.match{background:#e5f5ec;color:#17633b}
    .cross-badge.review{background:#fff1cf;color:#805500}
    .cross-badge.pending{background:#fde8e8;color:#8f2020}
    .cross-badge.muted{background:#e9eef4;color:#536273}
    .cross-badge.error{background:#8f2020;color:#fff}
    .cross-empty{padding:24px;text-align:center;color:#64748b}
    .cross-count{margin:0 0 12px;color:#526174}
    @media(max-width:700px){.cross-page{padding:0 12px 32px}.cross-panel{padding:13px}.cross-filters label,.cross-filters select{width:100%}}
  </style>
</head>
<body>
<main class="cross-page">
  <nav class="cross-nav" aria-label="Navegación">
    <a href="<?php echo conciliacion_ingresos_semestre_ii_esc($portalUrl); ?>">Portal ACM</a>
    <a href="<?php echo conciliacion_ingresos_semestre_ii_esc($semestresUrl); ?>">Semestres</a>
  </nav>

  <header class="cross-heading">
    <h1>Cruce de ingresos · mayo a noviembre de 2026</h1>
    <p>Compara el detalle de ventas por fecha, referencia y monto con los créditos de los estados bancarios disponibles.</p>
  </header>

  <aside class="cross-note">
    <strong>Áreas incluidas:</strong> Concreto, Asfalto y Agregados (hojas CONCRETO, ASFALTO y AGREGADOS). La tabla abre mostrando solo filas vinculadas a esas áreas. Los créditos sin venta vinculada no son productos y se consultan aparte con el filtro “Sin área asignada”. “Solo en el banco” requiere revisión; puede corresponder a ventas no detalladas, traspasos internos, reversos u operaciones no comerciales. No confirma por sí solo un ingreso omitido. “Banco Cruce” necesita identificar la cuenta de origen. Zelle y efectivo también se incluyen: el libro solo tiene esos 53 registros en USD, sin monto en Bs ni tasa, por lo que quedan visibles pendientes de conversión para cotejarlos con los estados. Noviembre conserva el corte acordado hasta el 10/11.
  </aside>

  <?php if ($errorCruce !== ''): ?>
    <div class="cross-error" role="alert"><?php echo conciliacion_ingresos_semestre_ii_esc($errorCruce); ?></div>
  <?php else: ?>
    <section class="cross-cards" aria-label="Resumen de las tres áreas de productos">
      <div class="cross-card"><strong><?php echo (int) $resumenAreas['coinciden']; ?></strong><span>Coincidencias exactas o agrupadas</span></div>
      <div class="cross-card"><strong><?php echo (int) $resumenAreas['revision']; ?></strong><span>Filas de producto para revisar</span></div>
      <div class="cross-card"><strong><?php echo (int) $resumenAreas['solo_ingresos']; ?></strong><span>Ingresos de producto sin cruce confirmado</span></div>
      <div class="cross-card"><strong><?php echo (int) $resumenAreas['sin_estado']; ?></strong><span>Filas de producto sin estado</span></div>
      <div class="cross-card"><strong><?php echo (int) $resumenAreas['requiere_conversion']; ?></strong><span>Zelle / efectivo pendientes de conversión</span></div>
      <div class="cross-card"><strong><?php echo (int) $movimientosSinArea; ?></strong><span>Créditos sin área de producto; se muestran aparte</span></div>
      <div class="cross-card"><strong><?php echo (int) $resumenAreas['fuera_rango']; ?></strong><span>Después del corte de noviembre</span></div>
    </section>

    <section class="cross-panel" aria-labelledby="coverage-title">
      <h2 id="coverage-title">Cobertura de estados bancarios</h2>
      <p class="cross-count">Se cargaron <?php
        $fuentesDisponibles = count(array_filter($fuentesVisibles, function ($fuente) { return in_array($fuente['estado'], array('disponible', 'duplicado'), true); }));
        echo (int) $fuentesDisponibles;
      ?> fuentes bancarias; las cuentas faltantes o no configuradas se indican abajo.</p>
      <div class="cross-table-wrap">
        <table class="cross-table">
          <thead><tr><th>Mes</th><th>Cuenta</th><th>Disponibilidad</th><th>Movimientos / créditos</th><th>Archivo o detalle</th></tr></thead>
          <tbody>
          <?php foreach ($fuentesVisibles as $fuente): ?>
            <tr>
              <td><?php echo conciliacion_ingresos_semestre_ii_esc($meses[$fuente['mes']]['nombre']); ?></td>
              <td><?php echo conciliacion_ingresos_semestre_ii_esc($fuente['cuenta']); ?></td>
              <td><span class="cross-badge <?php echo conciliacion_ingresos_semestre_ii_esc(in_array($fuente['estado'], array('disponible', 'duplicado'), true) ? ($fuente['estado'] === 'duplicado' ? 'muted' : 'match') : ($fuente['estado'] === 'error' ? 'error' : 'pending')); ?>"><?php echo conciliacion_ingresos_semestre_ii_esc($fuente['estado'] === 'disponible' ? 'Disponible' : ($fuente['estado'] === 'duplicado' ? 'Duplicado omitido' : ($fuente['estado'] === 'error' ? 'Error' : 'Sin estado'))); ?></span></td>
              <td><?php echo (int) $fuente['movimientos']; ?> / <?php echo (int) $fuente['creditos']; ?></td>
              <td><?php echo conciliacion_ingresos_semestre_ii_esc($fuente['detalle']); ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (count($fuentesVisibles) === 0): ?>
            <tr><td class="cross-empty" colspan="5">No hay fuentes para los filtros seleccionados.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="cross-panel" aria-labelledby="results-title">
      <h2 id="results-title">Movimientos cruzados</h2>
      <form class="cross-filters" method="get">
        <label>Área
          <select name="area">
            <option value="productos"<?php echo $areaSeleccionada === 'productos' ? ' selected' : ''; ?>>Solo Concreto, Asfalto y Agregados</option>
            <option value="CONCRETO"<?php echo $areaSeleccionada === 'CONCRETO' ? ' selected' : ''; ?>>Concreto</option>
            <option value="ASFALTO"<?php echo $areaSeleccionada === 'ASFALTO' ? ' selected' : ''; ?>>Asfalto</option>
            <option value="AGREGADOS"<?php echo $areaSeleccionada === 'AGREGADOS' ? ' selected' : ''; ?>>Agregados</option>
            <option value="sin_area"<?php echo $areaSeleccionada === 'sin_area' ? ' selected' : ''; ?>>Sin área asignada (no vinculado a venta)</option>
          </select>
        </label>
        <label>Mes
          <select name="mes">
            <option value="todos"<?php echo $mesSeleccionado === 'todos' ? ' selected' : ''; ?>>Todos</option>
            <?php foreach ($meses as $claveMes => $mes): ?>
              <option value="<?php echo conciliacion_ingresos_semestre_ii_esc($claveMes); ?>"<?php echo $mesSeleccionado === $claveMes ? ' selected' : ''; ?>><?php echo conciliacion_ingresos_semestre_ii_esc($mes['nombre']); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Banco / cuenta
          <select name="banco">
            <option value="todos">Todos</option>
            <?php foreach ($bancosDisponibles as $claveBanco => $nombreBanco): ?>
              <option value="<?php echo conciliacion_ingresos_semestre_ii_esc($claveBanco); ?>"<?php echo $bancoSeleccionado === $claveBanco ? ' selected' : ''; ?>><?php echo conciliacion_ingresos_semestre_ii_esc($nombreBanco); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Resultado
          <select name="estado">
            <?php foreach ($nombresEstadoFiltro as $claveEstado => $nombreEstado): ?>
              <option value="<?php echo conciliacion_ingresos_semestre_ii_esc($claveEstado); ?>"<?php echo $estadoSeleccionado === $claveEstado ? ' selected' : ''; ?>><?php echo conciliacion_ingresos_semestre_ii_esc($nombreEstado); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="submit">Aplicar filtros</button>
      </form>

      <p class="cross-count"><?php echo count($filasVisibles); ?> de <?php echo count($filas); ?> filas mostradas.</p>
      <div class="cross-table-wrap">
        <table class="cross-table">
          <thead><tr><th>Fecha</th><th>Área</th><th>Banco / cuenta</th><th>Resultado</th><th>Referencias y descripciones</th><th>Ingreso detallado</th><th>Monto USD (libro)</th><th>Crédito bancario</th><th>Diferencia</th><th>Filas / fuentes</th></tr></thead>
          <tbody>
          <?php foreach ($filasVisibles as $fila): ?>
            <?php $diferencia = $fila['monto_libro'] !== null && $fila['monto_estado'] !== null
                ? round((float) $fila['monto_libro'] - (float) $fila['monto_estado'], 2)
                : null; ?>
            <tr>
              <td><?php echo conciliacion_ingresos_semestre_ii_esc(conciliacion_ingresos_semestre_ii_fecha($fila['fecha'])); ?><small><?php echo conciliacion_ingresos_semestre_ii_esc($meses[$fila['mes']]['nombre']); ?></small></td>
              <td><?php echo conciliacion_ingresos_semestre_ii_esc($fila['area']); ?></td>
              <td><?php echo conciliacion_ingresos_semestre_ii_esc($fila['banco']); ?><?php if (!empty($fila['banco_original'])): ?><small>Etiqueta: <?php echo conciliacion_ingresos_semestre_ii_esc($fila['banco_original']); ?></small><?php endif; ?></td>
              <td><span class="cross-badge <?php echo conciliacion_ingresos_semestre_ii_esc(conciliacion_ingresos_semestre_ii_clase_estado($fila['estado'])); ?>"><?php echo conciliacion_ingresos_semestre_ii_esc(conciliacion_ingresos_semestre_ii_estado($fila['estado'])); ?></span><?php if (!empty($fila['nota'])): ?><small><?php echo conciliacion_ingresos_semestre_ii_esc($fila['nota']); ?></small><?php endif; ?></td>
              <td><?php if (!empty($fila['referencia_libro'])): ?>Detalle: <?php echo conciliacion_ingresos_semestre_ii_esc($fila['referencia_libro']); ?><?php endif; ?><?php if (!empty($fila['referencia_estado'])): ?><small>Banco: <?php echo conciliacion_ingresos_semestre_ii_esc($fila['referencia_estado']); ?></small><?php endif; ?><?php if (!empty($fila['descripcion_libro'])): ?><small><?php echo conciliacion_ingresos_semestre_ii_esc($fila['descripcion_libro']); ?></small><?php endif; ?><?php if (!empty($fila['tipo'])): ?><small>Tipo: <?php echo conciliacion_ingresos_semestre_ii_esc($fila['tipo']); ?></small><?php endif; ?><?php if (!empty($fila['cliente'])): ?><small>Cliente: <?php echo conciliacion_ingresos_semestre_ii_esc($fila['cliente']); ?></small><?php endif; ?><?php if (!empty($fila['descripcion_estado'])): ?><small>Banco: <?php echo conciliacion_ingresos_semestre_ii_esc($fila['descripcion_estado']); ?></small><?php endif; ?></td>
              <td class="money"><?php echo conciliacion_ingresos_semestre_ii_monto($fila['monto_libro']); ?></td>
              <td class="money"><?php echo conciliacion_ingresos_semestre_ii_monto_usd(isset($fila['monto_usd']) ? $fila['monto_usd'] : null); ?></td>
              <td class="money"><?php echo conciliacion_ingresos_semestre_ii_monto($fila['monto_estado']); ?></td>
              <td class="money"><?php echo conciliacion_ingresos_semestre_ii_monto($diferencia); ?></td>
              <td><?php if (!empty($fila['fila_libro'])): ?>Ingresos: <?php echo conciliacion_ingresos_semestre_ii_esc($fila['fila_libro']); ?><?php endif; ?><?php if (!empty($fila['fuente_estado'])): ?><small>Estado: <?php echo conciliacion_ingresos_semestre_ii_esc($fila['fuente_estado']); ?></small><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (count($filasVisibles) === 0): ?>
            <tr><td class="cross-empty" colspan="10">No hay movimientos con los filtros seleccionados.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>
</main>
</body>
</html>
