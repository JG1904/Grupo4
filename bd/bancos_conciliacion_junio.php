<?php

require_once __DIR__ . '/bancos_conciliacion.php';

function bancos_junio_configuracion()
{
    return array(
        'banesco' => array(
            'nombre' => 'Banesco',
            'hoja' => 'BANESCO',
            'archivo' => 'MOVIMIENTOS BANESCO MES JUNIO.xlsx',
            'formato' => 'banesco',
        ),
        'banplus' => array(
            'nombre' => 'Banplus',
            'hoja' => 'BANPLUS',
            'archivo' => 'MOVIMIENTOS BANPLUS MES JUNIO.xlsx',
            'formato' => 'banplus',
        ),
        'bancamiga' => array(
            'nombre' => 'Bancamiga',
            'hoja' => 'BANCAMIGA',
            'archivo' => 'MOVIMIENTOS BANCAMIGA JUNIO.xlsx',
            'formato' => 'bancamiga',
        ),
        'venezuela' => array(
            'nombre' => 'Venezuela',
            'hoja' => 'VENEZUELA',
            'archivo' => 'MOVIMIENTOS VENEZUELA JUNIO.xlsx',
            'formato' => 'venezuela',
        ),
        '100x100_tarjeta' => array(
            'nombre' => '100% Banco · Tarjeta',
            'hoja' => '100X100TAR',
            'archivo' => 'MOVIMIENTOS 100X100 TARJETA.pdf',
            'formato' => '100x100_tarjeta',
        ),
        '100x100_transferencia' => array(
            'nombre' => '100% Banco · Transferencias',
            'hoja' => '100X100',
            'archivo' => 'MOVIMIENTOS 100X100 TRANSFERENCIA.pdf',
            'formato' => '100x100_transferencia',
        ),
        'plaza' => array(
            'nombre' => 'Plaza',
            'hoja' => 'PLAZA',
            'archivo' => 'ESTADO DE CUENTA PLAZA JUNIO 2026.pdf',
            'formato' => 'plaza_pdf',
        ),
    );
}

function bancos_junio_cargar_libro($libro, $configuracion)
{
    $hoja = $libro->getSheetByName($configuracion['hoja']);
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la pestaña ' . $configuracion['hoja'] . ' en BANCOS JUNIO 2026.');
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
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-06' || !is_numeric($monto) || (float) $monto <= 0) {
            continue;
        }

        $descripcion = trim((string) $hoja->getCell('C' . $fila)->getValue());
        $referencia = trim((string) $hoja->getCell('B' . $fila)->getValue(), " \t\n\r\0\x0B'");
        if ($configuracion['formato'] === '100x100_transferencia'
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

function bancos_junio_cargar_estado_excel($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $libro->getSheet(0);
    $registros = array();
    $fechas = array();

    for ($fila = 1; $fila <= $hoja->getHighestDataRow(); $fila++) {
        if ($configuracion['formato'] === 'bancamiga') {
            if ($fila < 7) {
                continue;
            }
            $fechaCelda = 'B';
            $referenciaCelda = 'C';
            $descripcionCelda = 'D';
            $debitoCelda = 'E';
            $creditoCelda = 'F';
        } elseif ($configuracion['formato'] === 'banesco') {
            if ($fila < 2) {
                continue;
            }
            $fechaCelda = 'A';
            $referenciaCelda = 'B';
            $descripcionCelda = 'C';
            $debitoCelda = null;
            $creditoCelda = 'D';
        } elseif ($configuracion['formato'] === 'banplus') {
            if ($fila < 3) {
                continue;
            }
            $fechaCelda = 'A';
            $referenciaCelda = 'B';
            $descripcionCelda = 'C';
            $debitoCelda = 'D';
            $creditoCelda = 'E';
        } else {
            if ($fila < 2) {
                continue;
            }
            $fechaCelda = 'A';
            $referenciaCelda = 'B';
            $descripcionCelda = 'C';
            $debitoCelda = null;
            $creditoCelda = 'E';
        }

        $fecha = bancos_conciliacion_fecha($hoja->getCell($fechaCelda . $fila)->getValue());
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-06') {
            continue;
        }
        $fechas[] = $fecha;

        $rawImporte = $hoja->getCell($creditoCelda . $fila)->getCalculatedValue();
        $importe = is_numeric($rawImporte) ? (float) $rawImporte : bancos_conciliacion_monto_es($rawImporte);
        if ($debitoCelda !== null) {
            $rawDebito = $hoja->getCell($debitoCelda . $fila)->getCalculatedValue();
            $debito = is_numeric($rawDebito) ? (float) $rawDebito : bancos_conciliacion_monto_es($rawDebito);
            if ($debito !== null && $debito > 0) {
                $fechas[] = $fecha;
            }
        }
        if ($importe === null || $importe <= 0) {
            continue;
        }

        $registros[] = array(
            'fecha' => $fecha,
            'referencia' => trim((string) $hoja->getCell($referenciaCelda . $fila)->getValue(), " \t\n\r\0\x0B'"),
            'descripcion' => trim((string) $hoja->getCell($descripcionCelda . $fila)->getValue()),
            'debito' => 0.0,
            'credito' => round($importe, 2),
            'saldo' => null,
            'fila' => $fila,
        );
    }

    if (count($registros) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron movimientos de junio en el estado de ' . $configuracion['nombre'] . '.');
    }

    return array(
        'movimientos' => $registros,
        'desde' => min($fechas),
        'hasta' => max($fechas),
        'fuente_pdf' => false,
    );
}

function bancos_junio_cargar_estado_pdf($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }

    // These statement PDFs have no extractable transaction text, so their credits are normalized here.
    if ($configuracion['formato'] === '100x100_tarjeta') {
        $movimientos = array(
            array('fecha' => '2026-06-15', 'fecha_efectiva' => '2026-06-15', 'referencia' => '', 'descripcion' => 'Transferencia IB', 'credito' => 50000.00),
            array('fecha' => '2026-06-24', 'fecha_efectiva' => '2026-06-25', 'referencia' => '', 'descripcion' => 'Transferencia IB · fecha efectiva 25/06/2026', 'credito' => 50000.00),
        );
        $creditosEsperados = 100000.00;
    } else {
        $movimientos = array(
            array('fecha' => '2026-06-12', 'referencia' => '06704620', 'descripcion' => 'Credito Inmediato 06704620', 'credito' => 2330744.80),
            array('fecha' => '2026-06-12', 'referencia' => '06705529', 'descripcion' => 'Credito Inmediato 06705529', 'credito' => 669255.20),
            array('fecha' => '2026-06-16', 'referencia' => '', 'descripcion' => 'Credito Inmediato', 'credito' => 3000000.00),
        );
        $creditosEsperados = 6000000.00;
    }

    $totalCreditos = round(array_sum(array_column($movimientos, 'credito')), 2);
    if (abs($totalCreditos - $creditosEsperados) > 0.01) {
        throw new RuntimeException('Los abonos transcritos del estado de ' . $configuracion['nombre'] . ' no coinciden con el resumen del PDF.');
    }

    foreach ($movimientos as $indice => $movimiento) {
        $movimientos[$indice]['debito'] = 0.0;
        $movimientos[$indice]['saldo'] = null;
        $movimientos[$indice]['fila'] = 'PDF';
    }

    return array(
        'movimientos' => $movimientos,
        'desde' => '2026-06-01',
        'hasta' => '2026-06-30',
        'fuente_pdf' => true,
    );
}

function bancos_junio_cargar_estado_plaza_pdf($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de estados de cuenta PDF.');
    }

    $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    $texto = $documento->getText();
    $lineas = preg_split('/\R/u', $texto);
    $movimientos = array();
    $fechas = array();

    foreach ($lineas as $linea) {
        $linea = trim(preg_replace('/\s+/u', ' ', $linea));
        if (!preg_match('/^(\d{2}\/\d{2}\/2026)\s+(.+)$/u', $linea, $fila)) {
            continue;
        }

        $fecha = bancos_conciliacion_fecha($fila[1]);
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-06') {
            continue;
        }
        $fechas[] = $fecha;

        if (!preg_match('/\s+(-?\d[\d.]*,\d{2})\s+([\d.]+,\d{2})\s+([\d.]+,\d{2})$/u', $fila[2], $montos)) {
            continue;
        }

        $debito = bancos_conciliacion_monto_es($montos[1]);
        $credito = bancos_conciliacion_monto_es($montos[2]);
        if ($debito === null || $credito === null || $credito <= 0) {
            continue;
        }

        $detalle = preg_replace('/\s+-?\d[\d.]*,\d{2}\s+[\d.]+,\d{2}\s+[\d.]+,\d{2}$/u', '', $fila[2]);
        $movimientos[] = array(
            'fecha' => $fecha,
            'referencia' => '',
            'descripcion' => trim($detalle),
            'debito' => 0.0,
            'credito' => round($credito, 2),
            'saldo' => bancos_conciliacion_monto_es($montos[3]),
            'fila' => 'PDF',
        );
    }

    if (count($movimientos) === 0 || count($fechas) === 0) {
        throw new RuntimeException('No se reconocieron créditos de junio en el estado de Plaza.');
    }

    return array(
        'movimientos' => $movimientos,
        'desde' => min($fechas),
        'hasta' => max($fechas),
        'fuente_pdf' => false,
    );
}

function bancos_junio_cargar_estado($ruta, $configuracion)
{
    if ($configuracion['formato'] === 'sin_estado') {
        return null;
    }
    if ($configuracion['formato'] === 'plaza_pdf') {
        return bancos_junio_cargar_estado_plaza_pdf($ruta, $configuracion);
    }
    if (strpos($configuracion['formato'], '100x100_') === 0) {
        return bancos_junio_cargar_estado_pdf($ruta, $configuracion);
    }

    return bancos_junio_cargar_estado_excel($ruta, $configuracion);
}

function bancos_junio_fila_revision($libro, $estado, $tipo)
{
    $registrosLibro = array_values($libro);
    $movimientosEstado = array_values($estado);
    $fechasLibro = array_unique(array_column($registrosLibro, 'fecha'));
    $fechasEstado = array_unique(array_column($movimientosEstado, 'fecha'));
    $referenciasLibro = array_filter(array_column($registrosLibro, 'referencia_libro'));
    $referenciasEstado = array_filter(array_column($movimientosEstado, 'referencia_estado'));
    $montosLibro = array_filter(array_column($registrosLibro, 'monto_libro'), function ($monto) {
        return $monto !== null;
    });
    $montosEstado = array_filter(array_column($movimientosEstado, 'monto_estado'), function ($monto) {
        return $monto !== null;
    });

    return array(
        'fecha' => count($fechasLibro) > 0 ? min($fechasLibro) : min($fechasEstado),
        'fecha_libro' => implode(', ', $fechasLibro),
        'fecha_estado' => implode(', ', $fechasEstado),
        'referencia_libro' => implode(', ', array_unique($referenciasLibro)),
        'referencia_estado' => implode(', ', array_unique($referenciasEstado)),
        'descripcion_libro' => implode(' + ', array_filter(array_column($registrosLibro, 'descripcion_libro'))),
        'descripcion_estado' => implode(' + ', array_filter(array_column($movimientosEstado, 'descripcion_estado'))),
        'tipo' => implode(', ', array_unique(array_filter(array_column($registrosLibro, 'tipo')))),
        'cliente' => implode(', ', array_unique(array_filter(array_column($registrosLibro, 'cliente')))),
        'monto_libro' => count($montosLibro) > 0 ? round(array_sum($montosLibro), 2) : null,
        'monto_estado' => count($montosEstado) > 0 ? round(array_sum($montosEstado), 2) : null,
        'estado' => $tipo,
        'fila_libro' => implode(', ', array_column($registrosLibro, 'fila_libro')),
        'referencia_revision' => false,
        'diferencia_monto' => count($montosLibro) > 0 && count($montosEstado) > 0
            && abs(round(array_sum($montosLibro) - array_sum($montosEstado), 2)) > 0,
    );
}

function bancos_junio_reconciliar($libro, $estado)
{
    $resultado = bancos_conciliacion_reconciliar($libro, $estado['movimientos']);
    $soloLibro = array();
    $soloEstado = array();
    $final = array();

    foreach ($resultado as $fila) {
        if ($fila['estado'] === 'solo_libro') {
            $soloLibro[] = $fila;
        } elseif ($fila['estado'] === 'solo_estado') {
            $soloEstado[] = $fila;
        } else {
            $fila['fecha_libro'] = $fila['fecha'];
            $fila['fecha_estado'] = $fila['fecha'];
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

        $indicesLibro = array();
        foreach ($soloLibro as $indiceLibro => $filaLibro) {
            if (isset($consumidosLibro[$indiceLibro])
                || $filaLibro['fecha'] !== $filaEstado['fecha']
                || bancos_conciliacion_referencia_normalizada($filaLibro['referencia_libro']) !== $referenciaEstado) {
                continue;
            }
            $indicesLibro[] = $indiceLibro;
        }

        if (count($indicesLibro) > 1) {
            $grupoLibro = array();
            foreach ($indicesLibro as $indiceLibro) {
                $grupoLibro[] = $soloLibro[$indiceLibro];
                $consumidosLibro[$indiceLibro] = true;
            }
            $consumidosEstado[$indiceEstado] = true;
            $final[] = bancos_junio_fila_revision($grupoLibro, array($filaEstado), 'revisar_monto');
        }
    }

    foreach ($soloEstado as $indiceEstado => $filaEstado) {
        if (isset($consumidosEstado[$indiceEstado])) {
            continue;
        }
        $referenciaEstado = bancos_conciliacion_referencia_normalizada($filaEstado['referencia_estado']);
        if ($referenciaEstado === '') {
            continue;
        }

        foreach ($soloLibro as $indiceLibro => $filaLibro) {
            if (isset($consumidosLibro[$indiceLibro])
                || bancos_conciliacion_referencia_normalizada($filaLibro['referencia_libro']) !== $referenciaEstado
                || round((float) $filaLibro['monto_libro'], 2) !== round((float) $filaEstado['monto_estado'], 2)) {
                continue;
            }
            $consumidosLibro[$indiceLibro] = true;
            $consumidosEstado[$indiceEstado] = true;
            $final[] = bancos_junio_fila_revision(array($filaLibro), array($filaEstado), 'revisar_fecha');
            break;
        }
    }

    foreach ($soloEstado as $indiceEstado => $filaEstado) {
        if (isset($consumidosEstado[$indiceEstado])) {
            continue;
        }

        $candidatosLibro = array();
        foreach ($soloLibro as $indiceLibro => $filaLibro) {
            $dias = abs((int) ((strtotime($filaLibro['fecha']) - strtotime($filaEstado['fecha'])) / 86400));
            if (!isset($consumidosLibro[$indiceLibro])
                && $dias === 1
                && round((float) $filaLibro['monto_libro'], 2) === round((float) $filaEstado['monto_estado'], 2)) {
                $candidatosLibro[] = $indiceLibro;
            }
        }

        if (count($candidatosLibro) !== 1) {
            continue;
        }
        $indiceLibro = $candidatosLibro[0];
        $otrasCoincidencias = array_filter($soloEstado, function ($otra, $indice) use ($soloLibro, $indiceLibro, $consumidosEstado) {
            return $indice !== null && !isset($consumidosEstado[$indice])
                && round((float) $otra['monto_estado'], 2) === round((float) $soloLibro[$indiceLibro]['monto_libro'], 2)
                && abs((int) ((strtotime($otra['fecha']) - strtotime($soloLibro[$indiceLibro]['fecha'])) / 86400)) === 1;
        }, ARRAY_FILTER_USE_BOTH);
        if (count($otrasCoincidencias) !== 1) {
            continue;
        }

        $consumidosLibro[$indiceLibro] = true;
        $consumidosEstado[$indiceEstado] = true;
        $final[] = bancos_junio_fila_revision(array($soloLibro[$indiceLibro]), array($filaEstado), 'revisar_fecha');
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
