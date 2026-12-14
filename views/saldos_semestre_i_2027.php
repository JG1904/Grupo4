<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../bd/saldos_semestre_i_2027.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/saldos_semestre_i_2027.php');
    exit;
}

$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$seleccionado = isset($_GET['banco']) && is_string($_GET['banco']) ? $_GET['banco'] : 'todos';
$fechaMinima = '2026-11-11';
$fechaMaxima = '2026-11-30';
$error = '';
try {
    $fechaMaxima = saldos_semestre_i_fecha_maxima_disponible();
} catch (Throwable $excepcion) {
    $error = $excepcion->getMessage();
}
function saldos_i_fecha_filtro($valor, $predeterminada, $minima, $maxima)
{
    if (!is_string($valor)) {
        return $predeterminada;
    }
    $fecha = DateTime::createFromFormat('!Y-m-d', (string) $valor);
    if (!$fecha instanceof DateTime || $fecha->format('Y-m-d') !== (string) $valor) {
        return $predeterminada;
    }

    $normalizada = $fecha->format('Y-m-d');
    return max($minima, min($maxima, $normalizada));
}
$desde = saldos_i_fecha_filtro(isset($_GET['desde']) ? $_GET['desde'] : $fechaMinima, $fechaMinima, $fechaMinima, $fechaMaxima);
$hasta = saldos_i_fecha_filtro(isset($_GET['hasta']) ? $_GET['hasta'] : $fechaMaxima, $fechaMaxima, $fechaMinima, $fechaMaxima);
if ($desde > $hasta) {
    $fechaTemporal = $desde;
    $desde = $hasta;
    $hasta = $fechaTemporal;
}
$bancos = array();
$categoriasDisponibles = array(
    'Transferencias', 'Comisiones bancarias', 'Compras / puntos de venta',
    'Intereses', 'Impuestos / retenciones', 'Otros', 'Sin clasificar',
);
$busqueda = isset($_GET['buscar']) && is_string($_GET['buscar']) ? trim(substr($_GET['buscar'], 0, 120)) : '';
$tipoFiltro = isset($_GET['tipo']) && in_array($_GET['tipo'], array('ingresos', 'egresos'), true) ? $_GET['tipo'] : '';
$categoriaFiltro = isset($_GET['categoria']) && in_array($_GET['categoria'], $categoriasDisponibles, true) ? $_GET['categoria'] : '';
$montoMinimo = isset($_GET['monto_min']) && is_numeric($_GET['monto_min']) && (float) $_GET['monto_min'] >= 0 ? (float) $_GET['monto_min'] : null;
$montoMaximo = isset($_GET['monto_max']) && is_numeric($_GET['monto_max']) && (float) $_GET['monto_max'] >= 0 ? (float) $_GET['monto_max'] : null;
if ($montoMinimo !== null && $montoMaximo !== null && $montoMinimo > $montoMaximo) {
    $montoTemporal = $montoMinimo;
    $montoMinimo = $montoMaximo;
    $montoMaximo = $montoTemporal;
}
if (!isset($_SESSION['saldos_estado_csrf'])) {
    $_SESSION['saldos_estado_csrf'] = bin2hex(random_bytes(32));
}
$csrfEstado = $_SESSION['saldos_estado_csrf'];
$mensajeCarga = isset($_SESSION['saldos_estado_flash']) && is_array($_SESSION['saldos_estado_flash'])
    ? $_SESSION['saldos_estado_flash']
    : null;
unset($_SESSION['saldos_estado_flash']);

try {
    $bancos = saldos_semestre_i_bancos($desde, $hasta);
} catch (Throwable $excepcion) {
    if ($error === '') {
        $error = $excepcion->getMessage();
    }
}
$diferencialConcreto = array();
$errorDiferencialConcreto = '';
try {
    $diferencialConcreto = saldos_semestre_i_diferencial_concreto($desde, $hasta);
} catch (Throwable $excepcion) {
    $errorDiferencialConcreto = $excepcion->getMessage();
}

function saldos_i_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function saldos_i_bs($value)
{
    if ($value === null) {
        return '—';
    }
    return 'Bs. ' . number_format((float) $value, 2, ',', '.');
}

function saldos_i_formatear_monto($value, $moneda)
{
    if ($value === null) {
        return '—';
    }

    $prefijo = $moneda === 'USD' ? '$ ' : 'Bs. ';
    return $prefijo . number_format((float) $value, 2, ',', '.');
}

function saldos_i_numero($value)
{
    if ($value === null) {
        return '—';
    }

    return number_format((float) $value, 2, ',', '.');
}

function saldos_i_cobertura_corta($cobertura)
{
    if ($cobertura === 'Completa') {
        return 'Completa';
    }
    if (strpos($cobertura, 'Parcial:') === 0) {
        if (preg_match('/(\d{2}\/\d{2}\/\d{4})[–-](\d{2}\/\d{2}\/\d{4})/u', $cobertura, $fechas)) {
            return substr($fechas[1], 0, 5) . '–' . substr($fechas[2], 0, 5);
        }
        return 'Parcial';
    }
    if (strpos($cobertura, 'El estado no llega') === 0) {
        if (preg_match('/(\d{2}\/\d{2}\/\d{4})$/', $cobertura, $fecha)) {
            return 'Hasta ' . substr($fecha[1], 0, 5);
        }
        return 'Corte anterior';
    }
    if (strpos($cobertura, 'El estado inicia') === 0) {
        if (preg_match('/(\d{2}\/\d{2}\/\d{4})$/', $cobertura, $fecha)) {
            return 'Desde ' . substr($fecha[1], 0, 5);
        }
        return 'Inicio posterior';
    }
    if (strpos($cobertura, 'Sin detalle') === 0) {
        return 'Sin detalle';
    }
    if (strpos($cobertura, 'Sin estado') === 0) {
        return 'Sin estado';
    }

    return $cobertura;
}

function saldos_i_conciliacion_corta($estado)
{
    if ($estado === 'Conciliado') {
        return 'OK';
    }
    if ($estado === 'Revisar diferencia') {
        return 'Revisar';
    }

    return 'No verif.';
}

$bancoSeleccionado = null;
foreach ($bancos as $banco) {
    if ($seleccionado === $banco['nombre']) {
        $bancoSeleccionado = $banco;
        break;
    }
}
if ($seleccionado !== 'todos' && $bancoSeleccionado === null) {
    $seleccionado = 'todos';
}
$monedaResumen = $bancoSeleccionado !== null && isset($bancoSeleccionado['moneda'])
    ? $bancoSeleccionado['moneda']
    : 'Bs.';
$movimientosFiltrados = array();
foreach ($bancos as $banco) {
    if ($seleccionado !== 'todos' && $seleccionado !== $banco['nombre']) {
        continue;
    }
    if (empty($banco['fuente_movimientos'])) {
        continue;
    }
    foreach ($banco['movimientos'] as $movimiento) {
        if ($movimiento['fecha'] < $desde || $movimiento['fecha'] > $hasta
            || $movimiento['fecha'] < $banco['cobertura_desde']
            || $movimiento['fecha'] > $banco['cobertura_hasta']) {
            continue;
        }
        if ($tipoFiltro === 'ingresos' && $movimiento['ingreso'] <= 0
            || $tipoFiltro === 'egresos' && $movimiento['egreso'] <= 0) {
            continue;
        }
        if ($categoriaFiltro !== '' && $movimiento['categoria'] !== $categoriaFiltro) {
            continue;
        }
        if ($montoMinimo !== null && abs($movimiento['monto']) < $montoMinimo
            || $montoMaximo !== null && abs($movimiento['monto']) > $montoMaximo) {
            continue;
        }
        if ($busqueda !== '') {
            $textoMovimiento = mb_strtolower($movimiento['referencia'] . ' ' . $movimiento['descripcion'] . ' ' . $banco['nombre'], 'UTF-8');
            if (mb_strpos($textoMovimiento, mb_strtolower($busqueda, 'UTF-8')) === false) {
                continue;
            }
        }
        $movimiento['cuenta'] = $banco['nombre'];
        $movimiento['moneda'] = isset($banco['moneda']) ? $banco['moneda'] : 'Bs.';
        $movimientosFiltrados[] = $movimiento;
    }
}
usort($movimientosFiltrados, function ($movimientoA, $movimientoB) {
    return strcmp($movimientoB['fecha_hora'], $movimientoA['fecha_hora']);
});
$movimientosDetalle = $bancoSeleccionado === null ? array() : array_values(array_filter($movimientosFiltrados, function ($movimiento) use ($bancoSeleccionado) {
    return $movimiento['cuenta'] === $bancoSeleccionado['nombre'];
}));
$totalesCategoria = array();
$totalesDiarios = array();
foreach ($movimientosFiltrados as $movimiento) {
    if ($movimiento['moneda'] !== $monedaResumen) {
        continue;
    }
    if (!isset($totalesCategoria[$movimiento['categoria']])) {
        $totalesCategoria[$movimiento['categoria']] = array('ingresos' => 0.0, 'egresos' => 0.0);
    }
    $totalesCategoria[$movimiento['categoria']]['ingresos'] += $movimiento['ingreso'];
    $totalesCategoria[$movimiento['categoria']]['egresos'] += $movimiento['egreso'];
    if (!isset($totalesDiarios[$movimiento['fecha']])) {
        $totalesDiarios[$movimiento['fecha']] = array('ingresos' => 0.0, 'egresos' => 0.0);
    }
    $totalesDiarios[$movimiento['fecha']]['ingresos'] += $movimiento['ingreso'];
    $totalesDiarios[$movimiento['fecha']]['egresos'] += $movimiento['egreso'];
}
$totalSaldo = 0.0;
$totalIngresos = 0.0;
$totalEgresos = 0.0;
$totalSaldoUsd = 0.0;
$totalIngresosUsd = 0.0;
$totalEgresosUsd = 0.0;
$cuentasCoberturaParcial = array();
$cuentasDiferencia = array();
foreach ($bancos as $banco) {
    if ($seleccionado !== 'todos' && $seleccionado !== $banco['nombre']) {
        continue;
    }
    $monedaBanco = isset($banco['moneda']) ? $banco['moneda'] : 'Bs.';
    if ($monedaBanco === 'USD') {
        if ($banco['saldo_final_periodo'] !== null) {
            $totalSaldoUsd += (float) $banco['saldo_final_periodo'];
        }
        if ($banco['ingresos'] !== null) {
            $totalIngresosUsd += (float) $banco['ingresos'];
        }
        if ($banco['egresos'] !== null) {
            $totalEgresosUsd += (float) $banco['egresos'];
        }
    } else {
        if ($banco['saldo_final_periodo'] !== null) {
            $totalSaldo += (float) $banco['saldo_final_periodo'];
        }
        if ($banco['ingresos'] !== null) {
            $totalIngresos += (float) $banco['ingresos'];
        }
        if ($banco['egresos'] !== null) {
            $totalEgresos += (float) $banco['egresos'];
        }
    }
    if ($banco['fuente_movimientos'] && $banco['cobertura'] !== 'Completa') {
        $cuentasCoberturaParcial[] = $banco['nombre'];
    }
    if ($banco['estado_conciliacion'] === 'Revisar diferencia') {
        $cuentasDiferencia[] = $banco['nombre'];
    }
}
$saldoResumen = $bancoSeleccionado !== null
    ? $bancoSeleccionado['saldo_final_periodo']
    : ($monedaResumen === 'USD' ? $totalSaldoUsd : $totalSaldo);
$ingresosResumen = $bancoSeleccionado !== null
    ? $bancoSeleccionado['ingresos']
    : ($monedaResumen === 'USD' ? $totalIngresosUsd : $totalIngresos);
$egresosResumen = $bancoSeleccionado !== null
    ? $bancoSeleccionado['egresos']
    : ($monedaResumen === 'USD' ? $totalEgresosUsd : $totalEgresos);
$totalIngresosReporte = $monedaResumen === 'USD' ? $totalIngresosUsd : $totalIngresos;
$totalEgresosReporte = $monedaResumen === 'USD' ? $totalEgresosUsd : $totalEgresos;
$totalSaldoReporte = $monedaResumen === 'USD' ? $totalSaldoUsd : $totalSaldo;
$filtrosConsulta = array(
    'banco' => $seleccionado,
    'desde' => $desde,
    'hasta' => $hasta,
    'buscar' => $busqueda,
    'tipo' => $tipoFiltro,
    'categoria' => $categoriaFiltro,
    'monto_min' => $montoMinimo === null ? '' : $montoMinimo,
    'monto_max' => $montoMaximo === null ? '' : $montoMaximo,
);

if (isset($_GET['exportar']) && $_GET['exportar'] === 'xlsx') {
    $bancosReporte = array();
    foreach ($bancos as $banco) {
        if ($seleccionado === 'todos' || $seleccionado === $banco['nombre']) {
            $bancosReporte[] = $banco;
        }
    }

    $libroReporte = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $hojaResumen = $libroReporte->getActiveSheet();
    $hojaResumen->setTitle('Resumen');
    $hojaResumen->setCellValue('A1', 'Saldos bancarios - Semestre I 2027');
    $hojaResumen->mergeCells('A1:K1');
    $hojaResumen->getStyle('A1:K1')->getFont()->setBold(true)->setSize(16);
    $hojaResumen->getStyle('A1:K1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('36566F');
    $hojaResumen->getStyle('A1:K1')->getFont()->getColor()->setRGB('FFFFFF');
    $hojaResumen->setCellValue('A2', 'Período solicitado: ' . date('d/m/Y', strtotime($desde)) . ' al ' . date('d/m/Y', strtotime($hasta)));
    $hojaResumen->mergeCells('A2:K2');
    $hojaResumen->fromArray(array('Cuenta', 'Saldo inicial del filtro', 'Ingresos', 'Egresos', 'Saldo final al corte disponible', 'Desde', 'Hasta/corte', 'Cobertura', 'Conciliación', 'Diferencia', 'Moneda'), null, 'A4');
    $hojaResumen->getStyle('A4:K4')->getFont()->setBold(true);
    $hojaResumen->getStyle('A4:K4')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E8F0F5');

    $fila = 5;
    foreach ($bancosReporte as $banco) {
        $hojaResumen->setCellValue('A' . $fila, $banco['nombre']);
        foreach (array('B' => 'saldo_inicio_periodo', 'C' => 'ingresos', 'D' => 'egresos', 'E' => 'saldo_final_periodo') as $columna => $campo) {
            if ($banco[$campo] !== null) {
                $hojaResumen->setCellValue($columna . $fila, (float) $banco[$campo]);
            }
        }
        $hojaResumen->setCellValue('F' . $fila, $banco['fecha_inicio_periodo'] === null ? '' : date('d/m/Y', strtotime($banco['fecha_inicio_periodo'])));
        $hojaResumen->setCellValue('G' . $fila, $banco['fecha_cierre_periodo'] === null ? '' : date('d/m/Y', strtotime($banco['fecha_cierre_periodo'])));
        $hojaResumen->setCellValue('H' . $fila, $banco['cobertura']);
        $hojaResumen->setCellValue('I' . $fila, $banco['estado_conciliacion']);
        if ($banco['diferencia_conciliacion'] !== null) {
            $hojaResumen->setCellValue('J' . $fila, $banco['diferencia_conciliacion']);
        }
        $hojaResumen->setCellValue('K' . $fila, $banco['moneda']);
        $fila++;
    }
    $hojaResumen->setCellValue('A' . $fila, 'TOTAL ' . $monedaResumen);
    $hojaResumen->setCellValue('C' . $fila, $totalIngresosReporte);
    $hojaResumen->setCellValue('D' . $fila, $totalEgresosReporte);
    $hojaResumen->setCellValue('E' . $fila, $totalSaldoReporte);
    $hojaResumen->setCellValue('K' . $fila, $monedaResumen);
    $hojaResumen->getStyle('A' . $fila . ':K' . $fila)->getFont()->setBold(true);
    $hojaResumen->getStyle('B5:E' . $fila)->getNumberFormat()->setFormatCode('#,##0.00');
    $hojaResumen->getStyle('J5:J' . $fila)->getNumberFormat()->setFormatCode('#,##0.00');
    foreach (range('A', 'K') as $columna) {
        $hojaResumen->getColumnDimension($columna)->setAutoSize(true);
    }
    $hojaResumen->freezePane('A5');

    $hojaFuentes = $libroReporte->createSheet();
    $hojaFuentes->setTitle('Fuentes y cortes');
    $hojaFuentes->fromArray(array('Cuenta', 'Cobertura de movimientos', 'Fecha saldo inicial original', 'Saldo inicial original', 'Fecha saldo final de fuente', 'Saldo final de fuente', 'Documento fuente', 'Moneda'), null, 'A1');
    $hojaFuentes->getStyle('A1:H1')->getFont()->setBold(true);
    $hojaFuentes->getStyle('A1:H1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E8F0F5');
    $filaFuente = 2;
    foreach ($bancosReporte as $banco) {
        $hojaFuentes->setCellValue('A' . $filaFuente, $banco['nombre']);
        $hojaFuentes->setCellValue('B' . $filaFuente, $banco['cobertura']);
        $hojaFuentes->setCellValue('C' . $filaFuente, isset($banco['fecha_inicial']) && $banco['fecha_inicial'] !== null ? date('d/m/Y', strtotime($banco['fecha_inicial'])) : 'No verificada');
        if ($banco['inicial'] !== null) {
            $hojaFuentes->setCellValue('D' . $filaFuente, (float) $banco['inicial']);
        }
        $hojaFuentes->setCellValue('E' . $filaFuente, isset($banco['fecha_corte']) && $banco['fecha_corte'] !== null ? date('d/m/Y', strtotime($banco['fecha_corte'])) : 'Sin corte nuevo');
        if (isset($banco['fecha_corte']) && $banco['fecha_corte'] !== null && $banco['final'] !== null) {
            $hojaFuentes->setCellValue('F' . $filaFuente, (float) $banco['final']);
        }
        $hojaFuentes->setCellValueExplicit(
            'G' . $filaFuente,
            isset($banco['fuente_corte']) ? $banco['fuente_corte'] : 'Libro semanal base; sin estado reciente',
            \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
        );
        $hojaFuentes->setCellValue('H' . $filaFuente, $banco['moneda']);
        $filaFuente++;
    }
    $hojaFuentes->getStyle('D2:D' . max(2, $filaFuente - 1))->getNumberFormat()->setFormatCode('#,##0.00');
    $hojaFuentes->getStyle('F2:F' . max(2, $filaFuente - 1))->getNumberFormat()->setFormatCode('#,##0.00');
    foreach (range('A', 'H') as $columna) {
        $hojaFuentes->getColumnDimension($columna)->setAutoSize(true);
    }
    $hojaFuentes->freezePane('A2');

    $hojaMovimientos = $libroReporte->createSheet();
    $hojaMovimientos->setTitle('Movimientos');
    $hojaMovimientos->fromArray(array('Cuenta', 'Fecha', 'Hora', 'Referencia', 'Descripción', 'Tipo', 'Categoría', 'Ingreso', 'Egreso', 'Saldo', 'Moneda'), null, 'A1');
    $hojaMovimientos->getStyle('A1:K1')->getFont()->setBold(true);
    $hojaMovimientos->getStyle('A1:K1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E8F0F5');
    $filaMovimiento = 2;
    foreach ($movimientosFiltrados as $movimiento) {
        $horaMovimiento = substr($movimiento['fecha_hora'], 11) === '00:00:00' ? '' : substr($movimiento['fecha_hora'], 11, 5);
        $tipoMovimiento = $movimiento['tipo'] !== '' ? $movimiento['tipo'] : ($movimiento['monto'] > 0 ? 'Ingreso' : 'Egreso');
        foreach (array(
            'A' => $movimiento['cuenta'],
            'B' => date('d/m/Y', strtotime($movimiento['fecha'])),
            'C' => $horaMovimiento,
            'D' => $movimiento['referencia'],
            'E' => $movimiento['descripcion'],
            'F' => $tipoMovimiento,
            'G' => $movimiento['categoria'],
        ) as $columna => $textoCelda) {
            $hojaMovimientos->setCellValueExplicit(
                $columna . $filaMovimiento,
                (string) $textoCelda,
                \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
            );
        }
        foreach (array('H' => 'ingreso', 'I' => 'egreso', 'J' => 'saldo') as $columna => $campo) {
            if ($movimiento[$campo] !== null && (float) $movimiento[$campo] !== 0.0) {
                $hojaMovimientos->setCellValue($columna . $filaMovimiento, (float) $movimiento[$campo]);
            }
        }
        $hojaMovimientos->setCellValue('K' . $filaMovimiento, $movimiento['moneda']);
        $filaMovimiento++;
    }
    if ($filaMovimiento > 2) {
        $hojaMovimientos->getStyle('H2:J' . ($filaMovimiento - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        $hojaMovimientos->setAutoFilter('A1:K' . ($filaMovimiento - 1));
    }
    foreach (range('A', 'K') as $columna) {
        $hojaMovimientos->getColumnDimension($columna)->setAutoSize(true);
    }
    $hojaMovimientos->freezePane('A2');

    $hojaDiferencial = $libroReporte->createSheet();
    $hojaDiferencial->setTitle('Diferencial cambiario USD');
    $hojaDiferencial->setCellValue('A1', 'Diferencial cambiario registrado en Concreto (USD; fuera de totales bancarios en Bs.)');
    $hojaDiferencial->mergeCells('A1:D1');
    $hojaDiferencial->getStyle('A1:D1')->getFont()->setBold(true);
    $hojaDiferencial->fromArray(array('Fecha', 'Cliente', 'Descripción', 'Monto (USD)'), null, 'A3');
    $hojaDiferencial->getStyle('A3:D3')->getFont()->setBold(true);
    $hojaDiferencial->getStyle('A3:D3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E8F0F5');
    $filaDiferencial = 4;
    $totalDiferencialUsd = 0.0;
    foreach ($diferencialConcreto as $movimientoDiferencial) {
        $hojaDiferencial->setCellValue('A' . $filaDiferencial, date('d/m/Y', strtotime($movimientoDiferencial['fecha'])));
        $hojaDiferencial->setCellValue('B' . $filaDiferencial, $movimientoDiferencial['cliente']);
        $hojaDiferencial->setCellValue('C' . $filaDiferencial, $movimientoDiferencial['descripcion']);
        if ($movimientoDiferencial['monto_usd'] !== null) {
            $hojaDiferencial->setCellValue('D' . $filaDiferencial, $movimientoDiferencial['monto_usd']);
            $totalDiferencialUsd += (float) $movimientoDiferencial['monto_usd'];
        }
        $filaDiferencial++;
    }
    if ($filaDiferencial > 4) {
        $hojaDiferencial->setCellValue('C' . $filaDiferencial, 'TOTAL USD');
        $hojaDiferencial->setCellValue('D' . $filaDiferencial, $totalDiferencialUsd);
        $hojaDiferencial->getStyle('C' . $filaDiferencial . ':D' . $filaDiferencial)->getFont()->setBold(true);
        $hojaDiferencial->getStyle('D4:D' . $filaDiferencial)->getNumberFormat()->setFormatCode('#,##0.00');
    }
    foreach (range('A', 'D') as $columna) {
        $hojaDiferencial->getColumnDimension($columna)->setAutoSize(true);
    }
    $hojaDiferencial->freezePane('A4');

    $nombreArchivo = 'Reporte_saldos_Semestre_I_2027_' . $desde . '_' . $hasta . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: max-age=0');
    $escritor = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libroReporte);
    $escritor->save('php://output');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Saldos bancarios | Semestre I 2027</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root { --saldos-primary:#36566f; --saldos-border:#dde6ed; --saldos-bg:#f4f6f8; }
    body { background:var(--saldos-bg); }
    .balances-page { padding-top:24px; padding-bottom:30px; }
    .balances-hero { display:flex; justify-content:space-between; gap:20px; margin-bottom:22px; padding:28px 30px; border-radius:12px; background:linear-gradient(135deg,#36566f,#243746); color:#fff; box-shadow:0 10px 25px rgba(36,55,70,.18); }
    .balances-hero h1 { margin:4px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .balances-hero p { margin:0; opacity:.92; }
    .balances-badge { display:inline-block; padding:4px 11px; border:1px solid rgba(255,255,255,.35); border-radius:20px; background:rgba(255,255,255,.12); font-size:11px; font-weight:700; text-transform:uppercase; }
    .balances-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; margin-bottom:18px; padding:0; }
    .balances-stat { padding:17px 18px; border:1px solid var(--saldos-border); border-radius:10px; background:#fff; box-shadow:0 3px 12px rgba(0,0,0,.04); }
    .balances-stat span { display:block; color:#64748b; font-size:11px; font-weight:700; text-transform:uppercase; }
    .balances-stat strong { display:block; margin-top:5px; color:#1e293b; font-size:20px; }
    .balances-toolbar { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px; }
    .balances-toolbar form { display:flex; flex-wrap:wrap; align-items:end; gap:9px; }
    .balances-toolbar label { margin:0; color:#475569; font-size:12px; font-weight:700; }
    .balances-toolbar input,.balances-toolbar select { display:block; height:38px; padding:6px 9px; border:1px solid #cbd5e1; border-radius:7px; background:#fff; }
    .balances-toolbar select { min-width:220px; max-width:100%; }
    .balances-toolbar input { min-width:145px; }
    .balances-note { margin-top:12px; color:#64748b; font-size:13px; }
    .balances-table-wrap { overflow:auto; border:1px solid var(--saldos-border); border-radius:10px; background:#fff; box-shadow:0 4px 15px rgba(0,0,0,.04); }
    .balances-table { width:100%; min-width:1050px; margin:0; table-layout:fixed; font-size:11px; }
    .balances-table th { position:sticky; top:0; z-index:2; background:#eef3f7; color:#475569; font-size:10px; text-transform:uppercase; white-space:nowrap; }
    .balances-table th,.balances-table td { padding:8px 7px; border-bottom:1px solid #edf2f7; vertical-align:middle; }
    .balances-table td:not(:first-child),.balances-table th:not(:first-child) { text-align:right; }
    .balances-table td { white-space:nowrap; }
    .balances-table th:nth-child(8),.balances-table td:nth-child(8) { white-space:normal; }
    .balances-table th:nth-child(9),.balances-table td:nth-child(9) { white-space:normal; }
    .balances-table tbody tr:last-child td { border-bottom:0; }
    .balances-table tbody tr:hover { background:#f8fafc; }
    .balances-bank { color:#1e293b; font-weight:800; }
    .balances-bank a { color:inherit; text-decoration:underline; text-decoration-color:#94a3b8; text-underline-offset:3px; }
    .balances-bank a:hover,.balances-bank a:focus { color:#1769aa; text-decoration-color:currentColor; }
    .balances-final { color:#166534; font-weight:800; }
    .balances-negative { color:#991b1b; }
    .balances-empty { margin:0; padding:30px; text-align:center; color:#64748b; }
    .balances-actions { display:flex; gap:8px; }
    .balances-actions .btn { display:inline-flex; align-items:center; gap:7px; }
    .balances-detail { margin-top:12px; padding:0; }
    .balances-detail-heading { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:8px; }
    .balances-detail-heading h2 { margin:0; color:#1e293b; font-size:20px; font-weight:800; }
    .balances-detail-wrap { max-height:72vh; overflow:auto; border:1px solid var(--saldos-border); border-radius:10px; background:#fff; }
    .balances-detail-table { width:100%; min-width:1050px; margin:0; table-layout:fixed; font-size:11px; }
    .balances-detail-table th { position:sticky; top:0; z-index:2; background:#eef3f7; color:#475569; font-size:10px; text-transform:uppercase; white-space:nowrap; }
    .balances-detail-table th,.balances-detail-table td { padding:7px 8px; border-bottom:1px solid #edf2f7; vertical-align:middle; line-height:1.35; }
    .balances-detail-table td:nth-child(1),.balances-detail-table td:nth-child(2),.balances-detail-table td:nth-child(3),.balances-detail-table td:nth-child(6) { white-space:nowrap; }
    .balances-detail-table td:nth-child(4),.balances-detail-table td:nth-child(5) { overflow-wrap:anywhere; }
    .balances-detail-table td:nth-child(8),.balances-detail-table td:nth-child(9),.balances-detail-table td:nth-child(10) { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
    .balances-detail-table tr:last-child td { border-bottom:0; }
    .balances-analytics { display:grid; grid-template-columns:minmax(0,1.8fr) minmax(330px,1fr); gap:14px; margin-top:14px; padding:0; }
    .balances-analytics-card,.balances-upload { min-width:0; padding:14px; border:1px solid var(--saldos-border); border-radius:10px; background:#fff; box-shadow:0 3px 12px rgba(0,0,0,.04); }
    .balances-analytics-card h2,.balances-upload h2 { margin:0 0 12px; color:#1e293b; font-size:16px; font-weight:800; }
    .balances-chart-scroll { overflow-x:auto; }
    .balances-chart { display:block; min-width:100%; height:auto; }
    .balances-chart-legend { display:flex; gap:18px; margin-top:7px; color:#475569; font-size:12px; }
    .balances-chart-legend span { display:inline-flex; align-items:center; gap:6px; }
    .balances-chart-legend i { width:11px; height:11px; border-radius:2px; }
    .balances-legend-income { background:#16845b; }
    .balances-legend-expense { background:#c2413b; }
    .balances-category-table { width:100%; margin:0; table-layout:fixed; font-size:11px; }
    .balances-category-table th,.balances-category-table td { padding:7px 5px; border-bottom:1px solid #edf2f7; }
    .balances-category-table th { background:#eef3f7; color:#475569; font-size:9px; text-transform:uppercase; white-space:nowrap; }
    .balances-category-table th:first-child,.balances-category-table td:first-child { width:42%; }
    .balances-category-table th:not(:first-child),.balances-category-table td:not(:first-child) { width:29%; text-align:right; white-space:nowrap; }
    .balances-category-table td:first-child { overflow-wrap:anywhere; }
    .balances-category-wrap { overflow:hidden; border:1px solid var(--saldos-border); border-radius:10px; background:#fff; }
    .balances-upload { margin-top:20px; }
    .balances-upload p,.balances-upload small { color:#64748b; }
    .balances-upload form { display:flex; flex-wrap:wrap; align-items:end; gap:12px; margin-bottom:8px; }
    .balances-upload label { margin:0; color:#475569; font-size:12px; font-weight:700; }
    .balances-upload input,.balances-upload select { display:block; min-height:38px; max-width:100%; padding:6px 9px; border:1px solid #cbd5e1; border-radius:7px; background:#fff; }
    .balances-upload input[type="file"] { height:auto; }
    .balances-image-review { margin-top:18px; padding-top:14px; border-top:1px solid var(--saldos-border); }
    .balances-upload form.balances-image-review { display:block; }
    .balances-upload form.balances-file-review { display:block; }
    .balances-image-review h3 { margin:0 0 8px; color:#1e293b; font-size:15px; font-weight:800; }
    .balances-review-wrap { max-height:52vh; overflow:auto; margin:10px 0; border:1px solid var(--saldos-border); border-radius:8px; background:#fff; }
    .balances-review-table { width:100%; min-width:850px; margin:0; font-size:11px; }
    .balances-review-table th { position:sticky; top:0; z-index:1; background:#eef3f7; color:#475569; font-size:10px; text-transform:uppercase; }
    .balances-review-table th,.balances-review-table td { padding:6px; border-bottom:1px solid #edf2f7; vertical-align:middle; }
    .balances-review-table input { width:100%; min-height:32px; padding:4px 6px; }
    .balances-review-table .review-include { width:18px; min-height:auto; }
    .balances-review-actions { display:flex; flex-wrap:wrap; gap:8px; }
    .balances-image-source { margin:8px 0; }
    .balances-image-source img { display:block; max-width:min(100%,760px); max-height:60vh; margin-top:8px; border:1px solid var(--saldos-border); border-radius:6px; object-fit:contain; }
    .balances-print-header { display:none; }
    .balances-print-note { display:none; }
    @page { size:landscape; margin:12mm; }
    @media print {
      .concrete-header,.balances-actions,.balances-toolbar form,.balances-back-link,.balances-upload { display:none !important; }
      .balances-disclaimer { display:none !important; }
      body { background:#fff; }
      .balances-page { padding:0; }
      .balances-print-header { display:flex; align-items:center; gap:12px; margin-bottom:14px; padding-bottom:9px; border-bottom:1px solid #cbd5e1; color:#1e293b; }
      .balances-print-header img { width:48px; height:48px; object-fit:contain; }
      .balances-print-header strong { display:block; font-size:15px; line-height:1.3; }
      .balances-print-header span { display:block; color:#475569; font-size:10px; }
      .balances-print-note { display:block; margin:0 0 10px; padding:5px 8px; border-left:3px solid #94a3b8; color:#475569; font-size:8px; line-height:1.35; }
      .balances-hero { color:#1e293b; background:#fff; box-shadow:none; border:1px solid #cbd5e1; }
      .balances-hero h1 { color:#1e293b; }
      .balances-badge { color:#36566f; border-color:#cbd5e1; background:#eef3f7; }
      .balances-table-wrap,.balances-category-wrap { overflow:visible; box-shadow:none; }
      .balances-detail-wrap { max-height:none; overflow:visible; }
      .balances-detail-table { min-width:0; font-size:8px; }
      .balances-detail-table th { position:static; }
      .balances-detail-table thead { display:table-header-group; }
      .balances-detail-table tr { break-inside:avoid; page-break-inside:avoid; }
      .balances-chart-scroll { overflow:visible; }
      .balances-chart { max-width:100%; }
    }
    @media (max-width:900px) { .balances-analytics { grid-template-columns:1fr; } }
    @media (max-width:767.98px) { .balances-hero { flex-direction:column; } .balances-stats { grid-template-columns:1fr; } .balances-toolbar { align-items:flex-start; flex-direction:column; } .balances-toolbar select,.balances-toolbar input { width:100%; min-width:0; } .balances-detail-wrap { max-height:65vh; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo saldos_i_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Espacio Empresarial ACM</strong><small>Saldos bancarios · Semestre I 2027</small></span>
    </a>
    <nav class="period-nav">
      <a class="portal-nav-link" href="<?php echo saldos_i_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal</a>
      <a class="portal-nav-link" href="<?php echo saldos_i_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Períodos</a>
      <a class="btn-return-group4" href="<?php echo saldos_i_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo saldos_i_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>
<main class="container balances-page">
  <div class="balances-print-header">
    <img src="../images/acm-logo.jpeg" alt="Logo ACM">
    <div><strong>Asfaltos-Concretos Manto 2016, C.A.</strong><span>Reporte de saldos bancarios · Semestre I 2027</span></div>
  </div>
  <div class="balances-print-note">Las cuentas con cobertura parcial incluyen solo movimientos documentados hasta el corte informado. Las categorías son automáticas; valida «Sin clasificar». «—» indica que el dato no puede verificarse, no que sea cero. 100% Transferencia no tiene detalle de transacciones.</div>
  <section class="balances-hero">
    <div>
      <span class="balances-badge"><i class="fas fa-university" aria-hidden="true"></i> Semestre I 2027</span>
      <h1>Saldos bancarios</h1>
      <p>Período consultado: <?php echo saldos_i_esc(date('d/m/Y', strtotime($desde))); ?> al <?php echo saldos_i_esc(date('d/m/Y', strtotime($hasta))); ?>. Los resultados respetan la cobertura de cada estado de cuenta.</p>
    </div>
    <div class="balances-actions no-print">
      <button type="button" class="btn btn-light" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i> Imprimir / PDF</button>
      <a class="btn btn-success" href="?<?php echo saldos_i_esc(http_build_query(array_merge($filtrosConsulta, array('exportar' => 'xlsx')))); ?>"><i class="fas fa-file-excel" aria-hidden="true"></i> Exportar Excel</a>
    </div>
  </section>
  <?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo saldos_i_esc($error); ?></div>
  <?php else: ?>
    <?php if ($mensajeCarga !== null): ?>
      <div class="alert alert-<?php echo saldos_i_esc(isset($mensajeCarga['tipo']) ? $mensajeCarga['tipo'] : 'info'); ?>"><?php echo saldos_i_esc(isset($mensajeCarga['mensaje']) ? $mensajeCarga['mensaje'] : ''); ?></div>
    <?php endif; ?>
    <section class="balances-stats" aria-label="Resumen de saldos">
      <div class="balances-stat"><span>Saldos calculables al corte (<?php echo saldos_i_esc($monedaResumen); ?>)</span><strong><?php echo saldos_i_esc(saldos_i_formatear_monto($saldoResumen, $monedaResumen)); ?></strong></div>
      <div class="balances-stat"><span>Ingresos registrados en el rango (<?php echo saldos_i_esc($monedaResumen); ?>)</span><strong><?php echo saldos_i_esc(saldos_i_formatear_monto($ingresosResumen, $monedaResumen)); ?></strong></div>
      <div class="balances-stat"><span>Egresos registrados en el rango (<?php echo saldos_i_esc($monedaResumen); ?>)</span><strong><?php echo saldos_i_esc(saldos_i_formatear_monto($egresosResumen, $monedaResumen)); ?></strong></div>
    </section>
    <?php if ($seleccionado === 'todos' && ($totalSaldoUsd != 0.0 || $totalIngresosUsd != 0.0 || $totalEgresosUsd != 0.0)): ?>
      <p class="balances-note">Los saldos en USD de Efectivo / Zelle se mantienen separados; no se mezclan con los totales en Bs.</p>
    <?php endif; ?>
    <?php if (!empty($cuentasCoberturaParcial)): ?>
      <div class="alert alert-warning"><strong>Cobertura parcial:</strong> <?php echo saldos_i_esc(implode(', ', $cuentasCoberturaParcial)); ?>. Los movimientos de esas cuentas llegan solo hasta las fechas informadas en cada fuente.</div>
    <?php endif; ?>
    <?php if (!empty($cuentasDiferencia)): ?>
      <div class="alert alert-danger"><strong>Revisar conciliación:</strong> <?php echo saldos_i_esc(implode(', ', $cuentasDiferencia)); ?> presentan diferencia entre el saldo calculado y el saldo final de la fuente.</div>
    <?php endif; ?>
    <div class="balances-toolbar">
      <strong><?php echo $seleccionado === 'todos' ? 'Filtros de cuenta y movimientos · selecciona un nombre para ver su detalle' : 'Cuenta seleccionada: ' . saldos_i_esc($seleccionado); ?></strong>
      <form method="get" action="">
        <label>Desde
          <input type="date" name="desde" min="<?php echo saldos_i_esc($fechaMinima); ?>" max="<?php echo saldos_i_esc($fechaMaxima); ?>" value="<?php echo saldos_i_esc($desde); ?>">
        </label>
        <label>Hasta
          <input type="date" name="hasta" min="<?php echo saldos_i_esc($fechaMinima); ?>" max="<?php echo saldos_i_esc($fechaMaxima); ?>" value="<?php echo saldos_i_esc($hasta); ?>">
        </label>
        <label>Cuenta
          <select name="banco" aria-label="Seleccionar cuenta">
          <option value="todos">Todas las cuentas</option>
          <?php foreach ($bancos as $banco): ?>
            <option value="<?php echo saldos_i_esc($banco['nombre']); ?>" <?php echo $seleccionado === $banco['nombre'] ? 'selected' : ''; ?>><?php echo saldos_i_esc($banco['nombre']); ?></option>
          <?php endforeach; ?>
          </select>
        </label>
        <label>Buscar texto o referencia
          <input type="search" name="buscar" maxlength="120" value="<?php echo saldos_i_esc($busqueda); ?>" placeholder="Ej. transferencia o referencia">
        </label>
        <label>Tipo
          <select name="tipo">
            <option value="">Todos</option>
            <option value="ingresos" <?php echo $tipoFiltro === 'ingresos' ? 'selected' : ''; ?>>Ingresos</option>
            <option value="egresos" <?php echo $tipoFiltro === 'egresos' ? 'selected' : ''; ?>>Egresos</option>
          </select>
        </label>
        <label>Categoría
          <select name="categoria">
            <option value="">Todas</option>
            <?php foreach ($categoriasDisponibles as $categoria): ?>
              <option value="<?php echo saldos_i_esc($categoria); ?>" <?php echo $categoriaFiltro === $categoria ? 'selected' : ''; ?>><?php echo saldos_i_esc($categoria); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Importe mínimo
          <input type="number" name="monto_min" min="0" step="0.01" value="<?php echo $montoMinimo === null ? '' : saldos_i_esc($montoMinimo); ?>">
        </label>
        <label>Importe máximo
          <input type="number" name="monto_max" min="0" step="0.01" value="<?php echo $montoMaximo === null ? '' : saldos_i_esc($montoMaximo); ?>">
        </label>
        <button type="submit" class="btn btn-primary"><i class="fas fa-filter" aria-hidden="true"></i> Filtrar</button>
        <a class="btn btn-outline-secondary" href="?<?php echo saldos_i_esc(http_build_query(array('desde' => $fechaMinima, 'hasta' => $fechaMaxima))); ?>">Limpiar filtros</a>
      </form>
    </div>
    <p class="balances-note">Las fechas y la cuenta actualizan el resumen; la búsqueda, tipo, categoría e importes filtran el detalle, los gráficos y la hoja de movimientos del Excel.</p>
    <div class="balances-table-wrap">
      <table class="balances-table">
        <colgroup><col style="width:13%"><col style="width:12%"><col style="width:12%"><col style="width:12%"><col style="width:12%"><col style="width:7%"><col style="width:7%"><col style="width:8%"><col style="width:8%"><col style="width:9%"></colgroup>
        <thead>
          <tr><th>Cuenta</th><th>Saldo inicial</th><th>Ingresos</th><th>Egresos</th><th>Saldo final</th><th>Inicio</th><th>Corte</th><th>Cobertura</th><th>Conciliación</th><th>Diferencia</th></tr>
        </thead>
        <tbody>
          <?php foreach ($bancos as $banco): ?>
            <?php if ($seleccionado !== 'todos' && $seleccionado !== $banco['nombre']) continue; ?>
            <tr>
              <td class="balances-bank"><a href="?<?php echo saldos_i_esc(http_build_query(array_merge($filtrosConsulta, array('banco' => $banco['nombre'])))); ?>" aria-label="Ver movimientos de <?php echo saldos_i_esc($banco['nombre']); ?>"><?php echo saldos_i_esc($banco['nombre']); ?></a><?php if (isset($banco['moneda']) && $banco['moneda'] === 'USD'): ?> <small>USD</small><?php endif; ?></td>
              <td><?php echo saldos_i_esc(saldos_i_formatear_monto($banco['saldo_inicio_periodo'], $banco['moneda'])); ?></td>
              <td><?php echo saldos_i_esc(saldos_i_formatear_monto($banco['ingresos'], $banco['moneda'])); ?></td>
              <td class="<?php echo (float) $banco['egresos'] > 0 ? 'balances-negative' : ''; ?>"><?php echo saldos_i_esc(saldos_i_formatear_monto($banco['egresos'], $banco['moneda'])); ?></td>
              <td class="<?php echo $banco['saldo_final_periodo'] !== null && (float) $banco['saldo_final_periodo'] < 0 ? 'balances-negative' : 'balances-final'; ?>"><?php echo saldos_i_esc(saldos_i_formatear_monto($banco['saldo_final_periodo'], $banco['moneda'])); ?></td>
              <td><?php echo $banco['fecha_inicio_periodo'] === null ? '—' : saldos_i_esc(date('d/m/Y', strtotime($banco['fecha_inicio_periodo']))); ?></td>
              <td><?php echo $banco['fecha_cierre_periodo'] === null ? '—' : saldos_i_esc(date('d/m/Y', strtotime($banco['fecha_cierre_periodo']))); ?></td>
              <td title="<?php echo saldos_i_esc($banco['cobertura']); ?>" aria-label="<?php echo saldos_i_esc($banco['cobertura']); ?>"><?php echo saldos_i_esc(saldos_i_cobertura_corta($banco['cobertura'])); ?></td>
              <td title="<?php echo saldos_i_esc($banco['estado_conciliacion']); ?>" aria-label="<?php echo saldos_i_esc($banco['estado_conciliacion']); ?>"><?php echo saldos_i_esc(saldos_i_conciliacion_corta($banco['estado_conciliacion'])); ?></td>
              <td><?php echo saldos_i_esc(saldos_i_formatear_monto($banco['diferencia_conciliacion'], $banco['moneda'])); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <section class="balances-analytics-card" aria-labelledby="diferencial-concreto-title" style="margin-top:18px">
      <h2 id="diferencial-concreto-title">Diferencial cambiario de Concreto (USD)</h2>
      <p class="balances-note">Movimientos tomados del campo “Despacho (USD)” de la macro de Concreto. Se muestran aparte y no se suman a los saldos bancarios ni a los totales en Bs.</p>
      <?php if ($errorDiferencialConcreto !== ''): ?>
        <div class="alert alert-warning">No se pudo cargar el diferencial de Concreto: <?php echo saldos_i_esc($errorDiferencialConcreto); ?></div>
      <?php elseif (empty($diferencialConcreto)): ?>
        <p class="balances-note">No hay movimientos de diferencial cambiario en el período seleccionado.</p>
      <?php else: ?>
        <?php $totalDiferencialUsd = 0.0; ?>
        <div class="balances-table-wrap">
          <table class="balances-table" style="min-width:520px;table-layout:auto">
            <thead><tr><th>Fecha</th><th>Cliente</th><th>Concepto</th><th>Monto (USD)</th></tr></thead>
            <tbody>
              <?php foreach ($diferencialConcreto as $movimientoDiferencial): ?>
                <?php if ($movimientoDiferencial['monto_usd'] !== null) $totalDiferencialUsd += (float) $movimientoDiferencial['monto_usd']; ?>
                <tr>
                  <td><?php echo saldos_i_esc(date('d/m/Y', strtotime($movimientoDiferencial['fecha']))); ?></td>
                  <td><?php echo saldos_i_esc($movimientoDiferencial['cliente'] !== '' ? $movimientoDiferencial['cliente'] : '—'); ?></td>
                  <td><?php echo saldos_i_esc($movimientoDiferencial['descripcion']); ?></td>
                  <td><?php echo saldos_i_esc(saldos_i_formatear_monto($movimientoDiferencial['monto_usd'], 'USD')); ?></td>
                </tr>
              <?php endforeach; ?>
              <tr><td colspan="3"><strong>Total diferencial (USD)</strong></td><td><strong><?php echo saldos_i_esc(saldos_i_formatear_monto($totalDiferencialUsd, 'USD')); ?></strong></td></tr>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
    <section class="balances-analytics" aria-label="Análisis de movimientos">
      <div class="balances-analytics-card">
        <h2>Ingresos y egresos por día</h2>
        <?php if (count($totalesDiarios) === 0): ?>
          <p class="balances-note">No hay movimientos que coincidan con los filtros actuales.</p>
        <?php else: ?>
          <?php
            ksort($totalesDiarios);
            $anchoGrafico = max(900, count($totalesDiarios) * 52);
            $altoGrafico = 220;
            $valorMaximo = 1.0;
            foreach ($totalesDiarios as $totalesDia) {
                $valorMaximo = max($valorMaximo, $totalesDia['ingresos'], $totalesDia['egresos']);
            }
            $grupoAncho = $anchoGrafico / count($totalesDiarios);
          ?>
          <div class="balances-chart-scroll">
            <svg class="balances-chart" width="<?php echo (int) $anchoGrafico; ?>" height="<?php echo (int) $altoGrafico; ?>" viewBox="0 0 <?php echo (int) $anchoGrafico; ?> <?php echo (int) $altoGrafico; ?>" role="img" aria-label="Gráfico diario de ingresos y egresos">
              <line x1="0" y1="160" x2="<?php echo (int) $anchoGrafico; ?>" y2="160" stroke="#94a3b8" stroke-width="1"></line>
              <?php $indiceDia = 0; foreach ($totalesDiarios as $fechaDia => $totalesDia): ?>
                <?php
                  $xGrupo = $indiceDia * $grupoAncho;
                  $altoIngreso = $totalesDia['ingresos'] / $valorMaximo * 125;
                  $altoEgreso = $totalesDia['egresos'] / $valorMaximo * 125;
                  $anchoBarra = min(16, $grupoAncho / 3);
                ?>
                <rect x="<?php echo number_format($xGrupo + $grupoAncho / 2 - $anchoBarra - 1, 2, '.', ''); ?>" y="<?php echo number_format(160 - $altoIngreso, 2, '.', ''); ?>" width="<?php echo number_format($anchoBarra, 2, '.', ''); ?>" height="<?php echo number_format($altoIngreso, 2, '.', ''); ?>" rx="2" fill="#16845b"><title><?php echo saldos_i_esc(date('d/m/Y', strtotime($fechaDia)) . ' · Ingresos: ' . saldos_i_formatear_monto($totalesDia['ingresos'], $monedaResumen)); ?></title></rect>
                <rect x="<?php echo number_format($xGrupo + $grupoAncho / 2 + 1, 2, '.', ''); ?>" y="<?php echo number_format(160 - $altoEgreso, 2, '.', ''); ?>" width="<?php echo number_format($anchoBarra, 2, '.', ''); ?>" height="<?php echo number_format($altoEgreso, 2, '.', ''); ?>" rx="2" fill="#c2413b"><title><?php echo saldos_i_esc(date('d/m/Y', strtotime($fechaDia)) . ' · Egresos: ' . saldos_i_formatear_monto($totalesDia['egresos'], $monedaResumen)); ?></title></rect>
                <text x="<?php echo number_format($xGrupo + $grupoAncho / 2, 2, '.', ''); ?>" y="185" text-anchor="middle" font-size="10" fill="#475569"><?php echo saldos_i_esc(date('d/m', strtotime($fechaDia))); ?></text>
                <?php $indiceDia++; ?>
              <?php endforeach; ?>
            </svg>
          </div>
          <div class="balances-chart-legend"><span><i class="balances-legend-income"></i> Ingresos</span><span><i class="balances-legend-expense"></i> Egresos</span></div>
        <?php endif; ?>
      </div>
      <div class="balances-analytics-card">
        <h2>Totales por categoría</h2>
        <?php if (count($totalesCategoria) === 0): ?>
          <p class="balances-note">Sin movimientos para resumir.</p>
        <?php else: ?>
          <div class="balances-category-wrap">
            <table class="balances-category-table">
              <thead><tr><th>Categoría</th><th>Ingresos (<?php echo saldos_i_esc($monedaResumen); ?>)</th><th>Egresos (<?php echo saldos_i_esc($monedaResumen); ?>)</th></tr></thead>
              <tbody>
                <?php ksort($totalesCategoria); foreach ($totalesCategoria as $nombreCategoria => $totalesCategoriaBanco): ?>
                  <tr><td><?php echo saldos_i_esc($nombreCategoria); ?></td><td><?php echo saldos_i_esc(saldos_i_numero($totalesCategoriaBanco['ingresos'])); ?></td><td><?php echo saldos_i_esc(saldos_i_numero($totalesCategoriaBanco['egresos'])); ?></td></tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </section>
    <?php if ($seleccionado !== 'todos'): ?>
      <section class="balances-detail" aria-labelledby="movimientos-cuenta">
        <div class="balances-detail-heading">
          <div>
            <h2 id="movimientos-cuenta">Movimientos de <?php echo saldos_i_esc($bancoSeleccionado['nombre']); ?></h2>
            <div class="balances-note">Mostrando <?php echo count($movimientosDetalle); ?> movimientos que coinciden con la búsqueda y filtros aplicados.</div>
          </div>
          <a class="btn btn-outline-secondary balances-back-link" href="?<?php echo saldos_i_esc(http_build_query(array_merge($filtrosConsulta, array('banco' => 'todos')))); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Todas las cuentas</a>
        </div>
        <?php if (empty($bancoSeleccionado['fuente_movimientos'])): ?>
          <div class="alert alert-warning"><?php echo saldos_i_esc($bancoSeleccionado['cobertura']); ?>. No hay un detalle de transacciones disponible para esta cuenta.</div>
        <?php elseif (count($movimientosDetalle) === 0): ?>
          <div class="alert alert-info">No hay movimientos que coincidan con los filtros aplicados dentro de la cobertura disponible.</div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
    <?php if ($seleccionado === 'todos' || !empty($bancoSeleccionado['fuente_movimientos'])): ?>
      <section class="balances-detail" aria-labelledby="movimientos-cuenta">
        <?php if ($seleccionado === 'todos'): ?>
          <div class="balances-detail-heading"><h2 id="movimientos-cuenta">Movimientos de todas las cuentas</h2><span><?php echo count($movimientosFiltrados); ?> registros encontrados</span></div>
        <?php endif; ?>
        <?php if ($seleccionado === 'todos' && count($movimientosFiltrados) === 0): ?>
          <div class="alert alert-info">No hay movimientos que coincidan con la búsqueda y filtros actuales.</div>
        <?php elseif ($seleccionado === 'todos' || count($movimientosDetalle) > 0): ?>
          <div class="balances-detail-wrap">
            <table class="balances-detail-table">
              <colgroup><col style="width:10%"><col style="width:8%"><col style="width:6%"><col style="width:11%"><col style="width:19%"><col style="width:7%"><col style="width:12%"><col style="width:9%"><col style="width:9%"><col style="width:9%"></colgroup>
              <thead><tr><th>Cuenta</th><th>Fecha</th><th>Hora</th><th>Referencia</th><th>Descripción</th><th>Tipo</th><th>Categoría</th><th>Ingreso</th><th>Egreso</th><th>Saldo mov.</th></tr></thead>
              <tbody>
                <?php foreach ($seleccionado === 'todos' ? $movimientosFiltrados : $movimientosDetalle as $movimiento): ?>
                  <?php
                    $horaMovimiento = substr($movimiento['fecha_hora'], 11);
                    $tipoMovimiento = $movimiento['tipo'] !== '' ? $movimiento['tipo'] : ($movimiento['monto'] > 0 ? 'Ingreso' : 'Egreso');
                  ?>
                  <tr>
                    <td><?php echo saldos_i_esc($movimiento['cuenta']); ?><?php if ($movimiento['moneda'] === 'USD'): ?> (USD)<?php endif; ?></td>
                    <td><?php echo saldos_i_esc(date('d/m/Y', strtotime($movimiento['fecha']))); ?></td>
                    <td><?php echo $horaMovimiento === '00:00:00' ? '—' : saldos_i_esc(substr($horaMovimiento, 0, 5)); ?></td>
                    <td><?php echo $movimiento['referencia'] === '' ? '—' : saldos_i_esc($movimiento['referencia']); ?></td>
                    <td><?php echo $movimiento['descripcion'] === '' ? '—' : saldos_i_esc($movimiento['descripcion']); ?></td>
                    <td><?php echo saldos_i_esc($tipoMovimiento); ?></td>
                    <td><?php echo saldos_i_esc($movimiento['categoria']); ?></td>
                    <td><?php echo $movimiento['ingreso'] > 0 ? saldos_i_esc(saldos_i_formatear_monto($movimiento['ingreso'], $movimiento['moneda'])) : '—'; ?></td>
                    <td class="balances-negative"><?php echo $movimiento['egreso'] > 0 ? saldos_i_esc(saldos_i_formatear_monto($movimiento['egreso'], $movimiento['moneda'])) : '—'; ?></td>
                    <td><?php echo saldos_i_esc(saldos_i_formatear_monto($movimiento['saldo'], $movimiento['moneda'])); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
    <?php if ($esAdministrador): ?>
      <section class="balances-upload">
        <h2>Actualizar estado de cuenta</h2>
        <p>Selecciona una cuenta existente o escribe una nueva. El sistema extrae y registra automáticamente los movimientos. Si no puede interpretar una fila, rechazará todo el archivo para evitar una carga incompleta. Las demás fechas de la cuenta se conservan; archivos de hasta 15 MB.</p>
        <?php
          $cuentasDisponibles = array('BANCAMIGA', 'BANESCO', 'BANPLUS', 'PLAZA', 'PLAZA ANDREA', 'PLAZA DOUGLAS', 'VENEZUELA ACM', 'ELI VENEZUELA', '100% TAR', '100% TRANSFERENCIA');
          foreach ($bancos as $cuentaDisponible) {
              $cuentasDisponibles[] = $cuentaDisponible['nombre'];
          }
          $cuentasDisponibles = array_unique($cuentasDisponibles);
        ?>
        <form action="../bd/saldos_cargar_estado_generico.php" method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?php echo saldos_i_esc($csrfEstado); ?>">
          <label>Cuenta
            <input type="text" name="cuenta_generica" list="saldos-cuentas-disponibles" maxlength="80" autocomplete="off" placeholder="Selecciona o escribe el nombre" required>
            <datalist id="saldos-cuentas-disponibles">
              <?php foreach ($cuentasDisponibles as $cuentaCargable): ?>
                <option value="<?php echo saldos_i_esc($cuentaCargable); ?>"></option>
              <?php endforeach; ?>
            </datalist>
          </label>
          <label>Estado de cuenta (.pdf, .xls, .xlsx, .jpg o .png)
            <input type="file" name="archivo_generico" accept=".xls,.xlsx,.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
          </label>
          <button type="submit" class="btn btn-primary"><i class="fas fa-upload" aria-hidden="true"></i> Extraer y cargar</button>
        </form>
        <small>El Excel debe incluir encabezados reconocibles de fecha e importe, abono o cargo. Los PDF escaneados sin texto seleccionable no se pueden leer. Las imágenes se aceptan para 100% TAR y 100% TRANSFERENCIA y requieren Tesseract instalado en el servidor.</small>
      </section>
    <?php endif; ?>
    <p class="balances-note balances-disclaimer">Las cuentas con cobertura parcial muestran solo movimientos documentados hasta el corte indicado. Las categorías se asignan automáticamente por palabras clave; revisa «Sin clasificar» y valida los casos dudosos. “—” significa que la fuente no permite verificar el dato; no se interpreta como cero.</p>
  <?php endif; ?>
</main>
</body>
</html>
