<?php
function reporte_global_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function reporte_global_num($value, $decimals = 2)
{
    return number_format((float) $value, $decimals, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reporte global | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    body { background:#f4f6f8; }
    .global-page { padding-top:24px; padding-bottom:30px; }
    .global-hero { padding:26px 28px; margin-bottom:20px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#36566f,#243746); }
    .global-hero h1 { margin:5px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .global-hero p { margin:0; opacity:.92; }
    .global-panel { padding:22px; margin-bottom:20px; border:1px solid #e2e8f0; border-radius:11px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .global-panel h2 { margin:0 0 5px; color:#1e293b; font-size:18px; font-weight:800; }
    .global-panel-subtitle { margin:0 0 16px; color:#64748b; font-size:12px; }
    .global-actions { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px; }
    .global-button { display:inline-flex; align-items:center; gap:7px; padding:8px 14px; border:0; border-radius:6px; background:#36566f; color:#fff; font-weight:700; text-decoration:none; }
    .global-button:hover { color:#fff; text-decoration:none; }
    .global-table-wrap { overflow-x:auto; }
    .global-table { margin-bottom:0; font-size:14px; }
    .global-table th { color:#475569; background:#f8fafc; font-size:11px; text-transform:uppercase; white-space:nowrap; }
    .global-table td,.global-table th { vertical-align:middle; }
    .global-unit { color:#64748b; font-size:11px; }
    .global-source { color:#64748b; font-size:11px; }
    .global-alert { padding:14px 18px; margin-bottom:20px; border:1px solid #f1b6b6; border-radius:10px; background:#fff1f1; color:#842029; }
    @media print {
      .concrete-header,.global-actions,.global-panel-subtitle { display:none !important; }
      body { background:#fff; }
      .global-page { padding:0; }
      .global-hero { padding:16px; margin-bottom:10px; border-radius:0; }
      .global-panel { padding:12px; margin:0; border:0; box-shadow:none; }
      .global-table { font-size:10pt; }
      @page { size:landscape; margin:12mm; }
    }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo reporte_global_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Espacio Empresarial ACM</strong><small>Reporte global · Operaciones</small></span>
    </a>
    <nav aria-label="Navegación del reporte global">
      <a class="portal-nav-link" href="<?php echo reporte_global_esc($portalUrl); ?>"><i class="fas fa-th-large"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo reporte_global_esc($inicioUrl); ?>"><i class="fas fa-arrow-left"></i> Volver a Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo reporte_global_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </nav>
  </div>
</header>
<main class="container concrete-page global-page">
  <section class="global-hero">
    <h1>Reporte global de productos</h1>
    <p>Facturado, abonado y cantidad acumulada desde el 11/11/2026 hasta el <?php echo reporte_global_esc(date('d/m/Y', strtotime($reporteGlobal['hasta']))); ?>.</p>
  </section>

  <?php if ($reporteGlobalError !== ''): ?>
    <div class="global-alert" role="alert"><strong>No se pudo generar el reporte global.</strong><div><?php echo reporte_global_esc($reporteGlobalError); ?></div></div>
  <?php else: ?>
    <section class="global-panel" aria-labelledby="global-report-title">
      <h2 id="global-report-title">Resumen por producto</h2>
      <p class="global-panel-subtitle">Cada producto conserva su unidad: toneladas para Asfalto y metros cúbicos para Concreto y Agregados.</p>
      <div class="global-actions">
        <button type="button" class="global-button" onclick="window.print()"><i class="fas fa-print"></i> Imprimir / Guardar PDF</button>
      </div>
      <div class="global-table-wrap">
        <table class="table table-hover global-table">
          <thead>
            <tr>
              <th scope="col">Producto</th>
              <th scope="col" class="text-right">Cantidad</th>
              <th scope="col" class="text-right">Facturado (USD)</th>
              <th scope="col" class="text-right">Abonado (USD)</th>
              <th scope="col">Fuente</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($reporteGlobal['productos'] as $producto): ?>
            <tr>
              <th scope="row"><?php echo reporte_global_esc($producto['producto']); ?></th>
              <td class="text-right"><?php echo reporte_global_num($producto['cantidad'], $producto['unidad'] === 'ton' ? 2 : 3); ?> <span class="global-unit"><?php echo reporte_global_esc($producto['unidad']); ?></span></td>
              <td class="text-right">$ <?php echo reporte_global_num($producto['facturado_usd']); ?></td>
              <td class="text-right">$ <?php echo reporte_global_num($producto['abonado_usd']); ?></td>
              <td class="global-source"><?php echo reporte_global_esc($producto['fuente']); ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>
</main>
<footer class="concrete-footer">
  <div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong></p></div>
</footer>
</body>
</html>
