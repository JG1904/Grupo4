<?php

function saldos_semestre_i_monto($valor)
{
    if (is_numeric($valor)) {
        return (float) $valor;
    }

    $valor = trim(html_entity_decode((string) $valor, ENT_QUOTES, 'UTF-8'));
    $valor = preg_replace('/[^0-9,.\-+]/u', '', $valor);
    if ($valor === '' || $valor === '-' || $valor === '+') {
        return 0.0;
    }
    if (strpos($valor, ',') !== false) {
        $valor = str_replace('.', '', $valor);
        $valor = str_replace(',', '.', $valor);
    }

    return (float) $valor;
}

function saldos_semestre_i_fecha($valor)
{
    if ($valor instanceof DateTimeInterface) {
        return $valor->format('Y-m-d');
    }
    if (is_numeric($valor) && (float) $valor > 20000 && (float) $valor < 80000) {
        return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $valor)->format('Y-m-d');
    }

    $valor = trim((string) $valor);
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{2})$/', $valor, $partes)) {
        $valor = $partes[1] . '/' . $partes[2] . '/20' . $partes[3];
    }
    foreach (array('!d/m/Y H:i:s', '!d/m/Y H:i', '!d/m/Y', '!d/m/y H:i:s', '!d/m/y H:i', '!d/m/y', '!Y/m/d H:i:s', '!Y/m/d H:i', '!Y/m/d', '!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d') as $formato) {
        $fecha = DateTime::createFromFormat($formato, $valor);
        if ($fecha instanceof DateTime) {
            return $fecha->format('Y-m-d');
        }
    }

    return null;
}

function saldos_semestre_i_fecha_hora($valor)
{
    if ($valor instanceof DateTimeInterface) {
        return $valor->format('Y-m-d H:i:s');
    }
    $fecha = saldos_semestre_i_fecha($valor);
    if ($fecha === null) {
        return null;
    }
    $hora = preg_match('/\b(\d{1,2}:\d{2}(?::\d{2})?)\b/', (string) $valor, $coincidencia)
        ? $coincidencia[1]
        : '00:00:00';
    if (strlen($hora) === 5) {
        $hora .= ':00';
    }

    return $fecha . ' ' . $hora;
}

function saldos_semestre_i_categoria($descripcion, $tipo = '')
{
    $texto = mb_strtoupper(trim((string) $descripcion . ' ' . (string) $tipo), 'UTF-8');
    $texto = strtr($texto, array('Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N'));
    if (preg_match('/\b(COMISION|COMISIONES|MANTENIMIENTO|TARIFA BANCARIA)\b/', $texto)
        || preg_match('/\bCOM\.?\s*(TRF|TRANSFERENCIA|P2P)\b/', $texto)) {
        return 'Comisiones bancarias';
    }
    if (preg_match('/\b(COMPRA|POS|PUNTO DE VENTA|CONSUMO|TARJETA DEBITO)\b/', $texto)) {
        return 'Compras / puntos de venta';
    }
    if (preg_match('/\b(INTERES|INTERESES)\b/', $texto)) {
        return 'Intereses';
    }
    if (preg_match('/\b(RETENCION|IMPUESTO|ISLR|IVA|TAX)\b/', $texto)) {
        return 'Impuestos / retenciones';
    }
    if (preg_match('/\b(TRANSFER|TRF|TRASLADO|CREDITO INMEDIATO|P2P)\b/', $texto)) {
        return 'Transferencias';
    }
    if (preg_match('/\b(OTROS|OTRAS)\b/', $texto)) {
        return 'Otros';
    }

    return 'Sin clasificar';
}

function saldos_semestre_i_movimiento($fecha, $monto, $saldo = null, $hora = null, $detalle = array())
{
    $fechaNormalizada = saldos_semestre_i_fecha($fecha);
    $montoNormalizado = saldos_semestre_i_monto($monto);
    if ($fechaNormalizada === null || abs($montoNormalizado) < 0.005) {
        return null;
    }

    $descripcion = isset($detalle['descripcion']) ? trim((string) $detalle['descripcion']) : '';
    $tipo = isset($detalle['tipo']) ? trim((string) $detalle['tipo']) : '';

    return array(
        'fecha' => $fechaNormalizada,
        'fecha_hora' => saldos_semestre_i_fecha_hora($hora === null ? $fecha : $fecha . ' ' . $hora),
        'monto' => round($montoNormalizado, 2),
        'ingreso' => $montoNormalizado > 0 ? round($montoNormalizado, 2) : 0.0,
        'egreso' => $montoNormalizado < 0 ? round(abs($montoNormalizado), 2) : 0.0,
        'saldo' => $saldo === null || trim((string) $saldo) === '' ? null : round(saldos_semestre_i_monto($saldo), 2),
        'referencia' => isset($detalle['referencia']) ? trim((string) $detalle['referencia']) : '',
        'descripcion' => $descripcion,
        'tipo' => $tipo,
        'categoria' => saldos_semestre_i_categoria($descripcion, $tipo),
    );
}

function saldos_semestre_i_tesseract_tsv($rutaImagen)
{
    if (!function_exists('proc_open')) {
        throw new RuntimeException('El servidor no permite ejecutar Tesseract. Habilita proc_open para usar el OCR local.');
    }

    $binario = getenv('SALDOS_TESSERACT_BIN');
    $binario = is_string($binario) && trim($binario) !== '' ? trim($binario) : 'tesseract';
    $idiomas = getenv('SALDOS_TESSERACT_LANG');
    $idiomas = is_string($idiomas) && trim($idiomas) !== '' ? trim($idiomas) : 'eng';
    if (!preg_match('/^[a-zA-Z0-9_+-]+$/', $idiomas)) {
        throw new RuntimeException('La configuración de idiomas de Tesseract no es válida.');
    }
    $tieneRuta = strpos($binario, '/') !== false || strpos($binario, '\\') !== false;
    $extensiones = array('');
    if (DIRECTORY_SEPARATOR === '\\' && pathinfo($binario, PATHINFO_EXTENSION) === '') {
        $extensiones = array_values(array_unique(array_merge(
            array(''),
            explode(';', (string) (getenv('PATHEXT') ?: '.COM;.EXE;.BAT;.CMD'))
        )));
    }
    $rutasBinario = $tieneRuta
        ? array($binario)
        : array();
    if (!$tieneRuta) {
        foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $directorioBinarios) {
            if ($directorioBinarios === '') {
                continue;
            }
            foreach ($extensiones as $extension) {
                $rutasBinario[] = rtrim($directorioBinarios, '/\\') . DIRECTORY_SEPARATOR . $binario . $extension;
            }
        }
    }
    $binarioEncontrado = null;
    foreach ($rutasBinario as $rutaBinario) {
        if (is_file($rutaBinario) && (DIRECTORY_SEPARATOR === '\\' || is_executable($rutaBinario))) {
            $binarioEncontrado = $rutaBinario;
            break;
        }
    }
    if ($binarioEncontrado === null) {
        throw new RuntimeException('No se encontró Tesseract. Instálalo en el servidor y configura SALDOS_TESSERACT_BIN con la ruta del ejecutable.');
    }

    $proceso = proc_open(
        array($binarioEncontrado, $rutaImagen, 'stdout', '-l', $idiomas, '--psm', '6', 'tsv'),
        array(
            0 => array('pipe', 'r'),
            1 => array('pipe', 'w'),
            2 => array('pipe', 'w'),
        ),
        $tuberias
    );
    if (!is_resource($proceso)) {
        throw new RuntimeException('No se pudo iniciar Tesseract. Instálalo en el servidor o configura SALDOS_TESSERACT_BIN.');
    }

    fclose($tuberias[0]);
    $salida = stream_get_contents($tuberias[1]);
    $error = stream_get_contents($tuberias[2]);
    fclose($tuberias[1]);
    fclose($tuberias[2]);
    $codigo = proc_close($proceso);
    if ($codigo !== 0 || !is_string($salida) || trim($salida) === '') {
        error_log('Error OCR 100% Banco: ' . trim((string) $error));
        if (stripos((string) $error, 'not found') !== false || stripos((string) $error, 'cannot find') !== false
            || stripos((string) $error, 'no se reconoce') !== false || stripos((string) $error, 'no se puede encontrar') !== false) {
            throw new RuntimeException('No se encontró Tesseract. Instálalo en el servidor y configura SALDOS_TESSERACT_BIN con la ruta del ejecutable.');
        }
        throw new RuntimeException('Tesseract no pudo leer la imagen. Verifica que sea una captura legible y que el idioma configurado esté instalado.');
    }

    return $salida;
}

function saldos_semestre_i_monto_ocr($valor)
{
    $valor = preg_replace('/[^0-9,.\-+]/u', '', (string) $valor);
    if ($valor === '' || $valor === '-' || $valor === '+') {
        return null;
    }

    $posicionPunto = strrpos($valor, '.');
    $posicionComa = strrpos($valor, ',');
    if ($posicionPunto !== false && $posicionComa !== false) {
        if ($posicionPunto > $posicionComa) {
            $valor = str_replace(',', '', $valor);
        } else {
            $valor = str_replace('.', '', $valor);
            $valor = str_replace(',', '.', $valor);
        }
    } elseif ($posicionComa !== false) {
        $decimales = strlen($valor) - $posicionComa - 1;
        $valor = $decimales === 2
            ? str_replace(',', '.', $valor)
            : str_replace(',', '', $valor);
    } elseif ($posicionPunto !== false && strlen($valor) - $posicionPunto - 1 === 3) {
        $valor = str_replace('.', '', $valor);
    }

    return is_numeric($valor) ? round((float) $valor, 2) : null;
}

function saldos_semestre_i_extraer_monto_ocr($texto)
{
    if (!preg_match_all('/[+-]?\d[\d.,]*/', (string) $texto, $coincidencias) || empty($coincidencias[0])) {
        return null;
    }

    return saldos_semestre_i_monto_ocr(end($coincidencias[0]));
}

function saldos_semestre_i_parsear_ocr_100($tsv)
{
    $anchoPagina = 0;
    $palabras = array();
    foreach (preg_split('/\r\n|\n|\r/', (string) $tsv) as $indice => $linea) {
        if ($indice === 0 || trim($linea) === '') {
            continue;
        }
        $columnas = explode("\t", $linea, 12);
        if (count($columnas) < 12) {
            continue;
        }
        if ((int) $columnas[0] === 1) {
            $anchoPagina = max($anchoPagina, (int) $columnas[8]);
            continue;
        }
        if ((int) $columnas[0] !== 5 || trim($columnas[11]) === '' || (float) $columnas[10] < 15) {
            continue;
        }
        $palabras[] = array(
            'x' => (int) $columnas[6] + (int) $columnas[8] / 2,
            'y' => (int) $columnas[7] + (int) $columnas[9] / 2,
            'texto' => trim($columnas[11]),
        );
    }
    if ($anchoPagina <= 0) {
        throw new RuntimeException('No se pudo determinar el tamaño de la imagen reconocida por Tesseract.');
    }

    $inicios = array();
    foreach ($palabras as $palabra) {
        if ($palabra['x'] / $anchoPagina > 0.15 ||
            !preg_match('/^\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4}$/', $palabra['texto'])) {
            continue;
        }
        $fecha = saldos_semestre_i_fecha(strtr($palabra['texto'], array('.' => '/', '-' => '/')));
        if ($fecha !== null) {
            $inicios[] = array('y' => $palabra['y'], 'fecha' => $fecha);
        }
    }
    usort($inicios, function ($inicioA, $inicioB) {
        return $inicioA['y'] <=> $inicioB['y'];
    });

    $movimientos = array();
    foreach ($inicios as $indice => $inicio) {
        $siguienteY = isset($inicios[$indice + 1]) ? $inicios[$indice + 1]['y'] : PHP_INT_MAX;
        $celdas = array(
            'referencia' => array(),
            'descripcion' => array(),
            'abono' => array(),
            'cargo' => array(),
            'saldo' => array(),
        );
        foreach ($palabras as $palabra) {
            if ($palabra['y'] < $inicio['y'] - 3 || $palabra['y'] >= $siguienteY - 3) {
                continue;
            }
            $proporcion = $palabra['x'] / $anchoPagina;
            if ($proporcion >= 0.25 && $proporcion < 0.36) {
                $celdas['referencia'][] = $palabra['texto'];
            } elseif ($proporcion >= 0.36 && $proporcion < 0.52) {
                $celdas['descripcion'][] = $palabra['texto'];
            } elseif ($proporcion >= 0.52 && $proporcion < 0.64) {
                $celdas['abono'][] = $palabra['texto'];
            } elseif ($proporcion >= 0.64 && $proporcion < 0.76) {
                $celdas['cargo'][] = $palabra['texto'];
            } elseif ($proporcion >= 0.76 && $proporcion < 0.90) {
                $celdas['saldo'][] = $palabra['texto'];
            }
        }

        $abono = saldos_semestre_i_extraer_monto_ocr(implode(' ', $celdas['abono']));
        $cargo = saldos_semestre_i_extraer_monto_ocr(implode(' ', $celdas['cargo']));
        $saldo = saldos_semestre_i_extraer_monto_ocr(implode(' ', $celdas['saldo']));
        $monto = null;
        $nota = '';
        if ($abono !== null && $cargo !== null) {
            if (abs($abono) >= 0.005 && abs($cargo) < 0.005) {
                $monto = abs($abono);
            } elseif (abs($cargo) >= 0.005 && abs($abono) < 0.005) {
                $monto = -abs($cargo);
            } elseif (abs($abono) >= 0.005 && abs($cargo) >= 0.005) {
                $nota = 'Se detectaron importes simultáneos en abono y cargo.';
            } else {
                continue;
            }
        } elseif ($abono !== null && abs($abono) >= 0.005) {
            $monto = abs($abono);
        } elseif ($cargo !== null && abs($cargo) >= 0.005) {
            $monto = -abs($cargo);
        }

        $movimientos[] = array(
            'fecha' => $inicio['fecha'],
            'referencia' => mb_substr(implode(' ', $celdas['referencia']), 0, 120, 'UTF-8'),
            'descripcion' => mb_substr(implode(' ', $celdas['descripcion']), 0, 240, 'UTF-8'),
            'monto' => $monto,
            'saldo' => $saldo,
            'nota' => $nota,
        );
    }
    if (count($movimientos) === 0) {
        throw new RuntimeException('No se detectaron filas de movimientos. Sube una captura donde se vean las fechas y la tabla completa.');
    }

    return $movimientos;
}

function saldos_semestre_i_normalizar_cuenta_archivo($cuenta)
{
    $cuenta = (string) $cuenta;
    if (!mb_check_encoding($cuenta, 'UTF-8')) {
        throw new RuntimeException('El nombre de la cuenta debe usar texto UTF-8 válido.');
    }
    $cuenta = trim(preg_replace('/\s+/u', ' ', $cuenta));
    if ($cuenta === '' || mb_strlen($cuenta, 'UTF-8') > 80
        || preg_match('/[\x00-\x1F\x7F]/u', $cuenta)
        || !preg_match('/[\p{L}\p{N}]/u', $cuenta)) {
        throw new RuntimeException('Escribe un nombre de cuenta válido, de hasta 80 caracteres.');
    }

    return mb_strtoupper($cuenta, 'UTF-8');
}

function saldos_semestre_i_normalizar_encabezado($texto)
{
    $texto = mb_strtoupper(trim((string) $texto), 'UTF-8');
    $texto = strtr($texto, array('Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N'));
    return trim(preg_replace('/[^A-Z0-9]+/', ' ', $texto));
}

function saldos_semestre_i_campo_encabezado_generico($texto)
{
    $texto = saldos_semestre_i_normalizar_encabezado($texto);
    if (preg_match('/\b(FECHA|DATE|DIA)\b/', $texto)) {
        return 'fecha';
    }
    if (preg_match('/\b(ABONO|CREDITO|HABER|DEPOSITO|INGRESO|CREDIT)\b/', $texto)) {
        return 'abono';
    }
    if (preg_match('/\b(CARGO|DEBITO|DEBE|RETIRO|EGRESO|DEBIT)\b/', $texto)) {
        return 'cargo';
    }
    if (preg_match('/\b(MONTO|IMPORTE|AMOUNT|VALOR|TRANSACCION)\b/', $texto)) {
        return 'monto';
    }
    if (preg_match('/\b(SALDO|BALANCE)\b/', $texto)) {
        return 'saldo';
    }
    if (preg_match('/\b(REFERENCIA|REFERENCE|REF|OPERACION|COMPROBANTE)\b/', $texto)) {
        return 'referencia';
    }
    if (preg_match('/\b(DESCRIPCION|CONCEPTO|DETALLE|MOVIMIENTO|DESCRIPTION)\b/', $texto)) {
        return 'descripcion';
    }
    if (preg_match('/\b(TIPO|CLASE)\b/', $texto)) {
        return 'tipo';
    }

    return null;
}

function saldos_semestre_i_importe_generico($valor)
{
    if ($valor === null || trim((string) $valor) === '') {
        return null;
    }
    if (is_numeric($valor)) {
        return round((float) $valor, 2);
    }

    return saldos_semestre_i_monto_ocr($valor);
}

function saldos_semestre_i_signar_importe_generico($monto, $texto)
{
    if ($monto === null) {
        return null;
    }
    if ($monto < 0) {
        return $monto;
    }
    $texto = saldos_semestre_i_normalizar_encabezado($texto);
    if (preg_match('/\b(PAGO RECIBIDO|TRANSFERENCIA RECIBIDA|CREDITO|CREDIT|ABONO|INGRESO|DEPOSITO|NC)\b/', $texto)) {
        return abs($monto);
    }
    if (preg_match('/\b(DEBITO|DEBIT|CARGO|EGRESO|RETIRO|ND|PAGO|COMPRA|COMISION)\b/', $texto)) {
        return -abs($monto);
    }

    return $monto;
}

function saldos_semestre_i_extraer_filas_excel_genericas($ruta)
{
    if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
        throw new RuntimeException('No está disponible el lector de archivos Excel.');
    }
    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $movimientos = array();

    foreach ($libro->getWorksheetIterator() as $hoja) {
        $ultimaFila = $hoja->getHighestDataRow();
        if ($ultimaFila > 50000) {
            throw new RuntimeException('El Excel excede el límite de 50.000 filas permitido.');
        }
        $ultimaColumna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($hoja->getHighestDataColumn());
        $ultimaColumna = min($ultimaColumna, 60);
        $encabezadoEncontrado = null;
        $filaEncabezado = min(20, $ultimaFila);

        for ($fila = 1; $fila <= $filaEncabezado; $fila++) {
            $campos = array();
            foreach (range(1, max(1, $ultimaColumna)) as $columna) {
                $letraColumna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columna);
                $campo = saldos_semestre_i_campo_encabezado_generico(
                    $hoja->getCell($letraColumna . $fila)->getValue()
                );
                if ($campo !== null && !isset($campos[$campo])) {
                    $campos[$campo] = $letraColumna;
                }
            }
            if (isset($campos['fecha']) && (isset($campos['monto']) || isset($campos['abono']) || isset($campos['cargo']))) {
                $encabezadoEncontrado = $campos;
                $filaEncabezado = $fila;
                break;
            }
        }
        if ($encabezadoEncontrado === null) {
            continue;
        }

        for ($fila = $filaEncabezado + 1; $fila <= $ultimaFila; $fila++) {
            $valorFecha = $hoja->getCell($encabezadoEncontrado['fecha'] . $fila)->getValue();
            $fecha = saldos_semestre_i_fecha($valorFecha);
            $valores = array();
            foreach ($encabezadoEncontrado as $campo => $columna) {
                $valor = $hoja->getCell($columna . $fila)->getValue();
                if (is_string($valor) && substr($valor, 0, 1) === '=') {
                    throw new RuntimeException('El Excel contiene fórmulas en las columnas importadas. Exporta una copia con valores fijos.');
                }
                $valores[$campo] = $valor;
            }
            if ($fecha === null) {
                foreach (array('abono', 'cargo', 'monto') as $campoImporte) {
                    if (!isset($valores[$campoImporte]) || trim((string) $valores[$campoImporte]) === '') {
                        continue;
                    }
                    $importeSinFecha = saldos_semestre_i_importe_generico($valores[$campoImporte]);
                    if ($importeSinFecha === null || abs($importeSinFecha) >= 0.005) {
                        throw new RuntimeException('Hay una fila con importe y fecha no reconocida en el Excel. No se cargó el archivo.');
                    }
                }
                continue;
            }

            $abono = isset($encabezadoEncontrado['abono'])
                ? saldos_semestre_i_importe_generico($valores['abono'])
                : null;
            $cargo = isset($encabezadoEncontrado['cargo'])
                ? saldos_semestre_i_importe_generico($valores['cargo'])
                : null;
            $monto = null;
            $nota = '';
            if (isset($encabezadoEncontrado['abono']) || isset($encabezadoEncontrado['cargo'])) {
                if ($abono !== null && $cargo !== null && abs($abono) >= 0.005 && abs($cargo) >= 0.005) {
                    $nota = 'Revisa: hay valores en Abono y Cargo.';
                } elseif ($abono !== null && abs($abono) >= 0.005) {
                    $monto = abs($abono);
                } elseif ($cargo !== null && abs($cargo) >= 0.005) {
                    $monto = -abs($cargo);
                }
            } elseif (isset($encabezadoEncontrado['monto'])) {
                $valorMonto = $valores['monto'];
                $monto = saldos_semestre_i_importe_generico($valorMonto);
                $tipoDescripcion = (isset($valores['tipo']) ? $valores['tipo'] . ' ' : '')
                    . (isset($valores['descripcion']) ? $valores['descripcion'] : '');
                $monto = saldos_semestre_i_signar_importe_generico($monto, $tipoDescripcion);
                if ($monto !== null && $monto > 0 && !preg_match(
                    '/\b(DEBITO|DEBIT|CARGO|EGRESO|RETIRO|ND|COMPRA|COMISION|CREDITO|CREDIT|ABONO|INGRESO|DEPOSITO|NC|PAGO RECIBIDO|TRANSFERENCIA RECIBIDA)\b/',
                    saldos_semestre_i_normalizar_encabezado($tipoDescripcion)
                )) {
                    $nota = 'Verifica el signo del importe.';
                }
            }

            $hayImporte = false;
            $importeNoReconocido = false;
            foreach (array('abono', 'cargo', 'monto') as $campoImporte) {
                if (!isset($valores[$campoImporte]) || trim((string) $valores[$campoImporte]) === '') {
                    continue;
                }
                $importeDetectado = saldos_semestre_i_importe_generico($valores[$campoImporte]);
                if ($importeDetectado === null) {
                    $hayImporte = true;
                    $importeNoReconocido = true;
                } elseif (abs($importeDetectado) >= 0.005) {
                    $hayImporte = true;
                }
            }
            if (!$hayImporte) {
                continue;
            }
            if ($importeNoReconocido && $nota === '') {
                $nota = 'No se pudo interpretar el importe.';
            }

            $saldo = isset($valores['saldo']) ? saldos_semestre_i_importe_generico($valores['saldo']) : null;
            $referencia = isset($valores['referencia']) ? trim((string) $valores['referencia']) : '';
            $descripcion = isset($valores['descripcion']) ? trim((string) $valores['descripcion']) : '';
            $movimiento = array(
                'fecha' => $fecha,
                'referencia' => mb_substr($referencia, 0, 120, 'UTF-8'),
                'descripcion' => mb_substr($descripcion, 0, 240, 'UTF-8'),
                'monto' => $monto,
                'saldo' => $saldo,
                'nota' => $nota,
            );
            $movimientos[] = $movimiento;
            if (count($movimientos) > 2000) {
                throw new RuntimeException('El Excel generó más de 2.000 filas. Cárgalo en partes más pequeñas.');
            }
        }
    }

    if (count($movimientos) === 0) {
        throw new RuntimeException('No se reconocieron movimientos. El Excel debe incluir encabezados de fecha y monto, abono o cargo.');
    }

    return $movimientos;
}

function saldos_semestre_i_extraer_filas_pdf_100_banco($ruta)
{
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de documentos PDF.');
    }
    $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    $texto = trim(str_replace("\0", '', $documento->getText()));
    if ($texto === '') {
        throw new RuntimeException('El PDF no contiene texto seleccionable.');
    }

    $lineas = preg_split('/\R/u', $texto);
    $fechaInicio = null;
    $fechaFin = null;
    $saldoInicial = null;
    $saldoCierre = null;
    foreach ($lineas as $linea) {
        if ($fechaInicio === null && preg_match(
            '/\bPERIODO\s+(\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4})\s+AL\s+(\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4})\b/iu',
            $linea,
            $periodo
        )) {
            $fechaInicio = saldos_semestre_i_fecha(strtr($periodo[1], array('.' => '/', '-' => '/')));
            $fechaFin = saldos_semestre_i_fecha(strtr($periodo[2], array('.' => '/', '-' => '/')));
        }
        preg_match_all('/[+-]?(?:\d{1,3}(?:[.,]\d{3})+|\d+)[.,]\d{2}/u', $linea, $importesLinea);
        if (empty($importesLinea[0])) {
            continue;
        }
        if ($saldoInicial === null && preg_match('/\bSaldo\s+Inicial\b/iu', $linea)) {
            $saldoInicial = saldos_semestre_i_importe_generico(end($importesLinea[0]));
        }
        if ($fechaFin !== null && preg_match(
            '/\bSaldo\s+al\s+(\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4})\b/iu',
            $linea,
            $fechaSaldo
        )) {
            $fechaSaldoNormalizada = saldos_semestre_i_fecha(strtr($fechaSaldo[1], array('.' => '/', '-' => '/')));
            if ($fechaSaldoNormalizada === $fechaFin) {
                $saldoCierre = saldos_semestre_i_importe_generico(end($importesLinea[0]));
            } elseif ($fechaInicio !== null && $fechaSaldoNormalizada === $fechaInicio && $saldoInicial === null) {
                $saldoInicial = saldos_semestre_i_importe_generico(end($importesLinea[0]));
            }
        }
    }
    if ($fechaInicio === null || $fechaFin === null || $saldoInicial === null || $saldoCierre === null) {
        throw new RuntimeException('El PDF no contiene el período y los saldos inicial y final necesarios para una importación completa de 100% Banco.');
    }

    $anioInicio = (int) substr($fechaInicio, 0, 4);
    $anioFin = (int) substr($fechaFin, 0, 4);
    $mesInicio = (int) substr($fechaInicio, 5, 2);
    $movimientos = array();
    $saldoAnterior = $saldoInicial;
    foreach ($lineas as $numeroLinea => $linea) {
        $linea = trim($linea);
        if (!preg_match('/^(\d{2,3})\/(\d{2})\s+(\d{1,2})\/(\d{2})\s+(.+)$/u', $linea, $fila)) {
            continue;
        }
        $mesMovimiento = (int) $fila[4];
        $anioMovimiento = $anioInicio === $anioFin
            ? $anioInicio
            : ($mesMovimiento >= $mesInicio ? $anioInicio : $anioFin);
        $fecha = saldos_semestre_i_fecha($fila[3] . '/' . $fila[4] . '/' . $anioMovimiento);
        if ($fecha === null || $fecha < $fechaInicio || $fecha > $fechaFin) {
            throw new RuntimeException('El PDF tiene una fecha de movimiento inválida en la línea ' . ($numeroLinea + 1) . '.');
        }

        preg_match_all('/[+-]?(?:\d{1,3}(?:[.,]\d{3})+|\d+)[.,]\d{2}/u', $fila[5], $importes);
        if (count($importes[0]) < 2) {
            throw new RuntimeException('No se pudo leer el movimiento y su saldo en la línea ' . ($numeroLinea + 1) . ' del PDF.');
        }
        $tokens = $importes[0];
        $saldo = saldos_semestre_i_importe_generico(end($tokens));
        if ($saldo === null) {
            throw new RuntimeException('No se pudo interpretar el saldo de la línea ' . ($numeroLinea + 1) . ' del PDF.');
        }
        $monto = round($saldo - $saldoAnterior, 2);
        if (abs($monto) < 0.005) {
            $saldoAnterior = $saldo;
            continue;
        }
        $coincideImporte = false;
        foreach (array_slice($tokens, 0, -1) as $tokenImporte) {
            $importe = saldos_semestre_i_importe_generico($tokenImporte);
            if ($importe !== null && abs(abs($importe) - abs($monto)) <= 0.02) {
                $coincideImporte = true;
                break;
            }
        }
        if (!$coincideImporte) {
            throw new RuntimeException('El movimiento de la línea ' . ($numeroLinea + 1) . ' del PDF no concilia con el saldo anterior. No se cargó el archivo.');
        }

        $descripcion = trim(preg_replace('/\s+/u', ' ', preg_replace('/[+-]?(?:\d{1,3}(?:[.,]\d{3})+|\d+)[.,]\d{2}/u', '', $fila[5])));
        $referencia = '';
        if (preg_match('/\b\d{6,}\b/u', $descripcion, $referenciaEncontrada)) {
            $referencia = $referenciaEncontrada[0];
            $descripcion = trim(str_replace($referencia, '', $descripcion));
        }
        $movimientos[] = array(
            'fecha' => $fecha,
            'referencia' => mb_substr($referencia, 0, 120, 'UTF-8'),
            'descripcion' => mb_substr($descripcion, 0, 240, 'UTF-8'),
            'monto' => $monto,
            'saldo' => $saldo,
            'nota' => '',
        );
        $saldoAnterior = $saldo;
        if (count($movimientos) > 2000) {
            throw new RuntimeException('El PDF generó más de 2.000 filas. Cárgalo en partes más pequeñas.');
        }
    }

    if (count($movimientos) === 0) {
        throw new RuntimeException('No se reconocieron movimientos en el PDF de 100% Banco.');
    }
    if (abs(round($saldoAnterior, 2) - round($saldoCierre, 2)) > 0.02) {
        throw new RuntimeException('Los movimientos del PDF no llegan al saldo de cierre. No se cargó el archivo.');
    }

    return $movimientos;
}

function saldos_semestre_i_extraer_filas_pdf_genericas($ruta, $cuenta = '')
{
    if (in_array($cuenta, array('100% TAR', '100% TRANSFERENCIA'), true)) {
        return saldos_semestre_i_extraer_filas_pdf_100_banco($ruta);
    }
    if ($cuenta === 'ELI VENEZUELA') {
        $saldoInicial = null;
        $fechaSaldoInicial = null;
        $movimientosEstado = saldos_semestre_i_cargar_pdf_eli(
            dirname($ruta),
            basename($ruta),
            $saldoInicial,
            $fechaSaldoInicial
        );
        $movimientos = array();
        foreach ($movimientosEstado as $movimientoEstado) {
            $movimientos[] = array(
                'fecha' => $movimientoEstado['fecha'],
                'referencia' => $movimientoEstado['referencia'],
                'descripcion' => $movimientoEstado['descripcion'],
                'monto' => $movimientoEstado['monto'],
                'saldo' => $movimientoEstado['saldo'],
                'nota' => '',
            );
        }
        return $movimientos;
    }
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de documentos PDF.');
    }
    $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    $texto = trim(str_replace("\0", '', $documento->getText()));
    if ($texto === '') {
        throw new RuntimeException('El PDF no contiene texto seleccionable. Para un documento escaneado, solicita el Excel o una captura legible.');
    }

    $filasTexto = array();
    $pendiente = '';
    foreach (preg_split('/\R/u', $texto) as $linea) {
        $linea = trim($linea);
        if ($linea === '') {
            continue;
        }
        if (preg_match('/\b(\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4}|\d{4}-\d{2}-\d{2})\b/u', $linea)) {
            if ($pendiente !== '') {
                $filasTexto[] = $pendiente;
            }
            $pendiente = $linea;
        } elseif ($pendiente !== '') {
            $pendiente .= ' ' . $linea;
        }
    }
    if ($pendiente !== '') {
        $filasTexto[] = $pendiente;
    }

    $movimientos = array();
    foreach ($filasTexto as $filaTexto) {
        if (!preg_match('/\b(\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4}|\d{4}-\d{2}-\d{2})\b/u', $filaTexto, $fechaEncontrada)) {
            continue;
        }
        $fechaTexto = strtr($fechaEncontrada[1], array('.' => '/', '-' => '/'));
        if (preg_match('/^\d{4}\//', $fechaTexto)) {
            $fechaTexto = strtr($fechaEncontrada[1], array('/' => '-'));
        }
        $fecha = saldos_semestre_i_fecha($fechaTexto);
        if ($fecha === null) {
            continue;
        }
        preg_match_all('/[+-]?(?:\d{1,3}(?:[.,]\d{3})+|\d+)[.,]\d{2}/u', $filaTexto, $importes);
        if (empty($importes[0])) {
            continue;
        }
        $tokens = $importes[0];
        $textoMovimiento = preg_replace('/\b' . preg_quote($fechaEncontrada[1], '/') . '\b/u', '', $filaTexto, 1);
        foreach ($tokens as $tokenImporte) {
            $textoMovimiento = preg_replace('/' . preg_quote($tokenImporte, '/') . '/u', '', $textoMovimiento, 1);
        }
        $saldo = count($tokens) > 1
            ? saldos_semestre_i_importe_generico($tokens[count($tokens) - 1])
            : null;
        $textoSigno = saldos_semestre_i_normalizar_encabezado($filaTexto);
        $tokensMovimiento = count($tokens) > 1 ? array_slice($tokens, 0, -1) : $tokens;
        $importesMovimiento = array();
        foreach ($tokensMovimiento as $indiceImporte => $tokenImporte) {
            $importe = saldos_semestre_i_importe_generico($tokenImporte);
            if ($importe !== null && abs($importe) >= 0.005) {
                $importesMovimiento[] = array('indice' => $indiceImporte, 'monto' => $importe, 'token' => $tokenImporte);
            }
        }
        $nota = '';
        $monto = null;
        if (count($importesMovimiento) === 1) {
            $importeMovimiento = $importesMovimiento[0];
            $tieneSigno = strpos($importeMovimiento['token'], '-') !== false || strpos($importeMovimiento['token'], '+') !== false
                || preg_match('/\b(DEBITO|DEBIT|CARGO|EGRESO|RETIRO|ND|PAGO|COMPRA|COMISION|CREDITO|CREDIT|ABONO|INGRESO|DEPOSITO|NC|PAGO RECIBIDO|TRANSFERENCIA RECIBIDA)\b/', $textoSigno);
            if (count($tokensMovimiento) > 1 && !$tieneSigno) {
                $monto = $importeMovimiento['indice'] === 0
                    ? -abs($importeMovimiento['monto'])
                    : abs($importeMovimiento['monto']);
            } elseif ($tieneSigno) {
                $monto = saldos_semestre_i_signar_importe_generico($importeMovimiento['monto'], $textoSigno);
            } else {
                $nota = 'Verifica el signo del importe.';
            }
        } elseif (count($importesMovimiento) > 1) {
            $nota = 'Verifica cuál importe corresponde al movimiento (hay varias columnas con monto).';
        } else {
            continue;
        }
        $movimientos[] = array(
            'fecha' => $fecha,
            'referencia' => '',
            'descripcion' => mb_substr(trim(preg_replace('/\s+/u', ' ', $textoMovimiento)), 0, 240, 'UTF-8'),
            'monto' => $monto,
            'saldo' => $saldo,
            'nota' => $nota,
        );
        if (count($movimientos) > 2000) {
            throw new RuntimeException('El PDF generó más de 2.000 filas. Cárgalo en partes más pequeñas.');
        }
    }
    if (count($movimientos) === 0) {
        throw new RuntimeException('No se reconocieron movimientos en el PDF. Verifica que tenga texto seleccionable y filas con fecha e importes.');
    }

    return $movimientos;
}

function saldos_semestre_i_extraer_filas_archivo_generico($ruta, $extension, $cuenta = '')
{
    if ($extension === 'pdf') {
        return saldos_semestre_i_extraer_filas_pdf_genericas($ruta, $cuenta);
    }
    if ($extension === 'xls' || $extension === 'xlsx') {
        return saldos_semestre_i_extraer_filas_excel_genericas($ruta);
    }
    throw new RuntimeException('El formato del archivo no es compatible.');
}

function saldos_semestre_i_cargar_excel_movimientos($directorio, $archivo, $hojaNombre, $configuracion)
{
    $ruta = $directorio . DIRECTORY_SEPARATOR . $archivo;
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta ' . $archivo . '.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $hojaNombre === null ? $libro->getSheet(0) : $libro->getSheetByName($hojaNombre);
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la hoja requerida en ' . $archivo . '.');
    }
    foreach ($configuracion['encabezados'] as $columna => $esperado) {
        $actual = mb_strtoupper(trim((string) $hoja->getCell($columna . '1')->getValue()), 'UTF-8');
        if ($actual !== mb_strtoupper($esperado, 'UTF-8')) {
            throw new RuntimeException('La estructura de ' . $archivo . ' no coincide con la esperada.');
        }
    }

    $ultimaFila = $hoja->getHighestDataRow();
    if ($ultimaFila > 50000) {
        throw new RuntimeException('El estado excede el límite de 50.000 filas permitido.');
    }

    $movimientos = array();
    for ($fila = 2; $fila <= $ultimaFila; $fila++) {
        $fecha = $hoja->getCell($configuracion['fecha'] . $fila)->getValue();
        $monto = $hoja->getCell($configuracion['monto'] . $fila)->getValue();
        $saldo = isset($configuracion['saldo']) ? $hoja->getCell($configuracion['saldo'] . $fila)->getValue() : null;
        if (is_string($fecha) && substr($fecha, 0, 1) === '='
            || is_string($monto) && substr($monto, 0, 1) === '='
            || is_string($saldo) && substr($saldo, 0, 1) === '=') {
            throw new RuntimeException('El estado contiene fórmulas en columnas de fecha o importes; se requiere una exportación con valores fijos.');
        }
        $hora = isset($configuracion['hora']) ? $hoja->getCell($configuracion['hora'] . $fila)->getValue() : null;
        $detalle = array();
        foreach (array('referencia', 'descripcion', 'tipo') as $campo) {
            if (isset($configuracion[$campo])) {
                $detalle[$campo] = $hoja->getCell($configuracion[$campo] . $fila)->getValue();
            }
        }
        $movimiento = saldos_semestre_i_movimiento($fecha, $monto, $saldo, $hora, $detalle);
        if ($movimiento !== null) {
            $movimientos[] = $movimiento;
        }
    }

    return $movimientos;
}

function saldos_semestre_i_cargar_pdf_eli($directorio, $archivo, &$saldoInicial = null, &$fechaSaldoInicial = null)
{
    $ruta = $directorio . DIRECTORY_SEPARATOR . $archivo;
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta ' . $archivo . '.');
    }
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        throw new RuntimeException('No está disponible el lector de estados de cuenta PDF.');
    }

    $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    $texto = str_replace("\0", '', $documento->getText());
    if (stripos($texto, 'Estado de cuenta moneda nacional') === false
        || stripos($texto, 'Referencia') === false
        || stripos($texto, 'Saldo inicial') === false) {
        throw new RuntimeException('El PDF no tiene la estructura reconocida del estado de cuenta ELI Venezuela.');
    }

    $movimientos = array();
    $saldoInicial = null;
    $fechaSaldoInicial = null;
    $saldoAnterior = null;
    $textoPendiente = '';
    foreach (preg_split('/\R/u', $texto) as $linea) {
        $linea = trim($linea);
        if ($linea === '') {
            continue;
        }
        if (stripos($linea, 'Referencia') !== false && stripos($linea, 'Fecha') !== false) {
            $textoPendiente = '';
            continue;
        }

        if (!preg_match('/^(.*?)\s*(\d{2}\/\d{2}\/\d{4})\s+(SI|NC|ND)\s+(-?\d[\d.]*,\d{2})\s+(-?\d[\d.]*,\d{2})\s+(-?\d[\d.]*,\d{2})$/u', $linea, $coincidencias)) {
            $textoPendiente = trim($textoPendiente . ' ' . $linea);
            continue;
        }

        $prefijo = trim($textoPendiente . ' ' . $coincidencias[1]);
        $textoPendiente = '';
        $fecha = saldos_semestre_i_fecha($coincidencias[2]);
        $tipo = $coincidencias[3];
        $debito = abs(saldos_semestre_i_monto($coincidencias[4]));
        $credito = abs(saldos_semestre_i_monto($coincidencias[5]));
        $saldo = saldos_semestre_i_monto($coincidencias[6]);
        if ($fecha === null) {
            throw new RuntimeException('El PDF contiene una fecha de movimiento inválida.');
        }

        if ($tipo === 'SI' || stripos($prefijo, 'SALDO INICIAL') !== false) {
            $saldoInicial = round($saldo, 2);
            $fechaSaldoInicial = $fecha;
            $saldoAnterior = $saldoInicial;
            continue;
        }

        $monto = $tipo === 'NC' ? $credito : -$debito;
        if (abs($monto) < 0.005) {
            throw new RuntimeException('El PDF contiene un movimiento sin débito ni crédito reconocible.');
        }
        if ($saldoAnterior !== null && abs(round($saldoAnterior + $monto, 2) - $saldo) > 0.02) {
            throw new RuntimeException('Los saldos del PDF no concilian con sus movimientos; no se cargó el archivo.');
        }

        $referencia = '';
        $descripcion = $prefijo;
        if (preg_match('/^(\S+)\s+(.+)$/u', $prefijo, $detalle)) {
            $referencia = $detalle[1];
            $descripcion = trim($detalle[2]);
        }
        $movimiento = saldos_semestre_i_movimiento($fecha, $monto, $saldo, null, array(
            'referencia' => $referencia,
            'descripcion' => $descripcion,
            'tipo' => $tipo === 'NC' ? 'Crédito' : 'Débito',
        ));
        if ($movimiento !== null) {
            $movimientos[] = $movimiento;
            $saldoAnterior = $saldo;
        }
    }

    if ($saldoInicial === null || $fechaSaldoInicial === null || count($movimientos) === 0) {
        throw new RuntimeException('No se reconocieron el saldo inicial y los movimientos del estado ELI Venezuela.');
    }

    return $movimientos;
}

function saldos_semestre_i_configuracion_cuenta($cuenta)
{
    $configuraciones = array(
        'BANCAMIGA' => array('formato' => 'html', 'tipo_html' => 'bancamiga'),
        'BANESCO' => array('formato' => 'html', 'tipo_html' => 'banesco'),
        'BANPLUS' => array('formato' => 'html', 'tipo_html' => 'banplus'),
        'ELI VENEZUELA' => array('formato' => 'pdf'),
        'PLAZA' => array('formato' => 'excel', 'hoja' => 'Movimientos', 'columnas' => array(
            'encabezados' => array('A' => 'FECHA', 'F' => 'MONTO', 'G' => 'SALDO'),
            'fecha' => 'A', 'hora' => 'B', 'referencia' => 'C', 'descripcion' => 'D', 'tipo' => 'E', 'monto' => 'F', 'saldo' => 'G',
        )),
        'PLAZA DOUGLAS' => array('formato' => 'excel', 'hoja' => 'data', 'columnas' => array(
            'encabezados' => array('A' => 'FECHA', 'E' => 'MONTO', 'F' => 'SALDO'),
            'fecha' => 'A', 'referencia' => 'B', 'descripcion' => 'C', 'tipo' => 'D', 'monto' => 'E', 'saldo' => 'F',
        )),
        'PLAZA ANDREA' => array('formato' => 'excel', 'hoja' => 'data', 'columnas' => array(
            'encabezados' => array('A' => 'FECHA', 'E' => 'MONTO', 'F' => 'SALDO'),
            'fecha' => 'A', 'referencia' => 'B', 'descripcion' => 'C', 'tipo' => 'D', 'monto' => 'E', 'saldo' => 'F',
        )),
        'VENEZUELA ACM' => array('formato' => 'excel', 'hoja' => 'data', 'columnas' => array(
            'encabezados' => array('A' => 'FECHA', 'D' => 'SALDO', 'E' => 'MONTO'),
            'fecha' => 'A', 'referencia' => 'B', 'descripcion' => 'C', 'tipo' => 'F', 'monto' => 'E', 'saldo' => 'D',
        )),
    );
    if (!isset($configuraciones[$cuenta])) {
        throw new InvalidArgumentException('La cuenta no admite cargas de estados de cuenta.');
    }

    return $configuraciones[$cuenta];
}

function saldos_semestre_i_cargar_archivo_cuenta($directorio, $cuenta, $archivo, &$saldoInicial = null, &$fechaSaldoInicial = null)
{
    $configuracion = saldos_semestre_i_configuracion_cuenta($cuenta);
    if ($configuracion['formato'] === 'html') {
        return saldos_semestre_i_cargar_html_movimientos($directorio, $archivo, $configuracion['tipo_html']);
    }
    if ($configuracion['formato'] === 'pdf') {
        return saldos_semestre_i_cargar_pdf_eli($directorio, $archivo, $saldoInicial, $fechaSaldoInicial);
    }

    return saldos_semestre_i_cargar_excel_movimientos($directorio, $archivo, $configuracion['hoja'], $configuracion['columnas']);
}

function saldos_semestre_i_normalizar_rangos($rangos)
{
    $rangosValidos = array();
    foreach ($rangos as $rango) {
        if (!is_array($rango) || !isset($rango['desde'], $rango['hasta'])
            || !is_string($rango['desde']) || !is_string($rango['hasta'])
            || $rango['desde'] > $rango['hasta']) {
            throw new RuntimeException('El registro de cobertura de un estado contiene fechas inválidas.');
        }
        $rangosValidos[] = array('desde' => $rango['desde'], 'hasta' => $rango['hasta']);
    }
    usort($rangosValidos, function ($rangoA, $rangoB) {
        return strcmp($rangoA['desde'], $rangoB['desde']);
    });

    $rangosFusionados = array();
    foreach ($rangosValidos as $rango) {
        $ultimoIndice = count($rangosFusionados) - 1;
        if ($ultimoIndice >= 0 &&
            $rango['desde'] <= date('Y-m-d', strtotime($rangosFusionados[$ultimoIndice]['hasta'] . ' +1 day'))) {
            $rangosFusionados[$ultimoIndice]['hasta'] = max($rangosFusionados[$ultimoIndice]['hasta'], $rango['hasta']);
        } else {
            $rangosFusionados[] = $rango;
        }
    }
    return $rangosFusionados;
}

function saldos_semestre_i_rango_cubre($rangos, $desde, $hasta)
{
    foreach ($rangos as $rango) {
        if ($rango['desde'] <= $desde && $rango['hasta'] >= $hasta) {
            return true;
        }
    }
    return false;
}

function saldos_semestre_i_combinar_fuentes($fuenteAnterior, $fuenteNueva)
{
    $rangosAnteriores = isset($fuenteAnterior['rangos_cobertura'])
        ? $fuenteAnterior['rangos_cobertura']
        : array(array('desde' => $fuenteAnterior['desde'], 'hasta' => $fuenteAnterior['hasta']));
    $rangosNuevos = isset($fuenteNueva['rangos_cobertura'])
        ? $fuenteNueva['rangos_cobertura']
        : array(array('desde' => $fuenteNueva['desde'], 'hasta' => $fuenteNueva['hasta']));

    $movimientosAnteriores = isset($fuenteAnterior['movimientos']) ? $fuenteAnterior['movimientos'] : array();
    $movimientosNuevos = isset($fuenteNueva['movimientos']) ? $fuenteNueva['movimientos'] : array();
    $anterioresPorFecha = array();
    $nuevosPorFecha = array();
    foreach ($movimientosAnteriores as $movimiento) {
        $anterioresPorFecha[$movimiento['fecha']][] = $movimiento;
    }
    foreach ($movimientosNuevos as $movimiento) {
        $nuevosPorFecha[$movimiento['fecha']][] = $movimiento;
    }

    $movimientosPorFecha = array();
    foreach ($anterioresPorFecha as $fecha => $movimientosDiaAnteriores) {
        $reemplazadoPorRango = false;
        foreach ($rangosNuevos as $rangoNuevo) {
            if ($fecha >= $rangoNuevo['desde'] && $fecha <= $rangoNuevo['hasta']) {
                $reemplazadoPorRango = true;
                break;
            }
        }

        if (!$reemplazadoPorRango) {
            $movimientosPorFecha[$fecha] = $movimientosDiaAnteriores;
            continue;
        }
        if (!isset($nuevosPorFecha[$fecha])) {
            continue;
        }

        $movimientosDiaNuevos = $nuevosPorFecha[$fecha];
        $clavesAnteriores = array();
        foreach ($movimientosDiaAnteriores as $movimiento) {
            $clave = saldos_semestre_i_clave_movimiento($movimiento);
            $clavesAnteriores[$clave] = isset($clavesAnteriores[$clave]) ? $clavesAnteriores[$clave] + 1 : 1;
        }
        $clavesNuevas = array();
        foreach ($movimientosDiaNuevos as $movimiento) {
            $clave = saldos_semestre_i_clave_movimiento($movimiento);
            $clavesNuevas[$clave] = isset($clavesNuevas[$clave]) ? $clavesNuevas[$clave] + 1 : 1;
        }
        ksort($clavesAnteriores);
        ksort($clavesNuevas);

        if ($clavesAnteriores === $clavesNuevas) {
            $movimientosPorFecha[$fecha] = $movimientosDiaNuevos;
            continue;
        }

        $primerMovimientoNuevo = saldos_semestre_i_movimiento_extremo(
            $movimientosDiaNuevos,
            $fecha,
            $fecha,
            'primero'
        );
        $saldoAperturaNuevo = $primerMovimientoNuevo === null || $primerMovimientoNuevo['saldo'] === null
            ? null
            : round((float) $primerMovimientoNuevo['saldo'] - (float) $primerMovimientoNuevo['monto'], 2);
        $continuaSaldoAnterior = false;
        if ($saldoAperturaNuevo !== null) {
            foreach ($movimientosDiaAnteriores as $movimientoAnterior) {
                if ($movimientoAnterior['saldo'] !== null &&
                    abs(round((float) $movimientoAnterior['saldo'], 2) - $saldoAperturaNuevo) <= 0.02) {
                    $continuaSaldoAnterior = true;
                    break;
                }
            }
        }

        if (!$continuaSaldoAnterior) {
            $movimientosPorFecha[$fecha] = $movimientosDiaNuevos;
            continue;
        }

        $movimientosDiaCombinados = array();
        $clavesIncluidas = array();
        foreach (array_merge($movimientosDiaNuevos, $movimientosDiaAnteriores) as $movimiento) {
            $clave = saldos_semestre_i_clave_movimiento($movimiento);
            if (isset($clavesIncluidas[$clave])) {
                continue;
            }
            $clavesIncluidas[$clave] = true;
            $movimientosDiaCombinados[] = $movimiento;
        }
        $movimientosPorFecha[$fecha] = $movimientosDiaCombinados;
    }

    foreach ($nuevosPorFecha as $fecha => $movimientosDiaNuevos) {
        if (!isset($anterioresPorFecha[$fecha])) {
            $movimientosPorFecha[$fecha] = $movimientosDiaNuevos;
        }
    }

    ksort($movimientosPorFecha);
    $movimientos = array();
    foreach ($movimientosPorFecha as $movimientosDia) {
        foreach ($movimientosDia as $movimiento) {
            $movimientos[] = $movimiento;
        }
    }
    usort($movimientos, function ($movimientoA, $movimientoB) {
        return strcmp($movimientoA['fecha_hora'], $movimientoB['fecha_hora']);
    });

    $rangos = saldos_semestre_i_normalizar_rangos(array_merge($rangosAnteriores, $rangosNuevos));
    $nombresFuentes = array();
    foreach (array($fuenteAnterior, $fuenteNueva) as $fuente) {
        if (!empty($fuente['nombre_original'])) {
            $nombresFuentes[$fuente['nombre_original']] = $fuente['nombre_original'];
        }
    }

    $resultado = array(
        'movimientos' => $movimientos,
        'desde' => $rangos[0]['desde'],
        'hasta' => $rangos[count($rangos) - 1]['hasta'],
        'rangos_cobertura' => $rangos,
    );
    if (!empty($nombresFuentes)) {
        $resultado['nombre_original'] = implode(', ', array_values($nombresFuentes));
    }

    $fuentesSaldoInicial = array();
    foreach (array($fuenteAnterior, $fuenteNueva) as $fuente) {
        if (isset($fuente['saldo_inicial_estado'], $fuente['fecha_saldo_inicial_estado'])
            && $fuente['saldo_inicial_estado'] !== null && $fuente['fecha_saldo_inicial_estado'] !== null) {
            $fuentesSaldoInicial[] = $fuente;
        }
    }
    if (!empty($fuentesSaldoInicial)) {
        usort($fuentesSaldoInicial, function ($fuenteA, $fuenteB) {
            return strcmp($fuenteA['fecha_saldo_inicial_estado'], $fuenteB['fecha_saldo_inicial_estado']);
        });
        $resultado['saldo_inicial_estado'] = $fuentesSaldoInicial[0]['saldo_inicial_estado'];
        $resultado['fecha_saldo_inicial_estado'] = $fuentesSaldoInicial[0]['fecha_saldo_inicial_estado'];
    } else {
        $resultado['saldo_inicial_estado'] = null;
        $resultado['fecha_saldo_inicial_estado'] = null;
    }
    return $resultado;
}

function saldos_semestre_i_clave_movimiento($movimiento)
{
    $saldo = isset($movimiento['saldo']) ? $movimiento['saldo'] : null;
    return hash('sha256', json_encode(array(
        (string) ($movimiento['fecha'] ?? ''),
        (string) ($movimiento['fecha_hora'] ?? ''),
        (string) ($movimiento['referencia'] ?? ''),
        (string) ($movimiento['descripcion'] ?? ''),
        round((float) ($movimiento['monto'] ?? 0), 2),
        $saldo === null ? null : round((float) $saldo, 2)
    ), JSON_UNESCAPED_UNICODE));
}

function saldos_semestre_i_cargar_fuentes_subidas($directorio)
{
    $rutaManifest = $directorio . DIRECTORY_SEPARATOR . 'estados_cargados.json';
    if (!is_file($rutaManifest)) {
        return array();
    }
    if (!is_readable($rutaManifest)) {
        throw new RuntimeException('No se puede leer el registro privado de estados cargados.');
    }
    $contenido = file_get_contents($rutaManifest);
    $manifest = $contenido === false ? null : json_decode($contenido, true);
    if (!is_array($manifest)) {
        throw new RuntimeException('El registro de estados cargados tiene un formato inválido.');
    }

    $fuentes = array();
    foreach ($manifest as $cuenta => $registro) {
        $cuenta = mb_strtoupper(trim((string) $cuenta), 'UTF-8');
        if (!is_array($registro)) {
            throw new RuntimeException('El registro de un estado cargado tiene un formato inválido.');
        }
        $estados = isset($registro['estados']) && is_array($registro['estados'])
            ? $registro['estados']
            : (isset($registro['archivo']) ? array($registro) : array());
        if (empty($estados)) {
            throw new RuntimeException('El registro no contiene estados cargados para ' . $cuenta . '.');
        }
        $fuenteCombinada = null;
        foreach ($estados as $estado) {
            if (!is_array($estado) || !isset($estado['archivo']) || !is_string($estado['archivo'])
                || !preg_match('/^[a-f0-9]{32}\.(xls|xlsx|pdf)$/i', $estado['archivo'])) {
                throw new RuntimeException('El registro de un estado cargado contiene una ruta inválida.');
            }
            $rutaArchivo = $directorio . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $estado['archivo'];
            if (!is_file($rutaArchivo) || !is_readable($rutaArchivo)) {
                throw new RuntimeException('Falta un archivo de estado cargado para ' . $cuenta . '.');
            }
            $saldoInicialEstado = null;
            $fechaSaldoInicialEstado = null;
            $movimientosEstado = saldos_semestre_i_cargar_archivo_cuenta(
                $directorio . DIRECTORY_SEPARATOR . 'uploads',
                $cuenta,
                $estado['archivo'],
                $saldoInicialEstado,
                $fechaSaldoInicialEstado
            );
            if (count($movimientosEstado) === 0) {
                throw new RuntimeException('Un estado cargado para ' . $cuenta . ' no contiene movimientos válidos.');
            }
            $fechas = array_column($movimientosEstado, 'fecha');
            $fechaDesdeEstado = min($fechas);
            if ($fechaSaldoInicialEstado !== null && $fechaSaldoInicialEstado < $fechaDesdeEstado) {
                $fechaDesdeEstado = $fechaSaldoInicialEstado;
            }
            $fuenteEstado = array(
                'movimientos' => $movimientosEstado,
                'desde' => $fechaDesdeEstado,
                'hasta' => max($fechas),
                'rangos_cobertura' => array(array('desde' => $fechaDesdeEstado, 'hasta' => max($fechas))),
                'nombre_original' => isset($estado['nombre_original']) ? $estado['nombre_original'] : 'Estado cargado',
                'saldo_inicial_estado' => $saldoInicialEstado,
                'fecha_saldo_inicial_estado' => $fechaSaldoInicialEstado,
            );
            $fuenteCombinada = $fuenteCombinada === null
                ? $fuenteEstado
                : saldos_semestre_i_combinar_fuentes($fuenteCombinada, $fuenteEstado);
        }
        $fuentes[$cuenta] = $fuenteCombinada;
    }

    return $fuentes;
}

function saldos_semestre_i_cargar_fuentes_imagenes($directorio)
{
    $rutaManifest = $directorio . DIRECTORY_SEPARATOR . 'movimientos_imagenes.json';
    if (!is_file($rutaManifest)) {
        return array();
    }
    if (!is_readable($rutaManifest)) {
        throw new RuntimeException('No se puede leer el registro privado de movimientos extraídos de imágenes.');
    }
    $contenido = file_get_contents($rutaManifest);
    $manifest = $contenido === false ? null : json_decode($contenido, true);
    if (!is_array($manifest)) {
        throw new RuntimeException('El registro de movimientos extraídos de imágenes tiene un formato inválido.');
    }

    $fuentes = array();
    foreach ($manifest as $cuenta => $registro) {
        $cuenta = mb_strtoupper(trim((string) $cuenta), 'UTF-8');
        if (!in_array($cuenta, array('100% TAR', '100% TRANSFERENCIA'), true) || !is_array($registro)
            || !isset($registro['imagenes']) || !is_array($registro['imagenes'])) {
            throw new RuntimeException('El registro de imágenes contiene una cuenta o estructura inválida.');
        }
        $fuenteCombinada = null;
        foreach ($registro['imagenes'] as $imagen) {
            if (!is_array($imagen) || !isset($imagen['archivo']) || !is_string($imagen['archivo'])
                || !preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png)$/i', $imagen['archivo'])
                || !isset($imagen['movimientos']) || !is_array($imagen['movimientos'])) {
                throw new RuntimeException('El registro de una imagen contiene datos inválidos.');
            }
            $rutaImagen = $directorio . DIRECTORY_SEPARATOR . 'imagenes' . DIRECTORY_SEPARATOR . $imagen['archivo'];
            if (!is_file($rutaImagen) || !is_readable($rutaImagen)) {
                throw new RuntimeException('Falta una imagen confirmada de ' . $cuenta . '.');
            }

            $movimientosImagen = array();
            foreach ($imagen['movimientos'] as $fila) {
                if (!is_array($fila) || !isset($fila['fecha'], $fila['monto']) || !is_numeric($fila['monto'])) {
                    throw new RuntimeException('Una imagen confirmada de ' . $cuenta . ' contiene un movimiento inválido.');
                }
                $movimiento = saldos_semestre_i_movimiento(
                    $fila['fecha'],
                    $fila['monto'],
                    isset($fila['saldo']) ? $fila['saldo'] : null,
                    null,
                    array(
                        'referencia' => isset($fila['referencia']) ? $fila['referencia'] : '',
                        'descripcion' => isset($fila['descripcion']) ? $fila['descripcion'] : '',
                        'tipo' => isset($fila['tipo']) ? $fila['tipo'] : '',
                    )
                );
                if ($movimiento === null) {
                    throw new RuntimeException('Una imagen confirmada de ' . $cuenta . ' tiene una fecha o un importe inválido.');
                }
                $movimientosImagen[] = $movimiento;
            }
            if (count($movimientosImagen) === 0) {
                throw new RuntimeException('Una imagen confirmada de ' . $cuenta . ' no contiene movimientos.');
            }

            $fechas = array_column($movimientosImagen, 'fecha');
            $fuenteImagen = array(
                'movimientos' => $movimientosImagen,
                'desde' => min($fechas),
                'hasta' => max($fechas),
                'rangos_cobertura' => array(array('desde' => min($fechas), 'hasta' => max($fechas))),
                'nombre_original' => isset($imagen['nombre_original']) ? $imagen['nombre_original'] : 'Imagen 100% Banco',
            );
            $fuenteCombinada = $fuenteCombinada === null
                ? $fuenteImagen
                : saldos_semestre_i_combinar_fuentes($fuenteCombinada, $fuenteImagen);
        }
        if ($fuenteCombinada !== null) {
            $fuentes[$cuenta] = $fuenteCombinada;
        }
    }

    return $fuentes;
}

function saldos_semestre_i_cargar_fuentes_genericas($directorio)
{
    $rutaManifest = $directorio . DIRECTORY_SEPARATOR . 'movimientos_genericos.json';
    if (!is_file($rutaManifest)) {
        return array();
    }
    if (!is_readable($rutaManifest)) {
        throw new RuntimeException('No se puede leer el registro privado de cargas genéricas.');
    }
    $contenido = file_get_contents($rutaManifest);
    $manifest = $contenido === false ? null : json_decode($contenido, true);
    if (!is_array($manifest)) {
        throw new RuntimeException('El registro de cargas genéricas tiene un formato inválido.');
    }

    $fuentes = array();
    foreach ($manifest as $nombreCuenta => $registro) {
        $cuenta = saldos_semestre_i_normalizar_cuenta_archivo($nombreCuenta);
        if ($cuenta !== $nombreCuenta || !is_array($registro)
            || !isset($registro['cargas']) || !is_array($registro['cargas'])) {
            throw new RuntimeException('El registro de cargas genéricas contiene una cuenta o estructura inválida.');
        }
        $fuenteCombinada = null;
        foreach ($registro['cargas'] as $carga) {
            if (!is_array($carga) || !isset($carga['archivo']) || !is_string($carga['archivo'])
                || !preg_match('/^[a-f0-9]{32}\.(pdf|xls|xlsx)$/i', $carga['archivo'])
                || !isset($carga['movimientos']) || !is_array($carga['movimientos'])) {
                throw new RuntimeException('El registro de una carga genérica contiene datos inválidos.');
            }
            $rutaArchivo = $directorio . DIRECTORY_SEPARATOR . 'uploads_genericos' . DIRECTORY_SEPARATOR . $carga['archivo'];
            if (!is_file($rutaArchivo) || !is_readable($rutaArchivo)) {
                throw new RuntimeException('Falta un archivo de movimientos cargado para ' . $cuenta . '.');
            }

            $movimientosCarga = array();
            foreach ($carga['movimientos'] as $fila) {
                if (!is_array($fila) || !isset($fila['fecha'], $fila['monto']) || !is_numeric($fila['monto'])) {
                    throw new RuntimeException('Una carga de ' . $cuenta . ' contiene un movimiento inválido.');
                }
                $movimiento = saldos_semestre_i_movimiento(
                    $fila['fecha'],
                    $fila['monto'],
                    isset($fila['saldo']) ? $fila['saldo'] : null,
                    null,
                    array(
                        'referencia' => isset($fila['referencia']) ? $fila['referencia'] : '',
                        'descripcion' => isset($fila['descripcion']) ? $fila['descripcion'] : '',
                        'tipo' => isset($fila['tipo']) ? $fila['tipo'] : '',
                    )
                );
                if ($movimiento === null) {
                    throw new RuntimeException('Una carga de ' . $cuenta . ' tiene una fecha o importe inválido.');
                }
                $movimientosCarga[] = $movimiento;
            }
            if (count($movimientosCarga) === 0) {
                throw new RuntimeException('Una carga de ' . $cuenta . ' no contiene movimientos.');
            }

            $fechas = array_column($movimientosCarga, 'fecha');
            $fuenteCarga = array(
                'movimientos' => $movimientosCarga,
                'desde' => min($fechas),
                'hasta' => max($fechas),
                'rangos_cobertura' => array(array('desde' => min($fechas), 'hasta' => max($fechas))),
                'nombre_original' => isset($carga['nombre_original']) ? $carga['nombre_original'] : 'Archivo cargado',
            );
            $fuenteCombinada = $fuenteCombinada === null
                ? $fuenteCarga
                : saldos_semestre_i_combinar_fuentes($fuenteCombinada, $fuenteCarga);
        }
        if ($fuenteCombinada !== null) {
            $fuentes[$cuenta] = $fuenteCombinada;
        }
    }

    return $fuentes;
}

function saldos_semestre_i_fecha_maxima_disponible()
{
    $maxima = '2026-11-30';
    $directorio = __DIR__ . '/../storage/private/saldos_semestre_i_2027';
    foreach (array('estados_cargados.json', 'movimientos_imagenes.json', 'movimientos_genericos.json') as $nombreManifest) {
        $rutaManifest = $directorio . DIRECTORY_SEPARATOR . $nombreManifest;
        if (!is_file($rutaManifest)) {
            continue;
        }
        if (!is_readable($rutaManifest)) {
            throw new RuntimeException('No se puede leer el registro privado ' . $nombreManifest . '.');
        }
        $manifest = json_decode((string) file_get_contents($rutaManifest), true);
        if (!is_array($manifest)) {
            throw new RuntimeException('El registro ' . $nombreManifest . ' tiene un formato inválido.');
        }
        foreach ($manifest as $registro) {
            if (!is_array($registro)) {
                continue;
            }
            if ($nombreManifest === 'movimientos_imagenes.json') {
                $elementos = isset($registro['imagenes']) && is_array($registro['imagenes'])
                    ? $registro['imagenes']
                    : array();
            } elseif ($nombreManifest === 'movimientos_genericos.json') {
                $elementos = isset($registro['cargas']) && is_array($registro['cargas'])
                    ? $registro['cargas']
                    : array();
            } else {
                $elementos = isset($registro['estados']) && is_array($registro['estados'])
                    ? $registro['estados']
                    : array($registro);
            }
            foreach ($elementos as $elemento) {
                if (is_array($elemento) && isset($elemento['hasta']) && is_string($elemento['hasta'])
                    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $elemento['hasta'])
                    && $elemento['hasta'] > $maxima) {
                    $maxima = $elemento['hasta'];
                }
            }
        }
    }

    return min($maxima, date('Y-m-d'));
}

function saldos_semestre_i_cargar_html_movimientos($directorio, $archivo, $formato)
{
    $ruta = $directorio . DIRECTORY_SEPARATOR . $archivo;
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el estado de cuenta ' . $archivo . '.');
    }

    $contenido = file_get_contents($ruta);
    if ($contenido === false) {
        throw new RuntimeException('No se pudo leer el estado de cuenta ' . $archivo . '.');
    }
    $documento = new DOMDocument();
    $estadoErrores = libxml_use_internal_errors(true);
    $cargado = $documento->loadHTML($contenido, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($estadoErrores);
    if (!$cargado) {
        throw new RuntimeException('No se pudo interpretar la tabla del estado de cuenta ' . $archivo . '.');
    }

    $movimientos = array();
    $encabezadosValidos = false;
    foreach ($documento->getElementsByTagName('tr') as $fila) {
        $celdas = array();
        foreach ($fila->childNodes as $celda) {
            if ($celda instanceof DOMElement && in_array(strtolower($celda->tagName), array('td', 'th'), true)) {
                $celdas[] = trim(preg_replace('/\s+/u', ' ', $celda->textContent));
            }
        }
        $encabezados = array_map(function ($celda) {
            return mb_strtoupper(trim($celda), 'UTF-8');
        }, $celdas);
        if ($formato === 'banesco' && isset($encabezados[0], $encabezados[3], $encabezados[4])
            && $encabezados[0] === 'FECHA' && $encabezados[3] === 'MONTO' && $encabezados[4] === 'BALANCE'
            || $formato === 'bancamiga' && isset($encabezados[1], $encabezados[4], $encabezados[5], $encabezados[6])
            && $encabezados[1] === 'FECHA' && $encabezados[4] === 'DÉBITO' && $encabezados[5] === 'CRÉDITO' && $encabezados[6] === 'SALDO'
            || $formato === 'banplus' && isset($encabezados[0], $encabezados[3], $encabezados[4], $encabezados[5])
            && $encabezados[0] === 'FECHA' && $encabezados[3] === 'DÉBITO' && $encabezados[4] === 'CRÉDITO' && $encabezados[5] === 'SALDO') {
            $encabezadosValidos = true;
            continue;
        }
        if ($formato === 'banesco' && count($celdas) >= 5) {
            $movimiento = saldos_semestre_i_movimiento($celdas[0], $celdas[3], $celdas[4], null, array(
                'referencia' => $celdas[1], 'descripcion' => $celdas[2],
            ));
        } elseif ($formato === 'bancamiga' && count($celdas) >= 7) {
            $debito = saldos_semestre_i_monto($celdas[4]);
            $credito = saldos_semestre_i_monto($celdas[5]);
            $movimiento = saldos_semestre_i_movimiento($celdas[1], $credito - $debito, $celdas[6], null, array(
                'referencia' => $celdas[2], 'descripcion' => $celdas[3],
            ));
        } elseif ($formato === 'banplus' && count($celdas) >= 6) {
            $debito = saldos_semestre_i_monto($celdas[3]);
            $credito = saldos_semestre_i_monto($celdas[4]);
            $movimiento = saldos_semestre_i_movimiento($celdas[0], $credito - $debito, $celdas[5], null, array(
                'referencia' => $celdas[1], 'descripcion' => $celdas[2],
            ));
        } else {
            continue;
        }
        if ($movimiento !== null) {
            $movimientos[] = $movimiento;
        }
    }
    if (!$encabezadosValidos) {
        throw new RuntimeException('El estado .xls no contiene los encabezados esperados para la cuenta seleccionada.');
    }

    return $movimientos;
}

function saldos_semestre_i_movimiento_extremo($movimientos, $desde, $hasta, $extremo)
{
    $indices = array();
    foreach ($movimientos as $indice => $movimiento) {
        if ($movimiento['saldo'] === null || $movimiento['fecha'] < $desde || $movimiento['fecha'] > $hasta) {
            continue;
        }
        $indices[] = $indice;
    }
    if (count($indices) === 0) {
        return null;
    }

    $fechas = array();
    foreach ($indices as $indice) {
        $fechas[] = $movimientos[$indice]['fecha'];
    }
    $fechaObjetivo = $extremo === 'primero' ? min($fechas) : max($fechas);
    $indicesFecha = array_values(array_filter($indices, function ($indice) use ($movimientos, $fechaObjetivo) {
        return $movimientos[$indice]['fecha'] === $fechaObjetivo;
    }));
    $conHora = false;
    foreach ($indicesFecha as $indice) {
        if (substr($movimientos[$indice]['fecha_hora'], 11) !== '00:00:00') {
            $conHora = true;
            break;
        }
    }
    if ($conHora) {
        usort($indicesFecha, function ($indiceA, $indiceB) use ($movimientos, $extremo) {
            $comparacion = strcmp($movimientos[$indiceA]['fecha_hora'], $movimientos[$indiceB]['fecha_hora']);
            return $extremo === 'primero' ? $comparacion : -$comparacion;
        });
        $indiceElegido = $indicesFecha[0];
    } else {
        $candidatos = array();
        foreach ($indicesFecha as $indice) {
            $movimiento = $movimientos[$indice];
            $saldoMovimiento = $movimiento['saldo'] === null ? null : round((float) $movimiento['saldo'], 2);
            if ($saldoMovimiento === null) {
                continue;
            }
            $saldoAnterior = round($saldoMovimiento - (float) $movimiento['monto'], 2);
            $tieneMovimientoAnterior = false;
            $tieneMovimientoPosterior = false;
            foreach ($indicesFecha as $otroIndice) {
                if ($otroIndice === $indice) {
                    continue;
                }
                $otroMovimiento = $movimientos[$otroIndice];
                if ($otroMovimiento['saldo'] === null) {
                    continue;
                }
                $otroSaldo = round((float) $otroMovimiento['saldo'], 2);
                $otroSaldoAnterior = round($otroSaldo - (float) $otroMovimiento['monto'], 2);
                if (abs($otroSaldo - $saldoAnterior) <= 0.02) {
                    $tieneMovimientoAnterior = true;
                }
                if (abs($otroSaldoAnterior - $saldoMovimiento) <= 0.02) {
                    $tieneMovimientoPosterior = true;
                }
            }
            if (($extremo === 'primero' && !$tieneMovimientoAnterior) ||
                ($extremo === 'ultimo' && !$tieneMovimientoPosterior)) {
                $candidatos[] = $indice;
            }
        }
        if (count($candidatos) === 1) {
            $indiceElegido = $candidatos[0];
        } else {
            $primerRegistroMasReciente = count($movimientos) > 1
                && $movimientos[0]['fecha'] > $movimientos[count($movimientos) - 1]['fecha'];
            $usarPrimero = ($extremo === 'ultimo' && $primerRegistroMasReciente)
                || ($extremo === 'primero' && !$primerRegistroMasReciente);
            $indiceElegido = $usarPrimero ? $indicesFecha[0] : $indicesFecha[count($indicesFecha) - 1];
        }
    }

    return $movimientos[$indiceElegido];
}

function saldos_semestre_i_aplicar_filtro($banco, $desde, $hasta)
{
    $movimientos = isset($banco['movimientos']) ? $banco['movimientos'] : array();
    $hasMovimientos = !empty($banco['fuente_movimientos']);
    $rangosCobertura = isset($banco['rangos_cobertura'])
        ? $banco['rangos_cobertura']
        : array(array('desde' => $banco['cobertura_desde'], 'hasta' => $banco['cobertura_hasta']));
    $rangoCubierto = false;
    foreach ($rangosCobertura as $rango) {
        if ($rango['hasta'] >= $desde && $rango['desde'] <= $hasta) {
            $rangoCubierto = true;
            break;
        }
    }
    $aperturaBase = $banco['inicial'];
    $fechaBase = '2026-11-11';
    $ingresos = 0.0;
    $egresos = 0.0;
    $saldoDesde = $aperturaBase !== null && $desde === $fechaBase ? (float) $aperturaBase : null;
    $saldoHasta = null;
    $coberturaDesde = isset($banco['cobertura_desde']) ? $banco['cobertura_desde'] : null;
    $coberturaHasta = isset($banco['cobertura_hasta']) ? $banco['cobertura_hasta'] : null;

    if ($rangoCubierto) {
        foreach ($movimientos as $movimiento) {
            if ($movimiento['fecha'] >= $desde && $movimiento['fecha'] <= $hasta) {
                $ingresos += $movimiento['ingreso'];
                $egresos += $movimiento['egreso'];
            }
        }
    }

    $fechaAnteriorDesde = date('Y-m-d', strtotime($desde . ' -1 day'));
    $aperturaDisponible = $desde === $fechaBase
        ? saldos_semestre_i_rango_cubre($rangosCobertura, $fechaBase, $fechaBase)
        : saldos_semestre_i_rango_cubre($rangosCobertura, $fechaBase, $fechaAnteriorDesde);
    $aperturaCubreRango = $rangoCubierto && $desde <= $hasta
        && saldos_semestre_i_rango_cubre($rangosCobertura, $fechaBase, min($hasta, $coberturaHasta));
    if ($aperturaBase !== null && $rangoCubierto && $desde >= $fechaBase
        && $aperturaDisponible && $aperturaCubreRango) {
        $saldoDesde = (float) $aperturaBase;
        foreach ($movimientos as $movimiento) {
            if ($movimiento['fecha'] >= $fechaBase && $movimiento['fecha'] < $desde) {
                $saldoDesde += $movimiento['monto'];
            }
        }
        $saldoHasta = $saldoDesde + $ingresos - $egresos;
    } elseif ($rangoCubierto) {
        $rangoInicio = null;
        foreach ($rangosCobertura as $rango) {
            if ($rango['desde'] <= $desde && $rango['hasta'] >= $desde) {
                $rangoInicio = $rango;
                break;
            }
        }
        $ultimoAnterior = $rangoInicio === null ? null : saldos_semestre_i_movimiento_extremo(
            $movimientos,
            $rangoInicio['desde'],
            $fechaAnteriorDesde,
            'ultimo'
        );
        if ($ultimoAnterior !== null) {
            $saldoDesde = $ultimoAnterior['saldo'];
        } else {
            $primerDia = saldos_semestre_i_movimiento_extremo($movimientos, $desde, $desde, 'primero');
            if ($primerDia !== null) {
                $saldoDesde = round($primerDia['saldo'] - $primerDia['monto'], 2);
            }
        }
        $rangoCierre = null;
        foreach ($rangosCobertura as $rango) {
            if ($rango['desde'] <= $hasta && $rango['hasta'] >= $desde) {
                $rangoCierre = $rango;
            }
        }
        $ultimoEnRango = $rangoCierre === null ? null : saldos_semestre_i_movimiento_extremo(
            $movimientos,
            max($desde, $rangoCierre['desde']),
            min($hasta, $rangoCierre['hasta']),
            'ultimo'
        );
        if ($ultimoEnRango !== null) {
            $saldoHasta = $ultimoEnRango['saldo'];
        }
    }

    $banco['ingresos'] = $rangoCubierto ? round($ingresos, 2) : null;
    $banco['egresos'] = $rangoCubierto ? round($egresos, 2) : null;
    $banco['saldo_inicio_periodo'] = $saldoDesde;
    $banco['saldo_final_periodo'] = $saldoHasta;
    $banco['fecha_inicio_periodo'] = $saldoDesde === null ? null : $desde;
    $banco['fecha_cierre_periodo'] = $saldoHasta === null ? null : min($hasta, $coberturaHasta);

    $banco['saldo_calculado_corte'] = null;
    $banco['diferencia_conciliacion'] = null;
    $banco['estado_conciliacion'] = 'No verificable';
    if ($saldoHasta !== null && $banco['final'] !== null && isset($banco['fecha_corte'])
        && $banco['fecha_corte'] !== null && $hasta >= $banco['fecha_corte']
        && $aperturaBase !== null
        && saldos_semestre_i_rango_cubre($rangosCobertura, $fechaBase, $banco['fecha_corte'])) {
        $banco['saldo_calculado_corte'] = round($saldoHasta, 2);
        $banco['diferencia_conciliacion'] = round($saldoHasta - (float) $banco['final'], 2);
        $banco['estado_conciliacion'] = abs($banco['diferencia_conciliacion']) <= 0.02 ? 'Conciliado' : 'Revisar diferencia';
    }

    if (!$hasMovimientos) {
        $banco['cobertura'] = isset($banco['nota_movimientos']) ? $banco['nota_movimientos'] : 'Sin estado de cuenta';
    } elseif ($coberturaHasta < $desde) {
        $banco['cobertura'] = 'El estado no llega al rango; corte ' . date('d/m/Y', strtotime($coberturaHasta));
    } elseif ($coberturaDesde > $hasta) {
        $banco['cobertura'] = 'El estado inicia después del rango: ' . date('d/m/Y', strtotime($coberturaDesde));
    } elseif (!saldos_semestre_i_rango_cubre($rangosCobertura, $desde, $hasta)) {
        $banco['cobertura'] = 'Parcial: ' . date('d/m/Y', strtotime($coberturaDesde)) . '–' . date('d/m/Y', strtotime($coberturaHasta));
    } else {
        $banco['cobertura'] = 'Completa';
    }

    return $banco;
}

function saldos_semestre_i_diferencial_concreto($desde, $hasta)
{
    require_once __DIR__ . '/conexion.php';
    require_once __DIR__ . '/concreto_importador.php';

    $conexion = (new cone())->connect();
    $importador = new concreto_importador($conexion);
    $importaciones = $importador->obtenerImportaciones(true);
    $importacion = null;
    foreach ($importaciones as $candidata) {
        if (!empty($candidata['archivo_movimientos']) && (int) $candidata['cantidad_registros'] > 0) {
            $importacion = $candidata;
            break;
        }
    }
    if ($importacion === null) {
        return array();
    }

    $datos = $importador->obtenerDatosImportacion($importacion['id']);
    $movimientos = array();
    foreach ($datos['movimientos'] as $fila) {
        $fecha = isset($fila['fecha']) ? (string) $fila['fecha'] : '';
        if ($fecha < $desde || $fecha > $hasta) {
            continue;
        }
        $descripcion = saldos_semestre_i_normalizar_encabezado(implode(' ', array(
            (string) ($fila['concepto'] ?? ''),
            (string) ($fila['tipo_concreto'] ?? ''),
            (string) ($fila['tipo_abono'] ?? ''),
            (string) ($fila['observacion'] ?? ''),
        )));
        if (strpos($descripcion, 'DIFERENCIAL CAMBIARIO') === false) {
            continue;
        }
        $montoUsd = isset($fila['monto_despacho']) && is_numeric($fila['monto_despacho'])
            ? (float) $fila['monto_despacho']
            : null;
        $movimientos[] = array(
            'fecha' => $fecha,
            'cliente' => trim((string) ($fila['cliente'] ?? '')),
            'descripcion' => 'Diferencial cambiario',
            'monto_usd' => $montoUsd === null ? null : round($montoUsd, 2),
        );
    }
    usort($movimientos, function ($movimientoA, $movimientoB) {
        return strcmp($movimientoB['fecha'], $movimientoA['fecha']);
    });

    return $movimientos;
}

function saldos_semestre_i_bancos($desde = '2026-11-11', $hasta = '2026-11-30')
{
    $ruta = __DIR__ . '/../storage/private/saldos_semestre_i_2027/SEMANA SEMESTRE I 2027.xlsx';
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el libro semanal del Semestre I 2027.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $libro->getSheetByName('SALDOS DE CUENTA');
    if ($hoja === null) {
        throw new RuntimeException('No se encontró la pestaña SALDOS DE CUENTA en el libro semanal.');
    }

    $bancos = array();
    $ultimaFila = $hoja->getHighestDataRow();
    for ($fila = 1; $fila <= $ultimaFila; $fila++) {
        $posibleNombre = trim((string) $hoja->getCell('A' . $fila)->getValue());
        if ($posibleNombre === '' || in_array($posibleNombre, array('SEMANAL', 'SALDO INICIAL', 'TOTAL INGRESOS', 'TOTAL EGRESOS'), true)) {
            continue;
        }
        if (is_numeric($posibleNombre)) {
            continue;
        }
        if (mb_strtoupper(trim($posibleNombre), 'UTF-8') === 'TARJETA') {
            $posibleNombre = '100% TAR';
        }

        $filaSaldoInicial = $fila + 1;
        $filaIngresos = $fila + 2;
        $filaEgresos = $fila + 3;
        $filaFinal = $fila + 4;
        $filaSegundoFinal = $fila + 5;
        if (trim((string) $hoja->getCell('A' . $filaSaldoInicial)->getValue()) !== 'SALDO INICIAL') {
            continue;
        }

        $semanas = array();
        for ($columna = 2; $columna <= 17; $columna++) {
            $letra = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columna);
            $celdaInicial = $hoja->getCell($letra . $filaSaldoInicial);
            $celdaIngresos = $hoja->getCell($letra . $filaIngresos);
            $celdaEgresos = $hoja->getCell($letra . $filaEgresos);
            $celdaFinal = $hoja->getCell($letra . $filaFinal);
            $valorInicial = $celdaInicial->getValue();
            $valorIngresos = $celdaIngresos->getValue();
            $valorEgresos = $celdaEgresos->getValue();
            $valorFinal = $celdaFinal->getValue();
            $inicial = is_numeric($valorInicial) ? (float) $valorInicial : null;
            $ingresos = is_numeric($valorIngresos) ? (float) $valorIngresos : null;
            $egresos = is_numeric($valorEgresos) ? (float) $valorEgresos : null;
            $final = is_numeric($valorFinal) ? (float) $valorFinal : null;
            if ($inicial === null && $ingresos === null && $egresos === null && $final === null) {
                continue;
            }
            $semanas[] = array(
                'semana' => $columna - 1,
                'inicial' => $inicial,
                'ingresos' => $ingresos,
                'egresos' => $egresos,
                'final' => $final,
            );
        }

        if (count($semanas) === 0) {
            continue;
        }

        $ultimaSemana = $semanas[count($semanas) - 1];
        $inicial = $ultimaSemana['inicial'];
        $ingresos = $ultimaSemana['ingresos'];
        $egresos = $ultimaSemana['egresos'];
        $final = $ultimaSemana['final'];
        if ($final === null) {
            $final = $inicial;
        }
        $bancos[] = array(
            'nombre' => $posibleNombre,
            'inicial' => $inicial,
            'ingresos' => $ingresos === null ? 0.0 : $ingresos,
            'egresos' => $egresos === null ? 0.0 : $egresos,
            'final' => $final === null ? 0.0 : $final,
            'semanas' => $semanas,
        );
    }

    $balancesIniciales = array(
        'BANCAMIGA' => 1309748.24,
        'PLAZA' => 13718014.43,
        'BANESCO' => 62113145.34,
        '100% TAR' => 215201.45,
        '100% TRANSFERENCIA' => 10152587.93,
        'BANPLUS' => 100449371.30,
        'VENEZUELA ACM' => 360885.52,
        'ELI VENEZUELA' => null,
        'ANDREA PROVINCIAL' => 120173.79,
        'JOSE VENEZUELA' => 1163173.37,
        'LINDA VENEZUELA' => 59320.74,
        'JOSE BANPLUS' => 1483067.58,
        'PLAZA ANDREA' => 19847159.95,
        'MARIA VENEZUELA' => -163.59,
        'BANESCO MARIA' => 6076104.49,
        'PLAZA DOUGLAS' => 349629.98,
        'EFECTIVO / ZELLE' => null,
    );
    foreach ($balancesIniciales as $nombre => $inicial) {
        $existe = false;
        foreach ($bancos as $banco) {
            if (mb_strtoupper(trim($banco['nombre']), 'UTF-8') === mb_strtoupper($nombre, 'UTF-8')) {
                $existe = true;
                break;
            }
        }
        if ($existe) {
            continue;
        }
        $bancos[] = array(
            'nombre' => $nombre,
            'inicial' => $inicial,
            'ingresos' => 0.0,
            'egresos' => 0.0,
            'final' => $inicial,
            'semanas' => array(),
        );
    }

    $saldosNoviembreVerificados = array(
        'BANCAMIGA' => array('inicial' => 1309748.24, 'final' => 551860.66, 'fecha_inicial' => '2026-11-11', 'fecha' => '2026-11-28', 'fuente' => 'BANCAMIGA.xls'),
        'PLAZA' => array('inicial' => 13718014.43, 'final' => 6815136.64, 'fecha_inicial' => '2026-11-11', 'fecha' => '2026-11-20', 'fuente' => 'BANCO PLAZA.xlsx'),
        'BANESCO' => array('inicial' => 62113145.34, 'final' => 24409580.49, 'fecha_inicial' => '2026-11-11', 'fecha' => '2026-11-27', 'fuente' => 'BANESCO.xls'),
        'BANPLUS' => array('inicial' => 100449371.30, 'final' => 590786.93, 'fecha_inicial' => '2026-11-11', 'fecha' => '2026-11-27', 'fuente' => 'BANPLUS.xls'),
        '100% TAR' => array('inicial' => 53378.35, 'final' => 33049.49, 'fecha_inicial' => '2026-11-11', 'fecha' => '2026-11-30', 'fuente' => '100%TAR 1-4.jpeg'),
        '100% TRANSFERENCIA' => array('inicial' => 10152587.92, 'final' => 10152587.92, 'fecha_inicial' => '2026-11-11', 'fecha' => '2026-11-30', 'fuente' => '100%TRANS.jpeg'),
        'PLAZA ANDREA' => array('inicial' => 19847159.95, 'final' => 30138995.14, 'fecha_inicial' => '2026-11-11', 'fecha' => '2026-11-23', 'fuente' => 'MOVIMIENTOS NOVIEMBRE PLAZA ANDREA LUCENA.xlsx'),
        'PLAZA DOUGLAS' => array('inicial' => null, 'final' => 1095412.11, 'fecha_inicial' => null, 'fecha' => '2026-11-23', 'fuente' => 'MOVIMIENTOS BANCO PLAZA DOUGLAS DIAZ.xlsx'),
        'VENEZUELA ACM' => array('inicial' => null, 'final' => 256097.12, 'fecha_inicial' => null, 'fecha' => '2026-11-06', 'fuente' => 'BANCO DE VENEZUELA.xlsx'),
    );
    foreach ($bancos as &$banco) {
        $clave = mb_strtoupper(trim((string) $banco['nombre']), 'UTF-8');
        if (!isset($saldosNoviembreVerificados[$clave])) {
            continue;
        }
        $verificado = $saldosNoviembreVerificados[$clave];
        $banco['inicial'] = $verificado['inicial'] === null ? null : (float) $verificado['inicial'];
        $banco['final'] = (float) $verificado['final'];
        $banco['fecha_inicial'] = $verificado['fecha_inicial'];
        $banco['fecha_corte'] = $verificado['fecha'];
        $banco['fuente_corte'] = $verificado['fuente'];
    }
    unset($banco);
    foreach ($bancos as &$banco) {
        $clave = mb_strtoupper(trim((string) $banco['nombre']), 'UTF-8');
        if (isset($saldosNoviembreVerificados[$clave]) && $banco['inicial'] !== null) {
            continue;
        }
        if (isset($balancesIniciales[$clave])) {
            $banco['inicial'] = (float) $balancesIniciales[$clave];
            $banco['fecha_inicial'] = '2026-11-11';
        } else {
            $banco['inicial'] = null;
            $banco['fecha_inicial'] = null;
        }
    }
    unset($banco);

    $nombresUnicos = array();
    $bancosUnicos = array();
    foreach ($bancos as $banco) {
        $clave = mb_strtoupper(trim((string) $banco['nombre']), 'UTF-8');
        if (isset($nombresUnicos[$clave])) {
            continue;
        }
        $nombresUnicos[$clave] = true;
        $bancosUnicos[] = $banco;
    }

    $directorioFuentes = dirname($ruta);
    $movimientosPorBanco = array(
        'BANCAMIGA' => array(
            'movimientos' => saldos_semestre_i_cargar_archivo_cuenta($directorioFuentes, 'BANCAMIGA', 'BANCAMIGA.xls'),
            'desde' => '2026-11-11', 'hasta' => '2026-11-28',
        ),
        'BANESCO' => array(
            'movimientos' => saldos_semestre_i_cargar_archivo_cuenta($directorioFuentes, 'BANESCO', 'BANESCO.xls'),
            'desde' => '2026-11-11', 'hasta' => '2026-11-27',
        ),
        'BANPLUS' => array(
            'movimientos' => saldos_semestre_i_cargar_archivo_cuenta($directorioFuentes, 'BANPLUS', 'BANPLUS.xls'),
            'desde' => '2026-11-11', 'hasta' => '2026-11-27',
        ),
        'PLAZA' => array(
            'movimientos' => saldos_semestre_i_cargar_archivo_cuenta($directorioFuentes, 'PLAZA', 'BANCO PLAZA.xlsx'),
            'desde' => '2026-11-11', 'hasta' => '2026-11-20',
        ),
        'PLAZA DOUGLAS' => array(
            'movimientos' => saldos_semestre_i_cargar_archivo_cuenta($directorioFuentes, 'PLAZA DOUGLAS', 'MOVIMIENTOS BANCO PLAZA DOUGLAS DIAZ.xlsx'),
            'desde' => '2026-11-18', 'hasta' => '2026-11-23',
        ),
        'PLAZA ANDREA' => array(
            'movimientos' => saldos_semestre_i_cargar_archivo_cuenta($directorioFuentes, 'PLAZA ANDREA', 'MOVIMIENTOS NOVIEMBRE PLAZA ANDREA LUCENA.xlsx'),
            'desde' => '2026-11-11', 'hasta' => '2026-11-23',
        ),
        'VENEZUELA ACM' => array(
            'movimientos' => saldos_semestre_i_cargar_archivo_cuenta($directorioFuentes, 'VENEZUELA ACM', 'BANCO DE VENEZUELA.xlsx'),
            'desde' => '2026-11-01', 'hasta' => '2026-11-06',
        ),
    );

    $fuentesSubidas = saldos_semestre_i_cargar_fuentes_subidas($directorioFuentes);
    foreach ($fuentesSubidas as $clave => $fuenteSubida) {
        if (isset($movimientosPorBanco[$clave])) {
            $movimientosPorBanco[$clave] = saldos_semestre_i_combinar_fuentes($movimientosPorBanco[$clave], $fuenteSubida);
        } else {
            $movimientosPorBanco[$clave] = $fuenteSubida;
        }
        $existe = false;
        foreach ($bancosUnicos as $bancoExistente) {
            if (mb_strtoupper(trim((string) $bancoExistente['nombre']), 'UTF-8') === $clave) {
                $existe = true;
                break;
            }
        }
        if (!$existe) {
            $bancosUnicos[] = array(
                'nombre' => $clave,
                'inicial' => null,
                'ingresos' => 0.0,
                'egresos' => 0.0,
                'final' => null,
                'semanas' => array(),
            );
        }
    }

    $movimientosTarjeta = array(
        array('2026-11-11', -18483.16), array('2026-11-11', -3200.00),
        array('2026-11-11', 70000.00), array('2026-11-11', -35153.77),
        array('2026-11-11', -21607.81), array('2026-11-11', -1050.00),
        array('2026-11-11', 108194.10), array('2026-11-11', -111042.25),
        array('2026-11-12', -27121.50), array('2026-11-12', 70000.00),
        array('2026-11-12', -18088.97), array('2026-11-13', -4102.00),
        array('2026-11-13', 10000.00), array('2026-11-16', -25981.00),
        array('2026-11-16', -9597.21), array('2026-11-16', -20566.00),
        array('2026-11-17', 35000.00), array('2026-11-17', -23809.44),
        array('2026-11-17', -24725.00), array('2026-11-18', 70000.00),
        array('2026-11-18', -3750.00), array('2026-11-19', -27534.00),
        array('2026-11-19', -15150.00), array('2026-11-20', -23442.43),
        array('2026-11-20', 70000.00), array('2026-11-20', -4150.00),
        array('2026-11-20', 50000.00), array('2026-11-20', -22970.00),
        array('2026-11-24', -4599.10), array('2026-11-24', -1850.00),
        array('2026-11-24', -3700.00), array('2026-11-24', -3700.00),
        array('2026-11-24', -21600.00), array('2026-11-24', -8300.00),
        array('2026-11-24', -10698.92), array('2026-11-24', -3750.00),
        array('2026-11-24', -25296.00), array('2026-11-24', 60000.00),
        array('2026-11-24', -25755.00), array('2026-11-25', -4200.00),
        array('2026-11-25', -6780.85), array('2026-11-25', 50000.00),
        array('2026-11-25', -25370.00), array('2026-11-25', -9225.60),
        array('2026-11-25', -16144.00), array('2026-11-26', -924.35),
        array('2026-11-26', -4700.00), array('2026-11-27', -9263.60),
        array('2026-11-30', -750.00), array('2026-11-30', 50000.00),
        array('2026-11-30', -4700.00), array('2026-11-30', -27791.00),
        array('2026-11-30', -2900.00),
    );
    $movimientosPorBanco['100% TAR'] = array('movimientos' => array(), 'desde' => '2026-11-11', 'hasta' => '2026-11-30');
    foreach ($movimientosTarjeta as $movimientoTarjeta) {
        $esIngresoTarjeta = $movimientoTarjeta[1] > 0;
        $descripcionTarjeta = $esIngresoTarjeta
            ? 'Crédito inmediato (según captura)'
            : 'Compra POS (según captura; comercio no legible)';
        $movimiento = saldos_semestre_i_movimiento($movimientoTarjeta[0], $movimientoTarjeta[1], null, null, array(
            'descripcion' => $descripcionTarjeta,
            'tipo' => $esIngresoTarjeta ? 'Crédito' : 'Débito',
        ));
        if ($movimiento !== null) {
            $movimientosPorBanco['100% TAR']['movimientos'][] = $movimiento;
        }
    }

    $fuentesImagenes = saldos_semestre_i_cargar_fuentes_imagenes($directorioFuentes);
    foreach ($fuentesImagenes as $clave => $fuenteImagen) {
        $movimientosPorBanco[$clave] = isset($movimientosPorBanco[$clave])
            ? saldos_semestre_i_combinar_fuentes($movimientosPorBanco[$clave], $fuenteImagen)
            : $fuenteImagen;
    }

    $fuentesGenericas = saldos_semestre_i_cargar_fuentes_genericas($directorioFuentes);
    foreach ($fuentesGenericas as $clave => $fuenteGenerica) {
        $movimientosPorBanco[$clave] = isset($movimientosPorBanco[$clave])
            ? saldos_semestre_i_combinar_fuentes($movimientosPorBanco[$clave], $fuenteGenerica)
            : $fuenteGenerica;
        $existe = false;
        foreach ($bancosUnicos as $bancoExistente) {
            if (mb_strtoupper(trim((string) $bancoExistente['nombre']), 'UTF-8') === $clave) {
                $existe = true;
                break;
            }
        }
        if (!$existe) {
            $bancosUnicos[] = array(
                'nombre' => $clave,
                'inicial' => null,
                'ingresos' => 0.0,
                'egresos' => 0.0,
                'final' => null,
                'semanas' => array(),
            );
        }
    }

    foreach ($bancosUnicos as &$banco) {
        $clave = mb_strtoupper(trim((string) $banco['nombre']), 'UTF-8');
        $banco['movimientos'] = array();
        $banco['fuente_movimientos'] = false;
        $banco['cobertura_desde'] = null;
        $banco['cobertura_hasta'] = null;
        $banco['rangos_cobertura'] = array();
        $banco['moneda'] = $clave === 'EFECTIVO / ZELLE' ? 'USD' : 'Bs.';
        if (isset($movimientosPorBanco[$clave])) {
            $fuente = $movimientosPorBanco[$clave];
            $banco['movimientos'] = $fuente['movimientos'];
            $banco['fuente_movimientos'] = true;
            $banco['cobertura_desde'] = $fuente['desde'];
            $banco['cobertura_hasta'] = $fuente['hasta'];
            $banco['rangos_cobertura'] = isset($fuente['rangos_cobertura'])
                ? $fuente['rangos_cobertura']
                : array(array('desde' => $fuente['desde'], 'hasta' => $fuente['hasta']));
            if (isset($fuente['nombre_original'])) {
                $banco['fuente_corte'] = $fuente['nombre_original'];
                if ($fuente['desde'] > '2026-11-11') {
                    $banco['inicial'] = null;
                    $banco['fecha_inicial'] = null;
                } elseif (isset($fuente['saldo_inicial_estado'], $fuente['fecha_saldo_inicial_estado'])
                    && $fuente['saldo_inicial_estado'] !== null
                    && $fuente['fecha_saldo_inicial_estado'] <= '2026-11-11'
                    && $fuente['hasta'] >= '2026-11-11') {
                    $saldoBase = (float) $fuente['saldo_inicial_estado'];
                    foreach ($fuente['movimientos'] as $movimiento) {
                        if ($movimiento['fecha'] >= $fuente['fecha_saldo_inicial_estado'] && $movimiento['fecha'] < '2026-11-11') {
                            $saldoBase += $movimiento['monto'];
                        }
                    }
                    $banco['inicial'] = round($saldoBase, 2);
                    $banco['fecha_inicial'] = '2026-11-11';
                } elseif ($fuente['desde'] < '2026-11-11' && $fuente['hasta'] >= '2026-11-11') {
                    $ultimoAnterior = saldos_semestre_i_movimiento_extremo(
                        $fuente['movimientos'],
                        $fuente['desde'],
                        '2026-11-10',
                        'ultimo'
                    );
                    if ($ultimoAnterior !== null) {
                        $banco['inicial'] = round((float) $ultimoAnterior['saldo'], 2);
                        $banco['fecha_inicial'] = '2026-11-11';
                    }
                }
                $ultimoMovimiento = saldos_semestre_i_movimiento_extremo($fuente['movimientos'], $fuente['desde'], $fuente['hasta'], 'ultimo');
                if ($ultimoMovimiento !== null) {
                    $banco['final'] = $ultimoMovimiento['saldo'];
                    $banco['fecha_corte'] = $ultimoMovimiento['fecha'];
                }
            }
        } elseif ($clave === '100% TRANSFERENCIA') {
            $banco['nota_movimientos'] = 'Sin detalle de transacciones en la captura';
        }
        $banco = saldos_semestre_i_aplicar_filtro($banco, $desde, $hasta);
    }
    unset($banco);

    usort($bancosUnicos, function ($bancoA, $bancoB) {
        return strnatcasecmp($bancoA['nombre'], $bancoB['nombre']);
    });

    return $bancosUnicos;
}
