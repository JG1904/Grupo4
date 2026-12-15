<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/conexion.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/cuentas_cobrar.php');
    exit;
}

$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$concretoUrl = $esAdministrador ? 'acm_dashboard.php' : '../views_usuario/acm_dashboard.php';
$agregadosUrl = $esAdministrador ? 'agregados_dashboard.php' : '../views_usuario/agregados_dashboard.php';
$asfaltoUrl = $esAdministrador ? 'asfalto_dashboard.php' : '../views_usuario/asfalto_dashboard.php';
$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';

function cxc_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function cxc_dinero($value)
{
    return 'US$ ' . number_format((float) $value, 2, ',', '.');
}

function cxc_json($value)
{
    $json = json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    if ($json === false) {
        throw new RuntimeException('No se pudieron preparar los datos del reporte.');
    }

    return $json;
}

function cxc_area_nombre($area)
{
    $nombres = array(
        'agregados' => 'Agregados',
        'concreto' => 'Concreto',
        'asfalto' => 'Asfalto',
    );

    return isset($nombres[$area]) ? $nombres[$area] : (string) $area;
}

function cxc_semestre_nombre($semestre)
{
    $partes = explode('-', (string) $semestre, 2);
    if (count($partes) !== 2) {
        return (string) $semestre;
    }

    return 'Semestre ' . $partes[1] . ' ' . $partes[0];
}

$conn = (new cone())->connect();
$errorCuentas = '';
$semestresDisponibles = array();
$semestreSeleccionado = '';
$areaSeleccionada = isset($_GET['area']) && is_string($_GET['area']) ? $_GET['area'] : 'todos';
$clienteFiltro = isset($_GET['cliente']) && is_string($_GET['cliente']) ? trim($_GET['cliente']) : '';
$registros = array();
$totalesArea = array('agregados' => 0.0, 'concreto' => 0.0, 'asfalto' => 0.0);
$cantidadClientes = 0;

if (!in_array($areaSeleccionada, array('todos', 'agregados', 'concreto', 'asfalto'), true)) {
    $areaSeleccionada = 'todos';
}
$clienteFiltro = substr($clienteFiltro, 0, 100);

try {
    $consultaSemestres = pg_query(
        $conn,
        "SELECT semestre
         FROM acm_cxc_importacion
         GROUP BY semestre
         ORDER BY MAX(fecha_carga) DESC, semestre DESC"
    );
    if ($consultaSemestres === false) {
        throw new RuntimeException('No se pudieron consultar los semestres disponibles: ' . pg_last_error($conn));
    }
    while ($filaSemestre = pg_fetch_assoc($consultaSemestres)) {
        $semestresDisponibles[] = $filaSemestre['semestre'];
    }

    $solicitudSemestre = isset($_GET['semestre']) && is_string($_GET['semestre']) ? $_GET['semestre'] : '';
    if (in_array($solicitudSemestre, $semestresDisponibles, true)) {
        $semestreSeleccionado = $solicitudSemestre;
    } elseif (in_array('2026-II', $semestresDisponibles, true)) {
        $semestreSeleccionado = '2026-II';
    } elseif (count($semestresDisponibles) > 0) {
        $semestreSeleccionado = $semestresDisponibles[0];
    }

    if ($semestreSeleccionado !== '') {
        $consultaCuentas = pg_query_params(
            $conn,
            "WITH importaciones_actuales AS (
                SELECT DISTINCT ON (area)
                    id, semestre, area, moneda, archivo_origen, fecha_carga
                FROM acm_cxc_importacion
                WHERE semestre = $1
                  AND ($2 = 'todos' OR area = $2)
                ORDER BY area, fecha_carga DESC, id DESC
             )
             SELECT
                importaciones_actuales.area,
                importaciones_actuales.moneda,
                importaciones_actuales.archivo_origen,
                cuentas.fila_origen,
                cuentas.cliente,
                cuentas.saldo
             FROM importaciones_actuales
             JOIN acm_cuenta_por_cobrar AS cuentas
               ON cuentas.importacion_id = importaciones_actuales.id
             WHERE cuentas.cliente ILIKE '%' || $3 || '%'
               AND NOT (
                   importaciones_actuales.area = 'concreto'
                   AND importaciones_actuales.semestre = '2026-II'
                   AND UPPER(COALESCE(cuentas.cliente, '')) LIKE '%CARLOS SOTTILLE%'
               )
             ORDER BY importaciones_actuales.area, cuentas.cliente",
            array($semestreSeleccionado, $areaSeleccionada, $clienteFiltro)
        );
        if ($consultaCuentas === false) {
            throw new RuntimeException('No se pudieron consultar las cuentas por cobrar: ' . pg_last_error($conn));
        }
        while ($filaCuenta = pg_fetch_assoc($consultaCuentas)) {
            $filaCuenta['saldo'] = (float) $filaCuenta['saldo'];
            $registros[] = $filaCuenta;
            $totalesArea[$filaCuenta['area']] += $filaCuenta['saldo'];
        }
        $cantidadClientes = count($registros);
    }
} catch (Throwable $e) {
    $errorCuentas = $e->getMessage();
}

$totalFiltrado = $totalesArea['agregados'] + $totalesArea['concreto'] + $totalesArea['asfalto'];
$datosReporteCxc = array(
    'semestre' => cxc_semestre_nombre($semestreSeleccionado),
    'area' => $areaSeleccionada === 'todos' ? 'Todas las áreas' : cxc_area_nombre($areaSeleccionada),
    'cliente' => $clienteFiltro === '' ? 'Todos' : $clienteFiltro,
    'cantidad' => $cantidadClientes,
    'total' => round($totalFiltrado, 2),
    'totalesArea' => array(
        'Agregados' => round($totalesArea['agregados'], 2),
        'Concreto' => round($totalesArea['concreto'], 2),
        'Asfalto' => round($totalesArea['asfalto'], 2),
    ),
    'registros' => array_map(function ($registro) {
        return array(
            'area' => cxc_area_nombre($registro['area']),
            'cliente' => $registro['cliente'],
            'saldo' => round($registro['saldo'], 2),
            'documento' => $registro['archivo_origen'],
            'linea' => (int) $registro['fila_origen'],
        );
    }, $registros),
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cuentas por cobrar | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root { --cxc-primary:#36566f; --cxc-border:#e2e8f0; --cxc-bg:#f4f6f8; }
    body { background:var(--cxc-bg); }
    .cxc-page { padding-top:24px; padding-bottom:30px; }
    .cxc-hero { margin-bottom:22px; padding:30px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#36566f,#243746); box-shadow:0 10px 25px rgba(36,55,70,.18); }
    .cxc-hero h1 { margin:5px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .cxc-hero p { max-width:900px; margin:0; opacity:.94; }
    .cxc-nav { display:flex; flex-wrap:wrap; gap:7px; }
    .cxc-nav .portal-nav-link.active { background:var(--cxc-primary); }
    .cxc-filters,.cxc-kpi,.cxc-panel { border:1px solid var(--cxc-border); border-radius:10px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .cxc-filters { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)) auto; align-items:end; gap:14px; margin-bottom:18px; padding:18px; }
    .cxc-filters label { display:block; margin-bottom:5px; color:#475569; font-size:12px; font-weight:700; }
    .cxc-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; margin-bottom:18px; }
    .cxc-kpi { min-width:0; padding:17px 19px; }
    .cxc-kpi-label { margin-bottom:5px; color:#64748b; font-size:11px; font-weight:700; letter-spacing:.4px; text-transform:uppercase; }
    .cxc-kpi-value { color:#1e293b; font-size:21px; font-weight:800; overflow-wrap:anywhere; }
    .cxc-report-actions { display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:18px; padding:15px 18px; border:1px solid var(--cxc-border); border-radius:10px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .cxc-report-actions strong { display:block; color:#1e293b; font-size:14px; }
    .cxc-report-actions p { margin:3px 0 0; color:#64748b; font-size:12px; }
    .cxc-report-control { flex:0 0 auto; text-align:right; }
    .cxc-report-status { min-height:18px; }
    .cxc-panel { padding:18px; }
    .cxc-panel h2 { margin:0 0 13px; color:#1e293b; font-size:17px; font-weight:800; }
    .cxc-table-wrap { overflow-x:auto; }
    .cxc-table { margin-bottom:0; font-size:13px; }
    .cxc-table th { color:#475569; font-size:11px; text-transform:uppercase; white-space:nowrap; }
    .cxc-table td,.cxc-table th { vertical-align:middle; }
    .cxc-note { margin:0 0 18px; padding:13px 15px; border-left:4px solid #E69F00; border-radius:6px; background:#fff8e6; color:#5f4b1b; font-size:13px; }
    .cxc-empty { padding:28px 16px; color:#64748b; text-align:center; }
    .cxc-footer { padding:16px 0; color:#64748b; font-size:12px; }
    @media (max-width:991.98px) { .cxc-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:767.98px) { .cxc-filters { grid-template-columns:1fr 1fr; } .cxc-kpis { grid-template-columns:1fr; } }
    @media (max-width:575.98px) { .cxc-hero { padding:22px; } .cxc-hero h1 { font-size:22px; } .cxc-filters { grid-template-columns:1fr; } .cxc-report-actions { align-items:stretch; flex-direction:column; } .cxc-report-control { text-align:left; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo cxc_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Espacio Empresarial ACM</strong><small>Cuentas por cobrar</small></span>
    </a>
    <nav class="cxc-nav" aria-label="Navegación ACM">
      <a class="portal-nav-link" href="<?php echo cxc_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo cxc_esc($concretoUrl); ?>"><i class="fas fa-cube" aria-hidden="true"></i> Concreto</a>
      <a class="portal-nav-link" href="<?php echo cxc_esc($agregadosUrl); ?>"><i class="fas fa-layer-group" aria-hidden="true"></i> Agregados</a>
      <a class="portal-nav-link" href="<?php echo cxc_esc($asfaltoUrl); ?>"><i class="fas fa-road" aria-hidden="true"></i> Asfalto</a>
      <a class="btn-return-group4" href="<?php echo cxc_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo cxc_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page cxc-page">
  <section class="cxc-hero">
    <span class="badge badge-light">ACM · Semestres</span>
    <h1>Cuentas por cobrar</h1>
    <p>Consulta los saldos reportados por cliente para asfalto, concreto y agregados. Los importes se conservan en dólares estadounidenses y separados por semestre.</p>
  </section>

  <?php if ($errorCuentas !== ''): ?>
  <div class="alert alert-danger" role="alert"><strong>No se pudieron consultar las cuentas por cobrar.</strong><div><?php echo cxc_esc($errorCuentas); ?></div></div>
  <?php else: ?>
  <form class="cxc-filters" method="get" action="cuentas_cobrar.php">
    <div>
      <label for="filtro-semestre">Semestre</label>
      <select class="form-control" id="filtro-semestre" name="semestre">
        <?php foreach ($semestresDisponibles as $semestre): ?>
        <option value="<?php echo cxc_esc($semestre); ?>"<?php echo $semestre === $semestreSeleccionado ? ' selected' : ''; ?>><?php echo cxc_esc(cxc_semestre_nombre($semestre)); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="filtro-area">Área</label>
      <select class="form-control" id="filtro-area" name="area">
        <option value="todos"<?php echo $areaSeleccionada === 'todos' ? ' selected' : ''; ?>>Todas</option>
        <option value="agregados"<?php echo $areaSeleccionada === 'agregados' ? ' selected' : ''; ?>>Agregados</option>
        <option value="concreto"<?php echo $areaSeleccionada === 'concreto' ? ' selected' : ''; ?>>Concreto</option>
        <option value="asfalto"<?php echo $areaSeleccionada === 'asfalto' ? ' selected' : ''; ?>>Asfalto</option>
      </select>
    </div>
    <div>
      <label for="filtro-cliente">Cliente</label>
      <input class="form-control" type="search" id="filtro-cliente" name="cliente" value="<?php echo cxc_esc($clienteFiltro); ?>" placeholder="Buscar por nombre">
    </div>
    <button class="btn btn-primary" type="submit"><i class="fas fa-filter" aria-hidden="true"></i> Filtrar</button>
  </form>

  <?php if (count($semestresDisponibles) === 0): ?>
  <div class="cxc-panel cxc-empty">Todavía no hay cuentas por cobrar registradas.</div>
  <?php else: ?>
  <p class="cxc-note"><strong>Alcance del documento:</strong> estos reportes muestran un saldo consolidado por cliente; no incluyen facturas individuales, fechas de vencimiento ni historial de abonos.</p>

  <?php if (count($registros) > 0): ?>
  <section class="cxc-report-actions" aria-label="Generar informe de cuentas por cobrar">
    <div><strong>Informe según los filtros seleccionados</strong><p>El PDF incluirá el detalle por cliente, los totales y la referencia de origen.</p></div>
    <div class="cxc-report-control">
      <button class="btn btn-primary" type="button" id="generateCxcPdf"><i class="fas fa-file-pdf" aria-hidden="true"></i> Generar reporte PDF</button>
      <p class="cxc-report-status" id="cxcReportStatus" role="status" aria-live="polite"></p>
    </div>
  </section>
  <?php endif; ?>

  <section class="cxc-kpis" aria-label="Totales de cuentas por cobrar filtradas">
    <article class="cxc-kpi"><div class="cxc-kpi-label">Total en filtros</div><div class="cxc-kpi-value"><?php echo cxc_dinero($totalFiltrado); ?></div></article>
    <article class="cxc-kpi"><div class="cxc-kpi-label">Agregados</div><div class="cxc-kpi-value"><?php echo cxc_dinero($totalesArea['agregados']); ?></div></article>
    <article class="cxc-kpi"><div class="cxc-kpi-label">Concreto</div><div class="cxc-kpi-value"><?php echo cxc_dinero($totalesArea['concreto']); ?></div></article>
    <article class="cxc-kpi"><div class="cxc-kpi-label">Asfalto</div><div class="cxc-kpi-value"><?php echo cxc_dinero($totalesArea['asfalto']); ?></div></article>
  </section>

  <section class="cxc-panel" aria-labelledby="cxc-detalle-title">
    <h2 id="cxc-detalle-title"><?php echo cxc_esc(cxc_semestre_nombre($semestreSeleccionado)); ?> · <?php echo (int) $cantidadClientes; ?> clientes</h2>
    <?php if (count($registros) === 0): ?>
    <div class="cxc-empty">No hay resultados para los filtros seleccionados.</div>
    <?php else: ?>
    <div class="cxc-table-wrap">
      <table class="table table-bordered cxc-table">
        <caption class="sr-only">Saldos de cuentas por cobrar por cliente y área.</caption>
        <thead><tr><th scope="col">Área</th><th scope="col">Cliente</th><th scope="col">Saldo (USD)</th><th scope="col">Documento / línea</th></tr></thead>
        <tbody>
          <?php foreach ($registros as $registro): ?>
          <tr>
            <td><?php echo cxc_esc(cxc_area_nombre($registro['area'])); ?></td>
            <th scope="row"><?php echo cxc_esc($registro['cliente']); ?></th>
            <td><?php echo cxc_dinero($registro['saldo']); ?></td>
            <td><?php echo cxc_esc($registro['archivo_origen']); ?> · línea <?php echo (int) $registro['fila_origen']; ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>
  <?php endif; ?>
</main>

<footer class="cxc-footer"><div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> · Saldos según los documentos fuente.</p></div></footer>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script>
(function () {
  'use strict';

  var button = document.getElementById('generateCxcPdf');
  var status = document.getElementById('cxcReportStatus');
  if (!button || !status) return;

  var report = <?php echo cxc_json($datosReporteCxc); ?>;

  function formatMoney(value) {
    return 'US$ ' + new Intl.NumberFormat('es-VE', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    }).format(Number(value));
  }

  button.addEventListener('click', function () {
    if (!window.jspdf || typeof window.jspdf.jsPDF !== 'function') {
      status.textContent = 'No se pudo cargar el generador de PDF. Verifica tu conexión e inténtalo de nuevo.';
      return;
    }

    var logo = document.querySelector('.concrete-brand img');
    if (!logo || !logo.complete || logo.naturalWidth === 0) {
      status.textContent = 'No se pudo cargar el logo de ACM para el reporte.';
      return;
    }

    button.disabled = true;
    status.textContent = 'Generando reporte PDF...';

    try {
      var logoCanvas = document.createElement('canvas');
      logoCanvas.width = logo.naturalWidth;
      logoCanvas.height = logo.naturalHeight;
      var logoContext = logoCanvas.getContext('2d');
      if (!logoContext) throw new Error('No fue posible preparar el logo de ACM.');
      logoContext.drawImage(logo, 0, 0);

      var pdf = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
      var logoData = logoCanvas.toDataURL('image/jpeg', 0.92);
      var pageWidth = pdf.internal.pageSize.getWidth();
      var pageHeight = pdf.internal.pageSize.getHeight();
      var margin = 12;
      var tableWidth = pageWidth - margin * 2;
      var columns = [
        { title: 'Área', width: 26 },
        { title: 'Cliente', width: 58 },
        { title: 'Saldo (USD)', width: 34 },
        { title: 'Documento fuente', width: 132 },
        { title: 'Línea', width: tableWidth - 250 }
      ];

      function addHeader(firstPage) {
        pdf.addImage(logoData, 'JPEG', margin, 7, 24, 17);
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(14);
        pdf.setTextColor(30, 41, 59);
        pdf.text('Cuentas por cobrar', 41, 14);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(9);
        pdf.setTextColor(71, 85, 105);
        pdf.text(report.semestre + ' · ' + report.area + ' · ' + report.cantidad + ' clientes', 41, 21);
        pdf.setFontSize(8);
        pdf.text('Generado: ' + new Date().toLocaleString('es-VE'), pageWidth - margin, 14, { align: 'right' });
        pdf.setDrawColor(203, 213, 225);
        pdf.line(margin, 29, pageWidth - margin, 29);

        var y = 36;
        if (firstPage) {
          var filterLines = pdf.splitTextToSize('Cliente: ' + report.cliente, tableWidth - 35);
          pdf.setFontSize(8);
          pdf.setTextColor(71, 85, 105);
          pdf.text(filterLines, margin, y);
          y += Math.max(5, filterLines.length * 4);

          var cardWidth = tableWidth / 4;
          var summaries = [
            { label: 'Total en filtros', value: report.total },
            { label: 'Agregados', value: report.totalesArea.Agregados },
            { label: 'Concreto', value: report.totalesArea.Concreto },
            { label: 'Asfalto', value: report.totalesArea.Asfalto }
          ];
          summaries.forEach(function (item, index) {
            var x = margin + index * cardWidth;
            pdf.setFillColor(244, 246, 248);
            pdf.setDrawColor(226, 232, 240);
            pdf.roundedRect(x + 1, y, cardWidth - 3, 15, 1.5, 1.5, 'FD');
            pdf.setFontSize(7);
            pdf.setTextColor(100, 116, 139);
            pdf.text(item.label, x + 4, y + 5);
            pdf.setFont('helvetica', 'bold');
            pdf.setFontSize(9);
            pdf.setTextColor(30, 41, 59);
            pdf.text(formatMoney(item.value), x + 4, y + 11);
            pdf.setFont('helvetica', 'normal');
          });
          y += 20;
        } else {
          pdf.setFontSize(8);
          pdf.setTextColor(71, 85, 105);
          pdf.text('Cliente: ' + report.cliente + ' · Continuación', margin, y);
          y += 8;
        }

        pdf.setFillColor(54, 86, 111);
        pdf.setDrawColor(54, 86, 111);
        pdf.rect(margin, y, tableWidth, 8, 'F');
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(8);
        pdf.setTextColor(255, 255, 255);
        var x = margin;
        columns.forEach(function (column) {
          pdf.text(column.title, x + 2, y + 5.3);
          x += column.width;
        });
        pdf.setFont('helvetica', 'normal');
        return y + 8;
      }

      function drawRow(record, y, index) {
        var values = [
          record.area,
          record.cliente,
          formatMoney(record.saldo),
          record.documento,
          String(record.linea)
        ];
        var prepared = [];
        var rowHeight = 7;
        columns.forEach(function (column, columnIndex) {
          var lines = pdf.splitTextToSize(values[columnIndex], column.width - 4);
          prepared.push(lines);
          rowHeight = Math.max(rowHeight, lines.length * 3.8 + 4);
        });

        if (y + rowHeight > pageHeight - 15) {
          pdf.addPage();
          y = addHeader(false);
        }

        if (index % 2 === 0) {
          pdf.setFillColor(248, 250, 252);
          pdf.rect(margin, y, tableWidth, rowHeight, 'F');
        }
        pdf.setDrawColor(226, 232, 240);
        pdf.line(margin, y + rowHeight, pageWidth - margin, y + rowHeight);
        pdf.setFontSize(7.5);
        pdf.setTextColor(30, 41, 59);
        var x = margin;
        prepared.forEach(function (lines, columnIndex) {
          pdf.text(lines, x + 2, y + 4);
          x += columns[columnIndex].width;
        });
        return y + rowHeight;
      }

      var y = addHeader(true);
      report.registros.forEach(function (record, index) {
        y = drawRow(record, y, index);
      });

      var pageCount = pdf.internal.getNumberOfPages();
      for (var pageNumber = 1; pageNumber <= pageCount; pageNumber += 1) {
        pdf.setPage(pageNumber);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(7);
        pdf.setTextColor(100, 116, 139);
        pdf.text('Asfaltos-Concretos Manto 2016, C.A. · Saldos consolidados; no incluye facturas ni abonos.', margin, pageHeight - 7);
        pdf.text('Página ' + pageNumber + ' de ' + pageCount, pageWidth - margin, pageHeight - 7, { align: 'right' });
      }

      pdf.save('cuentas-por-cobrar-' + report.semestre.toLowerCase().replace(/[^a-z0-9]+/g, '-') + '.pdf');
      status.textContent = 'Reporte PDF descargado.';
    } catch (error) {
      status.textContent = 'No se pudo generar el reporte PDF: ' + error.message;
    } finally {
      button.disabled = false;
    }
  });
}());
</script>
</body>
</html>
