<?php

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/agregados_importador.php';
require_once __DIR__ . '/concreto_importador.php';
require_once __DIR__ . '/tasa_historica.php';
require_once __DIR__ . '/saldos_semestre_i_2027.php';

function ingresos_i_2027_normalizar($valor)
{
    $texto = trim((string) $valor);
    if (function_exists('iconv')) {
        $convertido = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        if ($convertido !== false) {
            $texto = $convertido;
        }
    }

    return strtoupper(preg_replace('/\s+/', ' ', $texto));
}

function ingresos_i_2027_fecha_valida($fecha)
{
    if (!is_string($fecha) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return false;
    }
    $objeto = DateTime::createFromFormat('!Y-m-d', $fecha);

    return $objeto instanceof DateTime && $objeto->format('Y-m-d') === $fecha;
}

function ingresos_i_2027_esta_en_rango($fecha, $desde, $hasta)
{
    return ingresos_i_2027_fecha_valida($fecha) && $fecha >= $desde && $fecha <= $hasta;
}

function ingresos_i_2027_tipos_permitidos()
{
    return array(
        'Asfalto',
        'Agregados',
        'Concreto',
        'Ingreso intercuentas',
        'Liberación de fondos',
        'Movimientos Revertidos',
        'Reintegro',
        'Devolución',
        'Otros ingresos',
    );
}

function ingresos_i_2027_id_movimiento($origen, $fila)
{
    foreach (array('id_movimiento', 'movimiento_id', 'id') as $campo) {
        if (isset($fila[$campo]) && is_scalar($fila[$campo]) && trim((string) $fila[$campo]) !== '') {
            $identificador = trim((string) $fila[$campo]);
            if (!is_numeric($identificador) || (float) $identificador > 0) {
                return hash('sha256', $origen . '|id|' . $identificador);
            }
        }
    }

    $valores = array(
        $origen,
        (string) ($fila['fecha'] ?? ''),
        (string) ($fila['referencia'] ?? ''),
        (string) ($fila['descripcion'] ?? ''),
        number_format((float) ($fila['monto_bs'] ?? 0), 2, '.', ''),
        number_format((float) ($fila['monto_usd'] ?? 0), 2, '.', ''),
        (string) ($fila['cliente'] ?? ''),
        (string) ($fila['banco'] ?? ''),
        (string) ($fila['material'] ?? ''),
    );

    return hash('sha256', implode('|', $valores));
}

function ingresos_i_2027_monto_aplicado($fila, $moneda = 'usd')
{
    $campo = $moneda === 'bs' ? 'monto_bs' : 'monto_usd';
    $campoAplicado = $campo . '_aplicado';
    if (isset($fila[$campoAplicado]) && is_numeric($fila[$campoAplicado])) {
        return (float) $fila[$campoAplicado];
    }
    if ($moneda === 'bs' && isset($fila['monto_bs'], $fila['monto_usd_aplicado'], $fila['monto_usd'])
        && is_numeric($fila['monto_usd_aplicado']) && is_numeric($fila['monto_usd'])
        && is_numeric($fila['monto_bs'])
        && (float) $fila['monto_usd'] > 0) {
        return (float) ($fila['monto_bs'] ?? 0)
            * (float) $fila['monto_usd_aplicado'] / (float) $fila['monto_usd'];
    }

    if (!array_key_exists($campo, $fila) || $fila[$campo] === null || $fila[$campo] === '') {
        return null;
    }

    return (float) ($fila[$campo] ?? 0);
}

function ingresos_i_2027_distinguir_ids_duplicados(&$filas)
{
    $ocurrencias = array();
    foreach ($filas as &$fila) {
        $idBase = $fila['id'];
        $ocurrencia = isset($ocurrencias[$idBase]) ? $ocurrencias[$idBase] + 1 : 0;
        $ocurrencias[$idBase] = $ocurrencia;
        if ($ocurrencia > 0) {
            $fila['id'] = hash('sha256', $idBase . '|duplicado|' . $ocurrencia);
        }
    }
    unset($fila);
}

function ingresos_i_2027_ruta_ajustes()
{
    return __DIR__ . '/../storage/private/ingresos_semestre_i_2027_ajustes.json';
}

function ingresos_i_2027_leer_ajustes()
{
    $ruta = ingresos_i_2027_ruta_ajustes();
    if (!is_file($ruta)) {
        return array('bancos' => array(), 'recibos' => array(), 'historial' => array());
    }
    $contenido = file_get_contents($ruta);
    if ($contenido === false) {
        throw new RuntimeException('No se pudo leer el archivo de ajustes de ingresos.');
    }
    $datos = json_decode($contenido, true);
    if (!is_array($datos) || !isset($datos['bancos'], $datos['recibos'], $datos['historial'])
        || !is_array($datos['bancos']) || !is_array($datos['recibos']) || !is_array($datos['historial'])) {
        throw new RuntimeException('El archivo de ajustes de ingresos tiene un formato inválido.');
    }

    return $datos;
}

function ingresos_i_2027_guardar_ajuste($grupo, $id, $ajuste, $usuario)
{
    if (!in_array($grupo, array('bancos', 'recibos'), true)
        || !is_string($id) || !preg_match('/^[a-f0-9]{64}$/', $id)
        || !is_array($ajuste)) {
        throw new InvalidArgumentException('El ajuste de ingresos recibido no es válido.');
    }
    $ruta = ingresos_i_2027_ruta_ajustes();
    $directorio = dirname($ruta);
    if (!is_dir($directorio) || !is_writable($directorio)) {
        throw new RuntimeException('La carpeta privada no existe o no permite guardar los ajustes de ingresos.');
    }
    $archivoBloqueo = fopen($ruta . '.lock', 'c');
    if ($archivoBloqueo === false) {
        throw new RuntimeException('No se pudo bloquear el archivo de ajustes de ingresos.');
    }

    $respaldo = null;
    $temporal = null;
    try {
        if (!flock($archivoBloqueo, LOCK_EX)) {
            throw new RuntimeException('No se pudo bloquear el archivo de ajustes de ingresos.');
        }
        $datos = ingresos_i_2027_leer_ajustes();
        $ajuste['actualizado_en'] = date('c');
        $ajuste['actualizado_por'] = trim((string) $usuario);
        $datos[$grupo][$id] = $ajuste;
        $datos['historial'][] = array(
            'grupo' => $grupo,
            'id' => $id,
            'ajuste' => $ajuste,
        );
        $contenido = json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($contenido === false) {
            throw new RuntimeException('No se pudieron preparar los ajustes de ingresos para guardarlos.');
        }

        $temporal = $ruta . '.tmp-' . bin2hex(random_bytes(8));
        if (file_put_contents($temporal, $contenido, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo guardar el archivo temporal de ajustes.');
        }
        if (is_file($ruta)) {
            $respaldo = $ruta . '.backup-' . bin2hex(random_bytes(8));
            if (!rename($ruta, $respaldo)) {
                throw new RuntimeException('No se pudo resguardar el archivo actual de ajustes.');
            }
        }
        if (!rename($temporal, $ruta)) {
            if ($respaldo !== null && is_file($respaldo) && !rename($respaldo, $ruta)) {
                throw new RuntimeException('No se pudo instalar ni restaurar el archivo de ajustes; el respaldo permanece en storage privado.');
            }
            throw new RuntimeException('No se pudo instalar el archivo nuevo de ajustes.');
        }
        $temporal = null;
        if ($respaldo !== null && is_file($respaldo) && !unlink($respaldo)) {
            error_log('No se pudo eliminar el respaldo del archivo de ajustes de ingresos: ' . $respaldo);
        }
    } finally {
        if ($temporal !== null && is_file($temporal)) {
            unlink($temporal);
        }
        flock($archivoBloqueo, LOCK_UN);
        fclose($archivoBloqueo);
    }
}

function ingresos_i_2027_cargar_recibos_modulo($conexion, $desde, $hasta, &$perfilesClientes = null)
{
    $recibos = array();
    if (!is_array($perfilesClientes)) {
        $perfilesClientes = array();
    }
    $importadorAgregados = new agregados_importador($conexion);
    $importacionesAgregados = $importadorAgregados->obtenerImportaciones();
    $importacionAgregados = null;
    foreach ($importacionesAgregados as $importacion) {
        if (!empty($importacion['archivo_movimientos']) && (int) $importacion['cantidad_registros'] > 0) {
            $importacionAgregados = $importacion;
            break;
        }
    }
    if ($importacionAgregados !== null) {
        $datos = $importadorAgregados->obtenerDatosImportacion($importacionAgregados['id']);
        foreach ($datos['movimientos'] as $fila) {
            $fecha = isset($fila['fecha']) ? (string) $fila['fecha'] : '';
            $cliente = trim((string) ($fila['cliente'] ?? ''));
            $texto = ingresos_i_2027_normalizar(implode(' ', array(
                (string) ($fila['concepto'] ?? ''),
                (string) ($fila['observacion'] ?? ''),
                (string) ($fila['obra'] ?? '')
            )));
            if (agregados_importador::esMovimientoCruce($fila)
                || strpos(ingresos_i_2027_normalizar($cliente), 'GUAMASIRE SAQUE MATE GRUESO') !== false
                || strpos($texto, 'DIFERENCIAL CAMBIARIO') !== false
                || ingresos_i_2027_normalizar($fila['concepto'] ?? '') === 'DESCUENTO') {
                continue;
            }

            if ($cliente !== '') {
                $perfilesClientes[] = array(
                    'tipo' => 'Agregados',
                    'cliente' => $cliente,
                    'material' => trim((string) ($fila['material'] ?? '')),
                );
            }
            if (!ingresos_i_2027_esta_en_rango($fecha, $desde, $hasta)) {
                continue;
            }
            $montoUsd = is_numeric($fila['monto_abono'] ?? null) ? (float) $fila['monto_abono'] : 0.0;
            $montoBs = is_numeric($fila['monto_bs'] ?? null) ? (float) $fila['monto_bs'] : 0.0;
            if ($montoUsd <= 0 && $montoBs <= 0) {
                continue;
            }
            $tasa = is_numeric($fila['tasa'] ?? null) && (float) $fila['tasa'] > 0
                ? (float) $fila['tasa']
                : ($montoBs > 0 && $montoUsd > 0 ? $montoBs / $montoUsd : null);
            $recibos[] = array(
                'id' => ingresos_i_2027_id_movimiento('Agregados', array(
                    'id' => $fila['id'] ?? ($fila['id_movimiento'] ?? ''),
                    'fecha' => $fecha,
                    'referencia' => trim((string) (($fila['referencia'] ?? '') ?: ($fila['boleta'] ?? ''))),
                    'descripcion' => $texto,
                    'monto_bs' => $montoBs,
                    'monto_usd' => $montoUsd,
                    'cliente' => $cliente,
                    'banco' => trim((string) ($fila['banco'] ?? '')),
                    'material' => trim((string) ($fila['material'] ?? '')),
                )),
                'origen_sistema' => 'recibo',
                'fecha' => $fecha,
                'referencia' => trim((string) (($fila['referencia'] ?? '') ?: ($fila['boleta'] ?? ''))),
                'descripcion' => trim(implode(' · ', array_filter(array(
                    (string) ($fila['concepto'] ?? ''),
                    (string) ($fila['material'] ?? ''),
                    (string) ($fila['observacion'] ?? '')
                ), 'strlen'))),
                'monto_bs' => $montoBs > 0 ? $montoBs : null,
                'tasa' => $tasa,
                'monto_usd' => $montoUsd > 0 ? $montoUsd : null,
                'tipo' => 'Agregados',
                'material' => trim((string) ($fila['material'] ?? '')),
                'cliente' => $cliente,
                'observaciones' => 'Abono registrado en la Macro de Agregados; cotejo bancario pendiente.',
                'banco' => trim((string) ($fila['banco'] ?? '')),
                'fuente' => 'Agregados',
                'estado_cruce' => 'Registrado en sistema',
                'incluido_en_total' => true,
            );
        }
    }

    $importadorConcreto = new concreto_importador($conexion);
    $importacionesConcreto = $importadorConcreto->obtenerImportaciones(true);
    if (!empty($importacionesConcreto)) {
        $datos = $importadorConcreto->obtenerDatosImportacion($importacionesConcreto[0]['id']);
        foreach ($datos['movimientos'] as $fila) {
            $fecha = isset($fila['fecha']) ? (string) $fila['fecha'] : '';
            $cliente = trim((string) ($fila['cliente'] ?? ''));
            $texto = ingresos_i_2027_normalizar(implode(' ', array(
                (string) ($fila['concepto'] ?? ''),
                (string) ($fila['tipo_concreto'] ?? ''),
                (string) ($fila['tipo_abono'] ?? ''),
                (string) ($fila['observacion'] ?? '')
            )));
            $clasificacion = ingresos_i_2027_normalizar($fila['clasificacion'] ?? '');
            if (concreto_importador::esClienteIncobrable($cliente)
                || in_array($clasificacion, array('INCOBRABLE', 'CRUCE'), true)
                || strpos($texto, 'DIFERENCIAL CAMBIARIO') !== false
                || strpos($texto, 'DESCUENTO') !== false) {
                continue;
            }

            if ($cliente !== '') {
                $perfilesClientes[] = array(
                    'tipo' => 'Concreto',
                    'cliente' => $cliente,
                    'material' => '',
                );
            }
            if (!ingresos_i_2027_esta_en_rango($fecha, $desde, $hasta)) {
                continue;
            }
            $montoUsd = is_numeric($fila['monto_abono'] ?? null) ? (float) $fila['monto_abono'] : 0.0;
            $montoBs = is_numeric($fila['monto_abono_bs'] ?? null) ? (float) $fila['monto_abono_bs'] : 0.0;
            if ($montoUsd <= 0 && $montoBs <= 0) {
                continue;
            }
            $tasa = is_numeric($fila['tasa'] ?? null) && (float) $fila['tasa'] > 0
                ? (float) $fila['tasa']
                : ($montoBs > 0 && $montoUsd > 0 ? $montoBs / $montoUsd : null);
            $esZelleZoily = ingresos_i_2027_normalizar($cliente) === 'ZOILY DUNO';
            $recibos[] = array(
                'id' => ingresos_i_2027_id_movimiento('Concreto', array(
                    'id' => $fila['id'] ?? ($fila['id_movimiento'] ?? ''),
                    'fecha' => $fecha,
                    'referencia' => trim((string) (($fila['referencia'] ?? '') ?: ($fila['boleta'] ?? ''))),
                    'descripcion' => $texto,
                    'monto_bs' => $montoBs,
                    'monto_usd' => $montoUsd,
                    'cliente' => $cliente,
                    'banco' => trim((string) ($fila['banco'] ?? '')),
                    'material' => '',
                )),
                'origen_sistema' => 'recibo',
                'fecha' => $fecha,
                'referencia' => trim((string) (($fila['referencia'] ?? '') ?: ($fila['boleta'] ?? ''))),
                'descripcion' => trim(implode(' · ', array_filter(array(
                    (string) ($fila['concepto'] ?? ''),
                    (string) ($fila['tipo_concreto'] ?? ''),
                    (string) ($fila['observacion'] ?? '')
                ), 'strlen'))),
                'monto_bs' => $montoBs > 0 ? $montoBs : null,
                'tasa' => $tasa,
                'monto_usd' => $montoUsd > 0 ? $montoUsd : null,
                'tipo' => 'Concreto',
                'material' => '',
                'cliente' => $cliente,
                'observaciones' => $esZelleZoily
                    ? 'Abono de Zoily Duno confirmado como Zelle según instrucción registrada.'
                    : 'Abono registrado en la Macro de Concreto; cotejo bancario pendiente.',
                'banco' => trim((string) ($fila['banco'] ?? '')),
                'fuente' => 'Concreto',
                'estado_cruce' => $esZelleZoily ? 'Zelle confirmado' : 'Registrado en sistema',
                'incluido_en_total' => true,
                'confirmado_no_bancario' => $esZelleZoily,
            );
        }
    }

    ingresos_i_2027_distinguir_ids_duplicados($recibos);

    return $recibos;
}

function ingresos_i_2027_cargar_clientes_asfalto()
{
    $ruta = __DIR__ . '/../uploads/asfalto/MACRO DE MEZCLA ASFALTICA 2026 07DIC.xlsm';
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible la Macro de Asfalto para relacionar los clientes.');
    }
    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $libro->getSheetByName('MACRO');
    if ($hoja === null) {
        throw new RuntimeException('La Macro de Asfalto no contiene la hoja MACRO.');
    }

    $clientes = array();
    for ($fila = 8; $fila <= $hoja->getHighestDataRow(); $fila++) {
        if (ingresos_i_2027_normalizar($hoja->getCell('L' . $fila)->getValue()) !== 'APLICA') {
            continue;
        }
        $cliente = trim((string) $hoja->getCell('D' . $fila)->getValue());
        if ($cliente === '' || ingresos_i_2027_normalizar($cliente) === 'ANULADA') {
            continue;
        }
        $clave = ingresos_i_2027_normalizar($cliente);
        $clientes[$clave] = $cliente;
    }
    $libro->disconnectWorksheets();

    return $clientes;
}

function ingresos_i_2027_cargar_movimientos_bancarios($desde, $hasta)
{
    $bancos = saldos_semestre_i_bancos($desde, $hasta);
    $creditos = array();
    $debitos = array();
    foreach ($bancos as $banco) {
        if (empty($banco['fuente_movimientos'])) {
            continue;
        }
        foreach ($banco['movimientos'] as $movimiento) {
            if (!ingresos_i_2027_esta_en_rango($movimiento['fecha'] ?? '', $desde, $hasta)
                || $movimiento['fecha'] < $banco['cobertura_desde']
                || $movimiento['fecha'] > $banco['cobertura_hasta']) {
                continue;
            }
            $monto = (float) ($movimiento['monto'] ?? 0);
            if (abs($monto) < 0.005) {
                continue;
            }
            $registro = array(
                'id' => ingresos_i_2027_id_movimiento('Banco', array(
                    'fecha' => $movimiento['fecha'],
                    'referencia' => trim((string) ($movimiento['referencia'] ?? '')),
                    'descripcion' => trim((string) ($movimiento['descripcion'] ?? '')),
                    'monto_bs' => abs($monto),
                    'banco' => $banco['nombre'],
                )),
                'origen_sistema' => 'banco',
                'fecha' => $movimiento['fecha'],
                'referencia' => trim((string) ($movimiento['referencia'] ?? '')),
                'descripcion' => trim((string) ($movimiento['descripcion'] ?? '')),
                'monto_bs' => abs($monto),
                'tasa' => null,
                'monto_usd' => null,
                'tipo' => '',
                'material' => '',
                'cliente' => '',
                'observaciones' => '',
                'banco' => $banco['nombre'],
                'monto_firmado' => $monto,
                'fuente' => 'Estado bancario',
                'estado_cruce' => 'Sin cruce',
                'incluido_en_total' => true,
            );
            if ($monto > 0) {
                $creditos[] = $registro;
            } else {
                $debitos[] = $registro;
            }
        }
    }

    ingresos_i_2027_distinguir_ids_duplicados($creditos);
    ingresos_i_2027_distinguir_ids_duplicados($debitos);

    return array($creditos, $debitos);
}

function ingresos_i_2027_ajuste_tipo($tipo)
{
    $tipo = trim((string) $tipo);
    if ($tipo === 'Intereses') {
        return 'Otros ingresos';
    }

    return in_array($tipo, ingresos_i_2027_tipos_permitidos(), true) ? $tipo : '';
}

function ingresos_i_2027_aplicar_ajustes(&$creditos, &$recibos, $ajustes, $tasas = array())
{
    $indicesCredito = array();
    foreach ($creditos as $indice => $credito) {
        $indicesCredito[$credito['id']] = $indice;
    }

    foreach ($creditos as &$credito) {
        if (!isset($ajustes['bancos'][$credito['id']])) {
            continue;
        }
        $ajuste = $ajustes['bancos'][$credito['id']];
        if (!is_array($ajuste)) {
            continue;
        }
        $modo = isset($ajuste['modo']) && is_string($ajuste['modo']) ? $ajuste['modo'] : '';
        $tipo = ingresos_i_2027_ajuste_tipo($ajuste['tipo'] ?? '');
        if ($modo === 'excluir') {
            $credito['incluido_en_total'] = false;
            $credito['estado_cruce'] = 'Excluido manualmente';
        } elseif ($modo === 'clasificar' && $tipo === 'Ingreso intercuentas') {
            $credito['tipo'] = $tipo;
            $credito['estado_cruce'] = 'Clasificado manualmente';
        } elseif ($modo !== '') {
            continue;
        }
    }
    unset($credito);

    $creditosUsados = array();
    foreach ($recibos as &$recibo) {
        if (!isset($ajustes['recibos'][$recibo['id']]) || !is_array($ajustes['recibos'][$recibo['id']])) {
            continue;
        }
        $ajuste = $ajustes['recibos'][$recibo['id']];
        $modo = isset($ajuste['modo']) && is_string($ajuste['modo']) ? $ajuste['modo'] : '';
        $tipo = ingresos_i_2027_ajuste_tipo($ajuste['tipo'] ?? '');
        if ($tipo !== '') {
            $recibo['tipo'] = $tipo;
        }
        if (isset($ajuste['cliente']) && is_string($ajuste['cliente'])) {
            $recibo['cliente'] = trim($ajuste['cliente']);
        }
        if (isset($ajuste['material']) && is_string($ajuste['material'])) {
            $recibo['material'] = trim($ajuste['material']);
        }
        $nota = isset($ajuste['observaciones']) && is_string($ajuste['observaciones'])
            ? trim($ajuste['observaciones'])
            : '';
        if ($modo === 'relacionar') {
            unset($recibo['confirmado_no_bancario']);
            $idCredito = isset($ajuste['credito_id']) && is_string($ajuste['credito_id'])
                ? $ajuste['credito_id']
                : '';
            if (!isset($indicesCredito[$idCredito]) || isset($creditosUsados[$idCredito])) {
                $recibo['estado_cruce'] = 'Ajuste requiere revisión';
                $recibo['observaciones'] = 'La relación manual guardada ya no está disponible o fue asignada a otro cobro.';
                $recibo['incluido_en_total'] = false;
                continue;
            }
            $indiceCredito = $indicesCredito[$idCredito];
            $credito = &$creditos[$indiceCredito];
            if ($credito['tipo'] === 'Ingreso intercuentas' || $credito['estado_cruce'] === 'Excluido manualmente') {
                $recibo['estado_cruce'] = 'Ajuste requiere revisión';
                $recibo['observaciones'] = 'El movimiento bancario elegido está marcado como intercuentas o excluido.';
                $recibo['incluido_en_total'] = false;
                unset($credito);
                continue;
            }
            if ($tipo !== '') {
                $credito['tipo'] = $tipo;
            } elseif ($credito['tipo'] === '') {
                $credito['tipo'] = $recibo['tipo'];
            }
            $credito['cliente'] = $recibo['cliente'];
            $credito['material'] = $recibo['material'] ?? '';
            $credito['estado_cruce'] = 'Cruce manual';
            $credito['observaciones'] = $nota !== ''
                ? $nota
                : 'Relacionados manualmente con el registro de ' . $recibo['fuente'] . '.';
            $credito['relacionado_con_id'] = $recibo['id'];
            $credito['ajuste_manual'] = true;
            $credito['tasa_fuente'] = $recibo['tasa'];
            $credito['monto_usd_fuente'] = $recibo['monto_usd'];
            $montoCreditoUsd = ingresos_i_2027_credito_usd($credito, $tasas);
            $montoReciboUsd = (float) ($recibo['monto_usd'] ?? 0);
            if (isset($ajuste['monto_usd_aplicado']) && is_numeric($ajuste['monto_usd_aplicado'])
                && (float) $ajuste['monto_usd_aplicado'] > 0) {
                $credito['monto_usd_aplicado'] = min(
                    (float) $ajuste['monto_usd_aplicado'],
                    $montoReciboUsd > 0 ? $montoReciboUsd : (float) $ajuste['monto_usd_aplicado']
                );
            } elseif ($montoCreditoUsd !== null && $montoReciboUsd > 0
                && $montoCreditoUsd > $montoReciboUsd + 0.02) {
                $credito['monto_usd_aplicado'] = $montoReciboUsd;
            }
            if ($credito['referencia'] === '') {
                $credito['referencia'] = $recibo['referencia'];
            }
            $recibo['incluido'] = true;
            $recibo['relacionado_credito_id'] = $idCredito;
            $creditosUsados[$idCredito] = true;
            unset($credito);
        } elseif ($modo === 'manual') {
            $recibo['estado_cruce'] = 'Ingreso sin banco confirmado';
            $recibo['observaciones'] = $nota !== '' ? $nota : 'Confirmado manualmente como ingreso no bancario.';
            $recibo['incluido_en_total'] = true;
            $recibo['confirmado_no_bancario'] = true;
            $recibo['ajuste_manual'] = true;
        } elseif ($modo === 'excluir') {
            $recibo['estado_cruce'] = 'Excluido manualmente';
            $recibo['observaciones'] = $nota !== '' ? $nota : 'Excluido manualmente del total de ingresos.';
            $recibo['incluido_en_total'] = false;
            $recibo['excluido_manual'] = true;
            $recibo['ajuste_manual'] = true;
        } elseif ($modo === 'clasificar' && $tipo !== '') {
            if (!empty($recibo['confirmado_no_bancario'])) {
                $recibo['estado_cruce'] = 'Zelle confirmado; clasificación manual';
                $recibo['observaciones'] = $nota !== '' ? $nota : 'Ingreso Zelle confirmado; clasificación manual aplicada.';
                $recibo['incluido_en_total'] = true;
            } else {
                $recibo['estado_cruce'] = 'Clasificado manualmente; cruce pendiente';
                $recibo['observaciones'] = $nota !== '' ? $nota : 'Clasificado manualmente; aún requiere confirmar el cobro.';
                $recibo['incluido_en_total'] = false;
            }
            $recibo['ajuste_manual'] = true;
        }
    }
    unset($recibo);
}

function ingresos_i_2027_aplicar_ajustes_banco(&$creditos, $ajustes)
{
    foreach ($creditos as &$credito) {
        if (!isset($ajustes['bancos'][$credito['id']]) || !is_array($ajustes['bancos'][$credito['id']])) {
            continue;
        }
        $ajuste = $ajustes['bancos'][$credito['id']];
        $modo = isset($ajuste['modo']) && is_string($ajuste['modo']) ? $ajuste['modo'] : '';
        $tipo = ingresos_i_2027_ajuste_tipo($ajuste['tipo'] ?? '');
        if ($modo === 'clasificar' && $tipo !== '') {
            $credito['tipo'] = $tipo;
            $estadoAjuste = isset($ajuste['estado_cruce']) && is_string($ajuste['estado_cruce'])
                ? trim($ajuste['estado_cruce'])
                : '';
            if (in_array($estadoAjuste, array(
                'Cruce manual',
                'Cruce agrupado',
                'Cruce por referencia',
                'Pago parcial',
                'Cliente identificado; despacho pendiente',
            ), true)) {
                $credito['estado_cruce'] = $estadoAjuste;
            } elseif (!in_array($credito['estado_cruce'], array('Cruce único', 'Cruce manual'), true)) {
                $credito['estado_cruce'] = 'Clasificado manualmente';
            }
        } elseif ($modo === 'excluir') {
            $credito['incluido_en_total'] = false;
            $credito['estado_cruce'] = 'Excluido manualmente';
        } else {
            continue;
        }
        if (isset($ajuste['cliente']) && is_string($ajuste['cliente'])) {
            $credito['cliente'] = trim($ajuste['cliente']);
        }
        if (isset($ajuste['material']) && is_string($ajuste['material'])) {
            $credito['material'] = trim($ajuste['material']);
        }
        if (isset($ajuste['observaciones']) && is_string($ajuste['observaciones'])) {
            $credito['observaciones'] = trim($ajuste['observaciones']);
        }
        if ($modo === 'clasificar' && isset($ajuste['monto_usd_aplicado'])
            && is_numeric($ajuste['monto_usd_aplicado']) && (float) $ajuste['monto_usd_aplicado'] >= 0) {
            $credito['monto_usd_aplicado'] = (float) $ajuste['monto_usd_aplicado'];
        }
        if ($modo === 'clasificar' && isset($ajuste['monto_usd_pendiente'])
            && is_numeric($ajuste['monto_usd_pendiente']) && (float) $ajuste['monto_usd_pendiente'] > 0) {
            $credito['monto_usd_pendiente'] = round((float) $ajuste['monto_usd_pendiente'], 2);
        }
        $credito['ajuste_manual'] = true;
    }
    unset($credito);
}

function ingresos_i_2027_texto_es_intercuentas($texto)
{
    $texto = ingresos_i_2027_normalizar($texto);
    return strpos($texto, 'ENTRE CUENTAS') !== false
        || strpos($texto, 'INTERCUENTA') !== false
        || strpos($texto, 'TRASPASO') !== false
        || strpos($texto, 'MISMA TITULARIDAD') !== false
        || strpos($texto, 'CUENTAS PROPIAS') !== false;
}

function ingresos_i_2027_texto_es_ingreso_tercero($texto)
{
    $texto = ingresos_i_2027_normalizar($texto);
    return preg_match('/\b(?:PAGO\s*MOVIL(?:\s*BDV)?|PAGO\s+RECIBIDO|TDY\s+RECIB|PPV|PUNTO\s+DE\s+VENTA|INTERES(?:ES)?|COMISION(?:ES)?|PAGO\s+A\s+PROVEEDOR\s+DEVUELTO)\b/u', $texto) === 1;
}

function ingresos_i_2027_clasificar_intercuentas(&$creditos, $debitos)
{
    $coincidenciasExplicitas = array();
    $debitosExplicitos = array();
    $coincidenciasExactas = array();
    $creditosExplicitos = array();
    foreach ($creditos as $indiceCredito => $credito) {
        $textoCredito = $credito['referencia'] . ' ' . $credito['descripcion'];
        $explícito = ingresos_i_2027_texto_es_intercuentas($textoCredito);
        $esCuenta100 = strpos(ingresos_i_2027_normalizar($credito['banco']), '100%') === 0;
        $ingresoTercero = ingresos_i_2027_texto_es_ingreso_tercero($textoCredito);
        $esInteresOComision = preg_match('/\b(INTERES(?:ES)?|COMISION(?:ES)?)\b/u', ingresos_i_2027_normalizar($textoCredito)) === 1;
        $puedeCoincidirExacto = ($esCuenta100 && !$esInteresOComision) || (!$esCuenta100 && !$ingresoTercero);
        if ($explícito) {
            $creditosExplicitos[$indiceCredito] = true;
        }
        foreach ($debitos as $indiceDebito => $debito) {
            if ($credito['banco'] === $debito['banco']
                || abs(round($credito['monto_bs'], 2) - round($debito['monto_bs'], 2)) > 0.02) {
                continue;
            }
            $dias = abs((int) (new DateTimeImmutable($credito['fecha']))->diff(new DateTimeImmutable($debito['fecha']))->format('%r%a'));
            $textoDebito = $debito['referencia'] . ' ' . $debito['descripcion'];
            $referenciaIgual = ingresos_i_2027_compartir_referencia(
                $credito['referencia'],
                $debito['referencia']
            );
            $debitoExplicito = ingresos_i_2027_texto_es_intercuentas($textoDebito);
            if ($dias <= 2 && ($explícito || $debitoExplicito || $referenciaIgual)) {
                $coincidenciasExplicitas[$indiceCredito][$indiceDebito] = true;
                $debitosExplicitos[$indiceDebito][$indiceCredito] = true;
            } elseif ($dias === 0 && round($credito['monto_bs'], 2) === round($debito['monto_bs'], 2)
                && $puedeCoincidirExacto) {
                $coincidenciasExactas[$indiceCredito][$indiceDebito] = true;
            }
        }
    }

    $creditosConciliados = array();
    $debitosConciliados = array();
    foreach ($coincidenciasExplicitas as $indiceCredito => $coincidencias) {
        if (count($coincidencias) !== 1) {
            continue;
        }
        $indiceDebito = key($coincidencias);
        if (count($debitosExplicitos[$indiceDebito]) !== 1) {
            continue;
        }
        $credito = &$creditos[$indiceCredito];
        $debito = $debitos[$indiceDebito];
        $credito['tipo'] = 'Ingreso intercuentas';
        $credito['estado_cruce'] = 'Cruce intercuentas';
        $credito['observaciones'] = 'Transferencia propia conciliada con egreso del mismo monto en '
            . $debito['banco'] . ' el ' . date('d/m/Y', strtotime($debito['fecha'])) . '. Se muestra aparte.';
        $creditosConciliados[$indiceCredito] = true;
        $debitosConciliados[$indiceDebito] = true;
        unset($credito);
    }

    foreach ($coincidenciasExactas as $indiceCredito => $coincidencias) {
        if (isset($creditosConciliados[$indiceCredito]) || isset($coincidenciasExplicitas[$indiceCredito])) {
            continue;
        }
        $debitosDisponibles = array();
        foreach (array_keys($coincidencias) as $indiceDebito) {
            if (!isset($debitosConciliados[$indiceDebito]) && !isset($debitosExplicitos[$indiceDebito])) {
                $debitosDisponibles[] = $indiceDebito;
            }
        }
        if (count($debitosDisponibles) !== 1) {
            continue;
        }
        $indiceDebito = $debitosDisponibles[0];
        $creditosDisponibles = array();
        foreach ($coincidenciasExactas as $otroCredito => $otrosDebitos) {
            if (!isset($creditosConciliados[$otroCredito])
                && !isset($coincidenciasExplicitas[$otroCredito])
                && isset($otrosDebitos[$indiceDebito])) {
                $creditosDisponibles[] = $otroCredito;
            }
        }
        if (count($creditosDisponibles) !== 1) {
            continue;
        }
        $credito = &$creditos[$indiceCredito];
        $debito = $debitos[$indiceDebito];
        $credito['tipo'] = 'Ingreso intercuentas';
        $credito['estado_cruce'] = 'Cruce intercuentas';
        $credito['observaciones'] = 'Transferencia propia conciliada por monto exacto y fecha con egreso de '
            . $debito['banco'] . '. Se muestra aparte.';
        $creditosConciliados[$indiceCredito] = true;
        $debitosConciliados[$indiceDebito] = true;
        unset($credito);
    }

    foreach ($creditos as $indiceCredito => &$credito) {
        if (isset($creditosConciliados[$indiceCredito])) {
            continue;
        }
        $textoCredito = $credito['referencia'] . ' ' . $credito['descripcion'];
        $esCuenta100 = strpos(ingresos_i_2027_normalizar($credito['banco']), '100%') === 0;
        $esInteresOComision = preg_match('/\b(INTERES(?:ES)?|COMISION(?:ES)?)\b/u', ingresos_i_2027_normalizar($textoCredito)) === 1;
        if (!empty($creditosExplicitos[$indiceCredito])
            || !empty($coincidenciasExplicitas[$indiceCredito])) {
            $credito['tipo'] = 'Ingreso intercuentas';
            $credito['estado_cruce'] = 'Por verificar';
            $credito['observaciones'] = 'El concepto indica traspaso entre cuentas; no se halló un egreso espejo único.';
        } elseif ($esCuenta100 && !$esInteresOComision) {
            $credito['tipo'] = 'Ingreso intercuentas';
            $credito['estado_cruce'] = 'Por verificar';
            $credito['observaciones'] = 'Crédito de la cuenta 100% Banco considerado fondo propio/intercuentas; egreso espejo pendiente de identificar.';
        }
    }
    unset($credito);
}

function ingresos_i_2027_consultar_tasas($fechas)
{
    $fechas = array_values(array_unique($fechas));
    if (empty($fechas)) {
        return array('tasas' => array(), 'sin_tasa' => array());
    }
    if (!function_exists('curl_multi_init')) {
        return array('tasas' => array(), 'sin_tasa' => $fechas);
    }

    $multi = curl_multi_init();
    if ($multi === false) {
        return array('tasas' => array(), 'sin_tasa' => $fechas);
    }
    $solicitudes = array();
    foreach ($fechas as $fecha) {
        $curl = curl_init('https://ve.dolarapi.com/v1/historicos/dolares/oficial/' . str_replace('-', '/', $fecha));
        if ($curl === false) {
            continue;
        }
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => array('Accept: application/json')
        ));
        if (curl_multi_add_handle($multi, $curl) !== CURLM_OK) {
            curl_close($curl);
            continue;
        }
        $solicitudes[] = array('fecha' => $fecha, 'curl' => $curl);
    }

    $estado = CURLM_OK;
    $activas = 0;
    do {
        do {
            $estado = curl_multi_exec($multi, $activas);
        } while ($estado === CURLM_CALL_MULTI_PERFORM);
        if ($estado !== CURLM_OK) {
            break;
        }
        if ($activas > 0 && curl_multi_select($multi, 1.0) === -1) {
            usleep(100000);
        }
    } while ($activas > 0);

    $tasas = array();
    foreach ($solicitudes as $solicitud) {
        $respuesta = curl_multi_getcontent($solicitud['curl']);
        $estadoHttp = (int) curl_getinfo($solicitud['curl'], CURLINFO_RESPONSE_CODE);
        $datos = json_decode((string) $respuesta, true);
        if ($estado === CURLM_OK && $respuesta !== false && $estadoHttp === 200
            && is_array($datos) && isset($datos['fuente'], $datos['fecha'], $datos['promedio'])
            && $datos['fuente'] === 'oficial' && $datos['fecha'] === $solicitud['fecha']
            && is_numeric($datos['promedio']) && (float) $datos['promedio'] > 0) {
            $tasas[$solicitud['fecha']] = (float) $datos['promedio'];
        }
        curl_multi_remove_handle($multi, $solicitud['curl']);
        curl_close($solicitud['curl']);
    }
    curl_multi_close($multi);

    return array('tasas' => $tasas, 'sin_tasa' => array_values(array_diff($fechas, array_keys($tasas))));
}

function ingresos_i_2027_compartir_referencia($referenciaA, $referenciaB)
{
    $a = preg_replace('/[^A-Z0-9]/', '', ingresos_i_2027_normalizar($referenciaA));
    $b = preg_replace('/[^A-Z0-9]/', '', ingresos_i_2027_normalizar($referenciaB));
    if ($a !== '' && ctype_digit($a)) {
        $a = ltrim($a, '0');
        $a = $a !== '' ? $a : '0';
    }
    if ($b !== '' && ctype_digit($b)) {
        $b = ltrim($b, '0');
        $b = $b !== '' ? $b : '0';
    }

    return strlen($a) >= 5 && strlen($b) >= 5 && ($a === $b || strpos($a, $b) !== false || strpos($b, $a) !== false);
}

function ingresos_i_2027_compartir_nombre_cliente($credito, $recibo)
{
    $textoBanco = ingresos_i_2027_normalizar(
        (string) ($credito['referencia'] ?? '') . ' ' . (string) ($credito['descripcion'] ?? '')
    );
    $textoCliente = ingresos_i_2027_normalizar($recibo['cliente'] ?? '');
    $palabrasCliente = preg_split('/[^A-Z0-9]+/', $textoCliente, -1, PREG_SPLIT_NO_EMPTY);
    $palabrasBanco = preg_split('/[^A-Z0-9]+/', $textoBanco, -1, PREG_SPLIT_NO_EMPTY);
    foreach ($palabrasCliente as $palabra) {
        if (strlen($palabra) >= 4 && in_array($palabra, $palabrasBanco, true)) {
            return true;
        }
    }

    return false;
}

function ingresos_i_2027_credito_usd($credito, $tasas)
{
    $tasa = isset($tasas[$credito['fecha']]) ? (float) $tasas[$credito['fecha']] : null;
    if ($tasa !== null && $tasa > 0) {
        return round((float) $credito['monto_bs'] / $tasa, 2);
    }
    if (isset($credito['monto_usd']) && is_numeric($credito['monto_usd'])) {
        return (float) $credito['monto_usd'];
    }

    return null;
}

function ingresos_i_2027_coincide_recibo($credito, $recibo, $tasas)
{
    $fechaCredito = new DateTimeImmutable($credito['fecha']);
    $fechaRecibo = new DateTimeImmutable($recibo['fecha']);
    $dias = abs((int) $fechaCredito->diff($fechaRecibo)->format('%r%a'));
    $referenciaIgual = ingresos_i_2027_compartir_referencia($credito['referencia'], $recibo['referencia']);
    if ($referenciaIgual && $dias <= 14) {
        return 'referencia';
    }
    if ($dias > 3) {
        return false;
    }

    if ($recibo['monto_bs'] !== null && abs(round($credito['monto_bs'], 2) - round($recibo['monto_bs'], 2)) <= 0.02) {
        return 'importe';
    }
    $montoCreditoUsd = ingresos_i_2027_credito_usd($credito, $tasas);
    if ($montoCreditoUsd !== null && $montoCreditoUsd > 0 && $recibo['monto_usd'] !== null
        && (float) $recibo['monto_usd'] > 0) {
        $diferenciaUsd = abs($montoCreditoUsd - (float) $recibo['monto_usd']);
        if ($diferenciaUsd <= 0.02) {
            return 'importe_usd';
        }
        $diferenciaRelativa = $diferenciaUsd / max($montoCreditoUsd, (float) $recibo['monto_usd']);
        if ($dias <= 1 && $diferenciaRelativa <= 0.05) {
            return 'monto_cercano';
        }
    }

    return false;
}

function ingresos_i_2027_recibos_iguales($reciboA, $reciboB)
{
    $clienteA = ingresos_i_2027_normalizar($reciboA['cliente'] ?? '');
    $clienteB = ingresos_i_2027_normalizar($reciboB['cliente'] ?? '');
    if ($clienteA === '' || $clienteA !== $clienteB
        || ($reciboA['fecha'] ?? '') !== ($reciboB['fecha'] ?? '')
        || ($reciboA['tipo'] ?? '') !== ($reciboB['tipo'] ?? '')
        || ingresos_i_2027_normalizar($reciboA['material'] ?? '')
            !== ingresos_i_2027_normalizar($reciboB['material'] ?? '')) {
        return false;
    }

    $mismoMontoBs = isset($reciboA['monto_bs'], $reciboB['monto_bs'])
        && is_numeric($reciboA['monto_bs']) && is_numeric($reciboB['monto_bs'])
        && abs(round((float) $reciboA['monto_bs'], 2) - round((float) $reciboB['monto_bs'], 2)) <= 0.02;
    $mismoMontoUsd = isset($reciboA['monto_usd'], $reciboB['monto_usd'])
        && is_numeric($reciboA['monto_usd']) && is_numeric($reciboB['monto_usd'])
        && abs(round((float) $reciboA['monto_usd'], 2) - round((float) $reciboB['monto_usd'], 2)) <= 0.02;

    return $mismoMontoBs || $mismoMontoUsd;
}

function ingresos_i_2027_resolver_grupos_iguales(&$candidatosPorCredito, &$candidatosPorRecibo, $creditos, $recibos)
{
    foreach ($candidatosPorCredito as $indiceCredito => $candidatos) {
        if (count($candidatos) < 2) {
            continue;
        }

        $indicesRecibos = array_keys($candidatos);
        $reciboBase = $recibos[$indicesRecibos[0]];
        $grupoValido = true;
        foreach ($candidatos as $indiceRecibo => $coincidencia) {
            if (!in_array($coincidencia, array('importe', 'importe_usd'), true)
                || $creditos[$indiceCredito]['fecha'] !== $recibos[$indiceRecibo]['fecha']
                || !ingresos_i_2027_recibos_iguales($reciboBase, $recibos[$indiceRecibo])) {
                $grupoValido = false;
                break;
            }
        }
        if (!$grupoValido) {
            continue;
        }

        $indicesCreditos = array();
        foreach ($indicesRecibos as $indiceRecibo) {
            if (!isset($candidatosPorRecibo[$indiceRecibo])) {
                $grupoValido = false;
                break;
            }
            foreach ($candidatosPorRecibo[$indiceRecibo] as $otroIndiceCredito => $coincidencia) {
                $indicesCreditos[$otroIndiceCredito] = true;
            }
        }
        $indicesCreditos = array_keys($indicesCreditos);
        if (!$grupoValido || count($indicesCreditos) !== count($indicesRecibos)) {
            continue;
        }
        foreach ($indicesCreditos as $otroIndiceCredito) {
            $candidatosCredito = $candidatosPorCredito[$otroIndiceCredito] ?? array();
            if (count($candidatosCredito) !== count($indicesRecibos)
                || $creditos[$otroIndiceCredito]['fecha'] !== $reciboBase['fecha']) {
                $grupoValido = false;
                break;
            }
            foreach ($candidatosCredito as $indiceRecibo => $coincidencia) {
                if (!in_array($indiceRecibo, $indicesRecibos, true)
                    || !in_array($coincidencia, array('importe', 'importe_usd'), true)) {
                    $grupoValido = false;
                    break 2;
                }
            }
        }
        foreach ($indicesRecibos as $indiceRecibo) {
            if (!isset($candidatosPorRecibo[$indiceRecibo])
                || count($candidatosPorRecibo[$indiceRecibo]) !== count($indicesCreditos)) {
                $grupoValido = false;
                break;
            }
            foreach ($candidatosPorRecibo[$indiceRecibo] as $otroIndiceCredito => $coincidencia) {
                if (!in_array($otroIndiceCredito, $indicesCreditos, true)) {
                    $grupoValido = false;
                    break 2;
                }
            }
        }
        if (!$grupoValido) {
            continue;
        }

        usort($indicesCreditos, function ($indiceA, $indiceB) use ($creditos) {
            return strcmp($creditos[$indiceA]['id'], $creditos[$indiceB]['id']);
        });
        usort($indicesRecibos, function ($indiceA, $indiceB) use ($recibos) {
            return strcmp($recibos[$indiceA]['id'], $recibos[$indiceB]['id']);
        });
        foreach ($indicesCreditos as $indice => $indiceCreditoGrupo) {
            $indiceReciboGrupo = $indicesRecibos[$indice];
            $candidatosPorCredito[$indiceCreditoGrupo] = array($indiceReciboGrupo => 'importe_cliente_fecha');
            $candidatosPorRecibo[$indiceReciboGrupo] = array($indiceCreditoGrupo => 'importe_cliente_fecha');
        }
    }
}

function ingresos_i_2027_priorizar_coincidencias_mismo_dia(&$candidatosPorCredito, $creditos, $recibos)
{
    // Same-day evidence takes priority over fuzzy amount matches from adjacent dates.
    $creditosConCandidatoMismoDia = array();
    $recibosConCandidatoMismoDia = array();
    foreach ($candidatosPorCredito as $indiceCredito => $candidatos) {
        foreach ($candidatos as $indiceRecibo => $coincidencia) {
            if ($creditos[$indiceCredito]['fecha'] === $recibos[$indiceRecibo]['fecha']) {
                $creditosConCandidatoMismoDia[$indiceCredito] = true;
                $recibosConCandidatoMismoDia[$indiceRecibo] = true;
            }
        }
    }

    $candidatosFiltrados = array();
    foreach ($candidatosPorCredito as $indiceCredito => $candidatos) {
        foreach ($candidatos as $indiceRecibo => $coincidencia) {
            $fechasDiferentes = $creditos[$indiceCredito]['fecha'] !== $recibos[$indiceRecibo]['fecha'];
            if ($coincidencia === 'monto_cercano' && $fechasDiferentes
                && (isset($creditosConCandidatoMismoDia[$indiceCredito])
                    || isset($recibosConCandidatoMismoDia[$indiceRecibo]))) {
                continue;
            }
            $candidatosFiltrados[$indiceCredito][$indiceRecibo] = $coincidencia;
        }
    }

    $candidatosPorCredito = $candidatosFiltrados;
}

function ingresos_i_2027_resolver_subgrupos_por_proporcion(
    &$candidatosPorCredito,
    &$candidatosPorRecibo,
    $creditos,
    $recibos,
    $tasas
) {
    $gruposCreditos = array();
    foreach ($candidatosPorCredito as $indiceCredito => $candidatos) {
        $credito = $creditos[$indiceCredito];
        $banco = ingresos_i_2027_normalizar($credito['banco'] ?? '');
        $descripcion = ingresos_i_2027_normalizar($credito['descripcion'] ?? '');
        if ($banco === '' || $descripcion === '') {
            continue;
        }
        $clave = implode('|', array($credito['fecha'], $banco, $descripcion));
        $gruposCreditos[$credito['fecha']][$clave][$indiceCredito] = true;
    }

    $gruposRecibos = array();
    foreach ($candidatosPorRecibo as $indiceRecibo => $candidatos) {
        $recibo = $recibos[$indiceRecibo];
        $cliente = ingresos_i_2027_normalizar($recibo['cliente'] ?? '');
        if ($cliente === '') {
            continue;
        }
        $clave = implode('|', array(
            $recibo['fecha'],
            ingresos_i_2027_normalizar($recibo['tipo'] ?? ''),
            ingresos_i_2027_normalizar($recibo['material'] ?? ''),
            $cliente,
        ));
        $gruposRecibos[$recibo['fecha']][$clave][$indiceRecibo] = true;
    }

    $creditosResueltos = array();
    $recibosResueltos = array();
    foreach ($gruposCreditos as $fecha => $gruposPorFecha) {
        foreach ($gruposPorFecha as $indicesCreditos) {
            $cantidad = count($indicesCreditos);
            if ($cantidad < 2 || $cantidad > 6) {
                continue;
            }
            foreach ($gruposRecibos[$fecha] ?? array() as $indicesRecibos) {
                if (count($indicesRecibos) !== $cantidad) {
                    continue;
                }
                $solapado = false;
                foreach (array_keys($indicesCreditos) as $indiceCredito) {
                    if (isset($creditosResueltos[$indiceCredito])) {
                        $solapado = true;
                        break;
                    }
                }
                foreach (array_keys($indicesRecibos) as $indiceRecibo) {
                    if (isset($recibosResueltos[$indiceRecibo])) {
                        $solapado = true;
                        break;
                    }
                }
                if ($solapado) {
                    continue;
                }

                $subgrupo = array();
                $completo = true;
                foreach (array_keys($indicesCreditos) as $indiceCredito) {
                    foreach (array_keys($indicesRecibos) as $indiceRecibo) {
                        if (!isset($candidatosPorCredito[$indiceCredito][$indiceRecibo])
                            || $candidatosPorCredito[$indiceCredito][$indiceRecibo] !== 'monto_cercano') {
                            $completo = false;
                            break 2;
                        }
                        $subgrupo[$indiceCredito][$indiceRecibo] = 'monto_cercano';
                    }
                }
                if (!$completo) {
                    continue;
                }

                foreach (array_keys($indicesRecibos) as $indiceRecibo) {
                    foreach (array_keys($candidatosPorRecibo[$indiceRecibo] ?? array()) as $indiceCredito) {
                        if (!isset($indicesCreditos[$indiceCredito])) {
                            $completo = false;
                            break 2;
                        }
                    }
                }
                if (!$completo) {
                    continue;
                }

                $emparejamientos = ingresos_i_2027_resolver_grupo_por_proporcion(
                    $indicesCreditos,
                    $indicesRecibos,
                    $subgrupo,
                    $creditos,
                    $recibos,
                    $tasas
                );
                if ($emparejamientos === null) {
                    continue;
                }

                foreach ($emparejamientos as $indiceCredito => $emparejamiento) {
                    list($indiceRecibo, $coincidencia) = $emparejamiento;
                    $candidatosPorCredito[$indiceCredito] = array($indiceRecibo => $coincidencia);
                    $creditosResueltos[$indiceCredito] = true;
                    $recibosResueltos[$indiceRecibo] = true;
                }
            }
        }
    }

    $candidatosPorRecibo = array();
    foreach ($candidatosPorCredito as $indiceCredito => $candidatos) {
        foreach ($candidatos as $indiceRecibo => $coincidencia) {
            $candidatosPorRecibo[$indiceRecibo][$indiceCredito] = $coincidencia;
        }
    }
}

function ingresos_i_2027_resolver_grupo_por_proporcion(
    $creditosDisponibles,
    $recibosDisponibles,
    $candidatosPorCredito,
    $creditos,
    $recibos,
    $tasas
) {
    $cantidad = count($creditosDisponibles);
    if ($cantidad < 2 || $cantidad > 6 || $cantidad !== count($recibosDisponibles)) {
        return null;
    }

    $indicesCreditos = array_keys($creditosDisponibles);
    $indicesRecibos = array_keys($recibosDisponibles);
    $creditoBase = $creditos[$indicesCreditos[0]];
    $reciboBase = $recibos[$indicesRecibos[0]];
    $descripcionBase = ingresos_i_2027_normalizar($creditoBase['descripcion'] ?? '');
    $bancoBase = ingresos_i_2027_normalizar($creditoBase['banco'] ?? '');
    $clienteBase = ingresos_i_2027_normalizar($reciboBase['cliente'] ?? '');
    if ($descripcionBase === '' || $bancoBase === '' || $clienteBase === '') {
        return null;
    }

    foreach ($indicesCreditos as $indiceCredito) {
        $credito = $creditos[$indiceCredito];
        $montoUsd = ingresos_i_2027_credito_usd($credito, $tasas);
        if (($credito['fecha'] ?? '') !== $creditoBase['fecha']
            || ingresos_i_2027_normalizar($credito['banco'] ?? '') !== $bancoBase
            || ingresos_i_2027_normalizar($credito['descripcion'] ?? '') !== $descripcionBase
            || $montoUsd === null || $montoUsd <= 0
            || count($candidatosPorCredito[$indiceCredito] ?? array()) !== $cantidad) {
            return null;
        }
        foreach ($indicesRecibos as $indiceRecibo) {
            if (!isset($candidatosPorCredito[$indiceCredito][$indiceRecibo])
                || $candidatosPorCredito[$indiceCredito][$indiceRecibo] !== 'monto_cercano') {
                return null;
            }
        }
    }

    foreach ($indicesRecibos as $indiceRecibo) {
        $recibo = $recibos[$indiceRecibo];
        if (($recibo['fecha'] ?? '') !== $reciboBase['fecha']
            || ingresos_i_2027_normalizar($recibo['cliente'] ?? '') !== $clienteBase
            || ingresos_i_2027_normalizar($recibo['tipo'] ?? '') !== ingresos_i_2027_normalizar($reciboBase['tipo'] ?? '')
            || ingresos_i_2027_normalizar($recibo['material'] ?? '') !== ingresos_i_2027_normalizar($reciboBase['material'] ?? '')
            || !isset($recibo['monto_usd']) || (float) $recibo['monto_usd'] <= 0) {
            return null;
        }
    }

    $mejorPuntaje = INF;
    $segundoPuntaje = INF;
    $mejorEmparejamiento = null;
    $buscarEmparejamientos = null;
    $buscarEmparejamientos = function ($posicion, $recibosUsados, $emparejamiento, $proporciones) use (
        &$buscarEmparejamientos,
        &$mejorPuntaje,
        &$segundoPuntaje,
        &$mejorEmparejamiento,
        $indicesCreditos,
        $indicesRecibos,
        $creditos,
        $recibos,
        $tasas,
        $cantidad
    ) {
        if ($posicion === $cantidad) {
            $promedio = array_sum($proporciones) / count($proporciones);
            $puntaje = (max($proporciones) - min($proporciones)) / max($promedio, 0.000001);
            if ($puntaje < $mejorPuntaje) {
                $segundoPuntaje = $mejorPuntaje;
                $mejorPuntaje = $puntaje;
                $mejorEmparejamiento = $emparejamiento;
            } elseif ($puntaje < $segundoPuntaje) {
                $segundoPuntaje = $puntaje;
            }
            return;
        }

        $indiceCredito = $indicesCreditos[$posicion];
        $montoCreditoUsd = ingresos_i_2027_credito_usd($creditos[$indiceCredito], $tasas);
        foreach ($indicesRecibos as $indiceRecibo) {
            if (isset($recibosUsados[$indiceRecibo])) {
                continue;
            }
            $montoReciboUsd = (float) $recibos[$indiceRecibo]['monto_usd'];
            $recibosSiguientes = $recibosUsados;
            $recibosSiguientes[$indiceRecibo] = true;
            $emparejamientoSiguiente = $emparejamiento;
            $emparejamientoSiguiente[$indiceCredito] = array($indiceRecibo, 'monto_cercano');
            $proporcionesSiguientes = $proporciones;
            $proporcionesSiguientes[] = $montoCreditoUsd / $montoReciboUsd;
            $buscarEmparejamientos(
                $posicion + 1,
                $recibosSiguientes,
                $emparejamientoSiguiente,
                $proporcionesSiguientes
            );
        }
    };
    $buscarEmparejamientos(0, array(), array(), array());

    if ($mejorEmparejamiento === null || $mejorPuntaje > 0.005
        || $segundoPuntaje - $mejorPuntaje < 0.001) {
        return null;
    }

    return $mejorEmparejamiento;
}

function ingresos_i_2027_resolver_emparejamientos_unicos(
    &$candidatosPorCredito,
    &$candidatosPorRecibo,
    $creditos,
    $recibos,
    $tasas
) {
    $creditosVisitados = array();
    foreach ($candidatosPorCredito as $inicioCredito => $candidatos) {
        if (isset($creditosVisitados[$inicioCredito])) {
            continue;
        }

        $creditosComponente = array();
        $recibosComponente = array();
        $pendientes = array($inicioCredito);
        while (!empty($pendientes)) {
            $indiceCredito = array_pop($pendientes);
            if (isset($creditosVisitados[$indiceCredito])) {
                continue;
            }
            $creditosVisitados[$indiceCredito] = true;
            $creditosComponente[$indiceCredito] = true;
            foreach (array_keys($candidatosPorCredito[$indiceCredito] ?? array()) as $indiceRecibo) {
                if (isset($recibosComponente[$indiceRecibo])) {
                    continue;
                }
                $recibosComponente[$indiceRecibo] = true;
                foreach (array_keys($candidatosPorRecibo[$indiceRecibo] ?? array()) as $otroIndiceCredito) {
                    if (!isset($creditosVisitados[$otroIndiceCredito])) {
                        $pendientes[] = $otroIndiceCredito;
                    }
                }
            }
        }

        if (count($creditosComponente) !== count($recibosComponente)) {
            continue;
        }

        $creditosDisponibles = $creditosComponente;
        $recibosDisponibles = $recibosComponente;
        $emparejamientos = array();
        $componenteResuelto = true;
        $sinVecinosDisponibles = false;
        while (!empty($creditosDisponibles) || !empty($recibosDisponibles)) {
            $forzado = null;
            foreach (array_keys($creditosDisponibles) as $indiceCredito) {
                $vecinos = array();
                foreach ($candidatosPorCredito[$indiceCredito] as $indiceRecibo => $coincidencia) {
                    if (isset($recibosDisponibles[$indiceRecibo])) {
                        $vecinos[$indiceRecibo] = $coincidencia;
                    }
                }
                if (count($vecinos) === 0) {
                    $componenteResuelto = false;
                    $sinVecinosDisponibles = true;
                    break 2;
                }
                if (count($vecinos) === 1) {
                    $indiceRecibo = key($vecinos);
                    $forzado = array($indiceCredito, $indiceRecibo, $vecinos[$indiceRecibo]);
                    break;
                }
            }

            if ($forzado === null) {
                foreach (array_keys($recibosDisponibles) as $indiceRecibo) {
                    $vecinos = array();
                    foreach ($candidatosPorRecibo[$indiceRecibo] as $indiceCredito => $coincidencia) {
                        if (isset($creditosDisponibles[$indiceCredito])) {
                            $vecinos[$indiceCredito] = $coincidencia;
                        }
                    }
                    if (count($vecinos) === 0) {
                        $componenteResuelto = false;
                        $sinVecinosDisponibles = true;
                        break 2;
                    }
                    if (count($vecinos) === 1) {
                        $indiceCredito = key($vecinos);
                        $forzado = array($indiceCredito, $indiceRecibo, $vecinos[$indiceCredito]);
                        break;
                    }
                }
            }

            if ($forzado === null) {
                $componenteResuelto = false;
                break;
            }

            list($indiceCredito, $indiceRecibo, $coincidencia) = $forzado;
            $emparejamientos[$indiceCredito] = array($indiceRecibo, $coincidencia);
            unset($creditosDisponibles[$indiceCredito], $recibosDisponibles[$indiceRecibo]);
        }

        if (!$componenteResuelto || !empty($creditosDisponibles) || !empty($recibosDisponibles)) {
            if ($sinVecinosDisponibles) {
                continue;
            }
            $proporcionales = ingresos_i_2027_resolver_grupo_por_proporcion(
                $creditosDisponibles,
                $recibosDisponibles,
                $candidatosPorCredito,
                $creditos,
                $recibos,
                $tasas
            );
            if ($proporcionales === null) {
                continue;
            }
            foreach ($proporcionales as $indiceCredito => $emparejamiento) {
                $emparejamientos[$indiceCredito] = $emparejamiento;
            }
        }

        foreach (array_keys($creditosComponente) as $indiceCredito) {
            list($indiceRecibo, $coincidencia) = $emparejamientos[$indiceCredito];
            $candidatosPorCredito[$indiceCredito] = array($indiceRecibo => $coincidencia);
            $candidatosPorRecibo[$indiceRecibo] = array($indiceCredito => $coincidencia);
        }
    }
}

function ingresos_i_2027_relacionar_recibos(&$creditos, &$recibos, $tasas, $ajustes)
{
    ingresos_i_2027_aplicar_ajustes($creditos, $recibos, $ajustes, $tasas);
    $coincidenciasCandidatas = array();
    $creditosConReferencia = array();
    $recibosConReferencia = array();
    $candidatosPorCredito = array();
    $candidatosPorRecibo = array();
    foreach ($creditos as $indiceCredito => $credito) {
        if ($credito['tipo'] !== '' || $credito['estado_cruce'] === 'Excluido manualmente') {
            continue;
        }
        foreach ($recibos as $indiceRecibo => $recibo) {
            if (!empty($recibo['incluido']) || !empty($recibo['excluido_manual']) || !empty($recibo['confirmado_no_bancario'])) {
                continue;
            }
            $coincidencia = ingresos_i_2027_coincide_recibo($credito, $recibo, $tasas);
            if ($coincidencia === false) {
                continue;
            }
            $coincidenciasCandidatas[$indiceCredito][$indiceRecibo] = $coincidencia;
            if ($coincidencia === 'referencia') {
                $creditosConReferencia[$indiceCredito] = true;
                $recibosConReferencia[$indiceRecibo] = true;
            }
        }
    }

    foreach ($coincidenciasCandidatas as $indiceCredito => $coincidencias) {
        foreach ($coincidencias as $indiceRecibo => $coincidencia) {
            if (in_array($coincidencia, array('importe', 'importe_usd'), true)
                && (isset($creditosConReferencia[$indiceCredito]) || isset($recibosConReferencia[$indiceRecibo]))) {
                continue;
            }
            $candidatosPorCredito[$indiceCredito][$indiceRecibo] = $coincidencia;
            $candidatosPorRecibo[$indiceRecibo][$indiceCredito] = $coincidencia;
        }
    }

    foreach ($candidatosPorCredito as $indiceCredito => $candidatos) {
        $conNombre = array();
        foreach ($candidatos as $indiceRecibo => $coincidencia) {
            if (ingresos_i_2027_compartir_nombre_cliente($creditos[$indiceCredito], $recibos[$indiceRecibo])) {
                $conNombre[$indiceRecibo] = $coincidencia;
            }
        }
        if (!in_array('referencia', $candidatos, true) && !empty($conNombre)) {
            $candidatosPorCredito[$indiceCredito] = $conNombre;
        }
    }
    $candidatosPorRecibo = array();
    foreach ($candidatosPorCredito as $indiceCredito => $candidatos) {
        foreach ($candidatos as $indiceRecibo => $coincidencia) {
            $candidatosPorRecibo[$indiceRecibo][$indiceCredito] = $coincidencia;
        }
    }
    foreach ($candidatosPorRecibo as $indiceRecibo => $candidatos) {
        $conNombre = array();
        foreach ($candidatos as $indiceCredito => $coincidencia) {
            if (ingresos_i_2027_compartir_nombre_cliente($creditos[$indiceCredito], $recibos[$indiceRecibo])) {
                $conNombre[$indiceCredito] = $coincidencia;
            }
        }
        if (!in_array('referencia', $candidatos, true) && !empty($conNombre)) {
            $candidatosPorRecibo[$indiceRecibo] = $conNombre;
        }
    }
    $candidatosPorCredito = array();
    foreach ($candidatosPorRecibo as $indiceRecibo => $candidatos) {
        foreach ($candidatos as $indiceCredito => $coincidencia) {
            $candidatosPorCredito[$indiceCredito][$indiceRecibo] = $coincidencia;
        }
    }
    ingresos_i_2027_priorizar_coincidencias_mismo_dia($candidatosPorCredito, $creditos, $recibos);
    $candidatosPorRecibo = array();
    foreach ($candidatosPorCredito as $indiceCredito => $candidatos) {
        foreach ($candidatos as $indiceRecibo => $coincidencia) {
            $candidatosPorRecibo[$indiceRecibo][$indiceCredito] = $coincidencia;
        }
    }
    ingresos_i_2027_resolver_subgrupos_por_proporcion(
        $candidatosPorCredito,
        $candidatosPorRecibo,
        $creditos,
        $recibos,
        $tasas
    );
    ingresos_i_2027_resolver_grupos_iguales(
        $candidatosPorCredito,
        $candidatosPorRecibo,
        $creditos,
        $recibos
    );
    ingresos_i_2027_resolver_emparejamientos_unicos(
        $candidatosPorCredito,
        $candidatosPorRecibo,
        $creditos,
        $recibos,
        $tasas
    );

    foreach ($candidatosPorCredito as $indiceCredito => $candidatos) {
        if (count($candidatos) !== 1) {
            continue;
        }
        $indiceRecibo = key($candidatos);
        if (count($candidatosPorRecibo[$indiceRecibo]) !== 1) {
            continue;
        }
        $recibo = $recibos[$indiceRecibo];
        $credito = &$creditos[$indiceCredito];
        $montoCreditoUsd = ingresos_i_2027_credito_usd($credito, $tasas);
        $montoReciboUsd = (float) ($recibo['monto_usd'] ?? 0);
        if ($montoCreditoUsd !== null && $montoReciboUsd > 0
            && $montoCreditoUsd > $montoReciboUsd + 0.02) {
            $credito['monto_usd_aplicado'] = $montoReciboUsd;
        }
        $credito['tipo'] = $recibo['tipo'];
        $credito['cliente'] = $recibo['cliente'];
        $credito['material'] = $recibo['material'] ?? '';
        $credito['estado_cruce'] = 'Cruce único';
        $credito['relacionado_con_id'] = $recibo['id'];
        $credito['tasa_fuente'] = $recibo['tasa'];
        $credito['monto_usd_fuente'] = $recibo['monto_usd'];
        if ($credito['referencia'] === '') {
            $credito['referencia'] = $recibo['referencia'];
        }
        $credito['observaciones'] = 'Cruce único por '
            . ($candidatos[$indiceRecibo] === 'referencia'
                ? 'referencia'
                : ($candidatos[$indiceRecibo] === 'monto_cercano'
                    ? 'monto cercano y fecha'
                    : ($candidatos[$indiceRecibo] === 'importe_cliente_fecha'
                        ? 'importe, cliente y fecha'
                        : 'importe y fecha')))
            . ' con el registro de ' . $recibo['fuente'] . '.';
        $recibo['incluido'] = true;
        $recibos[$indiceRecibo] = $recibo;
        unset($credito);
    }

    foreach ($candidatosPorCredito as $indiceCredito => $candidatos) {
        $reciboUnico = count($candidatos) === 1 ? key($candidatos) : null;
        if (count($candidatos) <= 1 && $reciboUnico !== null
            && count($candidatosPorRecibo[$reciboUnico]) <= 1) {
            continue;
        }
        $creditos[$indiceCredito]['estado_cruce'] = 'Cruce ambiguo';
        $creditos[$indiceCredito]['observaciones'] = 'Hay varios cobros candidatos de concreto/agregados; el cliente no se asignó automáticamente.';
    }

    foreach ($recibos as $indiceRecibo => &$recibo) {
        if (!empty($recibo['incluido']) || !empty($recibo['excluido_manual']) || !empty($recibo['confirmado_no_bancario'])) {
            continue;
        }
        if (!empty($recibo['ajuste_manual']) && $recibo['estado_cruce'] === 'Clasificado manualmente; cruce pendiente') {
            continue;
        }
        $candidatos = isset($candidatosPorRecibo[$indiceRecibo])
            ? $candidatosPorRecibo[$indiceRecibo]
            : array();
        if (!empty($candidatos) || $recibo['banco'] !== '') {
            $recibo['estado_cruce'] = 'Pendiente de cruce';
            $recibo['incluido_en_total'] = false;
            $recibo['observaciones'] = 'No se encontró un crédito bancario único; se muestra para revisión y no se suma al total.';
        }
    }
    unset($recibo);
}

function ingresos_i_2027_clasificar_movimientos_concepto(&$creditos)
{
    foreach ($creditos as &$credito) {
        if ($credito['tipo'] !== '' || !empty($credito['ajuste_manual'])) {
            continue;
        }
        $texto = ingresos_i_2027_normalizar($credito['referencia'] . ' ' . $credito['descripcion']);
        if (strpos($texto, 'NC REVERSO COMISION') !== false) {
            $credito['tipo'] = 'Movimientos Revertidos';
            $credito['observaciones'] = 'Reverso de comisión bancaria clasificado como movimiento revertido.';
            continue;
        }
        if (preg_match('/\b(?:DEV(?:\.|\s)+COMISION(?:ES)?|PAGO A PROVEEDOR DEVUELTO)\b/u', $texto)) {
            $credito['tipo'] = 'Movimientos Revertidos';
            $credito['observaciones'] = 'Devolución de un pago o comisión clasificada como movimiento revertido.';
            continue;
        }
        if (preg_match('/\b(?:DEV(?:\.|\s)+TRANSFERENCIA|DEVOLUCION(?:\s+DE)?\s+TRANSFERENCIA)\b/u', $texto)) {
            $credito['tipo'] = 'Movimientos Revertidos';
            $credito['observaciones'] = 'Devolución de transferencia clasificada como movimiento revertido.';
            continue;
        }
        if (strpos($texto, 'ACREDITACION DE PLAZO FIJO') !== false) {
            $credito['tipo'] = 'Liberación de fondos';
            $credito['observaciones'] = 'Acreditación de plazo fijo clasificada como liberación de fondos.';
            continue;
        }
        if (preg_match('/\bREINTEGROS?\b/u', $texto)) {
            $credito['tipo'] = 'Reintegro';
            $credito['observaciones'] = 'Reintegro identificado en el concepto bancario.';
            continue;
        }
        if (preg_match('/\b(INTERES|INTERESES|RENDIMIENTO)\b/u', $texto)) {
            $credito['tipo'] = 'Otros ingresos';
            $credito['observaciones'] = 'Interés identificado en el concepto bancario y clasificado como otros ingresos.';
            continue;
        }
    }
    unset($credito);
}

function ingresos_i_2027_tokens_identificador_cliente($texto)
{
    $texto = ingresos_i_2027_normalizar($texto);
    preg_match_all('/(?<![A-Z0-9])[VEJ]\d{9}(?!\d)/u', $texto, $identificadores);
    preg_match_all('/(?<!\d)\d{10}(?!\d)/', $texto, $telefonos);

    return array_values(array_unique(array_merge($identificadores[0], $telefonos[0])));
}

function ingresos_i_2027_clasificar_por_cliente_bancario(&$creditos, $recibos, $clientesAsfalto, $perfilesClientes)
{
    $perfiles = array();
    $registrarPerfil = function ($tipo, $cliente, $material = '') use (&$perfiles) {
        $cliente = trim((string) $cliente);
        if ($cliente === '' || !in_array($tipo, array('Agregados', 'Concreto', 'Asfalto'), true)) {
            return;
        }
        $clienteNormalizado = ingresos_i_2027_normalizar($cliente);
        $material = trim((string) $material);
        $clave = $tipo . '|' . $clienteNormalizado . '|' . ingresos_i_2027_normalizar($material);
        if (!isset($perfiles[$clave])) {
            $perfiles[$clave] = array(
                'tipo' => $tipo,
                'cliente' => $cliente,
                'material' => $material,
            );
        }
    };
    foreach ($recibos as $recibo) {
        $registrarPerfil($recibo['tipo'] ?? '', $recibo['cliente'] ?? '', $recibo['material'] ?? '');
    }
    foreach ($perfilesClientes as $perfil) {
        $registrarPerfil($perfil['tipo'] ?? '', $perfil['cliente'] ?? '', $perfil['material'] ?? '');
    }
    foreach ($clientesAsfalto as $cliente) {
        $registrarPerfil('Asfalto', $cliente);
    }
    $estadosConCruce = array(
        'Cruce único',
        'Cruce manual',
        'Cruce agrupado',
        'Cruce por referencia',
        'Pago parcial',
        'Cliente identificado; despacho pendiente',
    );
    $perfilesPorIdentificador = array(
        'J405262729' => array(
            'tipo' => 'Agregados',
            'cliente' => 'INTERCONCRETO',
            'material' => 'PIEDRA PICADA',
        ),
    );
    foreach ($creditos as &$credito) {
        if (($credito['tipo'] ?? '') !== '' || !empty($credito['ajuste_manual'])) {
            continue;
        }
        $tokens = ingresos_i_2027_tokens_identificador_cliente(
            (string) ($credito['referencia'] ?? '') . ' ' . (string) ($credito['descripcion'] ?? '')
        );
        foreach ($tokens as $token) {
            if (!isset($perfilesPorIdentificador[$token])) {
                continue;
            }
            $perfil = $perfilesPorIdentificador[$token];
            $credito['tipo'] = $perfil['tipo'];
            $credito['cliente'] = $perfil['cliente'];
            $credito['material'] = $perfil['material'];
            $credito['estado_cruce'] = 'Cliente identificado; despacho pendiente';
            $credito['observaciones'] = 'El RIF ' . $token
                . ' coincide con INTER CONCRETO C.A. y con el cliente INTERCONCRETO de la Macro de Agregados; '
                . 'el despacho específico queda pendiente de confirmar.';
            break;
        }
    }
    unset($credito);

    foreach ($creditos as $credito) {
        if (in_array($credito['tipo'] ?? '', array('Agregados', 'Concreto', 'Asfalto'), true)
            && trim((string) ($credito['cliente'] ?? '')) !== ''
            && in_array($credito['estado_cruce'] ?? '', $estadosConCruce, true)) {
            $registrarPerfil($credito['tipo'], $credito['cliente'], $credito['material'] ?? '');
        }
    }

    $tokensCliente = array();
    $prefijosCliente = array();
    $prefijosTokenCliente = array();
    foreach ($perfiles as $clave => $perfil) {
        $compacto = preg_replace('/[^A-Z0-9]/', '', ingresos_i_2027_normalizar($perfil['cliente']));
        if (strlen($compacto) >= 8) {
            $prefijosCliente[substr($compacto, 0, 8)][$clave] = true;
        }
        $palabras = preg_split('/[^A-Z0-9]+/', ingresos_i_2027_normalizar($perfil['cliente']), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($palabras as $palabra) {
            if (strlen($palabra) >= 6) {
                $tokensCliente[$palabra][$clave] = true;
            }
            if (strlen($palabra) >= 8) {
                $prefijosTokenCliente[substr($palabra, 0, 8)][$clave] = true;
            }
        }
    }

    $perfilesPorCuenta = array();
    foreach ($creditos as $credito) {
        if (!in_array($credito['tipo'] ?? '', array('Agregados', 'Concreto', 'Asfalto'), true)
            || trim((string) ($credito['cliente'] ?? '')) === ''
            || !in_array($credito['estado_cruce'] ?? '', $estadosConCruce, true)) {
            continue;
        }
        $clavePerfil = $credito['tipo'] . '|'
            . ingresos_i_2027_normalizar($credito['cliente']) . '|'
            . ingresos_i_2027_normalizar($credito['material'] ?? '');
        $texto = ingresos_i_2027_normalizar($credito['descripcion'] ?? '');
        foreach (ingresos_i_2027_tokens_identificador_cliente($texto) as $token) {
            $perfilesPorCuenta[$token][$clavePerfil] = true;
        }
    }

    foreach ($creditos as &$credito) {
        if (($credito['tipo'] ?? '') !== '' || !empty($credito['ajuste_manual'])) {
            continue;
        }
        $texto = ingresos_i_2027_normalizar(
            (string) ($credito['referencia'] ?? '') . ' ' . (string) ($credito['descripcion'] ?? '')
        );
        $compactoTexto = preg_replace('/[^A-Z0-9]/', '', $texto);
        $perfilesCoincidentes = array();
        foreach (ingresos_i_2027_tokens_identificador_cliente($credito['descripcion'] ?? '') as $token) {
            if (isset($perfilesPorCuenta[$token]) && count($perfilesPorCuenta[$token]) === 1) {
                $clave = key($perfilesPorCuenta[$token]);
                $perfilesCoincidentes[$clave] = 'cuenta';
            }
        }
        if (count($perfilesCoincidentes) > 1) {
            continue;
        }
        if (count($perfilesCoincidentes) === 0) {
            $perfilesCoincidentes = array();
            foreach ($perfiles as $clave => $perfil) {
                $compactoCliente = preg_replace('/[^A-Z0-9]/', '', ingresos_i_2027_normalizar($perfil['cliente']));
                if (strlen($compactoCliente) >= 7 && strpos($compactoTexto, $compactoCliente) !== false) {
                    $perfilesCoincidentes[$clave] = 'nombre';
                    continue;
                }
                $prefijo = strlen($compactoCliente) >= 8 ? substr($compactoCliente, 0, 8) : '';
                if ($prefijo !== '' && isset($prefijosCliente[$prefijo])
                    && count($prefijosCliente[$prefijo]) === 1 && strpos($compactoTexto, $prefijo) !== false) {
                    $perfilesCoincidentes[key($prefijosCliente[$prefijo])] = 'nombre';
                    continue;
                }
                $palabras = preg_split('/[^A-Z0-9]+/', ingresos_i_2027_normalizar($perfil['cliente']), -1, PREG_SPLIT_NO_EMPTY);
                foreach ($palabras as $palabra) {
                    if (isset($tokensCliente[$palabra]) && count($tokensCliente[$palabra]) === 1
                        && strpos($compactoTexto, $palabra) !== false) {
                        $perfilesCoincidentes[$clave] = 'nombre';
                        break;
                    }
                    $prefijoToken = strlen($palabra) >= 8 ? substr($palabra, 0, 8) : '';
                    if ($prefijoToken !== '' && isset($prefijosTokenCliente[$prefijoToken])
                        && count($prefijosTokenCliente[$prefijoToken]) === 1
                        && strpos($compactoTexto, $prefijoToken) !== false) {
                        $perfilesCoincidentes[key($prefijosTokenCliente[$prefijoToken])] = 'nombre';
                        break;
                    }
                }
            }
        }
        if (count($perfilesCoincidentes) !== 1) {
            continue;
        }

        $clavePerfil = key($perfilesCoincidentes);
        $perfil = $perfiles[$clavePerfil];
        $credito['tipo'] = $perfil['tipo'];
        $credito['cliente'] = $perfil['cliente'];
        $credito['material'] = $perfil['material'];
        $credito['estado_cruce'] = 'Cliente identificado; despacho pendiente';
        $credito['observaciones'] = $perfilesCoincidentes[$clavePerfil] === 'cuenta'
            ? 'La cuenta de origen coincide con un depósito previamente conciliado con ' . $perfil['cliente']
                . '; se clasificó por rubro y queda pendiente asignar el despacho.'
            : 'El nombre del cliente coincide con registros de ' . $perfil['tipo'] . ' de ' . $perfil['cliente']
                . '; queda pendiente asignar el despacho específico.';
    }
    unset($credito);
}

function ingresos_i_2027_aplicar_interes_y_asfalto(&$creditos, $clientesAsfalto)
{
    ingresos_i_2027_clasificar_movimientos_concepto($creditos);
    foreach ($creditos as &$credito) {
        if ($credito['tipo'] !== '') {
            continue;
        }
        $texto = ingresos_i_2027_normalizar($credito['referencia'] . ' ' . $credito['descripcion']);

        $coincidencias = array();
        foreach ($clientesAsfalto as $clave => $cliente) {
            $claveLimpia = trim(preg_replace('/[^A-Z0-9]+/', ' ', $clave));
            if (strlen($claveLimpia) >= 7 && strpos($texto, $claveLimpia) !== false) {
                $coincidencias[$clave] = $cliente;
            }
        }
        if (count($coincidencias) === 1) {
            $credito['tipo'] = 'Asfalto';
            $credito['cliente'] = reset($coincidencias);
            $credito['observaciones'] = 'El cliente figura en la Macro de Asfalto; no hay un registro de cobro que permita confirmar el cruce.';
            continue;
        }

        if (preg_match('/\bTDY\s+RECIB\b/u', $texto) === 1) {
            $credito['tipo'] = 'Por definir';
            $credito['estado_cruce'] = 'Identidad pendiente';
            $credito['observaciones'] = 'Transferencia recibida de un banco tercero; la descripción solo identifica un teléfono y no coincide con un cliente o cobro registrado.';
            continue;
        }

        $credito['tipo'] = 'Otros ingresos';
        if ($credito['estado_cruce'] === 'Cruce ambiguo') {
            $credito['observaciones'] .= ' El depósito bancario se cuenta; requiere asignación manual del cliente.';
        } else {
            $credito['observaciones'] = 'Crédito bancario sin cruce único con cobros de concreto/agregados ni cliente de asfalto.';
        }
    }
    unset($credito);
}

function ingresos_i_2027_armar_reporte($desde, $hasta)
{
    $conexion = (new cone())->connect();
    $perfilesClientes = array();
    $recibos = ingresos_i_2027_cargar_recibos_modulo($conexion, $desde, $hasta, $perfilesClientes);
    list($creditos, $debitos) = ingresos_i_2027_cargar_movimientos_bancarios($desde, $hasta);
    ingresos_i_2027_clasificar_intercuentas($creditos, $debitos);
    $ajustes = ingresos_i_2027_leer_ajustes();

    $avisos = array();
    try {
        $clientesAsfalto = ingresos_i_2027_cargar_clientes_asfalto();
    } catch (Throwable $error) {
        $clientesAsfalto = array();
        $avisos[] = $error->getMessage();
    }

    $fechasTasa = array();
    foreach ($creditos as $credito) {
        $fechasTasa[] = $credito['fecha'];
    }
    foreach ($recibos as $recibo) {
        if ($recibo['tasa'] === null && $recibo['monto_bs'] !== null) {
            $fechasTasa[] = $recibo['fecha'];
        }
    }
    $tasas = array();
    if (!empty($fechasTasa)) {
        $fechasTasa = array_values(array_unique($fechasTasa));
        $fechasSinTasa = array();
        foreach (array_chunk($fechasTasa, 6) as $grupoFechas) {
            $consultaTasas = ingresos_i_2027_consultar_tasas($grupoFechas);
            $tasas = array_merge($tasas, $consultaTasas['tasas']);
            $fechasSinTasa = array_merge($fechasSinTasa, $consultaTasas['sin_tasa']);
        }
        if (!empty($fechasSinTasa)) {
            $avisos[] = 'No hay tasa histórica oficial disponible para ' . count(array_unique($fechasSinTasa))
                . ' fecha(s); esas conversiones se muestran como —.';
        }
    }

    ingresos_i_2027_aplicar_ajustes_banco($creditos, $ajustes);
    ingresos_i_2027_clasificar_movimientos_concepto($creditos);
    ingresos_i_2027_relacionar_recibos($creditos, $recibos, $tasas, $ajustes);
    ingresos_i_2027_clasificar_por_cliente_bancario($creditos, $recibos, $clientesAsfalto, $perfilesClientes);
    ingresos_i_2027_aplicar_interes_y_asfalto($creditos, $clientesAsfalto);

    $filas = array();
    $opcionesBanco = array();
    foreach ($creditos as $credito) {
        $tasa = isset($tasas[$credito['fecha']]) && is_numeric($tasas[$credito['fecha']])
            ? (float) $tasas[$credito['fecha']]
            : (isset($credito['tasa_fuente']) && is_numeric($credito['tasa_fuente'])
                ? (float) $credito['tasa_fuente']
                : null);
        $credito['tasa'] = $tasa;
        $credito['monto_usd'] = $tasa !== null && $tasa > 0
            ? round($credito['monto_bs'] / $tasa, 2)
            : (isset($credito['monto_usd_fuente']) ? $credito['monto_usd_fuente'] : null);
        if (isset($credito['monto_usd_aplicado']) && is_numeric($credito['monto_usd_aplicado'])
            && $credito['monto_usd'] !== null) {
            $credito['monto_usd_aplicado'] = round(min(
                max((float) $credito['monto_usd_aplicado'], 0),
                (float) $credito['monto_usd']
            ), 2);
            $excedenteUsd = round((float) $credito['monto_usd'] - $credito['monto_usd_aplicado'], 2);
            if ($excedenteUsd > 0.02) {
                $credito['monto_usd_excedente'] = $excedenteUsd;
            } else {
                unset($credito['monto_usd_aplicado']);
            }
        }
        $opcionesBanco[] = array(
            'id' => $credito['id'],
            'fecha' => $credito['fecha'],
            'referencia' => $credito['referencia'],
            'descripcion' => $credito['descripcion'],
            'monto_bs' => $credito['monto_bs'],
            'monto_usd' => $credito['monto_usd'],
            'banco' => $credito['banco'],
            'tipo' => $credito['tipo'],
            'estado_cruce' => $credito['estado_cruce'],
            'relacionado_con_id' => $credito['relacionado_con_id'] ?? '',
        );
        $credito['observaciones'] = trim($credito['observaciones']);
        unset($credito['monto_firmado'], $credito['fuente'], $credito['tasa_fuente'], $credito['monto_usd_fuente']);
        $filas[] = $credito;
    }
    foreach ($recibos as $recibo) {
        if (!empty($recibo['incluido'])) {
            continue;
        }
        if ($recibo['monto_bs'] !== null && $recibo['tasa'] === null
            && isset($tasas[$recibo['fecha']]) && (float) $tasas[$recibo['fecha']] > 0) {
            $recibo['tasa'] = (float) $tasas[$recibo['fecha']];
            if ($recibo['monto_usd'] === null) {
                $recibo['monto_usd'] = round($recibo['monto_bs'] / $recibo['tasa'], 2);
            }
        }
        unset($recibo['incluido'], $recibo['fuente'], $recibo['banco'], $recibo['confirmado_no_bancario'], $recibo['excluido_manual']);
        $filas[] = $recibo;
    }

    usort($filas, function ($filaA, $filaB) {
        $ordenFecha = strcmp($filaB['fecha'], $filaA['fecha']);
        return $ordenFecha !== 0 ? $ordenFecha : strcasecmp($filaA['banco'] ?? '', $filaB['banco'] ?? '');
    });

    $tasasPorTipo = array();
    $totalBsOperativo = 0.0;
    $totalUsdOperativo = 0.0;
    $totalBsIntercuentas = 0.0;
    $totalUsdIntercuentas = 0.0;
    foreach ($filas as $fila) {
        $esIntercuentas = $fila['tipo'] === 'Ingreso intercuentas';
        if ($esIntercuentas && !empty($fila['incluido_en_total'])) {
            $totalBsIntercuentas += (float) ingresos_i_2027_monto_aplicado($fila, 'bs');
            $totalUsdIntercuentas += (float) ingresos_i_2027_monto_aplicado($fila, 'usd');
            continue;
        }
        if (empty($fila['incluido_en_total'])) {
            continue;
        }
        $totalBsOperativo += (float) ingresos_i_2027_monto_aplicado($fila, 'bs');
        $totalUsdOperativo += (float) ingresos_i_2027_monto_aplicado($fila, 'usd');
        if (!isset($tasasPorTipo[$fila['tipo']])) {
            $tasasPorTipo[$fila['tipo']] = array('filas' => 0, 'monto_bs' => 0.0, 'monto_usd' => 0.0);
        }
        $tasasPorTipo[$fila['tipo']]['filas']++;
        $tasasPorTipo[$fila['tipo']]['monto_bs'] += (float) ingresos_i_2027_monto_aplicado($fila, 'bs');
        $tasasPorTipo[$fila['tipo']]['monto_usd'] += (float) ingresos_i_2027_monto_aplicado($fila, 'usd');
    }

    return array(
        'filas' => $filas,
        'opciones_banco' => $opcionesBanco,
        'resumen' => array(
            'monto_bs_operativo' => $totalBsOperativo,
            'monto_usd_operativo' => $totalUsdOperativo,
            'monto_bs_intercuentas' => $totalBsIntercuentas,
            'monto_usd_intercuentas' => $totalUsdIntercuentas,
            'por_tipo' => $tasasPorTipo,
        ),
        'avisos' => $avisos,
    );
}
