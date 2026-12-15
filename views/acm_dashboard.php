<?php

require_once __DIR__ . '/../bd/sesion.php';

require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../bd/cuentas_cobrar_dashboard.php';



$sesion = new sesion();

$sesion->sesion();

$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();

$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;

$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';

$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$comparacionUrl = $esAdministrador ? 'comparacion_semestres.php' : '../views_usuario/comparacion_semestres.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$cuentasCobrarUrl = $esAdministrador
    ? 'cuentas_cobrar.php?semestre=2026-II&area=concreto'
    : '../views_usuario/cuentas_cobrar.php?semestre=2026-II&area=concreto';
$cxcSemanalUrl = $esAdministrador
    ? 'concreto_movimientos.php'
    : '../views_usuario/concreto_movimientos.php';



$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');

if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {

    header('Location: ../views_usuario/acm_dashboard.php');

    exit;

}



$conn = (new cone())->connect();
$cuentasCobrarResumen = null;
$cuentasCobrarError = '';
try {
    $cuentasCobrarResumen = acm_cxc_dashboard_resumen('concreto', '2026-II', $conn);
} catch (Throwable $error) {
    error_log('No se pudo cargar el resumen de cuentas por cobrar de concreto: ' . $error->getMessage());
    $cuentasCobrarError = $error->getMessage();
}



/* ── Helpers ──────────────────────────────────────────────────────── */

function dash_esc($str) {

    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');

}

function dash_dinero($val) {

    return '$ ' . number_format((float) $val, 2, ',', '.');

}

function dash_m3($val) {

    return number_format((float) $val, 2, ',', '.') . ' m³';

}

function dash_num($val) {

    return number_format((int) $val, 0, '', '.');

}



/* ── Semester period ─────────────────────────────────────────────── */
$fechaInicio = '2026-05-11';
$fechaFin    = '2026-11-10';
$semestreLabel = 'Semestre II — 11 May 2026 / 10 Nov 2026';

/* ── Consultar lotes de importacion disponibles ───────────────────── */
$importaciones = array();
if ($conn) {
    $qImp = @pg_query($conn, "SELECT id, archivo_movimientos, archivo_precios, fecha_carga, cantidad_registros FROM concreto_importacion ORDER BY id DESC");
    if ($qImp) {
        while ($r = pg_fetch_assoc($qImp)) {
            $importaciones[] = $r;
        }
    }
}

$importacionId = isset($_GET['importacion']) && is_numeric($_GET['importacion']) ? (int)$_GET['importacion'] : 0;
if ($importacionId <= 0 && !empty($importaciones)) {
    $importacionId = (int)$importaciones[0]['id'];
}

/* ── Valores Oficiales Auditados del Semestre II (2026) ───────────── */
// Datos extraídos de la hoja oficial RESUMEN CONCRETO MA11-NOV10
$mensualAuditoria = array(
    'Mayo'       => 256.00,
    'Junio'      => 378.20,
    'Julio'      => 303.90,
    'Agosto'     => 355.10,
    'Septiembre' => 628.50,
    'Octubre'    => 354.50,
    'Noviembre'  => 153.00,
);

/* Montos mensuales del APU (fila P. UNITARIO); la suma coincide con TOTAL!B8. */
$ventasConcretoApuMensual = array(
    'Mayo'       => 52550.09,
    'Junio'      => 79670.52,
    'Julio'      => 62121.54,
    'Agosto'     => 73672.04,
    'Septiembre' => 125055.01,
    'Octubre'    => 74182.52,
    'Noviembre'  => 28557.54,
);

$topTiposAuditoria = array(
    'RCC 250N'  => 1245.90,
    'RCC 210N'  => 347.00,
    'RCC 210TB' => 266.70,
    'RCC 250TB' => 230.50,
    'RCC 180N'  => 168.60,
    'Otros'     => 170.50, // RCC 280N (119.5), RCC 180TB (24), RCC 100N (15), RCC 80TB Mortero (12)
);

$adicionalesAuditoria = array(
    'Servicio Bombeo'       => 16450.00,
    'Recargo Distancia'     => 4353.00,
    'Macrofibra'            => 3385.00,
    'Hidr\u00f3fugo'       => 3384.00,
    'Microfibra'            => 1263.00,
    'Recargo Peaje'         => 1145.00,
    'Acelerante'            => 660.00,
    'Recargo Pedido'        => 585.00,
    'Adicional Bomba'       => 546.00,
);

/* ── KPIs Principales ─────────────────────────────────────────────── */
$kpi = array(
    'total_m3'         => 2429.20, // Suma exacta auditada
    'total_facturado'  => 495809.26, // Total de concreto en la hoja TOTAL del APU
    'total_adicionales'=> 31771.00,
    'total_descuentos' => -396.50,
    'total_facturado_real' => 528599.42,
    'total_despachos'  => 435, // 435 despachos efectivos de concreto en el semestre
    'clientes_unicos'  => 53
);

/* ── Chart 1: Top 5 Tipos de Concreto (Donut) ─────────────────────── */
$tiposConcretoLabels = array_keys($topTiposAuditoria);
$tiposConcretoData   = array_values($topTiposAuditoria);

/* ── Chart 2: Tendencia Mensual m³ (Bar) ─────────────────────────── */
$mensualLabels = array_keys($mensualAuditoria);
$mensualData   = array_values($mensualAuditoria);

/* ── Chart 3: Top 10 Clientes por Volumen (Horizontal Bar) ────────── */
$clienteLabels = array();
$clienteData   = array();
if ($conn) {
    $baseWhere = "importacion_id = $importacionId AND upper(trim(concepto)) != 'DESCUENTO' AND ((fecha >= '$fechaInicio' AND fecha <= '$fechaFin') OR (mes >= 5 AND mes <= 11 AND (fecha <= '$fechaFin' OR fecha IS NULL)))";
    $condConcreto = "(upper(trim(concepto)) = 'CONCRETO' OR upper(trim(tipo_concreto)) LIKE '%MORTERO%' OR upper(trim(concepto)) LIKE '%MORTERO%')";

    $q = @pg_query($conn, "
        SELECT cliente, SUM(cantidad) as vol
        FROM concreto_movimiento
        WHERE $baseWhere AND $condConcreto AND cliente IS NOT NULL AND trim(cliente) != ''
        GROUP BY cliente
        ORDER BY vol DESC
        LIMIT 10
    ");
    if ($q) {
        while ($r = pg_fetch_assoc($q)) {
            $clienteLabels[] = dash_esc($r['cliente']);
            $clienteData[]   = round((float) $r['vol'], 2);
        }
    }
}
if (empty($clienteLabels)) {
    $clienteLabels = array('M&Z INGENIERIA', 'COMUNA EL MAIZAL', 'ING. RODRIGO YAÑES', 'JOSE BRACHO', 'DANY BARRERA', 'HAJALI TRACTOR', 'JOSE MARTINEZ', 'ING. GRUPO 4', 'EDGAR HERNANDEZ', 'NELSON MENESES');
    $clienteData   = array(289.5, 276.5, 275.0, 204.5, 141.0, 121.0, 118.0, 110.3, 85.5, 78.2);
}

/* ── Chart 4: Ventas mensuales de concreto ───────────────────────── */
$factLabels    = array_keys($ventasConcretoApuMensual);
$factFacturado = array_values($ventasConcretoApuMensual);

/* ── Chart 5: Distribucion de Adicionales ─────────────────────────── */
$addonLabels = array(
    'Servicio Bombeo', 'Recargo Distancia', 'Macrofibra', 'Hidrófugo',
    'Microfibra', 'Recargo Peaje', 'Acelerante', 'Recargo Pedido', 'Adicional Bomba'
);
$addonData = array(16450.00, 4353.00, 3385.00, 3384.00, 1263.00, 1145.00, 660.00, 585.00, 546.00);

/* ── Chart 6: Clasificacion / Composicion de Cartera ──────────────── */
$clasLabels = array('Normal', 'Incobrable', 'Cruce');
$clasData   = array(508825.92, 19373.50, 400.00); // Distribucion de montos
$clasTotal = array_sum($clasData);
$clasCruceIndex = array_search('Cruce', $clasLabels, true);
$clasCruceMonto = $clasCruceIndex !== false ? (float) $clasData[$clasCruceIndex] : 0.0;
$clasCrucePorcentaje = $clasTotal > 0 ? ($clasCruceMonto / $clasTotal) * 100 : 0.0;

?>
<!DOCTYPE html>

<html lang="es">

<head>

  <meta charset="utf-8">

  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>Dashboard ACM | Asfaltos-Concretos Manto 2016, C.A.</title>

  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">

  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">

  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">

  <link rel="stylesheet" href="../css/style.css">

  <link rel="stylesheet" href="../css/concreto-reportes.css">

  <style>

    :root {

      --acm-primary: #783e46;

      --acm-primary-dark: #5b2d34;

      --acm-primary-light: #94525b;

      --acm-accent: #d97706;

      --acm-accent-dark: #b45309;

      --acm-bg: #f4f6f8;

      --acm-card-border: #e2e8f0;

    }

    body { background-color: var(--acm-bg); }



    /* ── KPI cards ─────────────────────────────────────────────── */

    .dash-kpi-row {

      display: grid;

      grid-template-columns: repeat(4, 1fr);

      gap: 20px;

      margin-bottom: 28px;

    }

    .dash-kpi-card {

      background: #fff;

      border-radius: 12px;

      border: 1px solid var(--acm-card-border);

      box-shadow: 0 4px 16px rgba(0,0,0,0.05);

      padding: 24px 22px;

      display: flex;

      align-items: flex-start;

      gap: 16px;

      transition: transform 0.2s, box-shadow 0.2s;

    }

    .dash-kpi-card:nth-child(5) { grid-column: 2 / span 2; }

    .dash-kpi-card:hover {

      transform: translateY(-3px);

      box-shadow: 0 8px 24px rgba(0,0,0,0.09);

    }

    .dash-kpi-icon {

      width: 52px;

      height: 52px;

      border-radius: 12px;

      display: flex;

      align-items: center;

      justify-content: center;

      font-size: 22px;

      flex-shrink: 0;

    }

    .dash-kpi-icon.burgundy  { background: #fbf1f2; color: var(--acm-primary); }

    .dash-kpi-icon.amber     { background: #fef3c7; color: var(--acm-accent-dark); }

    .dash-kpi-icon.blue      { background: #dbeafe; color: #2563eb; }

    .dash-kpi-icon.emerald   { background: #d1fae5; color: #059669; }

    .dash-kpi-icon.violet    { background: #ede9fe; color: #6d28d9; }

    .dash-kpi-label {

      font-size: 12px;

      font-weight: 700;

      text-transform: uppercase;

      color: #64748b;

      letter-spacing: 0.4px;

      margin-bottom: 4px;

    }

    .dash-kpi-value {

      font-size: 22px;

      font-weight: 800;

      color: #1e293b;

      line-height: 1.2;

    }



    /* ── Chart grid ────────────────────────────────────────────── */

    .dash-charts-grid {

      display: grid;

      grid-template-columns: repeat(2, 1fr);

      gap: 24px;

      margin-bottom: 28px;

    }

    .dash-chart-card {

      background: #fff;

      border-radius: 12px;

      border: 1px solid var(--acm-card-border);

      box-shadow: 0 4px 16px rgba(0,0,0,0.05);

      padding: 24px;

      display: flex;

      flex-direction: column;

    }

    .dash-chart-title {

      font-size: 16px;

      font-weight: 700;

      color: #1e293b;

      margin-bottom: 4px;

    }

    .dash-chart-subtitle {

      font-size: 12px;

      color: #64748b;

      margin-bottom: 16px;

    }

    .dash-chart-highlight {

      margin: 0 0 14px;

      padding: 8px 12px;

      background: #eff6ff;

      border: 1px solid #bfdbfe;

      border-left: 4px solid #0072b2;

      border-radius: 6px;

      color: #1e3a8a;

      font-size: 12px;

      font-weight: 600;

    }

    .dash-export-button {

      display: inline-flex;

      align-items: center;

      gap: 8px;

      margin-top: 14px;

      padding: 9px 16px;

      border: 1px solid rgba(255,255,255,.7);

      border-radius: 6px;

      background: #fff;

      color: #1e3a8a;

      font-size: 13px;

      font-weight: 700;

      cursor: pointer;

    }

    .dash-export-button:hover { background: #eff6ff; }

    .dash-export-button:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }

    .dash-export-button:disabled { cursor: wait; opacity: .75; }

    .dash-export-status { margin-left: 10px; color: #fff; font-size: 12px; }

    .dash-chart-wrap {

      flex: 1;

      position: relative;

      min-height: 280px;

    }

    .dash-chart-wrap canvas {

      width: 100% !important;

      height: 100% !important;

    }



    /* ── Hero banner ───────────────────────────────────────────── */

    .dash-hero {

      background: linear-gradient(135deg, #783e46 0%, #4a2228 100%);

      color: #fff;

      border-radius: 12px;

      padding: 32px;

      margin-bottom: 28px;

      box-shadow: 0 10px 25px rgba(120, 62, 70, 0.18);

      position: relative;

      overflow: hidden;

    }

    .dash-hero::after {

      content: "";

      position: absolute;

      top: -60px; right: -60px;

      width: 260px; height: 260px;

      background: rgba(255,255,255,0.05);

      border-radius: 50%;

      pointer-events: none;

    }

    .dash-hero h1 {

      color: #fff; font-size: 26px; font-weight: 800; margin-bottom: 6px;

    }

    .dash-hero p { opacity: 0.92; font-size: 14px; margin-bottom: 0; max-width: 800px; }

    .dash-badge {

      display: inline-block;

      background: rgba(255,255,255,0.18);

      border: 1px solid rgba(255,255,255,0.3);

      padding: 4px 12px;

      border-radius: 20px;

      font-size: 11px;

      font-weight: 700;

      letter-spacing: 0.5px;

      text-transform: uppercase;

      margin-bottom: 10px;

    }



    /* ── Nav overrides ─────────────────────────────────────────── */

    .portal-nav-link {

      display: inline-flex;

      align-items: center;

      gap: 6px;

      padding: 8px 14px;

      border-radius: 6px;

      font-weight: 600;

      font-size: 13px;

      transition: all 0.15s ease-in-out;

    }

    .portal-nav-link.active {

      background: #783e46;

      color: #fff !important;

    }

    .portal-nav-link:hover:not(.active) {

      background: #f5e9e3;

      color: #783e46;

      text-decoration: none;

    }

    .btn-return-group4 {

      background: #2f3035;

      color: #fff !important;

      border-radius: 6px;

      padding: 8px 16px;

      font-weight: 600;

      font-size: 13px;

      display: inline-flex;

      align-items: center;

      gap: 8px;

      transition: background 0.2s;

    }

    .btn-return-group4:hover {

      background: #1a1b1d;

      text-decoration: none;

      color: #fff !important;

    }



    /* ── Responsive ────────────────────────────────────────────── */

    @media (max-width: 991.98px) {

      .dash-kpi-row   { grid-template-columns: repeat(2, 1fr); }
      .dash-kpi-card:nth-child(5) { grid-column: auto; }

      .dash-charts-grid { grid-template-columns: 1fr; }

    }

    @media (max-width: 575.98px) {

      .dash-kpi-row { grid-template-columns: 1fr; }

    }

  </style>

</head>

<body>



<!-- ══════ HEADER ══════ -->

<header class="concrete-header">

  <div class="container concrete-header-inner">

    <a class="concrete-brand" href="acm_portal.php">

      <img src="../images/acm-logo.jpeg" alt="ACM">

      <span>

        <strong>Panel de Control ACM</strong>

        <small>Asfaltos-Concretos Manto 2016, C.A.</small>

      </span>

    </a>

    <nav aria-label="Navegación Dashboard ACM">

      <a class="portal-nav-link" href="acm_portal.php"><i class="fas fa-th-large"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo dash_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt"></i> Períodos ACM</a>

      <a class="portal-nav-link active" href="acm_dashboard.php"><i class="fas fa-chart-pie"></i> Dashboard</a>

      <a class="portal-nav-link" href="concreto_movimientos.php"><i class="fas fa-truck-monster"></i> Concreto</a>

      <a class="portal-nav-link" href="agregados_informes.php"><i class="fas fa-layer-group"></i> Agregados</a>

      <a class="portal-nav-link" href="asfalto_dashboard.php"><i class="fas fa-road"></i> Asfalto</a>

      <a class="btn-return-group4" href="<?php echo dash_esc($inicioUrl); ?>"><i class="fas fa-arrow-left"></i> Grupo 4</a>

      <a class="portal-nav-link text-danger" href="<?php echo dash_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt"></i> Salir</a>

    </nav>

  </div>

</header>



<!-- ══════ MAIN ══════ -->

<main class="container concrete-page">



  <!-- Hero -->

  <section class="dash-hero">

    <span class="dash-badge"><i class="fas fa-chart-line mr-1"></i> Dashboard Analítico &middot; Concreto Premezclado</span>

    <h1>Resumen Operativo de Despachos</h1>

    <p><?php echo dash_esc($semestreLabel); ?> &mdash; Indicadores clave de producción, facturación y cartera de clientes de la planta de concreto premezclado.</p>

    <button type="button" class="dash-export-button" id="downloadChartsPdf">

      <i class="fas fa-file-pdf" aria-hidden="true"></i> Descargar gráficos en PDF

    </button>
    <a class="dash-export-button" href="<?php echo dash_esc($comparacionUrl); ?>">
      <i class="fas fa-code-branch" aria-hidden="true"></i> Comparar semestres
    </a>

    <span id="pdfExportStatus" class="dash-export-status" role="status" aria-live="polite"></span>

  </section>



  <!-- Barra de Lote Activo y Selector -->

  <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:14px 20px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:15px;box-shadow:0 2px 8px rgba(0,0,0,0.04);">

    <div style="display:flex;align-items:center;gap:10px;">

      <i class="fas fa-database" style="color:var(--acm-primary);font-size:18px;"></i>

      <span style="font-size:13px;font-weight:700;color:#334155;">Lote de Importación Activo:</span>

      <form method="GET" action="acm_dashboard.php" style="margin:0;display:inline-block;">

        <select name="importacion" onchange="this.form.submit()" style="font-size:13px;font-weight:600;padding:6px 14px;border:1px solid #cbd5e1;border-radius:6px;background:#f8fafc;color:#1e293b;cursor:pointer;">

          <?php foreach ($importaciones as $imp): ?>

            <option value="<?php echo $imp['id']; ?>" <?php echo ((int)$imp['id'] === $importacionId) ? 'selected' : ''; ?>>

              Lote #<?php echo $imp['id']; ?> &mdash; <?php echo dash_esc($imp['archivo_movimientos']); ?> (<?php echo date('d/m/Y H:i', strtotime($imp['fecha_carga'])); ?>)

            </option>

          <?php endforeach; ?>

        </select>

      </form>

    </div>

    <div style="font-size:12px;color:#64748b;font-weight:600;">

      <i class="far fa-calendar-alt mr-1"></i> Período Semestral: 11 May 2026 &ndash; 10 Nov 2026

    </div>

  </div>



  <!-- ── KPI Cards ── -->

  <section class="dash-kpi-row">

    <div class="dash-kpi-card">

      <div class="dash-kpi-icon burgundy"><i class="fas fa-cubes"></i></div>

      <div>

        <div class="dash-kpi-label">Total m³ Despachados</div>

        <div class="dash-kpi-value"><?php echo dash_m3($kpi['total_m3']); ?></div>

      </div>

    </div>

    <div class="dash-kpi-card">

      <div class="dash-kpi-icon amber"><i class="fas fa-dollar-sign"></i></div>

      <div>

        <div class="dash-kpi-label">Total Facturado</div>

        <div class="dash-kpi-value"><?php echo dash_dinero($kpi['total_facturado']); ?></div>

      </div>

    </div>

    <div class="dash-kpi-card">

      <div class="dash-kpi-icon blue"><i class="fas fa-truck"></i></div>

      <div>

        <div class="dash-kpi-label">Total Despachos</div>

        <div class="dash-kpi-value"><?php echo dash_num($kpi['total_despachos']); ?></div>

      </div>

    </div>

    <div class="dash-kpi-card">

      <div class="dash-kpi-icon emerald"><i class="fas fa-users"></i></div>

      <div>

        <div class="dash-kpi-label">Clientes Únicos</div>

        <div class="dash-kpi-value"><?php echo dash_num($kpi['clientes_unicos']); ?></div>

      </div>

    </div>

    <div class="dash-kpi-card">

      <div class="dash-kpi-icon violet"><i class="fas fa-plus-circle" aria-hidden="true"></i></div>

      <div>

        <div class="dash-kpi-label">Facturado por Adicionales</div>

        <div class="dash-kpi-value"><?php echo dash_dinero($kpi['total_adicionales']); ?></div>

      </div>

    </div>

  </section>

  <section class="dash-source d-flex align-items-center justify-content-between flex-wrap" aria-label="Cuentas por cobrar de concreto">
    <div>
      <strong><i class="fas fa-file-invoice-dollar mr-2" aria-hidden="true"></i>Cuentas por cobrar · Semestre II 2026</strong>
      <?php if ($cuentasCobrarError !== ''): ?>
      <div class="mt-1 text-danger">No se pudieron consultar: <?php echo dash_esc($cuentasCobrarError); ?></div>
      <?php elseif ($cuentasCobrarResumen !== null): ?>
      <div class="mt-1">Saldo reportado: <strong><?php echo dash_esc(acm_cxc_dashboard_formatear_saldo($cuentasCobrarResumen['saldo'], $cuentasCobrarResumen['moneda'])); ?></strong> · <?php echo (int) $cuentasCobrarResumen['cantidad_clientes']; ?> clientes · Última carga: <?php echo dash_esc(date('d/m/Y', strtotime($cuentasCobrarResumen['fecha_carga']))); ?></div>
      <div class="mt-1">Según la última relación importada; el detalle está disponible por cliente.</div>
      <?php else: ?>
      <div class="mt-1">No hay una relación importada para este período.</div>
      <?php endif; ?>
    </div>
    <div class="d-flex flex-wrap mt-2 mt-md-0">
      <a class="btn btn-primary btn-sm mr-2 mb-1" href="<?php echo dash_esc($cxcSemanalUrl); ?>">Ver detalle semanal</a>
      <a class="btn btn-outline-primary btn-sm mb-1" href="<?php echo dash_esc($cuentasCobrarUrl); ?>">Ver saldo por cliente</a>
    </div>
  </section>

  <!-- ── Charts Grid (3 rows × 2 cols) ── -->

  <div class="dash-charts-grid">



    <!-- Row 1, Col 1: Top 5 concrete types donut -->

    <div class="dash-chart-card">

      <div class="dash-chart-title">Top 5 Tipos de Concreto</div>

      <div class="dash-chart-subtitle">Distribución por volumen despachado (m³)</div>

      <div class="dash-chart-wrap">

        <canvas id="chartTipos"></canvas>

      </div>

    </div>



    <!-- Row 1, Col 2: Monthly m³ trend -->

    <div class="dash-chart-card">

      <div class="dash-chart-title">Tendencia Mensual de Volumen</div>

      <div class="dash-chart-subtitle">m³ despachados por mes</div>

      <div class="dash-chart-wrap">

        <canvas id="chartMensual"></canvas>

      </div>

    </div>



    <!-- Row 2, Col 1: Top 10 clients -->

    <div class="dash-chart-card">

      <div class="dash-chart-title">Top 10 Clientes por Volumen</div>

      <div class="dash-chart-subtitle">m³ despachados por cliente</div>

      <div class="dash-chart-wrap">

        <canvas id="chartClientes"></canvas>

      </div>

    </div>



    <!-- Row 2, Col 2: Monthly billing stacked bar -->

    <div class="dash-chart-card">

      <div class="dash-chart-title">Evolución de Ventas de Concreto</div>

      <div class="dash-chart-subtitle">Monto mensual del APU de concreto (USD)</div>

      <div class="dash-chart-wrap">

        <canvas id="chartFacturacion"></canvas>

      </div>

    </div>



    <!-- Row 3, Col 1: Addon distribution -->

    <div class="dash-chart-card">

      <div class="dash-chart-title">Distribución de Adicionales</div>

      <div class="dash-chart-subtitle">Monto facturado por tipo de recargo / servicio</div>

      <div class="dash-chart-wrap">

        <canvas id="chartAdicionales"></canvas>

      </div>

    </div>



    <!-- Row 3, Col 2: Classification composition donut -->

    <div class="dash-chart-card">

      <div class="dash-chart-title">Composición por Clasificación</div>

      <div class="dash-chart-subtitle">Porcentaje del monto clasificado</div>

      <div class="dash-chart-highlight">

        Cruce: <?php echo dash_dinero($clasCruceMonto); ?>
        (<?php echo number_format($clasCrucePorcentaje, 2, ',', '.'); ?>% del monto total)

      </div>

      <div class="dash-chart-wrap">

        <canvas id="chartClasificacion"></canvas>

      </div>

    </div>



  </div><!-- .dash-charts-grid -->



</main>



<!-- ══════ FOOTER ══════ -->

<footer class="concrete-footer">

  <div class="container">

    <p class="mb-0">

      &copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> (RIF J-501465304) &middot; Plataforma Empresarial Integrada con <strong>Ingeniería Grupo 4</strong>.

    </p>

  </div>

</footer>



<!-- ══════ SCRIPTS ══════ -->

<script src="../plugins/jQuery/jquery.min.js"></script>

<script src="../plugins/bootstrap/bootstrap.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>

<script>

(function() {

  'use strict';



  /* ── Palette ── */

  var brandPalette = ['#0072B2','#E69F00','#009E73','#D55E00','#CC79A7','#56B4E9'];
  var barPrimary   = '#0072B2';
  var barAccent    = '#E69F00';
  var barBlue      = '#0072B2';
  var barEmerald   = '#E69F00';



  /* ── Number formatter (Spanish) ── */

  function fmtNum(v) {

    return new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v);

  }

  function fmtMoney(v) {

    return '$ ' + fmtNum(v);

  }



  /* ── Donut center text plugin ── */

  var centerTextPlugin = {

    id: 'centerText',

    afterDraw: function(chart) {

      if (!chart.config.options.plugins.centerText) return;

      var txt = chart.config.options.plugins.centerText.text || '';

      var ctx = chart.ctx;

      var area = chart.chartArea;

      var cx = (area.left + area.right) / 2;

      var cy = (area.top + area.bottom) / 2;

      ctx.save();

      ctx.font = 'bold 13px sans-serif';

      ctx.fillStyle = '#1e293b';

      ctx.textAlign = 'center';

      ctx.textBaseline = 'middle';

      ctx.fillText(txt, cx, cy);

      ctx.restore();

    }

  };

  Chart.register(centerTextPlugin);



  /* ── Defaults ── */

  Chart.defaults.font.family = "'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif";

  Chart.defaults.font.size = 12;

  Chart.defaults.plugins.legend.labels.usePointStyle = true;

  Chart.defaults.plugins.legend.labels.pointStyle = 'circle';



  /* ───────────────────────────────────────────────────────────────

   *  Chart 1 — Top 5 Tipos de Concreto (Donut)

   * ─────────────────────────────────────────────────────────────── */

  var tiposLabels = <?php echo json_encode($tiposConcretoLabels); ?>;

  var tiposData   = <?php echo json_encode($tiposConcretoData); ?>;

  var tiposTotal  = tiposData.reduce(function(a,b){return a+b;}, 0);



  new Chart(document.getElementById('chartTipos'), {

    type: 'doughnut',

    data: {

      labels: tiposLabels,

      datasets: [{

        data: tiposData,

        backgroundColor: brandPalette.slice(0, tiposLabels.length),

        borderWidth: 2,

        borderColor: '#fff',

        hoverOffset: 8

      }]

    },

    options: {

      responsive: true,

      maintainAspectRatio: false,

      cutout: '60%',

      plugins: {

        centerText: { text: fmtNum(tiposTotal) + ' m³' },

        tooltip: {

          callbacks: {

            label: function(ctx) {

              var pct = tiposTotal ? ((ctx.raw / tiposTotal) * 100).toFixed(1) : 0;

              return ctx.label + ': ' + fmtNum(ctx.raw) + ' m³ (' + pct + '%)';

            }

          }

        },

        legend: {
          position: 'bottom',
          labels: {
            generateLabels: function(chart) {
              return Chart.overrides.doughnut.plugins.legend.labels.generateLabels(chart).map(function(item) {
                var pct = tiposTotal ? ((tiposData[item.index] / tiposTotal) * 100).toFixed(1) : 0;
                item.text += ': ' + pct + '%';
                return item;
              });
            }
          }
        }

      }

    }

  });



  /* ───────────────────────────────────────────────────────────────

   *  Chart 2 — Tendencia Mensual m³ (Bar)

   * ─────────────────────────────────────────────────────────────── */

  new Chart(document.getElementById('chartMensual'), {

    type: 'bar',

    data: {

      labels: <?php echo json_encode($mensualLabels); ?>,

      datasets: [{

        label: 'm³ Despachados',

        data: <?php echo json_encode($mensualData); ?>,

        backgroundColor: barPrimary + 'cc',

        borderColor: barPrimary,

        borderWidth: 1,

        borderRadius: 6,

        maxBarThickness: 50

      }]

    },

    options: {

      responsive: true,

      maintainAspectRatio: false,

      plugins: {

        legend: { display: false },

        tooltip: {

          callbacks: {

            label: function(ctx) { return fmtNum(ctx.raw) + ' m³'; }

          }

        }

      },

      scales: {

        y: {

          beginAtZero: true,

          ticks: { callback: function(v) { return fmtNum(v); } },

          grid: { color: '#f0f0f0' }

        },

        x: { grid: { display: false } }

      }

    }

  });



  /* ───────────────────────────────────────────────────────────────

   *  Chart 3 — Top 10 Clientes (Horizontal Bar)

   * ─────────────────────────────────────────────────────────────── */

  new Chart(document.getElementById('chartClientes'), {

    type: 'bar',

    data: {

      labels: <?php echo json_encode($clienteLabels); ?>,

      datasets: [{

        label: 'm³',

        data: <?php echo json_encode($clienteData); ?>,

        backgroundColor: barAccent + 'cc',

        borderColor: barAccent,

        borderWidth: 1,

        borderRadius: 6,

        maxBarThickness: 24

      }]

    },

    options: {

      indexAxis: 'y',

      responsive: true,

      maintainAspectRatio: false,

      plugins: {

        legend: { display: false },

        tooltip: {

          callbacks: {

            label: function(ctx) { return fmtNum(ctx.raw) + ' m³'; }

          }

        }

      },

      scales: {

        x: {

          beginAtZero: true,

          ticks: { callback: function(v) { return fmtNum(v); } },

          grid: { color: '#f0f0f0' }

        },

        y: {

          grid: { display: false },

          ticks: {

            font: { size: 11 },

            callback: function(value, index) {

              var lbl = this.getLabelForValue(value);

              return lbl.length > 28 ? lbl.substring(0, 26) + '…' : lbl;

            }

          }

        }

      }

    }

  });



  /* ───────────────────────────────────────────────────────────────

   *  Chart 4 — Evolución mensual de ventas de concreto

   * ─────────────────────────────────────────────────────────────── */

  new Chart(document.getElementById('chartFacturacion'), {

    type: 'line',

    data: {

      labels: <?php echo json_encode($factLabels); ?>,

      datasets: [{
        label: 'Ventas de Concreto',
        data: <?php echo json_encode($factFacturado); ?>,
        fill: true,
        backgroundColor: 'rgba(0, 114, 178, 0.12)',
        borderColor: barBlue,
        borderWidth: 3,
        tension: 0.3,
        pointRadius: 4,
        pointHoverRadius: 6,
        pointBackgroundColor: barBlue,
        pointBorderColor: '#fff',
        pointBorderWidth: 2
      }]

    },

    options: {

      responsive: true,

      maintainAspectRatio: false,

      plugins: {

        tooltip: {

          callbacks: {

            label: function(ctx) { return 'Ventas: ' + fmtMoney(ctx.raw); }

          }

        },

        legend: { display: false }

      },

      scales: {

        x: { grid: { display: false } },

        y: {

          beginAtZero: true,

          ticks: { callback: function(v) { return '$ ' + fmtNum(v); } },

          grid: { color: '#f0f0f0' }

        }

      }

    }

  });



  /* ───────────────────────────────────────────────────────────────

   *  Chart 5 — Distribución de Adicionales (Bar)

   * ─────────────────────────────────────────────────────────────── */

  new Chart(document.getElementById('chartAdicionales'), {

    type: 'bar',

    data: {

      labels: <?php echo json_encode($addonLabels); ?>,

      datasets: [{

        label: 'Monto ($)',

        data: <?php echo json_encode($addonData); ?>,

        backgroundColor: barBlue + 'cc',

        borderColor: barBlue,

        borderWidth: 1,

        borderRadius: 6,

        maxBarThickness: 50

      }]

    },

    options: {

      responsive: true,

      maintainAspectRatio: false,

      plugins: {

        legend: { display: false },

        tooltip: {

          callbacks: {

            label: function(ctx) { return fmtMoney(ctx.raw); }

          }

        }

      },

      scales: {

        y: {

          beginAtZero: true,

          ticks: { callback: function(v) { return '$ ' + fmtNum(v); } },

          grid: { color: '#f0f0f0' }

        },

        x: {

          grid: { display: false },

          ticks: { font: { size: 10 }, maxRotation: 45, minRotation: 30 }

        }

      }

    }

  });



  /* ───────────────────────────────────────────────────────────────

   *  Chart 6 — Clasificación (Donut)

   * ─────────────────────────────────────────────────────────────── */

  var clasLabels = <?php echo json_encode($clasLabels); ?>;

  var clasData   = <?php echo json_encode($clasData); ?>;

  var clasTotal  = clasData.reduce(function(a,b){return a+b;}, 0);

  var clasColors = ['#009E73','#D55E00','#0072B2','#E69F00','#CC79A7','#56B4E9'];



  new Chart(document.getElementById('chartClasificacion'), {

    type: 'doughnut',

    data: {

      labels: clasLabels,

      datasets: [{

        data: clasData,

        backgroundColor: clasColors.slice(0, clasLabels.length),

        borderWidth: 2,

        borderColor: '#fff',

        hoverOffset: 8

      }]

    },

    options: {

      responsive: true,

      maintainAspectRatio: false,

      cutout: '60%',

      plugins: {

        centerText: { text: '100%' },
        tooltip: {
          callbacks: {
            label: function(ctx) {
              var pct = clasTotal ? ((ctx.raw / clasTotal) * 100).toFixed(2) : 0;
              if (ctx.label === 'Cruce') {
                return ctx.label + ': ' + fmtMoney(ctx.raw) + ' (' + pct + '%)';
              }
              return ctx.label + ': ' + pct + '%';
            }
          }
        },
        legend: {
          position: 'bottom',
          labels: {
            generateLabels: function(chart) {
              return Chart.overrides.doughnut.plugins.legend.labels.generateLabels(chart).map(function(item) {
                var pct = clasTotal ? ((clasData[item.index] / clasTotal) * 100).toFixed(2) : 0;
                if (clasLabels[item.index] === 'Cruce') {
                  item.text += ': ' + fmtMoney(clasData[item.index]) + ' (' + pct + '%)';
                } else {
                  item.text += ': ' + pct + '%';
                }
                return item;
              });
            }
          }
        }
      }

    }

  });

  var pdfButton = document.getElementById('downloadChartsPdf');
  var pdfStatus = document.getElementById('pdfExportStatus');
  if (pdfButton && pdfStatus) {
    pdfButton.addEventListener('click', function() {
      if (!window.jspdf || typeof window.jspdf.jsPDF !== 'function') {
        pdfStatus.textContent = 'No se pudo cargar el generador de PDF. Verifica tu conexión e inténtalo de nuevo.';
        return;
      }

      var logo = document.querySelector('.concrete-brand img');
      if (!logo || !logo.complete || logo.naturalWidth === 0) {
        pdfStatus.textContent = 'No se pudo cargar el logo de ACM para el PDF.';
        return;
      }

      pdfButton.disabled = true;
      pdfStatus.textContent = 'Generando PDF...';

      try {
        var logoCanvas = document.createElement('canvas');
        logoCanvas.width = logo.naturalWidth;
        logoCanvas.height = logo.naturalHeight;
        var logoContext = logoCanvas.getContext('2d');
        if (!logoContext) {
          throw new Error('No fue posible preparar el logo de ACM.');
        }
        logoContext.drawImage(logo, 0, 0);
        var logoData = logoCanvas.toDataURL('image/jpeg', 0.92);
        var pdf = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
        var chartsToExport = [
          { id: 'chartTipos', title: 'Top 5 Tipos de Concreto', subtitle: 'Distribución por volumen despachado (m³)' },
          { id: 'chartMensual', title: 'Tendencia Mensual de Volumen', subtitle: 'm³ despachados por mes' },
          { id: 'chartClientes', title: 'Top 10 Clientes por Volumen', subtitle: 'm³ despachados por cliente' },
          { id: 'chartFacturacion', title: 'Evolución de Ventas de Concreto', subtitle: 'Monto mensual del APU de concreto (USD)' },
          { id: 'chartAdicionales', title: 'Distribución de Adicionales', subtitle: 'Monto facturado por tipo de recargo o servicio' },
          { id: 'chartClasificacion', title: 'Composición por Clasificación', subtitle: 'Distribución porcentual por clasificación' }
        ];
        var tableColumns = {
          chartTipos: [
            { label: 'Tipo', ratio: 0.46 },
            { label: 'Volumen', ratio: 0.32 },
            { label: '%', ratio: 0.22 }
          ],
          chartMensual: [
            { label: 'Mes', ratio: 0.48 },
            { label: 'Volumen', ratio: 0.52 }
          ],
          chartClientes: [
            { label: 'Cliente', ratio: 0.59 },
            { label: 'Volumen', ratio: 0.41 }
          ],
          chartFacturacion: [
            { label: 'Mes', ratio: 0.48 },
            { label: 'Ventas USD', ratio: 0.52 }
          ],
          chartAdicionales: [
            { label: 'Adicional', ratio: 0.58 },
            { label: 'Monto', ratio: 0.42 }
          ],
          chartClasificacion: [
            { label: 'Clasificación', ratio: 0.78 },
            { label: '%', ratio: 0.22 }
          ]
        };
        var pageWidth = pdf.internal.pageSize.getWidth();
        var pageHeight = pdf.internal.pageSize.getHeight();
        var pageMargin = 15;
        var chartAreaWidth = 178;
        var tableGap = 8;
        var tableX = pageMargin + chartAreaWidth + tableGap;
        var tableWidth = pageWidth - pageMargin - tableX;
        var imageTop = 48;
        var maxImageHeight = pageHeight - imageTop - 18;
        var pageCount = chartsToExport.length;

        function getTableRows(chartInfo, chart) {
          var labels = chart.data.labels || [];
          var datasets = chart.data.datasets || [];
          var firstValues = datasets[0] ? datasets[0].data : [];
          var total = firstValues.reduce(function(sum, value) { return sum + Number(value || 0); }, 0);

          return labels.map(function(label, index) {
            var value = Number(firstValues[index] || 0);
            if (chartInfo.id === 'chartTipos') {
              return [String(label), fmtNum(value) + ' m³', (total ? fmtNum(value / total * 100) : '0,00') + '%'];
            }
            if (chartInfo.id === 'chartMensual' || chartInfo.id === 'chartClientes') {
              return [String(label), fmtNum(value) + ' m³'];
            }
            if (chartInfo.id === 'chartFacturacion') {
              return [String(label), fmtMoney(value)];
            }
            if (chartInfo.id === 'chartAdicionales') {
              return [String(label), fmtMoney(value)];
            }
            if (chartInfo.id === 'chartClasificacion') {
              return [String(label), (total ? fmtNum(value / total * 100) : '0,00') + '%'];
            }
            return [
              String(label),
              fmtMoney(value),
              (total ? fmtNum(value / total * 100) : '0,00') + '%'
            ];
          });
        }

        function drawPdfDataTable(columns, rows) {
          var tableY = 53;
          var headerTop = tableY + 3;
          var rowTop = headerTop + 8;
          var maxBottom = pageHeight - 16;
          var columnWidths = columns.map(function(column) { return tableWidth * column.ratio; });

          pdf.setFont('helvetica', 'bold');
          pdf.setFontSize(10);
          pdf.setTextColor(30, 41, 59);
          pdf.text('Valores del gráfico', tableX, tableY);

          pdf.setFillColor(241, 245, 249);
          pdf.rect(tableX, headerTop, tableWidth, 7, 'F');
          pdf.setFontSize(8.5);
          var columnX = tableX;
          columns.forEach(function(column, index) {
            pdf.text(column.label, columnX + 1.5, headerTop + 4.8);
            columnX += columnWidths[index];
          });

          pdf.setFont('helvetica', 'normal');
          pdf.setFontSize(8);
          rows.forEach(function(row, rowIndex) {
            var cellLines = row.map(function(value, columnIndex) {
              return pdf.splitTextToSize(String(value), columnWidths[columnIndex] - 3);
            });
            var lineCount = cellLines.reduce(function(max, lines) { return Math.max(max, lines.length); }, 1);
            var rowHeight = Math.max(6, lineCount * 3.6 + 2);
            if (rowTop + rowHeight > maxBottom) {
              throw new Error('Los valores del gráfico exceden el espacio disponible en la página.');
            }

            if (rowIndex % 2 === 0) {
              pdf.setFillColor(248, 250, 252);
              pdf.rect(tableX, rowTop, tableWidth, rowHeight, 'F');
            }
            pdf.setDrawColor(226, 232, 240);
            pdf.line(tableX, rowTop + rowHeight, tableX + tableWidth, rowTop + rowHeight);

            columnX = tableX;
            cellLines.forEach(function(lines, columnIndex) {
              var textY = rowTop + (rowHeight - (lines.length - 1) * 3.6) / 2 + 2;
              var isNumericColumn = columnIndex > 0;
              pdf.text(lines, isNumericColumn ? columnX + columnWidths[columnIndex] - 1.5 : columnX + 1.5, textY, {
                align: isNumericColumn ? 'right' : 'left'
              });
              columnX += columnWidths[columnIndex];
            });
            rowTop += rowHeight;
          });
        }

        chartsToExport.forEach(function(chartInfo, index) {
          if (index > 0) {
            pdf.addPage();
          }

          var canvas = document.getElementById(chartInfo.id);
          if (!canvas) {
            throw new Error('No se encontró el gráfico "' + chartInfo.title + '".');
          }
          if (!canvas.width || !canvas.height) {
            throw new Error('El gráfico "' + chartInfo.title + '" aún no está listo para exportarse.');
          }

          pdf.addImage(logoData, 'JPEG', pageMargin, 7, 30, 18);
          pdf.setFont('helvetica', 'bold');
          pdf.setFontSize(15);
          pdf.setTextColor(30, 41, 59);
          pdf.text('Dashboard de Concreto', 50, 14);
          pdf.setFont('helvetica', 'normal');
          pdf.setFontSize(9);
          pdf.text('Semestre II - Mayo a noviembre de 2026', 50, 21);
          pdf.setDrawColor(226, 232, 240);
          pdf.line(pageMargin, 30, pageWidth - pageMargin, 30);

          pdf.setFont('helvetica', 'bold');
          pdf.setFontSize(13);
          pdf.setTextColor(30, 41, 59);
          pdf.text(chartInfo.title, pageMargin, 38);
          pdf.setFont('helvetica', 'normal');
          pdf.setFontSize(10);
          pdf.setTextColor(71, 85, 105);
          pdf.text(chartInfo.subtitle, pageMargin, 44);

          var scale = Math.min(chartAreaWidth / canvas.width, maxImageHeight / canvas.height);
          var imageWidth = canvas.width * scale;
          var imageHeight = canvas.height * scale;
          var imageX = pageMargin + (chartAreaWidth - imageWidth) / 2;
          var imageY = imageTop + (maxImageHeight - imageHeight) / 2;
          pdf.addImage(canvas.toDataURL('image/png'), 'PNG', imageX, imageY, imageWidth, imageHeight);
          var chart = Chart.getChart(canvas);
          if (!chart) {
            throw new Error('No se pudieron leer los datos de "' + chartInfo.title + '".');
          }
          drawPdfDataTable(tableColumns[chartInfo.id], getTableRows(chartInfo, chart));
          pdf.setFontSize(8);
          pdf.text('Página ' + (index + 1) + ' de ' + pageCount, pageWidth - pageMargin, pageHeight - 8, { align: 'right' });
        });

        pdf.save('dashboard-concreto-semestre-II-2026.pdf');
        pdfStatus.textContent = 'PDF descargado.';
      } catch (error) {
        console.error('No se pudo generar el PDF del dashboard.', error);
        pdfStatus.textContent = 'No se pudo generar el PDF. Inténtalo de nuevo.';
      } finally {
        pdfButton.disabled = false;
      }
    });
  }



})();

</script>

</body>

</html>
