<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../bd/ingresos_semestre_i_2027.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$nombreUsuario = trim((string) ($usuario['nombre'] ?? ($usuario['usuario'] ?? ($usuario['email'] ?? 'Administrador'))));
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/ingresos_semestre_i_2027.php');
    exit;
}

$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$saldosUrl = $esAdministrador ? 'saldos_semestre_i_2027.php' : '../views_usuario/saldos_semestre_i_2027.php';
$fechaMinima = '2026-11-11';
$fechaMaxima = $fechaMinima;
$errorReporte = '';
$errorAjuste = '';
$mensajeAjuste = isset($_GET['ajustado']) && $_GET['ajustado'] === '1'
    ? 'El ajuste de ingresos se guardó correctamente.'
    : '';
$avisos = array();
$filas = array();
$resumen = array();
if (!isset($_SESSION['ingresos_i_2027_csrf'])) {
    $_SESSION['ingresos_i_2027_csrf'] = bin2hex(random_bytes(32));
}

function ingresos_i_vista_esc($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function ingresos_i_vista_fecha($valor)
{
    return ingresos_i_2027_fecha_valida($valor) ? date('d/m/Y', strtotime($valor)) : '—';
}

function ingresos_i_vista_monto($valor, $moneda = '')
{
    if ($valor === null || $valor === '') {
        return '—';
    }
    return ($moneda !== '' ? $moneda . ' ' : '') . number_format((float) $valor, 2, ',', '.');
}

function ingresos_i_vista_csv($valor)
{
    $valor = (string) ($valor ?? '');
    if (preg_match('/^\s*[=+\-@]/u', $valor)) {
        $valor = "'" . $valor;
    }
    return $valor;
}

function ingresos_i_vista_clase_tipo($tipo)
{
    $clases = array(
        'Asfalto' => 'asfalto',
        'Agregados' => 'agregados',
        'Concreto' => 'concreto',
        'Ingreso intercuentas' => 'intercuentas',
        'Liberación de fondos' => 'liberacion',
        'Movimientos Revertidos' => 'revertidos',
        'Reintegro' => 'reintegro',
        'Devolución' => 'devolucion',
        'Otros ingresos' => 'otros',
        'Intereses' => 'otros',
    );

    return isset($clases[$tipo]) ? $clases[$tipo] : 'otros';
}

function ingresos_i_vista_resumen($filas, $campo)
{
    $resumen = array();
    foreach ($filas as $fila) {
        if ($campo === 'material' && ($fila['tipo'] ?? '') !== 'Agregados') {
            continue;
        }
        if ($campo === 'mes') {
            $clave = substr($fila['fecha'], 0, 7);
            $nombre = $clave !== '' ? date('m/Y', strtotime($clave . '-01')) : 'Sin fecha';
        } else {
            $nombre = trim((string) ($fila[$campo] ?? ''));
            if ($nombre === '') {
                $nombre = $campo === 'banco'
                    ? 'Sin cuenta identificada'
                    : ($campo === 'material' ? 'Tipo de agregado sin identificar' : 'Cliente sin identificar');
            }
            $clave = ingresos_i_2027_normalizar($nombre);
        }
        if (!isset($resumen[$clave])) {
            $resumen[$clave] = array(
                'nombre' => $nombre,
                'filas' => 0,
                'bs' => 0.0,
                'usd' => 0.0,
                'intercuentas_bs' => 0.0,
                'intercuentas_usd' => 0.0,
                'pendientes' => 0,
                'tipo' => $campo === 'tipo' ? $nombre : '',
            );
        }
        $resumen[$clave]['filas']++;
        if (($fila['tipo'] ?? '') === 'Ingreso intercuentas' && !empty($fila['incluido_en_total'])) {
            $resumen[$clave]['intercuentas_bs'] += (float) ($fila['monto_bs'] ?? 0);
            $resumen[$clave]['intercuentas_usd'] += (float) ($fila['monto_usd'] ?? 0);
        } elseif (empty($fila['incluido_en_total']) && ($fila['estado_cruce'] ?? '') !== 'Excluido manualmente') {
            $resumen[$clave]['pendientes']++;
        } elseif (($fila['tipo'] ?? '') !== 'Ingreso intercuentas' && !empty($fila['incluido_en_total'])) {
            $resumen[$clave]['bs'] += (float) ingresos_i_2027_monto_aplicado($fila, 'bs');
            $resumen[$clave]['usd'] += (float) ingresos_i_2027_monto_aplicado($fila, 'usd');
        }
    }
    uasort($resumen, function ($filaA, $filaB) {
        return strcasecmp($filaA['nombre'], $filaB['nombre']);
    });

    return $resumen;
}

function ingresos_i_vista_candidatos($fila, $opcionesBanco)
{
    $candidatos = array();
    $fechaRecibo = strtotime((string) ($fila['fecha'] ?? ''));
    if ($fechaRecibo === false) {
        return array();
    }
    foreach ($opcionesBanco as $opcion) {
        if (in_array($opcion['estado_cruce'], array('Cruce único', 'Cruce manual', 'Cruce agrupado', 'Cruce por referencia', 'Pago parcial', 'Excluido manualmente'), true)
            || in_array($opcion['tipo'], array('Ingreso intercuentas', 'Devolución'), true)) {
            continue;
        }
        $dias = (int) floor(abs($fechaRecibo - strtotime($opcion['fecha'])) / 86400);
        if ($dias > 14) {
            continue;
        }
        $diferencia = 1.0;
        if ((float) ($fila['monto_bs'] ?? 0) > 0) {
            $diferencia = abs((float) $fila['monto_bs'] - (float) $opcion['monto_bs'])
                / max((float) $fila['monto_bs'], (float) $opcion['monto_bs'], 1);
        } elseif ((float) ($fila['monto_usd'] ?? 0) > 0 && (float) ($opcion['monto_usd'] ?? 0) > 0) {
            $diferencia = abs((float) $fila['monto_usd'] - (float) $opcion['monto_usd'])
                / max((float) $fila['monto_usd'], (float) $opcion['monto_usd'], 1);
        }
        $referencia = ingresos_i_2027_compartir_referencia(
            (string) ($fila['referencia'] ?? ''),
            (string) ($opcion['referencia'] ?? '')
        );
        if (!$referencia && $diferencia > 0.20) {
            continue;
        }
        $candidatos[] = array(
            'opcion' => $opcion,
            'score' => ($referencia ? 0 : 1) + ($diferencia * 4) + ($dias / 100),
        );
    }
    usort($candidatos, function ($a, $b) {
        return $a['score'] <=> $b['score'];
    });
    $candidatos = array_slice($candidatos, 0, 10);

    return array_map(function ($candidato) {
        return $candidato['opcion'];
    }, $candidatos);
}

try {
    $fechaMaxima = saldos_semestre_i_fecha_maxima_disponible();
} catch (Throwable $excepcion) {
    $errorReporte = $excepcion->getMessage();
}
$desde = isset($_GET['desde']) && is_string($_GET['desde']) && ingresos_i_2027_fecha_valida($_GET['desde'])
    ? max($fechaMinima, min($fechaMaxima, $_GET['desde']))
    : $fechaMinima;
$hasta = isset($_GET['hasta']) && is_string($_GET['hasta']) && ingresos_i_2027_fecha_valida($_GET['hasta'])
    ? max($fechaMinima, min($fechaMaxima, $_GET['hasta']))
    : $fechaMaxima;
if ($desde > $hasta) {
    $fechaTemporal = $desde;
    $desde = $hasta;
    $hasta = $fechaTemporal;
}
$tipoSeleccionado = isset($_GET['tipo']) && is_string($_GET['tipo']) ? trim($_GET['tipo']) : '';
$tiposPermitidos = array(
    ''
);
foreach (ingresos_i_2027_tipos_permitidos() as $tipoPermitido) {
    $tiposPermitidos[] = $tipoPermitido;
}
if (!in_array($tipoSeleccionado, $tiposPermitidos, true)) {
    $tipoSeleccionado = '';
}
$buscar = isset($_GET['buscar']) && is_string($_GET['buscar']) ? trim(substr($_GET['buscar'], 0, 120)) : '';
$bancoSeleccionado = isset($_GET['banco']) && is_string($_GET['banco']) ? trim($_GET['banco']) : '';
$clienteSeleccionado = isset($_GET['cliente']) && is_string($_GET['cliente']) ? trim($_GET['cliente']) : '';
$materialSeleccionado = isset($_GET['material']) && is_string($_GET['material']) ? trim($_GET['material']) : '';
$reporte = null;

if ($errorReporte === '') {
    try {
        $reporte = ingresos_i_2027_armar_reporte($desde, $hasta);
        $avisos = $reporte['avisos'];
    } catch (Throwable $excepcion) {
        error_log('Error al generar el reporte de ingresos del Semestre I 2027: ' . $excepcion->getMessage());
        $errorReporte = $excepcion->getMessage();
    }
}

$materialesDisponibles = array('VARIOS' => 'VARIOS');
foreach (agregados_importador::tiposAgregado() as $materialAgregado) {
    $materialesDisponibles[$materialAgregado] = $materialAgregado;
}
if ($reporte !== null) {
    foreach ($reporte['filas'] as $filaReporte) {
        if (($filaReporte['tipo'] ?? '') !== 'Agregados' || trim((string) ($filaReporte['material'] ?? '')) === '') {
            continue;
        }
        $material = agregados_importador::normalizarMaterial($filaReporte['material']);
        if ($material !== '') {
            $materialesDisponibles[$material] = $material;
        }
    }
}
asort($materialesDisponibles);
if ($materialSeleccionado !== '' && !isset($materialesDisponibles[$materialSeleccionado])) {
    $materialSeleccionado = '';
}

if ($reporte !== null && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$esAdministrador) {
            throw new RuntimeException('Solo un administrador puede guardar ajustes de ingresos.');
        }
        $token = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
        if (!hash_equals($_SESSION['ingresos_i_2027_csrf'], $token)) {
            throw new RuntimeException('La sesión del formulario venció; actualiza la página e intenta nuevamente.');
        }
        $grupo = isset($_POST['grupo']) && is_string($_POST['grupo']) ? $_POST['grupo'] : '';
        $id = isset($_POST['id']) && is_string($_POST['id']) ? $_POST['id'] : '';
        $filaObjetivo = null;
        foreach ($reporte['filas'] as $filaReporte) {
            if (($filaReporte['id'] ?? '') === $id) {
                $filaObjetivo = $filaReporte;
                break;
            }
        }
        if ($filaObjetivo === null
            || ($grupo === 'bancos' && ($filaObjetivo['origen_sistema'] ?? '') !== 'banco')
            || ($grupo === 'recibos' && ($filaObjetivo['origen_sistema'] ?? '') !== 'recibo')) {
            throw new RuntimeException('El movimiento que intentas ajustar ya no está disponible en este período.');
        }
        $modo = isset($_POST['modo']) && is_string($_POST['modo']) ? $_POST['modo'] : '';
        $tipo = isset($_POST['tipo']) && is_string($_POST['tipo']) ? ingresos_i_2027_ajuste_tipo($_POST['tipo']) : '';
        $cliente = isset($_POST['cliente']) && is_string($_POST['cliente']) ? trim(substr($_POST['cliente'], 0, 180)) : '';
        $material = isset($_POST['material']) && is_string($_POST['material']) ? trim($_POST['material']) : '';
        if ($modo !== 'excluir' && $tipo === 'Agregados') {
            $material = agregados_importador::normalizarMaterial($material);
            if ($material === '' || !isset($materialesDisponibles[$material])) {
                throw new RuntimeException('Selecciona el tipo de agregado para guardar esta clasificación.');
            }
        } else {
            $material = '';
        }
        $observaciones = isset($_POST['observaciones']) && is_string($_POST['observaciones'])
            ? trim(substr($_POST['observaciones'], 0, 500))
            : '';
        $montoAplicadoTexto = isset($_POST['monto_usd_aplicado']) && is_string($_POST['monto_usd_aplicado'])
            ? trim($_POST['monto_usd_aplicado'])
            : '';
        $montoAplicadoUsd = null;
        if ($montoAplicadoTexto !== '') {
            if (!is_numeric($montoAplicadoTexto) || (float) $montoAplicadoTexto <= 0) {
                throw new RuntimeException('El monto aplicado debe ser un valor mayor que cero.');
            }
            $montoAplicadoUsd = round((float) $montoAplicadoTexto, 2);
        }
        $ajuste = array(
            'modo' => $modo,
            'tipo' => $tipo,
            'cliente' => $cliente,
            'material' => $material,
            'observaciones' => $observaciones,
        );
        if ($grupo === 'bancos') {
            if (!in_array($modo, array('clasificar', 'excluir'), true)
                || ($modo === 'clasificar' && $tipo === '')) {
                throw new RuntimeException('Selecciona una categoría válida para este movimiento.');
            }
            if ($montoAplicadoUsd !== null) {
                if ($modo !== 'clasificar' || !is_numeric($filaObjetivo['monto_usd'] ?? null)
                    || $montoAplicadoUsd > (float) $filaObjetivo['monto_usd'] + 0.005) {
                    throw new RuntimeException('El monto aplicado debe corresponder a una parte del depósito y solo puede guardarse al clasificarlo.');
                }
                $ajuste['monto_usd_aplicado'] = $montoAplicadoUsd;
            }
        } else {
            if (!in_array($modo, array('clasificar', 'relacionar', 'manual', 'excluir'), true)
                || ($modo !== 'excluir' && $tipo === '')) {
                throw new RuntimeException('Selecciona una acción y categoría válidas para este cobro.');
            }
            if ($montoAplicadoUsd !== null && $modo !== 'relacionar') {
                throw new RuntimeException('El monto aplicado solo se puede guardar al relacionar el cobro con un depósito.');
            }
            if ($modo === 'relacionar') {
                $creditoId = isset($_POST['credito_id']) && is_string($_POST['credito_id']) ? $_POST['credito_id'] : '';
                $opcionBanco = null;
                foreach ($reporte['opciones_banco'] as $opcion) {
                    if ($opcion['id'] === $creditoId) {
                        $opcionBanco = $opcion;
                        break;
                    }
                }
                if ($opcionBanco === null
                    || in_array($opcionBanco['estado_cruce'], array('Cruce único', 'Cruce manual', 'Excluido manualmente'), true)
                    || $opcionBanco['tipo'] === 'Ingreso intercuentas') {
                    throw new RuntimeException('El movimiento bancario elegido ya está conciliado, excluido o marcado intercuentas.');
                }
                if ($montoAplicadoUsd !== null
                    && (!is_numeric($filaObjetivo['monto_usd'] ?? null)
                        || !is_numeric($opcionBanco['monto_usd'] ?? null)
                        || $montoAplicadoUsd > min((float) $filaObjetivo['monto_usd'], (float) $opcionBanco['monto_usd']) + 0.005)) {
                    throw new RuntimeException('El monto aplicado no puede superar el cobro ni el depósito relacionado.');
                }
                $ajustesActuales = ingresos_i_2027_leer_ajustes();
                foreach ($ajustesActuales['recibos'] as $idRecibo => $ajusteActual) {
                    if ($idRecibo !== $id && is_array($ajusteActual) && ($ajusteActual['modo'] ?? '') === 'relacionar'
                        && ($ajusteActual['credito_id'] ?? '') === $creditoId) {
                        throw new RuntimeException('Ese movimiento bancario ya fue asignado a otro cobro.');
                    }
                }
                $ajuste['credito_id'] = $creditoId;
                if ($montoAplicadoUsd !== null) {
                    $ajuste['monto_usd_aplicado'] = $montoAplicadoUsd;
                }
            }
            if ($modo === 'manual' && (($_POST['confirmar_manual'] ?? '') !== '1')) {
                throw new RuntimeException('Confirma que el cobro no aparece en ninguna cuenta bancaria antes de incluirlo.');
            }
        }
        ingresos_i_2027_guardar_ajuste($grupo, $id, $ajuste, $nombreUsuario);
        $parametrosVista = array('desde' => $desde, 'hasta' => $hasta);
        $parametrosVista['ajustado'] = '1';
        foreach (array('tipo' => $tipoSeleccionado, 'buscar' => $buscar, 'banco' => $bancoSeleccionado, 'cliente' => $clienteSeleccionado, 'material' => $materialSeleccionado) as $clave => $valor) {
            if ($valor !== '') {
                $parametrosVista[$clave] = $valor;
            }
        }
        header('Location: ' . basename($scriptName) . '?' . http_build_query($parametrosVista));
        exit;
    } catch (Throwable $excepcion) {
        error_log('Error al guardar ajuste del reporte de ingresos: ' . $excepcion->getMessage());
        $errorAjuste = $excepcion->getMessage();
    }
}

if ($reporte !== null) {
    try {
        foreach ($reporte['filas'] as $fila) {
            if ($tipoSeleccionado !== '' && $fila['tipo'] !== $tipoSeleccionado) {
                continue;
            }
            if ($bancoSeleccionado !== '' && ($fila['banco'] ?? '') !== $bancoSeleccionado) {
                continue;
            }
            if ($clienteSeleccionado !== '' && ($fila['cliente'] ?? '') !== $clienteSeleccionado) {
                continue;
            }
            if ($materialSeleccionado !== '' && agregados_importador::normalizarMaterial($fila['material'] ?? '') !== $materialSeleccionado) {
                continue;
            }
            if ($buscar !== '') {
                $texto = ingresos_i_2027_normalizar(implode(' ', array(
                    (string) ($fila['referencia'] ?? ''),
                    (string) ($fila['descripcion'] ?? ''),
                    (string) ($fila['tipo'] ?? ''),
                    (string) ($fila['cliente'] ?? ''),
                    (string) ($fila['material'] ?? ''),
                    (string) ($fila['observaciones'] ?? ''),
                    (string) ($fila['banco'] ?? '')
                )));
                if (strpos($texto, ingresos_i_2027_normalizar($buscar)) === false) {
                    continue;
                }
            }
            $filas[] = $fila;
        }

        if (isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="ingresos_semestre_i_2027.csv"');
            echo "\xEF\xBB\xBF";
            $salida = fopen('php://output', 'w');
            if ($salida === false) {
                throw new RuntimeException('No se pudo preparar la descarga CSV.');
            }
            fputcsv($salida, array('FECHA', 'REFERENCIA', 'DESCRIPCION', 'MONTO RECIBIDO (Bs.)', 'TASA (Bs/USD)', 'MONTO RECIBIDO ($)', 'MONTO APLICADO (Bs.)', 'MONTO APLICADO ($)', 'EXCEDENTE NO APLICADO ($)', 'SALDO PENDIENTE DE DESPACHO ($)', 'TIPO DE INGRESO', 'TIPO DE AGREGADO', 'CLIENTE', 'OBSERVACIONES', 'BANCO / CUENTA', 'ESTADO DE CRUCE', 'INCLUIDO EN TOTAL'), ';');
            foreach ($filas as $fila) {
                fputcsv($salida, array(
                    ingresos_i_vista_csv($fila['fecha']),
                    ingresos_i_vista_csv($fila['referencia']),
                    ingresos_i_vista_csv($fila['descripcion']),
                    $fila['monto_bs'] === null ? '' : number_format((float) $fila['monto_bs'], 2, ',', ''),
                    $fila['tasa'] === null ? '' : number_format((float) $fila['tasa'], 4, ',', ''),
                    $fila['monto_usd'] === null ? '' : number_format((float) $fila['monto_usd'], 2, ',', ''),
                    ingresos_i_2027_monto_aplicado($fila, 'bs') === null
                        ? ''
                        : number_format((float) ingresos_i_2027_monto_aplicado($fila, 'bs'), 2, ',', ''),
                    ingresos_i_2027_monto_aplicado($fila, 'usd') === null
                        ? ''
                        : number_format((float) ingresos_i_2027_monto_aplicado($fila, 'usd'), 2, ',', ''),
                    isset($fila['monto_usd_excedente']) ? number_format((float) $fila['monto_usd_excedente'], 2, ',', '') : '',
                    isset($fila['monto_usd_pendiente']) ? number_format((float) $fila['monto_usd_pendiente'], 2, ',', '') : '',
                    ingresos_i_vista_csv($fila['tipo']),
                    ingresos_i_vista_csv($fila['material'] ?? ''),
                    ingresos_i_vista_csv($fila['cliente']),
                    ingresos_i_vista_csv($fila['observaciones']),
                    ingresos_i_vista_csv($fila['banco'] ?? ''),
                    ingresos_i_vista_csv($fila['estado_cruce'] ?? ''),
                    empty($fila['incluido_en_total']) ? 'No' : 'Sí'
                ), ';');
            }
            fclose($salida);
            exit;
        }
    } catch (Throwable $excepcion) {
        error_log('Error al filtrar o exportar el reporte de ingresos: ' . $excepcion->getMessage());
        $errorReporte = $excepcion->getMessage();
    }
}

$totalOperativoBs = 0.0;
$totalOperativoUsd = 0.0;
$totalIntercuentasBs = 0.0;
$totalIntercuentasUsd = 0.0;
$pendientesCruce = 0;
foreach ($filas as $fila) {
    if ($fila['tipo'] === 'Ingreso intercuentas') {
        if (!empty($fila['incluido_en_total'])) {
            $totalIntercuentasBs += (float) ingresos_i_2027_monto_aplicado($fila, 'bs');
            $totalIntercuentasUsd += (float) ingresos_i_2027_monto_aplicado($fila, 'usd');
        }
    } elseif (($fila['estado_cruce'] ?? '') === 'Excluido manualmente') {
        continue;
    } elseif (empty($fila['incluido_en_total']) && ($fila['estado_cruce'] ?? '') !== 'Excluido manualmente') {
        $pendientesCruce++;
    } else {
        $totalOperativoBs += (float) ingresos_i_2027_monto_aplicado($fila, 'bs');
        $totalOperativoUsd += (float) ingresos_i_2027_monto_aplicado($fila, 'usd');
    }
}
$parametrosExportacion = array('desde' => $desde, 'hasta' => $hasta);
if ($tipoSeleccionado !== '') {
    $parametrosExportacion['tipo'] = $tipoSeleccionado;
}
if ($bancoSeleccionado !== '') {
    $parametrosExportacion['banco'] = $bancoSeleccionado;
}
if ($clienteSeleccionado !== '') {
    $parametrosExportacion['cliente'] = $clienteSeleccionado;
}
if ($materialSeleccionado !== '') {
    $parametrosExportacion['material'] = $materialSeleccionado;
}
if ($buscar !== '') {
    $parametrosExportacion['buscar'] = $buscar;
}
$urlCsv = 'ingresos_semestre_i_2027.php?' . http_build_query($parametrosExportacion + array('exportar' => 'csv'));
$urlVista = 'ingresos_semestre_i_2027.php?' . http_build_query($parametrosExportacion);
$resumenPorTipo = ingresos_i_vista_resumen($filas, 'tipo');
$resumenPorMaterial = ingresos_i_vista_resumen($filas, 'material');
$resumenPorMes = ingresos_i_vista_resumen($filas, 'mes');
$resumenPorBanco = ingresos_i_vista_resumen($filas, 'banco');
$resumenPorCliente = ingresos_i_vista_resumen($filas, 'cliente');
$bancosDisponibles = array();
$clientesDisponibles = array();
if ($reporte !== null) {
    foreach ($reporte['filas'] as $filaReporte) {
        $banco = trim((string) ($filaReporte['banco'] ?? ''));
        $cliente = trim((string) ($filaReporte['cliente'] ?? ''));
        if ($banco !== '') {
            $bancosDisponibles[$banco] = $banco;
        }
        if ($cliente !== '') {
            $clientesDisponibles[$cliente] = $cliente;
        }
    }
}
ksort($bancosDisponibles, SORT_NATURAL | SORT_FLAG_CASE);
ksort($clientesDisponibles, SORT_NATURAL | SORT_FLAG_CASE);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ingresos · Semestre I 2027 | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root { --income-primary:#36566f; --income-border:#e2e8f0; --income-bg:#f4f6f8; }
    body { background:var(--income-bg); }
    .income-page { padding-top:24px; padding-bottom:30px; }
    .income-nav { display:flex; flex-wrap:wrap; gap:7px; }
    .income-nav .portal-nav-link.active { background:var(--income-primary); }
    .income-hero { margin-bottom:20px; padding:28px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#36566f,#243746); box-shadow:0 10px 25px rgba(36,55,70,.18); }
    .income-hero h1 { margin:5px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .income-hero p { margin:0; opacity:.94; }
    .income-card,.income-panel,.income-alert { margin-bottom:18px; border:1px solid var(--income-border); border-radius:10px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .income-card { padding:18px 20px; }
    .income-card span { display:block; color:#64748b; font-size:11px; font-weight:800; letter-spacing:.04em; text-transform:uppercase; }
    .income-card strong { display:block; margin-top:5px; color:#1e293b; font-size:21px; }
    .income-filters { display:flex; flex-wrap:wrap; align-items:end; gap:12px; padding:18px; }
    .income-filters label { margin:0; color:#475569; font-size:12px; font-weight:700; }
    .income-filters input,.income-filters select { display:block; min-width:150px; margin-top:5px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; background:#fff; }
    .income-button { display:inline-flex; align-items:center; gap:7px; padding:9px 13px; border:0; border-radius:6px; background:var(--income-primary); color:#fff; font-weight:700; }
    .income-button:hover,.income-button:focus { background:#243746; color:#fff; text-decoration:none; }
    .income-panel { padding:18px; }
    .income-panel h2 { margin:0 0 5px; color:#1e293b; font-size:16px; font-weight:800; }
    .income-note { margin:0 0 14px; color:#64748b; font-size:12px; }
    .income-alert { padding:13px 16px; color:#5f4b1b; background:#fff8e6; border-color:#f1d58a; font-size:13px; }
    .income-alert.error { color:#842029; background:#fff1f1; border-color:#f1b6b6; }
    .income-table-wrap { overflow:auto; }
    .income-table { min-width:1200px; margin:0; font-size:12px; }
    .income-table th { color:#475569; font-size:10px; text-transform:uppercase; white-space:nowrap; }
    .income-table td,.income-table th { vertical-align:middle; }
    .income-table td:nth-child(3),.income-table td:nth-child(9) { min-width:190px; white-space:normal; }
    .income-table td:nth-child(9) { min-width:260px; color:#64748b; }
    .income-table .money { text-align:right; white-space:nowrap; }
    .income-badge { display:inline-block; padding:4px 7px; border-radius:12px; background:#e8f0f5; color:#36566f; font-size:10px; font-weight:800; white-space:nowrap; }
    .income-badge--internal { background:#fff1cc; color:#805600; }
    .income-badge--pending { background:#fff1f1; color:#842029; }
    .income-badge--asfalto { background:#ffedd5; color:#9a3412; }
    .income-badge--agregados { background:#dcfce7; color:#166534; }
    .income-badge--concreto { background:#dbeafe; color:#1e40af; }
    .income-badge--intercuentas { background:#f3e8ff; color:#6b21a8; }
    .income-badge--liberacion { background:#cffafe; color:#155e75; }
    .income-badge--revertidos { background:#fee2e2; color:#991b1b; }
    .income-badge--reintegro { background:#fce7f3; color:#9d174d; }
    .income-badge--devolucion { background:#fef3c7; color:#92400e; }
    .income-badge--otros { background:#e2e8f0; color:#334155; }
    .income-state-pending { display:inline-block; margin-top:4px; padding:3px 6px; border-radius:10px; background:#fff1f1; color:#842029; font-size:10px; font-weight:800; }
    .income-legend { display:flex; flex-wrap:wrap; gap:7px; margin:0 0 14px; }
    .income-summary { margin:18px 0; }
    .income-summary-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:14px; }
    .income-summary-card { min-width:0; padding:16px; border:1px solid var(--income-border); border-radius:9px; background:#fff; }
    .income-summary-card h3 { margin:0 0 10px; color:#1e293b; font-size:14px; font-weight:800; }
    .income-summary-table { width:100%; margin:0; font-size:11px; }
    .income-summary-table th,.income-summary-table td { padding:5px 4px; border-top:1px solid #e8edf2; }
    .income-summary-table th { color:#64748b; font-size:9px; text-transform:uppercase; }
    .income-summary-table .money { text-align:right; white-space:nowrap; }
    .income-adjust { min-width:260px; }
    .income-adjust details { min-width:240px; }
    .income-adjust summary { color:#36566f; cursor:pointer; font-weight:800; }
    .income-adjust form { display:grid; gap:7px; min-width:245px; padding:10px; border:1px solid #dbe3eb; border-radius:7px; background:#f8fafc; }
    .income-adjust label { margin:0; color:#475569; font-size:10px; font-weight:700; }
    .income-adjust input,.income-adjust select,.income-adjust textarea { display:block; width:100%; margin-top:3px; padding:6px; border:1px solid #cbd5e1; border-radius:4px; background:#fff; font-size:11px; }
    .income-adjust textarea { min-height:50px; resize:vertical; }
    .income-adjust .income-button { justify-content:center; padding:7px; }
    .income-confirm { display:flex; align-items:flex-start; gap:6px; }
    .income-confirm input { width:auto; margin:2px 0 0; }
    .income-empty { padding:28px; color:#64748b; text-align:center; }
    @media print { body { background:#fff; } .income-nav,.income-filters,.income-actions,.income-adjust { display:none !important; } .income-card,.income-panel,.income-summary-card { box-shadow:none; break-inside:avoid; } .income-table { font-size:9px; min-width:0; } .income-summary-grid { grid-template-columns:repeat(2,1fr); } }
    @media (max-width:575.98px) { .income-hero { padding:21px; } .income-hero h1 { font-size:22px; } .income-filters input,.income-filters select { min-width:100%; } .income-filters label { width:100%; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo ingresos_i_vista_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Espacio Empresarial ACM</strong><small>Ingresos · Semestre I 2027</small></span>
    </a>
    <nav class="income-nav" aria-label="Navegación del Espacio ACM">
      <a class="portal-nav-link" href="<?php echo ingresos_i_vista_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo ingresos_i_vista_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Períodos ACM</a>
      <a class="portal-nav-link active" href="ingresos_semestre_i_2027.php" aria-current="page"><i class="fas fa-hand-holding-usd" aria-hidden="true"></i> Ingresos</a>
      <a class="portal-nav-link" href="<?php echo ingresos_i_vista_esc($saldosUrl); ?>"><i class="fas fa-university" aria-hidden="true"></i> Saldos bancarios</a>
      <a class="btn-return-group4" href="<?php echo ingresos_i_vista_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo ingresos_i_vista_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page income-page">
  <section class="income-hero">
    <span class="badge badge-light">Desde el 11/11/2026</span>
    <h1>Ingresos de la empresa</h1>
    <p>Movimientos clasificados por categoría, con conciliación automática y ajustes manuales persistentes para completar los cruces.</p>
  </section>

  <?php if ($errorReporte !== ''): ?>
  <div class="income-alert error" role="alert"><strong>No se pudo generar el reporte.</strong><div><?php echo ingresos_i_vista_esc($errorReporte); ?></div></div>
  <?php else: ?>
    <?php if ($errorAjuste !== ''): ?><div class="income-alert error" role="alert"><strong>No se guardó el ajuste.</strong> <?php echo ingresos_i_vista_esc($errorAjuste); ?></div><?php endif; ?>
    <?php if ($mensajeAjuste !== ''): ?><div class="income-alert" role="status"><?php echo ingresos_i_vista_esc($mensajeAjuste); ?></div><?php endif; ?>
    <?php foreach ($avisos as $aviso): ?>
    <div class="income-alert" role="status"><?php echo ingresos_i_vista_esc($aviso); ?></div>
    <?php endforeach; ?>

  <div class="row">
    <div class="col-md-4"><article class="income-card"><span>Ingresos externos incluidos</span><strong><?php echo ingresos_i_vista_monto($totalOperativoBs, 'Bs.'); ?></strong><small><?php echo ingresos_i_vista_monto($totalOperativoUsd, '$'); ?> registrados o convertidos cuando hay tasa.</small></article></div>
    <div class="col-md-4"><article class="income-card"><span>Ingresos intercuentas identificados</span><strong><?php echo ingresos_i_vista_monto($totalIntercuentasBs, 'Bs.'); ?></strong><small><?php echo ingresos_i_vista_monto($totalIntercuentasUsd, '$'); ?> · separados del total operativo.</small></article></div>
    <div class="col-md-4"><article class="income-card"><span>Filas por revisar</span><strong><?php echo (int) $pendientesCruce; ?></strong><small>Relaciona con un depósito o confirma que fue un cobro no bancario.</small></article></div>
  </div>

  <section class="income-panel">
    <form class="income-filters" method="get" action="ingresos_semestre_i_2027.php">
      <label>Desde<input type="date" name="desde" min="<?php echo ingresos_i_vista_esc($fechaMinima); ?>" max="<?php echo ingresos_i_vista_esc($fechaMaxima); ?>" value="<?php echo ingresos_i_vista_esc($desde); ?>"></label>
      <label>Hasta<input type="date" name="hasta" min="<?php echo ingresos_i_vista_esc($fechaMinima); ?>" max="<?php echo ingresos_i_vista_esc($fechaMaxima); ?>" value="<?php echo ingresos_i_vista_esc($hasta); ?>"></label>
      <label>Tipo de ingreso<select name="tipo">
        <option value="">Todos</option>
        <?php foreach (array_slice($tiposPermitidos, 1) as $tipo): ?>
        <option value="<?php echo ingresos_i_vista_esc($tipo); ?>"<?php echo $tipoSeleccionado === $tipo ? ' selected' : ''; ?>><?php echo ingresos_i_vista_esc($tipo); ?></option>
        <?php endforeach; ?>
      </select></label>
      <label>Banco / cuenta<select name="banco"><option value="">Todos</option>
        <?php foreach ($bancosDisponibles as $banco): ?>
        <option value="<?php echo ingresos_i_vista_esc($banco); ?>"<?php echo $bancoSeleccionado === $banco ? ' selected' : ''; ?>><?php echo ingresos_i_vista_esc($banco); ?></option>
        <?php endforeach; ?>
      </select></label>
      <label>Cliente<select name="cliente"><option value="">Todos</option>
        <?php foreach ($clientesDisponibles as $cliente): ?>
        <option value="<?php echo ingresos_i_vista_esc($cliente); ?>"<?php echo $clienteSeleccionado === $cliente ? ' selected' : ''; ?>><?php echo ingresos_i_vista_esc($cliente); ?></option>
        <?php endforeach; ?>
      </select></label>
      <label>Tipo de agregado<select name="material"><option value="">Todos</option>
        <?php foreach ($materialesDisponibles as $materialDisponible): ?>
        <option value="<?php echo ingresos_i_vista_esc($materialDisponible); ?>"<?php echo $materialSeleccionado === $materialDisponible ? ' selected' : ''; ?>><?php echo ingresos_i_vista_esc($materialDisponible); ?></option>
        <?php endforeach; ?>
      </select></label>
      <label>Buscar<input type="search" name="buscar" maxlength="120" value="<?php echo ingresos_i_vista_esc($buscar); ?>" placeholder="Referencia, cliente, banco…"></label>
      <button class="income-button" type="submit"><i class="fas fa-filter" aria-hidden="true"></i> Aplicar</button>
      <a class="income-button income-actions" href="<?php echo ingresos_i_vista_esc($urlCsv); ?>"><i class="fas fa-file-csv" aria-hidden="true"></i> Descargar CSV</a>
      <button class="income-button income-actions" type="button" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i> Imprimir / Guardar PDF</button>
    </form>
  </section>

  <section class="income-panel income-summary" aria-labelledby="income-summary-title">
    <h2 id="income-summary-title">Reportes resumidos</h2>
    <p class="income-note">Los totales operativos excluyen pendientes y transferencias propias; estas últimas se muestran en columna separada. Puedes imprimir esta página o guardarla como PDF.</p>
    <div class="income-summary-grid">
      <?php
        $reportesResumen = array(
            array('titulo' => 'Por categoría', 'filas' => $resumenPorTipo, 'categoria' => true),
            array('titulo' => 'Por tipo de agregado', 'filas' => $resumenPorMaterial, 'categoria' => false),
            array('titulo' => 'Por mes', 'filas' => $resumenPorMes, 'categoria' => false),
            array('titulo' => 'Por banco / cuenta', 'filas' => $resumenPorBanco, 'categoria' => false),
            array('titulo' => 'Por cliente', 'filas' => $resumenPorCliente, 'categoria' => false),
        );
      ?>
      <?php foreach ($reportesResumen as $reporteResumen): ?>
      <article class="income-summary-card">
        <h3><?php echo ingresos_i_vista_esc($reporteResumen['titulo']); ?></h3>
        <div class="income-table-wrap">
          <table class="income-summary-table">
            <thead><tr><th><?php echo $reporteResumen['categoria'] ? 'Categoría' : 'Grupo'; ?></th><th class="money">Movs.</th><th class="money">Operativo Bs.</th><th class="money">USD</th><th class="money">Interc. Bs.</th><th class="money">Interc. USD</th><th class="money">Pendientes</th></tr></thead>
            <tbody>
              <?php foreach ($reporteResumen['filas'] as $filaResumen): ?>
              <tr>
                <td>
                  <?php if ($reporteResumen['categoria']): ?><span class="income-badge income-badge--<?php echo ingresos_i_vista_clase_tipo($filaResumen['tipo']); ?>"><?php echo ingresos_i_vista_esc($filaResumen['nombre']); ?></span>
                  <?php else: ?><?php echo ingresos_i_vista_esc($filaResumen['nombre']); ?><?php endif; ?>
                </td>
                <td class="money"><?php echo (int) $filaResumen['filas']; ?></td>
                <td class="money"><?php echo ingresos_i_vista_esc(ingresos_i_vista_monto($filaResumen['bs'])); ?></td>
                <td class="money"><?php echo ingresos_i_vista_esc(ingresos_i_vista_monto($filaResumen['usd'], '$')); ?></td>
                <td class="money"><?php echo ingresos_i_vista_esc(ingresos_i_vista_monto($filaResumen['intercuentas_bs'])); ?></td>
                <td class="money"><?php echo ingresos_i_vista_esc(ingresos_i_vista_monto($filaResumen['intercuentas_usd'], '$')); ?></td>
                <td class="money"><?php echo (int) $filaResumen['pendientes']; ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($reporteResumen['filas'])): ?><tr><td colspan="7" class="income-empty">Sin movimientos</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="income-panel" aria-labelledby="income-table-title">
    <h2 id="income-table-title">Detalle de ingresos <span class="badge badge-secondary"><?php echo count($filas); ?> filas</span></h2>
    <p class="income-note">Intereses se clasifican como “Otros ingresos”. Para Agregados se muestra el material específico (por ejemplo, piedra picada o arena lavada), con filtro y resumen propios. En pagos superiores al monto respaldado, solo la parte aplicada entra al ingreso; el depósito completo y el excedente no aplicado siguen visibles. Los movimientos pendientes pueden relacionarse o revisarse; las modificaciones manuales solo las puede guardar un administrador.</p>
    <div class="income-legend" aria-label="Colores por categoría">
      <?php foreach (ingresos_i_2027_tipos_permitidos() as $tipoLeyenda): ?><span class="income-badge income-badge--<?php echo ingresos_i_vista_clase_tipo($tipoLeyenda); ?>"><?php echo ingresos_i_vista_esc($tipoLeyenda); ?></span><?php endforeach; ?>
    </div>
    <?php if (empty($filas)): ?>
    <div class="income-empty">No se encontraron ingresos para los filtros seleccionados.</div>
    <?php else: ?>
    <div class="income-table-wrap">
      <table class="table table-sm table-striped table-bordered income-table">
        <thead><tr><th>Fecha</th><th>Referencia</th><th>Descripción</th><th class="money">Recibido (Bs.)</th><th class="money">Tasa (Bs/USD)</th><th class="money">Recibido ($)</th><th class="money">Aplicado (Bs.)</th><th class="money">Aplicado ($)</th><th class="money">Excedente ($)</th><th class="money">Pendiente despacho ($)</th><th>Tipo de ingreso</th><th>Tipo de agregado</th><th>Cliente</th><th>Banco / cuenta</th><th>Observaciones / estado</th><?php if ($esAdministrador): ?><th class="income-adjust">Ajustar</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($filas as $fila): ?>
          <?php
            $claseBadge = ' income-badge--' . ingresos_i_vista_clase_tipo($fila['tipo']);
            $esBanco = ($fila['origen_sistema'] ?? '') === 'banco';
            $grupoAjuste = $esBanco ? 'bancos' : 'recibos';
            $modoActual = $esBanco
                ? (($fila['estado_cruce'] ?? '') === 'Excluido manualmente' ? 'excluir' : 'clasificar')
                : ((($fila['estado_cruce'] ?? '') === 'Ingreso sin banco confirmado') ? 'manual'
                    : ((($fila['estado_cruce'] ?? '') === 'Excluido manualmente') ? 'excluir' : 'clasificar'));
            $sugerenciasBanco = !$esBanco && $reporte !== null
                ? ingresos_i_vista_candidatos($fila, $reporte['opciones_banco'])
                : array();
          ?>
          <tr>
            <td><?php echo ingresos_i_vista_esc(ingresos_i_vista_fecha($fila['fecha'])); ?></td>
            <td><?php echo ingresos_i_vista_esc($fila['referencia']); ?></td>
            <td><?php echo ingresos_i_vista_esc($fila['descripcion']); ?></td>
            <td class="money"><?php echo ingresos_i_vista_esc(ingresos_i_vista_monto($fila['monto_bs'])); ?></td>
            <td class="money"><?php echo ingresos_i_vista_esc(ingresos_i_vista_monto($fila['tasa'])); ?></td>
            <td class="money"><?php echo ingresos_i_vista_esc(ingresos_i_vista_monto($fila['monto_usd'], '$')); ?></td>
            <td class="money"><?php echo ingresos_i_vista_esc(ingresos_i_vista_monto(ingresos_i_2027_monto_aplicado($fila, 'bs'))); ?></td>
            <td class="money"><?php echo ingresos_i_vista_esc(ingresos_i_vista_monto(ingresos_i_2027_monto_aplicado($fila, 'usd'), '$')); ?></td>
            <td class="money"><?php echo isset($fila['monto_usd_excedente']) ? ingresos_i_vista_esc(ingresos_i_vista_monto($fila['monto_usd_excedente'], '$')) : '—'; ?></td>
            <td class="money"><?php echo isset($fila['monto_usd_pendiente']) ? ingresos_i_vista_esc(ingresos_i_vista_monto($fila['monto_usd_pendiente'], '$')) : '—'; ?></td>
            <td><span class="income-badge<?php echo $claseBadge; ?>"><?php echo ingresos_i_vista_esc($fila['tipo']); ?></span></td>
            <td><?php echo $fila['tipo'] === 'Agregados' ? ingresos_i_vista_esc(($fila['material'] ?? '') !== '' ? $fila['material'] : 'Por identificar') : '—'; ?></td>
            <td><?php echo ingresos_i_vista_esc($fila['cliente']); ?></td>
            <td><?php echo ingresos_i_vista_esc($fila['banco'] ?? ''); ?></td>
            <td><?php echo ingresos_i_vista_esc($fila['observaciones']); ?><?php if (!empty($fila['estado_cruce'])): ?><small class="d-block<?php echo empty($fila['incluido_en_total']) && $fila['estado_cruce'] !== 'Excluido manualmente' ? ' income-state-pending' : ''; ?>"><?php echo ingresos_i_vista_esc($fila['estado_cruce']); ?><?php if (!empty($fila['ajuste_manual']) && !in_array($fila['estado_cruce'], array('Cruce manual', 'Cruce agrupado', 'Cruce por referencia', 'Pago parcial', 'Cliente identificado; despacho pendiente'), true)): ?> · Ajustado manualmente<?php endif; ?></small><?php endif; ?></td>
            <?php if ($esAdministrador): ?>
            <td class="income-adjust">
              <details>
                <summary>Ajustar / relacionar</summary>
                <form method="post" action="<?php echo ingresos_i_vista_esc($urlVista); ?>">
                  <input type="hidden" name="csrf" value="<?php echo ingresos_i_vista_esc($_SESSION['ingresos_i_2027_csrf']); ?>">
                  <input type="hidden" name="grupo" value="<?php echo ingresos_i_vista_esc($grupoAjuste); ?>">
                  <input type="hidden" name="id" value="<?php echo ingresos_i_vista_esc($fila['id']); ?>">
                  <label>Acción
                    <select name="modo" required>
                      <?php if ($esBanco): ?>
                      <option value="clasificar"<?php echo $modoActual === 'clasificar' ? ' selected' : ''; ?>>Clasificar depósito</option>
                      <option value="excluir"<?php echo $modoActual === 'excluir' ? ' selected' : ''; ?>>Excluir del total</option>
                      <?php else: ?>
                      <option value="clasificar"<?php echo $modoActual === 'clasificar' ? ' selected' : ''; ?>>Clasificar; mantener pendiente</option>
                      <option value="relacionar">Relacionar con depósito bancario</option>
                      <option value="manual"<?php echo $modoActual === 'manual' ? ' selected' : ''; ?>>Confirmar cobro sin banco</option>
                      <option value="excluir"<?php echo $modoActual === 'excluir' ? ' selected' : ''; ?>>Excluir del total</option>
                      <?php endif; ?>
                    </select>
                  </label>
                  <label>Categoría
                    <select name="tipo"<?php echo $modoActual === 'excluir' ? '' : ' required'; ?>>
                      <?php foreach (ingresos_i_2027_tipos_permitidos() as $tipoAjuste): ?>
                      <option value="<?php echo ingresos_i_vista_esc($tipoAjuste); ?>"<?php echo $fila['tipo'] === $tipoAjuste ? ' selected' : ''; ?>><?php echo ingresos_i_vista_esc($tipoAjuste); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                  <label>Tipo de agregado
                    <select name="material">
                      <option value="">No aplica / seleccionar</option>
                      <?php foreach ($materialesDisponibles as $materialDisponible): ?>
                      <option value="<?php echo ingresos_i_vista_esc($materialDisponible); ?>"<?php echo agregados_importador::normalizarMaterial($fila['material'] ?? '') === $materialDisponible ? ' selected' : ''; ?>><?php echo ingresos_i_vista_esc($materialDisponible); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                  <?php if (!$esBanco): ?>
                  <label>Depósito posible (sugerencias por monto, referencia y fecha)
                    <select name="credito_id">
                      <option value="">Selecciona un depósito</option>
                      <?php if (empty($sugerenciasBanco)): ?><option value="" disabled>No hay sugerencias; amplía fechas o clasifica el cobro</option><?php endif; ?>
                      <?php foreach ($sugerenciasBanco as $opcionBanco): ?>
                      <option value="<?php echo ingresos_i_vista_esc($opcionBanco['id']); ?>">
                        <?php echo ingresos_i_vista_esc(ingresos_i_vista_fecha($opcionBanco['fecha']) . ' · ' . $opcionBanco['banco'] . ' · Bs. ' . number_format((float) $opcionBanco['monto_bs'], 2, ',', '.') . ' · ' . $opcionBanco['descripcion']); ?>
                      </option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                  <?php endif; ?>
                  <label>Cliente<input type="text" name="cliente" maxlength="180" value="<?php echo ingresos_i_vista_esc($fila['cliente']); ?>"></label>
                  <label>Monto aplicado al ingreso ($; opcional)
                    <input type="number" name="monto_usd_aplicado" min="0.01" step="0.01" placeholder="Usar el monto completo" value="<?php echo isset($fila['monto_usd_aplicado']) ? ingresos_i_vista_esc(number_format((float) $fila['monto_usd_aplicado'], 2, '.', '')) : ''; ?>">
                  </label>
                  <label>Observación<textarea name="observaciones" maxlength="500"><?php echo ingresos_i_vista_esc($fila['observaciones']); ?></textarea></label>
                  <?php if (!$esBanco): ?>
                  <label class="income-confirm"><input type="checkbox" name="confirmar_manual" value="1"><span>Confirmo que este cobro no aparece en ninguna cuenta bancaria.</span></label>
                  <?php endif; ?>
                  <button class="income-button" type="submit"><i class="fas fa-save" aria-hidden="true"></i> Guardar ajuste</button>
                </form>
              </details>
            </td>
            <?php endif; ?>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</main>
<script src="../plugins/bootstrap/bootstrap.min.js" defer></script>
</body>
</html>
