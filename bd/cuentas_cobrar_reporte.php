<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/cuentas_cobrar_dashboard.php';
require_once __DIR__ . '/tasa_historica.php';

function acm_cxc_reporte_historico($area, $conexion = null)
{
    if (!in_array($area, array('agregados', 'concreto', 'asfalto'), true)) {
        throw new InvalidArgumentException('El área del informe no es válida.');
    }

    if ($conexion === null) {
        $conexion = (new cone())->connect();
    }

    $resultado = pg_query_params(
        $conexion,
        "WITH importaciones_semestre AS (
            SELECT DISTINCT ON (semestre)
                   id, semestre, moneda, archivo_origen, fecha_carga
            FROM acm_cxc_importacion
            WHERE area = $1
            ORDER BY semestre, fecha_carga DESC, id DESC
         )
         SELECT importacion.id, importacion.semestre, importacion.moneda,
                importacion.archivo_origen, importacion.fecha_carga,
                cuenta.cliente, cuenta.saldo
         FROM importaciones_semestre AS importacion
         LEFT JOIN acm_cuenta_por_cobrar AS cuenta
           ON cuenta.importacion_id = importacion.id
         ORDER BY importacion.fecha_carga DESC, importacion.id DESC, cuenta.cliente",
        array($area)
    );
    if ($resultado === false) {
        throw new RuntimeException('No se pudieron consultar los saldos históricos: ' . pg_last_error($conexion));
    }

    $importaciones = array();
    while ($fila = pg_fetch_assoc($resultado)) {
        $id = (string) $fila['id'];
        if (!isset($importaciones[$id])) {
            $importaciones[$id] = array(
                'id' => $fila['id'],
                'importacion' => array(
                'semestre' => $fila['semestre'],
                'moneda' => $fila['moneda'],
                'archivo_origen' => $fila['archivo_origen'],
                'fecha_carga' => $fila['fecha_carga']
                ),
                'clientes' => array(),
                'total_saldo' => 0.0
            );
        }
        if ($fila['cliente'] !== null &&
            !acm_cxc_cliente_excluido($area, $fila['semestre'], $fila['cliente'])) {
            $importaciones[$id]['clientes'][] = array(
                'cliente' => $fila['cliente'],
                'saldo' => (float) $fila['saldo']
            );
            $importaciones[$id]['total_saldo'] += (float) $fila['saldo'];
        }
    }

    $importaciones = array_values($importaciones);
    $actual = !empty($importaciones)
        ? $importaciones[0]
        : array('importacion' => null, 'clientes' => array(), 'total_saldo' => 0.0);

    return array('importaciones' => $importaciones, 'actual' => $actual);
}

function acm_cxc_reporte_normalizar_abonos($abonos)
{
    $fechasSinTasa = array();
    foreach ($abonos as $abono) {
        $fecha = (string) ($abono['fecha'] ?? '');
        $montoUsd = is_numeric($abono['monto_usd'] ?? null) ? (float) $abono['monto_usd'] : 0.0;
        $tasa = is_numeric($abono['tasa_bcv'] ?? null) ? (float) $abono['tasa_bcv'] : 0.0;
        $montoBs = is_numeric($abono['monto_bs'] ?? null) ? (float) $abono['monto_bs'] : 0.0;
        if ($montoUsd > 0 && $tasa <= 0 && $montoBs <= 0 && $fecha !== '') {
            $fechasSinTasa[] = $fecha;
        }
    }

    $tasas = array();
    if (!empty($fechasSinTasa)) {
        $resultadoTasas = consultar_tasas_bcv_historicas(array_values(array_unique($fechasSinTasa)));
        if (!empty($resultadoTasas['ok'])) {
            $tasas = $resultadoTasas['tasas'];
        }
    }

    foreach ($abonos as &$abono) {
        $montoUsd = is_numeric($abono['monto_usd'] ?? null) ? (float) $abono['monto_usd'] : 0.0;
        $montoBs = is_numeric($abono['monto_bs'] ?? null) ? (float) $abono['monto_bs'] : 0.0;
        $fecha = (string) ($abono['fecha'] ?? '');
        $tasa = is_numeric($abono['tasa_bcv'] ?? null) ? (float) $abono['tasa_bcv'] : null;

        if ($tasa === null && isset($tasas[$fecha])) {
            $tasa = (float) $tasas[$fecha];
        }
        $abono['tasa_bcv'] = $tasa;
        if ($montoBs > 0) {
            $abono['monto_bs'] = $montoBs;
            $abono['metodo_bs'] = 'Registrado';
        } elseif ($montoUsd > 0 && $tasa !== null) {
            $abono['monto_bs'] = $montoUsd * $tasa;
            $abono['metodo_bs'] = 'USD × tasa BCV';
        } else {
            $abono['monto_bs'] = null;
            $abono['metodo_bs'] = 'No disponible';
        }
    }
    unset($abono);

    return $abonos;
}

function acm_cxc_reporte_generar($reporte, $formato, $conexion = null)
{
    if (!is_array($reporte) || !in_array($formato, array('pdf', 'xlsx'), true)) {
        throw new InvalidArgumentException('Los parámetros para generar el informe no son válidos.');
    }

    $reporte['abonos'] = acm_cxc_reporte_normalizar_abonos($reporte['abonos'] ?? array());
    $reporte = acm_cxc_reporte_recalcular_abonos($reporte);
    $historicos = acm_cxc_reporte_historico($reporte['area'], $conexion);
    $reporte['historicos'] = $historicos['importaciones'];
    $reporte['historico'] = $historicos['actual'];
    if ($formato === 'pdf') {
        acm_cxc_reporte_generar_pdf($reporte);
        return;
    }

    acm_cxc_reporte_generar_excel($reporte);
}

function acm_cxc_reporte_numero($valor, $decimales = 2)
{
    return $valor === null ? 'No disponible' : number_format((float) $valor, $decimales, ',', '.');
}

function acm_cxc_reporte_clave_cliente($cliente)
{
    $cliente = strtr(trim((string) $cliente), array(
        'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
        'á' => 'A', 'é' => 'E', 'í' => 'I', 'ó' => 'O', 'ú' => 'U', 'ü' => 'U', 'ñ' => 'N'
    ));
    $cliente = strtoupper($cliente);
    return trim(preg_replace('/[^A-Z0-9]+/', ' ', $cliente));
}

function acm_cxc_reporte_recalcular_abonos($reporte)
{
    $clientesPorClave = array();
    foreach ($reporte['clientes'] as $indice => &$cliente) {
        $cliente['abonado_usd'] = 0.0;
        $cliente['abonado_bs'] = 0.0;
        $cliente['bs_incompleto'] = false;
        $clave = acm_cxc_reporte_clave_cliente($cliente['cliente']);
        if ($clave !== '' && $clave !== 'SIN CLIENTE') {
            $clientesPorClave[$clave] = $indice;
        }
    }
    unset($cliente);

    $sinClienteIndice = null;
    $conversionBsIncompleta = false;
    foreach ($reporte['abonos'] as $indice => $abono) {
        $clave = acm_cxc_reporte_clave_cliente($abono['cliente'] ?? '');
        if ($clave === '' || $clave === 'SIN CLIENTE') {
            if ($sinClienteIndice === null) {
                $sinClienteIndice = count($reporte['clientes']);
                $reporte['clientes'][] = array(
                    'cliente' => 'Abonos sin cliente (no aplicados)',
                    'cantidad' => 0.0,
                    'facturado_usd' => 0.0,
                    'abonado_usd' => 0.0,
                    'abonado_bs' => 0.0,
                    'saldo_usd' => 0.0,
                    'bs_incompleto' => false
                );
            }
            $posicion = $sinClienteIndice;
        } else {
            if (!isset($clientesPorClave[$clave])) {
                $clientesPorClave[$clave] = count($reporte['clientes']);
                $reporte['clientes'][] = array(
                    'cliente' => $abono['cliente'],
                    'cantidad' => 0.0,
                    'facturado_usd' => 0.0,
                    'abonado_usd' => 0.0,
                    'abonado_bs' => 0.0,
                    'saldo_usd' => 0.0,
                    'bs_incompleto' => false
                );
            }
            $posicion = $clientesPorClave[$clave];
        }
        $montoUsd = is_numeric($abono['monto_usd'] ?? null) ? (float) $abono['monto_usd'] : 0.0;
        $montoBs = is_numeric($abono['monto_bs'] ?? null) ? (float) $abono['monto_bs'] : null;
        if ($montoUsd > 0 && $montoBs === null) {
            $reporte['clientes'][$posicion]['bs_incompleto'] = true;
            $conversionBsIncompleta = true;
        }
        $reporte['clientes'][$posicion]['abonado_usd'] += $montoUsd;
        if ($montoBs !== null) {
            $reporte['clientes'][$posicion]['abonado_bs'] += $montoBs;
        }
    }

    $reporte['totales'] = array(
        'cantidad' => 0.0,
        'facturado_usd' => 0.0,
        'abonado_usd' => 0.0,
        'abonado_bs' => 0.0,
        'saldo_usd' => 0.0
    );
    foreach ($reporte['clientes'] as &$cliente) {
        $cliente['saldo_usd'] = max(0.0, $cliente['facturado_usd'] - $cliente['abonado_usd']);
        if (isset($cliente['_saldo_semanal_usd'])) {
            $cliente['saldo_usd'] = $cliente['_saldo_semanal_usd'];
        }
        if ($cliente['bs_incompleto']) {
            $cliente['abonado_bs'] = null;
        }
        foreach (array('cantidad', 'facturado_usd', 'saldo_usd') as $campo) {
            $reporte['totales'][$campo] += $cliente[$campo];
        }
        if ($cliente['abonado_bs'] !== null) {
            $reporte['totales']['abonado_bs'] += $cliente['abonado_bs'];
        }
        unset($cliente['_saldo_semanal_usd']);
        unset($cliente['bs_incompleto']);
    }
    unset($cliente);
    foreach ($reporte['abonos'] as $abono) {
        $reporte['totales']['abonado_usd'] += is_numeric($abono['monto_usd'] ?? null)
            ? (float) $abono['monto_usd']
            : 0.0;
    }
    if ($conversionBsIncompleta) {
        $reporte['totales']['abonado_bs'] = null;
    }
    usort($reporte['clientes'], function ($left, $right) {
        return strcasecmp($left['cliente'], $right['cliente']);
    });

    return $reporte;
}

function acm_cxc_reporte_compilar($area, $producto, $unidad, $desde, $hasta, $movimientos, $abonos)
{
    $grupos = array();
    $incobrables = array();
    $cruces = array();
    $sumarGrupo = function ($nombre, $tipo, $indice) use (&$grupos) {
        $nombre = trim((string) $nombre) ?: 'Sin cliente';
        $clave = acm_cxc_reporte_clave_cliente($nombre);
        if ($clave === '' || $clave === 'SIN CLIENTE') {
            $clave = 'SIN_CLIENTE_' . $tipo . '_' . $indice;
        }
        if (!isset($grupos[$clave])) {
            $grupos[$clave] = array(
                'cliente' => $nombre,
                'cantidad' => 0.0,
                'facturado_usd' => 0.0,
                'abonado_usd' => 0.0,
                'abonado_bs' => 0.0,
                '_semanas' => array()
            );
        }
        return $clave;
    };
    $obtenerSemana = function ($fecha) {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $fecha);
        return $fecha instanceof DateTimeImmutable
            ? $fecha->modify('monday this week')->format('Y-m-d')
            : null;
    };

    foreach ($movimientos as $indice => $movimiento) {
        $cliente = trim((string) ($movimiento['cliente'] ?? '')) ?: 'Sin cliente';
        $cantidad = is_numeric($movimiento['cantidad'] ?? null) ? (float) $movimiento['cantidad'] : 0.0;
        $facturado = is_numeric($movimiento['facturado_usd'] ?? null) ? (float) $movimiento['facturado_usd'] : 0.0;
        if (($movimiento['clasificacion'] ?? 'normal') === 'incobrable') {
            $incobrables[] = array(
                'fecha' => (string) ($movimiento['fecha'] ?? ''),
                'cliente' => $cliente,
                'detalle' => (string) ($movimiento['detalle'] ?? ''),
                'cantidad' => $cantidad,
                'facturado_usd' => $facturado
            );
            continue;
        }
        if (($movimiento['clasificacion'] ?? 'normal') === 'cruce') {
            $cruces[] = array(
                'fecha' => (string) ($movimiento['fecha'] ?? ''),
                'cliente' => $cliente,
                'detalle' => (string) ($movimiento['detalle'] ?? ''),
                'cantidad' => $cantidad,
                'facturado_usd' => $facturado
            );
            continue;
        }
        if (($movimiento['clasificacion'] ?? 'normal') !== 'normal') {
            continue;
        }
        $clave = $sumarGrupo($cliente, 'movimiento', $indice);
        $grupos[$clave]['cantidad'] += $cantidad;
        $grupos[$clave]['facturado_usd'] += $facturado;
        $semana = $obtenerSemana($movimiento['fecha'] ?? '');
        if ($semana !== null) {
            if (!isset($grupos[$clave]['_semanas'][$semana])) {
                $grupos[$clave]['_semanas'][$semana] = array('despachado_usd' => 0.0, 'abonado_usd' => 0.0);
            }
            $grupos[$clave]['_semanas'][$semana]['despachado_usd'] += $facturado;
        }
    }

    foreach ($abonos as $indice => $abono) {
        $cliente = trim((string) ($abono['cliente'] ?? '')) ?: 'Sin cliente';
        $clave = $sumarGrupo($cliente, 'abono', $indice);
        $grupos[$clave]['abonado_usd'] += is_numeric($abono['monto_usd'] ?? null)
            ? (float) $abono['monto_usd']
            : 0.0;
        $grupos[$clave]['abonado_bs'] += is_numeric($abono['monto_bs'] ?? null)
            ? (float) $abono['monto_bs']
            : 0.0;
        $semana = $obtenerSemana($abono['fecha'] ?? '');
        if ($semana !== null) {
            if (!isset($grupos[$clave]['_semanas'][$semana])) {
                $grupos[$clave]['_semanas'][$semana] = array('despachado_usd' => 0.0, 'abonado_usd' => 0.0);
            }
            $grupos[$clave]['_semanas'][$semana]['abonado_usd'] += is_numeric($abono['monto_usd'] ?? null)
                ? (float) $abono['monto_usd']
                : 0.0;
        }
    }

    $clientes = array();
    $cxcSemanal = array();
    $totales = array(
        'cantidad' => 0.0,
        'facturado_usd' => 0.0,
        'abonado_usd' => 0.0,
        'abonado_bs' => 0.0,
        'saldo_usd' => 0.0
    );
    foreach ($grupos as $grupo) {
        $grupo['_saldo_semanal_usd'] = 0.0;
        foreach ($grupo['_semanas'] as $inicioSemana => $semana) {
            $saldoSemana = max(0.0, $semana['despachado_usd'] - $semana['abonado_usd']);
            $grupo['_saldo_semanal_usd'] += $saldoSemana;
            $fechaFinSemana = DateTimeImmutable::createFromFormat('!Y-m-d', $inicioSemana)->modify('+6 days')->format('Y-m-d');
            $cxcSemanal[] = array(
                'inicio' => $inicioSemana,
                'fin' => $fechaFinSemana,
                'cliente' => $grupo['cliente'],
                'despachado_usd' => $semana['despachado_usd'],
                'abonado_usd' => $semana['abonado_usd'],
                'saldo_usd' => $saldoSemana
            );
        }
        unset($grupo['_semanas']);
        $grupo['saldo_usd'] = $grupo['_saldo_semanal_usd'];
        $clientes[] = $grupo;
        foreach (array('cantidad', 'facturado_usd', 'abonado_usd', 'abonado_bs', 'saldo_usd') as $campo) {
            $totales[$campo] += $grupo[$campo];
        }
    }
    usort($clientes, function ($left, $right) {
        return strcasecmp($left['cliente'], $right['cliente']);
    });
    usort($cxcSemanal, function ($left, $right) {
        $ordenSemana = strcmp($left['inicio'], $right['inicio']);
        return $ordenSemana !== 0 ? $ordenSemana : strcasecmp($left['cliente'], $right['cliente']);
    });

    return array(
        'area' => $area,
        'producto' => $producto,
        'unidad' => $unidad,
        'desde' => $desde,
        'hasta' => $hasta,
        'movimientos' => $movimientos,
        'clientes' => $clientes,
        'cxc_semanal' => $cxcSemanal,
        'abonos' => $abonos,
        'incobrables' => $incobrables,
        'cruces' => $cruces,
        'totales' => $totales
    );
}

function acm_cxc_reporte_semana_inicio($fecha, $desde = '')
{
    $fechaTexto = (string) $fecha;
    $fechaObjeto = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaTexto);
    if (!$fechaObjeto || $fechaObjeto->format('Y-m-d') !== $fechaTexto) {
        return null;
    }

    $inicio = $fechaObjeto->modify('monday this week')->format('Y-m-d');
    $desdeObjeto = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $desde);
    if ($desdeObjeto && $desdeObjeto->format('Y-m-d') === (string) $desde && $inicio < (string) $desde) {
        return (string) $desde;
    }
    return $inicio;
}

function acm_cxc_reporte_semanas($reporte)
{
    $semanas = array();
    $asegurarSemana = function ($fecha) use (&$semanas, $reporte) {
        $inicio = acm_cxc_reporte_semana_inicio($fecha, $reporte['desde'] ?? '');
        if ($inicio === null) {
            return null;
        }
        if (!isset($semanas[$inicio])) {
            $fin = DateTimeImmutable::createFromFormat('!Y-m-d', $inicio)
                ->modify('sunday this week')
                ->format('Y-m-d');
            $semanas[$inicio] = array(
                'inicio' => $inicio,
                'fin' => $fin,
                'movimientos' => array(),
                'abonos' => array(),
                'cxc' => array(),
                'incobrables' => array()
            );
        }
        return $inicio;
    };

    foreach ($reporte['movimientos'] ?? array() as $movimiento) {
        if (($movimiento['clasificacion'] ?? 'normal') !== 'normal') {
            continue;
        }
        $inicio = $asegurarSemana($movimiento['fecha'] ?? '');
        if ($inicio !== null) {
            $semanas[$inicio]['movimientos'][] = $movimiento;
        }
    }
    foreach ($reporte['abonos'] ?? array() as $abono) {
        $inicio = $asegurarSemana($abono['fecha'] ?? '');
        if ($inicio !== null) {
            $semanas[$inicio]['abonos'][] = $abono;
        }
    }
    foreach ($reporte['cxc_semanal'] ?? array() as $saldo) {
        $inicio = $asegurarSemana($saldo['inicio'] ?? '');
        if ($inicio !== null) {
            $semanas[$inicio]['cxc'][] = $saldo;
        }
    }
    foreach ($reporte['incobrables'] ?? array() as $incobrable) {
        $inicio = $asegurarSemana($incobrable['fecha'] ?? '');
        if ($inicio !== null) {
            $semanas[$inicio]['incobrables'][] = $incobrable;
        }
    }

    ksort($semanas);
    foreach ($semanas as &$semana) {
        usort($semana['movimientos'], function ($left, $right) {
            $ordenFecha = strcmp((string) ($left['fecha'] ?? ''), (string) ($right['fecha'] ?? ''));
            return $ordenFecha !== 0
                ? $ordenFecha
                : strcasecmp((string) ($left['cliente'] ?? ''), (string) ($right['cliente'] ?? ''));
        });
        usort($semana['abonos'], function ($left, $right) {
            $ordenFecha = strcmp((string) ($left['fecha'] ?? ''), (string) ($right['fecha'] ?? ''));
            return $ordenFecha !== 0
                ? $ordenFecha
                : strcasecmp((string) ($left['cliente'] ?? ''), (string) ($right['cliente'] ?? ''));
        });
    }
    unset($semana);

    return $semanas;
}

function acm_cxc_reporte_balance_semanal($reporte, $semanas)
{
    $historicos = $reporte['historicos'] ?? array();
    $ultimoHistorico = $historicos[0] ?? array('importacion' => null, 'clientes' => array());
    $monedaApertura = strtoupper(trim((string) ($ultimoHistorico['importacion']['moneda'] ?? '')));
    $aperturaDisponible = $ultimoHistorico['importacion'] !== null && in_array($monedaApertura, array('USD', 'US$'), true);
    $saldoPorCliente = array();
    if ($aperturaDisponible) {
        foreach ($ultimoHistorico['clientes'] as $clienteHistorico) {
            $clave = acm_cxc_reporte_clave_cliente($clienteHistorico['cliente'] ?? '');
            if ($clave !== '' && $clave !== 'SIN CLIENTE') {
                $saldoPorCliente[$clave] = array(
                    'cliente' => $clienteHistorico['cliente'],
                    'saldo' => (float) $clienteHistorico['saldo']
                );
            }
        }
    }

    $balances = array();
    foreach ($semanas as $inicio => $semana) {
        $totalesPorCliente = array();
        $asegurarCliente = function ($cliente) use (&$totalesPorCliente) {
            $nombre = trim((string) $cliente) ?: 'Sin cliente';
            $clave = acm_cxc_reporte_clave_cliente($nombre);
            if ($clave === '' || $clave === 'SIN CLIENTE') {
                $clave = 'SIN_CLIENTE';
            }
            if (!isset($totalesPorCliente[$clave])) {
                $totalesPorCliente[$clave] = array(
                    'cliente' => $nombre,
                    'despachado' => 0.0,
                    'cancelado' => 0.0
                );
            }
            return $clave;
        };

        foreach ($semana['movimientos'] as $movimiento) {
            $facturado = is_numeric($movimiento['facturado_usd'] ?? null)
                ? (float) $movimiento['facturado_usd']
                : 0.0;
            if ($facturado <= 0) {
                continue;
            }
            $clave = $asegurarCliente($movimiento['cliente'] ?? '');
            $totalesPorCliente[$clave]['despachado'] += $facturado;
        }
        foreach ($semana['abonos'] as $abono) {
            $montoUsd = is_numeric($abono['monto_usd'] ?? null)
                ? (float) $abono['monto_usd']
                : 0.0;
            if ($montoUsd <= 0) {
                continue;
            }
            $clave = $asegurarCliente($abono['cliente'] ?? '');
            $totalesPorCliente[$clave]['cancelado'] += $montoUsd;
        }

        foreach ($saldoPorCliente as $clave => $saldoCliente) {
            if (!isset($totalesPorCliente[$clave])) {
                $totalesPorCliente[$clave] = array(
                    'cliente' => $saldoCliente['cliente'],
                    'despachado' => 0.0,
                    'cancelado' => 0.0
                );
            }
        }

        $filas = array();
        $totalSaldoAnterior = 0.0;
        $totalDespachado = 0.0;
        $totalCancelado = 0.0;
        $totalSaldo = 0.0;
        foreach ($totalesPorCliente as $clave => $totales) {
            $saldoAnterior = $aperturaDisponible
                ? (float) ($saldoPorCliente[$clave]['saldo'] ?? 0.0)
                : null;
            $saldo = $saldoAnterior !== null
                ? max(0.0, $saldoAnterior + $totales['despachado'] - $totales['cancelado'])
                : null;
            $filas[] = array(
                'cliente' => $totales['cliente'],
                'saldo' => $saldo,
                'despachado' => $totales['despachado'],
                'cancelado' => $totales['cancelado'],
                'saldo_anterior' => $saldoAnterior
            );
            if ($saldoAnterior !== null) {
                $totalSaldoAnterior += $saldoAnterior;
                $totalSaldo += $saldo;
            }
            $totalDespachado += $totales['despachado'];
            $totalCancelado += $totales['cancelado'];
            if ($saldoAnterior !== null) {
                $saldoPorCliente[$clave] = array(
                    'cliente' => $totales['cliente'],
                    'saldo' => $saldo
                );
            }
        }
        usort($filas, function ($left, $right) {
            return strcasecmp($left['cliente'], $right['cliente']);
        });
        $balances[$inicio] = array(
            'filas' => $filas,
            'saldo_anterior' => $aperturaDisponible ? $totalSaldoAnterior : null,
            'despachado' => $totalDespachado,
            'cancelado' => $totalCancelado,
            'saldo' => $aperturaDisponible ? $totalSaldo : null,
            'apertura_disponible' => $aperturaDisponible,
            'importacion_apertura' => $ultimoHistorico['importacion']
        );
    }

    return $balances;
}

function acm_cxc_reporte_fecha_larga($fecha)
{
    $fechaObjeto = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $fecha);
    if (!$fechaObjeto || $fechaObjeto->format('Y-m-d') !== (string) $fecha) {
        return (string) $fecha;
    }
    $meses = array(
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
    );
    return (int) $fechaObjeto->format('d') . ' ' .
        $meses[(int) $fechaObjeto->format('n')] . ' ' . $fechaObjeto->format('Y');
}

function acm_cxc_reporte_producto_titulo($reporte)
{
    $nombres = array(
        'asfalto' => 'MEZCLA ASFALTICA',
        'concreto' => 'CONCRETO',
        'agregados' => 'AGREGADOS'
    );
    $area = strtolower((string) ($reporte['area'] ?? ''));
    return $nombres[$area] ?? strtoupper((string) ($reporte['producto'] ?? ''));
}

function acm_cxc_reporte_pdf_texto($valor)
{
    $texto = (string) $valor;
    $convertido = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $texto);
    return $convertido === false ? $texto : $convertido;
}

function acm_cxc_reporte_pdf_tabla($pdf, $encabezados, $filas, $anchos)
{
    $dibujarEncabezados = function () use ($pdf, $encabezados, $anchos) {
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetFillColor(232, 238, 244);
        foreach ($encabezados as $indice => $encabezado) {
            $pdf->Cell($anchos[$indice], 7, acm_cxc_reporte_pdf_texto($encabezado), 1, 0, 'L', true);
        }
        $pdf->Ln();
        $pdf->SetFont('Arial', '', 8);
    };

    $dibujarEncabezados();
    if (empty($filas)) {
        $pdf->Cell(array_sum($anchos), 7, acm_cxc_reporte_pdf_texto('Sin registros en el rango.'), 1, 1);
        return;
    }

    foreach ($filas as $fila) {
        if ($pdf->GetY() > 185) {
            $pdf->AddPage();
            $dibujarEncabezados();
        }
        foreach ($fila as $indice => $valor) {
            $texto = (string) $valor;
            $limite = max(8, (int) floor($anchos[$indice] / 1.65));
            if (function_exists('mb_strimwidth')) {
                $texto = mb_strimwidth($texto, 0, $limite, '…', 'UTF-8');
            } elseif (strlen($texto) > $limite) {
                $texto = substr($texto, 0, $limite - 3) . '...';
            }
            $pdf->Cell($anchos[$indice], 7, acm_cxc_reporte_pdf_texto($texto), 1, 0, is_numeric($valor) ? 'R' : 'L');
        }
        $pdf->Ln();
    }
}

function acm_cxc_reporte_pdf_celda($pdf, $x, $y, $ancho, $alto, $valor, $alineacion = 'L', $relleno = false, $negrita = false, $tamano = 6)
{
    $texto = (string) $valor;
    $limite = max(4, (int) floor(($ancho - 1) / 1.15));
    if (function_exists('mb_strimwidth')) {
        $texto = mb_strimwidth($texto, 0, $limite, '…', 'UTF-8');
    } elseif (strlen($texto) > $limite) {
        $texto = substr($texto, 0, $limite - 3) . '...';
    }
    $pdf->SetXY($x, $y);
    $pdf->SetFont('Arial', $negrita ? 'B' : '', $tamano);
    $pdf->Cell($ancho, $alto, acm_cxc_reporte_pdf_texto($texto), 1, 0, $alineacion, $relleno);
}

function acm_cxc_reporte_pdf_banda($pdf, $x, $y, $ancho, $titulo)
{
    $pdf->SetFillColor(205, 205, 205);
    acm_cxc_reporte_pdf_celda($pdf, $x, $y, $ancho, 4.6, strtoupper($titulo), 'C', true, true, 6);
    return $y + 4.6;
}

function acm_cxc_reporte_pdf_encabezado($pdf, $x, $y, $anchos, $titulos)
{
    $pdf->SetFillColor(220, 220, 220);
    foreach ($titulos as $indice => $titulo) {
        $offset = $x;
        for ($columna = 0; $columna < $indice; $columna++) {
            $offset += $anchos[$columna];
        }
        acm_cxc_reporte_pdf_celda($pdf, $offset, $y, $anchos[$indice], 4.2, $titulo, 'C', true, true, 5.7);
    }
    return $y + 4.2;
}

function acm_cxc_reporte_pdf_importe($valor, $moneda = 'US$')
{
    return $valor === null ? '—' : $moneda . ' ' . acm_cxc_reporte_numero($valor);
}

function acm_cxc_reporte_rango_titulo($reporte, $semana)
{
    $desde = trim((string) ($reporte['desde'] ?? ''));
    $hasta = trim((string) ($reporte['hasta'] ?? ''));
    if ($desde !== '' && $hasta !== '') {
        return acm_cxc_reporte_fecha_larga($desde) . ' al ' . acm_cxc_reporte_fecha_larga($hasta);
    }

    $inicio = trim((string) ($semana['inicio'] ?? ''));
    $fin = trim((string) ($semana['fin'] ?? ''));
    if ($inicio !== '' && $fin !== '') {
        return acm_cxc_reporte_fecha_larga($inicio) . ' al ' . acm_cxc_reporte_fecha_larga($fin);
    }
    return $desde !== '' ? acm_cxc_reporte_fecha_larga($desde) : 'SIN FECHA';
}

function acm_cxc_reporte_pdf_titulo_semana($pdf, $reporte, $semana, $subtitulo = '')
{
    $rango = acm_cxc_reporte_rango_titulo($reporte, $semana);
    $titulo = 'REPORTE ' . acm_cxc_reporte_producto_titulo($reporte) . ' · RANGO ' . strtoupper($rango);
    $pdf->SetFillColor(205, 205, 205);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetXY(8, 8);
    $pdf->Cell(228, 8, acm_cxc_reporte_pdf_texto($titulo), 1, 0, 'C', true);
    $logo = dirname(__DIR__) . '/images/acm-logo.jpeg';
    if (is_file($logo)) {
        $pdf->Image($logo, 264, 7, 24, 0);
    }
    $pdf->SetFont('Arial', '', 6.5);
    $pdf->SetXY(8, 17);
    $pdf->Cell(280, 4, acm_cxc_reporte_pdf_texto($subtitulo), 0, 0, 'L');
}

function acm_cxc_reporte_generar_pdf_asfalto($reporte)
{
    if (!class_exists('FPDF')) {
        throw new RuntimeException('No está disponible la biblioteca PDF.');
    }

    $clientes = array_values($reporte['clientes_resumen'] ?? array());
    $meses = array_values($reporte['meses_reporte'] ?? array());
    $totales = $reporte['totales_reporte'] ?? array();
    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetMargins(8, 8, 8);
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();

    $titulo = 'RELACION DE DESPACHOS POR EMPRESA · ASFALTO';
    $pdf->SetFillColor(205, 205, 205);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetXY(8, 8);
    $pdf->Cell(228, 8, acm_cxc_reporte_pdf_texto($titulo), 1, 0, 'C', true);
    $logo = dirname(__DIR__) . '/images/acm-logo.jpeg';
    if (is_file($logo)) {
        $pdf->Image($logo, 246, 7, 40, 0);
    }
    $pdf->SetFont('Arial', '', 6.5);
    $pdf->SetXY(8, 17);
    $pdf->Cell(280, 4, acm_cxc_reporte_pdf_texto(
        'Filtro aplicado: ' . date('d/m/Y', strtotime($reporte['desde'])) . ' al ' .
        date('d/m/Y', strtotime($reporte['hasta'])) . ' · Unidad: ' . $reporte['unidad']
    ), 0, 0, 'L');

    $anchos = array(70, 45, 26, 47, 47, 25, 21);
    $titulos = array('EMPRESA', 'CATEGORIA', 'P.U. ($/t)');
    foreach ($meses as $mes) {
        $titulos[] = strtoupper($mes['nombre'] . ' (t)');
    }
    $titulos[] = 'TOTAL (t)';
    $titulos[] = 'IMPORTE ($)';
    $y = 24;
    $pdf->SetFillColor(220, 220, 220);
    $offset = 8;
    foreach ($titulos as $indice => $texto) {
        acm_cxc_reporte_pdf_celda($pdf, $offset, $y, $anchos[$indice], 7, $texto, 'C', true, true, 5.2);
        $offset += $anchos[$indice];
    }
    $y += 7;

    $totalVolumen = 0.0;
    $totalMonto = 0.0;
    foreach ($clientes as $cliente) {
        $mesesCliente = $cliente['meses'] ?? array();
        $valores = array(
            $cliente['nombre'] ?? 'Sin cliente',
            $cliente['categoria'] ?? 'Sin tarifa',
            $cliente['tarifa'] !== null ? acm_cxc_reporte_numero($cliente['tarifa']) : (!empty($cliente['tarifas']) ? 'Mixta' : '—')
        );
        foreach ($meses as $mes) {
            $claveMes = isset($mes['clave']) ? $mes['clave'] : '';
            $valores[] = acm_cxc_reporte_numero($mesesCliente[$claveMes] ?? 0.0);
        }
        $valores[] = acm_cxc_reporte_numero($cliente['volumen'] ?? 0.0);
        $montoCliente = (float) ($cliente['monto'] ?? 0.0);
        $valores[] = (!empty($cliente['tarifas']) ? (!empty($cliente['tiene_sin_tarifa']) ? 'Parcial ' : '') : '') .
            acm_cxc_reporte_pdf_importe($montoCliente, '$');
        $offset = 8;
        foreach ($valores as $indice => $texto) {
            $alineacion = $indice < 2 ? 'L' : 'R';
            acm_cxc_reporte_pdf_celda($pdf, $offset, $y, $anchos[$indice], 4.2, $texto, $alineacion, false, false, 5.2);
            $offset += $anchos[$indice];
        }
        $totalVolumen += (float) ($cliente['volumen'] ?? 0.0);
        $totalMonto += $montoCliente;
        $y += 4.2;
    }

    $pdf->SetFillColor(255, 204, 0);
    $totalesValores = array('TOTAL', '', '');
    foreach ($meses as $mes) {
        $claveMes = isset($mes['clave']) ? $mes['clave'] : '';
        $volumenMes = 0.0;
        foreach ($clientes as $cliente) {
            $volumenMes += (float) (($cliente['meses'][$claveMes] ?? 0.0));
        }
        $totalesValores[] = acm_cxc_reporte_numero($volumenMes);
    }
    $totalesValores[] = acm_cxc_reporte_numero((float) ($totales['volumen'] ?? $totalVolumen));
    $totalesValores[] = acm_cxc_reporte_pdf_importe((float) ($totales['monto'] ?? $totalMonto), '$');
    $offset = 8;
    foreach ($totalesValores as $indice => $texto) {
        $alineacion = $indice < 2 ? 'L' : 'R';
        acm_cxc_reporte_pdf_celda($pdf, $offset, $y, $anchos[$indice], 5, $texto, $alineacion, true, true, 5.5);
        $offset += $anchos[$indice];
    }

    $pdf->SetFont('Arial', '', 5.5);
    $pdf->SetXY(8, 199);
    $pdf->Cell(281, 4, acm_cxc_reporte_pdf_texto('Informe generado desde la Macro de Asfalto · solo relación de despachos por empresa.'), 0, 0, 'L');
    $pdf->Output('D', 'informe_asfalto_' . $reporte['desde'] . '_' . $reporte['hasta'] . '.pdf');
    exit;
}

function acm_cxc_reporte_generar_pdf_resumen($reporte)
{
    if (!class_exists('FPDF')) {
        throw new RuntimeException('No está disponible la biblioteca PDF.');
    }

    $clientes = array_values($reporte['clientes'] ?? array());
    $totales = $reporte['totales'] ?? array();
    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetMargins(8, 8, 8);
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();

    $producto = strtoupper(acm_cxc_reporte_producto_titulo($reporte));
    $pdf->SetFillColor(205, 205, 205);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetXY(8, 8);
    $pdf->Cell(228, 8, acm_cxc_reporte_pdf_texto('REPORTE ' . $producto . ' · RELACION POR CLIENTE'), 1, 0, 'C', true);
    $logo = dirname(__DIR__) . '/images/acm-logo.jpeg';
    if (is_file($logo)) {
        $pdf->Image($logo, 246, 7, 40, 0);
    }
    $pdf->SetFont('Arial', '', 6.5);
    $pdf->SetXY(8, 17);
    $pdf->Cell(280, 4, acm_cxc_reporte_pdf_texto(
        'Filtro aplicado: ' . date('d/m/Y', strtotime($reporte['desde'])) . ' al ' .
        date('d/m/Y', strtotime($reporte['hasta'])) . ' · Unidad: ' . $reporte['unidad']
    ), 0, 0, 'L');

    $anchos = array(95, 40, 49, 49, 48);
    $titulos = array('CLIENTE', 'CANTIDAD (' . strtoupper($reporte['unidad']) . ')', 'FACTURADO USD', 'ABONADO USD', 'SALDO USD');
    $y = 52;
    $pdf->SetFillColor(220, 220, 220);
    $offset = 8;
    foreach ($titulos as $indice => $texto) {
        acm_cxc_reporte_pdf_celda($pdf, $offset, $y, $anchos[$indice], 7, $texto, 'C', true, true, 5.4);
        $offset += $anchos[$indice];
    }
    $y += 7;

    $cantidadFilas = count($clientes);
    $altoFila = $cantidadFilas > 30 ? 3.8 : ($cantidadFilas > 20 ? 4.0 : 4.2);
    $tamanoFila = $cantidadFilas > 30 ? 4.8 : 5.2;
    foreach ($clientes as $cliente) {
        $valores = array(
            $cliente['cliente'] ?? 'Sin cliente',
            acm_cxc_reporte_numero($cliente['cantidad'] ?? 0.0, 3),
            acm_cxc_reporte_pdf_importe($cliente['facturado_usd'] ?? 0.0),
            acm_cxc_reporte_pdf_importe($cliente['abonado_usd'] ?? 0.0),
            acm_cxc_reporte_pdf_importe($cliente['saldo_usd'] ?? 0.0)
        );
        $offset = 8;
        foreach ($valores as $indice => $texto) {
            acm_cxc_reporte_pdf_celda(
                $pdf,
                $offset,
                $y,
                $anchos[$indice],
                $altoFila,
                $texto,
                $indice === 0 ? 'L' : 'R',
                false,
                false,
                $tamanoFila
            );
            $offset += $anchos[$indice];
        }
        $y += $altoFila;
    }

    if (empty($clientes)) {
        acm_cxc_reporte_pdf_celda($pdf, 8, $y, 281, 5, 'Sin movimientos en el rango seleccionado.', 'L', false, false, 5.5);
        $y += 5;
    }

    $pdf->SetFillColor(255, 204, 0);
    $totalesValores = array(
        'TOTAL',
        acm_cxc_reporte_numero($totales['cantidad'] ?? 0.0, 3),
        acm_cxc_reporte_pdf_importe($totales['facturado_usd'] ?? 0.0),
        acm_cxc_reporte_pdf_importe($totales['abonado_usd'] ?? 0.0),
        acm_cxc_reporte_pdf_importe($totales['saldo_usd'] ?? 0.0)
    );
    $offset = 8;
    foreach ($totalesValores as $indice => $texto) {
        acm_cxc_reporte_pdf_celda($pdf, $offset, $y, $anchos[$indice], 5, $texto, $indice === 0 ? 'L' : 'R', true, true, 5.5);
        $offset += $anchos[$indice];
    }

    $pdf->SetFont('Arial', '', 5.5);
    $pdf->SetXY(8, 199);
    $pdf->Cell(281, 4, acm_cxc_reporte_pdf_texto('Informe generado desde el reporte de ' . $producto . ' · una página.'), 0, 0, 'L');
    $pdf->Output('D', 'informe_' . $reporte['area'] . '_' . $reporte['desde'] . '_' . $reporte['hasta'] . '.pdf');
    exit;
}

function acm_cxc_reporte_generar_pdf($reporte)
{
    if (!class_exists('FPDF')) {
        throw new RuntimeException('No está disponible la biblioteca PDF.');
    }

    $semanas = acm_cxc_reporte_semanas($reporte);
    if (empty($semanas)) {
        $inicioVacio = acm_cxc_reporte_semana_inicio(
            $reporte['desde'] ?? '',
            $reporte['desde'] ?? ''
        );
        if ($inicioVacio !== null) {
            $semanas[$inicioVacio] = array(
                'inicio' => $inicioVacio,
                'fin' => DateTimeImmutable::createFromFormat('!Y-m-d', $inicioVacio)
                    ->modify('sunday this week')
                    ->format('Y-m-d'),
                'movimientos' => array(),
                'abonos' => array(),
                'cxc' => array(),
                'incobrables' => array()
            );
        }
    }
    if (empty($semanas)) {
        throw new RuntimeException('No se pudo determinar una semana válida para el informe.');
    }
    $balances = acm_cxc_reporte_balance_semanal($reporte, $semanas);
    $pdf = new FPDF('L', 'mm', 'A4');
    $desde = !empty($reporte['desde']) ? date('d/m/Y', strtotime($reporte['desde'])) : 'No disponible';
    $hasta = !empty($reporte['hasta']) ? date('d/m/Y', strtotime($reporte['hasta'])) : 'Última fecha cargada';
    $subtitulo = 'Filtro aplicado: ' . $desde . ' al ' . $hasta .
        ' · Unidad: ' . $reporte['unidad'] .
        ' · Saldo anterior: última relación histórica importada en USD.';
    $pdf->SetMargins(8, 8, 8);
    $pdf->SetAutoPageBreak(false);

    foreach ($semanas as $inicio => $semana) {
        $pdf->AddPage();
        acm_cxc_reporte_pdf_titulo_semana($pdf, $reporte, $semana, $subtitulo);
        $izquierdaX = 8;
        $izquierdaAncho = 145;
        $derechaX = 158;
        $derechaAncho = 131;
        $yIzquierda = 24;
        $yDerecha = 24;

        $yIzquierda = acm_cxc_reporte_pdf_banda($pdf, $izquierdaX, $yIzquierda, $izquierdaAncho, 'Despachos de la semana');
        $anchosDespacho = array(77, 30, 38);
        $yIzquierda = acm_cxc_reporte_pdf_encabezado($pdf, $izquierdaX, $yIzquierda, $anchosDespacho, array('Cliente / fecha / detalle', 'Cantidad', 'Facturado USD'));
        $gruposDespacho = array();
        foreach ($semana['movimientos'] as $movimiento) {
            $cantidad = is_numeric($movimiento['cantidad'] ?? null) ? (float) $movimiento['cantidad'] : 0.0;
            $facturado = is_numeric($movimiento['facturado_usd'] ?? null) ? (float) $movimiento['facturado_usd'] : 0.0;
            if ($cantidad <= 0 && $facturado <= 0) {
                continue;
            }
            $cliente = trim((string) ($movimiento['cliente'] ?? '')) ?: 'Sin cliente';
            $clave = acm_cxc_reporte_clave_cliente($cliente);
            if ($clave === '' || $clave === 'SIN CLIENTE') {
                $clave = 'SIN_CLIENTE_' . count($gruposDespacho);
            }
            if (!isset($gruposDespacho[$clave])) {
                $gruposDespacho[$clave] = array(
                    'cliente' => $cliente,
                    'cantidad' => 0.0,
                    'facturado' => 0.0,
                    'movimientos' => array()
                );
            }
            $gruposDespacho[$clave]['cantidad'] += $cantidad;
            $gruposDespacho[$clave]['facturado'] += $facturado;
            $gruposDespacho[$clave]['movimientos'][] = $movimiento;
        }
        $totalCantidadSemana = 0.0;
        $totalFacturadoSemana = 0.0;
        if (empty($gruposDespacho)) {
            acm_cxc_reporte_pdf_celda($pdf, $izquierdaX, $yIzquierda, $izquierdaAncho, 4, 'Sin despachos en el período filtrado.', 'L', false, false, 5.7);
            $yIzquierda += 4;
        } else {
            foreach ($gruposDespacho as $grupo) {
                $pdf->SetFillColor(241, 241, 241);
                acm_cxc_reporte_pdf_celda($pdf, $izquierdaX, $yIzquierda, $anchosDespacho[0], 4, $grupo['cliente'], 'L', true, true, 5.7);
                acm_cxc_reporte_pdf_celda($pdf, $izquierdaX + $anchosDespacho[0], $yIzquierda, $anchosDespacho[1], 4, acm_cxc_reporte_numero($grupo['cantidad'], 3), 'R', true, true, 5.7);
                acm_cxc_reporte_pdf_celda($pdf, $izquierdaX + $anchosDespacho[0] + $anchosDespacho[1], $yIzquierda, $anchosDespacho[2], 4, acm_cxc_reporte_pdf_importe($grupo['facturado']), 'R', true, true, 5.7);
                $yIzquierda += 4;
                foreach ($grupo['movimientos'] as $movimiento) {
                    $fecha = !empty($movimiento['fecha']) ? date('d/m/Y', strtotime($movimiento['fecha'])) : '—';
                    $detalle = trim((string) ($movimiento['detalle'] ?? ''));
                    $textoDetalle = $fecha . ($detalle !== '' ? ' · ' . $detalle : '');
                    $cantidad = is_numeric($movimiento['cantidad'] ?? null) ? (float) $movimiento['cantidad'] : 0.0;
                    $facturado = is_numeric($movimiento['facturado_usd'] ?? null) ? (float) $movimiento['facturado_usd'] : 0.0;
                    acm_cxc_reporte_pdf_celda($pdf, $izquierdaX, $yIzquierda, $anchosDespacho[0], 3.5, $textoDetalle, 'L', false, false, 5.2);
                    acm_cxc_reporte_pdf_celda($pdf, $izquierdaX + $anchosDespacho[0], $yIzquierda, $anchosDespacho[1], 3.5, acm_cxc_reporte_numero($cantidad, 3), 'R', false, false, 5.2);
                    acm_cxc_reporte_pdf_celda($pdf, $izquierdaX + $anchosDespacho[0] + $anchosDespacho[1], $yIzquierda, $anchosDespacho[2], 3.5, acm_cxc_reporte_pdf_importe($facturado), 'R', false, false, 5.2);
                    $yIzquierda += 3.5;
                }
                $totalCantidadSemana += $grupo['cantidad'];
                $totalFacturadoSemana += $grupo['facturado'];
            }
        }
        $pdf->SetFillColor(255, 204, 0);
        acm_cxc_reporte_pdf_celda($pdf, $izquierdaX, $yIzquierda, $anchosDespacho[0], 4.2, 'TOTAL', 'L', true, true, 5.7);
        acm_cxc_reporte_pdf_celda($pdf, $izquierdaX + $anchosDespacho[0], $yIzquierda, $anchosDespacho[1], 4.2, acm_cxc_reporte_numero($totalCantidadSemana, 3), 'R', true, true, 5.7);
        acm_cxc_reporte_pdf_celda($pdf, $izquierdaX + $anchosDespacho[0] + $anchosDespacho[1], $yIzquierda, $anchosDespacho[2], 4.2, acm_cxc_reporte_pdf_importe($totalFacturadoSemana), 'R', true, true, 5.7);
        $yIzquierda += 6;

        $yIzquierda = acm_cxc_reporte_pdf_banda($pdf, $izquierdaX, $yIzquierda, $izquierdaAncho, 'Abonos de la semana');
        $anchosAbonos = array(75, 35, 35);
        $yIzquierda = acm_cxc_reporte_pdf_encabezado($pdf, $izquierdaX, $yIzquierda, $anchosAbonos, array('Cliente', 'Abonado USD', 'Bs. registrado / BCV'));
        $abonosPorCliente = array();
        foreach ($semana['abonos'] as $abono) {
            $cliente = trim((string) ($abono['cliente'] ?? '')) ?: 'Sin cliente';
            $clave = acm_cxc_reporte_clave_cliente($cliente);
            if ($clave === '' || $clave === 'SIN CLIENTE') {
                $clave = 'SIN_CLIENTE_' . count($abonosPorCliente);
            }
            if (!isset($abonosPorCliente[$clave])) {
                $abonosPorCliente[$clave] = array('cliente' => $cliente, 'usd' => 0.0, 'bs' => 0.0, 'incompleto' => false);
            }
            $montoUsd = is_numeric($abono['monto_usd'] ?? null) ? (float) $abono['monto_usd'] : 0.0;
            $abonosPorCliente[$clave]['usd'] += $montoUsd;
            if (is_numeric($abono['monto_bs'] ?? null)) {
                $abonosPorCliente[$clave]['bs'] += (float) $abono['monto_bs'];
            } elseif ($montoUsd > 0) {
                $abonosPorCliente[$clave]['incompleto'] = true;
            }
        }
        $totalAbonoUsd = 0.0;
        $totalAbonoBs = 0.0;
        $abonosBsIncompletos = false;
        foreach ($abonosPorCliente as $abonoCliente) {
            $totalAbonoUsd += $abonoCliente['usd'];
            $totalAbonoBs += $abonoCliente['bs'];
            $abonosBsIncompletos = $abonosBsIncompletos || $abonoCliente['incompleto'];
            acm_cxc_reporte_pdf_celda($pdf, $izquierdaX, $yIzquierda, $anchosAbonos[0], 3.8, $abonoCliente['cliente'], 'L', false, false, 5.4);
            acm_cxc_reporte_pdf_celda($pdf, $izquierdaX + $anchosAbonos[0], $yIzquierda, $anchosAbonos[1], 3.8, acm_cxc_reporte_pdf_importe($abonoCliente['usd']), 'R', false, false, 5.4);
            $bsAbonoTexto = acm_cxc_reporte_pdf_importe($abonoCliente['bs'], 'Bs.');
            acm_cxc_reporte_pdf_celda($pdf, $izquierdaX + $anchosAbonos[0] + $anchosAbonos[1], $yIzquierda, $anchosAbonos[2], 3.8, $abonoCliente['incompleto'] ? 'Parcial ' . $bsAbonoTexto : $bsAbonoTexto, 'R', false, false, 5.4);
            $yIzquierda += 3.8;
        }
        if (empty($abonosPorCliente)) {
            acm_cxc_reporte_pdf_celda($pdf, $izquierdaX, $yIzquierda, $izquierdaAncho, 3.8, 'Sin abonos en el período filtrado.', 'L', false, false, 5.4);
            $yIzquierda += 3.8;
        }
        $pdf->SetFillColor(255, 204, 0);
        acm_cxc_reporte_pdf_celda($pdf, $izquierdaX, $yIzquierda, $anchosAbonos[0], 4.2, 'TOTAL', 'L', true, true, 5.5);
        acm_cxc_reporte_pdf_celda($pdf, $izquierdaX + $anchosAbonos[0], $yIzquierda, $anchosAbonos[1], 4.2, acm_cxc_reporte_pdf_importe($totalAbonoUsd), 'R', true, true, 5.5);
        $totalBsAbonadoTexto = acm_cxc_reporte_pdf_importe($totalAbonoBs, 'Bs.');
        acm_cxc_reporte_pdf_celda($pdf, $izquierdaX + $anchosAbonos[0] + $anchosAbonos[1], $yIzquierda, $anchosAbonos[2], 4.2, $abonosBsIncompletos ? 'Parcial ' . $totalBsAbonadoTexto : $totalBsAbonadoTexto, 'R', true, true, 5.5);
        $yIzquierda += 5;

        $yDerecha = acm_cxc_reporte_pdf_banda(
            $pdf,
            $derechaX,
            $yDerecha,
            $derechaAncho,
            'Deudas de la semana ' . date('d/m/Y', strtotime($semana['inicio'])) . ' al ' . date('d/m/Y', strtotime($semana['fin']))
        );
        $anchosDeuda = array(90, 41);
        $yDerecha = acm_cxc_reporte_pdf_encabezado($pdf, $derechaX, $yDerecha, $anchosDeuda, array('Cliente', 'Deuda USD'));
        $deudaSemanal = 0.0;
        foreach ($semana['cxc'] as $saldo) {
            $deuda = (float) ($saldo['saldo_usd'] ?? 0);
            $deudaSemanal += $deuda;
            acm_cxc_reporte_pdf_celda($pdf, $derechaX, $yDerecha, $anchosDeuda[0], 3.8, $saldo['cliente'], 'L', false, false, 5.4);
            acm_cxc_reporte_pdf_celda($pdf, $derechaX + $anchosDeuda[0], $yDerecha, $anchosDeuda[1], 3.8, acm_cxc_reporte_pdf_importe($deuda), 'R', false, false, 5.4);
            $yDerecha += 3.8;
        }
        if (empty($semana['cxc'])) {
            acm_cxc_reporte_pdf_celda($pdf, $derechaX, $yDerecha, $derechaAncho, 3.8, 'Sin cuentas por cobrar esta semana.', 'L', false, false, 5.4);
            $yDerecha += 3.8;
        }
        $pdf->SetFillColor(255, 204, 0);
        acm_cxc_reporte_pdf_celda($pdf, $derechaX, $yDerecha, $anchosDeuda[0], 4.2, 'TOTAL', 'L', true, true, 5.5);
        acm_cxc_reporte_pdf_celda($pdf, $derechaX + $anchosDeuda[0], $yDerecha, $anchosDeuda[1], 4.2, acm_cxc_reporte_pdf_importe($deudaSemanal), 'R', true, true, 5.5);
        $yDerecha += 5;

        $historicos = $reporte['historicos'] ?? array();
        foreach ($historicos as $historico) {
            $meta = $historico['importacion'] ?? array();
            $moneda = strtoupper(trim((string) ($meta['moneda'] ?? '')));
            $tituloHistorico = 'Deudas semestre ' . ($meta['semestre'] ?? 'sin fecha');
            if ($yDerecha > 145) {
                acm_cxc_reporte_pdf_celda($pdf, $derechaX, $yDerecha, $derechaAncho, 4, 'Detalle histórico completo no incluido.', 'L', false, true, 5.2);
                break;
            }
            $yDerecha = acm_cxc_reporte_pdf_banda($pdf, $derechaX, $yDerecha, $derechaAncho, $tituloHistorico);
            $yDerecha = acm_cxc_reporte_pdf_encabezado($pdf, $derechaX, $yDerecha, $anchosDeuda, array('Cliente', 'Deuda ' . $moneda));
            $totalHistorico = 0.0;
            $cuentasHistoricas = $historico['clientes'] ?? array();
            foreach ($cuentasHistoricas as $clienteHistorico) {
                $saldoHistorico = (float) $clienteHistorico['saldo'];
                $totalHistorico += $saldoHistorico;
                if ($yDerecha > 145) {
                    acm_cxc_reporte_pdf_celda($pdf, $derechaX, $yDerecha, $derechaAncho, 3.5, 'Más clientes en el histórico.', 'L', false, true, 5);
                    break;
                }
                acm_cxc_reporte_pdf_celda($pdf, $derechaX, $yDerecha, $anchosDeuda[0], 3.3, $clienteHistorico['cliente'], 'L', false, false, 5);
                acm_cxc_reporte_pdf_celda($pdf, $derechaX + $anchosDeuda[0], $yDerecha, $anchosDeuda[1], 3.3, acm_cxc_reporte_pdf_importe($saldoHistorico, $moneda), 'R', false, false, 5);
                $yDerecha += 3.3;
            }
            $pdf->SetFillColor(255, 204, 0);
            acm_cxc_reporte_pdf_celda($pdf, $derechaX, $yDerecha, $anchosDeuda[0], 3.8, 'TOTAL', 'L', true, true, 5);
            acm_cxc_reporte_pdf_celda($pdf, $derechaX + $anchosDeuda[0], $yDerecha, $anchosDeuda[1], 3.8, acm_cxc_reporte_pdf_importe($totalHistorico, $moneda), 'R', true, true, 5);
            $yDerecha += 4.5;

            if (($meta['semestre'] ?? '') === '2026-II') {
                $clasificaciones = array(
                    'CUENTAS INCOBRABLES' => $reporte['incobrables'] ?? array(),
                    'CRUCES' => $reporte['cruces'] ?? array()
                );
                foreach ($clasificaciones as $tituloClasificacion => $filasClasificacion) {
                    if (empty($filasClasificacion)) {
                        continue;
                    }
                    if ($yDerecha > 145) {
                        break;
                    }
                    $yDerecha = acm_cxc_reporte_pdf_banda(
                        $pdf,
                        $derechaX,
                        $yDerecha,
                        $derechaAncho,
                        $tituloClasificacion
                    );
                    $yDerecha = acm_cxc_reporte_pdf_encabezado(
                        $pdf,
                        $derechaX,
                        $yDerecha,
                        $anchosDeuda,
                        array('Cliente', 'Monto USD')
                    );
                    $totalClasificacion = 0.0;
                    $filasClasificacionAgrupadas = array();
                    foreach ($filasClasificacion as $filaClasificacion) {
                        $monto = is_numeric($filaClasificacion['facturado_usd'] ?? null)
                            ? (float) $filaClasificacion['facturado_usd']
                            : 0.0;
                        $totalClasificacion += $monto;
                        $clienteClasificacion = trim((string) ($filaClasificacion['cliente'] ?? '')) ?: 'Sin cliente';
                        $claveClasificacion = acm_cxc_reporte_clave_cliente($clienteClasificacion);
                        if ($claveClasificacion === '' || $claveClasificacion === 'SIN CLIENTE') {
                            $claveClasificacion = 'SIN_CLIENTE_' . count($filasClasificacionAgrupadas);
                        }
                        if (!isset($filasClasificacionAgrupadas[$claveClasificacion])) {
                            $filasClasificacionAgrupadas[$claveClasificacion] = array(
                                'cliente' => $clienteClasificacion,
                                'monto' => 0.0
                            );
                        }
                        $filasClasificacionAgrupadas[$claveClasificacion]['monto'] += $monto;
                    }
                    foreach ($filasClasificacionAgrupadas as $filaClasificacion) {
                        if ($yDerecha > 145) {
                            break;
                        }
                        acm_cxc_reporte_pdf_celda(
                            $pdf,
                            $derechaX,
                            $yDerecha,
                            $anchosDeuda[0],
                            3.3,
                            $filaClasificacion['cliente'],
                            'L',
                            false,
                            false,
                            5
                        );
                        acm_cxc_reporte_pdf_celda(
                            $pdf,
                            $derechaX + $anchosDeuda[0],
                            $yDerecha,
                            $anchosDeuda[1],
                            3.3,
                            acm_cxc_reporte_pdf_importe($filaClasificacion['monto']),
                            'R',
                            false,
                            false,
                            5
                        );
                        $yDerecha += 3.3;
                    }
                    $pdf->SetFillColor(255, 204, 0);
                    acm_cxc_reporte_pdf_celda(
                        $pdf,
                        $derechaX,
                        $yDerecha,
                        $anchosDeuda[0],
                        3.8,
                        'TOTAL',
                        'L',
                        true,
                        true,
                        5
                    );
                    acm_cxc_reporte_pdf_celda(
                        $pdf,
                        $derechaX + $anchosDeuda[0],
                        $yDerecha,
                        $anchosDeuda[1],
                        3.8,
                        acm_cxc_reporte_pdf_importe($totalClasificacion),
                        'R',
                        true,
                        true,
                        5
                    );
                    $yDerecha += 4.5;
                }
            }
        }

        $balance = $balances[$inicio];
        $yBalance = max($yIzquierda, $yDerecha) + 2;
        $yBalance = acm_cxc_reporte_pdf_banda($pdf, 8, $yBalance, 281, 'Balance de cuentas · saldo = saldo anterior + despachado − total cancelado');
        $anchosBalance = array(78, 51, 49, 51, 52);
        $yBalance = acm_cxc_reporte_pdf_encabezado(
            $pdf,
            8,
            $yBalance,
            $anchosBalance,
            array('Cliente', 'Saldo', 'Despachado', 'Total cancelado', 'Despacho anterior')
        );
        $totalBalance = array('saldo' => 0.0, 'despachado' => 0.0, 'cancelado' => 0.0, 'anterior' => 0.0);
        $cantidadFilasBalance = count($balance['filas']);
        $altoFilaBalance = $cantidadFilasBalance > 0
            ? min(3.8, max(2.0, (198 - $yBalance - 8.7) / $cantidadFilasBalance))
            : 3.8;
        $tamanoFilaBalance = $altoFilaBalance < 3.0 ? 3.8 : 5.2;
        foreach ($balance['filas'] as $filaBalance) {
            $valores = array(
                $filaBalance['cliente'],
                acm_cxc_reporte_pdf_importe($filaBalance['saldo']),
                acm_cxc_reporte_pdf_importe($filaBalance['despachado']),
                acm_cxc_reporte_pdf_importe($filaBalance['cancelado']),
                acm_cxc_reporte_pdf_importe($filaBalance['saldo_anterior'])
            );
            $x = 8;
            foreach ($valores as $indice => $valor) {
                acm_cxc_reporte_pdf_celda($pdf, $x, $yBalance, $anchosBalance[$indice], $altoFilaBalance, $valor, $indice === 0 ? 'L' : 'R', false, false, $tamanoFilaBalance);
                $x += $anchosBalance[$indice];
            }
            foreach (array('saldo' => 'saldo', 'despachado' => 'despachado', 'cancelado' => 'cancelado', 'anterior' => 'saldo_anterior') as $totalKey => $filaKey) {
                if (is_numeric($filaBalance[$filaKey])) {
                    $totalBalance[$totalKey] += (float) $filaBalance[$filaKey];
                }
            }
            $yBalance += $altoFilaBalance;
        }
        $pdf->SetFillColor(255, 204, 0);
        $totalesBalance = array(
            'TOTAL',
            $balance['saldo'] === null ? 'No disponible' : acm_cxc_reporte_pdf_importe($totalBalance['saldo']),
            acm_cxc_reporte_pdf_importe($totalBalance['despachado']),
            acm_cxc_reporte_pdf_importe($totalBalance['cancelado']),
            $balance['saldo_anterior'] === null ? 'No disponible' : acm_cxc_reporte_pdf_importe($totalBalance['anterior'])
        );
        $x = 8;
        foreach ($totalesBalance as $indice => $valor) {
            acm_cxc_reporte_pdf_celda($pdf, $x, $yBalance, $anchosBalance[$indice], 4.2, $valor, $indice === 0 ? 'L' : 'R', true, true, 5.3);
            $x += $anchosBalance[$indice];
        }
        $yPie = $yBalance + 3;
        $pdf->SetFillColor(255, 204, 0);
        acm_cxc_reporte_pdf_celda($pdf, 8, $yPie, 230, 4.2, 'TOTAL REAL FACTURADO', 'L', true, true, 5.4);
        acm_cxc_reporte_pdf_celda($pdf, 238, $yPie, 51, 4.2, acm_cxc_reporte_pdf_importe($totalFacturadoSemana), 'R', true, true, 5.4);
        $yPie += 4.2;
        acm_cxc_reporte_pdf_celda($pdf, 8, $yPie, 230, 4.2, 'TOTAL REAL DESPACHADO · ' . $reporte['unidad'], 'L', true, true, 5.4);
        acm_cxc_reporte_pdf_celda($pdf, 238, $yPie, 51, 4.2, acm_cxc_reporte_numero($totalCantidadSemana, 3) . ' ' . $reporte['unidad'], 'R', true, true, 5.4);
        $yPie += 4.5;
    }

    $archivo = 'informe_' . preg_replace('/[^a-z0-9]+/i', '_', $reporte['area']) . '.pdf';
    $pdf->Output('D', $archivo);
    exit;
}

function acm_cxc_reporte_generar_excel_resumen($reporte)
{
    $clientes = array_values($reporte['clientes'] ?? array());
    $totales = $reporte['totales'] ?? array();
    $libro = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $hoja = $libro->getActiveSheet();
    $hoja->setTitle('Relacion por cliente');

    $hoja->mergeCells('A1:E1');
    $hoja->setCellValue('A1', 'REPORTE ' . strtoupper(acm_cxc_reporte_producto_titulo($reporte)) . ' · RELACION POR CLIENTE');
    acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A1:E1', 'CDCDCD', true, 12);
    $hoja->getStyle('A1:E1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $hoja->mergeCells('A2:E2');
    $hoja->setCellValue('A2', 'Filtro aplicado: ' . date('d/m/Y', strtotime($reporte['desde'])) . ' al ' .
        date('d/m/Y', strtotime($reporte['hasta'])) . ' · Unidad: ' . $reporte['unidad']);
    $hoja->getStyle('A2:E2')->getFont()->setItalic(true)->setSize(8);
    $hoja->getStyle('A2:E2')->getAlignment()->setWrapText(true);

    $logo = dirname(__DIR__) . '/images/acm-logo.jpeg';
    if (is_file($logo)) {
        $dibujo = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $dibujo->setName('ACM');
        $dibujo->setDescription('Logo ACM');
        $dibujo->setPath($logo);
        $dibujo->setCoordinates('F1');
        $dibujo->setHeight(42);
        $dibujo->setWorksheet($hoja);
    }

    $hoja->fromArray(array(
        'CLIENTE',
        'CANTIDAD (' . strtoupper($reporte['unidad']) . ')',
        'FACTURADO USD',
        'ABONADO USD',
        'SALDO USD'
    ), null, 'A4');
    acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A4:E4', 'DCDCDC', true, 9);
    $hoja->getStyle('A4:E4')->getAlignment()->setWrapText(true)
        ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    $fila = 5;
    foreach ($clientes as $cliente) {
        $hoja->fromArray(array(
            $cliente['cliente'] ?? 'Sin cliente',
            (float) ($cliente['cantidad'] ?? 0.0),
            (float) ($cliente['facturado_usd'] ?? 0.0),
            (float) ($cliente['abonado_usd'] ?? 0.0),
            (float) ($cliente['saldo_usd'] ?? 0.0)
        ), null, 'A' . $fila);
        $hoja->getStyle('A' . $fila . ':E' . $fila)->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $hoja->getStyle('B' . $fila . ':E' . $fila)->getNumberFormat()->setFormatCode('#,##0.00');
        $fila++;
    }
    if (empty($clientes)) {
        $hoja->setCellValue('A' . $fila, 'Sin movimientos en el rango seleccionado.');
        $hoja->mergeCells('A' . $fila . ':E' . $fila);
        $fila++;
    }

    $hoja->fromArray(array(
        'TOTAL',
        (float) ($totales['cantidad'] ?? 0.0),
        (float) ($totales['facturado_usd'] ?? 0.0),
        (float) ($totales['abonado_usd'] ?? 0.0),
        (float) ($totales['saldo_usd'] ?? 0.0)
    ), null, 'A' . $fila);
    acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A' . $fila . ':E' . $fila, 'FFCC00', true, 9);
    $hoja->getStyle('B' . $fila . ':E' . $fila)->getNumberFormat()->setFormatCode('#,##0.00');

    $hoja->getColumnDimension('A')->setWidth(32);
    $hoja->getColumnDimension('B')->setWidth(18);
    $hoja->getColumnDimension('C')->setWidth(18);
    $hoja->getColumnDimension('D')->setWidth(18);
    $hoja->getColumnDimension('E')->setWidth(18);
    $hoja->getRowDimension(1)->setRowHeight(28);
    $hoja->getRowDimension(2)->setRowHeight(24);
    $hoja->getRowDimension(4)->setRowHeight(34);
    $hoja->freezePane('A5');
    $hoja->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
    $hoja->getPageSetup()->setFitToWidth(1)->setFitToHeight(1);
    $hoja->getPageMargins()->setTop(0.25)->setRight(0.25)->setBottom(0.25)->setLeft(0.25);
    $hoja->getSheetView()->setShowGridLines(false);
    $hoja->setPrintArea('A1:F' . $fila);
    $hoja->getPageSetup()->setHorizontalCentered(true);

    $archivo = 'informe_' . $reporte['area'] . '_' . $reporte['desde'] . '_' . $reporte['hasta'] . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $archivo . '"');
    header('Cache-Control: max-age=0');
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libro))->save('php://output');
    $libro->disconnectWorksheets();
    exit;
}

function acm_cxc_reporte_generar_excel_asfalto($reporte)
{
    $clientes = array_values($reporte['clientes_resumen'] ?? array());
    $meses = array_values($reporte['meses_reporte'] ?? array());
    $totales = $reporte['totales_reporte'] ?? array();
    $libro = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $hoja = $libro->getActiveSheet();
    $hoja->setTitle('Relacion despachos');

    $hoja->mergeCells('A1:F1');
    $hoja->setCellValue('A1', 'RELACION DE DESPACHOS POR EMPRESA · ASFALTO');
    acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A1:F1', 'CDCDCD', true, 12);
    $hoja->getStyle('A1:F1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $hoja->mergeCells('A2:F2');
    $hoja->setCellValue('A2', 'Filtro aplicado: ' . date('d/m/Y', strtotime($reporte['desde'])) . ' al ' .
        date('d/m/Y', strtotime($reporte['hasta'])) . ' · Unidad: ' . $reporte['unidad']);
    $hoja->getStyle('A2:F2')->getFont()->setItalic(true)->setSize(8);
    $hoja->getStyle('A2:F2')->getAlignment()->setWrapText(true);

    $logo = dirname(__DIR__) . '/images/acm-logo.jpeg';
    if (is_file($logo)) {
        $dibujo = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $dibujo->setName('ACM');
        $dibujo->setDescription('Logo ACM');
        $dibujo->setPath($logo);
        $dibujo->setCoordinates('G1');
        $dibujo->setHeight(42);
        $dibujo->setWorksheet($hoja);
    }

    $titulos = array('EMPRESA', 'CATEGORIA', 'P.U. ($/t)');
    foreach ($meses as $mes) {
        $titulos[] = strtoupper($mes['nombre'] . ' (t)');
    }
    $titulos[] = 'TOTAL (t)';
    $titulos[] = 'IMPORTE ($)';
    $hoja->fromArray($titulos, null, 'A4');
    acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A4:G4', 'DCDCDC', true, 9);
    $hoja->getStyle('A4:G4')->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    $fila = 5;
    foreach ($clientes as $cliente) {
        $mesesCliente = $cliente['meses'] ?? array();
        $valores = array(
            $cliente['nombre'] ?? 'Sin cliente',
            $cliente['categoria'] ?? 'Sin tarifa',
            $cliente['tarifa'] !== null ? (float) $cliente['tarifa'] : (!empty($cliente['tarifas']) ? 'Mixta' : '—')
        );
        foreach ($meses as $mes) {
            $claveMes = isset($mes['clave']) ? $mes['clave'] : '';
            $valores[] = (float) ($mesesCliente[$claveMes] ?? 0.0);
        }
        $valores[] = (float) ($cliente['volumen'] ?? 0.0);
        $montoCliente = (float) ($cliente['monto'] ?? 0.0);
        $valores[] = $montoCliente;
        $hoja->fromArray($valores, null, 'A' . $fila);
        $hoja->getStyle('A' . $fila . ':G' . $fila)->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $hoja->getStyle('A' . $fila . ':G' . $fila)->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $hoja->getStyle('C' . $fila . ':G' . $fila)->getNumberFormat()->setFormatCode('#,##0.00');
        $fila++;
    }

    $totalFila = $fila;
    $totalesValores = array('TOTAL', '', '');
    foreach ($meses as $mes) {
        $claveMes = isset($mes['clave']) ? $mes['clave'] : '';
        $volumenMes = 0.0;
        foreach ($clientes as $cliente) {
            $volumenMes += (float) (($cliente['meses'][$claveMes] ?? 0.0));
        }
        $totalesValores[] = $volumenMes;
    }
    $totalesValores[] = (float) ($totales['volumen'] ?? 0.0);
    $totalesValores[] = (float) ($totales['monto'] ?? 0.0);
    $hoja->fromArray($totalesValores, null, 'A' . $totalFila);
    acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A' . $totalFila . ':G' . $totalFila, 'FFCC00', true, 9);
    $hoja->getStyle('C' . $totalFila . ':G' . $totalFila)->getNumberFormat()->setFormatCode('#,##0.00');

    $hoja->getColumnDimension('A')->setWidth(28);
    $hoja->getColumnDimension('B')->setWidth(22);
    $hoja->getColumnDimension('C')->setWidth(13);
    $hoja->getColumnDimension('D')->setWidth(22);
    $hoja->getColumnDimension('E')->setWidth(22);
    $hoja->getColumnDimension('F')->setWidth(14);
    $hoja->getColumnDimension('G')->setWidth(18);
    $hoja->getRowDimension(1)->setRowHeight(28);
    $hoja->getRowDimension(2)->setRowHeight(24);
    $hoja->getRowDimension(4)->setRowHeight(34);
    $hoja->freezePane('A5');
    $hoja->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
    $hoja->getPageSetup()->setFitToWidth(1)->setFitToHeight(1);
    $hoja->getPageMargins()->setTop(0.25)->setRight(0.25)->setBottom(0.25)->setLeft(0.25);
    $hoja->getSheetView()->setShowGridLines(false);
    $hoja->setPrintArea('A1:G' . $totalFila);
    $hoja->getPageSetup()->setHorizontalCentered(true);

    $archivo = 'informe_asfalto_' . $reporte['desde'] . '_' . $reporte['hasta'] . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $archivo . '"');
    header('Cache-Control: max-age=0');
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libro))->save('php://output');
    $libro->disconnectWorksheets();
    exit;
}

function acm_cxc_reporte_generar_excel($reporte)
{
    $semanas = acm_cxc_reporte_semanas($reporte);
    if (empty($semanas)) {
        $inicioVacio = acm_cxc_reporte_semana_inicio(
            $reporte['desde'] ?? '',
            $reporte['desde'] ?? ''
        );
        if ($inicioVacio !== null) {
            $semanas[$inicioVacio] = array(
                'inicio' => $inicioVacio,
                'fin' => DateTimeImmutable::createFromFormat('!Y-m-d', $inicioVacio)
                    ->modify('sunday this week')
                    ->format('Y-m-d'),
                'movimientos' => array(),
                'abonos' => array(),
                'cxc' => array(),
                'incobrables' => array()
            );
        }
    }
    if (empty($semanas)) {
        throw new RuntimeException('No se pudo determinar una semana válida para el informe.');
    }
    $balances = acm_cxc_reporte_balance_semanal($reporte, $semanas);
    $libro = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $historicos = $reporte['historicos'] ?? array();
    $desde = !empty($reporte['desde']) ? date('d/m/Y', strtotime($reporte['desde'])) : 'No disponible';
    $hasta = !empty($reporte['hasta']) ? date('d/m/Y', strtotime($reporte['hasta'])) : 'Última fecha cargada';
    $logo = dirname(__DIR__) . '/images/acm-logo.jpeg';

    foreach ($semanas as $inicio => $semana) {
        $hoja = $libro->getSheetCount() === 1 && $libro->getSheet(0)->getCell('A1')->getValue() === null
            ? $libro->getActiveSheet()
            : $libro->createSheet();
        $nombreHoja = 'Semana ' . $inicio;
        $hoja->setTitle(substr($nombreHoja, 0, 31));
        $hoja->mergeCells('A1:E1');
        $hoja->setCellValue('A1', 'REPORTE ' . acm_cxc_reporte_producto_titulo($reporte) . ' · RANGO ' .
            strtoupper(acm_cxc_reporte_rango_titulo($reporte, $semana)));
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A1:E1', 'CDCDCD', true, 12);
        $hoja->mergeCells('A2:F2');
        $hoja->setCellValue('A2', 'Filtro aplicado: ' . $desde . ' al ' . $hasta .
            ' · Unidad: ' . $reporte['unidad'] .
            ' · Saldo anterior: última relación histórica importada en USD.');
        $hoja->getStyle('A2:F2')->getFont()->setItalic(true)->setSize(8);
        $hoja->getStyle('A2:F2')->getAlignment()->setWrapText(true);
        if (is_file($logo)) {
            $dibujo = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
            $dibujo->setName('ACM');
            $dibujo->setDescription('Logo ACM');
            $dibujo->setPath($logo);
            $dibujo->setCoordinates('F1');
            $dibujo->setHeight(42);
            $dibujo->setWorksheet($hoja);
        }

        $hoja->mergeCells('A4:C4');
        $hoja->setCellValue('A4', 'DESPACHOS DE LA SEMANA');
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A4:C4', 'CDCDCD', true);
        $hoja->fromArray(array('Cliente / fecha / detalle', 'Cantidad (' . $reporte['unidad'] . ')', 'Facturado USD'), null, 'A5');
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A5:C5', 'DCDCDC', true);
        $gruposDespacho = array();
        foreach ($semana['movimientos'] as $movimiento) {
            $cantidad = is_numeric($movimiento['cantidad'] ?? null) ? (float) $movimiento['cantidad'] : 0.0;
            $facturado = is_numeric($movimiento['facturado_usd'] ?? null) ? (float) $movimiento['facturado_usd'] : 0.0;
            if ($cantidad <= 0 && $facturado <= 0) {
                continue;
            }
            $cliente = trim((string) ($movimiento['cliente'] ?? '')) ?: 'Sin cliente';
            $clave = acm_cxc_reporte_clave_cliente($cliente);
            if ($clave === '' || $clave === 'SIN CLIENTE') {
                $clave = 'SIN_CLIENTE_' . count($gruposDespacho);
            }
            if (!isset($gruposDespacho[$clave])) {
                $gruposDespacho[$clave] = array('cliente' => $cliente, 'cantidad' => 0.0, 'facturado' => 0.0, 'movimientos' => array());
            }
            $gruposDespacho[$clave]['cantidad'] += $cantidad;
            $gruposDespacho[$clave]['facturado'] += $facturado;
            $gruposDespacho[$clave]['movimientos'][] = $movimiento;
        }
        $fila = 6;
        $totalCantidadSemana = 0.0;
        $totalFacturadoSemana = 0.0;
        if (empty($gruposDespacho)) {
            $hoja->setCellValue('A' . $fila, 'Sin despachos en el período filtrado.');
            $hoja->mergeCells('A' . $fila . ':C' . $fila);
            $fila++;
        } else {
            foreach ($gruposDespacho as $grupo) {
                $hoja->setCellValueExplicit('A' . $fila, $grupo['cliente'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $hoja->setCellValue('B' . $fila, $grupo['cantidad']);
                $hoja->setCellValue('C' . $fila, $grupo['facturado']);
                acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A' . $fila . ':C' . $fila, 'F1F1F1', true);
                $totalCantidadSemana += $grupo['cantidad'];
                $totalFacturadoSemana += $grupo['facturado'];
                $fila++;
                foreach ($grupo['movimientos'] as $movimiento) {
                    $fecha = !empty($movimiento['fecha']) ? date('d/m/Y', strtotime($movimiento['fecha'])) : '—';
                    $detalle = trim((string) ($movimiento['detalle'] ?? ''));
                    $hoja->setCellValueExplicit('A' . $fila, $fecha . ($detalle !== '' ? ' · ' . $detalle : ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    $hoja->setCellValue('B' . $fila, is_numeric($movimiento['cantidad'] ?? null) ? (float) $movimiento['cantidad'] : 0.0);
                    $hoja->setCellValue('C' . $fila, is_numeric($movimiento['facturado_usd'] ?? null) ? (float) $movimiento['facturado_usd'] : 0.0);
                    $fila++;
                }
            }
        }
        $hoja->setCellValue('A' . $fila, 'TOTAL REAL DESPACHADO');
        $hoja->setCellValue('B' . $fila, $totalCantidadSemana);
        $hoja->setCellValue('C' . $fila, $totalFacturadoSemana);
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A' . $fila . ':C' . $fila, 'FFCC00', true);
        $totalFilaDespachos = $fila;
        $fila++;

        $filaAbonos = $fila + 1;
        $hoja->mergeCells('A' . $filaAbonos . ':C' . $filaAbonos);
        $hoja->setCellValue('A' . $filaAbonos, 'ABONOS DE LA SEMANA');
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A' . $filaAbonos . ':C' . $filaAbonos, 'CDCDCD', true);
        $filaAbonos++;
        $hoja->fromArray(array('Cliente', 'Abonado USD', 'Bs. registrado / BCV'), null, 'A' . $filaAbonos);
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A' . $filaAbonos . ':C' . $filaAbonos, 'DCDCDC', true);
        $filaAbonos++;
        $abonosPorCliente = array();
        foreach ($semana['abonos'] as $abono) {
            $cliente = trim((string) ($abono['cliente'] ?? '')) ?: 'Sin cliente';
            $clave = acm_cxc_reporte_clave_cliente($cliente);
            if ($clave === '' || $clave === 'SIN CLIENTE') {
                $clave = 'SIN_CLIENTE_' . count($abonosPorCliente);
            }
            if (!isset($abonosPorCliente[$clave])) {
                $abonosPorCliente[$clave] = array('cliente' => $cliente, 'usd' => 0.0, 'bs' => 0.0, 'incompleto' => false);
            }
            $montoUsd = is_numeric($abono['monto_usd'] ?? null) ? (float) $abono['monto_usd'] : 0.0;
            $abonosPorCliente[$clave]['usd'] += $montoUsd;
            if (is_numeric($abono['monto_bs'] ?? null)) {
                $abonosPorCliente[$clave]['bs'] += (float) $abono['monto_bs'];
            } elseif ($montoUsd > 0) {
                $abonosPorCliente[$clave]['incompleto'] = true;
            }
        }
        $totalAbonoUsd = 0.0;
        $totalAbonoBs = 0.0;
        $abonosBsIncompletos = false;
        foreach ($abonosPorCliente as $abonoCliente) {
            $totalAbonoUsd += $abonoCliente['usd'];
            $totalAbonoBs += $abonoCliente['bs'];
            $abonosBsIncompletos = $abonosBsIncompletos || $abonoCliente['incompleto'];
            $hoja->setCellValueExplicit('A' . $filaAbonos, $abonoCliente['cliente'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $hoja->setCellValue('B' . $filaAbonos, $abonoCliente['usd']);
            if ($abonoCliente['incompleto']) {
                $hoja->setCellValueExplicit('C' . $filaAbonos, 'Parcial', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            } else {
                $hoja->setCellValue('C' . $filaAbonos, $abonoCliente['bs']);
            }
            $filaAbonos++;
        }
        if (empty($abonosPorCliente)) {
            $hoja->setCellValue('A' . $filaAbonos, 'Sin abonos en el período filtrado.');
            $hoja->mergeCells('A' . $filaAbonos . ':C' . $filaAbonos);
            $filaAbonos++;
        }
        $hoja->setCellValue('A' . $filaAbonos, 'TOTAL');
        $hoja->setCellValue('B' . $filaAbonos, $totalAbonoUsd);
        if ($abonosBsIncompletos) {
            $hoja->setCellValueExplicit('C' . $filaAbonos, 'Incompleto', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        } else {
            $hoja->setCellValue('C' . $filaAbonos, $totalAbonoBs);
        }
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A' . $filaAbonos . ':C' . $filaAbonos, 'FFCC00', true);

        $hoja->mergeCells('E4:F4');
        $hoja->setCellValue('E4', 'DEUDAS DE LA SEMANA ' . date('d/m/Y', strtotime($semana['inicio'])));
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'E4:F4', 'CDCDCD', true);
        $hoja->fromArray(array('Cliente', 'Deuda USD'), null, 'E5');
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'E5:F5', 'DCDCDC', true);
        $filaDerecha = 6;
        $deudaSemanal = 0.0;
        foreach ($semana['cxc'] as $saldo) {
            $hoja->setCellValueExplicit('E' . $filaDerecha, (string) $saldo['cliente'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $hoja->setCellValue('F' . $filaDerecha, (float) ($saldo['saldo_usd'] ?? 0));
            $deudaSemanal += (float) ($saldo['saldo_usd'] ?? 0);
            $filaDerecha++;
        }
        if (empty($semana['cxc'])) {
            $hoja->setCellValue('E' . $filaDerecha, 'Sin cuentas por cobrar esta semana.');
            $hoja->mergeCells('E' . $filaDerecha . ':F' . $filaDerecha);
            $filaDerecha++;
        }
        $hoja->setCellValue('E' . $filaDerecha, 'TOTAL');
        $hoja->setCellValue('F' . $filaDerecha, $deudaSemanal);
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'E' . $filaDerecha . ':F' . $filaDerecha, 'FFCC00', true);
        $filaDerecha++;

        if (empty($historicos)) {
            $hoja->mergeCells('E' . $filaDerecha . ':F' . $filaDerecha);
            $hoja->setCellValue('E' . $filaDerecha, 'Sin deudas históricas importadas.');
            $filaDerecha++;
        } else {
            foreach ($historicos as $historico) {
                $meta = $historico['importacion'] ?? array();
                $moneda = strtoupper(trim((string) ($meta['moneda'] ?? '')));
                $hoja->mergeCells('E' . $filaDerecha . ':F' . $filaDerecha);
                $hoja->setCellValue('E' . $filaDerecha, 'DEUDAS ' . strtoupper((string) ($meta['semestre'] ?? 'HISTÓRICAS')));
                acm_cxc_reporte_excel_plantilla_estilo($hoja, 'E' . $filaDerecha . ':F' . $filaDerecha, 'CDCDCD', true);
                $filaDerecha++;
                $hoja->fromArray(array('Cliente', 'Deuda ' . $moneda), null, 'E' . $filaDerecha);
                acm_cxc_reporte_excel_plantilla_estilo($hoja, 'E' . $filaDerecha . ':F' . $filaDerecha, 'DCDCDC', true);
                $filaDerecha++;
                foreach ($historico['clientes'] ?? array() as $clienteHistorico) {
                    $hoja->setCellValueExplicit('E' . $filaDerecha, (string) $clienteHistorico['cliente'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    $hoja->setCellValue('F' . $filaDerecha, (float) $clienteHistorico['saldo']);
                    $filaDerecha++;
                }
                $hoja->setCellValue('E' . $filaDerecha, 'TOTAL');
                $hoja->setCellValue('F' . $filaDerecha, (float) $historico['total_saldo']);
                acm_cxc_reporte_excel_plantilla_estilo($hoja, 'E' . $filaDerecha . ':F' . $filaDerecha, 'FFCC00', true);
                $filaDerecha += 2;
            }
        }

        $balance = $balances[$inicio];
        $filaBalance = max($filaAbonos + 2, $filaDerecha + 1);
        $hoja->mergeCells('A' . $filaBalance . ':E' . $filaBalance);
        $hoja->setCellValue('A' . $filaBalance, 'BALANCE DE CUENTAS · SALDO = SALDO ANTERIOR + DESPACHADO − TOTAL CANCELADO');
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A' . $filaBalance . ':E' . $filaBalance, 'CDCDCD', true);
        $filaBalance++;
        $hoja->fromArray(array('Cliente', 'Saldo', 'Despachado', 'Total cancelado', 'Despacho anterior'), null, 'A' . $filaBalance);
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A' . $filaBalance . ':E' . $filaBalance, 'DCDCDC', true);
        $filaBalance++;
        $totalBalance = array('saldo' => 0.0, 'despachado' => 0.0, 'cancelado' => 0.0, 'anterior' => 0.0);
        foreach ($balance['filas'] as $filaCuenta) {
            $hoja->setCellValueExplicit('A' . $filaBalance, (string) $filaCuenta['cliente'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            foreach (array('B' => 'saldo', 'C' => 'despachado', 'D' => 'cancelado', 'E' => 'saldo_anterior') as $columna => $campo) {
                if ($filaCuenta[$campo] === null) {
                    $hoja->setCellValueExplicit($columna . $filaBalance, 'No disponible', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                } else {
                    $hoja->setCellValue($columna . $filaBalance, (float) $filaCuenta[$campo]);
                    $totalKey = $campo === 'saldo_anterior' ? 'anterior' : $campo;
                    $totalBalance[$totalKey] += (float) $filaCuenta[$campo];
                }
            }
            $filaBalance++;
        }
        $hoja->setCellValue('A' . $filaBalance, 'TOTAL');
        foreach (array('B' => 'saldo', 'C' => 'despachado', 'D' => 'cancelado', 'E' => 'anterior') as $columna => $campo) {
            if (($campo === 'saldo' && $balance['saldo'] === null) ||
                ($campo === 'anterior' && $balance['saldo_anterior'] === null)) {
                $hoja->setCellValueExplicit($columna . $filaBalance, 'No disponible', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            } else {
                $hoja->setCellValue($columna . $filaBalance, $totalBalance[$campo]);
            }
        }
        acm_cxc_reporte_excel_plantilla_estilo($hoja, 'A' . $filaBalance . ':E' . $filaBalance, 'FFCC00', true);
        $filaBalance++;
        $hoja->mergeCells('A' . $filaBalance . ':F' . $filaBalance);
        $hoja->setCellValue('A' . $filaBalance, $balance['apertura_disponible']
            ? 'Saldo anterior tomado de la última relación histórica importada en USD; el saldo final incorpora despachos y abonos de cada semana.'
            : 'No hay saldo inicial histórico en USD disponible; el saldo acumulado no se puede calcular.');
        $hoja->getStyle('A' . $filaBalance)->getFont()->setItalic(true)->setSize(8);
        $hoja->getStyle('B6:C' . max($totalFilaDespachos, $filaBalance))->getNumberFormat()->setFormatCode('#,##0.00');
        $hoja->getStyle('B6:B' . max($totalFilaDespachos, $filaBalance))->getNumberFormat()->setFormatCode('#,##0.000');
        $hoja->getStyle('C6:C' . max($totalFilaDespachos, $filaBalance))->getNumberFormat()->setFormatCode('#,##0.00');
        $hoja->getStyle('B' . ($filaAbonos - count($abonosPorCliente)) . ':C' . $filaAbonos)->getNumberFormat()->setFormatCode('#,##0.00');
        $hoja->getStyle('F6:F' . max($filaDerecha, $filaBalance))->getNumberFormat()->setFormatCode('#,##0.00');
        $hoja->getStyle('B' . ($filaBalance - count($balance['filas']) - 1) . ':E' . $filaBalance)->getNumberFormat()->setFormatCode('#,##0.00');
        $hoja->getColumnDimension('A')->setWidth(36);
        $hoja->getColumnDimension('B')->setWidth(17);
        $hoja->getColumnDimension('C')->setWidth(19);
        $hoja->getColumnDimension('D')->setWidth(3);
        $hoja->getColumnDimension('E')->setWidth(34);
        $hoja->getColumnDimension('F')->setWidth(18);
        $hoja->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $hoja->getPageSetup()->setFitToWidth(1);
        $hoja->getPageSetup()->setFitToHeight(0);
        $hoja->getPageSetup()->setFitToPage(true);
        $hoja->getPageSetup()->setPrintArea('A1:F' . $filaBalance);
        $hoja->getPageMargins()->setTop(0.25)->setBottom(0.25)->setLeft(0.25)->setRight(0.25);
        $hoja->freezePane('A5');
    }

    $abonosHoja = $libro->createSheet();
    $abonosHoja->setTitle('Detalle de abonos');
    $encabezadosAbonos = array('Fecha', 'Cliente', 'Referencia', 'Abono USD', 'Tasa BCV Bs./USD', 'Abono/equiv. Bs.', 'Origen de Bs.');
    foreach ($encabezadosAbonos as $indice => $encabezado) {
        $columna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($indice + 1);
        $abonosHoja->setCellValue($columna . '1', $encabezado);
    }
    $fila = 2;
    foreach ($reporte['abonos'] as $abono) {
        $abonosHoja->setCellValue('A' . $fila, (string) ($abono['fecha'] ?? ''));
        $abonosHoja->setCellValueExplicit('B' . $fila, (string) ($abono['cliente'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $abonosHoja->setCellValueExplicit('C' . $fila, (string) ($abono['referencia'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        if (($abono['monto_usd'] ?? null) !== null) {
            $abonosHoja->setCellValue('D' . $fila, (float) $abono['monto_usd']);
        }
        if (($abono['tasa_bcv'] ?? null) !== null) {
            $abonosHoja->setCellValue('E' . $fila, (float) $abono['tasa_bcv']);
        }
        if (($abono['monto_bs'] ?? null) !== null) {
            $abonosHoja->setCellValue('F' . $fila, (float) $abono['monto_bs']);
        }
        $abonosHoja->setCellValueExplicit('G' . $fila, (string) ($abono['metodo_bs'] ?? 'No disponible'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $fila++;
    }
    acm_cxc_reporte_excel_encabezado($abonosHoja, 'A1:G1');
    foreach (range('A', 'G') as $columna) {
        $abonosHoja->getColumnDimension($columna)->setAutoSize(true);
    }
    $abonosHoja->freezePane('A2');

    $historicoHoja = $libro->createSheet();
    $historicoHoja->setTitle('Deudas históricas');
    $filaHistorica = 1;
    foreach ($historicos as $historico) {
        $meta = $historico['importacion'] ?? array();
        $moneda = strtoupper(trim((string) ($meta['moneda'] ?? '')));
        $historicoHoja->mergeCells('A' . $filaHistorica . ':B' . $filaHistorica);
        $historicoHoja->setCellValue('A' . $filaHistorica, 'DEUDAS ' . strtoupper((string) ($meta['semestre'] ?? 'HISTÓRICAS')));
        acm_cxc_reporte_excel_plantilla_estilo($historicoHoja, 'A' . $filaHistorica . ':B' . $filaHistorica, 'CDCDCD', true);
        $filaHistorica++;
        $historicoHoja->fromArray(array('Cliente', 'Deuda ' . $moneda), null, 'A' . $filaHistorica);
        acm_cxc_reporte_excel_plantilla_estilo($historicoHoja, 'A' . $filaHistorica . ':B' . $filaHistorica, 'DCDCDC', true);
        $filaHistorica++;
        foreach ($historico['clientes'] ?? array() as $clienteHistorico) {
            $historicoHoja->setCellValueExplicit('A' . $filaHistorica, (string) $clienteHistorico['cliente'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $historicoHoja->setCellValue('B' . $filaHistorica, (float) $clienteHistorico['saldo']);
            $filaHistorica++;
        }
        $historicoHoja->setCellValue('A' . $filaHistorica, 'TOTAL');
        $historicoHoja->setCellValue('B' . $filaHistorica, (float) $historico['total_saldo']);
        acm_cxc_reporte_excel_plantilla_estilo($historicoHoja, 'A' . $filaHistorica . ':B' . $filaHistorica, 'FFCC00', true);
        $filaHistorica += 2;
    }
    if (empty($historicos)) {
        $historicoHoja->setCellValue('A1', 'No hay deudas históricas importadas para este producto.');
    }
    $historicoHoja->getColumnDimension('A')->setAutoSize(true);
    $historicoHoja->getColumnDimension('B')->setAutoSize(true);
    $historicoHoja->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
    $historicoHoja->getPageSetup()->setFitToWidth(1);
    $historicoHoja->getPageSetup()->setFitToHeight(0);
    $historicoHoja->getPageSetup()->setFitToPage(true);

    if (!empty($reporte['incobrables'])) {
        $incobrablesHoja = $libro->createSheet();
        $incobrablesHoja->setTitle('Incobrables');
        $headers = array('Fecha', 'Cliente', 'Detalle', 'Cantidad', 'Facturado USD');
        foreach ($headers as $indice => $encabezado) {
            $columna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($indice + 1);
            $incobrablesHoja->setCellValue($columna . '1', $encabezado);
        }
        foreach ($reporte['incobrables'] as $indice => $incobrable) {
            $filaIncobrable = $indice + 2;
            $incobrablesHoja->setCellValue('A' . $filaIncobrable, (string) $incobrable['fecha']);
            $incobrablesHoja->setCellValueExplicit('B' . $filaIncobrable, (string) $incobrable['cliente'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $incobrablesHoja->setCellValueExplicit('C' . $filaIncobrable, (string) $incobrable['detalle'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $incobrablesHoja->setCellValue('D' . $filaIncobrable, (float) $incobrable['cantidad']);
            $incobrablesHoja->setCellValue('E' . $filaIncobrable, (float) $incobrable['facturado_usd']);
        }
        acm_cxc_reporte_excel_encabezado($incobrablesHoja, 'A1:E1');
        foreach (range('A', 'E') as $columna) {
            $incobrablesHoja->getColumnDimension($columna)->setAutoSize(true);
        }
    }

    $libro->setActiveSheetIndex(0);
    $archivo = 'informe_' . preg_replace('/[^a-z0-9]+/i', '_', $reporte['area']) . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $archivo . '"');
    header('Cache-Control: max-age=0');
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libro))->save('php://output');
    $libro->disconnectWorksheets();
    exit;
}

function acm_cxc_reporte_excel_plantilla_estilo($hoja, $rango, $color = 'DCDCDC', $negrita = false, $tamano = 9)
{
    $estilo = $hoja->getStyle($rango);
    $estilo->getFont()->setBold($negrita)->setSize($tamano);
    $estilo->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setRGB($color);
    $estilo->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
    $estilo->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
}

function acm_cxc_reporte_excel_encabezado($hoja, $rango)
{
    $hoja->getStyle($rango)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
    $hoja->getStyle($rango)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setRGB('36566F');
    $hoja->getStyle($rango)->getAlignment()->setWrapText(true);
}
