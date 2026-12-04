<?php

function bancos_conciliacion_configuracion()
{
    $base = __DIR__ . '/../storage/private/bancos_mayo_2026';

    return array(
        'banesco' => array(
            'nombre' => 'Banesco',
            'hoja' => 'BANESCO',
            'estado' => 'ESTADO DE CUENTA MAYO BANESCO.pdf',
            'libro' => 'BANCOS MAYO 2026.xlsx',
            'formato' => 'monto_firmado',
        ),
        'bancamiga' => array(
            'nombre' => 'Bancamiga',
            'hoja' => 'BANCAMIGA',
            'estado' => 'ESTADO DE CUENTA BANCAMIGA MAYO.pdf',
            'libro' => 'BANCOS MAYO 2026.xlsx',
            'formato' => 'tres_columnas',
        ),
        'banplus' => array(
            'nombre' => 'Banplus',
            'hoja' => 'BANPLUS',
            'estado' => 'ESTADO DE CUENTA MAYO BANPLUS.pdf',
            'libro' => 'BANCOS MAYO 2026.xlsx',
            'formato' => 'saldo',
        ),
        'plaza' => array(
            'nombre' => 'Plaza',
            'hoja' => 'PLAZA',
            'estado' => 'ESTADO DE CUENTA MAYO PLAZA.pdf',
            'libro' => 'BANCOS MAYO 2026.xlsx',
            'formato' => 'tres_columnas',
        ),
        'venezuela' => array(
            'nombre' => 'Venezuela',
            'hoja' => 'VENEZUELA',
            'estado' => 'ESTADO DE CUENTA MAYO VENEZUELA.pdf',
            'libro' => 'BANCOS MAYO 2026.xlsx',
            'formato' => 'tres_columnas',
        ),
        '100x100_tarjeta' => array(
            'nombre' => '100% Banco · Tarjeta',
            'hoja' => '100X100TAR',
            'estado' => '',
            'libro' => 'BANCOS MAYO 2026.xlsx',
            'formato' => 'sin_estado',
        ),
        '100x100_transferencia' => array(
            'nombre' => '100% Banco · Transferencias',
            'hoja' => '100X100',
            'estado' => '',
            'libro' => 'BANCOS MAYO 2026.xlsx',
            'formato' => 'sin_estado',
        ),
    );
}

function bancos_conciliacion_monto_es($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }

    $negative = strpos($value, '-') !== false;
    $normalized = str_replace(array('.', ' ', '-'), '', $value);
    $normalized = str_replace(',', '.', $normalized);
    if (!is_numeric($normalized)) {
        return null;
    }

    $amount = (float) $normalized;

    return $negative ? -$amount : $amount;
}

function bancos_conciliacion_fecha($value)
{
    if ($value instanceof DateTimeInterface) {
        return $value->format('Y-m-d');
    }

    if (is_numeric($value)) {
        try {
            return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        } catch (Throwable $e) {
            return null;
        }
    }

    $value = trim((string) $value);
    foreach (array('!d/m/Y', '!d-m-Y', '!Y-m-d') as $format) {
        $date = DateTime::createFromFormat($format, $value);
        if ($date instanceof DateTime && $date->format(substr($format, 1)) === $value) {
            return $date->format('Y-m-d');
        }
    }

    return null;
}

function bancos_conciliacion_cargar_libro($ruta, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el libro de ingresos de mayo.');
    }
    if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
        throw new RuntimeException('No está disponible el lector de documentos Excel.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $libro->getSheetByName($configuracion['hoja']);
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la pestaña ' . $configuracion['hoja'] . ' en el libro de ingresos.');
    }

    $encabezados = array();
    foreach (array('A' => 'FECHA', 'B' => 'REFERENCIA', 'C' => 'DESCRIPCION', 'D' => 'MONTO') as $columna => $esperado) {
        $encabezados[$columna] = strtoupper(trim((string) $hoja->getCell($columna . '1')->getValue()));
        if ($encabezados[$columna] !== $esperado) {
            throw new RuntimeException('La estructura de la pestaña ' . $configuracion['hoja'] . ' no coincide con la esperada.');
        }
    }

    $registros = array();
    for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
        $fecha = bancos_conciliacion_fecha($hoja->getCell('A' . $fila)->getValue());
        $monto = $hoja->getCell('D' . $fila)->getCalculatedValue();
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-05' || !is_numeric($monto)) {
            continue;
        }
        if ((float) $monto <= 0) {
            continue;
        }

        $registros[] = array(
            'fecha' => $fecha,
            'referencia' => trim((string) $hoja->getCell('B' . $fila)->getValue(), " \t\n\r\0\x0B'"),
            'descripcion' => trim((string) $hoja->getCell('C' . $fila)->getValue()),
            'monto' => round((float) $monto, 2),
            'tipo' => trim((string) $hoja->getCell('G' . $fila)->getValue()),
            'cliente' => trim((string) $hoja->getCell('H' . $fila)->getValue()),
            'observacion' => trim((string) $hoja->getCell('I' . $fila)->getValue()),
            'fila' => $fila,
            'conciliado' => false,
        );
    }

    return $registros;
}

function bancos_conciliacion_referencia_pdf($segmento, $fecha, $banco)
{
    $resto = preg_replace('/' . preg_quote($fecha, '/') . '/', ' ', $segmento, 1);
    $resto = trim((string) $resto);

    if ($banco === 'venezuela' && preg_match('/^\s*(\d{8,})/', $resto, $coincidencia)) {
        return $coincidencia[1];
    }
    if (preg_match('/^\s*(\d{6,})/', $resto, $coincidencia)) {
        return $coincidencia[1];
    }
    if ($banco === 'plaza' && preg_match('/\b([VJ]\d{7,})\b/i', $resto, $coincidencia)) {
        return $coincidencia[1];
    }

    return '';
}

function bancos_conciliacion_descripcion_pdf($segmento, $fecha)
{
    $descripcion = preg_replace('/' . preg_quote($fecha, '/') . '/', ' ', $segmento, 1);
    $descripcion = preg_replace('/\s*-?\d[\d.]*,\d{2}(?:\s*-?\d[\d.]*,\d{2}){1,3}\s*$/', '', $descripcion);
    $descripcion = preg_replace('/^\s*\d{6,}/', '', $descripcion);
    $descripcion = trim(preg_replace('/\s+/u', ' ', $descripcion));

    return $descripcion !== '' ? $descripcion : 'Movimiento bancario';
}

function bancos_conciliacion_cargar_estado_firmado($documento, $configuracion)
{
    $registros = array();
    $debitos = 0;
    foreach ($documento->getPages() as $pagina) {
        $lineas = preg_split('/\R/u', $pagina->getText());
        foreach ($lineas as $linea) {
            $linea = trim(preg_replace('/\s+/u', ' ', $linea));
            if (!preg_match('/^(\d{2}\/\d{2}\/2026)\s*(.*?)\s+(-?\d[\d.]*,?\d{0,2})$/u', $linea, $coincidencia)) {
                continue;
            }

            $fecha = bancos_conciliacion_fecha($coincidencia[1]);
            $importe = bancos_conciliacion_monto_es($coincidencia[3]);
            if ($fecha === null || substr($fecha, 0, 7) !== '2026-05' || $importe === null || abs($importe) < 0.0001) {
                continue;
            }

            $detalle = trim($coincidencia[2]);
            $descripcion = preg_replace('/^\d{6,}/', '', $detalle);
            $descripcion = trim(preg_replace('/\s+/u', ' ', $descripcion));
            $referencia = preg_match('/^(\d{6,})/', $detalle, $referenciaEncontrada)
                ? $referenciaEncontrada[1]
                : '';

            if ($importe < 0) {
                $debitos++;
            }
            $registros[] = array(
                'fecha' => $fecha,
                'referencia' => $referencia,
                'descripcion' => $descripcion !== '' ? $descripcion : 'Movimiento bancario',
                'debito' => $importe < 0 ? abs($importe) : 0.0,
                'credito' => $importe > 0 ? $importe : 0.0,
                'saldo' => null,
            );
        }
    }

    if (count($registros) === 0) {
        throw new RuntimeException('No se pudieron leer movimientos del estado de ' . $configuracion['nombre'] . '.');
    }

    $fechas = array_column($registros, 'fecha');

    return array(
        'movimientos' => $registros,
        'diagnosticos' => array(
            'filas' => count($registros),
            'depositos' => count(array_filter($registros, function ($registro) {
                return $registro['credito'] > 0;
            })),
            'total_resumen' => null,
            'debitos' => $debitos,
        ),
        'desde' => min($fechas),
        'hasta' => max($fechas),
    );
}

function bancos_conciliacion_cargar_estado($ruta, $banco, $configuracion)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta de ' . $configuracion['nombre'] . '.');
    }
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de estados de cuenta PDF.');
    }

    $parser = new \Smalot\PdfParser\Parser();
    $documento = $parser->parseFile($ruta);
    if ($configuracion['formato'] === 'monto_firmado') {
        return bancos_conciliacion_cargar_estado_firmado($documento, $configuracion);
    }

    $texto = preg_replace('/\s+/u', ' ', $documento->getText());
    preg_match_all('/(\d{2}[\/-]\d{2}[\/-]2026)/', $texto, $fechas, PREG_OFFSET_CAPTURE);
    if (count($fechas[0]) === 0) {
        throw new RuntimeException('No se reconocieron fechas de movimientos en el estado de ' . $configuracion['nombre'] . '.');
    }

    $saldoAnterior = null;
    if ($configuracion['formato'] === 'saldo' && preg_match('/Saldo\s+Inicial\s*([\d.]+,\d{2})/iu', $texto, $saldoInicial)) {
        $saldoAnterior = bancos_conciliacion_monto_es($saldoInicial[1]);
    }

    $registros = array();
    $diagnosticos = array('filas' => 0, 'depositos' => 0, 'total_resumen' => null);
    $totalFechas = count($fechas[0]);
    for ($indice = 0; $indice < $totalFechas; $indice++) {
        $coincidenciaFecha = $fechas[0][$indice][0];
        $inicio = $fechas[0][$indice][1];
        $fin = $indice + 1 < $totalFechas ? $fechas[0][$indice + 1][1] : strlen($texto);
        $segmento = trim(substr($texto, $inicio, $fin - $inicio));
        $segmentoPlano = strtolower($segmento);
        if (strpos($segmentoPlano, 'período del') !== false
            || strpos($segmentoPlano, 'periodo del') !== false
            || strpos($segmentoPlano, 'fecha de corte') !== false
            || strpos($segmentoPlano, 'resumen total créditos') !== false
            || strpos($segmentoPlano, 'resumen estado de cuenta') !== false
            || strpos($segmentoPlano, 'saldo final del período') !== false
            || strpos($segmentoPlano, 'saldo final del periodo') !== false) {
            continue;
        }

        $fecha = bancos_conciliacion_fecha(str_replace('-', '/', $coincidenciaFecha));
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-05') {
            continue;
        }

        preg_match_all('/-?\d[\d.]*,\d{2}/', $segmento, $montos);
        $montos = $montos[0];
        if ($configuracion['formato'] === 'saldo') {
            if (count($montos) < 2) {
                continue;
            }
            $importe = bancos_conciliacion_monto_es($montos[count($montos) - 2]);
            $saldo = bancos_conciliacion_monto_es($montos[count($montos) - 1]);
            if ($saldo === null || $importe === null) {
                continue;
            }
            if ($saldoAnterior === null) {
                $saldoAnterior = $saldo + $importe;
            }
            $variacion = round($saldo - $saldoAnterior, 2);
            $creditoPorDescripcion = preg_match('/NC(?:\s|Transf|Reverso|Credito|Crédito)|Nota de Crédito|Abono/iu', $segmento) === 1;
            $debitoPorDescripcion = preg_match('/ND\s|Comision|Comisión|Mantenimiento|Emision|Emisión|Cargo/iu', $segmento) === 1;
            if ($creditoPorDescripcion) {
                $debito = 0.0;
                $credito = abs($importe);
            } elseif ($debitoPorDescripcion || $variacion < -0.01) {
                $debito = abs($importe);
                $credito = 0.0;
            } else {
                $debito = 0.0;
                $credito = abs($importe);
            }
            $saldoAnterior = $saldo;
        } else {
            if (count($montos) < 3) {
                continue;
            }
            $debito = abs((float) bancos_conciliacion_monto_es($montos[count($montos) - 3]));
            $credito = abs((float) bancos_conciliacion_monto_es($montos[count($montos) - 2]));
            $saldo = bancos_conciliacion_monto_es($montos[count($montos) - 1]);
            if ($saldo === null) {
                continue;
            }
        }

        if ($debito <= 0 && $credito <= 0) {
            continue;
        }

        $diagnosticos['filas']++;
        if ($credito > 0) {
            $diagnosticos['depositos']++;
        }
        $registros[] = array(
            'fecha' => $fecha,
            'referencia' => bancos_conciliacion_referencia_pdf($segmento, $coincidenciaFecha, $banco),
            'descripcion' => bancos_conciliacion_descripcion_pdf($segmento, $coincidenciaFecha),
            'debito' => round($debito, 2),
            'credito' => round($credito, 2),
            'saldo' => round($saldo, 2),
        );
    }

    if (count($registros) === 0) {
        throw new RuntimeException('No se pudieron leer movimientos del estado de ' . $configuracion['nombre'] . '.');
    }

    if ($banco === 'plaza' && preg_match('/Total\s+CR\s+Bs\.\s*([\d.]+,\d{2})/iu', $texto, $coincidenciaResumen)) {
        $resumen = bancos_conciliacion_monto_es($coincidenciaResumen[1]);
    } elseif (preg_match('/Resumen.*?(-?\d[\d.]*,\d{2})\s*Saldo\s*(?:Final|Actual)/isu', $texto, $coincidenciaResumen)) {
        $resumen = bancos_conciliacion_monto_es($coincidenciaResumen[1]);
    } else {
        $resumen = null;
    }
    if ($resumen !== null) {
        $totalCreditos = round(array_sum(array_column($registros, 'credito')), 2);
        if (abs($totalCreditos - $resumen) > 0.01) {
            throw new RuntimeException(
                'Los créditos extraídos del estado de ' . $configuracion['nombre'] .
                ' (' . number_format($totalCreditos, 2, ',', '.') .
                ') no concilian con su resumen (' . number_format($resumen, 2, ',', '.') . ').'
            );
        }
        $diagnosticos['total_resumen'] = $resumen;
    }

    $fechasMovimientos = array_column($registros, 'fecha');

    return array(
        'movimientos' => $registros,
        'diagnosticos' => $diagnosticos,
        'desde' => min($fechasMovimientos),
        'hasta' => max($fechasMovimientos),
    );
}

function bancos_conciliacion_referencia_normalizada($referencia)
{
    return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $referencia)));
}

function bancos_conciliacion_cruzar_egresos($ingresos, $egresos, $diasMaximos)
{
    $candidatosPorIngreso = array();
    $candidatosMismoDiaPorIngreso = array();
    $candidatosMismoDiaPorEgreso = array();
    $egresosConCandidatoMismoDia = array();

    foreach ($ingresos as $indiceIngreso => $ingreso) {
        $fechaIngreso = strtotime($ingreso['fecha']);
        if ($fechaIngreso === false || !is_numeric($ingreso['monto']) || (float) $ingreso['monto'] <= 0) {
            throw new InvalidArgumentException('Cada ingreso para cruce debe tener fecha e importe válidos.');
        }

        foreach ($egresos as $indiceEgreso => $egreso) {
            $fechaEgreso = strtotime($egreso['fecha']);
            if ($fechaEgreso === false || !is_numeric($egreso['monto']) || (float) $egreso['monto'] <= 0) {
                throw new InvalidArgumentException('Cada egreso para cruce debe tener fecha e importe válidos.');
            }

            $diferenciaDias = abs((int) (($fechaIngreso - $fechaEgreso) / 86400));
            if ($diferenciaDias > $diasMaximos
                || (int) round((float) $ingreso['monto'] * 100) !== (int) round((float) $egreso['monto'] * 100)) {
                continue;
            }
            $candidatosPorIngreso[$indiceIngreso][] = $indiceEgreso;
            if ($diferenciaDias === 0) {
                $candidatosMismoDiaPorIngreso[$indiceIngreso][] = $indiceEgreso;
                $candidatosMismoDiaPorEgreso[$indiceEgreso][] = $indiceIngreso;
                $egresosConCandidatoMismoDia[$indiceEgreso] = true;
            }
        }
    }

    $coincidencias = array();
    $ambiguos = array();
    $ingresosUsados = array();
    $egresosUsados = array();
    foreach ($ingresos as $indiceIngreso => $ingreso) {
        $candidatos = isset($candidatosMismoDiaPorIngreso[$indiceIngreso])
            ? $candidatosMismoDiaPorIngreso[$indiceIngreso]
            : array();
        if (count($candidatos) === 1 && count($candidatosMismoDiaPorEgreso[$candidatos[0]]) === 1) {
            $coincidencias[$ingreso['id']] = $egresos[$candidatos[0]];
            $ingresosUsados[$indiceIngreso] = true;
            $egresosUsados[$candidatos[0]] = true;
        } elseif (count($candidatos) > 0) {
            foreach ($candidatos as $indiceEgreso) {
                $ambiguos[$ingreso['id']][] = $egresos[$indiceEgreso];
            }
        }
    }

    $candidatosFallbackPorIngreso = array();
    $candidatosFallbackPorEgreso = array();
    foreach ($ingresos as $indiceIngreso => $ingreso) {
        if (isset($candidatosMismoDiaPorIngreso[$indiceIngreso])) {
            continue;
        }
        foreach (isset($candidatosPorIngreso[$indiceIngreso]) ? $candidatosPorIngreso[$indiceIngreso] : array() as $indiceEgreso) {
            if (isset($egresosConCandidatoMismoDia[$indiceEgreso]) || isset($egresosUsados[$indiceEgreso])) {
                continue;
            }
            $candidatosFallbackPorIngreso[$indiceIngreso][] = $indiceEgreso;
            $candidatosFallbackPorEgreso[$indiceEgreso][] = $indiceIngreso;
        }
    }

    foreach ($ingresos as $indiceIngreso => $ingreso) {
        if (isset($ingresosUsados[$indiceIngreso]) || isset($candidatosMismoDiaPorIngreso[$indiceIngreso])) {
            continue;
        }
        $candidatos = isset($candidatosFallbackPorIngreso[$indiceIngreso])
            ? $candidatosFallbackPorIngreso[$indiceIngreso]
            : array();
        if (count($candidatos) === 1 && count($candidatosFallbackPorEgreso[$candidatos[0]]) === 1) {
            $coincidencias[$ingreso['id']] = $egresos[$candidatos[0]];
            $ingresosUsados[$indiceIngreso] = true;
            $egresosUsados[$candidatos[0]] = true;
        } elseif (count($candidatos) > 0) {
            foreach ($candidatos as $indiceEgreso) {
                $ambiguos[$ingreso['id']][] = $egresos[$indiceEgreso];
            }
        }
    }

    return array('coincidencias' => $coincidencias, 'ambiguos' => $ambiguos);
}

function bancos_conciliacion_buscar_suma($candidatos, $objetivo)
{
    if (count($candidatos) < 2 || count($candidatos) > 40) {
        return null;
    }

    usort($candidatos, function ($izquierda, $derecha) {
        return $derecha['centavos'] <=> $izquierda['centavos'];
    });

    $estados = array(0 => array());
    foreach ($candidatos as $candidato) {
        $anteriores = $estados;
        foreach ($anteriores as $suma => $indices) {
            $nuevaSuma = (int) $suma + $candidato['centavos'];
            if ($nuevaSuma > $objetivo + 1 || isset($estados[$nuevaSuma])) {
                continue;
            }

            $nuevosIndices = $indices;
            $nuevosIndices[] = $candidato['indice'];
            $estados[$nuevaSuma] = $nuevosIndices;
        }

        if (count($estados) > 50000) {
            return null;
        }
    }

    foreach (array($objetivo, $objetivo - 1, $objetivo + 1) as $sumaObjetivo) {
        if (isset($estados[$sumaObjetivo]) && count($estados[$sumaObjetivo]) > 1) {
            return $estados[$sumaObjetivo];
        }
    }

    return null;
}

function bancos_conciliacion_reconciliar($libro, $estado)
{
    $matches = array();
    $libroConciliado = array();
    $estadoConciliado = array();
    $libroPorReferencia = array();
    $estadoPorReferencia = array();

    foreach ($libro as $indiceLibro => $registro) {
        $referencia = bancos_conciliacion_referencia_normalizada($registro['referencia']);
        if ($referencia === '') {
            continue;
        }

        $clave = $registro['fecha'] . '|' . $referencia;
        $libroPorReferencia[$clave][] = $indiceLibro;
    }

    foreach ($estado as $indiceEstado => $movimiento) {
        if ($movimiento['credito'] <= 0) {
            continue;
        }
        $referencia = bancos_conciliacion_referencia_normalizada($movimiento['referencia']);
        if ($referencia === '') {
            continue;
        }

        $clave = $movimiento['fecha'] . '|' . $referencia;
        $estadoPorReferencia[$clave][] = $indiceEstado;
    }

    foreach ($libroPorReferencia as $clave => $indicesLibro) {
        $indicesEstado = isset($estadoPorReferencia[$clave]) ? $estadoPorReferencia[$clave] : array();
        if (count($indicesLibro) !== 1 || count($indicesEstado) !== 1) {
            continue;
        }

        $indiceLibro = $indicesLibro[0];
        $indiceEstado = $indicesEstado[0];
        $libroConciliado[$indiceLibro] = true;
        $estadoConciliado[$indiceEstado] = true;
        $matches[] = array(
            'libro' => array($indiceLibro),
            'estado' => array($indiceEstado),
            'referencia_revision' => false,
        );
    }

    foreach ($estado as $indiceEstado => $movimiento) {
        if ($movimiento['credito'] <= 0 || isset($estadoConciliado[$indiceEstado])) {
            continue;
        }

        $candidatos = array();
        foreach ($libro as $indiceLibro => $registro) {
            if (isset($libroConciliado[$indiceLibro]) || $registro['fecha'] !== $movimiento['fecha']) {
                continue;
            }

            $diferencia = abs((int) round($registro['monto'] * 100) - (int) round($movimiento['credito'] * 100));
            if ($diferencia <= 1) {
                $referenciaLibro = bancos_conciliacion_referencia_normalizada($registro['referencia']);
                $referenciaEstado = bancos_conciliacion_referencia_normalizada($movimiento['referencia']);
                $referenciaCoincide = $referenciaLibro !== '' && $referenciaEstado !== ''
                    && ($referenciaLibro === $referenciaEstado
                        || strpos($referenciaEstado, $referenciaLibro) !== false
                        || strpos($referenciaLibro, $referenciaEstado) !== false);
                $candidatos[] = array('indice' => $indiceLibro, 'referencia_coincide' => $referenciaCoincide, 'diferencia' => $diferencia);
            }
        }

        usort($candidatos, function ($izquierda, $derecha) {
            if ($izquierda['referencia_coincide'] !== $derecha['referencia_coincide']) {
                return $izquierda['referencia_coincide'] ? -1 : 1;
            }

            return $izquierda['diferencia'] <=> $derecha['diferencia'];
        });

        if (count($candidatos) > 0) {
            $indiceLibro = $candidatos[0]['indice'];
            $libroConciliado[$indiceLibro] = true;
            $estadoConciliado[$indiceEstado] = true;
            $matches[] = array(
                'libro' => array($indiceLibro),
                'estado' => array($indiceEstado),
                'referencia_revision' => !$candidatos[0]['referencia_coincide']
                    && trim((string) $libro[$indiceLibro]['referencia']) !== ''
                    && trim((string) $movimiento['referencia']) !== '',
            );
        }
    }

    foreach ($estado as $indiceEstado => $movimiento) {
        if ($movimiento['credito'] <= 0 || isset($estadoConciliado[$indiceEstado])) {
            continue;
        }

        $candidatos = array();
        foreach ($libro as $indiceLibro => $registro) {
            if (!isset($libroConciliado[$indiceLibro]) && $registro['fecha'] === $movimiento['fecha']) {
                $candidatos[] = array('indice' => $indiceLibro, 'centavos' => (int) round($registro['monto'] * 100));
            }
        }

        $indicesLibro = bancos_conciliacion_buscar_suma($candidatos, (int) round($movimiento['credito'] * 100));
        if ($indicesLibro !== null) {
            foreach ($indicesLibro as $indiceLibro) {
                $libroConciliado[$indiceLibro] = true;
            }
            $estadoConciliado[$indiceEstado] = true;
            $matches[] = array('libro' => $indicesLibro, 'estado' => array($indiceEstado), 'referencia_revision' => false);
        }
    }

    foreach ($libro as $indiceLibro => $registro) {
        if (isset($libroConciliado[$indiceLibro])) {
            continue;
        }

        $candidatos = array();
        foreach ($estado as $indiceEstado => $movimiento) {
            if ($movimiento['credito'] > 0 && !isset($estadoConciliado[$indiceEstado]) && $movimiento['fecha'] === $registro['fecha']) {
                $candidatos[] = array('indice' => $indiceEstado, 'centavos' => (int) round($movimiento['credito'] * 100));
            }
        }

        $indicesEstado = bancos_conciliacion_buscar_suma($candidatos, (int) round($registro['monto'] * 100));
        if ($indicesEstado !== null) {
            foreach ($indicesEstado as $indiceEstado) {
                $estadoConciliado[$indiceEstado] = true;
            }
            $libroConciliado[$indiceLibro] = true;
            $matches[] = array('libro' => array($indiceLibro), 'estado' => $indicesEstado, 'referencia_revision' => false);
        }
    }

    $resultado = array();
    foreach ($matches as $match) {
        $registrosLibro = array();
        foreach ($match['libro'] as $indiceLibro) {
            $registrosLibro[] = $libro[$indiceLibro];
        }
        $movimientosEstado = array();
        foreach ($match['estado'] as $indiceEstado) {
            $movimientosEstado[] = $estado[$indiceEstado];
        }

        $montosLibro = array_sum(array_column($registrosLibro, 'monto'));
        $montosEstado = array_sum(array_column($movimientosEstado, 'credito'));
        $fecha = $registrosLibro[0]['fecha'];
        $filasLibro = array();
        foreach ($registrosLibro as $registroLibro) {
            $filasLibro = array_merge($filasLibro, array_map('trim', explode(',', (string) $registroLibro['fila'])));
        }
        $coincidenciaAgrupada = count($registrosLibro) > 1
            || count($movimientosEstado) > 1
            || count($filasLibro) > count($registrosLibro);
        $resultado[] = array(
            'fecha' => $fecha,
            'referencia_libro' => implode(', ', array_filter(array_column($registrosLibro, 'referencia'))),
            'referencia_estado' => implode(', ', array_filter(array_column($movimientosEstado, 'referencia'))),
            'descripcion_libro' => implode(' + ', array_filter(array_column($registrosLibro, 'descripcion'))),
            'descripcion_estado' => implode(' + ', array_filter(array_column($movimientosEstado, 'descripcion'))),
            'tipo' => implode(', ', array_unique(array_filter(array_column($registrosLibro, 'tipo')))),
            'cliente' => implode(', ', array_unique(array_filter(array_column($registrosLibro, 'cliente')))),
            'monto_libro' => round($montosLibro, 2),
            'monto_estado' => round($montosEstado, 2),
            'referencia_revision' => $match['referencia_revision'],
            'diferencia_monto' => abs(round($montosLibro, 2) - round($montosEstado, 2)) > 0,
            'estado' => abs(round($montosLibro, 2) - round($montosEstado, 2)) > 0
                ? 'revisar_monto'
                : ($match['referencia_revision'] ? 'revisar_referencia' : ($coincidenciaAgrupada ? 'coincide_agrupado' : 'coincide')),
            'fila_libro' => implode(', ', array_column($registrosLibro, 'fila')),
        );
    }
    foreach ($estado as $indiceEstado => $movimiento) {
        if ($movimiento['credito'] > 0 && !isset($estadoConciliado[$indiceEstado])) {
            $resultado[] = array(
                'fecha' => $movimiento['fecha'],
                'referencia_libro' => '',
                'referencia_estado' => $movimiento['referencia'],
                'descripcion_libro' => '',
                'descripcion_estado' => $movimiento['descripcion'],
                'tipo' => '',
                'cliente' => '',
                'monto_libro' => null,
                'monto_estado' => $movimiento['credito'],
                'estado' => 'solo_estado',
                'fila_libro' => null,
            );
        }
    }
    foreach ($libro as $indiceLibro => $registro) {
        if (!isset($libroConciliado[$indiceLibro])) {
            $resultado[] = array(
                'fecha' => $registro['fecha'],
                'referencia_libro' => $registro['referencia'],
                'referencia_estado' => '',
                'descripcion_libro' => $registro['descripcion'],
                'descripcion_estado' => '',
                'tipo' => $registro['tipo'],
                'cliente' => $registro['cliente'],
                'monto_libro' => $registro['monto'],
                'monto_estado' => null,
                'estado' => 'solo_libro',
                'fila_libro' => $registro['fila'],
            );
        }
    }

    usort($resultado, function ($izquierda, $derecha) {
        $fecha = strcmp($izquierda['fecha'], $derecha['fecha']);
        if ($fecha !== 0) {
            return $fecha;
        }

        return strcmp($izquierda['estado'], $derecha['estado']);
    });

    return $resultado;
}
