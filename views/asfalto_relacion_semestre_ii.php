<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';

$sesion = new sesion();
$sesion->sesion();

$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/asfalto_relacion_semestre_ii.php');
    exit;
}

$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$dashboardUrl = $esAdministrador ? 'asfalto_dashboard.php' : '../views_usuario/asfalto_dashboard.php';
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
$relacionDespachos = array();
$resumenMezclas = array();
$relacionFacturacion = array();
$totalesDespachos = array_fill(0, count($meses), 0.0);
$totalesMezclas = array_fill(0, count($meses), 0.0);
$totalesFacturacion = array_fill(0, count($meses), 0.0);
$totalDespachos = 0.0;
$totalMezclas = 0.0;
$totalFacturacion = 0.0;

function asfalto_relacion_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function asfalto_relacion_num($value)
{
    return number_format((float) $value, 2, ',', '.');
}

function asfalto_relacion_celda_numerica($hoja, $columna, $fila)
{
    $valor = $hoja->getCell($columna . $fila)->getCalculatedValue();
    if ($valor === null || trim((string) $valor) === '') {
        return null;
    }
    if (!is_numeric($valor)) {
        throw new RuntimeException('El valor de ' . $columna . $fila . ' no es numérico.');
    }
    return (float) $valor;
}

function asfalto_relacion_filas($hoja, $filaInicial, $filaFinal, $meses)
{
    $filas = array();
    foreach (range($filaInicial, $filaFinal) as $fila) {
        $nombre = trim((string) $hoja->getCell('B' . $fila)->getValue());
        $nombreNormalizado = mb_strtoupper($nombre, 'UTF-8');
        if ($nombre === '' || strpos($nombreNormalizado, 'TOTAL') !== false
            || strpos($nombreNormalizado, 'INCOBRABLE') !== false) {
            continue;
        }

        $valoresMes = array();
        $tieneMovimiento = false;
        foreach ($meses as $mes) {
            $valor = asfalto_relacion_celda_numerica($hoja, $mes['columna'], $fila);
            $valoresMes[] = $valor;
            if ($valor !== null && abs($valor) > 0.000001) {
                $tieneMovimiento = true;
            }
        }
        $total = asfalto_relacion_celda_numerica($hoja, 'J', $fila);
        if ($total !== null && abs($total) > 0.000001) {
            $tieneMovimiento = true;
        }
        if (!$tieneMovimiento) {
            continue;
        }

        $filas[] = array(
            'nombre' => $nombre,
            'meses' => $valoresMes,
            'total' => $total === null ? array_sum(array_map(function ($valor) {
                return $valor === null ? 0.0 : $valor;
            }, $valoresMes)) : $total,
        );
    }
    return $filas;
}

function asfalto_relacion_calcular_totales($filas, $cantidadMeses)
{
    $totalesMeses = array_fill(0, $cantidadMeses, 0.0);
    $totalGeneral = 0.0;
    foreach ($filas as $fila) {
        foreach ($fila['meses'] as $indice => $valor) {
            if ($valor !== null) {
                $totalesMeses[$indice] += $valor;
            }
        }
        $totalGeneral += $fila['total'];
    }
    return array($totalesMeses, $totalGeneral);
}

try {
    if (!is_file($rutaFuente) || !is_readable($rutaFuente)) {
        throw new RuntimeException('No se encontró el documento en uploads/asfalto.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($rutaFuente);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($rutaFuente);
    $hoja = $libro->getSheetByName('RESUMEN ASFALTO SEMESTRE II NOV');
    if ($hoja === null) {
        throw new RuntimeException('El documento no contiene la hoja RESUMEN ASFALTO SEMESTRE II NOV.');
    }

    foreach (array(10, 46, 55) as $filaEncabezado) {
        if (mb_strtoupper(trim((string) $hoja->getCell('B' . $filaEncabezado)->getValue()), 'UTF-8') !== 'EMPRESA'
            || mb_strtoupper(trim((string) $hoja->getCell('J' . $filaEncabezado)->getValue()), 'UTF-8') !== 'TOTALES') {
            throw new RuntimeException('El documento no tiene la estructura de relación de despacho y facturación esperada.');
        }
    }

    $relacionDespachos = asfalto_relacion_filas($hoja, 11, 39, $meses);
    $resumenMezclas = asfalto_relacion_filas($hoja, 47, 50, $meses);
    $relacionFacturacion = asfalto_relacion_filas($hoja, 56, 74, $meses);
    if (empty($relacionDespachos) || empty($resumenMezclas) || empty($relacionFacturacion)) {
        throw new RuntimeException('Falta una de las relaciones de despacho o facturación en el documento.');
    }

    list($totalesDespachos, $totalDespachos) = asfalto_relacion_calcular_totales($relacionDespachos, count($meses));
    list($totalesMezclas, $totalMezclas) = asfalto_relacion_calcular_totales($resumenMezclas, count($meses));
    list($totalesFacturacion, $totalFacturacion) = asfalto_relacion_calcular_totales($relacionFacturacion, count($meses));
    if (abs($totalDespachos - $totalMezclas) > 0.01) {
        throw new RuntimeException('El total de despacho por empresa no coincide con el resumen por tipo de mezcla.');
    }

    $libro->disconnectWorksheets();
    unset($libro);
} catch (Throwable $excepcion) {
    $errorFuente = $excepcion->getMessage();
}

$encabezadosTabla = array_merge(array('Empresa'), array_column($meses, 'nombre'), array('Totales'));
$seccionesPdf = array(
    array('titulo' => 'Relación de despacho por empresa', 'filas' => $relacionDespachos, 'totales' => $totalesDespachos, 'total' => $totalDespachos),
    array('titulo' => 'Resumen de despacho por tipo de mezcla', 'filas' => $resumenMezclas, 'totales' => $totalesMezclas, 'total' => $totalMezclas),
    array('titulo' => 'Relación de facturación por empresa', 'filas' => $relacionFacturacion, 'totales' => $totalesFacturacion, 'total' => $totalFacturacion),
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Relación de Asfalto · Semestre II 2026 | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root { --asphalt-primary:#36566f; --asphalt-border:#e2e8f0; --asphalt-bg:#f4f6f8; --asphalt-accent:#783e46; }
    body { background:var(--asphalt-bg); }
    .asphalt-ii-page { padding-top:24px; padding-bottom:30px; }
    .asphalt-ii-nav { display:flex; flex-wrap:wrap; gap:7px; }
    .asphalt-ii-nav .portal-nav-link.active { background:var(--asphalt-primary); }
    .asphalt-ii-hero { margin-bottom:22px; padding:28px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#36566f,#243746); box-shadow:0 10px 25px rgba(36,55,70,.18); }
    .asphalt-ii-hero h1 { margin:5px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .asphalt-ii-hero p { margin:0; opacity:.94; }
    .asphalt-ii-panel,.asphalt-ii-source,.asphalt-ii-alert { margin-bottom:20px; border:1px solid var(--asphalt-border); border-radius:10px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .asphalt-ii-panel { min-width:0; padding:20px; }
    .asphalt-ii-panel h2 { margin:0 0 4px; color:#1e293b; font-size:16px; font-weight:800; }
    .asphalt-ii-subtitle { margin:0 0 14px; color:#64748b; font-size:12px; }
    .asphalt-ii-source,.asphalt-ii-alert { padding:14px 18px; color:#475569; font-size:13px; }
    .asphalt-ii-alert.error { border-color:#f1b6b6; background:#fff1f1; color:#842029; }
    .asphalt-ii-actions { display:flex; flex-wrap:wrap; align-items:center; gap:10px; margin-bottom:20px; }
    .asphalt-ii-button { display:inline-flex; align-items:center; gap:8px; padding:9px 14px; border:0; border-radius:6px; background:var(--asphalt-accent); color:#fff; font-weight:700; }
    .asphalt-ii-button:hover,.asphalt-ii-button:focus { background:#5e3037; color:#fff; text-decoration:none; }
    .asphalt-ii-status { margin:0; color:#64748b; font-size:12px; }
    .asphalt-ii-table-wrap { overflow-x:auto; }
    .asphalt-ii-table { margin-bottom:0; font-size:12px; }
    .asphalt-ii-table th { color:#475569; font-size:11px; text-transform:uppercase; white-space:nowrap; }
    .asphalt-ii-table td,.asphalt-ii-table th { vertical-align:middle; }
    .asphalt-ii-table tfoot { background:#f1f5f9; }
    .asphalt-ii-footer { padding:16px 0; color:#64748b; font-size:12px; }
    @media print { body { background:#fff; } .asphalt-ii-nav,.asphalt-ii-actions,.asphalt-ii-footer { display:none !important; } .asphalt-ii-panel,.asphalt-ii-source { box-shadow:none; break-inside:avoid; } .asphalt-ii-table { font-size:9px; } }
    @media (max-width:575.98px) { .asphalt-ii-hero { padding:22px; } .asphalt-ii-hero h1 { font-size:22px; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo asfalto_relacion_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Espacio Empresarial ACM</strong><small>Asfalto · Semestre II 2026</small></span>
    </a>
    <nav class="asphalt-ii-nav" aria-label="Navegación del Espacio ACM">
      <a class="portal-nav-link" href="<?php echo asfalto_relacion_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo asfalto_relacion_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Períodos ACM</a>
      <a class="portal-nav-link" href="<?php echo asfalto_relacion_esc($dashboardUrl); ?>"><i class="fas fa-chart-line" aria-hidden="true"></i> Dashboard Asfalto</a>
      <a class="portal-nav-link active" href="asfalto_relacion_semestre_ii.php" aria-current="page"><i class="fas fa-file-alt" aria-hidden="true"></i> Relación y facturación</a>
      <a class="btn-return-group4" href="<?php echo asfalto_relacion_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo asfalto_relacion_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page asphalt-ii-page">
  <section class="asphalt-ii-hero">
    <span class="badge badge-light">Documento histórico · Semestre II 2026</span>
    <h1>Relación de Asfalto por empresa</h1>
    <p>Despachos y facturación reportados del 11 de mayo al 10 de noviembre de 2026.</p>
  </section>

  <?php if ($errorFuente !== ''): ?>
  <div class="asphalt-ii-alert error" role="alert">
    <strong>No se pudo cargar la relación de Asfalto.</strong>
    <div><?php echo asfalto_relacion_esc($errorFuente); ?></div>
  </div>
  <?php else: ?>
  <div class="asphalt-ii-source">
    <strong>Fuente:</strong> <?php echo asfalto_relacion_esc($fuente); ?> · Hoja “RESUMEN ASFALTO SEMESTRE II NOV”.
    La moneda de la sección de facturación no está especificada en el documento original.
  </div>
  <div class="asphalt-ii-actions">
    <button type="button" class="asphalt-ii-button" id="asphalt-ii-download-pdf"><i class="fas fa-file-pdf" aria-hidden="true"></i> Descargar PDF · una hoja</button>
    <p class="asphalt-ii-status" id="asphalt-ii-pdf-status" role="status" aria-live="polite"></p>
  </div>

  <?php foreach ($seccionesPdf as $indiceSeccion => $seccion): ?>
  <section class="asphalt-ii-panel" aria-labelledby="asphalt-ii-section-<?php echo (int) $indiceSeccion; ?>">
    <h2 id="asphalt-ii-section-<?php echo (int) $indiceSeccion; ?>"><?php echo asfalto_relacion_esc($seccion['titulo']); ?></h2>
    <p class="asphalt-ii-subtitle">
      <?php if ($indiceSeccion < 2): ?>Toneladas por empresa y mes · desde el 11/05 hasta el 10/11/2026<?php else: ?>Montos según el documento fuente · moneda no indicada<?php endif; ?>
    </p>
    <div class="asphalt-ii-table-wrap">
      <table class="table table-hover asphalt-ii-table">
        <thead><tr><?php foreach ($encabezadosTabla as $encabezado): ?><th scope="col" class="<?php echo $encabezado === 'Empresa' ? '' : 'text-right'; ?>"><?php echo asfalto_relacion_esc($encabezado); ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($seccion['filas'] as $fila): ?>
          <tr>
            <th scope="row"><?php echo asfalto_relacion_esc($fila['nombre']); ?></th>
            <?php foreach ($fila['meses'] as $valor): ?><td class="text-right"><?php echo $valor === null ? '—' : asfalto_relacion_num($valor); ?></td><?php endforeach; ?>
            <td class="text-right"><?php echo asfalto_relacion_num($fila['total']); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr class="font-weight-bold"><th scope="row">Total visible</th><?php foreach ($seccion['totales'] as $totalMes): ?><td class="text-right"><?php echo asfalto_relacion_num($totalMes); ?></td><?php endforeach; ?><td class="text-right"><?php echo asfalto_relacion_num($seccion['total']); ?></td></tr></tfoot>
      </table>
    </div>
  </section>
  <?php endforeach; ?>
  <?php endif; ?>
</main>

<footer class="asphalt-ii-footer">
  <div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> · Relación histórica de Asfalto · Semestre II 2026.</p></div>
</footer>
<script src="../plugins/jQuery/jquery.min.js"></script>
<script src="../plugins/bootstrap/bootstrap.min.js"></script>
<?php if ($errorFuente === ''): ?>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.4/dist/jspdf.plugin.autotable.min.js"></script>
<script>
(function () {
  'use strict';
  var button = document.getElementById('asphalt-ii-download-pdf');
  var status = document.getElementById('asphalt-ii-pdf-status');
  var sections = <?php echo json_encode(array_map(function ($seccion) use ($encabezadosTabla) {
      $body = array_map(function ($fila) {
          return array_merge(
              array($fila['nombre']),
              array_map(function ($valor) { return $valor === null ? '—' : asfalto_relacion_num($valor); }, $fila['meses']),
              array(asfalto_relacion_num($fila['total']))
          );
      }, $seccion['filas']);
      $foot = array_merge(
          array('Total visible'),
          array_map('asfalto_relacion_num', $seccion['totales']),
          array(asfalto_relacion_num($seccion['total']))
      );
      return array('titulo' => $seccion['titulo'], 'head' => $encabezadosTabla, 'body' => $body, 'foot' => array($foot));
  }, $seccionesPdf), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

  function setStatus(message) {
    if (status) status.textContent = message;
  }
  function header(pdf, logoData, title, subtitle) {
    var width = pdf.internal.pageSize.getWidth();
    pdf.addImage(logoData, 'JPEG', 6, 4, 17, 11);
    pdf.setFont('helvetica', 'bold');
    pdf.setFontSize(9);
    pdf.setTextColor(36, 55, 70);
    pdf.text(title, 27, 9);
    pdf.setFont('helvetica', 'normal');
    pdf.setFontSize(6);
    pdf.setTextColor(91, 105, 115);
    pdf.text(subtitle, 27, 14);
    pdf.setDrawColor(225, 229, 231);
    pdf.line(6, 19, width - 6, 19);
  }
  function downloadPdf() {
    if (!window.jspdf || typeof window.jspdf.jsPDF !== 'function') {
      setStatus('No se pudo cargar el generador de PDF. Verifica tu conexión e inténtalo nuevamente.');
      return;
    }
    var pdf = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    if (typeof pdf.autoTable !== 'function') {
      setStatus('No se pudo cargar el componente de tablas PDF. Verifica tu conexión e inténtalo nuevamente.');
      return;
    }
    var logo = document.querySelector('.concrete-brand img');
    if (!logo || !logo.complete || logo.naturalWidth === 0) {
      setStatus('No se pudo cargar el logo de ACM para el PDF.');
      return;
    }

    try {
      var canvas = document.createElement('canvas');
      canvas.width = logo.naturalWidth;
      canvas.height = logo.naturalHeight;
      var context = canvas.getContext('2d');
      if (!context) throw new Error('No fue posible preparar el logo de ACM.');
      context.drawImage(logo, 0, 0);
      var logoData = canvas.toDataURL('image/jpeg', 0.92);
      var title = 'Relación de Asfalto · Semestre II 2026';
      var subtitle = 'Despachos y facturación · 11 de mayo al 10 de noviembre de 2026';
      pdf.setProperties({ title: title, subject: 'Relación de despacho y facturación de mezcla asfáltica', author: 'ACM' });
      header(pdf, logoData, title, subtitle);

      var body = [];
      sections.forEach(function (section) {
        body.push([{
          content: section.titulo,
          colSpan: section.head.length,
          styles: { fillColor: [54, 86, 111], textColor: [255, 255, 255], fontStyle: 'bold', fontSize: 5.2, halign: 'left' }
        }]);
        section.body.forEach(function (row) {
          body.push(row);
        });
        body.push(section.foot[0].map(function (value) {
          return { content: value, styles: { fillColor: [241, 245, 249], textColor: [36, 55, 70], fontStyle: 'bold' } };
        }));
      });

      pdf.autoTable({
        startY: 22,
        head: [sections[0].head],
        body: body,
        theme: 'grid',
        margin: { left: 6, right: 6, top: 22, bottom: 8 },
        styles: { font: 'helvetica', fontSize: 4.5, cellPadding: 0.55, overflow: 'linebreak', lineWidth: 0.1 },
        headStyles: { fillColor: [120, 62, 70], textColor: [255, 255, 255], fontStyle: 'bold', fontSize: 4.5 },
        columnStyles: { 0: { cellWidth: 34, halign: 'left' } },
        didDrawPage: function () {
          header(pdf, logoData, title, subtitle);
        }
      });

      var pageCount = pdf.internal.getNumberOfPages();
      if (pageCount !== 1) {
        setStatus('El contenido no cupo en una hoja; no se generó un PDF cortado en varias páginas.');
        return;
      }
      for (var page = 1; page <= pageCount; page++) {
        pdf.setPage(page);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(6);
        pdf.setTextColor(100, 116, 139);
        pdf.text('Asfaltos-Concretos Manto 2016, C.A.', 6, pdf.internal.pageSize.getHeight() - 3);
        pdf.text('Página ' + page + ' de ' + pageCount, pdf.internal.pageSize.getWidth() - 6, pdf.internal.pageSize.getHeight() - 3, { align: 'right' });
      }
      pdf.save('relacion_asfalto_semestre_ii_2026.pdf');
      setStatus('PDF descargado.');
    } catch (error) {
      console.error('No se pudo generar la relación de asfalto en PDF.', error);
      setStatus(error && error.message ? 'No se pudo generar el PDF: ' + error.message : 'No se pudo generar el PDF.');
    }
  }
  if (button) button.addEventListener('click', downloadPdf);
})();
</script>
<?php endif; ?>
</body>
</html>
