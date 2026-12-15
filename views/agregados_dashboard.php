<?php

require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/agregados_importador.php';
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
    ? 'cuentas_cobrar.php?semestre=2026-II&area=agregados'
    : '../views_usuario/cuentas_cobrar.php?semestre=2026-II&area=agregados';
$cxcSemanalUrl = $esAdministrador
    ? 'agregados_movimientos.php'
    : '../views_usuario/agregados_movimientos.php';

$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/agregados_dashboard.php');
    exit;
}

function dash_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function dash_dinero($value)
{
    return '$ ' . number_format((float) $value, 2, ',', '.');
}

function dash_m3($value)
{
    return number_format((float) $value, 3, ',', '.') . ' m³';
}

function dash_num($value)
{
    return number_format((int) $value, 0, '', '.');
}

function dash_json($value)
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
}

$cuentasCobrarResumen = null;
$cuentasCobrarError = '';
try {
    $cuentasCobrarResumen = acm_cxc_dashboard_resumen('agregados', '2026-II');
} catch (Throwable $error) {
    error_log('No se pudo cargar el resumen de cuentas por cobrar de agregados: ' . $error->getMessage());
    $cuentasCobrarError = $error->getMessage();
}

$semestreLabel = 'Semestre II — 1 de mayo al 10 de noviembre de 2026';
$meses = array(
    5 => 'Mayo',
    6 => 'Junio',
    7 => 'Julio',
    8 => 'Agosto',
    9 => 'Septiembre',
    10 => 'Octubre',
    11 => 'Noviembre'
);
$importador = new agregados_importador(null);
$directorioFuentes = __DIR__ . '/../uploads/agregados';
$erroresApu = array();
$erroresMacros = array();
$apuFuente = 'PRECIOS UNITARIOS AGREGADOS SEMESTRE I (APU)-2.xlsx';
$apuRegistrosValidos = array();
$resumenSemestralApu = array();
$resumenMensualApu = array();
$resumenMensualApuPorMaterial = array();
$resumenMateriales = array();
$promediosComponentes = array();
$preciosMensuales = array();
$totalValorApu = 0.0;
$totalVolumenApu = 0.0;

$componentesApu = array(
    'Insumos' => 'costo_insumos',
    'Maquinaria' => 'costo_maquinaria',
    'Mano de obra' => 'costo_mano_obra',
    'Fondos operativos' => 'costo_fondos_operaciones',
    'Impuesto de explotación' => 'costo_impuesto_explotacion',
    'Guía de circulación' => 'costo_guia_circulacion',
    'Minas Lara' => 'costo_minas_lara',
    'Royalty' => null,
    'Transporte granzón' => 'costo_transporte_granzon',
    'Transporte piedra papa' => 'costo_transporte_piedra_papa',
    'Gasoil' => 'costo_gasoil',
    'Administración' => 'costo_administracion',
    'Utilidad APU' => 'costo_utilidad'
);
$componentesSuma = array_fill_keys(array_keys($componentesApu), 0.0);

$rutaApu = $directorioFuentes . DIRECTORY_SEPARATOR . $apuFuente;
try {
    if (!is_file($rutaApu)) {
        throw new RuntimeException('No se encontró el documento APU en uploads/agregados.');
    }

    $filasApu = $importador->leerApu($rutaApu);
    $volumenApuDetectado = false;
    foreach ($filasApu as $fila) {
        if ((float) ($fila['volumen_m3'] ?? 0) > 0) {
            $volumenApuDetectado = true;
            break;
        }
    }
    if (!$volumenApuDetectado) {
        throw new RuntimeException('El documento no devolvió volúmenes APU verificables; no se usarán valores de respaldo.');
    }

    $resumenSemestralApu = $importador->leerResumenSemestralApu($rutaApu);
    foreach ($resumenSemestralApu as $totalMaterial) {
        $totalValorApu += (float) $totalMaterial['monto'];
        $totalVolumenApu += (float) $totalMaterial['volumen_m3'];
    }
    $resumenMensualDetallado = $importador->leerResumenMensualApuDetallado($rutaApu);
    $resumenMensualApu = $resumenMensualDetallado['mensual'];
    $resumenMensualApuPorMaterial = $resumenMensualDetallado['por_material'];
    $volumenMensualTotal = 0.0;
    $montoMensualTotal = 0.0;
    foreach ($resumenMensualApu as $totalesMes) {
        $volumenMensualTotal += (float) $totalesMes['volumen_m3'];
        $montoMensualTotal += (float) $totalesMes['monto'];
    }
    if (abs($volumenMensualTotal - $totalVolumenApu) > 0.001 || abs($montoMensualTotal - $totalValorApu) > 0.01) {
        throw new RuntimeException('Los totales mensuales del APU no coinciden con el consolidado semestral.');
    }
    foreach ($resumenSemestralApu as $material => $totalMaterial) {
        $volumenMensualMaterial = 0.0;
        $montoMensualMaterial = 0.0;
        foreach ($resumenMensualApuPorMaterial[$material] ?? array() as $totalesMes) {
            $volumenMensualMaterial += (float) $totalesMes['volumen_m3'];
            $montoMensualMaterial += (float) $totalesMes['monto'];
        }
        if (abs($volumenMensualMaterial - (float) $totalMaterial['volumen_m3']) > 0.001 ||
            abs($montoMensualMaterial - (float) $totalMaterial['monto']) > 0.01) {
            throw new RuntimeException('Los totales mensuales del APU no coinciden para ' . $material . '.');
        }
    }

    foreach ($filasApu as $fila) {
        $material = strtoupper(trim((string) ($fila['material'] ?? '')));
        $mesNumero = (int) ($fila['mes_numero'] ?? 0);
        $precio = (float) ($fila['precio_unitario'] ?? 0);
        $costo = (float) ($fila['costo_total_m3'] ?? 0);

        if ($material === '' || !isset($meses[$mesNumero]) || $precio <= 0 || $precio >= 1000 || $costo <= 0 || $costo >= 1000) {
            continue;
        }

        $apuRegistrosValidos[] = $fila;
        if (!isset($resumenMateriales[$material])) {
            $resumenMateriales[$material] = array(
                'material' => $material,
                'precio_sum' => 0.0,
                'costo_sum' => 0.0,
                'registros' => 0
            );
            foreach ($componentesApu as $nombre => $campo) {
                $resumenMateriales[$material]['componentes'][$nombre] = 0.0;
            }
        }

        $resumenMateriales[$material]['precio_sum'] += $precio;
        $resumenMateriales[$material]['costo_sum'] += $costo;
        $resumenMateriales[$material]['registros']++;

        if (!isset($preciosMensuales[$mesNumero][$material])) {
            $preciosMensuales[$mesNumero][$material] = array('suma' => 0.0, 'registros' => 0);
        }
        $preciosMensuales[$mesNumero][$material]['suma'] += $precio;
        $preciosMensuales[$mesNumero][$material]['registros']++;

        foreach ($componentesApu as $nombre => $campo) {
            if ($nombre === 'Royalty') {
                $valor = (float) ($fila['costo_royalty_adelto'] ?? 0) + (float) ($fila['costo_royalty_lavador'] ?? 0);
            } else {
                $valor = (float) ($fila[$campo] ?? 0);
            }
            $resumenMateriales[$material]['componentes'][$nombre] += $valor;
            $componentesSuma[$nombre] += $valor;
        }
    }

    if (empty($apuRegistrosValidos)) {
        throw new RuntimeException('No se pudieron leer filas de precios y costos válidas del documento APU.');
    }
} catch (Throwable $e) {
    $erroresApu[] = $apuFuente . ': ' . $e->getMessage();
    $apuRegistrosValidos = array();
    $resumenSemestralApu = array();
    $resumenMensualApu = array();
    $resumenMensualApuPorMaterial = array();
    $resumenMateriales = array();
    $preciosMensuales = array();
    $componentesSuma = array_fill_keys(array_keys($componentesApu), 0.0);
    $totalValorApu = 0.0;
    $totalVolumenApu = 0.0;
}

$nombresMateriales = array(
    'PIEDRA PICADA' => 'Piedra Picada',
    'ARENA LAVADA' => 'Arena Lavada',
    'ARENA CERNIDA' => 'Arena Cernida',
    'RIPIO ASFALTICO' => 'Ripio Asfáltico',
    'ARROCILLO POLVILLO' => 'Arrocillo Polvillo',
    'GRAVILLA' => 'Gravilla'
);
$materialSeleccionado = null;
$errorMaterial = '';
$materialSolicitado = isset($_GET['material']) && is_string($_GET['material']) ? trim($_GET['material']) : '';
if ($materialSolicitado !== '') {
    $materialNormalizado = agregados_importador::normalizarMaterial($materialSolicitado);
    if (isset($resumenSemestralApu[$materialNormalizado])) {
        $materialSeleccionado = $materialNormalizado;
    } else {
        $errorMaterial = 'El material seleccionado no existe en el APU disponible.';
    }
}

$preciosPorMaterial = array();
$costosPorMaterial = array();
$margenPorMaterial = array();
$totalPrecioMedio = 0.0;
$totalCostoMedio = 0.0;
$totalMargenMedio = 0.0;
foreach ($resumenMateriales as $material => &$resumen) {
    $cantidad = $resumen['registros'];
    $resumen['precio_promedio'] = $resumen['precio_sum'] / $cantidad;
    $resumen['costo_promedio'] = $resumen['costo_sum'] / $cantidad;
    $resumen['margen_promedio'] = $resumen['precio_promedio'] - $resumen['costo_promedio'];
    $resumen['componentes_promedio'] = array();
    foreach ($resumen['componentes'] as $nombre => $suma) {
        $resumen['componentes_promedio'][$nombre] = $suma / $cantidad;
    }
    $preciosPorMaterial[$material] = round($resumen['precio_promedio'], 2);
    $costosPorMaterial[$material] = round($resumen['costo_promedio'], 2);
    $margenPorMaterial[$material] = round($resumen['margen_promedio'], 2);
    $totalPrecioMedio += $resumen['precio_promedio'];
    $totalCostoMedio += $resumen['costo_promedio'];
    $totalMargenMedio += $resumen['margen_promedio'];
}
unset($resumen);

$cantidadMateriales = empty($erroresApu) ? count($resumenSemestralApu) : 0;
$precioPromedioGeneral = $cantidadMateriales > 0 ? $totalPrecioMedio / $cantidadMateriales : 0;
$costoPromedioGeneral = $cantidadMateriales > 0 ? $totalCostoMedio / $cantidadMateriales : 0;
$margenPromedioGeneral = $cantidadMateriales > 0 ? $totalMargenMedio / $cantidadMateriales : 0;
foreach ($componentesSuma as $nombre => $suma) {
    $promediosComponentes[$nombre] = count($apuRegistrosValidos) > 0 ? round($suma / count($apuRegistrosValidos), 2) : 0;
}

$macroFuentes = array(
    5 => 'MACRO AGREGADOS APU MAYO.xlsm',
    6 => 'MACRO AGREGADOS APU JUNIO.xlsm',
    7 => 'MACRO AGREGADOS APU JULIO.xlsm',
    8 => 'MACRO AGREGADOS APU AGOSTO.xlsm',
    9 => 'MACRO AGREGADOS APU SEPTIEMBRE.xlsm',
    10 => 'AGREGADOS SEMESTRE II HASTA EL 10 DE NOVIEMBRE.xlsm'
);
$volumenPorCliente = array();
$boletasUnicas = array();
$clientesUnicos = array();
$volumenPorClientePorMaterial = array();
$boletasUnicasPorMaterial = array();
$clientesUnicosPorMaterial = array();
foreach ($macroFuentes as $mesOrigen => $nombreArchivo) {
    $rutaMacro = $directorioFuentes . DIRECTORY_SEPARATOR . $nombreArchivo;
    try {
        if (!is_file($rutaMacro)) {
            throw new RuntimeException('No se encontró el archivo en uploads/agregados.');
        }

        $movimientos = $importador->leerMovimientos($rutaMacro);
        foreach ($movimientos as $movimiento) {
            $clienteOriginal = trim((string) ($movimiento['cliente'] ?? ''));
            $volumen = (float) ($movimiento['cantidad'] ?? 0);
            $mesMovimiento = (int) ($movimiento['mes'] ?? 0);
            $fechaMovimiento = trim((string) ($movimiento['fecha'] ?? ''));

            if ($volumen <= 0) {
                continue;
            }
            if ($fechaMovimiento !== '' && ($fechaMovimiento < '2026-05-01' || $fechaMovimiento > '2026-11-10')) {
                continue;
            }
            if ($mesOrigen === 10) {
                if (!in_array($mesMovimiento, array(10, 11), true)) {
                    continue;
                }
            } elseif ($mesMovimiento !== $mesOrigen) {
                continue;
            }

            $materialMovimiento = agregados_importador::normalizarMaterial($movimiento['material'] ?? '');
            $boleta = agregados_importador::normalizarTexto($movimiento['boleta'] ?? '');
            if ($boleta === '' || in_array($boleta, array('S/N', 'SN', 'N/A', 'NA', 'SIN NUMERO', '0', '-'), true)) {
                $claveDespacho = 'FILA|' . $nombreArchivo . '|' . (int) ($movimiento['fila_origen'] ?? 0);
            } else {
                $claveDespacho = 'BOLETA|' . $mesMovimiento . '|' . $boleta;
            }
            $boletasUnicas[$claveDespacho] = true;
            if (isset($resumenSemestralApu[$materialMovimiento])) {
                $boletasUnicasPorMaterial[$materialMovimiento][$claveDespacho] = true;
            }

            if ($clienteOriginal === '') {
                continue;
            }
            $clienteNormalizado = agregados_importador::normalizarTexto($clienteOriginal);
            if ($clienteNormalizado === '') {
                continue;
            }
            $clientesUnicos[$clienteNormalizado] = true;
            if (isset($resumenSemestralApu[$materialMovimiento])) {
                $clientesUnicosPorMaterial[$materialMovimiento][$clienteNormalizado] = true;
                if (!isset($volumenPorClientePorMaterial[$materialMovimiento][$clienteNormalizado])) {
                    $volumenPorClientePorMaterial[$materialMovimiento][$clienteNormalizado] = array(
                        'cliente' => $clienteOriginal,
                        'volumen' => 0.0
                    );
                }
                $volumenPorClientePorMaterial[$materialMovimiento][$clienteNormalizado]['volumen'] += $volumen;
            }
            if (!isset($volumenPorCliente[$clienteNormalizado])) {
                $volumenPorCliente[$clienteNormalizado] = array(
                    'cliente' => $clienteOriginal,
                    'volumen' => 0.0
                );
            }
            $volumenPorCliente[$clienteNormalizado]['volumen'] += $volumen;
        }
    } catch (Throwable $e) {
        $erroresMacros[] = $nombreArchivo . ': ' . $e->getMessage();
    }
}

if ($materialSeleccionado !== null) {
    $volumenPorCliente = $volumenPorClientePorMaterial[$materialSeleccionado] ?? array();
    $boletasUnicas = $boletasUnicasPorMaterial[$materialSeleccionado] ?? array();
    $clientesUnicos = $clientesUnicosPorMaterial[$materialSeleccionado] ?? array();
}

if (empty($erroresMacros)) {
    uasort($volumenPorCliente, function ($a, $b) {
        return $b['volumen'] <=> $a['volumen'];
    });
    $top5Clientes = array_slice($volumenPorCliente, 0, 5);
} else {
    $top5Clientes = array();
}

$apuMateriales = array_keys($resumenMateriales);
$apuPrecios = array_values($preciosPorMaterial);
$apuCostos = array_values($costosPorMaterial);
$componentesLabels = array_keys($promediosComponentes);
$componentesValores = array_values($promediosComponentes);
$clientesLabels = array();
$clientesVolumen = array();
foreach ($top5Clientes as $cliente) {
    $clientesLabels[] = $cliente['cliente'];
    $clientesVolumen[] = round($cliente['volumen'], 3);
}

$materialesOrdenados = $resumenSemestralApu;
uasort($materialesOrdenados, function ($a, $b) {
    return $b['volumen_m3'] <=> $a['volumen_m3'];
});
$top5Materiales = array_slice($materialesOrdenados, 0, 5, true);
$materialesLabels = array_keys($top5Materiales);
$materialesVolumen = array();
foreach ($top5Materiales as $totalMaterial) {
    $materialesVolumen[] = round((float) $totalMaterial['volumen_m3'], 3);
}
$volumenOtros = 0.0;
foreach (array_slice($materialesOrdenados, 5, null, true) as $totalMaterial) {
    $volumenOtros += (float) $totalMaterial['volumen_m3'];
}
if ($volumenOtros > 0) {
    $materialesLabels[] = 'Otros';
    $materialesVolumen[] = round($volumenOtros, 3);
}
$mesesLabels = array_values($meses);
$volumenMensualApu = array();
$montoMensualApu = array();
foreach ($meses as $mesNumero => $mesNombre) {
    if ($materialSeleccionado !== null) {
        $totalesMes = $resumenMensualApuPorMaterial[$materialSeleccionado][$mesNumero] ?? array('volumen_m3' => 0, 'monto' => 0);
    } else {
        $totalesMes = $resumenMensualApu[$mesNumero] ?? array('volumen_m3' => 0, 'monto' => 0);
    }
    $volumenMensualApu[] = round((float) $totalesMes['volumen_m3'], 3);
    $montoMensualApu[] = round((float) $totalesMes['monto'], 2);
}
$materialSeleccionadoNombre = $materialSeleccionado !== null
    ? ($nombresMateriales[$materialSeleccionado] ?? $materialSeleccionado)
    : '';
$volumenIndicadorApu = $materialSeleccionado !== null
    ? (float) $resumenSemestralApu[$materialSeleccionado]['volumen_m3']
    : $totalVolumenApu;
$montoIndicadorApu = $materialSeleccionado !== null
    ? (float) $resumenSemestralApu[$materialSeleccionado]['monto']
    : $totalValorApu;

$precioMensualSeries = array();
foreach ($apuMateriales as $material) {
    $valores = array();
    foreach ($meses as $mesNumero => $mesNombre) {
        $dato = $preciosMensuales[$mesNumero][$material] ?? null;
        $valores[] = $dato ? round($dato['suma'] / $dato['registros'], 2) : null;
    }
    $precioMensualSeries[] = array('label' => $material, 'data' => $valores);
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Agregados | Asfaltos-Concretos Manto 2016, C.A.</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root { --acm-primary:#783e46; --acm-bg:#f4f6f8; --acm-card-border:#e2e8f0; }
    body { background-color:var(--acm-bg); }
    .dash-kpi-row { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; margin-bottom:28px; }
    .dash-kpi-card { background:#fff; border:1px solid var(--acm-card-border); border-radius:12px; box-shadow:0 4px 16px rgba(0,0,0,.05); padding:24px 22px; display:flex; align-items:flex-start; gap:16px; transition:transform .2s,box-shadow .2s; }
    .dash-kpi-card:hover { transform:translateY(-3px); box-shadow:0 8px 24px rgba(0,0,0,.09); }
    .dash-kpi-icon { width:52px; height:52px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:22px; flex-shrink:0; }
    .dash-kpi-icon.burgundy { background:#fbf1f2; color:#783e46; }
    .dash-kpi-icon.amber { background:#fef3c7; color:#b45309; }
    .dash-kpi-icon.blue { background:#dbeafe; color:#2563eb; }
    .dash-kpi-icon.emerald { background:#d1fae5; color:#059669; }
    .dash-kpi-label { font-size:12px; font-weight:700; text-transform:uppercase; color:#64748b; letter-spacing:.4px; margin-bottom:4px; }
    .dash-kpi-value { font-size:22px; font-weight:800; color:#1e293b; line-height:1.2; }
    .dash-kpi-note { margin-top:5px; font-size:11px; color:#64748b; }
    .dash-charts-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:24px; margin-bottom:28px; }
    .dash-chart-card,.dash-table-card { background:#fff; border:1px solid var(--acm-card-border); border-radius:12px; box-shadow:0 4px 16px rgba(0,0,0,.05); padding:24px; min-width:0; display:flex; flex-direction:column; }
    .dash-chart-title { font-size:16px; font-weight:700; color:#1e293b; margin-bottom:4px; }
    .dash-chart-subtitle { font-size:12px; color:#64748b; margin-bottom:16px; }
    .dash-material-selector { display:flex; flex-wrap:wrap; gap:9px; margin-bottom:20px; }
    .dash-material-link { display:inline-flex; align-items:center; gap:7px; padding:9px 14px; border:1px solid #d6dbe3; border-radius:7px; background:#fff; color:#475569; font-size:13px; font-weight:700; transition:background .15s,color .15s,border-color .15s; }
    .dash-material-link:hover { border-color:#783e46; background:#fbf1f2; color:#783e46; text-decoration:none; }
    .dash-material-link.active { border-color:#783e46; background:#783e46; color:#fff; }
    .dash-material-link:focus-visible { outline:3px solid #E69F00; outline-offset:2px; }
    .dash-chart-wrap { position:relative; height:310px; }
    .dash-chart-wrap.tall { height:380px; }
    .dash-empty { min-height:130px; display:flex; align-items:center; justify-content:center; color:#64748b; font-size:13px; text-align:center; }
    .dash-hero { background:linear-gradient(135deg,#783e46 0%,#4a2228 100%); color:#fff; border-radius:12px; padding:30px; margin-bottom:22px; box-shadow:0 10px 25px rgba(120,62,70,.18); }
    .dash-hero h1 { color:#fff; font-size:26px; font-weight:800; margin:4px 0 6px; }
    .dash-hero p { opacity:.92; font-size:14px; margin:0; max-width:900px; }
    .dash-badge { display:inline-block; background:rgba(255,255,255,.18); border:1px solid rgba(255,255,255,.3); padding:4px 12px; border-radius:20px; font-size:11px; font-weight:700; letter-spacing:.5px; text-transform:uppercase; }
    .dash-source { background:#fff; border:1px solid var(--acm-card-border); border-radius:10px; padding:13px 18px; margin-bottom:20px; color:#475569; font-size:12px; }
    .dash-source strong { color:#334155; }
    .dash-alert { border-radius:8px; padding:12px 16px; margin-bottom:18px; font-size:13px; }
    .dash-alert ul { margin:6px 0 0; padding-left:20px; }
    .dash-table-card { margin-bottom:26px; }
    .dash-table-card table { margin-bottom:0; }
    .dash-table-card th { color:#475569; font-size:11px; text-transform:uppercase; white-space:nowrap; }
    .portal-nav-link { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:6px; font-weight:600; font-size:13px; }
    .portal-nav-link.active { background:#783e46; color:#fff !important; }
    .portal-nav-link:hover:not(.active) { background:#f5e9e3; color:#783e46; text-decoration:none; }
    .btn-return-group4 { background:#2f3035; color:#fff !important; border-radius:6px; padding:8px 16px; font-weight:600; font-size:13px; display:inline-flex; align-items:center; gap:8px; }
    .btn-return-group4:hover { background:#1a1b1d; text-decoration:none; color:#fff !important; }
    @media (max-width:991.98px) { .dash-kpi-row { grid-template-columns:repeat(2,1fr); } .dash-charts-grid { grid-template-columns:1fr; } }
    @media (max-width:575.98px) { .dash-kpi-row { grid-template-columns:1fr; } .dash-hero { padding:22px; } .dash-hero h1 { font-size:22px; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="acm_portal.php">
      <img src="../images/acm-logo.jpeg" alt="ACM">
      <span><strong>Panel de Control ACM</strong><small>Asfaltos-Concretos Manto 2016, C.A.</small></span>
    </a>
    <nav aria-label="Navegación Dashboard ACM">
      <a class="portal-nav-link" href="acm_portal.php"><i class="fas fa-th-large"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo dash_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt"></i> Períodos ACM</a>
      <a class="portal-nav-link" href="acm_dashboard.php"><i class="fas fa-cube"></i> Concreto</a>
      <a class="portal-nav-link active" href="agregados_dashboard.php"><i class="fas fa-layer-group"></i> Agregados</a>
      <a class="portal-nav-link" href="asfalto_dashboard.php"><i class="fas fa-road"></i> Asfalto</a>
      <a class="btn-return-group4" href="<?php echo dash_esc($inicioUrl); ?>"><i class="fas fa-arrow-left"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo dash_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page">
  <section class="dash-hero">
    <span class="dash-badge"><i class="fas fa-chart-line mr-1"></i> Dashboard analítico · Precios unitarios de agregados</span>
    <h1><?php echo $materialSeleccionado !== null ? 'Resumen de ' . dash_esc($materialSeleccionadoNombre) : 'Resumen de Precios Unitarios de Agregados'; ?></h1>
    <p><?php echo dash_esc($semestreLabel); ?>. Los volúmenes y montos provienen del APU; despachos y clientes se filtran desde las seis macros.</p>
    <a class="btn btn-light mt-3" href="<?php echo dash_esc($comparacionUrl); ?>"><i class="fas fa-code-branch" aria-hidden="true"></i> Comparar semestres</a>
  </section>

  <nav class="dash-material-selector" aria-label="Seleccionar agregado">
    <a class="dash-material-link<?php echo $materialSeleccionado === null ? ' active' : ''; ?>" href="agregados_dashboard.php" <?php echo $materialSeleccionado === null ? 'aria-current="page"' : ''; ?>>
      <i class="fas fa-layer-group" aria-hidden="true"></i> Todos los agregados
    </a>
    <?php foreach ($resumenSemestralApu as $material => $totalMaterial): ?>
      <?php $nombreMaterial = $nombresMateriales[$material] ?? $material; ?>
      <a class="dash-material-link<?php echo $materialSeleccionado === $material ? ' active' : ''; ?>" href="?material=<?php echo rawurlencode($material); ?>" <?php echo $materialSeleccionado === $material ? 'aria-current="page"' : ''; ?>>
        <i class="fas fa-cube" aria-hidden="true"></i> <?php echo dash_esc($nombreMaterial); ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <?php if ($errorMaterial !== ''): ?>
  <div class="dash-alert alert alert-warning" role="alert"><?php echo dash_esc($errorMaterial); ?></div>
  <?php endif; ?>

  <?php if (!empty($erroresApu)): ?>
  <div class="dash-alert alert alert-danger" role="alert">
    <strong>No se pudieron cargar las métricas del APU.</strong>
    <ul><?php foreach ($erroresApu as $error): ?><li><?php echo dash_esc($error); ?></li><?php endforeach; ?></ul>
  </div>
  <?php endif; ?>
  <?php if (!empty($erroresMacros)): ?>
  <div class="dash-alert alert alert-warning" role="alert">
    <strong>No se pudo completar el Top 5 de clientes; se requiere leer el conjunto completo de macros.</strong>
    <ul><?php foreach ($erroresMacros as $error): ?><li><?php echo dash_esc($error); ?></li><?php endforeach; ?></ul>
  </div>
  <?php endif; ?>

  <div class="dash-source">
    <div><i class="fas fa-file-excel mr-2" style="color:#783e46"></i><strong>APU:</strong> <?php echo dash_esc($apuFuente); ?> (volumen y MONTO $ del consolidado; transporte y descuentos aparecen por separado).</div>
    <div class="mt-1"><i class="fas fa-users mr-2" style="color:#783e46"></i><strong>Despachos, clientes y Top 5:</strong> macros mayo, junio, julio, agosto, septiembre y consolidado hasta el 10 de noviembre. Se cuentan boletas únicas; filas sin boleta válida, individualmente.</div>
    <div class="mt-1"><i class="far fa-calendar-alt mr-2"></i><strong>Período mostrado:</strong> Mayo – 10 de noviembre de 2026.</div>
  </div>

  <section class="dash-kpi-row" aria-label="Indicadores del APU">
    <div class="dash-kpi-card">
      <div class="dash-kpi-icon burgundy"><i class="fas fa-cubes"></i></div>
      <div><div class="dash-kpi-label">Volumen APU</div><div class="dash-kpi-value"><?php echo empty($erroresApu) ? dash_m3($volumenIndicadorApu) : '—'; ?></div></div>
    </div>
    <div class="dash-kpi-card">
      <div class="dash-kpi-icon amber"><i class="fas fa-dollar-sign"></i></div>
      <div><div class="dash-kpi-label">Monto Total APU</div><div class="dash-kpi-value"><?php echo empty($erroresApu) ? dash_dinero($montoIndicadorApu) : '—'; ?></div></div>
    </div>
    <div class="dash-kpi-card">
      <div class="dash-kpi-icon blue"><i class="fas fa-truck"></i></div>
      <div><div class="dash-kpi-label">Total Despachos</div><div class="dash-kpi-value"><?php echo empty($erroresMacros) ? dash_num(count($boletasUnicas)) : '—'; ?></div></div>
    </div>
    <div class="dash-kpi-card">
      <div class="dash-kpi-icon emerald"><i class="fas fa-users"></i></div>
      <div><div class="dash-kpi-label">Clientes Únicos</div><div class="dash-kpi-value"><?php echo empty($erroresMacros) ? dash_num(count($clientesUnicos)) : '—'; ?></div></div>
    </div>
  </section>

  <section class="dash-source d-flex align-items-center justify-content-between flex-wrap" aria-label="Cuentas por cobrar de agregados">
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

  <div class="dash-charts-grid">
    <!-- Gráfico de precio y costo oculto temporalmente.
    <section class="dash-chart-card">
      <div class="dash-chart-title">Precio y costo unitario por material</div>
      <div class="dash-chart-subtitle">Promedio de registros del documento APU · $/m³</div>
      <div class="dash-chart-wrap"><?php if (empty($erroresApu)): ?><canvas id="chartPrecios"></canvas><?php else: ?><div class="dash-empty">No hay datos de APU para graficar.</div><?php endif; ?></div>
    </section>
    -->
    <?php if ($materialSeleccionado === null): ?>
    <section class="dash-chart-card">
      <div class="dash-chart-title">Top 5 Materiales</div>
      <div class="dash-chart-subtitle">Distribución por volumen del APU semestral (m³)</div>
      <div class="dash-chart-wrap"><?php if (!empty($materialesLabels)): ?><canvas id="chartMateriales"></canvas><?php else: ?><div class="dash-empty">No hay datos de APU para graficar.</div><?php endif; ?></div>
    </section>
    <?php endif; ?>
    <section class="dash-chart-card">
      <div class="dash-chart-title"><?php echo $materialSeleccionado !== null ? 'Tendencia Mensual de ' . dash_esc($materialSeleccionadoNombre) : 'Tendencia Mensual de Volumen'; ?></div>
      <div class="dash-chart-subtitle">m³ registrados por mes en el APU</div>
      <div class="dash-chart-wrap"><?php if (empty($erroresApu)): ?><canvas id="chartMensual"></canvas><?php else: ?><div class="dash-empty">No hay datos de APU para graficar.</div><?php endif; ?></div>
    </section>
    <section class="dash-chart-card">
      <div class="dash-chart-title"><?php echo $materialSeleccionado !== null ? 'Top 5 Clientes · ' . dash_esc($materialSeleccionadoNombre) : 'Top 5 Clientes por Volumen'; ?></div>
      <div class="dash-chart-subtitle"><?php echo $materialSeleccionado !== null ? 'm³ del material seleccionado, según las seis macros' : 'm³ despachados según las seis macros'; ?></div>
      <div class="dash-chart-wrap"><?php if (!empty($clientesLabels)): ?><canvas id="chartClientes"></canvas><?php else: ?><div class="dash-empty"><?php echo empty($erroresMacros) ? 'Las macros no registran volúmenes positivos con cliente.' : 'El ranking no está disponible.'; ?></div><?php endif; ?></div>
    </section>
    <section class="dash-chart-card">
      <div class="dash-chart-title"><?php echo $materialSeleccionado !== null ? 'Evolución de Ventas de ' . dash_esc($materialSeleccionadoNombre) : 'Evolución de Ventas de Agregados'; ?></div>
      <div class="dash-chart-subtitle"><?php echo $materialSeleccionado !== null ? 'Monto mensual del APU de ' . dash_esc($materialSeleccionadoNombre) . ' (USD)' : 'Monto mensual del APU de agregados (USD)'; ?></div>
      <div class="dash-chart-wrap"><?php if (empty($erroresApu)): ?><canvas id="chartFacturacion"></canvas><?php else: ?><div class="dash-empty">No hay datos de APU para graficar.</div><?php endif; ?></div>
    </section>
  </div>

  <!-- Detalle por material oculto temporalmente.
  <section class="dash-table-card">
    <div class="dash-chart-title">Detalle por material</div>
    <div class="dash-chart-subtitle">Precios, costos y margen unitario promedio del APU; sin datos de despachos de las macros.</div>
    <?php if (!empty($resumenMateriales)): ?>
    <div class="table-responsive">
      <table class="table table-hover">
        <thead><tr><th>Material</th><th class="text-right">Precio unitario</th><th class="text-right">Costo APU</th><th class="text-right">Margen unitario</th><th class="text-right">Registros APU</th></tr></thead>
        <tbody>
        <?php foreach ($resumenMateriales as $resumen): ?>
          <tr>
            <td><?php echo dash_esc($resumen['material']); ?></td>
            <td class="text-right"><?php echo dash_dinero($resumen['precio_promedio']); ?> /m³</td>
            <td class="text-right"><?php echo dash_dinero($resumen['costo_promedio']); ?> /m³</td>
            <td class="text-right font-weight-bold"><?php echo dash_dinero($resumen['margen_promedio']); ?> /m³</td>
            <td class="text-right"><?php echo (int) $resumen['registros']; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="dash-empty">No hay registros APU disponibles.</div>
    <?php endif; ?>
  </section>
  -->
</main>

<footer class="concrete-footer">
  <div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> (RIF J-501465304) &middot; Plataforma Empresarial Integrada con <strong>Ingeniería Grupo 4</strong>.</p></div>
</footer>

<script src="../plugins/jQuery/jquery.min.js"></script>
<script src="../plugins/bootstrap/bootstrap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function () {
  'use strict';
  if (typeof Chart === 'undefined') return;

  var palette = ['#783e46', '#E69F00', '#56B4E9', '#009E73', '#0072B2', '#D55E00', '#CC79A7'];
  var fmtNum = function (value) {
    return new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
  };
  var fmtMoney = function (value) { return '$ ' + fmtNum(value); };
  var apuMaterials = <?php echo dash_json($apuMateriales); ?>;
  var apuPrices = <?php echo dash_json($apuPrecios); ?>;
  var apuCosts = <?php echo dash_json($apuCostos); ?>;
  var materialLabels = <?php echo dash_json($materialesLabels); ?>;
  var materialVolumes = <?php echo dash_json($materialesVolumen); ?>;
  var monthLabels = <?php echo dash_json($mesesLabels); ?>;
  var monthlyVolumes = <?php echo dash_json($volumenMensualApu); ?>;
  var monthlyAmounts = <?php echo dash_json($montoMensualApu); ?>;
  var clientLabels = <?php echo dash_json($clientesLabels); ?>;
  var clientVolumes = <?php echo dash_json($clientesVolumen); ?>;
  var materialVolumeTotal = materialVolumes.reduce(function (sum, value) { return sum + value; }, 0);

  var pricesCanvas = document.getElementById('chartPrecios');
  if (pricesCanvas) {
    new Chart(pricesCanvas, {
      type: 'bar',
      data: { labels: apuMaterials, datasets: [
        { label: 'Precio unitario', data: apuPrices, backgroundColor: '#783e46cc', borderColor: '#783e46', borderWidth: 1, borderRadius: 5 },
        { label: 'Costo APU', data: apuCosts, backgroundColor: '#56B4E9cc', borderColor: '#56B4E9', borderWidth: 1, borderRadius: 5 }
      ] },
      options: { responsive: true, maintainAspectRatio: false, scales: {
        y: { beginAtZero: true, ticks: { callback: function (value) { return '$ ' + fmtNum(value); } } },
        x: { grid: { display: false } }
      }, plugins: { tooltip: { callbacks: { label: function (context) { return context.dataset.label + ': ' + fmtMoney(context.raw) + ' /m³'; } } } } }
    });
  }

  var materialsCanvas = document.getElementById('chartMateriales');
  if (materialsCanvas) {
    new Chart(materialsCanvas, {
      type: 'doughnut',
      data: { labels: materialLabels, datasets: [{
        data: materialVolumes,
        backgroundColor: palette.slice(0, materialLabels.length),
        borderWidth: 2,
        borderColor: '#fff',
        hoverOffset: 8
      }] },
      options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: {
        tooltip: { callbacks: { label: function (context) {
          var percentage = materialVolumeTotal ? (context.raw / materialVolumeTotal * 100).toFixed(1) : 0;
          return context.label + ': ' + fmtNum(context.raw) + ' m³ (' + percentage + '%)';
        } } },
        legend: { position: 'bottom' }
      } }
    });
  }

  var monthlyCanvas = document.getElementById('chartMensual');
  if (monthlyCanvas) {
    new Chart(monthlyCanvas, {
      type: 'bar',
      data: { labels: monthLabels, datasets: [{ label: 'm³ despachados', data: monthlyVolumes, backgroundColor: '#783e46cc', borderColor: '#783e46', borderWidth: 1, borderRadius: 6, maxBarThickness: 50 }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: function (context) { return fmtNum(context.raw) + ' m³'; } } }
      }, scales: {
        y: { beginAtZero: true, ticks: { callback: function (value) { return fmtNum(value); } }, grid: { color: '#f0f0f0' } },
        x: { grid: { display: false } }
      } }
    });
  }

  var clientsCanvas = document.getElementById('chartClientes');
  if (clientsCanvas) {
    new Chart(clientsCanvas, {
      type: 'bar',
      data: { labels: clientLabels, datasets: [{ label: 'Volumen', data: clientVolumes, backgroundColor: '#E69F00cc', borderColor: '#E69F00', borderWidth: 1, borderRadius: 5 }] },
      options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: function (context) { return fmtNum(context.raw) + ' m³'; } } }
      }, scales: {
        x: { beginAtZero: true, ticks: { callback: function (value) { return fmtNum(value); } } },
        y: { grid: { display: false } }
      } }
    });
  }

  var billingCanvas = document.getElementById('chartFacturacion');
  if (billingCanvas) {
    new Chart(billingCanvas, {
      type: 'line',
      data: { labels: monthLabels, datasets: [{
        label: 'Ventas APU',
        data: monthlyAmounts,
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
        tooltip: { callbacks: { label: function (context) { return 'Ventas: ' + fmtMoney(context.raw); } } }
      }, scales: {
        y: { beginAtZero: true, ticks: { callback: function (value) { return '$ ' + fmtNum(value); } }, grid: { color: '#f0f0f0' } },
        x: { grid: { display: false } }
      } }
    });
  }
})();
</script>
</body>
</html>
