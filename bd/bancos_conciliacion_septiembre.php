<?php

require_once __DIR__ . '/bancos_conciliacion_agosto.php';

function bancos_septiembre_configuracion()
{
    return array(
        'banesco' => array('nombre' => 'Banesco', 'hoja' => 'BANESCO', 'archivo' => 'ESTADO DE CUENTA BANESCO SEPTIEMBRE.pdf', 'formato' => 'banesco_pdf'),
        'banplus' => array('nombre' => 'Banplus', 'hoja' => 'BANPLUS', 'archivo' => 'MOVIMIENTOS SEPTIEMBRE BANPLUS.pdf', 'formato' => 'banplus_pdf'),
        'bancamiga' => array('nombre' => 'Bancamiga', 'hoja' => 'BANCAMIGA', 'archivo' => 'ESTADO DE CUENTA BANCAMIGA SEPTIEMBRE.pdf', 'formato' => 'columnas_pdf'),
        'plaza' => array('nombre' => 'Plaza', 'hoja' => 'PLAZA', 'archivo' => 'ESTADO DE CUENTA PLAZA SEPTIEMBRE.pdf', 'formato' => 'columnas_pdf'),
        'venezuela' => array('nombre' => 'Venezuela', 'hoja' => 'VENEZUELA', 'archivo' => '2026-11-24-EstadoDeCuenta.pdf', 'formato' => 'venezuela_pdf'),
        '100x100_tarjeta' => array('nombre' => '100% Banco · Tarjeta', 'hoja' => '100X100TAR', 'archivo' => '', 'formato' => 'sin_estado'),
        '100x100_transferencia' => array('nombre' => '100% Banco · Transferencias', 'hoja' => '100X100', 'archivo' => '', 'formato' => 'sin_estado'),
        'venezuela_linda' => array('nombre' => 'Venezuela · Linda', 'hoja' => 'VENEZUELA LINDA', 'archivo' => '', 'formato' => 'sin_estado'),
        'venezuela_jv' => array('nombre' => 'Venezuela · JV', 'hoja' => 'VENEZUELA JV', 'archivo' => '', 'formato' => 'sin_estado'),
        'provincial_andrea' => array('nombre' => 'Provincial · Andrea', 'hoja' => 'PROVINCIAL ANDREA', 'archivo' => '', 'formato' => 'sin_estado'),
    );
}

function bancos_septiembre_cargar_libro($libro, $configuracion)
{
    $hoja = $libro->getSheetByName($configuracion['hoja']);
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la pestaña ' . $configuracion['hoja'] . ' en BANCOS SEPTIEMBRE 2026.');
    }

    foreach (array('A' => 'FECHA', 'B' => 'REFERENCIA', 'C' => 'DESCRIPCION', 'D' => 'MONTO') as $columna => $encabezado) {
        if (strtoupper(trim((string) $hoja->getCell($columna . '1')->getValue())) !== $encabezado) {
            throw new RuntimeException('La estructura de la pestaña ' . $configuracion['hoja'] . ' no coincide con la esperada.');
        }
    }

    $registros = array();
    for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
        $fecha = bancos_agosto_fecha($hoja->getCell('A' . $fila)->getValue());
        $monto = $hoja->getCell('D' . $fila)->getCalculatedValue();
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-09' || !is_numeric($monto) || (float) $monto <= 0) {
            continue;
        }

        $descripcion = trim((string) $hoja->getCell('C' . $fila)->getValue());
        $referencia = trim((string) $hoja->getCell('B' . $fila)->getValue(), " \t\n\r\0\x0B'");
        $registros[] = array(
            'fecha' => $fecha,
            'referencia' => $referencia,
            'descripcion' => $descripcion,
            'monto' => round((float) $monto, 2),
            'tipo' => trim((string) $hoja->getCell('G' . $fila)->getValue()),
            'cliente' => trim((string) $hoja->getCell('H' . $fila)->getValue()),
            'fila' => $fila,
        );
    }

    return $registros;
}

function bancos_septiembre_cargar_pdf($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de estados de cuenta PDF.');
    }

    $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    if ($configuracion['formato'] === 'banesco_pdf') {
        return bancos_septiembre_cargar_banesco_pdf($documento, $configuracion);
    }
    if ($configuracion['formato'] === 'banplus_pdf') {
        return bancos_septiembre_cargar_banplus_pdf($documento, $configuracion);
    }
    if ($configuracion['formato'] === 'venezuela_pdf') {
        return bancos_septiembre_cargar_venezuela_pdf($documento, $configuracion);
    }

    return bancos_septiembre_cargar_columnas_pdf($documento, $configuracion);
}

function bancos_septiembre_cargar_banesco_pdf($documento, $configuracion)
{
    $registros = array();
    $fechas = array();
    foreach ($documento->getPages() as $pagina) {
        foreach (preg_split('/\R/u', str_replace("\0", '', $pagina->getText())) as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (!preg_match('/^(\\d{2}\\/09\\/2026)\\s*(.*?)\\s+(-?\\d[\\d.]*,\\d{2})$/u', $linea, $fila)) {
                continue;
            }

            $fecha = bancos_agosto_fecha($fila[1]);
            $monto = bancos_conciliacion_monto_es($fila[3]);
            if ($fecha === null || $monto === null) {
                continue;
            }
            $fechas[] = $fecha;
            if (abs($monto) < 0.005) {
                continue;
            }

            $detalle = trim($fila[2]);
            $referencia = preg_match('/^(\\d{6,})/u', $detalle, $referenciaEncontrada)
                ? $referenciaEncontrada[1]
                : '';
            $descripcion = trim(preg_replace('/^\\d{6,}/u', '', $detalle));
            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => $referencia,
                'descripcion' => $descripcion !== '' ? $descripcion : 'Movimiento bancario',
                'debito' => $monto < 0 ? round(abs($monto), 2) : 0.0,
                'credito' => $monto > 0 ? round($monto, 2) : 0.0,
                'saldo' => null,
                'fila' => 'PDF',
            );
        }
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron créditos de septiembre en el estado de Banesco.');
    }

    return array('movimientos' => $registros, 'desde' => min($fechas), 'hasta' => max($fechas), 'fuente_pdf' => true);
}

function bancos_septiembre_cargar_banplus_pdf($documento, $configuracion)
{
    $texto = str_replace("\0", '', $documento->getText());
    if (!preg_match('/Saldo Inicial\\s*([\\d.]+,\\d{2})/iu', $texto, $saldoInicialEncontrado)) {
        throw new RuntimeException('No se pudo leer el saldo inicial del estado de Banplus.');
    }
    if (!preg_match('/Saldo Final del Período\\s*([\\d.]+,\\d{2})/iu', $texto, $saldoFinalEncontrado)) {
        throw new RuntimeException('No se pudo leer el saldo final del estado de Banplus.');
    }

    $saldoAnterior = bancos_conciliacion_monto_es($saldoInicialEncontrado[1]);
    $saldoInicial = $saldoAnterior;
    $saldoFinalEsperado = bancos_conciliacion_monto_es($saldoFinalEncontrado[1]);
    $registros = array();
    $fechas = array();
    $totalCreditos = 0.0;
    $totalDebitos = 0.0;
    foreach ($documento->getPages() as $pagina) {
        $lineas = preg_split('/\R/u', str_replace("\0", '', $pagina->getText()));
        for ($indiceLinea = 0; $indiceLinea < count($lineas); $indiceLinea++) {
            $linea = $lineas[$indiceLinea];
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (preg_match('/^(\\d{2}\\/\\d{2}\\/2026)\\s*(.*)$/u', $linea, $fila)) {
                $fechaTexto = $fila[1];
                $detalle = trim($fila[2]);
            } elseif (preg_match('/^2026(\\d{2})(\\d{2})\\d{4}$/u', $linea, $fechaCompacta)) {
                $fechaTexto = $fechaCompacta[1] . '/' . $fechaCompacta[2] . '/2026';
                $detalle = '';
            } else {
                continue;
            }

            if ($detalle === '') {
                for ($siguiente = $indiceLinea + 1; $siguiente < count($lineas); $siguiente++) {
                    $continuacion = trim(preg_replace('/\s+/u', ' ', $lineas[$siguiente]));
                    if ($continuacion === '' || preg_match('/^(Estado de Cuenta|Pagina\\d|Descripción\\s|Vienen\\s)/iu', $continuacion)) {
                        break;
                    }
                    if (preg_match('/^\\d{2}\\/\\d{2}\\/2026/u', $continuacion)
                        || preg_match('/^2026\\d{8}$/u', $continuacion)) {
                        break;
                    }
                    $detalle .= ' ' . $continuacion;
                    $indiceLinea = $siguiente;
                }
            }

            $fecha = bancos_agosto_fecha($fechaTexto);
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-09') {
                continue;
            }
            preg_match_all('/-?\\d[\\d.]*,\\d{2}/u', $detalle, $montos);
            if (count($montos[0]) < 2) {
                continue;
            }

            $importe = abs((float) bancos_conciliacion_monto_es($montos[0][count($montos[0]) - 2]));
            $saldo = bancos_conciliacion_monto_es($montos[0][count($montos[0]) - 1]);
            if ($saldo === null || $importe <= 0) {
                continue;
            }

            $variacion = round($saldo - $saldoAnterior, 2);
            $saldoAnterior = $saldo;
            $fechas[] = $fecha;
            if (abs($variacion) < 0.005) {
                continue;
            }
            $detalle = preg_replace('/\\s+-?\\d[\\d.]*,\\d{2}\\s+[\\d.]*,\\d{2}$/u', '', $detalle);
            $referencia = preg_match('/^\\s*(\\d{6,})/u', $detalle, $referenciaEncontrada)
                ? $referenciaEncontrada[1]
                : '';
            $debito = $variacion < 0 ? $importe : 0.0;
            $credito = $variacion > 0 ? $importe : 0.0;
            $totalDebitos += $debito;
            $totalCreditos += $credito;
            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => $referencia,
                'descripcion' => trim($detalle),
                'debito' => $debito,
                'credito' => $credito,
                'saldo' => round($saldo, 2),
                'fila' => 'PDF',
            );
        }
    }

    $variacionEsperada = round($saldoFinalEsperado - $saldoInicial, 2);
    if (count($registros) === 0 || count($fechas) === 0
        || abs(round($saldoAnterior - $saldoFinalEsperado, 2)) > 0.01
        || abs(round($totalCreditos - $totalDebitos - $variacionEsperada, 2)) > 0.01) {
        throw new RuntimeException('Los movimientos extraídos del estado de Banplus no cuadran con su saldo final.');
    }

    return array('movimientos' => $registros, 'desde' => min($fechas), 'hasta' => max($fechas), 'fuente_pdf' => true);
}

function bancos_septiembre_cargar_columnas_pdf($documento, $configuracion)
{
    $registros = array();
    $fechas = array();
    foreach ($documento->getPages() as $pagina) {
        foreach (preg_split('/\R/u', str_replace("\0", '', $pagina->getText())) as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (!preg_match('/^(\\d{2}[\\/-]09[\\/-]2026)\\s*(.+)$/u', $linea, $fila)) {
                continue;
            }

            $fecha = bancos_agosto_fecha($fila[1]);
            if ($fecha === null) {
                continue;
            }
            preg_match_all('/-?\\d[\\d.]*,\\d{2}/u', $fila[2], $montos);
            if (count($montos[0]) < 3) {
                continue;
            }

            $ultimos = array_slice($montos[0], -3);
            $debito = abs((float) bancos_conciliacion_monto_es($ultimos[0]));
            $credito = abs((float) bancos_conciliacion_monto_es($ultimos[1]));
            $saldo = bancos_conciliacion_monto_es($ultimos[2]);
            if ($debito < 0.005 && $credito < 0.005) {
                continue;
            }
            $fechas[] = $fecha;

            $detalle = preg_replace('/\\s+-?\\d[\\d.]*,\\d{2}\\s+-?\\d[\\d.]*,\\d{2}\\s+-?\\d[\\d.]*,\\d{2}$/u', '', $fila[2]);
            $referencia = preg_match('/^\\s*(\\d{6,})/u', $detalle, $referenciaEncontrada)
                ? $referenciaEncontrada[1]
                : '';
            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => $referencia,
                'descripcion' => trim($detalle),
                'debito' => round($debito, 2),
                'credito' => round($credito, 2),
                'saldo' => $saldo,
                'fila' => 'PDF',
            );
        }
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron créditos de septiembre en el estado de ' . $configuracion['nombre'] . '.');
    }

    return array('movimientos' => $registros, 'desde' => min($fechas), 'hasta' => max($fechas), 'fuente_pdf' => true);
}

function bancos_septiembre_cargar_venezuela_pdf($documento, $configuracion)
{
    $texto = str_replace("\0", '', $documento->getText());
    preg_match_all('/(\\d{2}\\/\\d{2}\\/2026)/u', $texto, $fechasEncontradas, PREG_OFFSET_CAPTURE);
    if (count($fechasEncontradas[0]) === 0) {
        throw new RuntimeException('No se reconocieron fechas de movimientos en el estado de Venezuela.');
    }

    $registros = array();
    $fechas = array();
    foreach ($fechasEncontradas[0] as $indice => $fechaEncontrada) {
        $fecha = bancos_agosto_fecha($fechaEncontrada[0]);
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-09') {
            continue;
        }
        $inicio = $fechaEncontrada[1] + strlen($fechaEncontrada[0]);
        $fin = isset($fechasEncontradas[0][$indice + 1])
            ? $fechasEncontradas[0][$indice + 1][1]
            : strlen($texto);
        $segmento = trim(substr($texto, $inicio, $fin - $inicio));
        if (strpos($segmento, 'NC') === false && strpos($segmento, 'ND') === false) {
            continue;
        }

        preg_match_all('/-?\\d[\\d.]*,\\d{2}/u', $segmento, $montos);
        if (count($montos[0]) < 3) {
            continue;
        }
        $ultimos = array_slice($montos[0], -3);
        $debito = abs((float) bancos_conciliacion_monto_es($ultimos[0]));
        $credito = abs((float) bancos_conciliacion_monto_es($ultimos[1]));
        $saldo = bancos_conciliacion_monto_es($ultimos[2]);
        if ($saldo === null || ($debito < 0.005 && $credito < 0.005)) {
            continue;
        }

        $esNotaCredito = strpos($segmento, 'NC') !== false && $credito >= 0.005;
        $esNotaDebito = strpos($segmento, 'ND') !== false && $debito >= 0.005;
        $fechas[] = $fecha;
        if (!$esNotaCredito && !$esNotaDebito) {
            continue;
        }
        $registros[] = array(
            'fecha' => $fecha,
            'referencia' => '',
            'descripcion' => $esNotaCredito && $esNotaDebito
                ? 'Notas de débito y crédito'
                : ($esNotaDebito ? 'Nota de débito' : 'Nota de crédito'),
            'debito' => $esNotaDebito ? round($debito, 2) : 0.0,
            'credito' => $esNotaCredito ? round($credito, 2) : 0.0,
            'saldo' => round($saldo, 2),
            'fila' => 'PDF',
        );
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron créditos de septiembre en el estado de Venezuela.');
    }

    return array('movimientos' => $registros, 'desde' => min($fechas), 'hasta' => max($fechas), 'fuente_pdf' => true);
}

function bancos_septiembre_cargar_estado($ruta, $configuracion)
{
    if ($configuracion['formato'] === 'sin_estado') {
        return null;
    }
    return bancos_septiembre_cargar_pdf($ruta, $configuracion);
}

function bancos_septiembre_reconciliar($libro, $estado, $claveBanco = '')
{
    $filas = bancos_julio_reconciliar($libro, $estado);
    if ($claveBanco !== 'plaza') {
        return $filas;
    }

    $soloLibro = array();
    $soloEstado = array();
    foreach ($filas as $indice => $fila) {
        if ($fila['estado'] === 'solo_libro') {
            $soloLibro[$indice] = $fila;
        } elseif ($fila['estado'] === 'solo_estado') {
            $soloEstado[$indice] = $fila;
        }
    }

    $parejas = array();
    $estadosEmparejados = array();
    foreach ($soloLibro as $indiceLibro => $filaLibro) {
        if (isset($parejas[$indiceLibro])) {
            continue;
        }
        $descripcionLibro = strtoupper(preg_replace('/\s+/u', ' ', trim($filaLibro['descripcion_libro'])));
        if ($descripcionLibro === '' || $filaLibro['monto_libro'] === null) {
            continue;
        }

        $candidatosEstado = array();
        foreach ($soloEstado as $indiceEstado => $filaEstado) {
            if (isset($estadosEmparejados[$indiceEstado])) {
                continue;
            }
            $descripcionEstado = strtoupper(preg_replace('/\s+/u', ' ', trim($filaEstado['descripcion_estado'])));
            $dias = abs((int) ((strtotime($filaLibro['fecha_libro']) - strtotime($filaEstado['fecha_estado'])) / 86400));
            if ($descripcionLibro === $descripcionEstado
                && round((float) $filaLibro['monto_libro'], 2) === round((float) $filaEstado['monto_estado'], 2)
                && $dias === 2) {
                $candidatosEstado[$indiceEstado] = $filaEstado;
            }
        }
        if (count($candidatosEstado) !== 1) {
            continue;
        }

        $indiceEstado = key($candidatosEstado);
        $filaEstado = reset($candidatosEstado);
        $candidatosLibro = array_filter($soloLibro, function ($otra, $otroIndice) use ($filaEstado, $descripcionLibro, $parejas) {
            if (isset($parejas[$otroIndice])) {
                return false;
            }
            $otraDescripcion = strtoupper(preg_replace('/\s+/u', ' ', trim($otra['descripcion_libro'])));
            $dias = abs((int) ((strtotime($otra['fecha_libro']) - strtotime($filaEstado['fecha_estado'])) / 86400));
            return $otroIndice !== null
                && $otraDescripcion === $descripcionLibro
                && round((float) $otra['monto_libro'], 2) === round((float) $filaEstado['monto_estado'], 2)
                && $dias === 2;
        }, ARRAY_FILTER_USE_BOTH);
        if (count($candidatosLibro) !== 1) {
            continue;
        }

        $parejas[$indiceLibro] = $indiceEstado;
        $estadosEmparejados[$indiceEstado] = true;
    }

    foreach ($parejas as $indiceLibro => $indiceEstado) {
        $filas[$indiceLibro]['estado'] = 'revisar_fecha';
        $filas[$indiceLibro]['fecha_estado'] = $soloEstado[$indiceEstado]['fecha_estado'];
        $filas[$indiceLibro]['monto_estado'] = $soloEstado[$indiceEstado]['monto_estado'];
        $filas[$indiceLibro]['descripcion_estado'] = $soloEstado[$indiceEstado]['descripcion_estado'];
        $filas[$indiceLibro]['referencia_estado'] = $soloEstado[$indiceEstado]['referencia_estado'];
        unset($filas[$indiceEstado]);
    }

    return array_values($filas);
}
