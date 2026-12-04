<?php

require_once __DIR__ . '/bancos_conciliacion_junio.php';

function bancos_julio_configuracion()
{
    return array(
        'banesco' => array(
            'nombre' => 'Banesco',
            'hoja' => 'BANESCO',
            'archivo' => 'MOVIMIENTOS BANESCO JULIO.xlsx',
            'formato' => 'banesco_excel',
        ),
        'banplus' => array(
            'nombre' => 'Banplus',
            'hoja' => 'BANPLUS',
            'archivo' => 'MOVIMIENTOS BANPLUS JULIO.xlsx',
            'formato' => 'banplus_excel',
        ),
        'bancamiga' => array(
            'nombre' => 'Bancamiga',
            'hoja' => 'BANCAMIGA',
            'archivo' => 'EstadoDeCuenta_31072026 a.pdf',
            'formato' => 'pdf_lineas',
        ),
        'plaza' => array(
            'nombre' => 'Plaza',
            'hoja' => 'PLAZA',
            'archivo' => 'EstadoDeCuenta_31072026.pdf',
            'formato' => 'pdf_lineas',
        ),
        'venezuela' => array(
            'nombre' => 'Venezuela',
            'hoja' => 'VENEZUELA',
            'archivo' => '2026-09-04-EstadoDeCuenta.pdf',
            'formato' => 'venezuela_pdf',
        ),
        '100x100_tarjeta' => array(
            'nombre' => '100% Banco · Tarjeta',
            'hoja' => '100X100TAR',
            'archivo' => '100% BANCO TARJETA JULIO.pdf',
            'formato' => '100x100_tarjeta',
        ),
        '100x100_transferencia' => array(
            'nombre' => '100% Banco · Transferencias',
            'hoja' => '100X100',
            'archivo' => '100% BANCO TRANSFERENCIA JULIO.pdf',
            'formato' => '100x100_transferencia',
        ),
    );
}

function bancos_julio_cargar_libro($libro, $configuracion)
{
    $hoja = $libro->getSheetByName($configuracion['hoja']);
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la pestaña ' . $configuracion['hoja'] . ' en BANCOS JULIO 2026.');
    }

    foreach (array('A' => 'FECHA', 'B' => 'REFERENCIA', 'C' => 'DESCRIPCION', 'D' => 'MONTO') as $columna => $encabezado) {
        if (strtoupper(trim((string) $hoja->getCell($columna . '1')->getValue())) !== $encabezado) {
            throw new RuntimeException('La estructura de la pestaña ' . $configuracion['hoja'] . ' no coincide con la esperada.');
        }
    }

    $registros = array();
    for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
        $fecha = bancos_conciliacion_fecha($hoja->getCell('A' . $fila)->getValue());
        $monto = $hoja->getCell('D' . $fila)->getCalculatedValue();
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-07' || !is_numeric($monto) || (float) $monto <= 0) {
            continue;
        }

        $descripcion = trim((string) $hoja->getCell('C' . $fila)->getValue());
        $referencia = trim((string) $hoja->getCell('B' . $fila)->getValue(), " \t\n\r\0\x0B'");
        if ($configuracion['hoja'] === '100X100' && preg_match('/Credito Inmediato\s+(\d{6,})/iu', $descripcion, $referenciaEncontrada)) {
            $referencia = $referenciaEncontrada[1];
        }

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

function bancos_julio_cargar_estado_excel($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $libro->getSheet(0);
    $banesco = $configuracion['formato'] === 'banesco_excel';
    $encabezados = $banesco
        ? array('A' => 'FECHA', 'B' => 'REFERENCIA', 'C' => 'DESCRIPCIÓN', 'D' => 'MONTO')
        : array('A' => 'FECHA', 'B' => 'REFERENCIA', 'C' => 'DESCRIPCIÓN', 'D' => 'DÉBITO', 'E' => 'CRÉDITO');
    foreach ($encabezados as $columna => $encabezado) {
        $actual = strtoupper(strtr(trim((string) $hoja->getCell($columna . '1')->getValue()), 'áéíóú', 'ÁÉÍÓÚ'));
        if ($actual !== $encabezado && !($encabezado === 'DÉBITO' && $actual === 'DEBITO')) {
            throw new RuntimeException('La estructura del estado de cuenta de ' . $configuracion['nombre'] . ' no coincide con la esperada.');
        }
    }

    $registros = array();
    $fechas = array();
    for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
        $fecha = bancos_conciliacion_fecha($hoja->getCell('A' . $fila)->getValue());
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-07') {
            continue;
        }

        if ($banesco) {
            $rawMonto = $hoja->getCell('D' . $fila)->getCalculatedValue();
            $monto = is_numeric($rawMonto) ? (float) $rawMonto : bancos_conciliacion_monto_es($rawMonto);
            if ($monto === null || abs($monto) < 0.005) {
                continue;
            }
            $debito = $monto < 0 ? abs($monto) : 0.0;
            $credito = $monto > 0 ? $monto : 0.0;
        } else {
            $rawDebito = $hoja->getCell('D' . $fila)->getCalculatedValue();
            $rawCredito = $hoja->getCell('E' . $fila)->getCalculatedValue();
            $debito = is_numeric($rawDebito) ? (float) $rawDebito : bancos_conciliacion_monto_es($rawDebito);
            $credito = is_numeric($rawCredito) ? (float) $rawCredito : bancos_conciliacion_monto_es($rawCredito);
            $debito = $debito === null ? 0.0 : abs($debito);
            $credito = $credito === null ? 0.0 : abs($credito);
            if ($debito < 0.005 && $credito < 0.005) {
                continue;
            }
        }

        $fechas[] = $fecha;
        if ($credito <= 0) {
            continue;
        }

        $registros[] = array(
            'fecha' => $fecha,
            'referencia' => trim((string) $hoja->getCell('B' . $fila)->getValue(), " \t\n\r\0\x0B'"),
            'descripcion' => trim((string) $hoja->getCell('C' . $fila)->getValue()),
            'debito' => round($debito, 2),
            'credito' => round($credito, 2),
            'saldo' => null,
            'fila' => $fila,
        );
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron movimientos de julio en el estado de ' . $configuracion['nombre'] . '.');
    }

    return array(
        'movimientos' => $registros,
        'desde' => min($fechas),
        'hasta' => max($fechas),
        'fuente_pdf' => false,
    );
}

function bancos_julio_importes_pdf($texto)
{
    preg_match_all('/-?\d[\d.]*,\d{2}/u', $texto, $coincidencias, PREG_OFFSET_CAPTURE);
    if (count($coincidencias[0]) < 3) {
        return null;
    }

    $ultimos = array_slice($coincidencias[0], -3);
    $importes = array();
    foreach ($ultimos as $coincidencia) {
        $importe = bancos_conciliacion_monto_es($coincidencia[0]);
        if ($importe === null) {
            return null;
        }
        $importes[] = $importe;
    }

    return array(
        'debito' => abs($importes[0]),
        'credito' => abs($importes[1]),
        'saldo' => $importes[2],
        'inicio_detalle' => $ultimos[0][1],
    );
}

function bancos_julio_cargar_estado_pdf_lineas($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de estados de cuenta PDF.');
    }

    $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    $registros = array();
    $fechas = array();
    foreach ($documento->getPages() as $pagina) {
        foreach (preg_split('/\R/u', $pagina->getText()) as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (!preg_match('/^(\d{2}[\/-]\d{2}[\/-]2026)\s+(.+)$/u', $linea, $fila)) {
                continue;
            }

            $fecha = bancos_conciliacion_fecha($fila[1]);
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-07') {
                continue;
            }

            $datosImporte = bancos_julio_importes_pdf($fila[2]);
            if ($datosImporte === null || ($datosImporte['debito'] <= 0 && $datosImporte['credito'] <= 0)) {
                continue;
            }

            $fechas[] = $fecha;
            if ($datosImporte['credito'] <= 0) {
                continue;
            }

            $detalle = trim(substr($fila[2], 0, $datosImporte['inicio_detalle']));
            $referencia = preg_match('/\b(\d{6,})\b/u', $detalle, $referenciaEncontrada)
                ? $referenciaEncontrada[1]
                : '';
            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => $referencia,
                'descripcion' => $detalle,
                'debito' => round($datosImporte['debito'], 2),
                'credito' => round($datosImporte['credito'], 2),
                'saldo' => round($datosImporte['saldo'], 2),
                'fila' => 'PDF',
            );
        }
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron créditos de julio en el estado de ' . $configuracion['nombre'] . '.');
    }

    return array(
        'movimientos' => $registros,
        'desde' => min($fechas),
        'hasta' => max($fechas),
        'fuente_pdf' => true,
    );
}

function bancos_julio_cargar_estado_venezuela_pdf($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de estados de cuenta PDF.');
    }

    $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    $registros = array();
    $fechas = array();
    foreach ($documento->getPages() as $pagina) {
        $detallePendiente = '';
        foreach (preg_split('/\R/u', $pagina->getText()) as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (!preg_match('/(\d{2}[\/-]\d{2}[\/-]2026)/u', $linea, $coincidencia, PREG_OFFSET_CAPTURE)) {
                if ($linea !== '') {
                    $detallePendiente .= ' ' . $linea;
                }
                continue;
            }

            $fechaTexto = $coincidencia[0][0];
            $posicionFecha = $coincidencia[0][1];
            $detalle = trim($detallePendiente . ' ' . substr($linea, 0, $posicionFecha));
            $resto = substr($linea, $posicionFecha + strlen($fechaTexto));
            $detallePendiente = '';
            if (stripos($resto, 'NC') === false && stripos($resto, 'ND') === false) {
                continue;
            }

            $fecha = bancos_conciliacion_fecha(str_replace('-', '/', $fechaTexto));
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-07') {
                continue;
            }

            $datosImporte = bancos_julio_importes_pdf($resto);
            if ($datosImporte === null) {
                continue;
            }
            $debito = stripos($resto, 'ND') !== false ? $datosImporte['debito'] : 0.0;
            $credito = stripos($resto, 'NC') !== false ? $datosImporte['credito'] : 0.0;
            if ($debito <= 0 && $credito <= 0) {
                continue;
            }

            $fechas[] = $fecha;
            if ($credito <= 0) {
                continue;
            }

            $referencia = preg_match('/^\s*(\d{6,})/u', $detalle, $referenciaEncontrada)
                ? $referenciaEncontrada[1]
                : '';
            $descripcion = preg_replace('/^\s*\d{6,}\s*/u', '', $detalle);
            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => $referencia,
                'descripcion' => trim($descripcion),
                'debito' => round($debito, 2),
                'credito' => round($credito, 2),
                'saldo' => round($datosImporte['saldo'], 2),
                'fila' => 'PDF',
            );
        }
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron créditos de julio en el estado de ' . $configuracion['nombre'] . '.');
    }

    return array(
        'movimientos' => $registros,
        'desde' => min($fechas),
        'hasta' => max($fechas),
        'fuente_pdf' => true,
    );
}

function bancos_julio_cargar_estado_100x100_pdf($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de estados de cuenta PDF.');
    }

    $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    $texto = $documento->getText();
    $tiposCredito = $configuracion['formato'] === '100x100_tarjeta'
        ? array('Transferencia IB', 'Credito Inmediato')
        : array('Credito Inmediato');
    if (!preg_match('/Otros\s+Créditos\s+a\s+su\s+Cuenta\s+(\d+)\s+([\d,]+\.\d{2})/iu', $texto, $resumen)) {
        throw new RuntimeException('No se pudo leer el resumen de créditos del estado de ' . $configuracion['nombre'] . '.');
    }
    $cantidadEsperada = (int) $resumen[1];
    $totalEsperado = (float) str_replace(',', '', $resumen[2]);
    $registros = array();
    $fechas = array();
    foreach ($documento->getPages() as $pagina) {
        foreach (preg_split('/\R/u', $pagina->getText()) as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (!preg_match('/^(\d{2,3})\/(\d{2})\s+(\d{2,3})\/(\d{2})\s+(.+)$/u', $linea, $fila)) {
                continue;
            }

            $descripcionCompleta = trim($fila[5]);
            $esCredito = false;
            foreach ($tiposCredito as $tipoCredito) {
                if (stripos($descripcionCompleta, $tipoCredito) !== false) {
                    $esCredito = true;
                    break;
                }
            }
            if (!$esCredito) {
                continue;
            }

            $montos = preg_match_all('/-?\d[\d,]*\.\d{2}/u', $descripcionCompleta, $coincidencias);
            if ($montos < 2) {
                continue;
            }
            $monto = (float) str_replace(',', '', $coincidencias[0][$montos - 2]);
            $saldo = (float) str_replace(',', '', $coincidencias[0][$montos - 1]);
            if ($monto <= 0) {
                continue;
            }

            $fechaIngreso = sprintf('2026-%02d-%02d', (int) $fila[2], (int) substr($fila[1], -2));
            $fechaEfectiva = sprintf('2026-%02d-%02d', (int) $fila[4], (int) substr($fila[3], -2));
            $fecha = bancos_conciliacion_fecha($fechaEfectiva);
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-07') {
                continue;
            }
            $fechas[] = $fecha;

            $detalle = preg_replace('/\s+-?\d[\d,]*\.\d{2}\s+-?\d[\d,]*\.\d{2}$/u', '', $descripcionCompleta);
            $referencia = preg_match('/Credito Inmediato\s+(\d{6,})/iu', $detalle, $referenciaEncontrada)
                ? $referenciaEncontrada[1]
                : '';
            $descripcion = trim($detalle);
            if ($fechaIngreso !== $fecha) {
                $descripcion .= ' (fecha de ingreso: '
                    . substr($fechaIngreso, 8, 2) . '/' . substr($fechaIngreso, 5, 2) . '/' . substr($fechaIngreso, 0, 4)
                    . '; fecha efectiva: '
                    . substr($fecha, 8, 2) . '/' . substr($fecha, 5, 2) . '/' . substr($fecha, 0, 4) . ')';
            }
            $registros[] = array(
                'fecha' => $fecha,
                'fecha_efectiva' => $fecha,
                'fecha_ingreso' => $fechaIngreso,
                'referencia' => $referencia,
                'descripcion' => $descripcion,
                'debito' => 0.0,
                'credito' => round($monto, 2),
                'saldo' => round($saldo, 2),
                'fila' => 'PDF',
            );
        }
    }

    $totalCreditos = round(array_sum(array_column($registros, 'credito')), 2);
    if (count($registros) !== $cantidadEsperada || $totalEsperado === null || abs($totalCreditos - $totalEsperado) > 0.01) {
        throw new RuntimeException(
            'Los créditos extraídos del estado de ' . $configuracion['nombre'] .
            ' (' . count($registros) . ' movimientos, Bs. ' . number_format($totalCreditos, 2, ',', '.') .
            ') no coinciden con su resumen (' . $cantidadEsperada . ' movimientos, Bs. ' .
            number_format((float) $totalEsperado, 2, ',', '.') . ').'
        );
    }

    return array(
        'movimientos' => $registros,
        'desde' => '2026-07-01',
        'hasta' => '2026-07-31',
        'fuente_pdf' => true,
    );
}

function bancos_julio_cargar_estado($ruta, $configuracion)
{
    if ($configuracion['formato'] === 'sin_estado') {
        return null;
    }
    if ($configuracion['formato'] === 'banesco_excel' || $configuracion['formato'] === 'banplus_excel') {
        return bancos_julio_cargar_estado_excel($ruta, $configuracion);
    }
    if ($configuracion['formato'] === 'venezuela_pdf') {
        return bancos_julio_cargar_estado_venezuela_pdf($ruta, $configuracion);
    }
    if ($configuracion['formato'] === '100x100_tarjeta' || $configuracion['formato'] === '100x100_transferencia') {
        return bancos_julio_cargar_estado_100x100_pdf($ruta, $configuracion);
    }

    return bancos_julio_cargar_estado_pdf_lineas($ruta, $configuracion);
}

function bancos_julio_reconciliar($libro, $estado)
{
    return bancos_junio_reconciliar($libro, $estado);
}
