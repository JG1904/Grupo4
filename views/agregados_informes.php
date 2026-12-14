<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../bd/agregados_importador.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$acmPortalUrl = $esAdministrador ? 'acm_portal.php' : 'acm_portal.php';
$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$estructurasParticularesUrl = $esAdministrador
    ? 'agregados_estructuras_particulares.php'
    : '../views_usuario/agregados_estructuras_particulares.php';
$movimientosUrl = $esAdministrador
    ? 'agregados_movimientos.php'
    : '../views_usuario/agregados_movimientos.php';
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/agregados_informes.php');
    exit;
}

if (!isset($_SESSION['agregados_csrf'])) {
    $_SESSION['agregados_csrf'] = bin2hex(random_bytes(32));
}

function agregados_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function agregados_dinero($value)
{
    return number_format((float) $value, 2, ',', '.');
}

function agregados_usd($value)
{
    return '$ ' . agregados_dinero($value);
}

function agregados_m3($value)
{
    return number_format((float) $value, 3, ',', '.') . ' m³';
}

function agregados_informes_periodo($movement)
{
    $year = (int) ($movement['anio'] ?? 0);
    $month = (int) ($movement['mes'] ?? 0);
    if (!empty($movement['fecha']) && preg_match('/^(\d{4})-(\d{2})-/', (string) $movement['fecha'], $matches)) {
        $year = (int) $matches[1];
        $month = (int) $matches[2];
    }
    return array($year, $month);
}

$connection = (new cone())->connect();
$importador = new agregados_importador($connection);
$mensaje = '';
$tipoMensaje = 'info';

// Procesar importación
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['importar_agregados'])) {
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!hash_equals($_SESSION['agregados_csrf'], $csrf)) {
        $mensaje = 'La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.';
        $tipoMensaje = 'danger';
    } else {
        $uploads = array(
            'movimientos' => array('file' => isset($_FILES['archivo_movimientos']) ? $_FILES['archivo_movimientos'] : null, 'label' => 'libro de movimientos'),
            'apu' => array('file' => isset($_FILES['archivo_apu']) ? $_FILES['archivo_apu'] : null, 'label' => 'libro APU')
        );
        $validUploads = array();
        $uploadError = '';
        foreach ($uploads as $key => $uploadInfo) {
            $upload = $uploadInfo['file'];
            if ($upload === null) {
                continue;
            }
            if (!is_array($upload) || !isset($upload['error'])) {
                $uploadError = 'No se pudo verificar la carga del ' . $uploadInfo['label'] . '.';
                break;
            }
            if ((int) $upload['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ((int) $upload['error'] !== UPLOAD_ERR_OK) {
                $erroresCarga = array(
                    UPLOAD_ERR_INI_SIZE => 'supera el límite permitido por el servidor',
                    UPLOAD_ERR_FORM_SIZE => 'supera el límite permitido por el formulario',
                    UPLOAD_ERR_PARTIAL => 'se cargó parcialmente',
                    UPLOAD_ERR_NO_TMP_DIR => 'no tiene un directorio temporal disponible',
                    UPLOAD_ERR_CANT_WRITE => 'no se pudo guardar en el servidor',
                    UPLOAD_ERR_EXTENSION => 'fue bloqueado por el servidor'
                );
                $detalleError = isset($erroresCarga[(int) $upload['error']])
                    ? $erroresCarga[(int) $upload['error']]
                    : 'falló por un error desconocido';
                $uploadError = 'La carga del ' . $uploadInfo['label'] . ' ' . $detalleError . '.';
                break;
            }
            if (!isset($upload['tmp_name'], $upload['name'], $upload['size']) ||
                !is_uploaded_file($upload['tmp_name'])) {
                $uploadError = 'El ' . $uploadInfo['label'] . ' no es una carga válida.';
                break;
            }
            if (!in_array(strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)), array('xlsx', 'xlsm'), true)) {
                $uploadError = 'Solo se aceptan archivos .xlsx o .xlsm.';
                break;
            }
            if ((int) $upload['size'] > 20 * 1024 * 1024) {
                $uploadError = 'Cada archivo debe pesar como máximo 20 MB.';
                break;
            }
            $validUploads[$key] = $upload;
        }

        if ($uploadError !== '') {
            $mensaje = $uploadError;
            $tipoMensaje = 'danger';
        } elseif (count($validUploads) === 0) {
            $mensaje = 'Selecciona al menos el libro de movimientos o el APU.';
            $tipoMensaje = 'danger';
        } else {
            try {
                $movementUpload = isset($validUploads['movimientos']) ? $validUploads['movimientos'] : null;
                $apuUpload = isset($validUploads['apu']) ? $validUploads['apu'] : null;
                $result = $importador->importar(
                    $movementUpload === null ? null : $movementUpload['tmp_name'],
                    $movementUpload === null ? null : $movementUpload['name'],
                    $apuUpload === null ? null : $apuUpload['tmp_name'],
                    $apuUpload === null ? null : $apuUpload['name'],
                    isset($usuario['cedula']) ? (string) $usuario['cedula'] : '0'
                );
                $detallesImportados = array();
                if ($result['registros'] > 0) {
                    $detallesImportados[] = $result['registros'] . ' despachos';
                }
                if ($result['apus'] > 0) {
                    $detallesImportados[] = $result['apus'] . ' registros de APU';
                }
                $mensaje = 'Importación #' . $result['id'] . ' exitosa: ' . implode(' y ', $detallesImportados) . '.';
                $tipoMensaje = 'success';
                header('Location: agregados_informes.php?lote=' . rawurlencode((string) $result['id']) . '&msg=ok');
                exit;
            } catch (Throwable $e) {
                $mensaje = 'Error al importar: ' . $e->getMessage();
                $tipoMensaje = 'danger';
            }
        }
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'ok') {
    $mensaje = 'Importación completada y registrada exitosamente.';
    $tipoMensaje = 'success';
}

// Consultar lotes importados
$importaciones = $importador->obtenerImportaciones();
$selectedImport = isset($_GET['lote']) && is_string($_GET['lote']) ? trim($_GET['lote']) : '';
if ($selectedImport === '' && count($importaciones) > 0) {
    $selectedImport = (string) $importaciones[0]['id'];
}

$tab = isset($_GET['tab']) ? trim($_GET['tab']) : 'despachos';
$mesFilter = isset($_GET['mes']) && $_GET['mes'] !== '' ? (int) $_GET['mes'] : 0;
$materialFilter = isset($_GET['material']) ? trim($_GET['material']) : '';
$clienteFilter = isset($_GET['cliente']) ? trim($_GET['cliente']) : '';

$datos = array('movimientos' => array(), 'apus' => array());
if ($selectedImport !== '') {
    try {
        $datos = $importador->obtenerDatosImportacion((int) $selectedImport, array(
            'mes' => $mesFilter,
            'material' => $materialFilter,
            'cliente' => $clienteFilter
        ));
    } catch (Throwable $e) {
        $mensaje = 'Error al consultar la importación: ' . $e->getMessage();
        $tipoMensaje = 'danger';
    }
}

$crucesExcluidos = 0;
$movimientosIncluidos = array();
foreach ($datos['movimientos'] as $movimiento) {
    if (agregados_importador::esMovimientoCruce($movimiento)) {
        $crucesExcluidos++;
        continue;
    }
    $movimientosIncluidos[] = $movimiento;
}
$datos['movimientos'] = $movimientosIncluidos;

// Calcular KPIs
$kpis = array(
    'volumen_total' => 0.0,
    'monto_facturado' => 0.0,
    'monto_abonado' => 0.0,
    'saldo_pendiente' => 0.0,
    'costo_produccion' => 0.0,
    'volumen_con_estructura' => 0.0,
    'volumen_pendiente' => 0.0,
    'facturado_con_estructura' => 0.0,
    'facturado_agregado' => 0.0,
    'utilidad_estimada' => 0.0,
    'total_viajes' => 0
);

// Mapas de materiales y clientes para filtros dinámicos
$materialesDisponibles = array();
$clientesDisponibles = array();
$clienteBalances = array();

$apuPorMaterialPrecio = agregados_importador::indexarEstructurasApu($datos['apus']);

foreach ($datos['movimientos'] as $movementIndex => $mov) {
    $vol = (float) ($mov['cantidad'] ?? 0);
    $fact = (float) ($mov['monto_despacho'] ?? 0);
    $abono = (float) ($mov['monto_abono'] ?? 0);
    $saldo = (float) ($mov['por_cancelar'] ?? ($fact - $abono));
    $mat = agregados_importador::normalizarMaterial($mov['material'] ?? '');
    $materialCategory = agregados_importador::categoriaMovimientoAgregado($mov['material'] ?? '');
    $cli = trim($mov['cliente']);
    list($year, $month) = agregados_informes_periodo($mov);
    $precio = (float) ($mov['precio_unitario'] ?? 0);
    if ($precio <= 0 && $vol > 0 && $fact > 0) {
        $precio = $fact / $vol;
    }
    $matchApu = $materialCategory === 'agregado'
        ? agregados_importador::buscarEstructuraApu($apuPorMaterialPrecio, $mat, $precio)
        : array('estado' => $materialCategory, 'estructura' => null);
    $apuAsignado = $matchApu['estructura'];
    if ($apuAsignado !== null && $vol <= 0) {
        $apuAsignado = null;
        $matchApu['estado'] = 'pendiente';
    }
    $costoUnitario = $apuAsignado !== null
        ? (float) $apuAsignado['costo_total_m3'] - (float) ($apuAsignado['costo_utilidad'] ?? 0)
        : null;
    if ($costoUnitario !== null && $costoUnitario <= 0) {
        $apuAsignado = null;
        $costoUnitario = null;
        $matchApu['estado'] = 'pendiente';
    }
    $mov['_categoria_agregado'] = $materialCategory;
    $mov['_estado_estructura'] = $materialCategory === 'transporte'
        ? 'Transporte separado'
        : ($materialCategory === 'no_agregado'
            ? 'No aplica · no agregado'
            : ($apuAsignado !== null
                ? 'Asignada'
                : ($matchApu['estado'] === 'ambigua' ? 'Ambigua' : 'Pendiente')));
    $mov['_costo_unitario'] = $costoUnitario;
    $mov['_costo_asignado'] = $costoUnitario !== null && $vol > 0 ? $vol * $costoUnitario : null;
    $datos['movimientos'][$movementIndex] = $mov;

    if ($materialCategory === 'agregado') {
        $kpis['volumen_total'] += $vol;
        $kpis['facturado_agregado'] += $fact;
        $kpis['total_viajes']++;
    }
    $kpis['monto_facturado'] += $fact;
    $kpis['monto_abonado'] += $abono;
    $kpis['saldo_pendiente'] += $saldo;

    if ($materialCategory === 'agregado' && $mov['_costo_asignado'] !== null) {
        $kpis['costo_produccion'] += $mov['_costo_asignado'];
        $kpis['volumen_con_estructura'] += $vol;
        $kpis['facturado_con_estructura'] += $fact;
    } elseif ($materialCategory === 'agregado') {
        $kpis['volumen_pendiente'] += $vol;
    }

    if ($materialCategory === 'agregado' && $mat !== '') $materialesDisponibles[$mat] = true;
    if ($cli !== '') {
        $clientesDisponibles[$cli] = true;
        if (!isset($clienteBalances[$cli])) {
            $clienteBalances[$cli] = array(
                'cliente' => $cli,
                'viajes' => 0,
                'volumen' => 0.0,
                'facturado' => 0.0,
                'abonado' => 0.0,
                'saldo' => 0.0
            );
        }
        if ($materialCategory === 'agregado') {
            $clienteBalances[$cli]['viajes']++;
            $clienteBalances[$cli]['volumen'] += $vol;
        }
        $clienteBalances[$cli]['facturado'] += $fact;
        $clienteBalances[$cli]['abonado'] += $abono;
        $clienteBalances[$cli]['saldo'] += $saldo;
    }
}

$kpis['utilidad_estimada'] = $kpis['facturado_con_estructura'] - $kpis['costo_produccion'];
$margenPct = $kpis['facturado_con_estructura'] > 0 ? ($kpis['utilidad_estimada'] / $kpis['facturado_con_estructura']) * 100 : 0;

// Exportación CSV
if (isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="despachos_agregados_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
    fputcsv($out, array('Fecha', 'Mes', 'Boleta', 'Cliente', 'Material', 'Categoría', 'Placas', 'Cantidad (m3)', 'P.U ($)', 'Facturado ($)', 'Abono ($)', 'Por Cancelar ($)', 'Tasa', 'Monto Bs.', 'Banco', 'Referencia', 'Observacion'), ';');
    foreach ($datos['movimientos'] as $m) {
        fputcsv($out, array(
            $m['fecha'], $m['mes_nombre'], $m['boleta'], $m['cliente'], $m['material'], $m['_categoria_agregado'],
            $m['placas'], $m['cantidad'], $m['precio_unitario'], $m['monto_despacho'],
            $m['monto_abono'], $m['por_cancelar'], $m['tasa'], $m['monto_bs'],
            $m['banco'], $m['referencia'], $m['observacion']
        ), ';');
    }
    fclose($out);
    exit;
}

ksort($materialesDisponibles);
ksort($clientesDisponibles);
uasort($clienteBalances, function($a, $b) {
    return $b['facturado'] <=> $a['facturado'];
});
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Informes de Agregados | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <script src="../plugins/jQuery/jquery.min.js"></script>
  <style>
    .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
    .kpi-card { background: #fff; padding: 20px; border-radius: 8px; border-left: 4px solid #1a73e8; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
    .kpi-card.success { border-left-color: #28a745; }
    .kpi-card.warning { border-left-color: #ffc107; }
    .kpi-card.danger { border-left-color: #dc3545; }
    .kpi-card.purple { border-left-color: #6f42c1; }
    .kpi-label { font-size: 13px; color: #6c757d; font-weight: 600; text-transform: uppercase; margin-bottom: 6px; }
    .kpi-value { font-size: 24px; font-weight: 700; color: #212529; margin-bottom: 4px; }
    .kpi-sub { font-size: 12px; color: #868e96; }
    .nav-tabs-acm { border-bottom: 2px solid #dee2e6; margin-bottom: 20px; }
    .nav-tabs-acm .nav-link { font-weight: 600; color: #495057; border: none; border-bottom: 3px solid transparent; padding: 12px 20px; }
    .nav-tabs-acm .nav-link:hover { border-bottom-color: #adb5bd; }
    .nav-tabs-acm .nav-link.active { color: #783e46; border-bottom-color: #783e46; background: transparent; }
    .table-agregados { font-size: 13px; }
    .table-agregados th { background: #f8f9fa; color: #495057; font-weight: 700; white-space: nowrap; }
    .badge-saldo { font-size: 12px; padding: 4px 8px; }
    .search-box { max-width: 300px; }
  </style>
</head>
<body>

<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo agregados_escape($acmPortalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Módulo Agregados ACM</strong><small>Asfaltos-Concretos Manto 2016, C.A.</small></span>
    </a>
    <nav aria-label="Navegación del módulo ACM">
      <a href="concreto_movimientos.php"><i class="fas fa-cube" aria-hidden="true"></i> Concreto ACM</a>
      <a href="<?php echo agregados_escape($estructurasParticularesUrl); ?>"><i class="fas fa-layer-group" aria-hidden="true"></i> Estructura de costos</a>
      <a href="<?php echo agregados_escape($acmPortalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a href="<?php echo agregados_escape($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a href="<?php echo agregados_escape($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Cerrar sesión</a>
    </nav>
  </div>
</header>

<main class="container concrete-page">
  <div class="concrete-heading">
    <div>
      <p class="concrete-eyebrow">Control y análisis operativo</p>
      <h1>Gestión de Agregados y Estructuras de Costo (APU)</h1>
      <p>Control de despachos, cobranzas, precios unitarios y análisis de rentabilidad mensual y semestral.</p>
    </div>
  </div>

  <?php if ($mensaje !== ''): ?>
    <div class="alert alert-<?php echo agregados_escape($tipoMensaje); ?>" role="alert">
      <?php echo agregados_escape($mensaje); ?>
    </div>
  <?php endif; ?>
  <?php if (count($importaciones) > 0): ?>
    <div class="alert alert-info" role="note">
      <?php echo (int) $crucesExcluidos; ?> filas con “CRUCE” excluidas del informe, saldos, rentabilidad y CSV.
      <a href="<?php echo agregados_escape($movimientosUrl . '?lote=' . rawurlencode($selectedImport) . '&clasificacion=cruce'); ?>">Revisar el detalle de cruces</a>.
    </div>
  <?php endif; ?>

  <!-- Panel de Carga de Libros Excel -->
  <section class="concrete-panel" aria-labelledby="import-title">
    <div class="concrete-panel-heading">
      <div>
        <p class="concrete-eyebrow">Cargar nueva versión</p>
        <h2 id="import-title">Importar archivos de agregados</h2>
      </div>
      <span class="concrete-badge">Las versiones importadas se conservan</span>
    </div>
    <p class="concrete-help">Puedes subir la macro mensual con la hoja <strong>MACRO</strong> o <strong>DESPACHOS-COBROS</strong>, el libro de <strong>Precios Unitarios / APU Semestral</strong>, o ambos. El otro libro se puede importar después por separado.</p>
    <form method="post" enctype="multipart/form-data" class="concrete-upload-form">
      <input type="hidden" name="csrf" value="<?php echo agregados_escape($_SESSION['agregados_csrf']); ?>">
      <label>
        <span>Macro de Despachos (.xlsm o .xlsx) (opcional)</span>
        <input type="file" name="archivo_movimientos" accept=".xlsm,.xlsx">
      </label>
      <label>
        <span>Estructuras de Costo / APU Semestre (.xlsx o .xlsm) (opcional)</span>
        <input type="file" name="archivo_apu" accept=".xlsx,.xlsm">
      </label>
      <button class="btn concrete-button" type="submit" name="importar_agregados" value="1">
        <i class="fas fa-file-import" aria-hidden="true"></i> Importar datos de agregados
      </button>
    </form>
  </section>

  <?php if (count($importaciones) > 0): ?>
    <!-- Filtros de Consulta -->
    <section class="concrete-panel mb-4" aria-labelledby="filter-title">
      <div class="concrete-panel-heading">
        <div>
          <p class="concrete-eyebrow">Exploración</p>
          <h2 id="filter-title">Filtros y Períodos</h2>
        </div>
        <div class="concrete-heading-actions">
          <a class="btn concrete-export" href="?lote=<?php echo rawurlencode($selectedImport); ?>&tab=<?php echo rawurlencode($tab); ?>&mes=<?php echo rawurlencode((string)$mesFilter); ?>&material=<?php echo rawurlencode($materialFilter); ?>&cliente=<?php echo rawurlencode($clienteFilter); ?>&exportar=csv">
            <i class="fas fa-file-csv" aria-hidden="true"></i> Exportar a CSV
          </a>
          <button class="btn btn-outline-secondary" onclick="window.print()">
            <i class="fas fa-print" aria-hidden="true"></i> Imprimir informe
          </button>
        </div>
      </div>

      <form method="get" class="concrete-filter-grid">
        <input type="hidden" name="tab" value="<?php echo agregados_escape($tab); ?>">
        <div class="row w-100">
          <div class="col-md-3 mb-2">
            <label class="w-100"><strong>Versión importada:</strong>
              <select name="lote" class="form-control" onchange="this.form.submit()">
                <?php foreach ($importaciones as $b): ?>
                  <option value="<?php echo (int) $b['id']; ?>" <?php echo (string) $b['id'] === $selectedImport ? 'selected' : ''; ?>>
                    #<?php echo (int) $b['id']; ?> ·
                    <?php
                    $fuentesLote = array();
                    if (!empty($b['archivo_movimientos'])) {
                        $fuentesLote[] = 'Movimientos: ' . $b['archivo_movimientos'];
                    }
                    if (!empty($b['archivo_apu'])) {
                        $fuentesLote[] = 'APU: ' . $b['archivo_apu'];
                    }
                    echo agregados_escape(implode(' + ', $fuentesLote));
                    ?> (<?php echo date('d/m/Y', strtotime($b['fecha_carga'])); ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
          <div class="col-md-3 mb-2">
            <label class="w-100"><strong>Mes:</strong>
              <select name="mes" class="form-control" onchange="this.form.submit()">
                <option value="">Todos los meses</option>
                <?php foreach (array(1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre') as $num => $nombre): ?>
                  <option value="<?php echo $num; ?>" <?php echo $mesFilter === $num ? 'selected' : ''; ?>><?php echo $nombre; ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
          <div class="col-md-3 mb-2">
            <label class="w-100"><strong>Material:</strong>
              <select name="material" class="form-control" onchange="this.form.submit()">
                <option value="">Todos los materiales</option>
                <?php foreach (array_keys($materialesDisponibles) as $mat): ?>
                  <option value="<?php echo agregados_escape($mat); ?>" <?php echo $materialFilter === $mat ? 'selected' : ''; ?>><?php echo agregados_escape($mat); ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
          <div class="col-md-3 mb-2">
            <label class="w-100"><strong>Cliente:</strong>
              <input type="text" name="cliente" class="form-control" placeholder="Buscar cliente..." value="<?php echo agregados_escape($clienteFilter); ?>">
            </label>
          </div>
        </div>
      </form>
    </section>

    <!-- Tarjetas de KPIs -->
    <div class="kpi-grid">
      <div class="kpi-card">
        <div class="kpi-label"><i class="fas fa-cubes text-primary" aria-hidden="true"></i> Volumen Despachado</div>
        <div class="kpi-value"><?php echo agregados_m3($kpis['volumen_total']); ?></div>
        <div class="kpi-sub"><?php echo number_format($kpis['total_viajes'], 0, ',', '.'); ?> despachos de agregados</div>
      </div>
      <div class="kpi-card success">
        <div class="kpi-label"><i class="fas fa-file-invoice-dollar text-success" aria-hidden="true"></i> Total Facturado</div>
        <div class="kpi-value text-success"><?php echo agregados_usd($kpis['monto_facturado']); ?></div>
        <div class="kpi-sub">Todos los conceptos del lote</div>
      </div>
      <div class="kpi-card purple">
        <div class="kpi-label"><i class="fas fa-hand-holding-usd text-purple" aria-hidden="true"></i> Total Cobrado / Abonos</div>
        <div class="kpi-value" style="color: #6f42c1;"><?php echo agregados_usd($kpis['monto_abonado']); ?></div>
        <div class="kpi-sub">Todos los conceptos · <?php echo $kpis['monto_facturado'] > 0 ? number_format(($kpis['monto_abonado'] / $kpis['monto_facturado']) * 100, 1, ',', '.') : 0; ?>% recaudado</div>
      </div>
      <div class="kpi-card danger">
        <div class="kpi-label"><i class="fas fa-exclamation-circle text-danger" aria-hidden="true"></i> Cuentas por Cobrar</div>
        <div class="kpi-value text-danger"><?php echo agregados_usd($kpis['saldo_pendiente']); ?></div>
        <div class="kpi-sub">Saldo pendiente por cobrar</div>
      </div>
      <div class="kpi-card warning">
        <div class="kpi-label"><i class="fas fa-tools text-warning" aria-hidden="true"></i> Costo de Producción</div>
        <div class="kpi-value text-warning"><?php echo agregados_usd($kpis['costo_produccion']); ?></div>
        <div class="kpi-sub">Solo despachos con estructura · pendientes <?php echo agregados_m3($kpis['volumen_pendiente']); ?></div>
      </div>
      <div class="kpi-card success">
        <div class="kpi-label"><i class="fas fa-chart-line text-success" aria-hidden="true"></i> Utilidad Estimada</div>
        <div class="kpi-value text-success"><?php echo agregados_usd($kpis['utilidad_estimada']); ?></div>
        <div class="kpi-sub">Solo despachos con estructura · margen <?php echo number_format($margenPct, 1, ',', '.'); ?>%</div>
      </div>
    </div>

    <!-- Pestañas de Navegación del Módulo -->
    <ul class="nav nav-tabs nav-tabs-acm" role="tablist">
      <li class="nav-item">
        <a class="nav-link <?php echo $tab === 'despachos' ? 'active' : ''; ?>" href="?lote=<?php echo rawurlencode($selectedImport); ?>&tab=despachos&mes=<?php echo rawurlencode((string)$mesFilter); ?>&material=<?php echo rawurlencode($materialFilter); ?>&cliente=<?php echo rawurlencode($clienteFilter); ?>">
          <i class="fas fa-truck-moving" aria-hidden="true"></i> Despachos y Cobranzas (<?php echo count($datos['movimientos']); ?>)
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $tab === 'apu' ? 'active' : ''; ?>" href="?lote=<?php echo rawurlencode($selectedImport); ?>&tab=apu&mes=<?php echo rawurlencode((string)$mesFilter); ?>&material=<?php echo rawurlencode($materialFilter); ?>&cliente=<?php echo rawurlencode($clienteFilter); ?>">
          <i class="fas fa-calculator" aria-hidden="true"></i> Estructuras de Costos (APU)
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $tab === 'rentabilidad' ? 'active' : ''; ?>" href="?lote=<?php echo rawurlencode($selectedImport); ?>&tab=rentabilidad&mes=<?php echo rawurlencode((string)$mesFilter); ?>&material=<?php echo rawurlencode($materialFilter); ?>&cliente=<?php echo rawurlencode($clienteFilter); ?>">
          <i class="fas fa-chart-pie" aria-hidden="true"></i> Rentabilidad por Material
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $tab === 'clientes' ? 'active' : ''; ?>" href="?lote=<?php echo rawurlencode($selectedImport); ?>&tab=clientes&mes=<?php echo rawurlencode((string)$mesFilter); ?>&material=<?php echo rawurlencode($materialFilter); ?>&cliente=<?php echo rawurlencode($clienteFilter); ?>">
          <i class="fas fa-users" aria-hidden="true"></i> Balance de Clientes (<?php echo count($clienteBalances); ?>)
        </a>
      </li>
    </ul>

    <!-- Contenido de las pestañas -->
    <?php if ($tab === 'despachos'): ?>
      <!-- PESTAÑA 1: DESPACHOS Y COBRANZAS -->
      <section class="concrete-panel">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
          <h4 class="mb-0">Listado de Despachos y Abonos</h4>
          <input type="text" id="tablaSearch" class="form-control search-box" placeholder="Filtrar en tabla...">
        </div>
        <div class="table-responsive">
          <table class="table table-bordered table-striped table-hover table-agregados" id="tablaDespachos">
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Mes</th>
                <th>Boleta</th>
                <th>Cliente</th>
                <th>Material</th>
                <th>Categoría</th>
                <th>Placas</th>
                <th class="text-right">Volumen (m³)</th>
                <th class="text-right">P.U ($)</th>
                <th class="text-right">Facturado ($)</th>
                <th class="text-right">Abono ($)</th>
                <th class="text-right">Por Cancelar ($)</th>
                <th class="text-right">Tasa BCV</th>
                <th>Banco / Ref</th>
                <th>Observación</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($datos['movimientos']) === 0): ?>
                <tr><td colspan="15" class="text-center text-muted py-4">No se encontraron movimientos con los filtros seleccionados.</td></tr>
              <?php else: ?>
                <?php foreach ($datos['movimientos'] as $m): ?>
                  <?php
                  $categoryLabels = array(
                      'agregado' => 'Agregado',
                      'transporte' => 'Transporte',
                      'no_agregado' => 'No agregado'
                  );
                  ?>
                  <tr>
                    <td><?php echo $m['fecha'] ? date('d/m/Y', strtotime($m['fecha'])) : '—'; ?></td>
                    <td><span class="badge badge-light border"><?php echo agregados_escape($m['mes_nombre'] ?: '—'); ?></span></td>
                    <td><strong><?php echo agregados_escape($m['boleta'] ?: '—'); ?></strong></td>
                    <td><?php echo agregados_escape($m['cliente'] ?: '—'); ?></td>
                    <td><span class="badge badge-info"><?php echo agregados_escape($m['material']); ?></span></td>
                    <td><?php echo agregados_escape($categoryLabels[$m['_categoria_agregado']] ?? 'No agregado'); ?></td>
                    <td><code><?php echo agregados_escape($m['placas'] ?: '—'); ?></code></td>
                    <td class="text-right font-weight-bold"><?php echo $m['cantidad'] !== null ? number_format((float)$m['cantidad'], 3, ',', '.') : '—'; ?></td>
                    <td class="text-right"><?php echo $m['precio_unitario'] !== null ? '$ ' . number_format((float)$m['precio_unitario'], 2, ',', '.') : '—'; ?></td>
                    <td class="text-right font-weight-bold text-success"><?php echo $m['monto_despacho'] !== null ? '$ ' . number_format((float)$m['monto_despacho'], 2, ',', '.') : '—'; ?></td>
                    <td class="text-right text-primary"><?php echo $m['monto_abono'] !== null && (float)$m['monto_abono'] > 0 ? '$ ' . number_format((float)$m['monto_abono'], 2, ',', '.') : '—'; ?></td>
                    <td class="text-right font-weight-bold <?php echo (float)($m['por_cancelar'] ?? 0) > 0 ? 'text-danger' : 'text-muted'; ?>">
                      <?php echo (float)($m['por_cancelar'] ?? 0) > 0 ? '$ ' . number_format((float)$m['por_cancelar'], 2, ',', '.') : '0,00'; ?>
                    </td>
                    <td class="text-right"><?php echo (float)($m['tasa'] ?? 0) > 0 ? number_format((float)$m['tasa'], 2, ',', '.') : '—'; ?></td>
                    <td>
                      <small>
                        <?php echo agregados_escape($m['banco'] ?: ''); ?>
                        <?php echo $m['referencia'] ? ' Ref: ' . agregados_escape($m['referencia']) : ''; ?>
                      </small>
                    </td>
                    <td><small class="text-muted"><?php echo agregados_escape($m['observacion'] ?: '—'); ?></small></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

    <?php elseif ($tab === 'apu'): ?>
      <!-- PESTAÑA 2: ESTRUCTURA DE COSTOS Y APU -->
      <section class="concrete-panel">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4 class="mb-0">Análisis de Precios Unitarios (APU) por Metro Cúbico ($/m³)</h4>
          <span class="text-muted small">Estructura canónica de costos de extracción, molienda y comercialización</span>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered table-striped table-hover table-agregados">
            <thead>
              <tr>
                <th>Material</th>
                <th>Mes</th>
                <th class="text-right">Insumos</th>
                <th class="text-right">Maquinaria</th>
                <th class="text-right">Mano Obra</th>
                <th class="text-right">Fondos Oper.</th>
                <th class="text-right">Imp. Explot.</th>
                <th class="text-right">Guía Circ.</th>
                <th class="text-right">Minas Lara</th>
                <th class="text-right">Royalty</th>
                <th class="text-right">Transp. Granzón</th>
                <th class="text-right">Piedra Papa</th>
                <th class="text-right">Gasoil</th>
                <th class="text-right">Administración</th>
                <th class="text-right">Utilidad APU</th>
                <th class="text-right table-warning font-weight-bold">Costo/m³</th>
                <th class="text-right table-success font-weight-bold">P.U. Venta ($)</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($datos['apus']) === 0): ?>
                <tr><td colspan="17" class="text-center text-muted py-4">No hay estructuras de APU disponibles.</td></tr>
              <?php else: ?>
                <?php foreach ($datos['apus'] as $apu): ?>
                  <tr>
                    <td><strong><?php echo agregados_escape($apu['material']); ?></strong></td>
                    <td><span class="badge badge-light border"><?php echo agregados_escape($apu['mes']); ?></span></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_insumos']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_maquinaria']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_mano_obra']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_fondos_operaciones']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_impuesto_explotacion']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_guia_circulacion']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_minas_lara']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero((float)$apu['costo_royalty_adelto'] + (float)$apu['costo_royalty_lavador']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_transporte_granzon']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_transporte_piedra_papa']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_gasoil']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_administracion']); ?></td>
                    <td class="text-right"><?php echo agregados_dinero($apu['costo_utilidad']); ?></td>
                    <td class="text-right table-warning font-weight-bold"><?php echo agregados_usd($apu['costo_total_m3']); ?></td>
                    <td class="text-right table-success font-weight-bold"><?php echo agregados_usd($apu['precio_unitario']); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

    <?php elseif ($tab === 'rentabilidad'): ?>
      <!-- PESTAÑA 3: RESUMEN DE RENTABILIDAD POR MATERIAL -->
      <section class="concrete-panel">
        <h4 class="mb-3">Rentabilidad Operativa por Material</h4>
        <p class="text-muted">Solo se consideran materiales clasificados como agregados. Fletes, Gasoil, RC-250 y Cemento Tipo I se excluyen del volumen y la rentabilidad por agregado. Los costos requieren coincidencia de material y P.U. con una estructura APU global única; la partida “Utilidad APU” se excluye del costo estimado. Los saldos financieros conservan todos los conceptos.</p>
        <?php
        $resumenMateriales = array();
        foreach ($datos['movimientos'] as $mov) {
            if (($mov['_categoria_agregado'] ?? '') !== 'agregado') {
                continue;
            }
            $mat = agregados_importador::normalizarMaterial($mov['material'] ?? '');
            $vol = (float) ($mov['cantidad'] ?? 0);
            $fact = (float) ($mov['monto_despacho'] ?? 0);
            if (!isset($resumenMateriales[$mat])) {
                $resumenMateriales[$mat] = array(
                    'material' => $mat,
                    'viajes' => 0,
                    'volumen' => 0.0,
                    'facturado' => 0.0,
                    'volumen_asignado' => 0.0,
                    'volumen_pendiente' => 0.0,
                    'facturado_asignado' => 0.0,
                    'costo_total' => 0.0,
                    'utilidad' => 0.0
                );
            }
            $resumenMateriales[$mat]['viajes']++;
            $resumenMateriales[$mat]['volumen'] += $vol;
            $resumenMateriales[$mat]['facturado'] += $fact;
            if ($mov['_costo_asignado'] !== null) {
                $resumenMateriales[$mat]['volumen_asignado'] += $vol;
                $resumenMateriales[$mat]['facturado_asignado'] += $fact;
                $resumenMateriales[$mat]['costo_total'] += $mov['_costo_asignado'];
            } else {
                $resumenMateriales[$mat]['volumen_pendiente'] += $vol;
            }
        }
        foreach ($resumenMateriales as &$rm) {
            $rm['costo_unitario'] = $rm['volumen_asignado'] > 0
                ? $rm['costo_total'] / $rm['volumen_asignado']
                : null;
            $rm['utilidad'] = $rm['facturado_asignado'] - $rm['costo_total'];
            $rm['margen_pct'] = $rm['facturado_asignado'] > 0
                ? ($rm['utilidad'] / $rm['facturado_asignado']) * 100
                : 0;
        }
        unset($rm);
        uasort($resumenMateriales, function($a, $b) { return $b['facturado'] <=> $a['facturado']; });
        ?>
        <div class="table-responsive">
          <table class="table table-bordered table-striped table-hover table-agregados">
            <thead>
              <tr>
                <th>Material</th>
                <th class="text-right">Viajes</th>
                <th class="text-right">Volumen total (m³)</th>
                <th class="text-right">Volumen con estructura (m³)</th>
                <th class="text-right">Pendiente (m³)</th>
                <th class="text-right">Costo promedio asignado ($/m³)</th>
                <th class="text-right">Total Facturado ($)</th>
                <th class="text-right">Facturado asignado ($)</th>
                <th class="text-right">Costo de producción ($)</th>
                <th class="text-right">Utilidad estimada asignada ($)</th>
                <th class="text-right">Margen asignado (%)</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($resumenMateriales as $rm): ?>
                <tr>
                  <td><strong><?php echo agregados_escape($rm['material']); ?></strong></td>
                  <td class="text-right"><?php echo $rm['viajes']; ?></td>
                  <td class="text-right"><?php echo agregados_m3($rm['volumen']); ?></td>
                  <td class="text-right"><?php echo agregados_m3($rm['volumen_asignado']); ?></td>
                  <td class="text-right"><?php echo agregados_m3($rm['volumen_pendiente']); ?></td>
                  <td class="text-right"><?php echo $rm['costo_unitario'] === null ? '—' : agregados_usd($rm['costo_unitario']); ?></td>
                  <td class="text-right font-weight-bold text-success"><?php echo agregados_usd($rm['facturado']); ?></td>
                  <td class="text-right"><?php echo agregados_usd($rm['facturado_asignado']); ?></td>
                  <td class="text-right text-warning"><?php echo agregados_usd($rm['costo_total']); ?></td>
                  <td class="text-right font-weight-bold <?php echo $rm['utilidad'] >= 0 ? 'text-primary' : 'text-danger'; ?>">
                    <?php echo agregados_usd($rm['utilidad']); ?>
                  </td>
                  <td class="text-right font-weight-bold <?php echo $rm['margen_pct'] >= 15 ? 'text-success' : 'text-warning'; ?>">
                    <?php echo number_format($rm['margen_pct'], 1, ',', '.'); ?>%
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr class="table-dark font-weight-bold">
                <td>TOTALES</td>
                <td class="text-right"><?php echo $kpis['total_viajes']; ?></td>
                <td class="text-right"><?php echo agregados_m3($kpis['volumen_total']); ?></td>
                <td class="text-right"><?php echo agregados_m3($kpis['volumen_con_estructura']); ?></td>
                <td class="text-right"><?php echo agregados_m3($kpis['volumen_pendiente']); ?></td>
                <td>—</td>
                <td class="text-right"><?php echo agregados_usd($kpis['facturado_agregado']); ?></td>
                <td class="text-right"><?php echo agregados_usd($kpis['facturado_con_estructura']); ?></td>
                <td class="text-right"><?php echo agregados_usd($kpis['costo_produccion']); ?></td>
                <td class="text-right"><?php echo agregados_usd($kpis['utilidad_estimada']); ?></td>
                <td class="text-right"><?php echo number_format($margenPct, 1, ',', '.'); ?>%</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </section>

    <?php elseif ($tab === 'clientes'): ?>
      <!-- PESTAÑA 4: BALANCE DE CLIENTES -->
      <section class="concrete-panel">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4 class="mb-0">Estado de Cuenta y Saldos por Cliente</h4>
          <input type="text" id="clienteSearch" class="form-control search-box" placeholder="Buscar cliente en balance...">
        </div>
        <p class="text-muted">Facturado, abonado y saldo conservan todos los conceptos del lote; viajes y volumen cuentan únicamente despachos de agregados.</p>
        <div class="table-responsive">
          <table class="table table-bordered table-striped table-hover table-agregados" id="tablaClientes">
            <thead>
              <tr>
                <th>Cliente</th>
                <th class="text-right">Despachos de agregados</th>
                <th class="text-right">Volumen de agregados (m³)</th>
                <th class="text-right">Facturado ($)</th>
                <th class="text-right">Abonado ($)</th>
                <th class="text-right">Saldo Pendiente ($)</th>
                <th class="text-center">Estado</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($clienteBalances as $cb): ?>
                <tr>
                  <td><strong><?php echo agregados_escape($cb['cliente']); ?></strong></td>
                  <td class="text-right"><?php echo $cb['viajes']; ?></td>
                  <td class="text-right"><?php echo agregados_m3($cb['volumen']); ?></td>
                  <td class="text-right font-weight-bold"><?php echo agregados_usd($cb['facturado']); ?></td>
                  <td class="text-right text-success"><?php echo agregados_usd($cb['abonado']); ?></td>
                  <td class="text-right font-weight-bold <?php echo $cb['saldo'] > 0.01 ? 'text-danger' : 'text-muted'; ?>">
                    <?php echo agregados_usd(max(0, $cb['saldo'])); ?>
                  </td>
                  <td class="text-center">
                    <?php if ($cb['saldo'] > 0.01): ?>
                      <span class="badge badge-danger badge-saldo">Por Cobrar</span>
                    <?php else: ?>
                      <span class="badge badge-success badge-saldo">Al Día</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>

  <?php else: ?>
    <div class="alert alert-info py-4 text-center">
      <h5><i class="fas fa-info-circle"></i> No hay importaciones de agregados registradas todavía.</h5>
      <p>Sube el archivo de macro de despachos y el archivo de estructura de costos (APU) para comenzar.</p>
    </div>
  <?php endif; ?>
</main>

<footer class="concrete-footer">
  <div class="container">
    &copy; <?php echo date('Y'); ?> Ingeniería Grupo 4 · ACM (Asfaltos-Concretos Manto 2016, C.A.)
  </div>
</footer>

<script>
  $(document).ready(function() {
    $('#tablaSearch').on('keyup', function() {
      var value = $(this).val().toLowerCase();
      $('#tablaDespachos tbody tr').filter(function() {
        $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
      });
    });

    $('#clienteSearch').on('keyup', function() {
      var value = $(this).val().toLowerCase();
      $('#tablaClientes tbody tr').filter(function() {
        $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
      });
    });
  });
</script>

</body>
</html>
