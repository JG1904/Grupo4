<?php

require_once __DIR__ . '/conexion.php';

function acm_cxc_cliente_excluido($area, $semestre, $cliente)
{
    $area = strtolower(trim((string) $area));
    $semestre = trim((string) $semestre);
    $clienteNormalizado = strtoupper(trim((string) $cliente));
    $clienteNormalizado = preg_replace('/[^A-Z0-9]+/', ' ', $clienteNormalizado);
    $clienteNormalizado = trim(preg_replace('/\s+/', ' ', $clienteNormalizado));

    return $area === 'concreto' &&
        $semestre === '2026-II' &&
        strpos($clienteNormalizado, 'CARLOS SOTTILLE') !== false;
}

function acm_cxc_dashboard_resumen($area, $semestre, $conexion = null)
{
    if (!in_array($area, array('agregados', 'concreto', 'asfalto'), true)
        || !is_string($semestre) || trim($semestre) === '') {
        throw new InvalidArgumentException('El área o semestre de cuentas por cobrar no es válido.');
    }

    if ($conexion === null) {
        $conexion = (new cone())->connect();
    }

    $resultado = pg_query_params(
        $conexion,
        "SELECT
            importacion.moneda,
            importacion.archivo_origen,
            importacion.fecha_carga,
            COUNT(cuenta.id) AS cantidad_clientes,
            COALESCE(SUM(cuenta.saldo), 0) AS saldo
         FROM (
            SELECT id, moneda, archivo_origen, fecha_carga
            FROM acm_cxc_importacion
            WHERE semestre = $1 AND area = $2
            ORDER BY fecha_carga DESC, id DESC
            LIMIT 1
         ) AS importacion
         LEFT JOIN acm_cuenta_por_cobrar AS cuenta
           ON cuenta.importacion_id = importacion.id
           AND NOT (
               $1 = '2026-II'
               AND $2 = 'concreto'
               AND UPPER(COALESCE(cuenta.cliente, '')) LIKE '%CARLOS SOTTILLE%'
           )
         GROUP BY importacion.id, importacion.moneda, importacion.archivo_origen, importacion.fecha_carga",
        array(trim($semestre), $area)
    );
    if ($resultado === false) {
        throw new RuntimeException('No se pudieron consultar las cuentas por cobrar: ' . pg_last_error($conexion));
    }

    $resumen = pg_fetch_assoc($resultado);
    if ($resumen === false) {
        return null;
    }

    $resumen['saldo'] = (float) $resumen['saldo'];
    $resumen['cantidad_clientes'] = (int) $resumen['cantidad_clientes'];
    return $resumen;
}

function acm_cxc_dashboard_formatear_saldo($saldo, $moneda)
{
    $moneda = strtoupper(trim((string) $moneda));
    $prefijo = $moneda === 'USD' ? 'US$ ' : ($moneda !== '' ? $moneda . ' ' : '');

    return $prefijo . number_format((float) $saldo, 2, ',', '.');
}

function acm_cxc_semanal_resumir_por_cliente($movimientos)
{
    $semanas = array();
    $grupos = array();
    $fechasInvalidas = 0;

    foreach ($movimientos as $indice => $movimiento) {
        $fecha = isset($movimiento['fecha']) ? (string) $movimiento['fecha'] : '';
        $fechaObjeto = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if (!$fechaObjeto || $fechaObjeto->format('Y-m-d') !== $fecha) {
            $fechasInvalidas++;
            continue;
        }

        $inicio = $fechaObjeto->modify('monday this week')->format('Y-m-d');
        $fin = DateTimeImmutable::createFromFormat('!Y-m-d', $inicio)->modify('+6 days')->format('Y-m-d');
        if (!isset($semanas[$inicio])) {
            $semanas[$inicio] = array(
                'inicio' => $inicio,
                'fin' => $fin,
                'conciliacion' => array(),
                'total_despachado_usd' => 0.0,
                'total_abonos_usd' => 0.0,
                'total_abonos_bs' => 0.0,
                'abonos_bs_incompletos' => false,
                'total_saldo_pendiente_usd' => 0.0
            );
        }

        $cliente = trim((string) ($movimiento['cliente'] ?? '')) ?: 'Sin cliente';
        $clienteClave = trim((string) ($movimiento['cliente_clave'] ?? ''));
        $grupoCliente = $clienteClave !== '' ? $clienteClave : 'SIN_CLIENTE_' . $indice;
        $clave = $inicio . '|' . $grupoCliente;
        if (!isset($grupos[$clave])) {
            $grupos[$clave] = array(
                'inicio' => $inicio,
                'cliente' => $cliente,
                'despachado_usd' => 0.0,
                'abonos_usd' => 0.0,
                'abonos_bs' => 0.0,
                'abonos_bs_incompletos' => false,
                'despachos' => array(),
                'abonos' => array()
            );
        }

        $montoUsd = is_numeric($movimiento['monto_usd'] ?? null)
            ? max(0.0, (float) $movimiento['monto_usd'])
            : 0.0;
        $detalleMovimiento = array(
            'fecha' => $fecha,
            'boleta' => trim((string) ($movimiento['boleta'] ?? '')),
            'detalle' => trim((string) ($movimiento['detalle'] ?? '')),
            'referencia' => trim((string) ($movimiento['referencia'] ?? '')),
            'monto_usd' => $montoUsd,
            'monto_bs' => is_numeric($movimiento['monto_bs'] ?? null)
                ? max(0.0, (float) $movimiento['monto_bs'])
                : null,
            'monto_bs_tipo' => (string) ($movimiento['monto_bs_tipo'] ?? ''),
            'tasa_bcv' => is_numeric($movimiento['tasa_bcv'] ?? null)
                ? (float) $movimiento['tasa_bcv']
                : null
        );
        if (($movimiento['tipo'] ?? '') === 'despacho') {
            $grupos[$clave]['despachado_usd'] += $montoUsd;
            $grupos[$clave]['despachos'][] = $detalleMovimiento;
        } elseif (($movimiento['tipo'] ?? '') === 'abono') {
            $grupos[$clave]['abonos_usd'] += $montoUsd;
            $grupos[$clave]['abonos'][] = $detalleMovimiento;
            if ($detalleMovimiento['monto_bs'] !== null) {
                $grupos[$clave]['abonos_bs'] += $detalleMovimiento['monto_bs'];
                $semanas[$inicio]['total_abonos_bs'] += $detalleMovimiento['monto_bs'];
            } elseif ($montoUsd > 0) {
                $grupos[$clave]['abonos_bs_incompletos'] = true;
                $semanas[$inicio]['abonos_bs_incompletos'] = true;
            }
        }
    }

    foreach ($grupos as $grupo) {
        $saldo = max(0.0, $grupo['despachado_usd'] - $grupo['abonos_usd']);
        $inicio = $grupo['inicio'];
        $semanas[$inicio]['conciliacion'][] = array(
            'cliente' => $grupo['cliente'],
            'despachado_usd' => $grupo['despachado_usd'],
            'abonos_usd' => $grupo['abonos_usd'],
            'abonos_bs' => $grupo['abonos_bs_incompletos'] ? null : $grupo['abonos_bs'],
            'saldo_usd' => $saldo,
            'despachos' => $grupo['despachos'],
            'abonos' => $grupo['abonos']
        );
        $semanas[$inicio]['total_despachado_usd'] += $grupo['despachado_usd'];
        $semanas[$inicio]['total_abonos_usd'] += $grupo['abonos_usd'];
        $semanas[$inicio]['total_saldo_pendiente_usd'] += $saldo;
    }

    ksort($semanas);
    foreach ($semanas as &$semana) {
        if ($semana['abonos_bs_incompletos']) {
            $semana['total_abonos_bs'] = null;
        }
        usort($semana['conciliacion'], function ($left, $right) {
            return strcasecmp((string) $left['cliente'], (string) $right['cliente']);
        });
    }
    unset($semana);

    return array('semanas' => $semanas, 'fechas_invalidas' => $fechasInvalidas);
}

function acm_cxc_semanal_agrupar($movimientos)
{
    $semanas = array();
    $fechasInvalidas = 0;

    foreach ($movimientos as $movimiento) {
        $fecha = isset($movimiento['fecha']) ? (string) $movimiento['fecha'] : '';
        $fechaObjeto = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if (!$fechaObjeto || $fechaObjeto->format('Y-m-d') !== $fecha) {
            $fechasInvalidas++;
            continue;
        }

        $inicio = $fechaObjeto->modify('monday this week')->format('Y-m-d');
        $fin = DateTimeImmutable::createFromFormat('!Y-m-d', $inicio)->modify('+6 days')->format('Y-m-d');
        if (!isset($semanas[$inicio])) {
            $semanas[$inicio] = array(
                'inicio' => $inicio,
                'fin' => $fin,
                'despachos' => array(),
                'abonos' => array(),
                'total_despachado_usd' => 0.0,
                'total_saldo_pendiente_usd' => 0.0,
                'despachos_con_saldo' => 0,
                'total_abono_aplicado_usd' => 0.0,
                'total_abonos_usd' => 0.0,
                'total_abonos_bs' => 0.0
            );
        }

        if (($movimiento['tipo'] ?? '') === 'aplicado') {
            $semanas[$inicio]['total_abono_aplicado_usd'] += (float) ($movimiento['monto_usd'] ?? 0);
            continue;
        }

        if (($movimiento['tipo'] ?? '') === 'abono') {
            $semanas[$inicio]['abonos'][] = $movimiento;
            $semanas[$inicio]['total_abonos_usd'] += (float) ($movimiento['monto_usd'] ?? 0);
            $semanas[$inicio]['total_abonos_bs'] += (float) ($movimiento['monto_bs'] ?? 0);
            continue;
        }

        $semanas[$inicio]['despachos'][] = $movimiento;
        if ($movimiento['monto_usd'] !== null) {
            $semanas[$inicio]['total_despachado_usd'] += (float) $movimiento['monto_usd'];
        }
        if (array_key_exists('saldo_usd', $movimiento) && $movimiento['saldo_usd'] !== null) {
            $semanas[$inicio]['total_saldo_pendiente_usd'] += (float) $movimiento['saldo_usd'];
            $semanas[$inicio]['despachos_con_saldo']++;
        }
        $semanas[$inicio]['total_abono_aplicado_usd'] += (float) ($movimiento['abono_aplicado_usd'] ?? 0);
    }

    ksort($semanas);
    foreach ($semanas as &$semana) {
        foreach (array('despachos', 'abonos') as $tipo) {
            usort($semana[$tipo], function ($left, $right) {
                $ordenFecha = strcmp((string) $left['fecha'], (string) $right['fecha']);
                return $ordenFecha !== 0 ? $ordenFecha : strcasecmp((string) $left['cliente'], (string) $right['cliente']);
            });
        }
    }
    unset($semana);

    return array('semanas' => $semanas, 'fechas_invalidas' => $fechasInvalidas);
}
