<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/agregados_importador.php';
require_once __DIR__ . '/../vendor/autoload.php';

$sesion = new sesion();
$sesion->sesion();

$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/comparacion_semestres.php');
    exit;
}

$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$concretoUrl = $esAdministrador ? 'acm_dashboard.php' : '../views_usuario/acm_dashboard.php';
$agregadosUrl = $esAdministrador ? 'agregados_dashboard.php' : '../views_usuario/agregados_dashboard.php';
$asfaltoUrl = $esAdministrador ? 'asfalto_dashboard.php' : '../views_usuario/asfalto_dashboard.php';
$historico = require __DIR__ . '/../bd/semestre_comparacion_datos.php';

function comp_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function comp_dinero($value)
{
    return '$ ' . number_format((float) $value, 2, ',', '.');
}

function comp_m3($value)
{
    return number_format((float) $value, 3, ',', '.') . ' m³';
}

function comp_toneladas($value)
{
    return number_format((float) $value, 2, ',', '.') . ' t';
}

function comp_numero($value)
{
    return number_format((float) $value, 2, ',', '.');
}

function comp_json($value)
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
}

function comp_cargar_resumen_asfalto($ruta, $nombreHoja, $filaTotalVolumen, $filaInicioMezclas, $filaFinMezclas, $filaTotalFacturacion, $filaInicioEmpresas, $filaFinEmpresas)
{
    if (!is_file($ruta)) {
        throw new RuntimeException('No se encontró el documento en uploads/asfalto.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $libro->getSheetByName($nombreHoja);
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la hoja "' . $nombreHoja . '".');
    }

    $leerNumero = function ($celda) use ($hoja) {
        $valor = $hoja->getCell($celda)->getCalculatedValue();
        if (!is_numeric($valor)) {
            throw new RuntimeException('El valor de ' . $celda . ' no es numérico.');
        }

        return (float) $valor;
    };

    $volumen = $leerNumero('J' . $filaTotalVolumen);
    $facturacion = $leerNumero('J' . $filaTotalFacturacion);
    $volumenMensual = 0.0;
    $facturacionMensual = 0.0;
    foreach (array('C', 'D', 'E', 'F', 'G', 'H', 'I') as $columna) {
        $volumenMensual += $leerNumero($columna . $filaTotalVolumen);
        $facturacionMensual += $leerNumero($columna . $filaTotalFacturacion);
    }
    if (abs($volumenMensual - $volumen) > 0.01) {
        throw new RuntimeException('Los volúmenes mensuales no coinciden con el total semestral.');
    }
    if (abs($facturacionMensual - $facturacion) > 0.01) {
        throw new RuntimeException('La facturación mensual no coincide con el total semestral.');
    }

    $mezclas = array();
    $volumenMezclas = 0.0;
    for ($fila = $filaInicioMezclas; $fila <= $filaFinMezclas; $fila++) {
        $nombre = strtoupper(trim((string) $hoja->getCell('B' . $fila)->getValue()));
        if ($nombre === '') {
            continue;
        }
        $cantidad = $leerNumero('J' . $fila);
        $mezclas[$nombre] = array('nombre' => $nombre, 'volumen' => $cantidad);
        $volumenMezclas += $cantidad;
    }
    if (abs($volumenMezclas - $volumen) > 0.01) {
        throw new RuntimeException('El detalle de mezclas no coincide con el volumen total.');
    }

    $empresas = array();
    $volumenEmpresas = 0.0;
    for ($fila = $filaInicioEmpresas; $fila <= $filaFinEmpresas; $fila++) {
        $nombre = trim((string) $hoja->getCell('B' . $fila)->getValue());
        if ($nombre === '') {
            continue;
        }
        $cantidad = $leerNumero('J' . $fila);
        $volumenEmpresas += $cantidad;
        if ($cantidad > 0) {
            $empresas[] = array('nombre' => $nombre, 'volumen' => $cantidad);
        }
    }
    if (abs($volumenEmpresas - $volumen) > 0.01) {
        throw new RuntimeException('El volumen por empresa no coincide con el total semestral.');
    }
    usort($empresas, function ($a, $b) {
        return $b['volumen'] <=> $a['volumen'];
    });

    return array(
        'volumen' => $volumen,
        'facturacion' => $facturacion,
        'monto_por_tonelada' => $volumen > 0 ? $facturacion / $volumen : null,
        'mezclas' => $mezclas,
        'empresas' => $empresas,
        'top5_empresas' => array_slice($empresas, 0, 5)
    );
}

function comp_cargar_facturacion_agregados($ruta)
{
    if (!is_file($ruta)) {
        throw new RuntimeException('No se encontró el resumen de agregados del Semestre I.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $libro->getSheetByName('AGREGADOS');
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la hoja AGREGADOS en el resumen del Semestre I.');
    }

    $total = $hoja->getCell('D40')->getCalculatedValue();
    $subtotal = $hoja->getCell('I20')->getCalculatedValue();
    $incobrables = $hoja->getCell('D39')->getCalculatedValue();
    if (!is_numeric($total) || !is_numeric($subtotal) || !is_numeric($incobrables)) {
        throw new RuntimeException('El total de facturación de agregados del Semestre I no es numérico.');
    }
    if (abs((float) $total - ((float) $subtotal + (float) $incobrables)) > 0.01) {
        throw new RuntimeException('El total de agregados del Semestre I no coincide con su subtotal más incobrables.');
    }

    return (float) $total;
}

function comp_variacion($anterior, $actual)
{
    if ((float) $anterior === 0.0) {
        return null;
    }

    return (((float) $actual - (float) $anterior) / (float) $anterior) * 100;
}

function comp_delta_texto($delta, $variacion, $tipo)
{
    $signo = $delta > 0 ? '+' : '';
    $valor = $tipo === 'dinero'
        ? comp_dinero(abs($delta))
        : comp_m3(abs($delta));
    if ($delta < 0) {
        $valor = '-' . $valor;
    } elseif ($delta > 0) {
        $valor = '+' . $valor;
    }

    if ($variacion === null) {
        return $valor;
    }

    return $valor . ' (' . $signo . number_format($variacion, 1, ',', '.') . '%)';
}

$facturadoEstandarActual = 495809.26;
$adicionalesActual = 31771.00;
$volumenConcretoActual = 2429.20;
$facturadoEstandarAnterior = (float) $historico['concreto_anterior']['facturado_estandar'];
$adicionalesAnterior = (float) $historico['concreto_anterior']['adicionales'];
$volumenConcretoAnterior = (float) $historico['concreto_anterior']['volumen_m3'];
$deltaFacturadoEstandar = $facturadoEstandarActual - $facturadoEstandarAnterior;
$deltaAdicionales = $adicionalesActual - $adicionalesAnterior;
$deltaVolumenConcreto = $volumenConcretoActual - $volumenConcretoAnterior;
$precioPromedioAnterior = $volumenConcretoAnterior > 0 ? $facturadoEstandarAnterior / $volumenConcretoAnterior : 0;
$precioPromedioActual = $volumenConcretoActual > 0 ? $facturadoEstandarActual / $volumenConcretoActual : 0;

$materiales = array(
    'PIEDRA PICADA' => 'Piedra Picada',
    'ARENA LAVADA' => 'Arena Lavada',
    'ARENA CERNIDA' => 'Arena Cernida',
    'RIPIO ASFALTICO' => 'Ripio Asfáltico',
    'ARROCILLO POLVILLO' => 'Arrocillo Polvillo',
    'GRAVILLA' => 'Gravilla'
);
$resumenAgregadosActual = array();
$montoVentasAgregadosActual = null;
$errorApuAgregados = '';
$rutaApuAgregados = __DIR__ . '/../uploads/agregados/PRECIOS UNITARIOS AGREGADOS SEMESTRE I (APU)-2.xlsx';
try {
    if (!is_file($rutaApuAgregados)) {
        throw new RuntimeException('No se encontró el APU actual en uploads/agregados.');
    }
    $importador = new agregados_importador(null);
    $resumenAgregadosActual = $importador->leerResumenSemestralApu($rutaApuAgregados);
    $montoVentasAgregadosActual = 0.0;
    foreach ($resumenAgregadosActual as $resumenMaterial) {
        $montoVentasAgregadosActual += (float) $resumenMaterial['monto'];
    }
} catch (Throwable $e) {
    $errorApuAgregados = $e->getMessage();
}

$volumenAgregadosAnterior = (float) $historico['agregados_volumen_total_anterior'];
$volumenAgregadosActualComparable = 0.0;
$filasAgregados = array();
foreach ($materiales as $codigo => $nombre) {
    $anteriorDisponible = array_key_exists($codigo, $historico['agregados_volumen_anterior']);
    $volumenAnterior = $anteriorDisponible ? (float) $historico['agregados_volumen_anterior'][$codigo] : null;
    $actualDisponible = isset($resumenAgregadosActual[$codigo]);
    $volumenActual = $actualDisponible ? (float) $resumenAgregadosActual[$codigo]['volumen_m3'] : null;
    if ($anteriorDisponible && $actualDisponible) {
        $volumenAgregadosActualComparable += $volumenActual;
    }

    $delta = $anteriorDisponible && $actualDisponible ? $volumenActual - $volumenAnterior : null;
    $variacion = $delta !== null ? comp_variacion($volumenAnterior, $volumenActual) : null;
    $filasAgregados[] = array(
        'codigo' => $codigo,
        'nombre' => $nombre,
        'anterior' => $volumenAnterior,
        'actual' => $volumenActual,
        'delta' => $delta,
        'variacion' => $variacion,
        'comparable' => $anteriorDisponible && $actualDisponible
    );
}

$deltaVolumenAgregados = $volumenAgregadosActualComparable - $volumenAgregadosAnterior;
$variacionVolumenAgregados = comp_variacion($volumenAgregadosAnterior, $volumenAgregadosActualComparable);
$materialesGrafico = array();
$volumenesAnterioresGrafico = array();
$volumenesActualesGrafico = array();
foreach ($filasAgregados as $fila) {
    if (!$fila['comparable']) {
        continue;
    }
    $materialesGrafico[] = $fila['nombre'];
    $volumenesAnterioresGrafico[] = $fila['anterior'];
    $volumenesActualesGrafico[] = $fila['actual'];
}

$errorAsfalto = '';
$resumenAsfaltoAnterior = null;
$resumenAsfaltoActual = null;
$filasMezclasAsfalto = array();
$rutaAsfaltoAnterior = __DIR__ . '/../uploads/asfalto/RESUMEN SEMESTRE I MEZCLA ASFALTICA DETALLADO.xlsx';
$rutaAsfaltoActual = __DIR__ . '/../uploads/asfalto/RELACION POR EMPRESA MEZCLA ASFALTICA 2026 SEMESTRE II.xlsx';
try {
    $resumenAsfaltoAnterior = comp_cargar_resumen_asfalto(
        $rutaAsfaltoAnterior,
        'RESUMEN ASFALTO SEMESTRE I',
        30,
        35,
        38,
        63,
        11,
        29
    );
    $resumenAsfaltoActual = comp_cargar_resumen_asfalto(
        $rutaAsfaltoActual,
        'RESUMEN ASFALTO SEMESTRE II NOV',
        40,
        47,
        50,
        75,
        11,
        39
    );

    foreach ($resumenAsfaltoAnterior['mezclas'] as $codigo => $mezclaAnterior) {
        $mezclaActual = isset($resumenAsfaltoActual['mezclas'][$codigo])
            ? $resumenAsfaltoActual['mezclas'][$codigo]
            : null;
        $delta = $mezclaActual !== null ? $mezclaActual['volumen'] - $mezclaAnterior['volumen'] : null;
        $filasMezclasAsfalto[] = array(
            'nombre' => $mezclaAnterior['nombre'],
            'anterior' => $mezclaAnterior['volumen'],
            'actual' => $mezclaActual !== null ? $mezclaActual['volumen'] : null,
            'delta' => $delta,
            'variacion' => $delta !== null ? comp_variacion($mezclaAnterior['volumen'], $mezclaActual['volumen']) : null,
            'comparable' => $mezclaActual !== null
        );
    }
    foreach ($resumenAsfaltoActual['mezclas'] as $codigo => $mezclaActual) {
        if (!isset($resumenAsfaltoAnterior['mezclas'][$codigo])) {
            $filasMezclasAsfalto[] = array(
                'nombre' => $mezclaActual['nombre'],
                'anterior' => null,
                'actual' => $mezclaActual['volumen'],
                'delta' => null,
                'variacion' => null,
                'comparable' => false
            );
        }
    }

    $volumenAsfaltoAnteriorComparable = 0.0;
    $volumenAsfaltoActualComparable = 0.0;
    foreach ($filasMezclasAsfalto as $fila) {
        if (!$fila['comparable']) {
            continue;
        }
        $volumenAsfaltoAnteriorComparable += $fila['anterior'];
        $volumenAsfaltoActualComparable += $fila['actual'];
    }
    $deltaVolumenAsfalto = $volumenAsfaltoActualComparable - $volumenAsfaltoAnteriorComparable;
    $variacionVolumenAsfalto = comp_variacion($volumenAsfaltoAnteriorComparable, $volumenAsfaltoActualComparable);
    $deltaFacturacionAsfalto = $resumenAsfaltoActual['facturacion'] - $resumenAsfaltoAnterior['facturacion'];
    $variacionFacturacionAsfalto = comp_variacion($resumenAsfaltoAnterior['facturacion'], $resumenAsfaltoActual['facturacion']);
    $deltaMontoPorToneladaAsfalto = $resumenAsfaltoActual['monto_por_tonelada'] - $resumenAsfaltoAnterior['monto_por_tonelada'];
    $variacionMontoPorToneladaAsfalto = comp_variacion($resumenAsfaltoAnterior['monto_por_tonelada'], $resumenAsfaltoActual['monto_por_tonelada']);
} catch (Throwable $e) {
    $errorAsfalto = $e->getMessage();
}

    $errorParticipacionVentas = '';
    $filasParticipacionVentas = array();
    $totalFacturacionSemestreAnterior = null;
    $totalFacturacionSemestreActual = null;
    try {
        if ($errorApuAgregados !== '') {
            throw new RuntimeException('No se pudo leer la facturación actual de agregados: ' . $errorApuAgregados);
        }
        if ($errorAsfalto !== '') {
            throw new RuntimeException('No se pudo leer la facturación de asfalto: ' . $errorAsfalto);
        }

        $facturacionAgregadosAnterior = comp_cargar_facturacion_agregados(
            __DIR__ . '/../uploads/agregados/RESUMEN AGREGADOS SEMESTREI 2026.xlsx'
        );
        $ventasSemestreAnterior = array(
            'Concreto' => (float) $historico['concreto_anterior']['total_facturado'],
            'Agregados' => $facturacionAgregadosAnterior,
            'Asfalto' => (float) $resumenAsfaltoAnterior['facturacion']
        );
        $ventasSemestreActual = array(
            'Concreto' => 528599.42,
            'Agregados' => (float) $montoVentasAgregadosActual,
            'Asfalto' => (float) $resumenAsfaltoActual['facturacion']
        );
        $totalFacturacionSemestreAnterior = array_sum($ventasSemestreAnterior);
        $totalFacturacionSemestreActual = array_sum($ventasSemestreActual);
        if ($totalFacturacionSemestreAnterior <= 0 || $totalFacturacionSemestreActual <= 0) {
            throw new RuntimeException('Los totales de facturación deben ser mayores que cero para calcular porcentajes.');
        }

        foreach ($ventasSemestreAnterior as $producto => $facturacionAnterior) {
            $facturacionActual = $ventasSemestreActual[$producto];
            $porcentajeAnterior = ($facturacionAnterior / $totalFacturacionSemestreAnterior) * 100;
            $porcentajeActual = ($facturacionActual / $totalFacturacionSemestreActual) * 100;
            $filasParticipacionVentas[] = array(
                'producto' => $producto,
                'anterior' => $facturacionAnterior,
                'porcentaje_anterior' => $porcentajeAnterior,
                'actual' => $facturacionActual,
                'porcentaje_actual' => $porcentajeActual,
                'delta_puntos_porcentuales' => $porcentajeActual - $porcentajeAnterior
            );
        }
    } catch (Throwable $e) {
        $errorParticipacionVentas = $e->getMessage();
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Comparación de Semestres | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    .compare-hero { padding:28px 30px; margin-bottom:22px; color:#fff; border-radius:12px; background:linear-gradient(135deg,#783e46,#4a2228); box-shadow:0 10px 25px rgba(120,62,70,.18); }
    .compare-hero h1 { margin:5px 0 7px; color:#fff; font-size:27px; font-weight:800; }
    .compare-hero p { margin:0; max-width:950px; opacity:.92; }
    .compare-badge { display:inline-block; padding:4px 12px; border:1px solid rgba(255,255,255,.3); border-radius:20px; background:rgba(255,255,255,.18); font-size:11px; font-weight:700; letter-spacing:.5px; text-transform:uppercase; }
    .compare-export-status { margin-left:10px; color:#fff; font-size:12px; }
    .compare-section-export { display:flex; flex-wrap:wrap; align-items:center; gap:10px; margin:-4px 0 16px; }
    .compare-section-export .compare-export-status { color:#475569; }
    .compare-section { margin:0 0 28px; }
    .compare-section-heading { margin:0 0 14px; color:#1e293b; font-size:21px; font-weight:800; }
    .compare-periods { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; margin-bottom:16px; }
    .compare-period { padding:16px 18px; border:1px solid #e2e8f0; border-radius:10px; background:#fff; }
    .compare-period strong,.compare-period span { display:block; }
    .compare-period strong { color:#1e293b; font-size:15px; }
    .compare-period span { margin-top:4px; color:#64748b; font-size:12px; }
    .compare-cards { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; margin-bottom:16px; }
    .compare-cards.concrete-cards { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .compare-chart-wrap.sales-mix-chart-wrap { height:320px; }
    .compare-card,.compare-panel { min-width:0; padding:20px; border:1px solid #e2e8f0; border-radius:12px; background:#fff; box-shadow:0 4px 16px rgba(35,40,45,.05); }
    .compare-card h3 { margin:0 0 14px; color:#475569; font-size:13px; font-weight:700; }
    .compare-card-values { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
    .compare-card-values span { display:block; color:#64748b; font-size:11px; }
    .compare-card-values strong { display:block; margin-top:4px; color:#1e293b; font-size:17px; }
    .compare-delta { margin:14px 0 0; padding-top:11px; border-top:1px solid #eef2f6; color:#475569; font-size:12px; font-weight:700; }
    .compare-delta.positive { color:#176b4d; }
    .compare-delta.negative { color:#a83232; }
    .compare-chart-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; margin-bottom:16px; }
    .compare-chart-title { margin:0 0 4px; color:#1e293b; font-size:15px; font-weight:700; }
    .compare-chart-subtitle { margin:0 0 12px; color:#64748b; font-size:12px; }
    .compare-chart-wrap { position:relative; height:280px; }
    .compare-note { margin:12px 0 0; padding:13px 15px; border-left:4px solid #E69F00; border-radius:6px; background:#fff8e6; color:#5f4b1b; font-size:13px; }
    .compare-error { margin:12px 0; padding:14px 16px; border:1px solid #f1b6b6; border-radius:8px; background:#fff1f1; color:#842029; }
    .compare-table-wrap { overflow-x:auto; }
    .compare-table { width:100%; margin:0; }
    .compare-table th { color:#475569; font-size:11px; text-transform:uppercase; white-space:nowrap; }
    .compare-table td { vertical-align:middle; }
    .compare-na { color:#64748b; font-style:italic; }
    .compare-back-links { display:flex; flex-wrap:wrap; gap:10px; margin:0 0 22px; }
    @media (max-width:767.98px) { .compare-cards,.compare-chart-grid,.compare-cards.concrete-cards { grid-template-columns:1fr; } }
    @media (max-width:575.98px) { .compare-hero { padding:22px; } .compare-hero h1 { font-size:22px; } .compare-periods { grid-template-columns:1fr; } .compare-card-values strong { font-size:15px; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo comp_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Espacio Empresarial ACM</strong><small>Comparación de APU por semestre</small></span>
    </a>
    <nav aria-label="Navegación ACM">
      <a href="<?php echo comp_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a href="<?php echo comp_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Períodos ACM</a>
      <a href="<?php echo comp_esc($concretoUrl); ?>"><i class="fas fa-chart-pie" aria-hidden="true"></i> Concreto</a>
      <a href="<?php echo comp_esc($agregadosUrl); ?>"><i class="fas fa-layer-group" aria-hidden="true"></i> Agregados</a>
      <a href="<?php echo comp_esc($asfaltoUrl); ?>"><i class="fas fa-road" aria-hidden="true"></i> Asfalto</a>
      <a href="<?php echo comp_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="text-danger" href="<?php echo comp_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page">
  <section class="compare-hero">
    <span class="compare-badge"><i class="fas fa-code-branch" aria-hidden="true"></i> Análisis histórico APU</span>
    <h1>Comparación de Semestres</h1>
    <p>Comparativo de los datos verificables del APU del Semestre I 2025-2026 frente al Semestre II 2026. Las variaciones se calculan solo cuando ambos documentos ofrecen el mismo indicador.</p>
    <button type="button" class="btn btn-light mt-3" id="downloadComparisonPdf" data-comparison-scope="all" data-comparison-status="comparisonPdfStatus" aria-describedby="comparisonPdfStatus">
      <i class="fas fa-file-pdf" aria-hidden="true"></i> Descargar comparación completa en PDF
    </button>
    <span id="comparisonPdfStatus" class="compare-export-status" role="status" aria-live="polite"></span>
  </section>

  <div class="compare-back-links">
    <a class="btn btn-outline-secondary" href="<?php echo comp_esc($concretoUrl); ?>"><i class="fas fa-chart-pie" aria-hidden="true"></i> Dashboard de concreto</a>
    <a class="btn btn-outline-secondary" href="<?php echo comp_esc($agregadosUrl); ?>"><i class="fas fa-layer-group" aria-hidden="true"></i> Dashboard de agregados</a>
    <a class="btn btn-outline-secondary" href="<?php echo comp_esc($asfaltoUrl); ?>"><i class="fas fa-road" aria-hidden="true"></i> Dashboard de asfalto</a>
  </div>

  <section class="compare-section" aria-labelledby="participacion-ventas-title">
    <h2 class="compare-section-heading" id="participacion-ventas-title">Participación de ventas por producto</h2>
    <p>Porcentaje de la facturación total reportada por concreto, agregados y asfalto en cada semestre.</p>
    <?php if ($errorParticipacionVentas !== ''): ?>
      <div class="compare-error" role="alert"><strong>No se pudo calcular la participación de ventas:</strong> <?php echo comp_esc($errorParticipacionVentas); ?></div>
    <?php else: ?>
    <div class="compare-section-export">
      <button type="button" class="btn btn-outline-danger btn-sm" data-comparison-scope="sales-mix" data-comparison-status="salesMixPdfStatus" aria-describedby="salesMixPdfStatus">
        <i class="fas fa-file-pdf" aria-hidden="true"></i> Descargar solo participación de ventas
      </button>
      <span id="salesMixPdfStatus" class="compare-export-status" role="status" aria-live="polite"></span>
    </div>
    <div class="compare-periods">
      <div class="compare-period"><strong><?php echo comp_esc($historico['periodo_anterior']['nombre']); ?></strong><span>Facturación total reportada: <?php echo comp_dinero($totalFacturacionSemestreAnterior); ?></span></div>
      <div class="compare-period"><strong><?php echo comp_esc($historico['periodo_actual']['nombre']); ?></strong><span>Facturación total reportada: <?php echo comp_dinero($totalFacturacionSemestreActual); ?></span></div>
    </div>
    <div class="compare-chart-grid">
      <article class="compare-panel">
        <h3 class="compare-chart-title">Participación por producto · Semestre I</h3>
        <p class="compare-chart-subtitle">Porcentaje de la facturación total reportada</p>
        <div class="compare-chart-wrap sales-mix-chart-wrap"><canvas id="chartParticipacionVentasAnterior" aria-label="Participación porcentual de concreto, agregados y asfalto en la facturación del Semestre I" role="img"></canvas></div>
      </article>
      <article class="compare-panel">
        <h3 class="compare-chart-title">Participación por producto · Semestre II</h3>
        <p class="compare-chart-subtitle">Porcentaje de la facturación total reportada</p>
        <div class="compare-chart-wrap sales-mix-chart-wrap"><canvas id="chartParticipacionVentasActual" aria-label="Participación porcentual de concreto, agregados y asfalto en la facturación del Semestre II" role="img"></canvas></div>
      </article>
    </div>
    <div class="compare-table-wrap">
      <table class="table table-bordered compare-table">
        <caption class="sr-only">Facturación y participación por producto, comparando ambos semestres.</caption>
        <thead><tr><th scope="col">Producto</th><th scope="col">Facturación Sem. I</th><th scope="col">Participación Sem. I</th><th scope="col">Facturación Sem. II</th><th scope="col">Participación Sem. II</th><th scope="col">Cambio (puntos porcentuales)</th></tr></thead>
        <tbody>
          <?php foreach ($filasParticipacionVentas as $fila): ?>
          <tr>
            <th scope="row"><?php echo comp_esc($fila['producto']); ?></th>
            <td><?php echo comp_dinero($fila['anterior']); ?></td>
            <td><?php echo number_format($fila['porcentaje_anterior'], 1, ',', '.'); ?>%</td>
            <td><?php echo comp_dinero($fila['actual']); ?></td>
            <td><?php echo number_format($fila['porcentaje_actual'], 1, ',', '.'); ?>%</td>
            <td><?php echo ($fila['delta_puntos_porcentuales'] > 0 ? '+' : '') . number_format($fila['delta_puntos_porcentuales'], 1, ',', '.'); ?> p.p.</td>
          </tr>
          <?php endforeach; ?>
          <tr>
            <th scope="row">Total</th>
            <td><?php echo comp_dinero($totalFacturacionSemestreAnterior); ?></td>
            <td>100,0%</td>
            <td><?php echo comp_dinero($totalFacturacionSemestreActual); ?></td>
            <td>100,0%</td>
            <td>—</td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="compare-note"><strong>Base de cálculo:</strong> concreto usa su total facturado reportado; agregados usa D40 del resumen del Semestre I (subtotal más incobrables) y la suma de los montos APU del Semestre II; asfalto usa la facturación de los resúmenes de cada semestre. Los montos de asfalto se manejan en USD. Cada gráfico muestra los porcentajes y la tabla conserva los montos y el cambio en puntos porcentuales, para que la comparación no dependa solo del color.</p>
    <?php endif; ?>
  </section>

  <section class="compare-section" aria-labelledby="concreto-title">
    <h2 class="compare-section-heading" id="concreto-title">Concreto premezclado</h2>
    <div class="compare-periods">
      <div class="compare-period"><strong><?php echo comp_esc($historico['periodo_anterior']['nombre']); ?></strong><span>11 nov 2025 al 10 may 2026 · APU anterior</span></div>
      <div class="compare-period"><strong><?php echo comp_esc($historico['periodo_actual']['nombre']); ?></strong><span>11 may 2026 al 10 nov 2026 · APU actual</span></div>
    </div>
    <div class="compare-section-export">
      <button type="button" class="btn btn-outline-danger btn-sm" data-comparison-scope="concrete" data-comparison-status="concretePdfStatus" aria-describedby="concretePdfStatus">
        <i class="fas fa-file-pdf" aria-hidden="true"></i> Descargar solo concreto
      </button>
      <span id="concretePdfStatus" class="compare-export-status" role="status" aria-live="polite"></span>
    </div>
    <?php
      $metricasConcreto = array(
          array('titulo' => 'Facturación estándar de concreto', 'anterior' => $facturadoEstandarAnterior, 'actual' => $facturadoEstandarActual, 'delta' => $deltaFacturadoEstandar, 'tipo' => 'dinero'),
          array('titulo' => 'Facturado por adicionales', 'anterior' => $adicionalesAnterior, 'actual' => $adicionalesActual, 'delta' => $deltaAdicionales, 'tipo' => 'dinero'),
          array('titulo' => 'Volumen despachado', 'anterior' => $volumenConcretoAnterior, 'actual' => $volumenConcretoActual, 'delta' => $deltaVolumenConcreto, 'tipo' => 'volumen'),
          array('titulo' => 'Facturación estándar promedio por m³', 'anterior' => $precioPromedioAnterior, 'actual' => $precioPromedioActual, 'delta' => $precioPromedioActual - $precioPromedioAnterior, 'tipo' => 'dinero')
      );
    ?>
    <div class="compare-cards concrete-cards">
    <?php
      foreach ($metricasConcreto as $metrica):
          $variacion = comp_variacion($metrica['anterior'], $metrica['actual']);
          $claseVariacion = $metrica['delta'] > 0 ? 'positive' : ($metrica['delta'] < 0 ? 'negative' : '');
          $anteriorTexto = $metrica['tipo'] === 'dinero' ? comp_dinero($metrica['anterior']) : comp_m3($metrica['anterior']);
          $actualTexto = $metrica['tipo'] === 'dinero' ? comp_dinero($metrica['actual']) : comp_m3($metrica['actual']);
    ?>
    <article class="compare-card">
      <h3><?php echo comp_esc($metrica['titulo']); ?></h3>
      <div class="compare-card-values">
        <div><span>Semestre I</span><strong><?php echo $anteriorTexto; ?></strong></div>
        <div><span>Semestre II</span><strong><?php echo $actualTexto; ?></strong></div>
      </div>
      <p class="compare-delta <?php echo $claseVariacion; ?>">Variación: <?php echo comp_delta_texto($metrica['delta'], $variacion, $metrica['tipo']); ?></p>
    </article>
    <?php endforeach; ?>
    </div>

    <div class="compare-chart-grid">
      <article class="compare-panel">
        <h3 class="compare-chart-title">Facturación estándar por semestre</h3>
        <p class="compare-chart-subtitle">Monto de concreto premezclado sin adicionales (USD)</p>
        <div class="compare-chart-wrap"><canvas id="chartConcretoVentas" aria-label="Comparación de facturación estándar de concreto por semestre" role="img"></canvas></div>
      </article>
      <article class="compare-panel">
        <h3 class="compare-chart-title">Adicionales facturados por semestre</h3>
        <p class="compare-chart-subtitle">Monto bruto de los adicionales, antes de descuentos (USD)</p>
        <div class="compare-chart-wrap"><canvas id="chartConcretoAdicionales" aria-label="Comparación de adicionales facturados por semestre" role="img"></canvas></div>
      </article>
      <article class="compare-panel">
        <h3 class="compare-chart-title">Volumen total por semestre</h3>
        <p class="compare-chart-subtitle">Volumen despachado indicado en cada APU (m³)</p>
        <div class="compare-chart-wrap"><canvas id="chartConcretoVolumen" aria-label="Comparación de volumen de concreto por semestre" role="img"></canvas></div>
      </article>
    </div>
    <p class="compare-note"><strong>Notas:</strong> la facturación estándar y los adicionales se comparan por separado; los adicionales se muestran en bruto, antes de descuentos. El APU anterior presenta totales semestrales y por año, pero no ventas mensuales comparables. La evolución mensual actual sigue disponible en el dashboard de concreto. Para no depender solo del color, cada serie se identifica con el nombre del período y sus valores se muestran también en los indicadores y en la exportación PDF.</p>
  </section>

  <section class="compare-section" aria-labelledby="agregados-title">
    <h2 class="compare-section-heading" id="agregados-title">Agregados</h2>
    <div class="compare-periods">
      <div class="compare-period"><strong><?php echo comp_esc($historico['periodo_anterior']['nombre']); ?></strong><span>APU anterior · consolidado al 10 may 2026</span></div>
      <div class="compare-period"><strong><?php echo comp_esc($historico['periodo_actual']['nombre']); ?></strong><span>APU actual · 1 may al 10 nov 2026</span></div>
    </div>
    <?php if ($errorApuAgregados !== ''): ?>
      <div class="compare-error" role="alert"><strong>No se pudo leer el APU actual de agregados:</strong> <?php echo comp_esc($errorApuAgregados); ?></div>
    <?php else: ?>
    <div class="compare-section-export">
      <button type="button" class="btn btn-outline-danger btn-sm" data-comparison-scope="aggregates" data-comparison-status="aggregatesPdfStatus" aria-describedby="aggregatesPdfStatus">
        <i class="fas fa-file-pdf" aria-hidden="true"></i> Descargar solo agregados
      </button>
      <span id="aggregatesPdfStatus" class="compare-export-status" role="status" aria-live="polite"></span>
    </div>
    <div class="compare-cards">
      <article class="compare-card">
        <h3>Volumen de los 5 materiales comparables</h3>
        <div class="compare-card-values">
          <div><span>Semestre I</span><strong><?php echo comp_m3($volumenAgregadosAnterior); ?></strong></div>
          <div><span>Semestre II</span><strong><?php echo comp_m3($volumenAgregadosActualComparable); ?></strong></div>
        </div>
        <p class="compare-delta <?php echo $deltaVolumenAgregados > 0 ? 'positive' : ($deltaVolumenAgregados < 0 ? 'negative' : ''); ?>">Variación: <?php echo comp_delta_texto($deltaVolumenAgregados, $variacionVolumenAgregados, 'volumen'); ?></p>
      </article>
      <article class="compare-card">
        <h3>Ventas APU del semestre actual</h3>
        <div class="compare-card-values">
          <div><span>Semestre I</span><strong class="compare-na">No disponible</strong></div>
          <div><span>Semestre II</span><strong><?php echo comp_dinero($montoVentasAgregadosActual); ?></strong></div>
        </div>
        <p class="compare-delta">El APU anterior no registra una tabla de precios y cantidades vendidas.</p>
      </article>
      <article class="compare-card">
        <h3>Material sin antecedente en el APU anterior</h3>
        <div class="compare-card-values">
          <div><span>Gravilla · Semestre I</span><strong class="compare-na">No incluida</strong></div>
          <div><span>Gravilla · Semestre II</span><strong><?php echo comp_m3($resumenAgregadosActual['GRAVILLA']['volumen_m3'] ?? 0); ?></strong></div>
        </div>
        <p class="compare-delta">Se excluye del total comparable para no tratar su ausencia como cero.</p>
      </article>
    </div>

    <div class="compare-chart-grid">
      <article class="compare-panel">
        <h3 class="compare-chart-title">Volumen por material</h3>
        <p class="compare-chart-subtitle">Comparación de los cinco materiales presentes en ambos APU (m³)</p>
        <div class="compare-chart-wrap"><canvas id="chartAgregadosVolumen" aria-label="Comparación de volumen por material entre semestres" role="img"></canvas></div>
      </article>
      <article class="compare-panel">
        <h3 class="compare-chart-title">Detalle comparable</h3>
        <p class="compare-chart-subtitle">La variación se calcula para los materiales reportados en ambos documentos.</p>
        <div class="compare-table-wrap">
          <table class="table table-hover compare-table">
            <thead><tr><th>Material</th><th>Semestre I</th><th>Semestre II</th><th>Variación</th></tr></thead>
            <tbody>
              <?php foreach ($filasAgregados as $fila): ?>
              <tr>
                <th scope="row"><?php echo comp_esc($fila['nombre']); ?></th>
                <td><?php echo $fila['anterior'] === null ? '<span class="compare-na">No incluida</span>' : comp_m3($fila['anterior']); ?></td>
                <td><?php echo $fila['actual'] === null ? '<span class="compare-na">No disponible</span>' : comp_m3($fila['actual']); ?></td>
                <td>
                  <?php if ($fila['comparable']): ?>
                    <?php echo comp_delta_texto($fila['delta'], $fila['variacion'], 'volumen'); ?>
                  <?php else: ?>
                    <span class="compare-na">No comparable</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </article>
    </div>
    <p class="compare-note"><strong>Notas:</strong> el APU anterior de agregados consolida volúmenes de cinco materiales, pero no reporta ventas por precio unitario ni totales mensuales de ventas. Los volúmenes visibles se muestran con tres decimales y se calculan con los valores internos del libro para reconciliar el total. El volumen de Gravilla actual se muestra aparte, fuera de la variación. Además, los períodos de agregados no tienen el mismo corte de mayo; la variación es referencial, no una comparación de ventanas idénticas. La leyenda identifica cada período por texto y la tabla conserva los valores numéricos.</p>
    <?php endif; ?>
  </section>

  <section class="compare-section" aria-labelledby="asfalto-title">
    <h2 class="compare-section-heading" id="asfalto-title">Mezcla asfáltica</h2>
    <div class="compare-periods">
      <div class="compare-period"><strong><?php echo comp_esc($historico['periodo_anterior']['nombre']); ?></strong><span>11 nov 2025 al 10 may 2026 · Resumen de asfalto</span></div>
      <div class="compare-period"><strong><?php echo comp_esc($historico['periodo_actual']['nombre']); ?></strong><span>11 may al 10 nov 2026 · Relación de asfalto</span></div>
    </div>
    <?php if ($errorAsfalto !== ''): ?>
      <div class="compare-error" role="alert"><strong>No se pudo cargar el comparativo de asfalto:</strong> <?php echo comp_esc($errorAsfalto); ?></div>
    <?php else: ?>
    <div class="compare-section-export">
      <button type="button" class="btn btn-outline-danger btn-sm" data-comparison-scope="asphalt" data-comparison-status="asphaltPdfStatus" aria-describedby="asphaltPdfStatus">
        <i class="fas fa-file-pdf" aria-hidden="true"></i> Descargar solo asfalto
      </button>
      <span id="asphaltPdfStatus" class="compare-export-status" role="status" aria-live="polite"></span>
    </div>
    <div class="compare-cards">
      <article class="compare-card">
        <h3>Volumen despachado de mezcla asfáltica</h3>
        <div class="compare-card-values">
          <div><span>Semestre I</span><strong><?php echo comp_toneladas($resumenAsfaltoAnterior['volumen']); ?></strong></div>
          <div><span>Semestre II</span><strong><?php echo comp_toneladas($resumenAsfaltoActual['volumen']); ?></strong></div>
        </div>
        <p class="compare-delta <?php echo $deltaVolumenAsfalto > 0 ? 'positive' : ($deltaVolumenAsfalto < 0 ? 'negative' : ''); ?>">Variación: <?php echo comp_toneladas($deltaVolumenAsfalto); ?> (<?php echo $variacionVolumenAsfalto > 0 ? '+' : ''; ?><?php echo number_format($variacionVolumenAsfalto, 1, ',', '.'); ?>%)</p>
      </article>
      <article class="compare-card">
        <h3>Facturación reportada (USD)</h3>
        <div class="compare-card-values">
          <div><span>Semestre I</span><strong><?php echo comp_dinero($resumenAsfaltoAnterior['facturacion']); ?></strong></div>
          <div><span>Semestre II</span><strong><?php echo comp_dinero($resumenAsfaltoActual['facturacion']); ?></strong></div>
        </div>
        <p class="compare-delta <?php echo $deltaFacturacionAsfalto > 0 ? 'positive' : ($deltaFacturacionAsfalto < 0 ? 'negative' : ''); ?>">Variación: <?php echo comp_delta_texto($deltaFacturacionAsfalto, $variacionFacturacionAsfalto, 'dinero'); ?></p>
      </article>
      <article class="compare-card">
        <h3>Facturación promedio por tonelada (USD/t)</h3>
        <div class="compare-card-values">
          <div><span>Semestre I</span><strong><?php echo comp_dinero($resumenAsfaltoAnterior['monto_por_tonelada']); ?> /t</strong></div>
          <div><span>Semestre II</span><strong><?php echo comp_dinero($resumenAsfaltoActual['monto_por_tonelada']); ?> /t</strong></div>
        </div>
        <p class="compare-delta <?php echo $deltaMontoPorToneladaAsfalto > 0 ? 'positive' : ($deltaMontoPorToneladaAsfalto < 0 ? 'negative' : ''); ?>">Variación: <?php echo comp_delta_texto($deltaMontoPorToneladaAsfalto, $variacionMontoPorToneladaAsfalto, 'dinero'); ?> /t</p>
      </article>
    </div>

    <div class="compare-chart-grid">
      <article class="compare-panel">
        <h3 class="compare-chart-title">Volumen total por semestre</h3>
        <p class="compare-chart-subtitle">Toneladas reportadas en cada relación de despacho (t)</p>
        <div class="compare-chart-wrap"><canvas id="chartAsfaltoVolumen" aria-label="Comparación del volumen total de asfalto por semestre" role="img"></canvas></div>
      </article>
      <article class="compare-panel">
        <h3 class="compare-chart-title">Facturación total por semestre</h3>
        <p class="compare-chart-subtitle">Montos del bloque “Facturación mezcla asfáltica” (USD)</p>
        <div class="compare-chart-wrap"><canvas id="chartAsfaltoFacturacion" aria-label="Comparación de la facturación de asfalto por semestre" role="img"></canvas></div>
      </article>
      <article class="compare-panel">
        <h3 class="compare-chart-title">Volumen por tipo de mezcla</h3>
        <p class="compare-chart-subtitle">Solo se calcula variación cuando el tipo está presente en ambos documentos</p>
        <div class="compare-chart-wrap"><canvas id="chartAsfaltoMezclas" aria-label="Comparación del volumen por tipo de mezcla asfáltica entre semestres" role="img"></canvas></div>
      </article>
    </div>

    <div class="compare-chart-grid">
      <article class="compare-panel">
        <h3 class="compare-chart-title">Detalle por mezcla</h3>
        <p class="compare-chart-subtitle">Volumen despachado en toneladas y variación entre semestres</p>
        <div class="compare-table-wrap">
          <table class="table table-hover compare-table">
            <thead><tr><th scope="col">Mezcla</th><th scope="col">Semestre I</th><th scope="col">Semestre II</th><th scope="col">Variación</th></tr></thead>
            <tbody>
              <?php foreach ($filasMezclasAsfalto as $fila): ?>
              <tr>
                <th scope="row"><?php echo comp_esc($fila['nombre']); ?></th>
                <td><?php echo $fila['anterior'] === null ? '<span class="compare-na">No incluida</span>' : comp_toneladas($fila['anterior']); ?></td>
                <td><?php echo $fila['actual'] === null ? '<span class="compare-na">No disponible</span>' : comp_toneladas($fila['actual']); ?></td>
                <td><?php if ($fila['comparable']): ?><?php echo comp_toneladas($fila['delta']); ?> (<?php echo $fila['variacion'] > 0 ? '+' : ''; ?><?php echo number_format($fila['variacion'], 1, ',', '.'); ?>%)<?php else: ?><span class="compare-na">No comparable</span><?php endif; ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </article>
      <article class="compare-panel">
        <h3 class="compare-chart-title">Top 5 empresas por volumen</h3>
        <p class="compare-chart-subtitle">Ranking independiente por semestre; no se equiparan nombres de obras o clientes que puedan representar entidades distintas</p>
        <div class="compare-table-wrap">
          <table class="table table-hover compare-table">
            <thead><tr><th scope="col">Posición</th><th scope="col">Semestre I</th><th scope="col">Volumen</th><th scope="col">Semestre II</th><th scope="col">Volumen</th></tr></thead>
            <tbody>
              <?php for ($indice = 0; $indice < 5; $indice++): ?>
              <tr>
                <th scope="row"><?php echo $indice + 1; ?></th>
                <td><?php echo isset($resumenAsfaltoAnterior['top5_empresas'][$indice]) ? comp_esc($resumenAsfaltoAnterior['top5_empresas'][$indice]['nombre']) : '—'; ?></td>
                <td><?php echo isset($resumenAsfaltoAnterior['top5_empresas'][$indice]) ? comp_toneladas($resumenAsfaltoAnterior['top5_empresas'][$indice]['volumen']) : '—'; ?></td>
                <td><?php echo isset($resumenAsfaltoActual['top5_empresas'][$indice]) ? comp_esc($resumenAsfaltoActual['top5_empresas'][$indice]['nombre']) : '—'; ?></td>
                <td><?php echo isset($resumenAsfaltoActual['top5_empresas'][$indice]) ? comp_toneladas($resumenAsfaltoActual['top5_empresas'][$indice]['volumen']) : '—'; ?></td>
              </tr>
              <?php endfor; ?>
            </tbody>
          </table>
        </div>
      </article>
    </div>
    <p class="compare-note"><strong>Notas:</strong> los períodos son consecutivos y cubren del día 11 de un mes al día 10 del siguiente. La facturación promedio por tonelada se deriva dividiendo la facturación reportada entre las toneladas; no es un precio unitario APU. Los montos se manejan en USD. Los rankings de empresas se muestran por separado porque las etiquetas por obra/empresa no son necesariamente equivalentes entre archivos.</p>
    <?php endif; ?>
  </section>
</main>

<footer class="concrete-footer">
  <div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> &middot; Comparación de semestres basada en documentos APU.</p></div>
</footer>

<script src="../plugins/bootstrap/bootstrap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script>
(function () {
  'use strict';
  var chartLibraryAvailable = typeof Chart !== 'undefined';
  var exportButtons = Array.prototype.slice.call(document.querySelectorAll('[data-comparison-scope]'));
  var exportInProgress = false;

  var periodoAnterior = <?php echo comp_json($historico['periodo_anterior']['nombre']); ?>;
  var periodoActual = <?php echo comp_json($historico['periodo_actual']['nombre']); ?>;
  var fmtNum = function (value) {
    return new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
  };
  var fmtMoney = function (value) { return '$ ' + fmtNum(value); };
  var colors = [
    { backgroundColor: '#D55E00cc', borderColor: '#D55E00' },
    { backgroundColor: '#0072B2cc', borderColor: '#0072B2' }
  ];
  var comparisonPdfData = <?php echo comp_json(array(
      'standard' => array('previous' => $facturadoEstandarAnterior, 'current' => $facturadoEstandarActual, 'delta' => $deltaFacturadoEstandar, 'variation' => comp_variacion($facturadoEstandarAnterior, $facturadoEstandarActual)),
      'additions' => array('previous' => $adicionalesAnterior, 'current' => $adicionalesActual, 'delta' => $deltaAdicionales, 'variation' => comp_variacion($adicionalesAnterior, $adicionalesActual)),
      'concreteVolume' => array('previous' => $volumenConcretoAnterior, 'current' => $volumenConcretoActual, 'delta' => $deltaVolumenConcreto, 'variation' => comp_variacion($volumenConcretoAnterior, $volumenConcretoActual)),
      'average' => array('previous' => $precioPromedioAnterior, 'current' => $precioPromedioActual, 'delta' => $precioPromedioActual - $precioPromedioAnterior, 'variation' => comp_variacion($precioPromedioAnterior, $precioPromedioActual)),
      'aggregateVolume' => array('previous' => $volumenAgregadosAnterior, 'current' => $errorApuAgregados === '' ? $volumenAgregadosActualComparable : null, 'delta' => $errorApuAgregados === '' ? $deltaVolumenAgregados : null, 'variation' => $errorApuAgregados === '' ? $variacionVolumenAgregados : null),
      'aggregateSales' => $montoVentasAgregadosActual,
      'aggregateRows' => $filasAgregados,
      'aggregateAvailable' => $errorApuAgregados === '',
      'asphaltVolume' => $errorAsfalto === '' ? array('previous' => $resumenAsfaltoAnterior['volumen'], 'current' => $resumenAsfaltoActual['volumen'], 'delta' => $deltaVolumenAsfalto, 'variation' => $variacionVolumenAsfalto) : null,
      'asphaltBilling' => $errorAsfalto === '' ? array('previous' => $resumenAsfaltoAnterior['facturacion'], 'current' => $resumenAsfaltoActual['facturacion'], 'delta' => $deltaFacturacionAsfalto, 'variation' => $variacionFacturacionAsfalto) : null,
      'asphaltAmountPerTon' => $errorAsfalto === '' ? array('previous' => $resumenAsfaltoAnterior['monto_por_tonelada'], 'current' => $resumenAsfaltoActual['monto_por_tonelada'], 'delta' => $deltaMontoPorToneladaAsfalto, 'variation' => $variacionMontoPorToneladaAsfalto) : null,
      'asphaltMixRows' => $filasMezclasAsfalto,
      'asphaltAvailable' => $errorAsfalto === '',
      'salesMix' => array(
          'available' => $errorParticipacionVentas === '',
          'totalPrevious' => $totalFacturacionSemestreAnterior,
          'totalCurrent' => $totalFacturacionSemestreActual,
          'rows' => $filasParticipacionVentas
      )
  )); ?>;
  if (chartLibraryAvailable) {
  function renderComparisonChart(id, label, previousValue, currentValue, unit) {
    var canvas = document.getElementById(id);
    if (!canvas) return;
    new Chart(canvas, {
      type: 'bar',
      data: {
        labels: [label],
        datasets: [
          { label: periodoAnterior, data: [previousValue], backgroundColor: colors[0].backgroundColor, borderColor: colors[0].borderColor, borderWidth: 1, borderRadius: 5 },
          { label: periodoActual, data: [currentValue], backgroundColor: colors[1].backgroundColor, borderColor: colors[1].borderColor, borderWidth: 1, borderRadius: 5 }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          tooltip: { callbacks: { label: function (context) {
            var value = unit === 'USD'
              ? fmtMoney(context.raw)
              : fmtNum(context.raw) + (unit === 't' ? ' t' : (unit === 'm³' ? ' m³' : ''));
            return context.dataset.label + ': ' + value;
          } } },
          legend: { position: 'bottom' }
        },
        scales: {
          y: { beginAtZero: true, ticks: { callback: function (value) { return unit === 'USD' ? '$ ' + fmtNum(value) : fmtNum(value); } }, grid: { color: '#f0f0f0' } },
          x: { grid: { display: false } }
        }
      }
    });
  }

  renderComparisonChart('chartConcretoVentas', 'Facturación estándar', <?php echo comp_json($facturadoEstandarAnterior); ?>, <?php echo comp_json($facturadoEstandarActual); ?>, 'USD');
  renderComparisonChart('chartConcretoAdicionales', 'Adicionales', <?php echo comp_json($adicionalesAnterior); ?>, <?php echo comp_json($adicionalesActual); ?>, 'USD');
  renderComparisonChart('chartConcretoVolumen', 'Despachado', <?php echo comp_json($volumenConcretoAnterior); ?>, <?php echo comp_json($volumenConcretoActual); ?>, 'm³');
  <?php if ($errorAsfalto === ''): ?>
  renderComparisonChart('chartAsfaltoVolumen', 'Volumen despachado', <?php echo comp_json($resumenAsfaltoAnterior['volumen']); ?>, <?php echo comp_json($resumenAsfaltoActual['volumen']); ?>, 't');
  renderComparisonChart('chartAsfaltoFacturacion', 'Facturación reportada', <?php echo comp_json($resumenAsfaltoAnterior['facturacion']); ?>, <?php echo comp_json($resumenAsfaltoActual['facturacion']); ?>, 'USD');

  var asphaltMixCanvas = document.getElementById('chartAsfaltoMezclas');
  if (asphaltMixCanvas) {
    new Chart(asphaltMixCanvas, {
      type: 'bar',
      data: {
        labels: <?php echo comp_json(array_column($filasMezclasAsfalto, 'nombre')); ?>,
        datasets: [
          { label: periodoAnterior, data: <?php echo comp_json(array_map(function ($fila) { return $fila['anterior']; }, $filasMezclasAsfalto)); ?>, backgroundColor: colors[0].backgroundColor, borderColor: colors[0].borderColor, borderWidth: 1, borderRadius: 5 },
          { label: periodoActual, data: <?php echo comp_json(array_map(function ($fila) { return $fila['actual']; }, $filasMezclasAsfalto)); ?>, backgroundColor: colors[1].backgroundColor, borderColor: colors[1].borderColor, borderWidth: 1, borderRadius: 5 }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          tooltip: { callbacks: { label: function (context) { return context.dataset.label + ': ' + fmtNum(context.raw) + ' t'; } } },
          legend: { position: 'bottom' }
        },
        scales: {
          y: { beginAtZero: true, ticks: { callback: function (value) { return fmtNum(value); } }, grid: { color: '#f0f0f0' } },
          x: { grid: { display: false } }
        }
      }
    });
  }
  <?php endif; ?>

  <?php if ($errorParticipacionVentas === ''): ?>
  var salesMix = comparisonPdfData.salesMix;
  var salesMixLabels = salesMix.rows.map(function (row) { return row.producto; });
  var salesMixColors = ['#0072B2', '#E69F00', '#009E73'];
  var salesMixLabelPlugin = {
    id: 'salesMixPercentageLabels',
    afterDatasetsDraw: function (chart) {
      var dataset = chart.data.datasets[0];
      var total = dataset.data.reduce(function (sum, value) { return sum + Number(value); }, 0);
      if (total <= 0) return;

      var context = chart.ctx;
      chart.getDatasetMeta(0).data.forEach(function (arc, index) {
        var value = Number(dataset.data[index]);
        if (value <= 0) return;
        var center = arc.getCenterPoint();
        var label = new Intl.NumberFormat('es-VE', { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format((value / total) * 100) + '%';
        context.save();
        context.font = 'bold 12px Arial';
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.lineWidth = 3;
        context.strokeStyle = '#1e293b';
        context.fillStyle = '#ffffff';
        context.strokeText(label, center.x, center.y);
        context.fillText(label, center.x, center.y);
        context.restore();
      });
    }
  };
  function renderSalesMixChart(id, values) {
    var canvas = document.getElementById(id);
    if (!canvas) return;
    new Chart(canvas, {
      type: 'pie',
      data: {
        labels: salesMixLabels,
        datasets: [{
          data: values,
          backgroundColor: salesMixColors,
          borderColor: '#ffffff',
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom' },
          tooltip: { callbacks: { label: function (context) {
            var total = context.dataset.data.reduce(function (sum, value) { return sum + Number(value); }, 0);
            var percentage = total > 0 ? (Number(context.raw) / total) * 100 : 0;
            return context.label + ': ' + fmtMoney(context.raw) + ' (' + new Intl.NumberFormat('es-VE', { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(percentage) + '%)';
          } } }
        }
      },
      plugins: [salesMixLabelPlugin]
    });
  }
  renderSalesMixChart('chartParticipacionVentasAnterior', salesMix.rows.map(function (row) { return row.anterior; }));
  renderSalesMixChart('chartParticipacionVentasActual', salesMix.rows.map(function (row) { return row.actual; }));
  <?php endif; ?>

  var aggregateCanvas = document.getElementById('chartAgregadosVolumen');
  if (aggregateCanvas) {
    new Chart(aggregateCanvas, {
      type: 'bar',
      data: {
        labels: <?php echo comp_json($materialesGrafico); ?>,
        datasets: [
          { label: periodoAnterior, data: <?php echo comp_json($volumenesAnterioresGrafico); ?>, backgroundColor: colors[0].backgroundColor, borderColor: colors[0].borderColor, borderWidth: 1, borderRadius: 5 },
          { label: periodoActual, data: <?php echo comp_json($volumenesActualesGrafico); ?>, backgroundColor: colors[1].backgroundColor, borderColor: colors[1].borderColor, borderWidth: 1, borderRadius: 5 }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          tooltip: { callbacks: { label: function (context) { return context.dataset.label + ': ' + fmtNum(context.raw) + ' m³'; } } },
          legend: { position: 'bottom' }
        },
        scales: {
          y: { beginAtZero: true, ticks: { callback: function (value) { return fmtNum(value); } }, grid: { color: '#f0f0f0' } },
          x: { grid: { display: false } }
        }
      }
    });
  }
  }

  exportButtons.forEach(function (exportButton) {
    var exportScope = exportButton.getAttribute('data-comparison-scope');
    var exportStatus = document.getElementById(exportButton.getAttribute('data-comparison-status'));
    if (!exportStatus) return;

    exportButton.addEventListener('click', function () {
      if (exportInProgress) {
        exportStatus.textContent = 'Ya hay una exportación en curso.';
        return;
      }
      if (!window.jspdf || typeof window.jspdf.jsPDF !== 'function') {
        exportStatus.textContent = 'No se pudo cargar el generador de PDF. Verifica tu conexión e inténtalo de nuevo.';
        return;
      }
      if (!chartLibraryAvailable) {
        exportStatus.textContent = 'No se pudo cargar Chart.js para preparar los gráficos del PDF.';
        return;
      }

      var logo = document.querySelector('.concrete-brand img');
      if (!logo || !logo.complete || logo.naturalWidth === 0) {
        exportStatus.textContent = 'No se pudo cargar el logo de ACM para el PDF.';
        return;
      }

      exportInProgress = true;
      exportButtons.forEach(function (button) { button.disabled = true; });
      exportStatus.textContent = 'Generando PDF...';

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
        var pageWidth = pdf.internal.pageSize.getWidth();
        var pageHeight = pdf.internal.pageSize.getHeight();
        var margin = 12;

        function pdfNumber(value, decimals) {
          if (value === null || value === undefined || !Number.isFinite(Number(value))) {
            return 'No disponible';
          }
          return new Intl.NumberFormat('es-VE', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
          }).format(Number(value));
        }

        function pdfMoney(value) {
          return value === null || value === undefined ? 'No disponible' : '$ ' + pdfNumber(value, 2);
        }

        function pdfVolume(value, decimals) {
          return value === null || value === undefined ? 'No disponible' : pdfNumber(value, decimals) + ' m³';
        }

        function pdfTonnes(value, decimals) {
          return value === null || value === undefined ? 'No disponible' : pdfNumber(value, decimals) + ' t';
        }

        function pdfDelta(metric, kind, decimals) {
          if (metric.delta === null || metric.delta === undefined) {
            return 'No comparable';
          }
          var delta = Number(metric.delta);
          var magnitude = kind === 'money'
            ? pdfMoney(Math.abs(delta))
            : (kind === 'amount'
              ? pdfNumber(Math.abs(delta), decimals)
              : (kind === 'tonnes' ? pdfTonnes(Math.abs(delta), decimals) : pdfVolume(Math.abs(delta), decimals)));
          var sign = delta > 0 ? '+' : (delta < 0 ? '-' : '');
          var variation = metric.variation === null || metric.variation === undefined
            ? ''
            : ' (' + sign + pdfNumber(Math.abs(metric.variation), 1) + '%)';
          return sign + magnitude + variation;
        }

        function addPdfHeader(title, subtitle) {
          pdf.addImage(logoData, 'JPEG', margin, 7, 30, 18);
          pdf.setFont('helvetica', 'bold');
          pdf.setFontSize(15);
          pdf.setTextColor(30, 41, 59);
          pdf.text('Comparación de Semestres', 50, 14);
          pdf.setFont('helvetica', 'normal');
          pdf.setFontSize(9);
          pdf.setTextColor(71, 85, 105);
          pdf.text(subtitle, 50, 21);
          pdf.setDrawColor(226, 232, 240);
          pdf.line(margin, 30, pageWidth - margin, 30);
          pdf.setFont('helvetica', 'bold');
          pdf.setFontSize(13);
          pdf.setTextColor(30, 41, 59);
          pdf.text(title, margin, 39);
        }

        function drawPdfTable(columns, rows, x, y, width, maxBottom) {
          var columnWidths = columns.map(function (column) { return width * column.ratio; });
          var headerLines = columns.map(function (column, index) {
            return pdf.splitTextToSize(column.label, columnWidths[index] - 3);
          });
          var headerHeight = Math.max(8, Math.max.apply(null, headerLines.map(function (lines) { return lines.length; })) * 3.5 + 3);
          var rowY = y + headerHeight;
          var tableEnd = rowY;

          pdf.setFillColor(232, 240, 248);
          pdf.rect(x, y, width, headerHeight, 'F');
          pdf.setFont('helvetica', 'bold');
          pdf.setFontSize(8);
          pdf.setTextColor(30, 41, 59);
          var columnX = x;
          headerLines.forEach(function (lines, index) {
            var textY = y + (headerHeight - (lines.length - 1) * 3.5) / 2 + 2;
            pdf.text(lines, columnX + 1.5, textY);
            columnX += columnWidths[index];
          });

          pdf.setFont('helvetica', 'normal');
          pdf.setFontSize(8);
          rows.forEach(function (row, rowIndex) {
            var cellLines = row.map(function (value, columnIndex) {
              return pdf.splitTextToSize(String(value), columnWidths[columnIndex] - 3);
            });
            var lineCount = cellLines.reduce(function (max, lines) { return Math.max(max, lines.length); }, 1);
            var rowHeight = Math.max(7, lineCount * 3.5 + 2.5);
            if (rowY + rowHeight > maxBottom) {
              throw new Error('Los valores comparativos exceden el espacio disponible en la página.');
            }
            if (rowIndex % 2 === 0) {
              pdf.setFillColor(248, 250, 252);
              pdf.rect(x, rowY, width, rowHeight, 'F');
            }
            pdf.setDrawColor(226, 232, 240);
            pdf.line(x, rowY + rowHeight, x + width, rowY + rowHeight);
            columnX = x;
            cellLines.forEach(function (lines, columnIndex) {
              var isNumeric = columnIndex > 0;
              var textY = rowY + (rowHeight - (lines.length - 1) * 3.5) / 2 + 2;
              pdf.text(lines, isNumeric ? columnX + columnWidths[columnIndex] - 1.5 : columnX + 1.5, textY, {
                align: isNumeric ? 'right' : 'left'
              });
              columnX += columnWidths[columnIndex];
            });
            rowY += rowHeight;
            tableEnd = rowY;
          });
          return tableEnd;
        }

        var metricas = comparisonPdfData;
        var gravilla = metricas.aggregateRows.filter(function (row) { return row.codigo === 'GRAVILLA'; })[0];
        var summaryRows = [
          ['Facturación estándar de concreto', pdfMoney(metricas.standard.previous), pdfMoney(metricas.standard.current), pdfDelta(metricas.standard, 'money', 2)],
          ['Adicionales de concreto (brutos)', pdfMoney(metricas.additions.previous), pdfMoney(metricas.additions.current), pdfDelta(metricas.additions, 'money', 2)],
          ['Volumen de concreto', pdfVolume(metricas.concreteVolume.previous, 2), pdfVolume(metricas.concreteVolume.current, 2), pdfDelta(metricas.concreteVolume, 'volume', 2)],
          ['Facturación estándar promedio por m³', pdfMoney(metricas.average.previous), pdfMoney(metricas.average.current), pdfDelta(metricas.average, 'money', 2)],
          ['Volumen comparable de agregados', pdfVolume(metricas.aggregateVolume.previous, 3), pdfVolume(metricas.aggregateVolume.current, 3), pdfDelta(metricas.aggregateVolume, 'volume', 3)],
          ['Ventas APU de agregados', 'No disponible', pdfMoney(metricas.aggregateSales), 'Sin antecedente comparable'],
          ['Gravilla', 'No incluida', gravilla ? pdfVolume(gravilla.actual, 3) : 'No disponible', 'Sin antecedente comparable']
        ];
        if (metricas.asphaltAvailable) {
          summaryRows.push(
            ['Volumen de asfalto', pdfTonnes(metricas.asphaltVolume.previous, 2), pdfTonnes(metricas.asphaltVolume.current, 2), pdfDelta(metricas.asphaltVolume, 'tonnes', 2)],
            ['Facturación de asfalto (USD)', pdfMoney(metricas.asphaltBilling.previous), pdfMoney(metricas.asphaltBilling.current), pdfDelta(metricas.asphaltBilling, 'money', 2)],
            ['Facturación promedio por tonelada (USD/t)', pdfMoney(metricas.asphaltAmountPerTon.previous), pdfMoney(metricas.asphaltAmountPerTon.current), pdfDelta(metricas.asphaltAmountPerTon, 'money', 2)]
          );
        }
        if (metricas.salesMix.available) {
          summaryRows.push([
            'Facturación total de los tres productos',
            pdfMoney(metricas.salesMix.totalPrevious),
            pdfMoney(metricas.salesMix.totalCurrent),
            pdfDelta({
              delta: metricas.salesMix.totalCurrent - metricas.salesMix.totalPrevious,
              variation: metricas.salesMix.totalPrevious > 0
                ? ((metricas.salesMix.totalCurrent - metricas.salesMix.totalPrevious) / metricas.salesMix.totalPrevious) * 100
                : null
            }, 'money', 2)
          ]);
        }

        var summaryRowsByScope = {
          all: summaryRows,
          concrete: summaryRows.slice(0, 4),
          aggregates: summaryRows.slice(4, 7),
          asphalt: summaryRows.slice(7, 10),
          'sales-mix': metricas.salesMix.available ? summaryRows.slice(10, 11) : []
        };
        var scopeTitles = {
          all: 'Comparación completa',
          concrete: 'Comparación de concreto',
          aggregates: 'Comparación de agregados',
          asphalt: 'Comparación de asfalto',
          'sales-mix': 'Participación de ventas por producto'
        };
        if (!Object.prototype.hasOwnProperty.call(summaryRowsByScope, exportScope)) {
          throw new Error('El tipo de comparación solicitado no es válido.');
        }
        summaryRows = summaryRowsByScope[exportScope];
        if (!summaryRows.length) {
          throw new Error('No hay indicadores disponibles para exportar en esta comparación.');
        }

        addPdfHeader(exportScope === 'all' ? 'Resumen ejecutivo' : scopeTitles[exportScope], periodoAnterior + ' vs. ' + periodoActual);
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(10);
        pdf.setTextColor(30, 41, 59);
        pdf.text('Indicadores comparables', margin, 47);
        var summaryEnd = drawPdfTable([
          { label: 'Indicador', ratio: 0.34 },
          { label: 'Semestre I', ratio: 0.20 },
          { label: 'Semestre II', ratio: 0.20 },
          { label: 'Variación', ratio: 0.26 }
        ], summaryRows, margin, 50, pageWidth - margin * 2, pageHeight - 38);
        var notesByScope = {
          all: 'Los adicionales de concreto se muestran en bruto, antes de descuentos. El APU anterior no contiene una serie mensual de ventas comparable. En agregados, la variación de volumen es referencial porque los cortes de mayo difieren; Gravilla no tiene antecedente anterior y queda excluida del volumen comparable. La participación usa los totales reportados de cada fuente; el resumen de agregados del Semestre I incluye transporte e incobrables, mientras que el Semestre II usa los montos APU. Los montos de asfalto se manejan en USD. Los valores también se presentan en tablas y los períodos están identificados por texto, no solo por color.',
          concrete: 'Los adicionales de concreto se muestran en bruto, antes de descuentos. El APU anterior no contiene una serie mensual de ventas comparable.',
          aggregates: 'La variación de volumen es referencial porque los cortes de mayo difieren. Gravilla no tiene antecedente anterior y queda excluida del volumen comparable.',
          asphalt: 'La facturación promedio por tonelada es un cociente de totales, no un precio unitario APU. Los montos de facturación se manejan en USD.',
          'sales-mix': 'Concreto usa el total facturado reportado; agregados usa D40 del resumen del Semestre I (subtotal más incobrables) y la suma de montos APU del Semestre II; asfalto usa la facturación de los resúmenes de ambos semestres. Los montos de asfalto se manejan en USD. Cada gráfico se acompaña con una tabla de facturación y porcentajes.'
        };
        var notes = notesByScope[exportScope];
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(8);
        pdf.setTextColor(71, 85, 105);
        pdf.text(pdf.splitTextToSize(notes, pageWidth - margin * 2), margin, summaryEnd + 7);

        var chartsToExport = [
          {
            id: 'chartConcretoVentas',
            title: 'Facturación estándar de concreto',
            subtitle: 'Monto sin adicionales (USD)',
            rows: [
              ['Semestre I', pdfMoney(metricas.standard.previous)],
              ['Semestre II', pdfMoney(metricas.standard.current)],
              ['Variación', pdfDelta(metricas.standard, 'money', 2)]
            ],
            columns: [{ label: 'Período', ratio: 0.42 }, { label: 'Monto', ratio: 0.58 }]
          },
          {
            id: 'chartConcretoAdicionales',
            title: 'Adicionales facturados',
            subtitle: 'Monto bruto, antes de descuentos (USD)',
            rows: [
              ['Semestre I', pdfMoney(metricas.additions.previous)],
              ['Semestre II', pdfMoney(metricas.additions.current)],
              ['Variación', pdfDelta(metricas.additions, 'money', 2)]
            ],
            columns: [{ label: 'Período', ratio: 0.42 }, { label: 'Monto', ratio: 0.58 }]
          },
          {
            id: 'chartConcretoVolumen',
            title: 'Volumen de concreto',
            subtitle: 'Volumen despachado indicado en cada APU (m³)',
            rows: [
              ['Semestre I', pdfVolume(metricas.concreteVolume.previous, 2)],
              ['Semestre II', pdfVolume(metricas.concreteVolume.current, 2)],
              ['Variación', pdfDelta(metricas.concreteVolume, 'volume', 2)]
            ],
            columns: [{ label: 'Período', ratio: 0.42 }, { label: 'Volumen', ratio: 0.58 }]
          }
        ];

        if (metricas.aggregateAvailable) {
          chartsToExport.push({
            id: 'chartAgregadosVolumen',
            title: 'Volumen comparable por material',
            subtitle: 'Volúmenes por material (m³); Gravilla no tiene antecedente comparable',
            rows: metricas.aggregateRows.map(function (row) {
              return [
                row.nombre,
                row.anterior === null ? 'No incluida' : pdfNumber(row.anterior, 3),
                row.actual === null ? 'No disponible' : pdfNumber(row.actual, 3),
                row.comparable ? pdfDelta(row, 'volume', 3) : 'No comparable'
              ];
            }),
            columns: [
              { label: 'Material', ratio: 0.34 },
              { label: 'Sem I', ratio: 0.19 },
              { label: 'Sem II', ratio: 0.19 },
              { label: 'Variación', ratio: 0.28 }
            ]
          });
        }
        if (metricas.asphaltAvailable) {
          chartsToExport.push(
            {
              id: 'chartAsfaltoVolumen',
              title: 'Volumen semestral de asfalto',
              subtitle: 'Toneladas reportadas en cada relación de despacho (t)',
              rows: [
                ['Semestre I', pdfTonnes(metricas.asphaltVolume.previous, 2)],
                ['Semestre II', pdfTonnes(metricas.asphaltVolume.current, 2)],
                ['Variación', pdfDelta(metricas.asphaltVolume, 'tonnes', 2)]
              ],
              columns: [{ label: 'Período', ratio: 0.42 }, { label: 'Volumen', ratio: 0.58 }]
            },
            {
              id: 'chartAsfaltoFacturacion',
              title: 'Facturación semestral de asfalto',
              subtitle: 'Montos reportados en USD',
              rows: [
                ['Semestre I', pdfMoney(metricas.asphaltBilling.previous)],
                ['Semestre II', pdfMoney(metricas.asphaltBilling.current)],
                ['Variación', pdfDelta(metricas.asphaltBilling, 'money', 2)]
              ],
              columns: [{ label: 'Período', ratio: 0.42 }, { label: 'Monto', ratio: 0.58 }]
            },
            {
              id: 'chartAsfaltoMezclas',
              title: 'Volumen por tipo de mezcla asfáltica',
              subtitle: 'Variación solo para tipos de mezcla presentes en ambos libros',
              rows: metricas.asphaltMixRows.map(function (row) {
                return [
                  row.nombre,
                  row.anterior === null ? 'No incluida' : pdfNumber(row.anterior, 2),
                  row.actual === null ? 'No disponible' : pdfNumber(row.actual, 2),
                  row.comparable ? pdfDelta(row, 'tonnes', 2) : 'No comparable'
                ];
              }),
              columns: [
                { label: 'Mezcla', ratio: 0.34 },
                { label: 'Sem I', ratio: 0.19 },
                { label: 'Sem II', ratio: 0.19 },
                { label: 'Variación', ratio: 0.28 }
              ]
            }
          );
        }
        if (metricas.salesMix.available) {
          chartsToExport.push(
            {
              id: 'chartParticipacionVentasAnterior',
              title: 'Participación por producto · Semestre I',
              subtitle: 'Porcentajes de facturación total reportada',
              rows: metricas.salesMix.rows.map(function (row) {
                return [row.producto, pdfMoney(row.anterior), pdfNumber(row.porcentaje_anterior, 1) + '%'];
              }),
              columns: [
                { label: 'Producto', ratio: 0.35 },
                { label: 'Facturación', ratio: 0.43 },
                { label: 'Participación', ratio: 0.22 }
              ]
            },
            {
              id: 'chartParticipacionVentasActual',
              title: 'Participación por producto · Semestre II',
              subtitle: 'Porcentajes de facturación total reportada',
              rows: metricas.salesMix.rows.map(function (row) {
                return [row.producto, pdfMoney(row.actual), pdfNumber(row.porcentaje_actual, 1) + '%'];
              }),
              columns: [
                { label: 'Producto', ratio: 0.35 },
                { label: 'Facturación', ratio: 0.43 },
                { label: 'Participación', ratio: 0.22 }
              ]
            }
          );
        }
        var chartPrefixesByScope = {
          concrete: 'chartConcreto',
          aggregates: 'chartAgregados',
          asphalt: 'chartAsfalto',
          'sales-mix': 'chartParticipacionVentas'
        };
        if (exportScope !== 'all') {
          var chartPrefix = chartPrefixesByScope[exportScope];
          chartsToExport = chartsToExport.filter(function (chartInfo) {
            return chartInfo.id.indexOf(chartPrefix) === 0;
          });
        }
        if (!chartsToExport.length) {
          throw new Error('No hay gráficos disponibles para esta comparación.');
        }

        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(8);
        pdf.setTextColor(71, 85, 105);
        pdf.text('Página 1 de ' + (chartsToExport.length + 1), pageWidth - margin, pageHeight - 8, { align: 'right' });

        var chartAreaX = margin;
        var chartAreaWidth = 174;
        var tableX = chartAreaX + chartAreaWidth + 7;
        var tableWidth = pageWidth - margin - tableX;
        var imageTop = 49;
        var maxImageHeight = pageHeight - imageTop - 15;
        chartsToExport.forEach(function (chartInfo, index) {
          var canvas = document.getElementById(chartInfo.id);
          var chart = canvas ? Chart.getChart(canvas) : null;
          if (!canvas || !canvas.width || !canvas.height || !chart) {
            throw new Error('El gráfico "' + chartInfo.title + '" no está listo para exportarse.');
          }

          pdf.addPage();
          addPdfHeader(chartInfo.title, chartInfo.subtitle);
          var scale = Math.min(chartAreaWidth / canvas.width, maxImageHeight / canvas.height);
          var imageWidth = canvas.width * scale;
          var imageHeight = canvas.height * scale;
          var imageX = chartAreaX + (chartAreaWidth - imageWidth) / 2;
          var imageY = imageTop + (maxImageHeight - imageHeight) / 2;
          pdf.addImage(canvas.toDataURL('image/png'), 'PNG', imageX, imageY, imageWidth, imageHeight);
          pdf.setFont('helvetica', 'bold');
          pdf.setFontSize(10);
          pdf.setTextColor(30, 41, 59);
          pdf.text('Valores del gráfico', tableX, 49);
          drawPdfTable(chartInfo.columns, chartInfo.rows, tableX, 53, tableWidth, pageHeight - 16);
          pdf.setFont('helvetica', 'normal');
          pdf.setFontSize(8);
          pdf.setTextColor(71, 85, 105);
          pdf.text('Página ' + (index + 2) + ' de ' + (chartsToExport.length + 1), pageWidth - margin, pageHeight - 8, { align: 'right' });
        });

        pdf.save('comparacion-apu-' + exportScope + '.pdf');
        exportStatus.textContent = 'PDF descargado.';
      } catch (error) {
        console.error('No se pudo generar el PDF comparativo.', error);
        exportStatus.textContent = 'No se pudo generar el PDF: ' + error.message;
      } finally {
        exportInProgress = false;
        exportButtons.forEach(function (button) { button.disabled = false; });
      }
    });
  });
})();
</script>
</body>
</html>
