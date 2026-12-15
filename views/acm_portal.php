<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/conexion.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$conciliacionBancosUrl = $esAdministrador ? 'conciliacion_bancos.php' : '../views_usuario/conciliacion_bancos.php';
$conciliacionBancosJunioUrl = $esAdministrador ? 'conciliacion_bancos_junio.php' : '../views_usuario/conciliacion_bancos_junio.php';
$conciliacionBancosJulioUrl = $esAdministrador ? 'conciliacion_bancos_julio.php' : '../views_usuario/conciliacion_bancos_julio.php';
$conciliacionBancosAgostoUrl = $esAdministrador ? 'conciliacion_bancos_agosto.php' : '../views_usuario/conciliacion_bancos_agosto.php';
$conciliacionBancosSeptiembreUrl = $esAdministrador ? 'conciliacion_bancos_septiembre.php' : '../views_usuario/conciliacion_bancos_septiembre.php';
$conciliacionBancosOctubreUrl = $esAdministrador ? 'conciliacion_bancos_octubre.php' : '../views_usuario/conciliacion_bancos_octubre.php';
$conciliacionBancosNoviembreUrl = $esAdministrador ? 'conciliacion_bancos_noviembre.php' : '../views_usuario/conciliacion_bancos_noviembre.php';
$conciliacionIngresosSemestreIIUrl = $esAdministrador ? 'conciliacion_ingresos_semestre_ii.php' : '../views_usuario/conciliacion_ingresos_semestre_ii.php';
$ingresosBancariosCategoriasUrl = $esAdministrador ? 'ingresos_bancarios_categorias.php' : '../views_usuario/ingresos_bancarios_categorias.php';
$ingresosSemestreI2027Url = $esAdministrador ? 'ingresos_semestre_i_2027.php' : '../views_usuario/ingresos_semestre_i_2027.php';
$reporteGlobalUrl = $esAdministrador ? 'reporte_global.php' : '../views_usuario/reporte_global.php';

$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/acm_portal.php');
    exit;
}

$conn = (new cone())->connect();

$concretoStats = array('total' => 0, 'volumen' => 0.0, 'facturado' => 0.0);
$agregadosStats = array('total' => 0, 'volumen' => 0.0, 'facturado' => 0.0, 'saldo' => 0.0);
$ultimasImportaciones = array('concreto' => null, 'agregados' => null);

if ($conn) {
    // Stats concreto
    $qConc = @pg_query($conn, "
        SELECT
            COUNT(*) as total,
            COALESCE(SUM(m.cantidad) FILTER (WHERE upper(trim(m.concepto)) = 'CONCRETO'), 0) as volumen,
            COALESCE(SUM(m.monto_despacho), 0) as facturado
        FROM concreto_movimiento m
        INNER JOIN (
            SELECT MAX(id) AS id
            FROM concreto_importacion
            WHERE archivo_precios IS NULL
        ) i ON i.id = m.importacion_id
        WHERE m.fecha >= DATE '2026-11-11'
    ");
    if ($qConc && ($row = pg_fetch_assoc($qConc))) {
        $concretoStats['total'] = (int) $row['total'];
        $concretoStats['volumen'] = (float) $row['volumen'];
        $concretoStats['facturado'] = (float) $row['facturado'];
    }

    $qImpConc = @pg_query($conn, 'SELECT fecha_carga, archivo_movimientos FROM concreto_importacion WHERE archivo_precios IS NULL ORDER BY id DESC LIMIT 1');
    if ($qImpConc && ($row = pg_fetch_assoc($qImpConc))) {
        $ultimasImportaciones['concreto'] = $row;
    }

    // Stats agregados
    $qAgr = @pg_query($conn, '
        SELECT
            COUNT(*) as total,
            COALESCE(SUM(cantidad), 0) as volumen,
            COALESCE(SUM(monto_despacho), 0) as facturado,
            COALESCE(SUM(por_cancelar), 0) as saldo
        FROM agregados_movimiento
        WHERE upper(concat_ws(\' \', boleta, cliente, concepto, material, placas, tipo, banco, referencia, divisa, obra, observacion))
    ');
    if ($qAgr && ($row = pg_fetch_assoc($qAgr))) {
        $agregadosStats['total'] = (int) $row['total'];
        $agregadosStats['volumen'] = (float) $row['volumen'];
        $agregadosStats['facturado'] = (float) $row['facturado'];
        $agregadosStats['saldo'] = (float) $row['saldo'];
    }

    $qImpAgr = @pg_query(
        $conn,
        "SELECT fecha_carga, COALESCE(NULLIF(archivo_movimientos, ''), archivo_apu, 'Sin archivos') AS archivo_movimientos
         FROM agregados_importacion ORDER BY id DESC LIMIT 1"
    );
    if ($qImpAgr && ($row = pg_fetch_assoc($qImpAgr))) {
        $ultimasImportaciones['agregados'] = $row;
    }
}

function acm_esc($str) {
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}
function acm_dinero($val) {
    return '$ ' . number_format((float) $val, 2, ',', '.');
}
function acm_m3($val) {
    return number_format((float) $val, 2, ',', '.') . ' m³';
}
function acm_num($val) {
    return number_format((int) $val, 0, '', '.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Portal Empresarial ACM | Asfaltos-Concretos Manto 2016, C.A.</title>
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
    body {
      background-color: var(--acm-bg);
      font-family: inherit;
    }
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

    /* Hero section */
    .acm-portal-hero {
      background: linear-gradient(135deg, #783e46 0%, #4a2228 100%);
      color: #fff;
      border-radius: 12px;
      padding: 36px 32px;
      margin-bottom: 32px;
      box-shadow: 0 10px 25px rgba(120, 62, 70, 0.18);
      position: relative;
      overflow: hidden;
    }
    .acm-portal-hero::after {
      content: "";
      position: absolute;
      top: -40px;
      right: -40px;
      width: 240px;
      height: 240px;
      background: rgba(255, 255, 255, 0.05);
      border-radius: 50%;
      pointer-events: none;
    }
    .acm-portal-hero h1 {
      color: #fff;
      font-size: 28px;
      font-weight: 800;
      margin-bottom: 8px;
    }
    .acm-portal-hero p.subtitle {
      font-size: 15px;
      opacity: 0.92;
      max-width: 820px;
      margin-bottom: 0;
      line-height: 1.5;
    }
    .acm-badge-corp {
      display: inline-block;
      background: rgba(255, 255, 255, 0.18);
      border: 1px solid rgba(255, 255, 255, 0.3);
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.5px;
      text-transform: uppercase;
      margin-bottom: 12px;
    }

    /* Module cards */
    .acm-modules-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
      gap: 24px;
      margin-bottom: 32px;
    }
    .acm-module-card {
      background: #fff;
      border-radius: 12px;
      border: 1px solid var(--acm-card-border);
      box-shadow: 0 4px 16px rgba(0,0,0,0.05);
      display: flex;
      flex-direction: column;
      overflow: hidden;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .acm-module-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 12px 28px rgba(0,0,0,0.09);
    }
    .acm-module-card--concreto {
      border-top: 5px solid #783e46;
    }
    .acm-module-card--agregados {
      border-top: 5px solid #d97706;
    }
    .acm-module-card--asfalto {
      border-top: 5px solid #36566f;
    }

    .acm-card-header {
      padding: 24px 24px 16px;
      display: flex;
      align-items: flex-start;
      gap: 16px;
    }
    .acm-icon-box {
      width: 52px;
      height: 52px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      flex-shrink: 0;
    }
    .acm-module-card--concreto .acm-icon-box {
      background: #fbf1f2;
      color: #783e46;
    }
    .acm-module-card--agregados .acm-icon-box {
      background: #fef3c7;
      color: #b45309;
    }
    .acm-module-card--asfalto .acm-icon-box {
      background: #e8f0f5;
      color: #36566f;
    }
    .acm-card-header h2 {
      font-size: 20px;
      font-weight: 700;
      color: #1e293b;
      margin-bottom: 4px;
    }
    .acm-card-header p {
      font-size: 13px;
      color: #64748b;
      margin-bottom: 0;
      line-height: 1.4;
    }

    .acm-kpi-strip {
      padding: 12px 24px;
      background: #f8fafc;
      border-top: 1px solid #edf2f7;
      border-bottom: 1px solid #edf2f7;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
      text-align: center;
    }
    .acm-kpi-item .kpi-label {
      font-size: 10px;
      text-transform: uppercase;
      font-weight: 700;
      color: #64748b;
      margin-bottom: 2px;
      letter-spacing: 0.4px;
    }
    .acm-kpi-item .kpi-val {
      font-size: 15px;
      font-weight: 800;
      color: #1e293b;
    }

    .acm-card-body {
      padding: 20px 24px;
      flex: 1;
    }
    .acm-card-body h4 {
      font-size: 12px;
      text-transform: uppercase;
      font-weight: 700;
      color: #475569;
      margin-bottom: 12px;
      letter-spacing: 0.5px;
    }
    .acm-feature-list {
      list-style: none;
      padding: 0;
      margin: 0;
    }
    .acm-feature-list li {
      font-size: 13px;
      color: #334155;
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .acm-feature-list li i {
      color: #10b981;
      font-size: 13px;
    }

    .acm-card-footer {
      padding: 16px 24px 24px;
    }
    .btn-acm-action {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      width: 100%;
      padding: 12px;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 700;
      transition: all 0.2s;
      text-decoration: none;
    }
    .btn-acm-action--concreto {
      background: #783e46;
      color: #fff !important;
    }
    .btn-acm-action--concreto:hover {
      background: #5b2d34;
      color: #fff !important;
    }
    .btn-acm-action--agregados {
      background: #d97706;
      color: #fff !important;
    }
    .btn-acm-action--agregados:hover {
      background: #b45309;
      color: #fff !important;
    }
    .btn-acm-action--asfalto {
      background: #36566f;
      color: #fff !important;
    }
    .btn-acm-action--asfalto:hover {
      background: #243746;
      color: #fff !important;
    }

    /* Return banner */
    .return-banner {
      background: #fff;
      border-radius: 10px;
      border: 1px solid #e2e8f0;
      padding: 20px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
      flex-wrap: wrap;
    }
    .return-banner-info {
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .return-banner-info img {
      width: 48px;
      height: 48px;
      object-fit: contain;
    }
    .return-banner-info h3 {
      font-size: 16px;
      font-weight: 700;
      color: #1e293b;
      margin-bottom: 2px;
    }
    .return-banner-info p {
      font-size: 13px;
      color: #64748b;
      margin-bottom: 0;
    }
  </style>
</head>
<body>

<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="acm_portal.php">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span>
        <strong>Espacio Empresarial ACM</strong>
        <small>Asfaltos-Concretos Manto 2016, C.A. &middot; RIF: J-501465304</small>
      </span>
    </a>
    <nav aria-label="Navegación del Espacio ACM">
      <a class="portal-nav-link active" href="acm_portal.php"><i class="fas fa-th-large"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo acm_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt"></i> Dashboards por semestre</a>
      <a class="portal-nav-link" href="<?php echo acm_esc($ingresosSemestreI2027Url); ?>"><i class="fas fa-hand-holding-usd"></i> Ingresos</a>
      <a class="portal-nav-link" href="<?php echo acm_esc($reporteGlobalUrl); ?>"><i class="fas fa-globe"></i> Reporte global</a>
      <a class="portal-nav-link" href="acm_dashboard.php"><i class="fas fa-chart-pie"></i> Dashboard</a>
      <a class="portal-nav-link" href="agregados_dashboard.php"><i class="fas fa-chart-bar"></i> Dashboard Agregados</a>
      <a class="portal-nav-link" href="asfalto_dashboard.php"><i class="fas fa-road"></i> Dashboard Asfalto</a>
      <a class="portal-nav-link" href="gastos_dashboard.php"><i class="fas fa-money-bill-wave"></i> Gastos y nómina</a>
      <a class="portal-nav-link" href="cuentas_cobrar.php"><i class="fas fa-hand-holding-usd"></i> Cuentas por cobrar</a>
      <a class="portal-nav-link" href="comparacion_semestres.php"><i class="fas fa-code-branch"></i> Comparar semestres</a>
      <a class="portal-nav-link" href="concreto_movimientos.php"><i class="fas fa-truck-monster"></i> Concreto ACM</a>
      <a class="portal-nav-link" href="concreto_estructuras_costo.php"><i class="fas fa-calculator"></i> Estructuras de costo</a>
      <a class="portal-nav-link" href="agregados_informes.php"><i class="fas fa-layer-group"></i> Agregados ACM</a>
      <a class="btn-return-group4" href="<?php echo acm_esc($inicioUrl); ?>"><i class="fas fa-arrow-left"></i> Volver a Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo acm_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </nav>
  </div>
</header>

<main class="container concrete-page">
  <!-- Hero banner -->
  <section class="acm-portal-hero">
    <span class="acm-badge-corp"><i class="fas fa-shield-alt mr-1"></i> Unidad Operativa Independiente &middot; RIF J-501465304</span>
    <h1>Asfaltos-Concretos Manto 2016, C.A.</h1>
    <p class="subtitle">
      Bienvenido al entorno de operaciones de ACM. Desde este espacio puedes consultar los movimientos de concreto desde el 11/11/2026 y acceder a los módulos de agregados, asfalto y administración.
    </p>
  </section>

  <!-- Acceso rápido al Dashboard -->
  <section style="margin-bottom:28px;">
    <a href="<?php echo acm_esc($semestresUrl); ?>" style="display:flex;align-items:center;gap:20px;padding:20px 28px;background:linear-gradient(135deg,#1e293b,#334155);color:#fff;border-radius:12px;text-decoration:none;box-shadow:0 4px 16px rgba(0,0,0,.12);transition:transform .2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
      <div style="width:52px;height:52px;border-radius:10px;background:rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;">
        <i class="fas fa-chart-pie"></i>
      </div>
      <div style="flex:1;">
        <h3 style="color:#fff;margin:0 0 4px;font-size:18px;font-weight:700;">Dashboards organizados por semestre</h3>
        <p style="margin:0;font-size:13px;opacity:.85;">Selecciona un período y accede a concreto, agregados, asfalto, gastos y nómina desde un mismo lugar.</p>
      </div>
      <i class="fas fa-arrow-right" style="font-size:20px;opacity:.7;"></i>
    </a>
  </section>

  <section style="margin-bottom:28px;">
    <a href="<?php echo acm_esc($reporteGlobalUrl); ?>" style="display:flex;align-items:center;gap:20px;padding:20px 28px;background:#fff;color:#1e293b;border:1px solid #dbe3ea;border-radius:12px;text-decoration:none;box-shadow:0 4px 16px rgba(0,0,0,.06);">
      <div style="width:52px;height:52px;border-radius:10px;background:#e8f0f5;color:#36566f;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;">
        <i class="fas fa-globe"></i>
      </div>
      <div style="flex:1;">
        <h3 style="margin:0 0 4px;font-size:18px;font-weight:700;">Reporte global de operaciones</h3>
        <p style="margin:0;font-size:13px;color:#64748b;">Consulta en una sola vista la cantidad, lo facturado y lo abonado de Asfalto, Concreto y Agregados hasta la fecha actual.</p>
      </div>
      <i class="fas fa-arrow-right" style="font-size:20px;color:#36566f;"></i>
    </a>
  </section>

  <!-- Módulos principales -->
  <div class="acm-modules-grid">
    <!-- Módulo Concreto -->
    <article class="acm-module-card acm-module-card--concreto">
      <div class="acm-card-header">
        <div class="acm-icon-box">
          <i class="fas fa-truck-monster"></i>
        </div>
        <div>
          <h2>Concreto Premezclado ACM</h2>
          <p>Despachos, abonos y movimientos de planta consultables desde el 11/11/2026.</p>
        </div>
      </div>

      <div class="acm-kpi-strip">
        <div class="acm-kpi-item">
          <div class="kpi-label">Movimientos</div>
          <div class="kpi-val"><?php echo acm_num($concretoStats['total']); ?></div>
        </div>
        <div class="acm-kpi-item">
          <div class="kpi-label">Volumen de concreto</div>
          <div class="kpi-val"><?php echo acm_m3($concretoStats['volumen']); ?></div>
        </div>
        <div class="acm-kpi-item">
          <div class="kpi-label">Facturado ($)</div>
          <div class="kpi-val"><?php echo acm_dinero($concretoStats['facturado']); ?></div>
        </div>
      </div>

      <div class="acm-card-body">
        <h4>Funcionalidades del módulo</h4>
        <ul class="acm-feature-list">
          <li><i class="fas fa-check-circle"></i> Importación de movimientos desde la hoja MACRO de Excel.</li>
          <li><i class="fas fa-check-circle"></i> Filtros por fecha, concepto, tipo de concreto y búsqueda de texto.</li>
          <li><i class="fas fa-check-circle"></i> Abonos en dólares y bolívares mostrados por separado.</li>
          <li><i class="fas fa-clock"></i> Comparación con listas de precios: pendiente para una fase posterior.</li>
        </ul>
      </div>

      <div class="acm-card-footer">
        <a class="btn-acm-action btn-acm-action--concreto" href="concreto_movimientos.php">
          Entrar a Concreto ACM <i class="fas fa-arrow-right"></i>
        </a>
        <a class="btn-acm-action btn-acm-action--concreto" href="concreto_estructuras_costo.php">
          Estructuras de costo <i class="fas fa-arrow-right"></i>
        </a>
      </div>
    </article>

    <!-- Módulo Agregados -->
    <article class="acm-module-card acm-module-card--agregados">
      <div class="acm-card-header">
        <div class="acm-icon-box">
          <i class="fas fa-layer-group"></i>
        </div>
        <div>
          <h2>Agregados de Cantera ACM</h2>
          <p>Despachos de mina, análisis de costos unitarios APU y rentabilidad comercial.</p>
        </div>
      </div>

      <div class="acm-kpi-strip">
        <div class="acm-kpi-item">
          <div class="kpi-label">Despachos</div>
          <div class="kpi-val"><?php echo acm_num($agregadosStats['total']); ?></div>
        </div>
        <div class="acm-kpi-item">
          <div class="kpi-label">Volumen Total</div>
          <div class="kpi-val"><?php echo acm_m3($agregadosStats['volumen']); ?></div>
        </div>
        <div class="acm-kpi-item">
          <div class="kpi-label">Facturado ($)</div>
          <div class="kpi-val"><?php echo acm_dinero($agregadosStats['facturado']); ?></div>
        </div>
      </div>

      <div class="acm-card-body">
        <h4>Funcionalidades del módulo</h4>
        <ul class="acm-feature-list">
          <li><i class="fas fa-check-circle"></i> Boletas de cantera: Arena Lavada, Piedra Picada, Polvillo y Arrocillo.</li>
          <li><i class="fas fa-check-circle"></i> Estructura de Análisis de Precios Unitarios (APU) por material y m³.</li>
          <li><i class="fas fa-check-circle"></i> Análisis comparativo de costos vs facturación y rentabilidad bruta.</li>
          <li><i class="fas fa-check-circle"></i> Balance de cuentas por cliente y control de abonos recibidos.</li>
        </ul>
      </div>

      <div class="acm-card-footer">
        <a class="btn-acm-action btn-acm-action--agregados" href="agregados_informes.php">
          Entrar a Agregados ACM <i class="fas fa-arrow-right"></i>
        </a>
        <a class="btn-acm-action btn-acm-action--agregados" href="agregados_estructuras_particulares.php">
          Estructura de costos de agregados <i class="fas fa-arrow-right"></i>
        </a>
      </div>
    </article>

    <article class="acm-module-card acm-module-card--asfalto">
      <div class="acm-card-header">
        <div class="acm-icon-box">
          <i class="fas fa-road" aria-hidden="true"></i>
        </div>
        <div>
          <h2>Mezcla Asfáltica ACM</h2>
          <p>Despachos, composición de mezclas, empresas y facturación del semestre.</p>
        </div>
      </div>

      <div class="acm-card-body">
        <h4>Dashboard semestral</h4>
        <ul class="acm-feature-list">
          <li><i class="fas fa-check-circle" aria-hidden="true"></i> Volumen mensual y tipos de mezcla asfáltica.</li>
          <li><i class="fas fa-check-circle" aria-hidden="true"></i> Ranking de empresas por toneladas despachadas.</li>
          <li><i class="fas fa-check-circle" aria-hidden="true"></i> Evolución de facturación y tablas de respaldo.</li>
        </ul>
      </div>

      <div class="acm-card-footer">
        <a class="btn-acm-action btn-acm-action--asfalto" href="asfalto_dashboard.php">
          Abrir Dashboard de Asfalto <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
    </article>

    <article class="acm-module-card acm-module-card--asfalto">
      <div class="acm-card-header">
        <div class="acm-icon-box">
          <i class="fas fa-money-bill-wave" aria-hidden="true"></i>
        </div>
        <div>
          <h2>Gastos y nómina</h2>
          <p>Resumen administrativo de gastos, movimientos semanales y nómina agrupada del Semestre II 2026.</p>
        </div>
      </div>

      <div class="acm-card-body">
        <h4>Información financiera agrupada</h4>
        <ul class="acm-feature-list">
          <li><i class="fas fa-check-circle" aria-hidden="true"></i> Evolución semanal y principales categorías del informe de gastos.</li>
          <li><i class="fas fa-check-circle" aria-hidden="true"></i> Totales de nómina por concepto, sin mostrar datos individuales.</li>
          <li><i class="fas fa-exclamation-circle" aria-hidden="true"></i> Gastos y nómina se presentan por separado para evitar duplicidades.</li>
        </ul>
      </div>

      <div class="acm-card-footer">
        <a class="btn-acm-action btn-acm-action--asfalto" href="gastos_dashboard.php">
          Abrir Gastos y Nómina <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
    </article>

    <article class="acm-module-card acm-module-card--asfalto">
      <div class="acm-card-header">
        <div class="acm-icon-box">
          <i class="fas fa-hand-holding-usd" aria-hidden="true"></i>
        </div>
        <div>
          <h2>Cuentas por cobrar</h2>
          <p>Saldos pendientes por cliente, área y semestre.</p>
        </div>
      </div>

      <div class="acm-card-body">
        <h4>Seguimiento de saldos</h4>
        <ul class="acm-feature-list">
          <li><i class="fas fa-check-circle" aria-hidden="true"></i> Consulta separada para asfalto, concreto y agregados.</li>
          <li><i class="fas fa-check-circle" aria-hidden="true"></i> Filtros por semestre, área y cliente.</li>
          <li><i class="fas fa-info-circle" aria-hidden="true"></i> Importes respaldados por los documentos de deuda.</li>
        </ul>
      </div>

      <div class="acm-card-footer">
        <a class="btn-acm-action btn-acm-action--asfalto" href="cuentas_cobrar.php">
          Abrir Cuentas por cobrar <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
    </article>

    <article class="acm-module-card acm-module-card--asfalto">
      <div class="acm-card-header">
        <div class="acm-icon-box">
          <i class="fas fa-balance-scale" aria-hidden="true"></i>
        </div>
        <div>
          <h2>Conciliación bancaria</h2>
          <p>Revisa si los ingresos registrados coinciden con los créditos de los estados de cuenta.</p>
        </div>
      </div>

      <div class="acm-card-body">
        <h4>Ingresos bancarios 2026</h4>
        <ul class="acm-feature-list">
          <li><i class="fas fa-check-circle" aria-hidden="true"></i> Comparación por banco, fecha y monto.</li>
          <li><i class="fas fa-check-circle" aria-hidden="true"></i> Movimientos agrupados y pendientes por identificar.</li>
          <li><i class="fas fa-info-circle" aria-hidden="true"></i> Incluye los estados bancarios disponibles y las cuentas 100% Banco.</li>
        </ul>
      </div>

      <div class="acm-card-footer">
        <a class="btn-acm-action btn-acm-action--asfalto" href="<?php echo acm_esc($conciliacionBancosUrl); ?>">
          Conciliación de mayo <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
        <a class="btn-acm-action btn-acm-action--asfalto" href="<?php echo acm_esc($conciliacionBancosJunioUrl); ?>">
          Conciliación de junio <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
        <a class="btn-acm-action btn-acm-action--asfalto" href="<?php echo acm_esc($conciliacionBancosJulioUrl); ?>">
          Conciliación de julio <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
        <a class="btn-acm-action btn-acm-action--asfalto" href="<?php echo acm_esc($conciliacionBancosAgostoUrl); ?>">
          Conciliación de agosto <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
        <a class="btn-acm-action btn-acm-action--asfalto" href="<?php echo acm_esc($conciliacionBancosSeptiembreUrl); ?>">
          Conciliación de septiembre <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
        <a class="btn-acm-action btn-acm-action--asfalto" href="<?php echo acm_esc($conciliacionBancosOctubreUrl); ?>">
          Conciliación de octubre <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
        <a class="btn-acm-action btn-acm-action--asfalto" href="<?php echo acm_esc($conciliacionBancosNoviembreUrl); ?>">
          Conciliación de noviembre <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
        <a class="btn-acm-action btn-acm-action--asfalto" href="<?php echo acm_esc($conciliacionIngresosSemestreIIUrl); ?>">
          Cruce de ingresos mayo–noviembre <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
        <a class="btn-acm-action btn-acm-action--asfalto" href="<?php echo acm_esc($ingresosBancariosCategoriasUrl); ?>">
          Ingresos bancarios por categoría <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
    </article>
  </div>

  <!-- Banner de retorno a Grupo 4 -->
  <section class="return-banner">
    <div class="return-banner-info">
      <img src="../images/logopal.png" alt="Ingeniería Grupo 4">
      <div>
        <h3>Ingeniería Grupo 4 &middot; Sistema Principal</h3>
        <p>Regresa al panel principal para gestionar obras civiles, proyectos, compras, gastos y maquinarias.</p>
      </div>
    </div>
    <div>
      <a class="btn-return-group4" href="<?php echo acm_esc($inicioUrl); ?>">
        <i class="fas fa-arrow-left"></i> Volver a Ingeniería Grupo 4
      </a>
    </div>
  </section>
</main>

<footer class="concrete-footer">
  <div class="container">
    <p class="mb-0">
      &copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> (RIF J-501465304) &middot; Plataforma Empresarial Integrada con <strong>Ingeniería Grupo 4</strong>.
    </p>
  </div>
</footer>

<script src="../plugins/jQuery/jquery.min.js"></script>
<script src="../plugins/bootstrap/bootstrap.min.js"></script>
</body>
</html>
