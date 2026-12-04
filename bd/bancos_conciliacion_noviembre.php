<?php

require_once __DIR__ . '/bancos_conciliacion_agosto.php';

function bancos_noviembre_configuracion()
{
    return array(
        'banesco' => array('nombre' => 'Banesco', 'hoja' => 'BANESCO', 'archivo' => 'BANESCO NOVIEMBRE.pdf', 'formato' => 'banesco_pdf'),
        'banesco_maria' => array('nombre' => 'Banesco · María', 'hoja' => 'BANESCO MARIA', 'archivo' => 'BANESCO MARIA.xls', 'formato' => 'banesco_maria_excel'),
        'banplus' => array('nombre' => 'Banplus', 'hoja' => 'BANPLUS', 'archivo' => 'BANPLUS JV NOVIEMBRE.xls', 'formato' => 'banplus_excel'),
        'bancamiga' => array('nombre' => 'Bancamiga', 'hoja' => 'BANCAMIGA', 'archivo' => 'MOVIMIENTOS BANCAMIGA NOVIEMBRE.xls', 'formato' => 'bancamiga_html'),
        'plaza_andrea' => array(
            'nombre' => 'Plaza · Andrea',
            'hoja' => 'PLAZA ANDREA ',
            'archivo' => 'PLAZA NOVIEMBRE.xlsx',
            'formato' => 'plaza_excel',
            'archivos_adicionales' => array(
                array('archivo' => 'MOVIMIENTOS NOVIEMBRE PLAZA ANDREA LUCENA.pdf', 'formato' => 'plaza_andrea_pdf'),
                array('archivo' => 'MOVIMIENTOS NOVIEMBRE PLAZA ANDREA LUCENA CREDITOS.pdf', 'formato' => 'plaza_andrea_pdf'),
            ),
        ),
        'venezuela' => array('nombre' => 'Venezuela', 'hoja' => 'VENEZUELA', 'archivo' => 'VENEZUELA NOVIEMBRE.xlsx', 'formato' => 'venezuela_excel'),
        '100x100_tarjeta' => array('nombre' => '100% Banco · Tarjeta', 'hoja' => '100X100TAR', 'archivo' => '', 'formato' => 'sin_estado'),
        '100x100_transferencia' => array('nombre' => '100% Banco · Transferencias', 'hoja' => '100X100', 'archivo' => '', 'formato' => 'sin_estado'),
        'plaza_douglas' => array('nombre' => 'Plaza · Douglas', 'hoja' => 'PLAZA DOUGLAS', 'archivo' => 'MOVIMIENTOS BANCO PLAZA SR DOUGLAS.pdf', 'formato' => 'plaza_douglas_pdf'),
    );
}

function bancos_noviembre_cargar_libro($libro, $configuracion)
{
    $hoja = $libro->getSheetByName($configuracion['hoja']);
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la pestaña ' . $configuracion['hoja'] . ' en BANCOS NOVIEMBRE 2026.');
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
        if ($fecha === null || $fecha > '2026-11-10' || substr($fecha, 0, 7) !== '2026-11' || !is_numeric($monto) || (float) $monto <= 0) {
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

function bancos_noviembre_cargar_estado_excel($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $nombreHoja = $configuracion['formato'] === 'plaza_excel' ? 'Movimientos' : null;
    $hoja = $nombreHoja === null ? $libro->getSheet(0) : $libro->getSheetByName($nombreHoja);
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la pestaña requerida en el estado de ' . $configuracion['nombre'] . '.');
    }

    $registros = array();
    $fechas = array();
    if ($configuracion['formato'] === 'banesco_maria_excel') {
        $encabezados = array('A' => 'FECHA', 'B' => 'REFERENCIA', 'C' => 'DESCRIPCION', 'D' => 'MONTO', 'E' => 'BALANCE');
        foreach ($encabezados as $columna => $esperado) {
            $actual = bancos_noviembre_encabezado($hoja->getCell($columna . '1')->getValue());
            if ($actual !== $esperado) {
                throw new RuntimeException('La estructura del estado Banesco · María no coincide con la esperada.');
            }
        }

        for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
            $fecha = bancos_agosto_fecha($hoja->getCell('A' . $fila)->getValue());
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-11') {
                continue;
            }
            $monto = bancos_noviembre_monto($hoja->getCell('D' . $fila)->getCalculatedValue());
            if ($monto === null || abs($monto) < 0.005) {
                continue;
            }
            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => trim((string) $hoja->getCell('B' . $fila)->getValue(), " \t\n\r\0\x0B'"),
                'descripcion' => trim((string) $hoja->getCell('C' . $fila)->getValue()),
                'debito' => $monto < 0 ? round(abs($monto), 2) : 0.0,
                'credito' => $monto > 0 ? round($monto, 2) : 0.0,
                'saldo' => bancos_noviembre_monto($hoja->getCell('E' . $fila)->getCalculatedValue()),
                'fila' => $fila,
            );
            $fechas[] = $fecha;
        }
    } elseif ($configuracion['formato'] === 'banplus_excel') {
        $encabezados = array('A' => 'FECHA', 'B' => 'REFERENCIA', 'C' => 'DESCRIPCION', 'D' => 'DEBITO', 'E' => 'CREDITO', 'F' => 'SALDO');
        foreach ($encabezados as $columna => $esperado) {
            $actual = bancos_noviembre_encabezado($hoja->getCell($columna . '1')->getValue());
            if ($actual !== $esperado) {
                throw new RuntimeException('La estructura del estado de Banplus no coincide con la esperada.');
            }
        }

        for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
            $fecha = bancos_noviembre_fecha_estado($hoja->getCell('A' . $fila)->getValue());
            if ($fecha === null) {
                continue;
            }
            if (substr($fecha, 0, 7) !== '2026-11') {
                throw new RuntimeException('Se encontró una fecha fuera de noviembre en el estado de Banplus.');
            }
            $debito = bancos_noviembre_monto($hoja->getCell('D' . $fila)->getCalculatedValue());
            $credito = bancos_noviembre_monto($hoja->getCell('E' . $fila)->getCalculatedValue());
            $debito = $debito === null ? 0.0 : abs($debito);
            $credito = $credito === null ? 0.0 : abs($credito);
            if ($debito < 0.005 && $credito < 0.005) {
                continue;
            }
            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => trim((string) $hoja->getCell('B' . $fila)->getValue(), " \t\n\r\0\x0B'"),
                'descripcion' => trim((string) $hoja->getCell('C' . $fila)->getValue()),
                'debito' => round($debito, 2),
                'credito' => round($credito, 2),
                'saldo' => bancos_noviembre_monto($hoja->getCell('F' . $fila)->getCalculatedValue()),
                'fila' => $fila,
            );
            $fechas[] = $fecha;
        }
    } elseif ($configuracion['formato'] === 'venezuela_excel') {
        $encabezados = array('A' => 'FECHA', 'B' => 'REFERENCIA', 'C' => 'CONCEPTO', 'D' => 'SALDO', 'E' => 'MONTO');
        foreach ($encabezados as $columna => $esperado) {
            if (bancos_noviembre_encabezado($hoja->getCell($columna . '1')->getValue()) !== $esperado) {
                throw new RuntimeException('La estructura del estado de Venezuela no coincide con la esperada.');
            }
        }

        for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
            $fecha = bancos_agosto_fecha($hoja->getCell('A' . $fila)->getValue());
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-11') {
                continue;
            }
            $monto = bancos_noviembre_monto($hoja->getCell('E' . $fila)->getCalculatedValue());
            if ($monto === null || abs($monto) < 0.005) {
                continue;
            }
            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => trim((string) $hoja->getCell('B' . $fila)->getValue()),
                'descripcion' => trim((string) $hoja->getCell('C' . $fila)->getValue()),
                'debito' => $monto < 0 ? round(abs($monto), 2) : 0.0,
                'credito' => $monto > 0 ? round($monto, 2) : 0.0,
                'saldo' => bancos_noviembre_monto($hoja->getCell('D' . $fila)->getCalculatedValue()),
                'fila' => $fila,
            );
            $fechas[] = $fecha;
        }
    } elseif ($configuracion['formato'] === 'plaza_excel') {
        $encabezados = array('A' => 'FECHA', 'B' => 'HORA', 'C' => 'REFERENCIA', 'D' => 'DESCRIPCION', 'E' => 'TIPO', 'F' => 'MONTO', 'G' => 'SALDO');
        foreach ($encabezados as $columna => $esperado) {
            $actual = bancos_noviembre_encabezado($hoja->getCell($columna . '1')->getValue());
            if ($actual !== $esperado) {
                throw new RuntimeException('La estructura del estado Plaza · Andrea no coincide con la esperada.');
            }
        }

        for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
            $fecha = bancos_agosto_fecha($hoja->getCell('A' . $fila)->getValue());
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-11') {
                continue;
            }
            $monto = bancos_noviembre_monto($hoja->getCell('F' . $fila)->getCalculatedValue());
            if ($monto === null || abs($monto) < 0.005) {
                continue;
            }
            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => trim((string) $hoja->getCell('C' . $fila)->getValue(), " \t\n\r\0\x0B'"),
                'descripcion' => trim((string) $hoja->getCell('D' . $fila)->getValue()),
                'debito' => $monto < 0 ? round(abs($monto), 2) : 0.0,
                'credito' => $monto > 0 ? round($monto, 2) : 0.0,
                'saldo' => bancos_noviembre_monto($hoja->getCell('G' . $fila)->getCalculatedValue()),
                'fila' => $fila,
            );
            $fechas[] = $fecha;
        }
    } else {
        throw new RuntimeException('No se reconoce el formato Excel del estado de ' . $configuracion['nombre'] . '.');
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron movimientos de noviembre en el estado de ' . $configuracion['nombre'] . '.');
    }

    return array(
        'movimientos' => $registros,
        'desde' => min($fechas),
        'hasta' => max($fechas),
        'fuente_pdf' => false,
    );
}

function bancos_noviembre_cargar_bancamiga_html($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de Bancamiga.');
    }
    $texto = file_get_contents($ruta);
    preg_match_all('/<tr[^>]*>.*?<\/tr>/is', $texto, $filas);
    if (count($filas[0]) === 0) {
        throw new RuntimeException('No se pudo leer la tabla del estado de Bancamiga.');
    }

    $registros = array();
    $fechas = array();
    $totalDebitos = 0.0;
    $totalCreditos = 0.0;
    foreach ($filas[0] as $fila) {
        preg_match_all('/<(?:td|th)[^>]*>(.*?)<\/(?:td|th)>/is', $fila, $celdas);
        $valores = array_map(function ($valor) {
            return trim(html_entity_decode(strip_tags($valor), ENT_QUOTES | ENT_HTML5, 'Windows-1252'));
        }, $celdas[1]);
        if (count($valores) < 7 || !preg_match('/^\d{1,3}$/', $valores[0])) {
            continue;
        }

        if (!preg_match('/^(\d{2})\/(\d{2})\/(\d{2})$/', $valores[1], $partesFecha)) {
            throw new RuntimeException('Se encontró una fecha inválida en el estado de Bancamiga.');
        }
        $fecha = bancos_agosto_fecha($partesFecha[1] . '/' . $partesFecha[2] . '/20' . $partesFecha[3]);
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-11') {
            throw new RuntimeException('Se encontró una fecha fuera de noviembre en el estado de Bancamiga.');
        }
        $debito = bancos_noviembre_monto($valores[4]);
        $credito = bancos_noviembre_monto($valores[5]);
        $saldo = bancos_noviembre_monto($valores[6]);
        if ($debito === null || $credito === null || $saldo === null) {
            throw new RuntimeException('No se pudo leer un importe del estado de Bancamiga.');
        }
        $debito = abs($debito);
        $credito = abs($credito);
        if ($debito < 0.005 && $credito < 0.005) {
            continue;
        }
        $registros[] = array(
            'fecha' => $fecha,
            'referencia' => trim($valores[2], " \t\n\r\0\x0B'"),
            'descripcion' => $valores[3],
            'debito' => round($debito, 2),
            'credito' => round($credito, 2),
            'saldo' => round($saldo, 2),
            'fila' => count($registros) + 1,
        );
        $fechas[] = $fecha;
        $totalDebitos += $debito;
        $totalCreditos += $credito;
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron movimientos de noviembre en el estado de Bancamiga.');
    }
    if (!preg_match('/Saldo Inicial:\s*([\d.]+)/i', $texto, $saldoInicialEncontrado)
        || !preg_match('/Creditos Total:\s*([\d.,]+)/i', $texto, $creditosEncontrados)
        || !preg_match('/Debito Total:\s*([\d.,]+)/i', $texto, $debitosEncontrados)
        || !preg_match('/Saldo Final:\s*([\d.,]+)/i', $texto, $saldoFinalEncontrado)) {
        throw new RuntimeException('No se pudieron validar los totales y saldos del estado de Bancamiga.');
    }
    $saldoInicial = (float) $saldoInicialEncontrado[1];
    $saldoFinal = bancos_noviembre_monto($saldoFinalEncontrado[1]);
    $creditoReportado = bancos_noviembre_monto($creditosEncontrados[1]);
    $debitoReportado = bancos_noviembre_monto($debitosEncontrados[1]);
    if ($saldoFinal === null || $creditoReportado === null || $debitoReportado === null
        || abs(round($totalCreditos - $creditoReportado, 2)) > 0.01
        || abs(round($totalDebitos - $debitoReportado, 2)) > 0.01
        || abs(round($saldoInicial + $totalCreditos - $totalDebitos - $saldoFinal, 2)) > 0.01) {
        throw new RuntimeException('Los movimientos extraídos de Bancamiga no cuadran con los totales del estado.');
    }

    return array(
        'movimientos' => $registros,
        'desde' => min($fechas),
        'hasta' => max($fechas),
        'fuente_pdf' => false,
    );
}

function bancos_noviembre_monto($valor)
{
    if (is_numeric($valor)) {
        return (float) $valor;
    }
    return bancos_conciliacion_monto_es($valor);
}

function bancos_noviembre_encabezado($valor)
{
    $valor = strtr(trim((string) $valor), array(
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
        'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
    ));
    return strtoupper($valor);
}

function bancos_noviembre_fecha_estado($valor)
{
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{2})$/', trim((string) $valor), $partesFecha)) {
        $valor = $partesFecha[1] . '/' . $partesFecha[2] . '/20' . $partesFecha[3];
    }
    return bancos_agosto_fecha($valor);
}

function bancos_noviembre_cargar_pdf($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de estados de cuenta PDF.');
    }

    $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    if ($configuracion['formato'] === 'banesco_pdf') {
        return bancos_noviembre_cargar_banesco_pdf($documento, $configuracion);
    }
    if ($configuracion['formato'] === 'plaza_douglas_pdf') {
        return bancos_noviembre_cargar_plaza_douglas_pdf($documento, $configuracion);
    }
    if ($configuracion['formato'] === 'plaza_andrea_pdf') {
        return bancos_noviembre_cargar_plaza_andrea_pdf($documento);
    }
    if ($configuracion['formato'] === 'banplus_pdf') {
        return bancos_noviembre_cargar_banplus_pdf($documento, $configuracion);
    }
    if ($configuracion['formato'] === 'venezuela_pdf') {
        return bancos_noviembre_cargar_venezuela_pdf($documento, $configuracion);
    }

    return bancos_noviembre_cargar_columnas_pdf($documento, $configuracion);
}

function bancos_noviembre_cargar_banesco_pdf($documento, $configuracion)
{
    $registros = array();
    $fechas = array();
    foreach ($documento->getPages() as $pagina) {
        foreach (preg_split('/\R/u', str_replace("\0", '', $pagina->getText())) as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (!preg_match('/^(\\d{2}\\/11\\/2026)\\s*(.*?)\\s+(-?\\d[\\d.]*,\\d{2})$/u', $linea, $fila)) {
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
        throw new RuntimeException('No se reconocieron movimientos de noviembre en el estado de Banesco.');
    }

    return array('movimientos' => $registros, 'desde' => min($fechas), 'hasta' => max($fechas), 'fuente_pdf' => true);
}

function bancos_noviembre_cargar_plaza_douglas_pdf($documento, $configuracion)
{
    $movimientos = array();
    $montosPorFila = array();
    foreach ($documento->getPages() as $pagina) {
        $gruposPorFila = array();
        foreach ($pagina->getDataTm() as $bloque) {
            $texto = trim(is_array($bloque[1]) ? implode('', $bloque[1]) : $bloque[1]);
            $fila = number_format(round((float) $bloque[0][5], 2), 2, '.', '');
            $gruposPorFila[$fila][] = array(
                'x' => (float) $bloque[0][4],
                'texto' => $texto,
            );
        }

        foreach ($gruposPorFila as $fila => $fragmentos) {
            usort($fragmentos, function ($izquierda, $derecha) {
                return $izquierda['x'] <=> $derecha['x'];
            });
            $textoFila = trim(preg_replace('/\s+/u', ' ', implode(' ', array_column($fragmentos, 'texto'))));
            if (preg_match('/^(\d{2}\/\d{2}\/2026)\s+(\d{2}:\d{2}:\d{2})\s*(\d{9})\s*(.*?)\s+([CD])\p{L}*$/u', $textoFila, $partes)) {
                $fecha = bancos_agosto_fecha($partes[1]);
                if ($fecha === null || substr($fecha, 0, 7) !== '2026-11') {
                    throw new RuntimeException('Se encontró una fecha inválida en el estado de Plaza · Douglas.');
                }
                $movimientos[] = array(
                    'fila' => $fila,
                    'fecha' => $fecha,
                    'referencia' => $partes[3],
                    'descripcion' => trim($partes[4]),
                    'tipo' => $partes[5],
                );
            }

            if (preg_match('/^-?\d[\d.]*,\d{2}$/u', $textoFila)) {
                $montosPorFila[$fila] = bancos_conciliacion_monto_es($textoFila);
            }
        }
    }

    if (count($movimientos) === 0) {
        throw new RuntimeException('No se reconocieron movimientos en el estado de Plaza · Douglas.');
    }

    $filaMasBaja = min(array_column($movimientos, 'fila'));
    foreach ($montosPorFila as $fila => $monto) {
        if (!isset($montosPorFila[$fila]) || $monto === null || $monto <= 0) {
            throw new RuntimeException('Se encontró un monto inválido en el estado de Plaza · Douglas.');
        }
        if (!in_array($fila, array_column($movimientos, 'fila'), true) && (float) $fila >= (float) $filaMasBaja) {
            throw new RuntimeException('No se pudo emparejar un monto con los movimientos del estado de Plaza · Douglas.');
        }
    }

    $fechas = array();
    $registros = array();
    foreach ($movimientos as $indice => $movimiento) {
        if (!isset($montosPorFila[$movimiento['fila']])) {
            throw new RuntimeException('Falta el monto de un movimiento del estado de Plaza · Douglas.');
        }
        $monto = $montosPorFila[$movimiento['fila']];
        $debito = $movimiento['tipo'] === 'D';
        $registros[] = array(
            'fecha' => $movimiento['fecha'],
            'referencia' => $movimiento['referencia'],
            'descripcion' => $movimiento['descripcion'],
            'debito' => $debito ? round($monto, 2) : 0.0,
            'credito' => $debito ? 0.0 : round($monto, 2),
            'saldo' => null,
            'fila' => 'PDF ' . ($indice + 1),
        );
        $fechas[] = $movimiento['fecha'];
    }

    if (count($montosPorFila) < count($movimientos)) {
        throw new RuntimeException('No se pudieron emparejar los movimientos y montos del estado de Plaza · Douglas.');
    }

    return array(
        'movimientos' => $registros,
        'desde' => min($fechas),
        'hasta' => max($fechas),
        'fuente_pdf' => true,
    );
}

function bancos_noviembre_cargar_plaza_andrea_pdf($documento)
{
    $registros = array();
    $fechas = array();
    foreach ($documento->getPages() as $pagina) {
        foreach (preg_split('/\R/u', str_replace("\0", '', $pagina->getText())) as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (!preg_match('/^(\d{2}\/\d{2}\/2026)\s+(\d{2}:\d{2}:\d{2})\s*(\d{9})(.*?)\s*(Crédito|Débito)\s+(-?\d[\d.]*,\d{2})$/u', $linea, $partes)) {
                if (preg_match('/^\d{2}\/\d{2}\/2026\b/u', $linea)) {
                    throw new RuntimeException('No se pudo interpretar un movimiento del estado PDF de Plaza · Andrea.');
                }
                continue;
            }

            $fecha = bancos_agosto_fecha($partes[1]);
            $monto = bancos_conciliacion_monto_es($partes[6]);
            $tipo = $partes[5] === 'Débito' ? 'debito' : 'credito';
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-11'
                || $monto === null || abs($monto) < 0.005
                || ($tipo === 'debito' && $monto >= 0)
                || ($tipo === 'credito' && $monto <= 0)) {
                throw new RuntimeException('Se encontró una fecha, tipo o monto inválido en el estado PDF de Plaza · Andrea.');
            }

            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => $partes[3],
                'descripcion' => trim($partes[4]),
                'debito' => $tipo === 'debito' ? round(abs($monto), 2) : 0.0,
                'credito' => $tipo === 'credito' ? round($monto, 2) : 0.0,
                'saldo' => null,
                'fila' => 'PDF ' . (count($registros) + 1),
            );
            $fechas[] = $fecha;
        }
    }

    if (count($registros) === 0) {
        throw new RuntimeException('No se reconocieron movimientos en el estado PDF de Plaza · Andrea.');
    }

    return array(
        'movimientos' => $registros,
        'desde' => min($fechas),
        'hasta' => max($fechas),
        'fuente_pdf' => true,
    );
}

function bancos_noviembre_cargar_banplus_pdf($documento, $configuracion)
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
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-11') {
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

function bancos_noviembre_cargar_columnas_pdf($documento, $configuracion)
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
        throw new RuntimeException('No se reconocieron créditos de noviembre en el estado de ' . $configuracion['nombre'] . '.');
    }

    return array('movimientos' => $registros, 'desde' => min($fechas), 'hasta' => max($fechas), 'fuente_pdf' => true);
}

function bancos_noviembre_cargar_plaza_andrea_excel($ruta, $configuracion)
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
        if ($fecha === null || $marcaTiempo === false || substr($fecha, 0, 7) !== '2026-11') {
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
        throw new RuntimeException('No se reconocieron movimientos de noviembre en el estado de Plaza · Andrea.');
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

function bancos_noviembre_cargar_venezuela_pdf($documento, $configuracion)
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
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-11') {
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
        throw new RuntimeException('No se reconocieron movimientos de noviembre en el estado de Venezuela.');
    }

    return array('movimientos' => $registros, 'desde' => min($fechas), 'hasta' => max($fechas), 'fuente_pdf' => true);
}

function bancos_noviembre_cargar_estado($ruta, $configuracion)
{
    if ($configuracion['formato'] === 'sin_estado') {
        return null;
    }
    if ($configuracion['formato'] === 'bancamiga_html') {
        $estado = bancos_noviembre_cargar_bancamiga_html($ruta, $configuracion);
    } elseif (in_array($configuracion['formato'], array(
        'banesco_maria_excel',
        'banplus_excel',
        'venezuela_excel',
        'plaza_excel',
    ), true)) {
        $estado = bancos_noviembre_cargar_estado_excel($ruta, $configuracion);
    } else {
        $estado = bancos_noviembre_cargar_pdf($ruta, $configuracion);
    }

    $estado['movimientos'] = array_values(array_filter($estado['movimientos'], function ($movimiento) {
        return $movimiento['fecha'] <= '2026-11-10';
    }));
    if (count($estado['movimientos']) === 0) {
        throw new RuntimeException('No se encontraron movimientos hasta el 10 de noviembre en el estado de ' . $configuracion['nombre'] . '.');
    }

    $fechas = array_column($estado['movimientos'], 'fecha');
    $estado['desde'] = min($fechas);
    $estado['hasta'] = max($fechas);
    return $estado;
}

function bancos_noviembre_cargar_estado_compuesto($basePrivada, $configuracion)
{
    $estado = bancos_noviembre_cargar_estado(
        $basePrivada . DIRECTORY_SEPARATOR . $configuracion['archivo'],
        $configuracion
    );
    if (!isset($configuracion['archivos_adicionales'])) {
        return $estado;
    }

    $firmas = array();
    foreach ($estado['movimientos'] as $movimiento) {
        $firma = bancos_noviembre_firma_movimiento($movimiento);
        $firmas[$firma] = true;
    }
    $duplicadosOmitidos = 0;
    foreach ($configuracion['archivos_adicionales'] as $archivoAdicional) {
        $configuracionAdicional = $configuracion;
        $configuracionAdicional['archivo'] = $archivoAdicional['archivo'];
        $configuracionAdicional['formato'] = $archivoAdicional['formato'];
        $estadoAdicional = bancos_noviembre_cargar_estado(
            $basePrivada . DIRECTORY_SEPARATOR . $archivoAdicional['archivo'],
            $configuracionAdicional
        );
        foreach ($estadoAdicional['movimientos'] as $movimiento) {
            $firma = bancos_noviembre_firma_movimiento($movimiento);
            if (isset($firmas[$firma])) {
                $duplicadosOmitidos++;
                continue;
            }
            $firmas[$firma] = true;
            $estado['movimientos'][] = $movimiento;
        }
    }

    $fechas = array_column($estado['movimientos'], 'fecha');
    $estado['desde'] = min($fechas);
    $estado['hasta'] = max($fechas);
    $estado['duplicados_omitidos'] = $duplicadosOmitidos;
    return $estado;
}

function bancos_noviembre_firma_movimiento($movimiento)
{
    return implode('|', array(
        $movimiento['fecha'],
        $movimiento['referencia'],
        number_format((float) $movimiento['debito'], 2, '.', ''),
        number_format((float) $movimiento['credito'], 2, '.', ''),
    ));
}

function bancos_noviembre_reconciliar($libro, $estado)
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

function bancos_noviembre_reconciliar_plaza_douglas($libro, $estado)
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
        if (count($registrosLibro) === 0) {
            $tipo = 'solo_estado';
        } elseif (count($movimientosEstado) === 0) {
            $tipo = 'solo_libro';
        } elseif ($montoLibro !== $montoEstado) {
            $tipo = 'revisar_monto';
        } else {
            $tipo = count($registrosLibro) > 1 || count($movimientosEstado) > 1
                ? 'coincide_agrupado'
                : 'coincide';
        }

        $fila = bancos_junio_fila_revision($registrosLibro, $movimientosEstado, $tipo);
        if (count($registrosLibro) > 1 || count($movimientosEstado) > 1) {
            $fila['descripcion_estado'] = trim(
                $fila['descripcion_estado'] . ' · Registros y créditos agrupados por fecha; el libro separa las comisiones de venta.'
            );
        }
        $resultado[] = $fila;
    }

    return $resultado;
}
