<?php

require_once __DIR__ . '/bancos_conciliacion_agosto.php';

function bancos_octubre_configuracion()
{
    return array(
        'banesco' => array('nombre' => 'Banesco', 'hoja' => 'BANESCO', 'archivo' => 'MOVIMIENTOS OCTUBRE BANESCO.pdf', 'formato' => 'banesco_pdf'),
        'banplus' => array('nombre' => 'Banplus', 'hoja' => 'BANPLUS', 'archivo' => 'MOVIMIENTOS OCTUBRE BANPLUS.pdf', 'formato' => 'banplus_pdf'),
        'bancamiga' => array('nombre' => 'Bancamiga', 'hoja' => 'BANCAMIGA', 'archivo' => 'ESTADO DE CUENTA BANCAMIGA OCTUBRE.pdf', 'formato' => 'columnas_pdf'),
        'plaza' => array('nombre' => 'Plaza', 'hoja' => 'PLAZA', 'archivo' => 'ESTADO DE CUENTA OCTUBRE PLAZA.pdf', 'formato' => 'columnas_pdf'),
        'venezuela' => array('nombre' => 'Venezuela', 'hoja' => 'VENEZUELA', 'archivo' => '2026-11-24-EstadoDeCuenta.pdf', 'formato' => 'venezuela_pdf'),
        '100x100_tarjeta' => array('nombre' => '100% Banco · Tarjeta', 'hoja' => '100X100TAR', 'archivo' => '', 'formato' => 'sin_estado'),
        '100x100_transferencia' => array('nombre' => '100% Banco · Transferencias', 'hoja' => '100X100', 'archivo' => '', 'formato' => 'sin_estado'),
        'venezuela_maria' => array('nombre' => 'Venezuela · María', 'hoja' => 'VENEZUELA MARIA', 'archivo' => 'MARIA VENEZUELA.xlsx', 'formato' => 'sin_estado'),
        'banplus_jv' => array('nombre' => 'Banplus · JV', 'hoja' => 'BANPLUS JV', 'archivo' => 'BANPLUS JV.pdf', 'formato' => 'banplus_pdf'),
        'venezuela_jv' => array('nombre' => 'Venezuela · JV', 'hoja' => 'VENEZUELA JV', 'archivo' => '', 'formato' => 'sin_estado'),
        'provincial_andrea' => array('nombre' => 'Provincial · Andrea', 'hoja' => 'PROVINCIAL ANDREA', 'archivo' => '', 'formato' => 'sin_estado'),
        'plaza_andrea' => array('nombre' => 'Plaza · Andrea', 'hoja' => 'PLAZA ANDREA ', 'archivo' => 'MOVIMIENTO BANCO PLAZA ANDREA OCTUBRE.xlsx', 'formato' => 'plaza_andrea_excel'),
    );
}

function bancos_octubre_cargar_libro($libro, $configuracion)
{
    $hoja = $libro->getSheetByName($configuracion['hoja']);
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la pestaña ' . $configuracion['hoja'] . ' en BANCOS OCTUBRE 2026.');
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
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-10' || !is_numeric($monto) || (float) $monto <= 0) {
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

function bancos_octubre_cargar_evidencia_venezuela_maria($ruta, $registrosLibro)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el documento MARIA VENEZUELA.xlsx.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $libro->getSheetByName('Hoja1');
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la pestaña Hoja1 en MARIA VENEZUELA.xlsx.');
    }

    $registrosDocumentados = array();
    foreach (array(2 => 'DEPOSITO 1', 3 => 'DEPOSITO 2') as $fila => $descripcionEsperada) {
        $descripcion = strtoupper(trim((string) $hoja->getCell('C' . $fila)->getValue()));
        $monto = $hoja->getCell('B' . $fila)->getCalculatedValue();
        if ($descripcion !== $descripcionEsperada || !is_numeric($monto) || (float) $monto <= 0) {
            throw new RuntimeException('Los depósitos de MARIA VENEZUELA.xlsx no coinciden con la estructura esperada.');
        }

        $registrosEncontrados = array_values(array_filter($registrosLibro, function ($registro) use ($fila, $monto) {
            return $registro['fila'] === $fila
                && (int) round($registro['monto'] * 100) === (int) round((float) $monto * 100);
        }));
        if (count($registrosEncontrados) !== 1) {
            throw new RuntimeException('Un depósito de MARIA VENEZUELA.xlsx no coincide de forma única con el libro de octubre.');
        }
        $registrosDocumentados[] = $registrosEncontrados[0];
    }

    $totalDocumento = $hoja->getCell('D2')->getCalculatedValue();
    $totalDepositos = round(array_sum(array_column($registrosDocumentados, 'monto')), 2);
    $fechasLibro = array_values(array_unique(array_column($registrosDocumentados, 'fecha')));
    if (!is_numeric($totalDocumento)
        || (int) round((float) $totalDocumento * 100) !== (int) round($totalDepositos * 100)
        || count($fechasLibro) !== 1) {
        throw new RuntimeException('El total o la fecha de los depósitos de María no coincide con los registros de octubre.');
    }

    return array(
        'registros' => $registrosDocumentados,
        'fecha_libro' => $fechasLibro[0],
        'monto' => $totalDepositos,
        'referencia' => 'MARIA VENEZUELA.xlsx',
        'descripcion' => 'El Excel suma Depósito 1 y Depósito 2 por Bs. '
            . number_format($totalDepositos, 2, ',', '.')
            . '. El documento no indica fecha de transacción; la fecha mostrada proviene del libro.',
    );
}

function bancos_octubre_cargar_pdf($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de estados de cuenta PDF.');
    }

    $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    if ($configuracion['formato'] === 'banesco_pdf') {
        return bancos_octubre_cargar_banesco_pdf($documento, $configuracion);
    }
    if ($configuracion['formato'] === 'banplus_pdf') {
        return bancos_octubre_cargar_banplus_pdf($documento, $configuracion);
    }
    if ($configuracion['formato'] === 'venezuela_pdf') {
        return bancos_octubre_cargar_venezuela_pdf($documento, $configuracion);
    }

    return bancos_octubre_cargar_columnas_pdf($documento, $configuracion);
}

function bancos_octubre_cargar_banesco_pdf($documento, $configuracion)
{
    $registros = array();
    $fechas = array();
    foreach ($documento->getPages() as $pagina) {
        foreach (preg_split('/\R/u', str_replace("\0", '', $pagina->getText())) as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (!preg_match('/^(\\d{2}\\/10\\/2026)\\s*(.*?)\\s+(-?\\d[\\d.]*,\\d{2})$/u', $linea, $fila)) {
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
        throw new RuntimeException('No se reconocieron movimientos de octubre en el estado de Banesco.');
    }

    return array('movimientos' => $registros, 'desde' => min($fechas), 'hasta' => max($fechas), 'fuente_pdf' => true);
}

function bancos_octubre_cargar_banplus_pdf($documento, $configuracion)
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
                $fechaExplicita = true;
            } elseif (preg_match('/^2026(\\d{2})(\\d{2})\\d{4}$/u', $linea, $fechaCompacta)) {
                $fechaTexto = $fechaCompacta[1] . '/' . $fechaCompacta[2] . '/2026';
                $detalle = '';
                $fechaExplicita = false;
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
                        || (!$fechaExplicita && preg_match('/^2026\\d{8}$/u', $continuacion))) {
                        break;
                    }
                    $detalle .= ' ' . $continuacion;
                    $indiceLinea = $siguiente;
                }
            }
            if ($fechaExplicita) {
                $detalle = trim($detalle);
                $detalle = preg_replace('/^2026\\d{8}\\s*/u', '', $detalle);
            }

            $fecha = bancos_agosto_fecha($fechaTexto);
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-10') {
                continue;
            }
            preg_match_all('/-?\\d[\\d.]*,\\d{2}-?/u', $detalle, $montos);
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
            $detalle = preg_replace('/\\s+-?\\d[\\d.]*,\\d{2}-?\\s+[\\d.]*,\\d{2}-?$/u', '', $detalle);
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

function bancos_octubre_cargar_columnas_pdf($documento, $configuracion)
{
    $registros = array();
    $fechas = array();
    foreach ($documento->getPages() as $pagina) {
        foreach (preg_split('/\R/u', str_replace("\0", '', $pagina->getText())) as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (!preg_match('/^(\\d{2}[\\/-]10[\\/-]2026)\\s*(.+)$/u', $linea, $fila)) {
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
        throw new RuntimeException('No se reconocieron créditos de octubre en el estado de ' . $configuracion['nombre'] . '.');
    }

    return array('movimientos' => $registros, 'desde' => min($fechas), 'hasta' => max($fechas), 'fuente_pdf' => true);
}

function bancos_octubre_cargar_plaza_andrea_excel($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $libro->getSheetByName('data');
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la pestaña data en el estado de Plaza · Andrea.');
    }

    $encabezados = array(
        'A' => 'FECHA',
        'B' => 'REFERENCIA',
        'C' => 'DESCRIPCION',
        'D' => 'TIPO',
        'E' => 'MONTO',
        'F' => 'SALDO',
    );
    foreach ($encabezados as $columna => $esperado) {
        $actual = strtoupper(strtr(trim((string) $hoja->getCell($columna . '1')->getValue()), array(
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
        )));
        if ($actual !== $esperado) {
            throw new RuntimeException('La estructura del estado de Plaza · Andrea no coincide con la esperada.');
        }
    }

    $registros = array();
    $fechas = array();
    $registrosVistos = array();
    $duplicadosOmitidos = 0;
    $marcaTiempoAnterior = null;
    for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
        $valorFecha = $hoja->getCell('A' . $fila)->getValue();
        $fechaOriginal = $valorFecha instanceof DateTimeInterface
            ? $valorFecha->format('d/m/Y H:i:s')
            : trim((string) $valorFecha);
        if ($fechaOriginal === '') {
            continue;
        }

        if ($valorFecha instanceof DateTimeInterface) {
            $fecha = $valorFecha->format('Y-m-d');
            $marcaTiempo = $valorFecha->getTimestamp();
        } elseif (is_numeric($valorFecha)) {
            $fecha = bancos_agosto_fecha($valorFecha);
            $marcaTiempo = $fecha === null ? false : strtotime($fecha);
        } elseif (preg_match('/^(\d{2}\/\d{2}\/2026)(?:\s+(\d{2}:\d{2}:\d{2}))?$/u', $fechaOriginal, $partesFecha)) {
            $fecha = bancos_agosto_fecha($partesFecha[1]);
            $hora = isset($partesFecha[2]) ? $partesFecha[2] : '00:00:00';
            $marcaTiempo = $fecha === null ? false : strtotime($fecha . ' ' . $hora);
        } else {
            $fecha = null;
            $marcaTiempo = false;
        }
        if ($fecha === null || $marcaTiempo === false || substr($fecha, 0, 7) !== '2026-10') {
            throw new RuntimeException('La fecha del estado de Plaza · Andrea no es válida en la fila ' . $fila . '.');
        }
        if ($marcaTiempoAnterior !== null && $marcaTiempo > $marcaTiempoAnterior) {
            throw new RuntimeException('Los movimientos del estado de Plaza · Andrea no están ordenados de más reciente a más antiguo.');
        }
        $marcaTiempoAnterior = $marcaTiempo;

        $referencia = trim((string) $hoja->getCell('B' . $fila)->getValue(), " \t\n\r\0\x0B'");
        $descripcion = trim((string) $hoja->getCell('C' . $fila)->getValue());
        $tipo = strtoupper(strtr(trim((string) $hoja->getCell('D' . $fila)->getValue()), array('É' => 'E', 'é' => 'e')));
        $monto = bancos_agosto_monto($hoja->getCell('E' . $fila)->getCalculatedValue());
        $saldo = bancos_agosto_monto($hoja->getCell('F' . $fila)->getCalculatedValue());
        if ($monto === null || $saldo === null || abs($monto) < 0.005
            || !in_array($tipo, array('CREDITO', 'DEBITO'), true)
            || ($tipo === 'CREDITO' && $monto < 0)
            || ($tipo === 'DEBITO' && $monto > 0)) {
            throw new RuntimeException('El monto, saldo o tipo del estado de Plaza · Andrea no es válido en la fila ' . $fila . '.');
        }

        $registro = array(
            'fecha' => $fecha,
            'referencia' => $referencia,
            'descripcion' => $descripcion,
            'debito' => $monto < 0 ? round(abs($monto), 2) : 0.0,
            'credito' => $monto > 0 ? round($monto, 2) : 0.0,
            'saldo' => round($saldo, 2),
            'fila' => $fila,
        );
        $firma = json_encode(array(
            $fechaOriginal,
            $referencia,
            $descripcion,
            $tipo,
            (int) round($monto * 100),
            (int) round($saldo * 100),
        ));
        if (isset($registrosVistos[$firma])) {
            $duplicadosOmitidos++;
            continue;
        }
        $registrosVistos[$firma] = true;
        $registros[] = $registro;
        $fechas[] = $fecha;
    }

    if (count($registros) === 0) {
        throw new RuntimeException('No se reconocieron movimientos de octubre en el estado de Plaza · Andrea.');
    }

    $movimientoMasAntiguo = $registros[count($registros) - 1];
    $saldoInicialInferido = round($movimientoMasAntiguo['saldo'] - $movimientoMasAntiguo['credito'] + $movimientoMasAntiguo['debito'], 2);
    $saldoFinal = $registros[0]['saldo'];
    $totalCreditos = round(array_sum(array_column($registros, 'credito')), 2);
    $totalDebitos = round(array_sum(array_column($registros, 'debito')), 2);
    if (abs(round($saldoInicialInferido + $totalCreditos - $totalDebitos - $saldoFinal, 2)) > 0.01) {
        throw new RuntimeException('Los movimientos extraídos del estado de Plaza · Andrea no cuadran con sus saldos inicial y final.');
    }

    return array(
        'movimientos' => $registros,
        'desde' => min($fechas),
        'hasta' => max($fechas),
        'fuente_pdf' => false,
        'duplicados_omitidos' => $duplicadosOmitidos,
    );
}

function bancos_octubre_cargar_venezuela_pdf($documento, $configuracion)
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
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-10') {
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

        $fechas[] = $fecha;
        $registros[] = array(
            'fecha' => $fecha,
            'referencia' => '',
            'descripcion' => $credito > 0.005 ? 'Nota de crédito' : 'Nota de débito',
            'debito' => round($debito, 2),
            'credito' => round($credito, 2),
            'saldo' => round($saldo, 2),
            'fila' => 'PDF',
        );
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron movimientos de octubre en el estado de Venezuela.');
    }

    return array('movimientos' => $registros, 'desde' => min($fechas), 'hasta' => max($fechas), 'fuente_pdf' => true);
}

function bancos_octubre_cargar_estado($ruta, $configuracion)
{
    if ($configuracion['formato'] === 'sin_estado') {
        return null;
    }
    if ($configuracion['formato'] === 'plaza_andrea_excel') {
        return bancos_octubre_cargar_plaza_andrea_excel($ruta, $configuracion);
    }
    return bancos_octubre_cargar_pdf($ruta, $configuracion);
}

function bancos_octubre_reconciliar($libro, $estado)
{
    $resultado = bancos_julio_reconciliar($libro, $estado);
    $soloLibro = array();
    $soloEstado = array();
    $final = array();

    foreach ($resultado as $fila) {
        if ($fila['estado'] === 'solo_libro') {
            $soloLibro[] = $fila;
        } elseif ($fila['estado'] === 'solo_estado') {
            $soloEstado[] = $fila;
        } else {
            $final[] = $fila;
        }
    }

    $consumidosLibro = array();
    $consumidosEstado = array();
    foreach ($soloEstado as $indiceEstado => $filaEstado) {
        $referenciaEstado = bancos_conciliacion_referencia_normalizada($filaEstado['referencia_estado']);
        if ($referenciaEstado === '') {
            continue;
        }

        $candidatosLibro = array();
        foreach ($soloLibro as $indiceLibro => $filaLibro) {
            if (!isset($consumidosLibro[$indiceLibro])
                && bancos_conciliacion_referencia_normalizada($filaLibro['referencia_libro']) === $referenciaEstado) {
                $candidatosLibro[] = $indiceLibro;
            }
        }
        if (count($candidatosLibro) !== 1) {
            continue;
        }

        $indiceLibro = $candidatosLibro[0];
        $referenciasEstado = array_filter($soloEstado, function ($otra, $indice) use ($consumidosEstado, $referenciaEstado) {
            return !isset($consumidosEstado[$indice])
                && bancos_conciliacion_referencia_normalizada($otra['referencia_estado']) === $referenciaEstado;
        }, ARRAY_FILTER_USE_BOTH);
        if (count($referenciasEstado) !== 1) {
            continue;
        }

        $tipo = round((float) $soloLibro[$indiceLibro]['monto_libro'], 2)
            === round((float) $filaEstado['monto_estado'], 2)
            ? 'revisar_fecha'
            : 'revisar_monto';
        $final[] = bancos_junio_fila_revision(
            array($soloLibro[$indiceLibro]),
            array($filaEstado),
            $tipo
        );
        $consumidosLibro[$indiceLibro] = true;
        $consumidosEstado[$indiceEstado] = true;
    }

    foreach ($soloEstado as $indiceEstado => $filaEstado) {
        if (!isset($consumidosEstado[$indiceEstado])) {
            $filaEstado['fecha_libro'] = '';
            $filaEstado['fecha_estado'] = $filaEstado['fecha'];
            $final[] = $filaEstado;
        }
    }
    foreach ($soloLibro as $indiceLibro => $filaLibro) {
        if (!isset($consumidosLibro[$indiceLibro])) {
            $filaLibro['fecha_libro'] = $filaLibro['fecha'];
            $filaLibro['fecha_estado'] = '';
            $final[] = $filaLibro;
        }
    }

    usort($final, function ($izquierda, $derecha) {
        return strcmp($izquierda['fecha'], $derecha['fecha']);
    });

    return $final;
}

function bancos_octubre_reconciliar_plaza_andrea($libro, $estado)
{
    $libroPorFecha = array();
    foreach ($libro as $registro) {
        $libroPorFecha[$registro['fecha']][] = array(
            'fecha' => $registro['fecha'],
            'referencia_libro' => $registro['referencia'],
            'descripcion_libro' => $registro['descripcion'],
            'tipo' => $registro['tipo'],
            'cliente' => $registro['cliente'],
            'monto_libro' => $registro['monto'],
            'fila_libro' => $registro['fila'],
        );
    }

    $estadoPorFecha = array();
    foreach ($estado['movimientos'] as $movimiento) {
        if ($movimiento['credito'] <= 0) {
            continue;
        }
        $estadoPorFecha[$movimiento['fecha']][] = array(
            'fecha' => $movimiento['fecha'],
            'referencia_estado' => $movimiento['referencia'],
            'descripcion_estado' => $movimiento['descripcion'],
            'monto_estado' => $movimiento['credito'],
        );
    }

    $fechas = array_unique(array_merge(array_keys($libroPorFecha), array_keys($estadoPorFecha)));
    sort($fechas);
    $resultado = array();
    foreach ($fechas as $fecha) {
        $registrosLibro = isset($libroPorFecha[$fecha]) ? $libroPorFecha[$fecha] : array();
        $movimientosEstado = isset($estadoPorFecha[$fecha]) ? $estadoPorFecha[$fecha] : array();
        $montoLibro = round(array_sum(array_column($registrosLibro, 'monto_libro')), 2);
        $montoEstado = round(array_sum(array_column($movimientosEstado, 'monto_estado')), 2);
        $tipo = count($registrosLibro) === 0
            ? 'solo_estado'
            : (count($movimientosEstado) === 0
                ? 'solo_libro'
                : (abs($montoLibro - $montoEstado) > 0
                    ? 'revisar_monto'
                    : (count($registrosLibro) > 1 || count($movimientosEstado) > 1 ? 'coincide_agrupado' : 'coincide')));

        $fila = bancos_junio_fila_revision($registrosLibro, $movimientosEstado, $tipo);
        if (count($registrosLibro) > 1 || count($movimientosEstado) > 1) {
            $fila['descripcion_estado'] = trim($fila['descripcion_estado'] . ' · Créditos del día agrupados; el libro registra COMISION VENTAS por separado.');
        }
        $resultado[] = $fila;
    }

    return $resultado;
}
