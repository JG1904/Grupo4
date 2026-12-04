<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../bd/bancos_conciliacion_octubre.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/conciliacion_bancos_octubre.php');
    exit;
}

$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$concretoUrl = $esAdministrador ? 'acm_dashboard.php' : '../views_usuario/acm_dashboard.php';
$agregadosUrl = $esAdministrador ? 'agregados_dashboard.php' : '../views_usuario/agregados_dashboard.php';
$asfaltoUrl = $esAdministrador ? 'asfalto_dashboard.php' : '../views_usuario/asfalto_dashboard.php';
$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';

function conciliacion_octubre_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function conciliacion_octubre_bs($value)
{
    return 'Bs. ' . number_format((float) $value, 2, ',', '.');
}

function conciliacion_octubre_fecha($value)
{
    if ($value === '') {
        return '—';
    }

    $fecha = DateTime::createFromFormat('!Y-m-d', (string) $value);

    return $fecha instanceof DateTime ? $fecha->format('d/m/Y') : (string) $value;
}

function conciliacion_octubre_estado_nombre($estado)
{
    $nombres = array(
        'coincide' => 'Coincide',
        'coincide_revision_usuario' => 'Coincide (revisión del usuario)',
        'coincide_agrupado' => 'Coincide agrupado',
        'revisar_referencia' => 'Revisar referencia',
        'revisar_monto' => 'Revisar diferencia de monto',
        'revisar_fecha' => 'Monto coincide; revisar fecha',
        'solo_estado' => 'Solo en el estado',
        'solo_libro' => 'Solo en BANCOS OCTUBRE',
        'fuera_rango_visible' => 'Fuera del rango visible',
        'sin_estado' => 'Sin estado de cuenta',
        'sin_egreso' => 'Sin egreso coincidente',
        'egreso_ambiguo' => 'Egreso ambiguo; revisar',
    );

    return isset($nombres[$estado]) ? $nombres[$estado] : (string) $estado;
}

$configuraciones = bancos_octubre_configuracion();
$bancoSeleccionado = isset($_GET['banco']) && is_string($_GET['banco']) ? $_GET['banco'] : 'todos';
$estadoSeleccionado = isset($_GET['estado']) && is_string($_GET['estado']) ? $_GET['estado'] : 'todos';
$estadosPermitidos = array(
    'todos', 'coincide', 'coincide_revision_usuario', 'coincide_agrupado', 'revisar_referencia', 'revisar_monto',
    'revisar_fecha', 'solo_estado', 'solo_libro', 'fuera_rango_visible', 'sin_estado', 'sin_egreso', 'egreso_ambiguo',
);
if ($bancoSeleccionado !== 'todos' && !isset($configuraciones[$bancoSeleccionado])) {
    $bancoSeleccionado = 'todos';
}
if (!in_array($estadoSeleccionado, $estadosPermitidos, true)) {
    $estadoSeleccionado = 'todos';
}

$errorConciliacion = '';
$resumenes = array();
$movimientos = array();
$totalLibro = 0.0;
$totalEstados = 0.0;
$totalCoincidente = 0;
$totalRevisionMonto = 0;
$totalRevisionFecha = 0;
$totalRevisionReferencia = 0;
$totalPendiente = 0;
$totalFueraRango = 0;
$basePrivada = __DIR__ . '/../storage/private/bancos_octubre_2026';
$montosBanplusConfirmados = array(
    '827656694332' => 140252.93,
    '827656695153' => 199688.63,
    '827656696207' => 161476.75,
    '827656696921' => 40081.92,
);

try {
    $rutaLibro = $basePrivada . DIRECTORY_SEPARATOR . 'BANCOS OCTUBRE 2026.xlsx';
    if (!is_file($rutaLibro) || !is_readable($rutaLibro)) {
        throw new RuntimeException('No está disponible el libro BANCOS OCTUBRE 2026.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($rutaLibro);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($rutaLibro);

    $registrosLibroPorBanco = array();
    $estadosLeidos = array();
    $egresosOtrosBancos = array();
    foreach ($configuraciones as $claveBanco => $configuracion) {
        $registrosLibroPorBanco[$claveBanco] = bancos_octubre_cargar_libro($libro, $configuracion);
        if ($configuracion['formato'] === 'sin_estado') {
            continue;
        }

        $rutaEstado = $basePrivada . DIRECTORY_SEPARATOR . $configuracion['archivo'];
        $estadosLeidos[$claveBanco] = bancos_octubre_cargar_estado($rutaEstado, $configuracion);
        foreach ($estadosLeidos[$claveBanco]['movimientos'] as $movimientoEstado) {
            if ($movimientoEstado['debito'] <= 0) {
                continue;
            }
            $egresosOtrosBancos[] = array(
                'id' => $claveBanco . ':' . count($egresosOtrosBancos),
                'orden' => count($egresosOtrosBancos),
                'fecha' => $movimientoEstado['fecha'],
                'monto' => round((float) $movimientoEstado['debito'], 2),
                'banco' => $configuracion['nombre'],
                'referencia' => $movimientoEstado['referencia'],
                'descripcion' => $movimientoEstado['descripcion'],
            );
        }
    }

    $confirmacionesUsuario100x100 = array(
        '100x100_tarjeta:3' => array('fecha' => '2026-10-05', 'monto' => 30000.00, 'tipo' => 'FONDOS PROPIOS'),
        '100x100_tarjeta:17' => array('fecha' => '2026-10-31', 'monto' => 387.42, 'tipo' => 'OTROS INGRESOS'),
        '100x100_transferencia:6' => array('fecha' => '2026-10-31', 'monto' => 23330.67, 'tipo' => 'OTROS INGRESOS'),
    );
    $confirmacionesUsuarioAplicadas = array();
    $ingresos100x100 = array();
    foreach (array('100x100_tarjeta', '100x100_transferencia') as $claveCuenta100x100) {
        foreach ($registrosLibroPorBanco[$claveCuenta100x100] as $registro) {
            $idIngreso = $claveCuenta100x100 . ':' . $registro['fila'];
            if (isset($confirmacionesUsuario100x100[$idIngreso])) {
                $confirmacion = $confirmacionesUsuario100x100[$idIngreso];
                if ($registro['fecha'] !== $confirmacion['fecha']
                    || (int) round($registro['monto'] * 100) !== (int) round($confirmacion['monto'] * 100)
                    || strtoupper(trim($registro['tipo'])) !== $confirmacion['tipo']) {
                    throw new RuntimeException('La confirmación del usuario ya no coincide con el movimiento de 100% Banco esperado.');
                }
                $confirmacionesUsuarioAplicadas[$idIngreso] = $confirmacion;
                continue;
            }
            $ingresos100x100[] = array(
                'id' => $idIngreso,
                'cuenta' => $claveCuenta100x100,
                'registro' => $registro,
                'fecha' => $registro['fecha'],
                'monto' => $registro['monto'],
            );
        }
    }
    if (count($confirmacionesUsuarioAplicadas) !== count($confirmacionesUsuario100x100)) {
        throw new RuntimeException('No se encontraron todos los movimientos de 100% Banco confirmados por el usuario.');
    }
    $cruces100x100 = array();
    $egresosAmbiguos100x100 = array();
    $validacionEgresos100x100 = bancos_conciliacion_cruzar_egresos($ingresos100x100, $egresosOtrosBancos, 3);
    $egresosAsignados100x100 = array();
    foreach ($validacionEgresos100x100['coincidencias'] as $egreso) {
        $egresosAsignados100x100[$egreso['id']] = true;
    }
    $ambiguosSinEgresoDisponible = array();
    foreach ($ingresos100x100 as $ingreso100x100) {
        $idIngreso = $ingreso100x100['id'];
        if (!isset($validacionEgresos100x100['ambiguos'][$idIngreso])) {
            continue;
        }

        $candidatosDisponibles = array_values(array_filter(
            $validacionEgresos100x100['ambiguos'][$idIngreso],
            function ($egreso) use ($egresosAsignados100x100) {
                return !isset($egresosAsignados100x100[$egreso['id']]);
            }
        ));
        if (count($candidatosDisponibles) === 0) {
            $ambiguosSinEgresoDisponible[$idIngreso] = true;
            continue;
        }
        usort($candidatosDisponibles, function ($izquierda, $derecha) use ($ingreso100x100) {
            $diasIzquierda = abs((int) ((strtotime($ingreso100x100['fecha']) - strtotime($izquierda['fecha'])) / 86400));
            $diasDerecha = abs((int) ((strtotime($ingreso100x100['fecha']) - strtotime($derecha['fecha'])) / 86400));
            if ($diasIzquierda !== $diasDerecha) {
                return $diasIzquierda <=> $diasDerecha;
            }

            return $izquierda['orden'] <=> $derecha['orden'];
        });

        $egresoElegido = $candidatosDisponibles[0];
        $validacionEgresos100x100['coincidencias'][$idIngreso] = $egresoElegido;
        unset($validacionEgresos100x100['ambiguos'][$idIngreso]);
        $egresosAsignados100x100[$egresoElegido['id']] = true;
    }
    foreach ($ingresos100x100 as $ingreso100x100) {
        if (isset($validacionEgresos100x100['coincidencias'][$ingreso100x100['id']])) {
            $cruces100x100[$ingreso100x100['cuenta']][$ingreso100x100['registro']['fila']]
                = $validacionEgresos100x100['coincidencias'][$ingreso100x100['id']];
        } elseif (isset($validacionEgresos100x100['ambiguos'][$ingreso100x100['id']])) {
            $egresosAmbiguos100x100[$ingreso100x100['cuenta']][$ingreso100x100['registro']['fila']]
                = $validacionEgresos100x100['ambiguos'][$ingreso100x100['id']];
        }
    }

    foreach ($configuraciones as $claveBanco => $configuracion) {
        $registrosLibro = $registrosLibroPorBanco[$claveBanco];
        if ($claveBanco === 'banplus') {
            $cantidadRegistrosAntes = count($registrosLibro);
            $registrosLibro = array_values(array_filter($registrosLibro, function ($registro) {
                return !(
                    $registro['fecha'] === '2026-10-07'
                    && $registro['tipo'] === 'DEVOLUCION'
                    && $registro['cliente'] === 'DOUGLAS DIAZ'
                    && round((float) $registro['monto'], 2) === 20826.93
                );
            }));
            if (count($registrosLibro) !== $cantidadRegistrosAntes - 1) {
                throw new RuntimeException('No se encontró exactamente la devolución Banplus confirmada para excluir.');
            }
        }
        $sumaLibroCompleta = array_sum(array_column($registrosLibro, 'monto'));
        $validarEgresos100x100 = in_array($claveBanco, array('100x100_tarjeta', '100x100_transferencia'), true);
        $tieneEvidenciaDocumental = false;

        if ($configuracion['formato'] === 'sin_estado') {
            $registrosCubiertos = $registrosLibro;
            $fueraRango = array();
            $creditos = array();
            $estadoLeido = null;
            $filasBanco = array();
            $filasSoportadasPorDocumento = array();
            if ($claveBanco === 'venezuela_maria') {
                $evidenciaMaria = bancos_octubre_cargar_evidencia_venezuela_maria(
                    $basePrivada . DIRECTORY_SEPARATOR . $configuracion['archivo'],
                    $registrosLibro
                );
                $registrosAgrupados = array();
                foreach ($evidenciaMaria['registros'] as $registro) {
                    $filasSoportadasPorDocumento[$registro['fila']] = true;
                    $registrosAgrupados[] = array(
                        'fecha' => $registro['fecha'],
                        'referencia_libro' => $registro['referencia'],
                        'descripcion_libro' => $registro['descripcion'],
                        'tipo' => $registro['tipo'],
                        'cliente' => $registro['cliente'],
                        'monto_libro' => $registro['monto'],
                        'fila_libro' => $registro['fila'],
                    );
                }
                $soporteMaria = array(
                    'fecha' => $evidenciaMaria['fecha_libro'],
                    'referencia_estado' => $evidenciaMaria['referencia'],
                    'descripcion_estado' => $evidenciaMaria['descripcion'],
                    'monto_estado' => $evidenciaMaria['monto'],
                );
                $filaMaria = bancos_junio_fila_revision(
                    $registrosAgrupados,
                    array($soporteMaria),
                    'coincide_agrupado'
                );
                $filaMaria['fecha'] = $evidenciaMaria['fecha_libro'];
                $filaMaria['fecha_estado'] = '';
                $filaMaria['referencia_estado'] = $evidenciaMaria['referencia'];
                $filaMaria['descripcion_estado'] = $evidenciaMaria['descripcion'];
                $filasBanco[] = $filaMaria;
                $creditos[] = array(
                    'fecha' => $evidenciaMaria['fecha_libro'],
                    'credito' => $evidenciaMaria['monto'],
                );
                $tieneEvidenciaDocumental = true;
            }
            foreach ($registrosLibro as $registro) {
                if (isset($filasSoportadasPorDocumento[$registro['fila']])) {
                    continue;
                }
                $idIngreso = $claveBanco . ':' . $registro['fila'];
                $confirmacionUsuario = isset($confirmacionesUsuario100x100[$idIngreso])
                    ? $confirmacionesUsuario100x100[$idIngreso]
                    : null;
                $egreso = isset($cruces100x100[$claveBanco][$registro['fila']])
                    ? $cruces100x100[$claveBanco][$registro['fila']]
                    : null;
                $ambiguos = isset($egresosAmbiguos100x100[$claveBanco][$registro['fila']])
                    ? $egresosAmbiguos100x100[$claveBanco][$registro['fila']]
                    : array();
                $descripcionEgreso = '';
                if ($confirmacionUsuario !== null) {
                    $estadoMovimiento = 'coincide_revision_usuario';
                    $descripcionEgreso = 'Transferencia interna entre cuentas de 100% Banco, confirmada por revisión del usuario.';
                    $creditos[] = array(
                        'fecha' => $registro['fecha'],
                        'credito' => $registro['monto'],
                        'confirmado_por_usuario' => true,
                    );
                } elseif ($egreso !== null) {
                    $estadoMovimiento = 'coincide';
                    $descripcionEgreso = 'Egreso de igual monto en ' . $egreso['banco'] . ': ' . $egreso['descripcion'];
                    $creditos[] = array(
                        'fecha' => $egreso['fecha'],
                        'credito' => $egreso['monto'],
                        'egreso_soporte' => true,
                    );
                } elseif ($validarEgresos100x100 && count($ambiguos) > 0) {
                    $estadoMovimiento = 'egreso_ambiguo';
                    $posiblesEgresos = array();
                    foreach (array_slice($ambiguos, 0, 3) as $posibleEgreso) {
                        $detallePosible = $posibleEgreso['banco'] . ' ' . conciliacion_octubre_fecha($posibleEgreso['fecha']);
                        if ($posibleEgreso['referencia'] !== '') {
                            $detallePosible .= ' ref. ' . $posibleEgreso['referencia'];
                        }
                        $posiblesEgresos[] = $detallePosible;
                    }
                    $descripcionEgreso = isset($ambiguosSinEgresoDisponible[$idIngreso])
                        ? 'Los egresos coincidentes disponibles ya se asignaron a otros ingresos; requiere revisión.'
                        : 'Cruce no único; egresos candidatos del mismo monto: ' . implode('; ', $posiblesEgresos);
                    if (!isset($ambiguosSinEgresoDisponible[$idIngreso]) && count($ambiguos) > 3) {
                        $descripcionEgreso .= '; y otros.';
                    }
                } elseif ($validarEgresos100x100) {
                    $estadoMovimiento = 'sin_egreso';
                    $descripcionEgreso = 'No se encontró un egreso único de igual monto dentro de 3 días.';
                } else {
                    $estadoMovimiento = 'sin_estado';
                }
                $filasBanco[] = array(
                    'fecha' => $registro['fecha'],
                    'fecha_libro' => $registro['fecha'],
                    'fecha_estado' => $confirmacionUsuario !== null
                        ? $registro['fecha']
                        : ($egreso !== null ? $egreso['fecha'] : ''),
                    'referencia_libro' => $registro['referencia'],
                    'referencia_estado' => $confirmacionUsuario !== null
                        ? 'Revisión del usuario'
                        : ($egreso !== null ? $egreso['referencia'] : ''),
                    'descripcion_libro' => $registro['descripcion'],
                    'descripcion_estado' => $descripcionEgreso,
                    'tipo' => $registro['tipo'],
                    'cliente' => $registro['cliente'],
                    'monto_libro' => $registro['monto'],
                    'monto_estado' => $confirmacionUsuario !== null
                        ? $registro['monto']
                        : ($egreso !== null ? $egreso['monto'] : null),
                    'estado' => $estadoMovimiento,
                    'fila_libro' => $registro['fila'],
                    'referencia_revision' => false,
                    'diferencia_monto' => false,
                );
            }
        } else {
            $estadoLeido = $estadosLeidos[$claveBanco];
            if ($claveBanco === 'banplus') {
                $referenciasAjustadas = array();
                foreach ($estadoLeido['movimientos'] as &$movimientoEstado) {
                    $referenciaEstado = bancos_conciliacion_referencia_normalizada($movimientoEstado['referencia']);
                    if ($movimientoEstado['credito'] <= 0 || !isset($montosBanplusConfirmados[$referenciaEstado])) {
                        continue;
                    }
                    if (isset($referenciasAjustadas[$referenciaEstado])) {
                        throw new RuntimeException('La referencia Banplus confirmada aparece más de una vez en los créditos.');
                    }
                    $movimientoEstado['credito'] = $montosBanplusConfirmados[$referenciaEstado];
                    $referenciasAjustadas[$referenciaEstado] = true;
                }
                unset($movimientoEstado);
                if (count($referenciasAjustadas) !== count($montosBanplusConfirmados)) {
                    throw new RuntimeException('No se encontraron todos los créditos Banplus confirmados por referencia.');
                }
            }
            $creditos = array_values(array_filter($estadoLeido['movimientos'], function ($movimiento) {
                return $movimiento['credito'] > 0;
            }));
            $registrosCubiertos = array_values(array_filter($registrosLibro, function ($registro) use ($estadoLeido) {
                return $registro['fecha'] >= $estadoLeido['desde'] && $registro['fecha'] <= $estadoLeido['hasta'];
            }));
            $fueraRango = array_values(array_filter($registrosLibro, function ($registro) use ($estadoLeido) {
                return $registro['fecha'] < $estadoLeido['desde'] || $registro['fecha'] > $estadoLeido['hasta'];
            }));
            $filasBanco = $claveBanco === 'plaza_andrea'
                ? bancos_octubre_reconciliar_plaza_andrea($registrosCubiertos, $estadoLeido)
                : bancos_octubre_reconciliar($registrosCubiertos, $estadoLeido);
            if ($claveBanco === 'banplus') {
                $referenciasConciliadas = array();
                foreach ($filasBanco as &$fila) {
                    $referenciaLibro = bancos_conciliacion_referencia_normalizada($fila['referencia_libro']);
                    if (!isset($montosBanplusConfirmados[$referenciaLibro])) {
                        continue;
                    }
                    if ($fila['estado'] !== 'revisar_fecha'
                        || round((float) $fila['monto_libro'], 2) !== $montosBanplusConfirmados[$referenciaLibro]
                        || round((float) $fila['monto_estado'], 2) !== $montosBanplusConfirmados[$referenciaLibro]) {
                        throw new RuntimeException('No se pudo aplicar la confirmación de monto de una referencia Banplus.');
                    }
                    $fila['estado'] = 'coincide';
                    $fila['descripcion_estado'] .= ' · Liquidación del 05/10 confirmada por el usuario; se muestra el monto del libro.';
                    $referenciasConciliadas[$referenciaLibro] = true;
                }
                unset($fila);
                if (count($referenciasConciliadas) !== count($montosBanplusConfirmados)) {
                    throw new RuntimeException('No se conciliaron todas las referencias Banplus confirmadas.');
                }
            }
        }
        foreach ($fueraRango as $registro) {
            $filasBanco[] = array(
                'fecha' => $registro['fecha'],
                'fecha_libro' => $registro['fecha'],
                'fecha_estado' => '',
                'referencia_libro' => $registro['referencia'],
                'referencia_estado' => '',
                'descripcion_libro' => $registro['descripcion'],
                'descripcion_estado' => '',
                'tipo' => $registro['tipo'],
                'cliente' => $registro['cliente'],
                'monto_libro' => $registro['monto'],
                'monto_estado' => null,
                'estado' => 'fuera_rango_visible',
                'fila_libro' => $registro['fila'],
                'referencia_revision' => false,
                'diferencia_monto' => false,
            );
        }
        $conteos = array_count_values(array_column($filasBanco, 'estado'));
        $sumaLibro = $estadoLeido === null && !$validarEgresos100x100 && !$tieneEvidenciaDocumental
            ? 0.0
            : array_sum(array_column($registrosCubiertos, 'monto'));
        $sumaEstado = $estadoLeido === null && !$validarEgresos100x100 && !$tieneEvidenciaDocumental
            ? null
            : array_sum(array_column($creditos, 'credito'));
        $fechasEgreso = $validarEgresos100x100 ? array_column($creditos, 'fecha') : array();
        $desde = $estadoLeido === null
            ? (count($fechasEgreso) > 0 ? min($fechasEgreso) : '')
            : $estadoLeido['desde'];
        $hasta = $estadoLeido === null
            ? (count($fechasEgreso) > 0 ? max($fechasEgreso) : '')
            : $estadoLeido['hasta'];

        $revisionesReferencia = count(array_filter($filasBanco, function ($fila) {
            return !empty($fila['referencia_revision']);
        }));
        $resumenes[$claveBanco] = array(
            'nombre' => $configuracion['nombre'],
            'desde' => $desde,
            'hasta' => $hasta,
            'movimientos_libro' => count($registrosCubiertos),
            'creditos_estado' => count($creditos),
            'total_libro' => round($sumaLibro, 2),
            'total_libro_completo' => round($sumaLibroCompleta, 2),
            'total_estado' => $sumaEstado === null ? null : round($sumaEstado, 2),
            'diferencia' => $sumaEstado === null ? null : round($sumaLibro - $sumaEstado, 2),
            'coincidentes' => (int) (isset($conteos['coincide']) ? $conteos['coincide'] : 0)
                + (int) (isset($conteos['coincide_revision_usuario']) ? $conteos['coincide_revision_usuario'] : 0)
                + (int) (isset($conteos['coincide_agrupado']) ? $conteos['coincide_agrupado'] : 0)
                + (int) (isset($conteos['revisar_referencia']) ? $conteos['revisar_referencia'] : 0)
                + (int) (isset($conteos['revisar_monto']) ? $conteos['revisar_monto'] : 0)
                + (int) (isset($conteos['revisar_fecha']) ? $conteos['revisar_fecha'] : 0),
            'montos_revision' => (int) (isset($conteos['revisar_monto']) ? $conteos['revisar_monto'] : 0),
            'fechas_revision' => (int) (isset($conteos['revisar_fecha']) ? $conteos['revisar_fecha'] : 0),
            'referencias_revision' => $revisionesReferencia,
            'pendientes' => (int) (isset($conteos['solo_estado']) ? $conteos['solo_estado'] : 0)
                + (int) (isset($conteos['solo_libro']) ? $conteos['solo_libro'] : 0)
                + (int) (isset($conteos['sin_egreso']) ? $conteos['sin_egreso'] : 0)
                + (int) (isset($conteos['egreso_ambiguo']) ? $conteos['egreso_ambiguo'] : 0),
            'sin_estado' => (int) (isset($conteos['sin_estado']) ? $conteos['sin_estado'] : 0),
            'fuera_rango' => count($fueraRango),
            'total_fuera_rango' => round(array_sum(array_column($fueraRango, 'monto')), 2),
            'movimientos' => $filasBanco,
        );

        if ($bancoSeleccionado === 'todos' || $bancoSeleccionado === $claveBanco) {
            foreach ($filasBanco as $fila) {
                if ($estadoSeleccionado === 'todos' || $estadoSeleccionado === $fila['estado']) {
                    $fila['banco'] = $configuracion['nombre'];
                    $movimientos[] = $fila;
                }
            }
            $totalLibro += $sumaLibro;
            if ($sumaEstado !== null) {
                $totalEstados += $sumaEstado;
            }
            $totalCoincidente += $resumenes[$claveBanco]['coincidentes'];
            $totalRevisionMonto += $resumenes[$claveBanco]['montos_revision'];
            $totalRevisionFecha += $resumenes[$claveBanco]['fechas_revision'];
            $totalRevisionReferencia += $resumenes[$claveBanco]['referencias_revision'];
            $totalPendiente += $resumenes[$claveBanco]['pendientes'];
            $totalFueraRango += $resumenes[$claveBanco]['fuera_rango'];
        }
    }
} catch (Throwable $e) {
    $errorConciliacion = $e->getMessage();
}

$diferenciaTotal = round($totalLibro - $totalEstados, 2);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Conciliación de ingresos | Octubre 2026 | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root { --bank-primary:#36566f; --bank-border:#e2e8f0; --bank-bg:#f4f6f8; }
    body { background:var(--bank-bg); }
    .bank-page { padding-top:24px; padding-bottom:30px; }
    .bank-hero { margin-bottom:22px; padding:30px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#36566f,#243746); box-shadow:0 10px 25px rgba(36,55,70,.18); }
    .bank-hero h1 { margin:5px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .bank-hero p { max-width:900px; margin:0; opacity:.94; }
    .bank-nav { display:flex; flex-wrap:wrap; gap:7px; }
    .bank-filters,.bank-kpi,.bank-panel { border:1px solid var(--bank-border); border-radius:10px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .bank-filters { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)) auto; align-items:end; gap:14px; margin-bottom:18px; padding:18px; }
    .bank-filters label { display:block; margin-bottom:5px; color:#475569; font-size:12px; font-weight:700; }
    .bank-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:18px; }
    .bank-kpi { min-width:0; padding:15px 16px; }
    .bank-kpi-label { margin-bottom:5px; color:#64748b; font-size:10px; font-weight:700; letter-spacing:.4px; text-transform:uppercase; }
    .bank-kpi-value { color:#1e293b; font-size:19px; font-weight:800; overflow-wrap:anywhere; }
    .bank-panel { margin-bottom:18px; padding:18px; }
    .bank-panel h2 { margin:0 0 13px; color:#1e293b; font-size:17px; font-weight:800; }
    .bank-table-wrap { overflow-x:auto; }
    .bank-table { margin-bottom:0; font-size:12px; }
    .bank-table th { color:#475569; font-size:10px; text-transform:uppercase; white-space:nowrap; }
    .bank-table td,.bank-table th { vertical-align:middle; }
    .bank-detail { min-width:220px; max-width:440px; overflow-wrap:anywhere; }
    .bank-detail small { display:block; margin-top:3px; color:#64748b; }
    .bank-status { display:inline-block; padding:4px 7px; border-radius:12px; font-size:10px; font-weight:700; white-space:normal; }
    .bank-status--matched { background:#dcfce7; color:#166534; }
    .bank-status--review { background:#fef3c7; color:#92400e; }
    .bank-status--missing { background:#fee2e2; color:#991b1b; }
    .bank-status--pending { background:#e0f2fe; color:#075985; }
    .bank-note { margin:0 0 18px; padding:13px 15px; border-left:4px solid #E69F00; border-radius:6px; background:#fff8e6; color:#5f4b1b; font-size:13px; }
    .bank-empty { padding:28px 16px; color:#64748b; text-align:center; }
    .bank-footer { padding:16px 0; color:#64748b; font-size:12px; }
    @media (max-width:1199.98px) { .bank-kpis { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    @media (max-width:767.98px) { .bank-filters { grid-template-columns:1fr 1fr; } .bank-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:575.98px) { .bank-hero { padding:22px; } .bank-hero h1 { font-size:22px; } .bank-filters,.bank-kpis { grid-template-columns:1fr; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo conciliacion_octubre_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Espacio Empresarial ACM</strong><small>Conciliación de ingresos</small></span>
    </a>
    <nav class="bank-nav" aria-label="Navegación ACM">
      <a class="portal-nav-link" href="<?php echo conciliacion_octubre_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_octubre_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Períodos ACM</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_octubre_esc($concretoUrl); ?>"><i class="fas fa-cube" aria-hidden="true"></i> Concreto</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_octubre_esc($agregadosUrl); ?>"><i class="fas fa-layer-group" aria-hidden="true"></i> Agregados</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_octubre_esc($asfaltoUrl); ?>"><i class="fas fa-road" aria-hidden="true"></i> Asfalto</a>
      <a class="btn-return-group4" href="<?php echo conciliacion_octubre_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo conciliacion_octubre_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page bank-page">
  <section class="bank-hero">
    <span class="badge badge-light">ACM · Octubre 2026</span>
    <h1>Conciliación de ingresos bancarios</h1>
    <p>Compara los ingresos de BANCOS OCTUBRE 2026 con los estados disponibles de Banesco, Banplus, Banplus · JV, Bancamiga, Plaza, Plaza · Andrea y Venezuela.</p>
  </section>

  <?php if ($errorConciliacion !== ''): ?>
  <div class="alert alert-danger" role="alert"><strong>No se pudo completar la conciliación.</strong><div><?php echo conciliacion_octubre_esc($errorConciliacion); ?></div></div>
  <?php else: ?>
  <p class="bank-note"><strong>Criterio:</strong> el cruce considera créditos por fecha, monto y referencia; también reconoce depósitos agrupados. Las diferencias de fecha o monto se separan para revisión. Los débitos no se consideran ingresos, pero se usan como soporte para validar los movimientos de 100% Banco.</p>
  <p class="bank-note"><strong>Alcance:</strong> los ingresos de 100% Banco se validan contra egresos de los otros estados: se prioriza el mismo día y, si no hay un cruce único, se consideran hasta 3 días naturales. Los candidatos ambiguos se asignan una sola vez; los movimientos restantes se identifican como transferencias internas confirmadas por revisión del usuario, siguiendo el criterio aplicado en septiembre. Venezuela · María cuenta con documento de soporte y Banplus · JV con estado de cuenta; Venezuela · JV y Provincial · Andrea permanecen sin soporte. La pestaña ZELLE-EFEC está expresada en dólares y no se incluye en los totales en bolívares.</p>
  <?php if (!empty($estadosLeidos['plaza_andrea']['duplicados_omitidos'])): ?>
  <p class="bank-note"><strong>Plaza · Andrea:</strong> <?php echo (int) $estadosLeidos['plaza_andrea']['duplicados_omitidos'] === 1 ? 'Se omitió ' : 'Se omitieron '; ?><?php echo (int) $estadosLeidos['plaza_andrea']['duplicados_omitidos']; ?> fila<?php echo (int) $estadosLeidos['plaza_andrea']['duplicados_omitidos'] === 1 ? '' : 's'; ?> exactamente repetida<?php echo (int) $estadosLeidos['plaza_andrea']['duplicados_omitidos'] === 1 ? '' : 's'; ?>; se verificó que los saldos inicial y final cuadren.</p>
  <?php endif; ?>
  <p class="bank-note"><strong>Conciliación Plaza · Andrea:</strong> los créditos se agrupan por fecha porque el libro registra las comisiones de venta por separado. Las diferencias que persisten después de agrupar se mantienen para revisión.</p>
  <p class="bank-note"><strong>Validación Banplus:</strong> el PDF presenta fechas y descripciones partidas entre líneas, y algunos saldos negativos llevan el signo al final del importe. La extracción reconoce esos formatos y valida que los débitos y créditos netos reproduzcan los saldos inicial y final del estado.</p>
  <p class="bank-note"><strong>Confirmación Banplus:</strong> los cuatro pagos del 03/10, abonados el lunes 05/10, se marcan como coincidentes y muestran los montos del libro. La devolución de Bs. 20.826,93 del 07/10 se excluye de esta conciliación de ingresos, según confirmación del usuario.</p>
  <p class="bank-note"><strong>Banplus · JV:</strong> el crédito de Bs. 4.013.006,42 del 06/10 coincide con las filas 2 y 3 del libro, agrupadas. Los intereses de Bs. 12,25 y Bs. 9.556,13 que aparecen en el estado sin ingreso correspondiente en el libro permanecen identificados como solo en el estado.</p>
  <p class="bank-note"><strong>Venezuela · María:</strong> MARIA VENEZUELA.xlsx muestra dos depósitos cuya suma coincide con las filas 2 y 3 del libro. El archivo no contiene fecha de transacción; la fecha del detalle se toma del libro. Las comisiones del archivo no se cuentan como ingresos.</p>

  <form class="bank-filters" method="get" action="conciliacion_bancos_octubre.php">
    <div>
      <label for="filtro-banco">Banco / cuenta</label>
      <select class="form-control" id="filtro-banco" name="banco">
        <option value="todos"<?php echo $bancoSeleccionado === 'todos' ? ' selected' : ''; ?>>Todos</option>
        <?php foreach ($configuraciones as $clave => $configuracion): ?>
        <option value="<?php echo conciliacion_octubre_esc($clave); ?>"<?php echo $bancoSeleccionado === $clave ? ' selected' : ''; ?>><?php echo conciliacion_octubre_esc($configuracion['nombre']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="filtro-estado">Estado de conciliación</label>
      <select class="form-control" id="filtro-estado" name="estado">
        <option value="todos"<?php echo $estadoSeleccionado === 'todos' ? ' selected' : ''; ?>>Todos</option>
        <option value="coincide"<?php echo $estadoSeleccionado === 'coincide' ? ' selected' : ''; ?>>Coincide</option>
        <option value="coincide_revision_usuario"<?php echo $estadoSeleccionado === 'coincide_revision_usuario' ? ' selected' : ''; ?>>Coincide (revisión del usuario)</option>
        <option value="coincide_agrupado"<?php echo $estadoSeleccionado === 'coincide_agrupado' ? ' selected' : ''; ?>>Coincide agrupado</option>
        <option value="revisar_referencia"<?php echo $estadoSeleccionado === 'revisar_referencia' ? ' selected' : ''; ?>>Revisar referencia</option>
        <option value="revisar_monto"<?php echo $estadoSeleccionado === 'revisar_monto' ? ' selected' : ''; ?>>Revisar diferencia de monto</option>
        <option value="revisar_fecha"<?php echo $estadoSeleccionado === 'revisar_fecha' ? ' selected' : ''; ?>>Revisar fecha</option>
        <option value="solo_estado"<?php echo $estadoSeleccionado === 'solo_estado' ? ' selected' : ''; ?>>Solo en el estado</option>
        <option value="solo_libro"<?php echo $estadoSeleccionado === 'solo_libro' ? ' selected' : ''; ?>>Solo en BANCOS OCTUBRE</option>
        <option value="sin_estado"<?php echo $estadoSeleccionado === 'sin_estado' ? ' selected' : ''; ?>>Sin estado de cuenta</option>
        <option value="sin_egreso"<?php echo $estadoSeleccionado === 'sin_egreso' ? ' selected' : ''; ?>>Sin egreso coincidente</option>
        <option value="egreso_ambiguo"<?php echo $estadoSeleccionado === 'egreso_ambiguo' ? ' selected' : ''; ?>>Egreso ambiguo; revisar</option>
        <option value="fuera_rango_visible"<?php echo $estadoSeleccionado === 'fuera_rango_visible' ? ' selected' : ''; ?>>Fuera del rango visible</option>
      </select>
    </div>
    <button class="btn btn-primary" type="submit"><i class="fas fa-filter" aria-hidden="true"></i> Filtrar</button>
  </form>

  <section class="bank-kpis" aria-label="Resumen general">
    <article class="bank-kpi"><div class="bank-kpi-label">Ingresos del libro comparables</div><div class="bank-kpi-value"><?php echo conciliacion_octubre_bs($totalLibro); ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Créditos / egresos de soporte</div><div class="bank-kpi-value"><?php echo conciliacion_octubre_bs($totalEstados); ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Diferencia neta</div><div class="bank-kpi-value"><?php echo conciliacion_octubre_bs($diferenciaTotal); ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Movimientos relacionados</div><div class="bank-kpi-value"><?php echo (int) $totalCoincidente; ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Montos / fechas por revisar</div><div class="bank-kpi-value"><?php echo (int) $totalRevisionMonto; ?> / <?php echo (int) $totalRevisionFecha; ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Pendientes / referencias por revisar</div><div class="bank-kpi-value"><?php echo (int) $totalPendiente; ?> / <?php echo (int) $totalRevisionReferencia; ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Fuera del rango visible</div><div class="bank-kpi-value"><?php echo (int) $totalFueraRango; ?></div></article>
  </section>

  <section class="bank-panel" aria-labelledby="bank-summary-title">
    <h2 id="bank-summary-title">Resumen por banco y cuenta</h2>
    <div class="bank-table-wrap">
      <table class="table table-bordered bank-table">
        <caption class="sr-only">Totales registrados y créditos de estado por banco o cuenta.</caption>
        <thead><tr><th scope="col">Banco / cuenta</th><th scope="col">Fechas con movimientos visibles</th><th scope="col">Ingresos del libro</th><th scope="col">Créditos / importes de soporte</th><th scope="col">Diferencia</th><th scope="col">Relacionados</th><th scope="col">Monto / fecha por revisar</th><th scope="col">Pendientes dentro del rango</th><th scope="col">Sin estado</th><th scope="col">Fuera del rango</th></tr></thead>
        <tbody>
          <?php foreach ($resumenes as $clave => $resumen): ?>
          <?php if ($bancoSeleccionado !== 'todos' && $bancoSeleccionado !== $clave) { continue; } ?>
          <tr>
            <th scope="row"><?php echo conciliacion_octubre_esc($resumen['nombre']); ?></th>
            <td><?php echo $resumen['desde'] === '' ? '—' : conciliacion_octubre_fecha($resumen['desde']) . '–' . conciliacion_octubre_fecha($resumen['hasta']); ?></td>
            <td><?php echo conciliacion_octubre_bs($resumen['total_libro_completo']); ?> <small>(<?php echo (int) $resumen['movimientos_libro']; ?>)</small></td>
            <td><?php echo $resumen['total_estado'] === null ? '—' : conciliacion_octubre_bs($resumen['total_estado']) . ' (' . (int) $resumen['creditos_estado'] . ')'; ?></td>
            <td><?php echo $resumen['diferencia'] === null ? '—' : conciliacion_octubre_bs($resumen['diferencia']); ?></td>
            <td><?php echo (int) $resumen['coincidentes']; ?></td>
            <td><?php echo (int) $resumen['montos_revision']; ?> / <?php echo (int) $resumen['fechas_revision']; ?></td>
            <td><?php echo (int) $resumen['pendientes']; ?></td>
            <td><?php echo (int) $resumen['sin_estado']; ?></td>
            <td><?php echo (int) $resumen['fuera_rango']; ?> <small>(<?php echo conciliacion_octubre_bs($resumen['total_fuera_rango']); ?>)</small></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="bank-panel" aria-labelledby="bank-detail-title">
    <h2 id="bank-detail-title">Detalle de movimientos · <?php echo count($movimientos); ?></h2>
    <?php if (count($movimientos) === 0): ?>
    <div class="bank-empty">No hay movimientos para los filtros seleccionados.</div>
    <?php else: ?>
    <div class="bank-table-wrap">
      <table class="table table-bordered bank-table">
        <caption class="sr-only">Detalle de conciliación de octubre por fecha, monto y referencia.</caption>
        <thead><tr><th scope="col">Banco / cuenta</th><th scope="col">Estado</th><th scope="col">Fecha libro</th><th scope="col">Fecha estado</th><th scope="col">Ingreso en el libro</th><th scope="col">Crédito / documento soporte</th><th scope="col">Detalle</th><th scope="col">Referencia y fila del libro</th></tr></thead>
        <tbody>
          <?php foreach ($movimientos as $movimiento): ?>
          <?php
            $claseEstado = in_array($movimiento['estado'], array('coincide', 'coincide_revision_usuario', 'coincide_agrupado'), true)
                ? 'matched'
                : (in_array($movimiento['estado'], array('solo_estado', 'solo_libro'), true)
                    ? 'missing'
                    : (in_array($movimiento['estado'], array('sin_estado', 'sin_egreso'), true) ? 'pending' : 'review'));
          ?>
          <tr>
            <td><?php echo conciliacion_octubre_esc($movimiento['banco']); ?></td>
            <td><span class="bank-status bank-status--<?php echo conciliacion_octubre_esc($claseEstado); ?>"><?php echo conciliacion_octubre_esc(conciliacion_octubre_estado_nombre($movimiento['estado'])); ?></span></td>
            <td><?php echo conciliacion_octubre_esc(conciliacion_octubre_fecha(isset($movimiento['fecha_libro']) ? $movimiento['fecha_libro'] : $movimiento['fecha'])); ?></td>
            <td><?php echo conciliacion_octubre_esc(conciliacion_octubre_fecha(isset($movimiento['fecha_estado']) ? $movimiento['fecha_estado'] : '')); ?></td>
            <td><?php echo $movimiento['monto_libro'] === null ? '&mdash;' : conciliacion_octubre_bs($movimiento['monto_libro']); ?></td>
            <td><?php echo $movimiento['monto_estado'] === null ? '&mdash;' : conciliacion_octubre_bs($movimiento['monto_estado']); ?></td>
            <td class="bank-detail">
              <?php if ($movimiento['descripcion_libro'] !== ''): ?><strong><?php echo conciliacion_octubre_esc($movimiento['tipo'] !== '' ? $movimiento['tipo'] : 'Registro del libro'); ?></strong><?php if ($movimiento['cliente'] !== ''): ?> · <?php echo conciliacion_octubre_esc($movimiento['cliente']); ?><?php endif; ?><small><?php echo conciliacion_octubre_esc($movimiento['descripcion_libro']); ?></small><?php endif; ?>
              <?php if ($movimiento['descripcion_estado'] !== ''): ?><small><?php echo conciliacion_octubre_esc($movimiento['descripcion_estado']); ?></small><?php endif; ?>
            </td>
            <td class="bank-detail">
              <?php if ($movimiento['referencia_libro'] !== ''): ?>Libro: <?php echo conciliacion_octubre_esc($movimiento['referencia_libro']); ?><?php endif; ?>
              <?php if ($movimiento['referencia_estado'] !== ''): ?><small>Estado: <?php echo conciliacion_octubre_esc($movimiento['referencia_estado']); ?></small><?php endif; ?>
              <?php if ($movimiento['fila_libro'] !== null && $movimiento['fila_libro'] !== ''): ?><small>Fila(s) del libro: <?php echo conciliacion_octubre_esc($movimiento['fila_libro']); ?></small><?php endif; ?>
              <?php if ($movimiento['referencia_libro'] === '' && $movimiento['referencia_estado'] === ''): ?>&mdash;<?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</main>

<footer class="bank-footer"><div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> · Conciliación de ingresos según documentos de octubre de 2026.</p></div></footer>
</body>
</html>
