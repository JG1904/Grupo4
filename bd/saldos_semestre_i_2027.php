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
        if (!is_array($registro) || !isset($registro['archivo']) || !is_string($registro['archivo'])
            || !preg_match('/^[a-f0-9]{32}\.(xls|xlsx|pdf)$/i', $registro['archivo'])) {
            throw new RuntimeException('El registro de un estado cargado contiene una ruta inválida.');
        }
        $rutaArchivo = $directorio . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $registro['archivo'];
        if (!is_file($rutaArchivo) || !is_readable($rutaArchivo)) {
            throw new RuntimeException('Falta el archivo de estado cargado para ' . $cuenta . '.');
        }
        $saldoInicialEstado = null;
        $fechaSaldoInicialEstado = null;
        $movimientos = saldos_semestre_i_cargar_archivo_cuenta(
            $directorio . DIRECTORY_SEPARATOR . 'uploads',
            $cuenta,
            $registro['archivo'],
            $saldoInicialEstado,
            $fechaSaldoInicialEstado
        );
        if (count($movimientos) === 0) {
            throw new RuntimeException('El estado cargado para ' . $cuenta . ' no contiene movimientos válidos.');
        }
        $fechas = array_column($movimientos, 'fecha');
        $fechaDesde = min($fechas);
        if ($fechaSaldoInicialEstado !== null && $fechaSaldoInicialEstado < $fechaDesde) {
            $fechaDesde = $fechaSaldoInicialEstado;
        }
        $fuentes[$cuenta] = array(
            'movimientos' => $movimientos,
            'desde' => $fechaDesde,
            'hasta' => max($fechas),
            'nombre_original' => isset($registro['nombre_original']) ? $registro['nombre_original'] : 'Estado cargado',
            'saldo_inicial_estado' => $saldoInicialEstado,
            'fecha_saldo_inicial_estado' => $fechaSaldoInicialEstado,
        );
    }

    return $fuentes;
}

function saldos_semestre_i_fecha_maxima_disponible()
{
    $maxima = '2026-11-30';
    $rutaManifest = __DIR__ . '/../storage/private/saldos_semestre_i_2027/estados_cargados.json';
    if (!is_file($rutaManifest) || !is_readable($rutaManifest)) {
        return $maxima;
    }
    $manifest = json_decode((string) file_get_contents($rutaManifest), true);
    if (!is_array($manifest)) {
        throw new RuntimeException('El registro de estados cargados tiene un formato inválido.');
    }
    foreach ($manifest as $registro) {
        if (is_array($registro) && isset($registro['hasta']) && is_string($registro['hasta'])
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $registro['hasta'])
            && $registro['hasta'] > $maxima) {
            $maxima = $registro['hasta'];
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
        $primerRegistroMasReciente = count($movimientos) > 1
            && $movimientos[0]['fecha'] > $movimientos[count($movimientos) - 1]['fecha'];
        $usarPrimero = ($extremo === 'ultimo' && $primerRegistroMasReciente)
            || ($extremo === 'primero' && !$primerRegistroMasReciente);
        $indiceElegido = $usarPrimero ? $indicesFecha[0] : $indicesFecha[count($indicesFecha) - 1];
    }

    return $movimientos[$indiceElegido];
}

function saldos_semestre_i_aplicar_filtro($banco, $desde, $hasta)
{
    $movimientos = isset($banco['movimientos']) ? $banco['movimientos'] : array();
    $hasMovimientos = !empty($banco['fuente_movimientos']);
    $rangoCubierto = $hasMovimientos
        && $banco['cobertura_hasta'] >= $desde
        && $banco['cobertura_desde'] <= $hasta;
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

    if ($aperturaBase !== null && $rangoCubierto && $desde >= $fechaBase && $coberturaDesde <= $fechaBase) {
        $saldoDesde = (float) $aperturaBase;
        foreach ($movimientos as $movimiento) {
            if ($movimiento['fecha'] >= $fechaBase && $movimiento['fecha'] < $desde) {
                $saldoDesde += $movimiento['monto'];
            }
        }
        $saldoHasta = $saldoDesde + $ingresos - $egresos;
    } elseif ($rangoCubierto) {
        $ultimoAnterior = saldos_semestre_i_movimiento_extremo($movimientos, $coberturaDesde, date('Y-m-d', strtotime($desde . ' -1 day')), 'ultimo');
        if ($ultimoAnterior !== null) {
            $saldoDesde = $ultimoAnterior['saldo'];
        } else {
            $primerDia = saldos_semestre_i_movimiento_extremo($movimientos, $desde, $desde, 'primero');
            if ($primerDia !== null) {
                $saldoDesde = round($primerDia['saldo'] - $primerDia['monto'], 2);
            }
        }
        $ultimoEnRango = saldos_semestre_i_movimiento_extremo($movimientos, $coberturaDesde, min($hasta, $coberturaHasta), 'ultimo');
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
        && $coberturaDesde <= $fechaBase && $aperturaBase !== null) {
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
    } elseif ($coberturaDesde > $desde || $coberturaHasta < $hasta) {
        $banco['cobertura'] = 'Parcial: ' . date('d/m/Y', strtotime($coberturaDesde)) . '–' . date('d/m/Y', strtotime($coberturaHasta));
    } else {
        $banco['cobertura'] = 'Completa';
    }

    return $banco;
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
        $movimientosPorBanco[$clave] = array(
            'movimientos' => $fuenteSubida['movimientos'],
            'desde' => $fuenteSubida['desde'],
            'hasta' => $fuenteSubida['hasta'],
            'nombre_original' => $fuenteSubida['nombre_original'],
            'saldo_inicial_estado' => $fuenteSubida['saldo_inicial_estado'],
            'fecha_saldo_inicial_estado' => $fuenteSubida['fecha_saldo_inicial_estado'],
        );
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

    foreach ($bancosUnicos as &$banco) {
        $clave = mb_strtoupper(trim((string) $banco['nombre']), 'UTF-8');
        $banco['movimientos'] = array();
        $banco['fuente_movimientos'] = false;
        $banco['cobertura_desde'] = null;
        $banco['cobertura_hasta'] = null;
        if (isset($movimientosPorBanco[$clave])) {
            $fuente = $movimientosPorBanco[$clave];
            $banco['movimientos'] = $fuente['movimientos'];
            $banco['fuente_movimientos'] = true;
            $banco['cobertura_desde'] = $fuente['desde'];
            $banco['cobertura_hasta'] = $fuente['hasta'];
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
