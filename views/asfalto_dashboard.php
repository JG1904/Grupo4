<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../bd/cuentas_cobrar_dashboard.php';

$sesion = new sesion();
$sesion->sesion();

$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/asfalto_dashboard.php');
    exit;
}

$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$concretoUrl = $esAdministrador ? 'acm_dashboard.php' : '../views_usuario/acm_dashboard.php';
$agregadosUrl = $esAdministrador ? 'agregados_dashboard.php' : '../views_usuario/agregados_dashboard.php';
$conciliacionBancosSeptiembreUrl = $esAdministrador ? 'conciliacion_bancos_septiembre.php' : '../views_usuario/conciliacion_bancos_septiembre.php';
$conciliacionBancosOctubreUrl = $esAdministrador ? 'conciliacion_bancos_octubre.php' : '../views_usuario/conciliacion_bancos_octubre.php';
$conciliacionBancosNoviembreUrl = $esAdministrador ? 'conciliacion_bancos_noviembre.php' : '../views_usuario/conciliacion_bancos_noviembre.php';
$relacionSemestreIIUrl = $esAdministrador ? 'asfalto_relacion_semestre_ii.php' : '../views_usuario/asfalto_relacion_semestre_ii.php';
$cuentasCobrarUrl = $esAdministrador
    ? 'cuentas_cobrar.php?semestre=2026-II&area=asfalto'
    : '../views_usuario/cuentas_cobrar.php?semestre=2026-II&area=asfalto';
$cxcSemanalUrl = $esAdministrador
    ? 'asfalto_semestre_i_2027.php'
    : '../views_usuario/asfalto_semestre_i_2027.php';
$cuentasCobrarResumen = null;
$cuentasCobrarError = '';
try {
    $cuentasCobrarResumen = acm_cxc_dashboard_resumen('asfalto', '2026-II');
} catch (Throwable $error) {
    error_log('No se pudo cargar el resumen de cuentas por cobrar de asfalto: ' . $error->getMessage());
    $cuentasCobrarError = $error->getMessage();
}
$fuente = 'RELACION POR EMPRESA MEZCLA ASFALTICA 2026 SEMESTRE II.xlsx';
$rutaFuente = __DIR__ . '/../uploads/asfalto/' . $fuente;
$errorFuente = '';
$meses = array(
    array('columna' => 'C', 'nombre' => 'Mayo (desde el 11)'),
    array('columna' => 'D', 'nombre' => 'Junio'),
    array('columna' => 'E', 'nombre' => 'Julio'),
    array('columna' => 'F', 'nombre' => 'Agosto'),
    array('columna' => 'G', 'nombre' => 'Septiembre'),
    array('columna' => 'H', 'nombre' => 'Octubre'),
    array('columna' => 'I', 'nombre' => 'Noviembre (hasta el 10)')
);
$volumenMensual = array();
$facturacionMensual = array();
$clientes = array();
$mezclas = array();
$volumenTotal = null;
$facturacionTotal = null;
$clientesActivos = null;
$errorConciliacionIngresos = '';

function asfalto_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function asfalto_num($value, $decimales = 2)
{
    return number_format((float) $value, $decimales, ',', '.');
}

function asfalto_json($value)
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
}

function asfalto_valor_numerico($hoja, $celda)
{
    $valor = $hoja->getCell($celda)->getCalculatedValue();
    if (!is_numeric($valor)) {
        throw new RuntimeException('El valor de ' . $celda . ' no es numérico.');
    }

    return (float) $valor;
}

try {
    if (!is_file($rutaFuente)) {
        throw new RuntimeException('No se encontró el documento en uploads/asfalto.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($rutaFuente);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($rutaFuente);
    $hoja = $libro->getSheetByName('RESUMEN ASFALTO SEMESTRE II NOV');
    if ($hoja === null) {
        throw new RuntimeException('El documento no contiene la hoja del Semestre II esperada.');
    }

    $volumenTotal = asfalto_valor_numerico($hoja, 'J40');
    $facturacionTotal = asfalto_valor_numerico($hoja, 'J75');
    $sumaMensualVolumen = 0.0;
    $sumaMensualFacturacion = 0.0;
    foreach ($meses as $mes) {
        $volumen = asfalto_valor_numerico($hoja, $mes['columna'] . '40');
        $facturacion = asfalto_valor_numerico($hoja, $mes['columna'] . '75');
        $volumenMensual[] = array('nombre' => $mes['nombre'], 'volumen' => $volumen);
        $facturacionMensual[] = array('nombre' => $mes['nombre'], 'monto' => $facturacion);
        $sumaMensualVolumen += $volumen;
        $sumaMensualFacturacion += $facturacion;
    }

    if (abs($sumaMensualVolumen - $volumenTotal) > 0.01) {
        throw new RuntimeException('Los volúmenes mensuales no coinciden con el total semestral del documento.');
    }
    if (abs($sumaMensualFacturacion - $facturacionTotal) > 0.01) {
        throw new RuntimeException('La facturación mensual no coincide con el total semestral del documento.');
    }

    for ($fila = 11; $fila <= 39; $fila++) {
        $nombre = trim((string) $hoja->getCell('B' . $fila)->getValue());
        $volumen = asfalto_valor_numerico($hoja, 'J' . $fila);
        if ($nombre !== '' && $volumen > 0) {
            $clientes[] = array('nombre' => $nombre, 'volumen' => $volumen);
        }
    }
    usort($clientes, function ($a, $b) {
        return $b['volumen'] <=> $a['volumen'];
    });
    $volumenPorCliente = array_sum(array_column($clientes, 'volumen'));
    if (abs($volumenPorCliente - $volumenTotal) > 0.01) {
        throw new RuntimeException('El volumen por empresa no coincide con el total semestral del documento.');
    }
    $clientesActivos = count($clientes);

    for ($fila = 47; $fila <= 50; $fila++) {
        $nombre = trim((string) $hoja->getCell('B' . $fila)->getValue());
        $volumen = asfalto_valor_numerico($hoja, 'J' . $fila);
        if ($nombre !== '') {
            $mezclas[] = array(
                'nombre' => $nombre,
                'volumen' => $volumen,
                'porcentaje' => $volumenTotal > 0 ? ($volumen / $volumenTotal) * 100 : 0
            );
        }
    }
    if (abs(array_sum(array_column($mezclas, 'volumen')) - $volumenTotal) > 0.01) {
        throw new RuntimeException('El detalle de mezclas no coincide con el total semestral del documento.');
    }
    usort($mezclas, function ($a, $b) {
        return $b['volumen'] <=> $a['volumen'];
    });

    $ingresoPorEmpresa = asfalto_valor_numerico($hoja, 'J102');
    $ingresoMensual = 0.0;
    foreach ($meses as $mes) {
        $ingresoMensual += asfalto_valor_numerico($hoja, $mes['columna'] . '102');
    }
    if (abs($ingresoMensual - $ingresoPorEmpresa) > 0.01) {
        $errorConciliacionIngresos = 'No se muestra la sección “Ingresos”: su total por empresa (' .
            asfalto_num($ingresoPorEmpresa) . ') difiere de la suma de sus meses (' .
            asfalto_num($ingresoMensual) . '). Se usa únicamente el bloque “Facturación”, cuyos totales sí concilian.';
    }
} catch (Throwable $e) {
    $errorFuente = $e->getMessage();
    $volumenMensual = array();
    $facturacionMensual = array();
    $clientes = array();
    $mezclas = array();
    $volumenTotal = null;
    $facturacionTotal = null;
    $clientesActivos = null;
}

$top5Clientes = array_slice($clientes, 0, 5);
$mezclaPrincipal = !empty($mezclas) ? $mezclas[0] : null;
$mesesEtiquetas = array_column($volumenMensual, 'nombre');
$volumenesMensuales = array_map(function ($fila) {
    return round($fila['volumen'], 2);
}, $volumenMensual);
$facturacionMensualValores = array_map(function ($fila) {
    return round($fila['monto'], 2);
}, $facturacionMensual);
$mezclasEtiquetas = array_column($mezclas, 'nombre');
$mezclasVolumenes = array_map(function ($fila) {
    return round($fila['volumen'], 2);
}, $mezclas);
$clientesEtiquetas = array_column($top5Clientes, 'nombre');
$clientesVolumenes = array_map(function ($fila) {
    return round($fila['volumen'], 2);
}, $top5Clientes);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard de Asfalto | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root { --asphalt-primary:#36566f; --asphalt-bg:#f4f6f8; --asphalt-border:#e2e8f0; }
    body { background:var(--asphalt-bg); }
    .asphalt-page { padding-top:24px; padding-bottom:30px; }
    .asphalt-hero { margin-bottom:22px; padding:30px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#36566f,#243746); box-shadow:0 10px 25px rgba(36,55,70,.18); }
    .asphalt-hero h1 { margin:5px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .asphalt-hero p { max-width:950px; margin:0; opacity:.94; }
    .asphalt-badge { display:inline-block; padding:4px 12px; border:1px solid rgba(255,255,255,.35); border-radius:20px; background:rgba(255,255,255,.16); font-size:11px; font-weight:700; letter-spacing:.5px; text-transform:uppercase; }
    .asphalt-nav { display:flex; flex-wrap:wrap; gap:7px; }
    .asphalt-nav .portal-nav-link.active { background:var(--asphalt-primary); }
    .asphalt-source,.asphalt-alert,.asphalt-panel { margin-bottom:20px; border:1px solid var(--asphalt-border); border-radius:10px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .asphalt-source { padding:14px 18px; color:#475569; font-size:12px; }
    .asphalt-alert { padding:14px 18px; border-color:#f1c5a5; background:#fff8f1; color:#713f12; font-size:13px; }
    .asphalt-alert.error { border-color:#f1b6b6; background:#fff1f1; color:#842029; }
    .asphalt-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:18px; margin-bottom:24px; }
    .asphalt-kpi { display:flex; min-width:0; align-items:flex-start; gap:14px; padding:20px; border:1px solid var(--asphalt-border); border-radius:12px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.05); }
    .asphalt-kpi-icon { display:flex; width:48px; height:48px; flex:none; align-items:center; justify-content:center; border-radius:11px; background:#e8f0f5; color:var(--asphalt-primary); font-size:20px; }
    .asphalt-kpi-label { margin-bottom:4px; color:#64748b; font-size:11px; font-weight:700; letter-spacing:.4px; text-transform:uppercase; }
    .asphalt-kpi-value { color:#1e293b; font-size:20px; font-weight:800; line-height:1.25; overflow-wrap:anywhere; }
    .asphalt-kpi-note { margin-top:4px; color:#64748b; font-size:11px; }
    .asphalt-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:20px; margin-bottom:24px; }
    .asphalt-panel { min-width:0; margin-bottom:0; padding:22px; }
    .asphalt-panel h2 { margin:0 0 4px; color:#1e293b; font-size:16px; font-weight:700; }
    .asphalt-panel-subtitle { margin:0 0 14px; color:#64748b; font-size:12px; }
    .asphalt-chart { position:relative; height:300px; }
    .asphalt-tables { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:20px; margin-bottom:24px; }
    .asphalt-table-wrap { overflow-x:auto; }
    .asphalt-table { margin-bottom:0; font-size:13px; }
    .asphalt-table th { color:#475569; font-size:11px; text-transform:uppercase; white-space:nowrap; }
    .asphalt-table td,.asphalt-table th { vertical-align:middle; }
    .asphalt-footer { padding:16px 0; color:#64748b; font-size:12px; }
    @media (max-width:991.98px) { .asphalt-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } .asphalt-grid,.asphalt-tables { grid-template-columns:1fr; } }
    @media (max-width:575.98px) { .asphalt-kpis { grid-template-columns:1fr; } .asphalt-hero { padding:22px; } .asphalt-hero h1 { font-size:22px; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo asfalto_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Panel de Control ACM</strong><small>Mezcla asfáltica · Semestre II 2026</small></span>
    </a>
    <nav class="asphalt-nav" aria-label="Navegación Dashboard ACM">
      <a class="portal-nav-link" href="<?php echo asfalto_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo asfalto_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Períodos ACM</a>
      <a class="portal-nav-link" href="<?php echo asfalto_esc($concretoUrl); ?>"><i class="fas fa-cube" aria-hidden="true"></i> Concreto</a>
      <a class="portal-nav-link" href="<?php echo asfalto_esc($agregadosUrl); ?>"><i class="fas fa-layer-group" aria-hidden="true"></i> Agregados</a>
      <a class="portal-nav-link active" href="asfalto_dashboard.php" aria-current="page"><i class="fas fa-road" aria-hidden="true"></i> Asfalto</a>
      <a class="portal-nav-link" href="<?php echo asfalto_esc($relacionSemestreIIUrl); ?>"><i class="fas fa-file-alt" aria-hidden="true"></i> Relación y PDF</a>
      <a class="portal-nav-link" href="<?php echo asfalto_esc($conciliacionBancosSeptiembreUrl); ?>"><i class="fas fa-balance-scale" aria-hidden="true"></i> Conciliación</a>
      <a class="portal-nav-link" href="<?php echo asfalto_esc($conciliacionBancosOctubreUrl); ?>"><i class="fas fa-balance-scale" aria-hidden="true"></i> Conciliación de octubre</a>
      <a class="portal-nav-link" href="<?php echo asfalto_esc($conciliacionBancosNoviembreUrl); ?>"><i class="fas fa-balance-scale" aria-hidden="true"></i> Conciliación de noviembre</a>
      <a class="btn-return-group4" href="<?php echo asfalto_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo asfalto_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page asphalt-page">
  <section class="asphalt-hero">
    <span class="asphalt-badge"><i class="fas fa-chart-line mr-1" aria-hidden="true"></i> Dashboard analítico · Mezcla asfáltica</span>
    <h1>Resumen de Asfalto</h1>
    <p>Semestre II 2026 · 11 de mayo al 10 de noviembre. Volúmenes, tipos de mezcla, empresas y facturación según el documento de cierre del semestre.</p>
  </section>

  <?php if ($errorFuente !== ''): ?>
  <div class="asphalt-alert error" role="alert">
    <strong>No se pudieron cargar las métricas de asfalto.</strong>
    <div><?php echo asfalto_esc($errorFuente); ?></div>
  </div>
  <?php else: ?>
  <div class="asphalt-source">
    <div><i class="fas fa-file-excel mr-2" aria-hidden="true"></i><strong>Fuente:</strong> <?php echo asfalto_esc($fuente); ?> · Hoja “RESUMEN ASFALTO SEMESTRE II NOV”.</div>
    <div class="mt-1"><i class="far fa-calendar-alt mr-2" aria-hidden="true"></i><strong>Período:</strong> 11 de mayo – 10 de noviembre de 2026. La facturación se presenta con los valores del documento; el encabezado de esa sección no especifica la moneda.</div>
  </div>

  <?php if ($errorConciliacionIngresos !== ''): ?>
  <div class="asphalt-alert" role="note"><strong>Nota de conciliación:</strong> <?php echo asfalto_esc($errorConciliacionIngresos); ?></div>
  <?php endif; ?>

  <section class="asphalt-kpis" aria-label="Indicadores semestrales de asfalto">
    <article class="asphalt-kpi">
      <div class="asphalt-kpi-icon"><i class="fas fa-weight-hanging" aria-hidden="true"></i></div>
      <div><div class="asphalt-kpi-label">Volumen despachado</div><div class="asphalt-kpi-value"><?php echo asfalto_num($volumenTotal); ?> t</div><div class="asphalt-kpi-note">Total indicado en la relación de despacho</div></div>
    </article>
    <article class="asphalt-kpi">
      <div class="asphalt-kpi-icon"><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i></div>
      <div><div class="asphalt-kpi-label">Facturación reportada</div><div class="asphalt-kpi-value"><?php echo asfalto_num($facturacionTotal); ?></div><div class="asphalt-kpi-note">Total del bloque “Facturación mezcla asfáltica”</div></div>
    </article>
    <article class="asphalt-kpi">
      <div class="asphalt-kpi-icon"><i class="fas fa-users" aria-hidden="true"></i></div>
      <div><div class="asphalt-kpi-label">Empresas con despacho</div><div class="asphalt-kpi-value"><?php echo (int) $clientesActivos; ?></div><div class="asphalt-kpi-note">Empresas con volumen semestral positivo</div></div>
    </article>
    <article class="asphalt-kpi">
      <div class="asphalt-kpi-icon"><i class="fas fa-road" aria-hidden="true"></i></div>
      <div><div class="asphalt-kpi-label">Mezcla principal</div><div class="asphalt-kpi-value"><?php echo asfalto_esc($mezclaPrincipal['nombre']); ?></div><div class="asphalt-kpi-note"><?php echo asfalto_num($mezclaPrincipal['volumen']); ?> t · <?php echo asfalto_num($mezclaPrincipal['porcentaje'], 1); ?>% del volumen</div></div>
    </article>
  </section>

  <section class="asphalt-source d-flex align-items-center justify-content-between flex-wrap" aria-label="Cuentas por cobrar de asfalto">
    <div>
      <strong><i class="fas fa-file-invoice-dollar mr-2" aria-hidden="true"></i>Cuentas por cobrar · Semestre II 2026</strong>
      <?php if ($cuentasCobrarError !== ''): ?>
      <div class="mt-1 text-danger">No se pudieron consultar: <?php echo asfalto_esc($cuentasCobrarError); ?></div>
      <?php elseif ($cuentasCobrarResumen !== null): ?>
      <div class="mt-1">Saldo reportado: <strong><?php echo asfalto_esc(acm_cxc_dashboard_formatear_saldo($cuentasCobrarResumen['saldo'], $cuentasCobrarResumen['moneda'])); ?></strong> · <?php echo (int) $cuentasCobrarResumen['cantidad_clientes']; ?> clientes · Última carga: <?php echo asfalto_esc(date('d/m/Y', strtotime($cuentasCobrarResumen['fecha_carga']))); ?></div>
      <div class="mt-1">Según la última relación importada; el detalle está disponible por cliente.</div>
      <?php else: ?>
      <div class="mt-1">No hay una relación importada para este período.</div>
      <?php endif; ?>
    </div>
    <div class="d-flex flex-wrap mt-2 mt-md-0">
      <a class="btn btn-primary btn-sm mr-2 mb-1" href="<?php echo asfalto_esc($cxcSemanalUrl); ?>">Ver detalle semanal</a>
      <a class="btn btn-outline-primary btn-sm mb-1" href="<?php echo asfalto_esc($cuentasCobrarUrl); ?>">Ver saldo por cliente</a>
    </div>
  </section>

  <div class="asphalt-grid">
    <section class="asphalt-panel" aria-labelledby="asphalt-month-volume-title">
      <h2 id="asphalt-month-volume-title">Volumen mensual despachado</h2>
      <p class="asphalt-panel-subtitle">Toneladas reportadas por mes en la relación de despacho</p>
      <div class="asphalt-chart"><canvas id="chartAsfaltoVolumen" role="img" aria-label="Gráfico de toneladas de mezcla asfáltica despachadas por mes"></canvas></div>
    </section>
    <section class="asphalt-panel" aria-labelledby="asphalt-mix-title">
      <h2 id="asphalt-mix-title">Composición por tipo de mezcla</h2>
      <p class="asphalt-panel-subtitle">Participación de cada mezcla sobre el volumen semestral total</p>
      <div class="asphalt-chart"><canvas id="chartAsfaltoMezclas" role="img" aria-label="Gráfico de distribución de volumen por tipo de mezcla asfáltica"></canvas></div>
    </section>
    <section class="asphalt-panel" aria-labelledby="asphalt-clients-title">
      <h2 id="asphalt-clients-title">Top 5 empresas por volumen</h2>
      <p class="asphalt-panel-subtitle">Toneladas acumuladas en la relación de despacho</p>
      <div class="asphalt-chart"><canvas id="chartAsfaltoClientes" role="img" aria-label="Gráfico de las cinco empresas con mayor volumen de mezcla asfáltica"></canvas></div>
    </section>
    <section class="asphalt-panel" aria-labelledby="asphalt-invoice-title">
      <h2 id="asphalt-invoice-title">Evolución mensual de facturación</h2>
      <p class="asphalt-panel-subtitle">Montos del bloque de facturación de mezcla asfáltica · unidad monetaria no indicada en el encabezado</p>
      <div class="asphalt-chart"><canvas id="chartAsfaltoFacturacion" role="img" aria-label="Gráfico de montos de facturación de mezcla asfáltica por mes"></canvas></div>
    </section>
  </div>

  <div class="asphalt-tables">
    <section class="asphalt-panel" aria-labelledby="asphalt-mix-table-title">
      <h2 id="asphalt-mix-table-title">Detalle por tipo de mezcla</h2>
      <p class="asphalt-panel-subtitle">Volumen reportado y participación del total</p>
      <div class="asphalt-table-wrap">
        <table class="table table-hover asphalt-table">
          <thead><tr><th scope="col">Mezcla</th><th scope="col" class="text-right">Volumen (t)</th><th scope="col" class="text-right">Participación</th></tr></thead>
          <tbody>
          <?php foreach ($mezclas as $mezcla): ?>
            <tr><th scope="row"><?php echo asfalto_esc($mezcla['nombre']); ?></th><td class="text-right"><?php echo asfalto_num($mezcla['volumen']); ?></td><td class="text-right"><?php echo asfalto_num($mezcla['porcentaje'], 1); ?>%</td></tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot><tr class="font-weight-bold"><th scope="row">Total</th><td class="text-right"><?php echo asfalto_num($volumenTotal); ?></td><td class="text-right">100,0%</td></tr></tfoot>
        </table>
      </div>
    </section>
    <section class="asphalt-panel" aria-labelledby="asphalt-clients-table-title">
      <h2 id="asphalt-clients-table-title">Empresas por volumen despachado</h2>
      <p class="asphalt-panel-subtitle">Todas las empresas con volumen positivo, ordenadas de mayor a menor</p>
      <div class="asphalt-table-wrap">
        <table class="table table-hover asphalt-table">
          <thead><tr><th scope="col">Empresa</th><th scope="col" class="text-right">Volumen (t)</th></tr></thead>
          <tbody>
          <?php foreach ($clientes as $cliente): ?>
            <tr><th scope="row"><?php echo asfalto_esc($cliente['nombre']); ?></th><td class="text-right"><?php echo asfalto_num($cliente['volumen']); ?></td></tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot><tr class="font-weight-bold"><th scope="row">Total</th><td class="text-right"><?php echo asfalto_num($volumenTotal); ?></td></tr></tfoot>
        </table>
      </div>
    </section>
    <section class="asphalt-panel" aria-labelledby="asphalt-month-table-title">
      <h2 id="asphalt-month-table-title">Resumen mensual</h2>
      <p class="asphalt-panel-subtitle">Volumen y facturación según los totales mensuales del documento</p>
      <div class="asphalt-table-wrap">
        <table class="table table-hover asphalt-table">
          <thead><tr><th scope="col">Mes</th><th scope="col" class="text-right">Volumen (t)</th><th scope="col" class="text-right">Facturación</th></tr></thead>
          <tbody>
          <?php foreach ($volumenMensual as $indice => $mes): ?>
            <tr><th scope="row"><?php echo asfalto_esc($mes['nombre']); ?></th><td class="text-right"><?php echo asfalto_num($mes['volumen']); ?></td><td class="text-right"><?php echo asfalto_num($facturacionMensual[$indice]['monto']); ?></td></tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot><tr class="font-weight-bold"><th scope="row">Total</th><td class="text-right"><?php echo asfalto_num($volumenTotal); ?></td><td class="text-right"><?php echo asfalto_num($facturacionTotal); ?></td></tr></tfoot>
        </table>
      </div>
    </section>
  </div>
  <?php endif; ?>
</main>

<footer class="concrete-footer asphalt-footer">
  <div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> (RIF J-501465304) &middot; Plataforma Empresarial Integrada con <strong>Ingeniería Grupo 4</strong>.</p></div>
</footer>

<script src="../plugins/jQuery/jquery.min.js"></script>
<script src="../plugins/bootstrap/bootstrap.min.js"></script>
<?php if ($errorFuente === ''): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function () {
  'use strict';
  if (typeof Chart === 'undefined') return;

  var fmtNum = function (value) {
    return new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
  };
  var palette = ['#0072B2', '#E69F00', '#009E73', '#D55E00'];
  var monthLabels = <?php echo asfalto_json($mesesEtiquetas); ?>;
  var monthlyVolumes = <?php echo asfalto_json($volumenesMensuales); ?>;
  var monthlyBilling = <?php echo asfalto_json($facturacionMensualValores); ?>;
  var mixLabels = <?php echo asfalto_json($mezclasEtiquetas); ?>;
  var mixVolumes = <?php echo asfalto_json($mezclasVolumenes); ?>;
  var clientLabels = <?php echo asfalto_json($clientesEtiquetas); ?>;
  var clientVolumes = <?php echo asfalto_json($clientesVolumenes); ?>;

  var volumeCanvas = document.getElementById('chartAsfaltoVolumen');
  if (volumeCanvas) {
    new Chart(volumeCanvas, {
      type: 'bar',
      data: { labels: monthLabels, datasets: [{ label: 'Volumen (t)', data: monthlyVolumes, backgroundColor: '#0072B2cc', borderColor: '#0072B2', borderWidth: 1, borderRadius: 5 }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: function (context) { return fmtNum(context.raw) + ' t'; } } }
      }, scales: {
        y: { beginAtZero: true, ticks: { callback: function (value) { return fmtNum(value); } }, grid: { color: '#edf0f3' } },
        x: { grid: { display: false } }
      } }
    });
  }

  var mixCanvas = document.getElementById('chartAsfaltoMezclas');
  if (mixCanvas) {
    new Chart(mixCanvas, {
      type: 'doughnut',
      data: { labels: mixLabels, datasets: [{ data: mixVolumes, backgroundColor: palette, borderColor: '#fff', borderWidth: 2, hoverOffset: 8 }] },
      options: { responsive: true, maintainAspectRatio: false, cutout: '56%', plugins: {
        legend: { position: 'bottom' },
        tooltip: { callbacks: { label: function (context) {
          var total = context.dataset.data.reduce(function (sum, value) { return sum + Number(value || 0); }, 0);
          var share = total ? (Number(context.raw) / total * 100).toFixed(1) : '0.0';
          return context.label + ': ' + fmtNum(context.raw) + ' t (' + share + '%)';
        } } }
      } }
    });
  }

  var clientsCanvas = document.getElementById('chartAsfaltoClientes');
  if (clientsCanvas) {
    new Chart(clientsCanvas, {
      type: 'bar',
      data: { labels: clientLabels, datasets: [{ label: 'Volumen (t)', data: clientVolumes, backgroundColor: '#E69F00cc', borderColor: '#b77900', borderWidth: 1, borderRadius: 5 }] },
      options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: function (context) { return fmtNum(context.raw) + ' t'; } } }
      }, scales: {
        x: { beginAtZero: true, ticks: { callback: function (value) { return fmtNum(value); } }, grid: { color: '#edf0f3' } },
        y: { grid: { display: false } }
      } }
    });
  }

  var billingCanvas = document.getElementById('chartAsfaltoFacturacion');
  if (billingCanvas) {
    new Chart(billingCanvas, {
      type: 'line',
      data: { labels: monthLabels, datasets: [{
        label: 'Facturación reportada',
        data: monthlyBilling,
        fill: true,
        backgroundColor: 'rgba(0, 114, 178, 0.12)',
        borderColor: '#0072B2',
        borderWidth: 3,
        tension: 0.3,
        pointRadius: 4,
        pointHoverRadius: 6,
        pointBackgroundColor: '#0072B2',
        pointBorderColor: '#fff',
        pointBorderWidth: 2
      }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: function (context) { return fmtNum(context.raw); } } }
      }, scales: {
        y: { beginAtZero: true, ticks: { callback: function (value) { return fmtNum(value); } }, grid: { color: '#edf0f3' } },
        x: { grid: { display: false } }
      } }
    });
  }
})();
</script>
<?php endif; ?>
</body>
</html>
