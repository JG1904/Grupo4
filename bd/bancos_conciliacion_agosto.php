<?php

require_once __DIR__ . '/bancos_conciliacion_julio.php';

function bancos_agosto_configuracion()
{
    return array(
        'banesco' => array('nombre' => 'Banesco', 'hoja' => 'BANESCO', 'archivo' => 'BANESCO.xls', 'formato' => 'banesco'),
        'banplus' => array('nombre' => 'Banplus', 'hoja' => 'BANPLUS', 'archivo' => 'BANPLUS.xls', 'formato' => 'banplus'),
        'bancamiga' => array('nombre' => 'Bancamiga', 'hoja' => 'BANCAMIGA', 'archivo' => 'BANCAMIGA.pdf', 'formato' => 'bancamiga_pdf'),
        'plaza' => array('nombre' => 'Plaza', 'hoja' => 'PLAZA', 'archivo' => 'Estado_Cuenta_Bs_01380017190170095444_28-09-2026 (7).xlsx', 'formato' => 'plaza'),
        'venezuela' => array('nombre' => 'Venezuela', 'hoja' => 'VENEZUELA', 'archivo' => 'Movimientos en moneda nacional (8).xlsx', 'formato' => 'venezuela'),
        '100x100_tarjeta' => array('nombre' => '100% Banco · Tarjeta', 'hoja' => '100X100TAR', 'archivo' => '100X100..pdf', 'formato' => '100x100'),
        '100x100_transferencia' => array('nombre' => '100% Banco · Transferencias', 'hoja' => '100X100', 'archivo' => '100X100.pdf', 'formato' => '100x100'),
    );
}

function bancos_agosto_fecha($valor)
{
    if ($valor instanceof DateTimeInterface) {
        return $valor->format('Y-m-d');
    }
    if (is_numeric($valor)) {
        try {
            return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $valor)->format('Y-m-d');
        } catch (Throwable $e) {
            return null;
        }
    }

    $valor = trim((string) $valor);
    if (preg_match('/^\d{4}\/\d{2}\/\d{2}$/', $valor)) {
        $valor = str_replace('/', '-', $valor);
    }

    return bancos_conciliacion_fecha($valor);
}

function bancos_agosto_monto($valor)
{
    if (is_numeric($valor)) {
        return (float) $valor;
    }

    return bancos_conciliacion_monto_es(trim(str_replace('+', '', (string) $valor)));
}

function bancos_agosto_cargar_libro($libro, $configuracion)
{
    $hoja = $libro->getSheetByName($configuracion['hoja']);
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la pestaña ' . $configuracion['hoja'] . ' en BANCOS AGOSTO 2026.');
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
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-08' || !is_numeric($monto) || (float) $monto <= 0) {
            continue;
        }

        $descripcion = trim((string) $hoja->getCell('C' . $fila)->getValue());
        $referencia = trim((string) $hoja->getCell('B' . $fila)->getValue(), " \t\n\r\0\x0B'");
        if ($configuracion['formato'] === '100x100'
            && preg_match('/Credito Inmediato\s+(\d{6,})/iu', $descripcion, $referenciaEncontrada)) {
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

function bancos_agosto_cargar_estado_excel($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $libro->getSheet(0);

    $encabezados = array(
        'banesco' => array('A' => 'FECHA', 'B' => 'REFERENCIA', 'C' => 'DESCRIPCIÓN', 'D' => 'MONTO'),
        'banplus' => array('A' => 'FECHA', 'B' => 'REFERENCIA', 'C' => 'DESCRIPCIÓN', 'D' => 'DÉBITO', 'E' => 'CRÉDITO'),
        'plaza' => array('A' => 'FECHA', 'B' => 'DESCRIPCIÓN', 'C' => 'DÉBITO', 'D' => 'CRÉDITO'),
        'venezuela' => array('A' => 'FECHA', 'B' => 'REFERENCIA', 'C' => 'CONCEPTO', 'E' => 'MONTO'),
    );
    foreach ($encabezados[$configuracion['formato']] as $columna => $esperado) {
        $actual = strtoupper(strtr(trim((string) $hoja->getCell($columna . '1')->getValue()), 'áéíóú', 'ÁÉÍÓÚ'));
        if ($actual !== $esperado && !($esperado === 'DÉBITO' && $actual === 'DEBITO')) {
            throw new RuntimeException('La estructura del estado de ' . $configuracion['nombre'] . ' no coincide con la esperada.');
        }
    }

    $registros = array();
    $fechas = array();
    for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
        $fecha = bancos_agosto_fecha($hoja->getCell('A' . $fila)->getValue());
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-08') {
            continue;
        }

        $referencia = trim((string) $hoja->getCell('B' . $fila)->getValue(), " \t\n\r\0\x0B'");
        if ($configuracion['formato'] === 'banesco') {
            $descripcion = trim((string) $hoja->getCell('C' . $fila)->getValue());
            $importe = bancos_agosto_monto($hoja->getCell('D' . $fila)->getCalculatedValue());
            $debito = $importe !== null && $importe < 0 ? abs($importe) : 0.0;
            $credito = $importe !== null && $importe > 0 ? $importe : 0.0;
        } elseif ($configuracion['formato'] === 'banplus') {
            $descripcion = trim((string) $hoja->getCell('C' . $fila)->getValue());
            $debito = abs((float) bancos_agosto_monto($hoja->getCell('D' . $fila)->getCalculatedValue()));
            $credito = abs((float) bancos_agosto_monto($hoja->getCell('E' . $fila)->getCalculatedValue()));
        } elseif ($configuracion['formato'] === 'plaza') {
            $descripcion = trim((string) $hoja->getCell('B' . $fila)->getValue());
            $debito = abs((float) bancos_agosto_monto($hoja->getCell('C' . $fila)->getCalculatedValue()));
            $credito = abs((float) bancos_agosto_monto($hoja->getCell('D' . $fila)->getCalculatedValue()));
        } else {
            $descripcion = trim((string) $hoja->getCell('C' . $fila)->getValue());
            $importe = bancos_agosto_monto($hoja->getCell('E' . $fila)->getCalculatedValue());
            $debito = $importe !== null && $importe < 0 ? abs($importe) : 0.0;
            $credito = $importe !== null && $importe > 0 ? $importe : 0.0;
        }

        if ($credito < 0.005 && $debito < 0.005) {
            continue;
        }
        $fechas[] = $fecha;
        if ($credito < 0.005) {
            continue;
        }

        $registros[] = array(
            'fecha' => $fecha,
            'referencia' => $referencia,
            'descripcion' => $descripcion,
            'debito' => round($debito, 2),
            'credito' => round($credito, 2),
            'saldo' => null,
            'fila' => $fila,
        );
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron créditos de agosto en el estado de ' . $configuracion['nombre'] . '.');
    }

    return array(
        'movimientos' => $registros,
        'desde' => min($fechas),
        'hasta' => max($fechas),
        'fuente_pdf' => false,
    );
}

function bancos_agosto_cargar_estado_bancamiga_pdf($ruta, $configuracion)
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
            if (!preg_match('/^(\d{2}-\d{2}-2026)\s+(.+)$/u', $linea, $fila)) {
                continue;
            }

            $fecha = bancos_agosto_fecha($fila[1]);
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-08') {
                continue;
            }
            preg_match_all('/-?\d[\d.]*,\d{2}/u', $fila[2], $montos);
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
            if ($credito < 0.005) {
                continue;
            }

            $detalle = preg_replace('/\s+-?\d[\d.]*,\d{2}\s+-?\d[\d.]*,\d{2}\s+-?\d[\d.]*,\d{2}$/u', '', $fila[2]);
            $referencia = preg_match('/^\s*(\d{6,})/u', $detalle, $coincidencia)
                ? $coincidencia[1]
                : '';
            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => $referencia,
                'descripcion' => trim($detalle),
                'debito' => 0.0,
                'credito' => round($credito, 2),
                'saldo' => $saldo,
                'fila' => 'PDF',
            );
        }
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron créditos de agosto en el estado de Bancamiga.');
    }

    return array('movimientos' => $registros, 'desde' => min($fechas), 'hasta' => max($fechas), 'fuente_pdf' => true);
}

function bancos_agosto_cargar_estado_100x100_pdf($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de estados de cuenta PDF.');
    }

    $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    $texto = $documento->getText();
    if (!preg_match('/Saldo al 01\/08\/2026\s*[\d.]*\s*([\d,]+\.\d{2})/iu', $texto, $saldoInicialEncontrado)) {
        throw new RuntimeException('No se pudo leer el saldo inicial del estado de ' . $configuracion['nombre'] . '.');
    }
    if (!preg_match('/Saldo al 31\/08\/2026\s*[\d.]*\s*([\d,]+\.\d{2})/iu', $texto, $saldoFinalEncontrado)) {
        throw new RuntimeException('No se pudo leer el saldo final del estado de ' . $configuracion['nombre'] . '.');
    }

    $saldoAnterior = (float) str_replace(',', '', $saldoInicialEncontrado[1]);
    $saldoFinalEsperado = (float) str_replace(',', '', $saldoFinalEncontrado[1]);
    $registros = array();
    foreach ($documento->getPages() as $pagina) {
        foreach (preg_split('/\R/u', $pagina->getText()) as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (!preg_match('/^(\d{2,3})\/(08)\s+(\d{2,3})\/(08)\s+(.+)$/u', $linea, $fila)) {
                continue;
            }

            $detalleCompleto = trim($fila[5]);
            preg_match_all('/-?\d[\d,]*\.\d{2}/u', $detalleCompleto, $montos);
            if (count($montos[0]) < 2) {
                continue;
            }

            $cantidad = (float) str_replace(',', '', $montos[0][count($montos[0]) - 2]);
            $saldo = (float) str_replace(',', '', $montos[0][count($montos[0]) - 1]);
            $variacion = round($saldo - $saldoAnterior, 2);
            $saldoAnterior = $saldo;
            if ($cantidad <= 0 || abs($variacion) < 0.005) {
                continue;
            }

            $fecha = sprintf('2026-08-%02d', (int) substr($fila[3], -2));
            $fechaIngreso = sprintf('2026-08-%02d', (int) substr($fila[1], -2));
            $descripcion = preg_replace('/\s+-?\d[\d,]*\.\d{2}\s+-?\d[\d,]*\.\d{2}$/u', '', $detalleCompleto);
            $referencia = preg_match('/Credito Inmediato\s+(\d{6,})/iu', $descripcion, $referenciaEncontrada)
                ? $referenciaEncontrada[1]
                : '';
            if ($fechaIngreso !== $fecha) {
                $descripcion .= ' (fecha de ingreso: ' . substr($fechaIngreso, 8, 2) . '/08/2026)';
            }

            $registros[] = array(
                'fecha' => $fecha,
                'fecha_ingreso' => $fechaIngreso,
                'referencia' => $referencia,
                'descripcion' => trim($descripcion),
                'debito' => $variacion < 0 ? abs($variacion) : 0.0,
                'credito' => $variacion > 0 ? $cantidad : 0.0,
                'saldo' => round($saldo, 2),
                'fila' => 'PDF',
            );
        }
    }

    if (count($registros) === 0 || abs(round($saldoAnterior - $saldoFinalEsperado, 2)) > 0.01) {
        throw new RuntimeException('Los movimientos extraídos del estado de ' . $configuracion['nombre'] . ' no cuadran con su saldo final.');
    }

    return array(
        'movimientos' => $registros,
        'desde' => '2026-08-01',
        'hasta' => '2026-08-31',
        'fuente_pdf' => true,
    );
}

function bancos_agosto_cargar_estado($ruta, $configuracion)
{
    if ($configuracion['formato'] === 'bancamiga_pdf') {
        return bancos_agosto_cargar_estado_bancamiga_pdf($ruta, $configuracion);
    }
    if ($configuracion['formato'] === '100x100') {
        return bancos_agosto_cargar_estado_100x100_pdf($ruta, $configuracion);
    }

    return bancos_agosto_cargar_estado_excel($ruta, $configuracion);
}

function bancos_agosto_reconciliar($libro, $estado)
{
    return bancos_julio_reconciliar($libro, $estado);
}
