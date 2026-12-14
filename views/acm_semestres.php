<?php
require_once __DIR__ . '/../bd/sesion.php';

$sesion = new sesion();
$sesion->sesion();

$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/acm_semestres.php');
    exit;
}

$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$concretoMovimientosUrl = $esAdministrador ? 'concreto_movimientos.php' : '../views_usuario/concreto_movimientos.php';
$concretoEstructurasCostoUrl = $esAdministrador ? 'concreto_estructuras_costo.php' : '../views_usuario/concreto_estructuras_costo.php';
$agregadosMovimientosUrl = $esAdministrador ? 'agregados_movimientos.php' : '../views_usuario/agregados_movimientos.php';
$agregadosEstructurasParticularesUrl = $esAdministrador
    ? 'agregados_estructuras_particulares.php'
    : '../views_usuario/agregados_estructuras_particulares.php';
$concretoUrl = $esAdministrador ? 'acm_dashboard.php' : '../views_usuario/acm_dashboard.php';
$agregadosUrl = $esAdministrador ? 'agregados_dashboard.php' : '../views_usuario/agregados_dashboard.php';
$asfaltoUrl = $esAdministrador ? 'asfalto_dashboard.php' : '../views_usuario/asfalto_dashboard.php';
$asfaltoSemestreI2027Url = $esAdministrador
    ? 'asfalto_semestre_i_2027.php'
    : '../views_usuario/asfalto_semestre_i_2027.php';
$asfaltoRelacionSemestreIIUrl = $esAdministrador
    ? 'asfalto_relacion_semestre_ii.php'
    : '../views_usuario/asfalto_relacion_semestre_ii.php';
$gastosUrl = $esAdministrador ? 'gastos_dashboard.php' : '../views_usuario/gastos_dashboard.php';
$cuentasCobrarUrl = $esAdministrador ? 'cuentas_cobrar.php' : '../views_usuario/cuentas_cobrar.php';
$conciliacionBancosUrl = $esAdministrador ? 'conciliacion_bancos.php' : '../views_usuario/conciliacion_bancos.php';
$conciliacionBancosJunioUrl = $esAdministrador ? 'conciliacion_bancos_junio.php' : '../views_usuario/conciliacion_bancos_junio.php';
$conciliacionBancosJulioUrl = $esAdministrador ? 'conciliacion_bancos_julio.php' : '../views_usuario/conciliacion_bancos_julio.php';
$conciliacionBancosAgostoUrl = $esAdministrador ? 'conciliacion_bancos_agosto.php' : '../views_usuario/conciliacion_bancos_agosto.php';
$conciliacionBancosSeptiembreUrl = $esAdministrador ? 'conciliacion_bancos_septiembre.php' : '../views_usuario/conciliacion_bancos_septiembre.php';
$conciliacionBancosOctubreUrl = $esAdministrador ? 'conciliacion_bancos_octubre.php' : '../views_usuario/conciliacion_bancos_octubre.php';
$conciliacionBancosNoviembreUrl = $esAdministrador ? 'conciliacion_bancos_noviembre.php' : '../views_usuario/conciliacion_bancos_noviembre.php';
$conciliacionIngresosSemestreIIUrl = $esAdministrador ? 'conciliacion_ingresos_semestre_ii.php' : '../views_usuario/conciliacion_ingresos_semestre_ii.php';
$ingresosBancariosCategoriasUrl = $esAdministrador ? 'ingresos_bancarios_categorias.php' : '../views_usuario/ingresos_bancarios_categorias.php';
$saldosSemestreI2027Url = $esAdministrador ? 'saldos_semestre_i_2027.php' : '../views_usuario/saldos_semestre_i_2027.php';
$ingresosSemestreI2027Url = $esAdministrador ? 'ingresos_semestre_i_2027.php' : '../views_usuario/ingresos_semestre_i_2027.php';
$comparacionUrl = $esAdministrador ? 'comparacion_semestres.php' : '../views_usuario/comparacion_semestres.php';

function acm_semestres_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboards por semestre | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root { --period-primary:#36566f; --period-border:#e2e8f0; --period-bg:#f4f6f8; }
    body { background:var(--period-bg); }
    .period-page { padding-top:24px; padding-bottom:30px; }
    .period-hero { margin-bottom:22px; padding:30px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#36566f,#243746); box-shadow:0 10px 25px rgba(36,55,70,.18); }
    .period-hero h1 { margin:5px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .period-hero p { max-width:950px; margin:0; opacity:.94; }
    .period-badge { display:inline-block; padding:4px 12px; border:1px solid rgba(255,255,255,.35); border-radius:20px; background:rgba(255,255,255,.16); font-size:11px; font-weight:700; letter-spacing:.5px; text-transform:uppercase; }
    .period-nav { display:flex; flex-wrap:wrap; gap:7px; }
    .period-nav .portal-nav-link.active { background:var(--period-primary); }
    .period-tabs { display:flex; flex-wrap:wrap; gap:8px; margin:0 0 20px; padding-bottom:10px; border-bottom:1px solid var(--period-border); }
    .period-tab { padding:10px 16px; border:1px solid var(--period-border); border-radius:8px 8px 0 0; background:#fff; color:#475569; font-size:13px; font-weight:700; cursor:pointer; }
    .period-tab[aria-selected="true"] { border-color:var(--period-primary); background:var(--period-primary); color:#fff; }
    .period-tab:focus-visible { outline:3px solid #E69F00; outline-offset:2px; }
    .period-panel[hidden] { display:none !important; }
    .period-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; margin-bottom:22px; }
    .period-card,.period-comparison,.period-placeholder { min-width:0; padding:22px; border:1px solid var(--period-border); border-radius:12px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.05); }
    .period-card { display:flex; flex-direction:column; }
    .period-card-heading { display:flex; align-items:center; gap:13px; margin-bottom:12px; }
    .period-card-icon { display:flex; width:46px; height:46px; flex:none; align-items:center; justify-content:center; border-radius:11px; background:#e8f0f5; color:var(--period-primary); font-size:20px; }
    .period-card h2,.period-comparison h2 { margin:0; color:#1e293b; font-size:17px; font-weight:800; }
    .period-card p { margin:0 0 16px; color:#64748b; font-size:13px; }
    .period-card small { display:block; margin-top:auto; padding-top:12px; color:#64748b; font-size:11px; }
    .period-card-link { display:inline-flex; align-items:center; justify-content:space-between; gap:10px; margin-top:auto; padding:10px 14px; border-radius:7px; background:var(--period-primary); color:#fff; font-size:13px; font-weight:700; text-decoration:none; }
    .period-card-link:hover,.period-card-link:focus { background:#243746; color:#fff; text-decoration:none; }
    .period-note { margin:0 0 22px; padding:13px 15px; border-left:4px solid #E69F00; border-radius:6px; background:#fff8e6; color:#5f4b1b; font-size:13px; }
    .period-comparison { display:flex; align-items:center; justify-content:space-between; gap:20px; }
    .period-comparison p { margin:5px 0 0; color:#64748b; font-size:12px; }
    .period-comparison a { flex:none; }
    .period-placeholder { padding:34px 24px; text-align:center; }
    .period-placeholder i { margin-bottom:12px; color:var(--period-primary); font-size:28px; }
    .period-placeholder h2 { margin:0 0 8px; color:#1e293b; font-size:20px; font-weight:800; }
    .period-placeholder p { max-width:650px; margin:0 auto; color:#64748b; font-size:13px; }
    .period-footer { padding:16px 0; color:#64748b; font-size:12px; }
    @media (max-width:767.98px) { .period-grid { grid-template-columns:1fr; } .period-comparison { align-items:flex-start; flex-direction:column; } }
    @media (max-width:575.98px) { .period-hero { padding:22px; } .period-hero h1 { font-size:22px; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo acm_semestres_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Espacio Empresarial ACM</strong><small>Dashboards organizados por semestre</small></span>
    </a>
    <nav class="period-nav" aria-label="Navegación del Espacio ACM">
      <a class="portal-nav-link" href="<?php echo acm_semestres_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a class="portal-nav-link active" href="acm_semestres.php" aria-current="page"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Períodos ACM</a>
      <a class="portal-nav-link" href="<?php echo acm_semestres_esc($comparacionUrl); ?>"><i class="fas fa-code-branch" aria-hidden="true"></i> Comparaciones</a>
      <a class="portal-nav-link" href="<?php echo acm_semestres_esc($ingresosSemestreI2027Url); ?>"><i class="fas fa-hand-holding-usd" aria-hidden="true"></i> Ingresos</a>
      <a class="btn-return-group4" href="<?php echo acm_semestres_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo acm_semestres_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page period-page">
  <section class="period-hero">
    <span class="period-badge"><i class="fas fa-layer-group" aria-hidden="true"></i> Análisis ACM por período</span>
    <h1>Dashboards por semestre</h1>
    <p>Selecciona un semestre para acceder a sus paneles de concreto, agregados, asfalto, gastos y nómina. Cada módulo conserva sus propios documentos y unidades.</p>
  </section>

  <div class="period-tabs" role="tablist" aria-label="Seleccionar semestre ACM">
    <button type="button" class="period-tab" id="semester-ii-tab" role="tab" aria-selected="true" aria-controls="semester-ii-panel" tabindex="0">Semestre II 2026</button>
    <button type="button" class="period-tab" id="semester-i-2027-tab" role="tab" aria-selected="false" aria-controls="semester-i-2027-panel" tabindex="-1">Semestre I 2027</button>
  </div>

  <section class="period-panel" id="semester-ii-panel" role="tabpanel" aria-labelledby="semester-ii-tab" tabindex="0">
    <div class="period-grid">
      <article class="period-card">
        <div class="period-card-heading"><span class="period-card-icon"><i class="fas fa-cube" aria-hidden="true"></i></span><h2>Concreto</h2></div>
        <p>Despachos, facturación, adicionales, evolución de ventas y principales indicadores del semestre.</p>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($concretoUrl); ?>">Abrir dashboard <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <small>11 de mayo al 10 de noviembre de 2026</small>
      </article>
      <article class="period-card">
        <div class="period-card-heading"><span class="period-card-icon"><i class="fas fa-layer-group" aria-hidden="true"></i></span><h2>Agregados</h2></div>
        <p>APU y materiales, volumen, ventas y despachos mensuales de cantera.</p>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($agregadosUrl); ?>">Abrir dashboard <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <small>Período según cortes del APU y macros fuente</small>
      </article>
      <article class="period-card">
        <div class="period-card-heading"><span class="period-card-icon"><i class="fas fa-road" aria-hidden="true"></i></span><h2>Asfalto</h2></div>
        <p>Toneladas despachadas, tipos de mezcla, empresas y facturación reportada.</p>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($asfaltoUrl); ?>">Abrir dashboard <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($asfaltoRelacionSemestreIIUrl); ?>">Abrir relación y generar PDF <i class="fas fa-file-pdf" aria-hidden="true"></i></a>
        <small>11 de mayo al 10 de noviembre de 2026</small>
      </article>
      <article class="period-card">
        <div class="period-card-heading"><span class="period-card-icon"><i class="fas fa-money-bill-wave" aria-hidden="true"></i></span><h2>Gastos y nómina</h2></div>
        <p>Gastos semanales, categorías principales y nómina agrupada por concepto y área.</p>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($gastosUrl); ?>">Abrir dashboard <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <small>11 de mayo al 10 de noviembre de 2026</small>
      </article>
      <article class="period-card">
        <div class="period-card-heading"><span class="period-card-icon"><i class="fas fa-hand-holding-usd" aria-hidden="true"></i></span><h2>Cuentas por cobrar</h2></div>
        <p>Saldos pendientes de asfalto, concreto y agregados, consultables por semestre, área y cliente.</p>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($cuentasCobrarUrl); ?>">Abrir cuentas <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <small>Semestre II 2026 · saldos de los documentos fuente</small>
      </article>
      <article class="period-card">
        <div class="period-card-heading"><span class="period-card-icon"><i class="fas fa-balance-scale" aria-hidden="true"></i></span><h2>Conciliación bancaria</h2></div>
        <p>Compara los ingresos registrados con los créditos de los estados bancarios.</p>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($conciliacionBancosUrl); ?>">Conciliación de mayo <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($conciliacionBancosJunioUrl); ?>">Conciliación de junio <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($conciliacionBancosJulioUrl); ?>">Conciliación de julio <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($conciliacionBancosAgostoUrl); ?>">Conciliación de agosto <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($conciliacionBancosSeptiembreUrl); ?>">Conciliación de septiembre <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($conciliacionBancosOctubreUrl); ?>">Conciliación de octubre <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($conciliacionBancosNoviembreUrl); ?>">Conciliación de noviembre <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($conciliacionIngresosSemestreIIUrl); ?>">Cruce de ingresos mayo–noviembre <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($ingresosBancariosCategoriasUrl); ?>">Ingresos bancarios por categoría <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <small>Mayo a noviembre 2026 · bancos y cuentas 100% Banco</small>
      </article>
    </div>

    <p class="period-note"><strong>Nota:</strong> los períodos exactos pueden diferir entre módulos según los cortes de sus documentos. Se mantienen identificados en cada dashboard para no presentar rangos distintos como si fueran idénticos.</p>
  </section>

  <section class="period-panel" id="semester-i-2027-panel" role="tabpanel" aria-labelledby="semester-i-2027-tab" tabindex="0" hidden>
    <div class="period-grid">
      <article class="period-card">
        <div class="period-card-heading"><span class="period-card-icon"><i class="fas fa-cube" aria-hidden="true"></i></span><h2>Concreto</h2></div>
        <p>Movimientos, despachos, volumen y abonos registrados en la hoja MACRO, con filtros por fecha, concepto y tipo.</p>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($concretoMovimientosUrl); ?>">Abrir movimientos de concreto <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($concretoEstructurasCostoUrl); ?>">Abrir estructuras de costo <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <small>Valores por período disponibles, incluida la hoja JV original del 03/10/2025 al 26/11/2025.</small>
      </article>
      <article class="period-card">
        <div class="period-card-heading"><span class="period-card-icon"><i class="fas fa-layer-group" aria-hidden="true"></i></span><h2>Agregados</h2></div>
        <p>Movimientos, despachos y volumen de la Macro, con filtros y consulta del APU por material.</p>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($agregadosMovimientosUrl); ?>">Abrir movimientos de agregados <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($agregadosEstructurasParticularesUrl); ?>">Abrir estructura de costos <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <small>Macro desde el 11/11/2026 · cruces excluidos y Guamasire separado.</small>
      </article>
      <article class="period-card">
        <div class="period-card-heading"><span class="period-card-icon"><i class="fas fa-road" aria-hidden="true"></i></span><h2>Asfalto</h2></div>
        <p>Despachos desde la Macro, organizados por empresa y tipo de mezcla, con monto calculado por tarifa.</p>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($asfaltoSemestreI2027Url); ?>">Abrir asfalto · Semestre I 2027 <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <small>Desde el 11/11/2026 · incluye solo filas marcadas APLICA.</small>
      </article>
      <article class="period-card">
        <div class="period-card-heading"><span class="period-card-icon"><i class="fas fa-university" aria-hidden="true"></i></span><h2>Saldos bancarios</h2></div>
        <p>Saldo inicial, ingresos, egresos y saldo final de cada cuenta organizado por semana.</p>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($saldosSemestreI2027Url); ?>">Abrir saldos bancarios <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <small>Semestre I 2027 · pestaña SALDOS DE CUENTA</small>
      </article>
      <article class="period-card">
        <div class="period-card-heading"><span class="period-card-icon"><i class="fas fa-hand-holding-usd" aria-hidden="true"></i></span><h2>Ingresos</h2></div>
        <p>Intereses, cobros de concreto y agregados, referencias de asfalto e ingresos intercuentas identificados en los estados.</p>
        <a class="period-card-link" href="<?php echo acm_semestres_esc($ingresosSemestreI2027Url); ?>">Abrir apartado de ingresos <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <small>Desde el 11/11/2026 · cruces ambiguos se muestran sin sumarse hasta revisión.</small>
      </article>
    </div>
    <p class="period-note"><strong>Nota:</strong> concreto y saldos bancarios utilizan sus respectivas fuentes del período; el reporte de concreto comienza el 11/11/2026.</p>
  </section>

  <section class="period-comparison" aria-labelledby="period-comparison-title">
    <div>
      <h2 id="period-comparison-title">Comparaciones entre semestres</h2>
      <p>Consulta los análisis comparativos en una sección independiente del detalle de cada período.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?php echo acm_semestres_esc($comparacionUrl); ?>"><i class="fas fa-code-branch" aria-hidden="true"></i> Abrir comparaciones</a>
  </section>
</main>

<footer class="period-footer">
  <div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> · Información organizada por período de reporte.</p></div>
</footer>

<script>
(function () {
  'use strict';
  var tabs = Array.prototype.slice.call(document.querySelectorAll('[role="tab"][aria-controls]'));
  function activateTab(selectedTab, moveFocus) {
    tabs.forEach(function (tab) {
      var selected = tab === selectedTab;
      tab.setAttribute('aria-selected', selected ? 'true' : 'false');
      tab.setAttribute('tabindex', selected ? '0' : '-1');
      document.getElementById(tab.getAttribute('aria-controls')).hidden = !selected;
    });
    if (moveFocus) selectedTab.focus();
  }
  tabs.forEach(function (tab, index) {
    tab.addEventListener('click', function () { activateTab(tab, false); });
    tab.addEventListener('keydown', function (event) {
      var nextIndex = index;
      if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
      else if (event.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length;
      else if (event.key === 'Home') nextIndex = 0;
      else if (event.key === 'End') nextIndex = tabs.length - 1;
      else return;
      event.preventDefault();
      activateTab(tabs[nextIndex], true);
    });
  });
})();
</script>
</body>
</html>
