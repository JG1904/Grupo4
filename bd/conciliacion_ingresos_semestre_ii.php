<?php

require_once __DIR__ . '/bancos_conciliacion_noviembre.php';
require_once __DIR__ . '/bancos_conciliacion_septiembre.php';
require_once __DIR__ . '/bancos_conciliacion_octubre.php';
require_once __DIR__ . '/../vendor/autoload.php';

function ingresos_semestre_ii_meses()
{
    return array(
        '2026-05' => array(
            'nombre' => 'Mayo',
            'carpeta' => 'mayo',
            'libro' => 'BANCOS MAYO 2026.xlsx',
            'configuracion' => bancos_conciliacion_configuracion(),
            'cargar_estado' => function ($base, $clave, $configuracion) {
                if ($configuracion['formato'] === 'sin_estado' || $configuracion['estado'] === '') {
                    return null;
                }

                return bancos_conciliacion_cargar_estado(
                    $base . DIRECTORY_SEPARATOR . $configuracion['estado'],
                    $clave,
                    $configuracion
                );
            },
            'reconciliar' => function ($libro, $estado, $clave = '') {
                return bancos_conciliacion_reconciliar($libro, $estado['movimientos']);
            },
        ),
        '2026-06' => array(
            'nombre' => 'Junio',
            'carpeta' => 'junio',
            'libro' => 'BANCOS JUNIO 2026.xlsx',
            'configuracion' => bancos_junio_configuracion(),
            'cargar_estado' => function ($base, $clave, $configuracion) {
                if ($configuracion['formato'] === 'sin_estado') {
                    return null;
                }

                return bancos_junio_cargar_estado(
                    $base . DIRECTORY_SEPARATOR . $configuracion['archivo'],
                    $configuracion
                );
            },
            'reconciliar' => function ($libro, $estado, $clave = '') {
                return bancos_junio_reconciliar($libro, $estado);
            },
        ),
        '2026-07' => array(
            'nombre' => 'Julio',
            'carpeta' => 'julio',
            'libro' => 'BANCOS JULIO 2026.xlsx',
            'configuracion' => bancos_julio_configuracion(),
            'cargar_estado' => function ($base, $clave, $configuracion) {
                if ($configuracion['formato'] === 'sin_estado') {
                    return null;
                }

                return bancos_julio_cargar_estado(
                    $base . DIRECTORY_SEPARATOR . $configuracion['archivo'],
                    $configuracion
                );
            },
            'reconciliar' => function ($libro, $estado, $clave = '') {
                return bancos_julio_reconciliar($libro, $estado);
            },
        ),
        '2026-08' => array(
            'nombre' => 'Agosto',
            'carpeta' => 'agosto',
            'libro' => 'BANCOS AGOSTO 2026.xlsx',
            'configuracion' => bancos_agosto_configuracion(),
            'cargar_estado' => function ($base, $clave, $configuracion) {
                if ($configuracion['formato'] === 'sin_estado') {
                    return null;
                }

                return bancos_agosto_cargar_estado(
                    $base . DIRECTORY_SEPARATOR . $configuracion['archivo'],
                    $configuracion
                );
            },
            'reconciliar' => function ($libro, $estado, $clave = '') {
                return bancos_agosto_reconciliar($libro, $estado);
            },
        ),
        '2026-09' => array(
            'nombre' => 'Septiembre',
            'carpeta' => 'septiembre',
            'libro' => 'BANCOS SEPTIEMBRE 2026.xlsx',
            'configuracion' => bancos_septiembre_configuracion(),
            'cargar_estado' => function ($base, $clave, $configuracion) {
                if ($configuracion['formato'] === 'sin_estado') {
                    return null;
                }

                return bancos_septiembre_cargar_estado(
                    $base . DIRECTORY_SEPARATOR . $configuracion['archivo'],
                    $configuracion
                );
            },
            'reconciliar' => function ($libro, $estado, $clave = '') {
                return bancos_septiembre_reconciliar($libro, $estado, $clave);
            },
        ),
        '2026-10' => array(
            'nombre' => 'Octubre',
            'carpeta' => 'octubre',
            'libro' => 'BANCOS OCTUBRE 2026.xlsx',
            'configuracion' => bancos_octubre_configuracion(),
            'cargar_estado' => function ($base, $clave, $configuracion) {
                if ($configuracion['formato'] === 'sin_estado') {
                    return null;
                }

                return bancos_octubre_cargar_estado(
                    $base . DIRECTORY_SEPARATOR . $configuracion['archivo'],
                    $configuracion
                );
            },
            'reconciliar' => function ($libro, $estado, $clave = '') {
                return bancos_octubre_reconciliar($libro, $estado);
            },
        ),
        '2026-11' => array(
            'nombre' => 'Noviembre',
            'carpeta' => 'noviembre',
            'libro' => 'BANCOS NOVIEMBRE 2026.xlsx',
            'configuracion' => bancos_noviembre_configuracion(),
            'cargar_estado' => function ($base, $clave, $configuracion) {
                if ($configuracion['formato'] === 'sin_estado') {
                    return null;
                }

                return bancos_noviembre_cargar_estado_compuesto($base, $configuracion);
            },
            'reconciliar' => function ($libro, $estado, $clave = '') {
                return bancos_noviembre_reconciliar($libro, $estado);
            },
        ),
    );
}

function ingresos_semestre_ii_normalizar_banco($banco)
{
    $banco = strtoupper(trim((string) $banco));
    $banco = strtr($banco, array(
        'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U',
    ));
    $banco = preg_replace('/[^A-Z0-9]/u', '', $banco);
    $alias = array(
        'BANESCO' => 'banesco',
        'BANESCOMARIA' => 'banesco_maria',
        'BANCAMIGA' => 'bancamiga',
        'BANCAAMIGA' => 'bancamiga',
        'BANPLUS' => 'banplus',
        'BANPLUSJV' => 'banplus_jv',
        'BANCOCRUCE' => 'banco_cruce',
        '100X100' => '100x100',
        'PLAZA' => 'plaza',
        'PLAZAANDREA' => 'plaza_andrea',
        'PLAZADOUGLAS' => 'plaza_douglas',
        'VENEZUELA' => 'venezuela',
        'VENEZUELAACM' => 'venezuela',
        'VENEZUELALINDA' => 'venezuela_linda',
        'VENEZUELAJV' => 'venezuela_jv',
        'VENEZUELAMARIA' => 'venezuela_maria',
        'ZELLE' => 'zelle_efectivo',
        'ZELLEEFEC' => 'zelle_efectivo',
    );

    return isset($alias[$banco]) ? $alias[$banco] : '';
}

function ingresos_semestre_ii_nombre_banco($clave)
{
    $nombres = array(
        'banesco' => 'Banesco',
        'banesco_maria' => 'Banesco · María',
        'bancamiga' => 'Bancamiga',
        'banplus' => 'Banplus',
        'banplus_jv' => 'Banplus · JV',
        'banco_cruce' => 'Banco Cruce',
        '100x100' => '100% Banco',
        'plaza' => 'Plaza',
        'plaza_andrea' => 'Plaza · Andrea',
        'plaza_douglas' => 'Plaza · Douglas',
        'venezuela' => 'Venezuela',
        'venezuela_linda' => 'Venezuela · Linda',
        'venezuela_jv' => 'Venezuela · JV',
        'venezuela_maria' => 'Venezuela · María',
        'zelle_efectivo' => 'Efectivo / Zelle (USD)',
    );

    return isset($nombres[$clave]) ? $nombres[$clave] : 'Banco sin identificar';
}

function ingresos_semestre_ii_areas_de_filas($filasLibro)
{
    $nombres = array(
        'ASFALTO' => 'Asfalto',
        'CONCRETO' => 'Concreto',
        'AGREGADOS' => 'Agregados',
    );
    preg_match_all('/(ASFALTO|CONCRETO|AGREGADOS):\d+/u', strtoupper((string) $filasLibro), $coincidencias);
    $claves = array_values(array_unique($coincidencias[1]));
    $areas = array();
    foreach ($claves as $clave) {
        $areas[] = $nombres[$clave];
    }

    return array('claves' => $claves, 'nombre' => count($areas) > 0 ? implode(', ', $areas) : 'Sin detalle de ventas');
}

function ingresos_semestre_ii_fila_sin_cruce($registro, $estado, $bancoNombre, $fuenteEstado = '')
{
    return array(
        'fecha' => $registro['fecha'],
        'referencia_libro' => $registro['referencia'],
        'referencia_estado' => '',
        'descripcion_libro' => $registro['descripcion'],
        'descripcion_estado' => '',
        'tipo' => $registro['tipo'],
        'cliente' => $registro['cliente'],
        'monto_libro' => $registro['monto'],
        'monto_usd' => isset($registro['monto_usd']) ? $registro['monto_usd'] : null,
        'monto_estado' => null,
        'estado' => $estado,
        'fila_libro' => $registro['fila'],
        'mes' => substr($registro['fecha'], 0, 7),
        'banco' => $bancoNombre,
        'banco_key' => $registro['banco_key'],
        'banco_original' => $registro['banco_original'],
        'hoja' => $registro['hoja'],
        'areas' => isset($registro['area']) ? array($registro['area']) : array(),
        'area' => isset($registro['area'])
            ? ingresos_semestre_ii_areas_de_filas($registro['area'] . ':0')['nombre']
            : 'Sin detalle de ventas',
        'fuente_estado' => $fuenteEstado,
        'nota' => $registro['nota'],
    );
}

function ingresos_semestre_ii_aplicar_confirmaciones_usuario_banesco($resultado)
{
    $confirmaciones = array(
        array('fecha' => '2026-05-14', 'referencia' => '3601559020'),
        array('fecha' => '2026-05-20', 'referencia' => '20073524'),
    );

    foreach ($confirmaciones as $confirmacion) {
        $indicesLibro = array();
        $indicesEstado = array();
        foreach ($resultado as $indice => $fila) {
            if ($fila['fecha'] !== $confirmacion['fecha']) {
                continue;
            }
            if ($fila['estado'] === 'solo_libro'
                && trim((string) $fila['referencia_libro']) === $confirmacion['referencia']) {
                $indicesLibro[] = $indice;
            } elseif ($fila['estado'] === 'solo_estado'
                && trim((string) $fila['referencia_estado']) === $confirmacion['referencia']) {
                $indicesEstado[] = $indice;
            }
        }

        if (count($indicesLibro) !== 1 || count($indicesEstado) !== 1) {
            continue;
        }

        $indiceLibro = $indicesLibro[0];
        $indiceEstado = $indicesEstado[0];
        $filaLibro = $resultado[$indiceLibro];
        $filaEstado = $resultado[$indiceEstado];
        $diferencia = round(abs((float) $filaLibro['monto_libro'] - (float) $filaEstado['monto_estado']), 2);
        $filaLibro['referencia_estado'] = $filaEstado['referencia_estado'];
        $filaLibro['descripcion_estado'] = $filaEstado['descripcion_estado'];
        $filaLibro['monto_estado'] = $filaEstado['monto_estado'];
        $filaLibro['estado'] = 'coincide_revision_usuario';
        $filaLibro['diferencia_monto'] = $diferencia > 0;
        $filaLibro['fecha_libro'] = $filaLibro['fecha'];
        $filaLibro['fecha_estado'] = $filaEstado['fecha'];
        $filaLibro['nota'] = 'Coincide según revisión del usuario; diferencia de monto conservada: Bs. '
            . number_format($diferencia, 2, ',', '.') . '.';
        $resultado[$indiceLibro] = $filaLibro;
        unset($resultado[$indiceEstado]);
    }

    return array_values($resultado);
}

function ingresos_semestre_ii_cargar_detalle($ruta)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el archivo INGRESOS DESGLOSADOS SEMESTRE II VENTAS.xlsx.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $detalles = array();
    $filasEspeciales = array();

    foreach ($libro->getWorksheetIterator() as $hoja) {
        $nombreHoja = strtoupper(trim($hoja->getTitle()));
        if (!in_array($nombreHoja, array('ASFALTO', 'CONCRETO', 'AGREGADOS'), true)) {
            continue;
        }

        for ($fila = 1; $fila <= $hoja->getHighestDataRow(); $fila++) {
            $fecha = bancos_conciliacion_fecha($hoja->getCell('A' . $fila)->getValue());
            if ($fecha === null || substr($fecha, 0, 7) < '2026-05' || substr($fecha, 0, 7) > '2026-11') {
                continue;
            }

            $montoOriginal = $hoja->getCell('D' . $fila)->getCalculatedValue();
            $monto = is_numeric($montoOriginal)
                ? (float) $montoOriginal
                : bancos_conciliacion_monto_es($montoOriginal);
            $montoUsdOriginal = $hoja->getCell('F' . $fila)->getCalculatedValue();
            $montoUsd = is_numeric($montoUsdOriginal)
                ? (float) $montoUsdOriginal
                : bancos_conciliacion_monto_es($montoUsdOriginal);
            $bancoOriginal = trim((string) $hoja->getCell('J' . $fila)->getValue());
            $claveBanco = ingresos_semestre_ii_normalizar_banco($bancoOriginal);
            $registro = array(
                'fecha' => $fecha,
                'referencia' => trim((string) $hoja->getCell('B' . $fila)->getValue()),
                'descripcion' => trim((string) $hoja->getCell('C' . $fila)->getValue()) !== ''
                    ? trim((string) $hoja->getCell('C' . $fila)->getValue())
                    : trim((string) $hoja->getCell('I' . $fila)->getValue()),
                'monto' => $monto === null ? null : round((float) $monto, 2),
                'monto_usd' => $montoUsd === null ? null : round((float) $montoUsd, 2),
                'tipo' => trim((string) $hoja->getCell('G' . $fila)->getValue()),
                'cliente' => trim((string) $hoja->getCell('H' . $fila)->getValue()),
                'fila' => $nombreHoja . ':' . $fila,
                'hoja' => $nombreHoja,
                'area' => $nombreHoja,
                'banco_key' => $claveBanco,
                'banco_original' => $bancoOriginal,
                'nota' => '',
            );
            $mes = substr($fecha, 0, 7);

            if ($mes === '2026-11' && $fecha > '2026-11-10') {
                $registro['nota'] = 'Fuera del corte bancario acordado: los estados de noviembre llegan hasta el 10/11.';
                $filasEspeciales[] = ingresos_semestre_ii_fila_sin_cruce(
                    $registro,
                    'fuera_rango_visible',
                    $claveBanco === '' ? 'Banco sin identificar' : ingresos_semestre_ii_nombre_banco($claveBanco)
                );
                continue;
            }

            if ($claveBanco === 'zelle_efectivo') {
                $registro['nota'] = 'Incluido en el cruce; solo tiene monto en USD y no tiene monto en Bs ni tasa para compararlo con los estados.';
                $filasEspeciales[] = ingresos_semestre_ii_fila_sin_cruce(
                    $registro,
                    'requiere_conversion',
                    ingresos_semestre_ii_nombre_banco($claveBanco)
                );
                continue;
            }

            if ($monto === null || $monto <= 0) {
                $registro['nota'] = 'El monto está vacío o no es un ingreso positivo.';
                $estado = $monto === null ? 'sin_monto' : 'monto_no_valido';
                $filasEspeciales[] = ingresos_semestre_ii_fila_sin_cruce(
                    $registro,
                    $estado,
                    $claveBanco === '' ? 'Banco sin identificar' : ingresos_semestre_ii_nombre_banco($claveBanco)
                );
                continue;
            }

            if ($claveBanco === 'banco_cruce') {
                $registro['nota'] = 'Identificar la cuenta bancaria de origen antes de conciliar.';
                $filasEspeciales[] = ingresos_semestre_ii_fila_sin_cruce(
                    $registro,
                    'requiere_identificar_banco',
                    ingresos_semestre_ii_nombre_banco($claveBanco)
                );
                continue;
            }

            if ($claveBanco === '') {
                $registro['nota'] = $bancoOriginal === ''
                    ? 'La columna de banco está vacía.'
                    : 'El banco no tiene una cuenta asociada en este módulo.';
                $filasEspeciales[] = ingresos_semestre_ii_fila_sin_cruce(
                    $registro,
                    'banco_no_identificado',
                    'Banco sin identificar'
                );
                continue;
            }

            $detalles[$mes][$claveBanco][] = $registro;
        }
    }

    return array('detalles' => $detalles, 'filas_especiales' => $filasEspeciales);
}

function ingresos_semestre_ii_agrupar_diferencial_iva_concreto($registros)
{
    $diferenciales = array();
    $concretos = array();
    foreach ($registros as $indice => $registro) {
        $tipo = strtoupper(trim((string) $registro['tipo']));
        if (preg_match('/^DIFERENCIAL\s+IVA\s+VENTAS(?:\s|[0-9]|$)/u', $tipo) === 1) {
            $diferenciales[] = $indice;
        } elseif ($tipo === 'CONCRETO') {
            $concretos[] = $indice;
        }
    }

    $diferencialesPorConcreto = array();
    $diferencialesAgrupados = array();
    foreach ($diferenciales as $indiceDiferencial) {
        $diferencial = $registros[$indiceDiferencial];
        $referencia = bancos_conciliacion_referencia_normalizada($diferencial['referencia']);
        if ($referencia === '') {
            continue;
        }

        $clienteDiferencial = preg_replace('/\s+/u', ' ', strtoupper(trim((string) $diferencial['cliente'])));
        $candidatos = array();
        foreach ($concretos as $indiceConcreto) {
            $concreto = $registros[$indiceConcreto];
            if ($concreto['fecha'] !== $diferencial['fecha']
                || bancos_conciliacion_referencia_normalizada($concreto['referencia']) !== $referencia) {
                continue;
            }

            $clienteConcreto = preg_replace('/\s+/u', ' ', strtoupper(trim((string) $concreto['cliente'])));
            if ($clienteConcreto !== '' && $clienteDiferencial !== '' && $clienteConcreto !== $clienteDiferencial) {
                continue;
            }
            $candidatos[] = $indiceConcreto;
        }

        if (count($candidatos) === 1) {
            $indiceConcreto = $candidatos[0];
            $diferencialesPorConcreto[$indiceConcreto][] = $indiceDiferencial;
            $diferencialesAgrupados[$indiceDiferencial] = true;
        }
    }

    $resultado = array();
    foreach ($registros as $indice => $registro) {
        if (isset($diferencialesAgrupados[$indice])) {
            continue;
        }
        if (isset($diferencialesPorConcreto[$indice])) {
            $componentes = array($registro);
            foreach ($diferencialesPorConcreto[$indice] as $indiceDiferencial) {
                $componentes[] = $registros[$indiceDiferencial];
            }
            $registro['monto'] = round(array_sum(array_column($componentes, 'monto')), 2);

            $montosUsd = array_filter(array_column($componentes, 'monto_usd'), function ($monto) {
                return $monto !== null;
            });
            $registro['monto_usd'] = count($montosUsd) > 0 ? round(array_sum($montosUsd), 2) : null;

            foreach (array('tipo', 'descripcion', 'fila') as $campo) {
                $valores = array();
                foreach ($componentes as $componente) {
                    $partes = $campo === 'fila'
                        ? array_map('trim', explode(',', (string) $componente[$campo]))
                        : array(trim((string) $componente[$campo]));
                    foreach ($partes as $valor) {
                        if ($valor !== '') {
                            $valores[] = $valor;
                        }
                    }
                }
                $registro[$campo] = implode($campo === 'fila' ? ', ' : ' + ', array_values(array_unique($valores)));
            }
        }
        $resultado[] = $registro;
    }

    return $resultado;
}

function ingresos_semestre_ii_cargar_banesco_xls($ruta)
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException('No está disponible el XLS adicional de Banesco de septiembre.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($ruta);
    $hoja = $libro->getSheet(0);
    $encabezadoFecha = strtoupper(trim((string) $hoja->getCell('A1')->getValue()));
    $encabezadoReferencia = strtoupper(trim((string) $hoja->getCell('B1')->getValue()));
    $encabezadoMonto = strtoupper(trim((string) $hoja->getCell('D1')->getValue()));
    if ($encabezadoFecha !== 'FECHA' || $encabezadoReferencia !== 'REFERENCIA' || $encabezadoMonto !== 'MONTO') {
        throw new RuntimeException('La estructura del XLS adicional de Banesco no coincide con la esperada.');
    }

    $movimientos = array();
    for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
        $valorFecha = $hoja->getCell('A' . $fila)->getValue();
        if (!is_numeric($valorFecha)) {
            $valorFecha = str_replace('/', '-', trim((string) $valorFecha));
        }
        $fecha = bancos_conciliacion_fecha($valorFecha);
        $valorMonto = $hoja->getCell('D' . $fila)->getCalculatedValue();
        $monto = is_numeric($valorMonto)
            ? (float) $valorMonto
            : bancos_conciliacion_monto_es(ltrim(trim((string) $valorMonto), '+'));
        if ($fecha === null || substr($fecha, 0, 7) !== '2026-09' || $monto === null || abs($monto) < 0.005) {
            continue;
        }

        $referencia = trim((string) $hoja->getCell('B' . $fila)->getFormattedValue());
        $movimientos[] = array(
            'fecha' => $fecha,
            'referencia' => $referencia,
            'descripcion' => trim((string) $hoja->getCell('C' . $fila)->getFormattedValue()),
            'debito' => $monto < 0 ? abs($monto) : 0.0,
            'credito' => $monto > 0 ? $monto : 0.0,
            'saldo' => null,
            'fila' => $fila,
        );
    }
    if (count($movimientos) === 0) {
        throw new RuntimeException('No se reconocieron movimientos de septiembre en el XLS adicional de Banesco.');
    }

    return array('movimientos' => $movimientos);
}

function ingresos_semestre_ii_firma_movimiento($movimiento)
{
    $referencia = bancos_conciliacion_referencia_normalizada($movimiento['referencia']);
    $referencia = ltrim($referencia, '0');

    return implode('|', array(
        $movimiento['fecha'],
        $referencia,
        number_format((float) $movimiento['debito'], 2, '.', ''),
        number_format((float) $movimiento['credito'], 2, '.', ''),
    ));
}

function ingresos_semestre_ii_cargar_cruce($rutaIngresos)
{
    $meses = ingresos_semestre_ii_meses();
    $detalle = ingresos_semestre_ii_cargar_detalle($rutaIngresos);
    $estadosPorMes = array();
    $fuentes = array();
    $filas = $detalle['filas_especiales'];

    foreach ($meses as $mes => $configuracionMes) {
        $base = __DIR__ . '/../storage/private/bancos_' . $configuracionMes['carpeta'] . '_2026';
        foreach ($configuracionMes['configuracion'] as $clave => $configuracionBanco) {
            $claveGrupo = strpos($clave, '100x100_') === 0 ? '100x100' : $clave;
            $archivo = isset($configuracionBanco['archivo'])
                ? $configuracionBanco['archivo']
                : (isset($configuracionBanco['estado']) ? $configuracionBanco['estado'] : '');

            if ($configuracionBanco['formato'] === 'sin_estado' || $archivo === '') {
                $fuentes[] = array(
                    'mes' => $mes,
                    'clave' => $claveGrupo,
                    'cuenta' => $configuracionBanco['nombre'],
                    'estado' => 'sin_estado',
                    'detalle' => $archivo === ''
                        ? 'No se configuró un estado de cuenta para esta cuenta.'
                        : 'El archivo asociado no está configurado como extracto bancario.',
                    'movimientos' => 0,
                    'creditos' => 0,
                );
                continue;
            }

            try {
                $estado = $configuracionMes['cargar_estado']($base, $clave, $configuracionBanco);
                if ($estado === null) {
                    $fuentes[] = array(
                        'mes' => $mes,
                        'clave' => $claveGrupo,
                        'cuenta' => $configuracionBanco['nombre'],
                        'estado' => 'sin_estado',
                        'detalle' => 'No se cargó un estado bancario para esta cuenta.',
                        'movimientos' => 0,
                        'creditos' => 0,
                    );
                    continue;
                }
                if (!isset($estado['movimientos']) || !is_array($estado['movimientos'])) {
                    throw new RuntimeException('El lector no devolvió movimientos bancarios reconocibles.');
                }

                if ($mes === '2026-09' && $clave === 'banesco') {
                    $rutaAdicional = $base . DIRECTORY_SEPARATOR . 'J501465304 - 2026-11-24T103052.151.xls';
                    try {
                        $estadoAdicional = ingresos_semestre_ii_cargar_banesco_xls($rutaAdicional);
                        $firmasExistentes = array();
                        foreach ($estado['movimientos'] as $movimiento) {
                            $firmasExistentes[ingresos_semestre_ii_firma_movimiento($movimiento)] = true;
                        }
                        $duplicados = 0;
                        $creditosAdicionales = 0;
                        $creditosNuevos = 0;
                        foreach ($estadoAdicional['movimientos'] as $movimiento) {
                            if ($movimiento['credito'] > 0) {
                                $creditosAdicionales++;
                            }
                            $firma = ingresos_semestre_ii_firma_movimiento($movimiento);
                            if (isset($firmasExistentes[$firma])) {
                                $duplicados++;
                                continue;
                            }
                            $firmasExistentes[$firma] = true;
                            $estado['movimientos'][] = $movimiento;
                            if ($movimiento['credito'] > 0) {
                                $creditosNuevos++;
                            }
                        }
                        $creditosDuplicados = $creditosAdicionales > 0 && $creditosNuevos === 0;
                        $fuentes[] = array(
                            'mes' => $mes,
                            'clave' => $claveGrupo,
                            'cuenta' => 'Banesco · XLS adicional',
                            'estado' => $creditosDuplicados ? 'duplicado' : 'disponible',
                            'detalle' => $creditosDuplicados
                                ? 'Los ' . $creditosAdicionales . ' créditos coinciden con el PDF Banesco; duplicados omitidos.'
                                : 'XLS adicional: ' . $creditosAdicionales . ' créditos nuevos, ' . $duplicados . ' movimientos duplicados omitidos.',
                            'movimientos' => count($estadoAdicional['movimientos']),
                            'creditos' => $creditosAdicionales,
                        );
                    } catch (Exception $e) {
                        $fuentes[] = array(
                            'mes' => $mes,
                            'clave' => $claveGrupo,
                            'cuenta' => 'Banesco · XLS adicional',
                            'estado' => 'error',
                            'detalle' => $e->getMessage(),
                            'movimientos' => 0,
                            'creditos' => 0,
                        );
                    }
                }

                $creditos = 0;
                foreach ($estado['movimientos'] as $movimiento) {
                    if (isset($movimiento['credito']) && (float) $movimiento['credito'] > 0) {
                        $creditos++;
                    }
                }
                $fuentes[] = array(
                    'mes' => $mes,
                    'clave' => $claveGrupo,
                    'cuenta' => $configuracionBanco['nombre'],
                    'estado' => 'disponible',
                    'detalle' => $archivo,
                    'movimientos' => count($estado['movimientos']),
                    'creditos' => $creditos,
                );
                $estadosPorMes[$mes][$claveGrupo]['movimientos'] = array_merge(
                    isset($estadosPorMes[$mes][$claveGrupo]['movimientos'])
                        ? $estadosPorMes[$mes][$claveGrupo]['movimientos']
                        : array(),
                    $estado['movimientos']
                );
                $estadosPorMes[$mes][$claveGrupo]['fuentes'][] = $configuracionBanco['nombre'];
            } catch (Exception $e) {
                $fuentes[] = array(
                    'mes' => $mes,
                    'clave' => $claveGrupo,
                    'cuenta' => $configuracionBanco['nombre'],
                    'estado' => 'error',
                    'detalle' => $e->getMessage(),
                    'movimientos' => 0,
                    'creditos' => 0,
                );
            }
        }
    }

    foreach ($meses as $mes => $configuracionMes) {
        $grupos = isset($detalle['detalles'][$mes]) ? $detalle['detalles'][$mes] : array();
        $gruposEstado = isset($estadosPorMes[$mes]) ? $estadosPorMes[$mes] : array();
        $clavesGrupo = array_unique(array_merge(array_keys($grupos), array_keys($gruposEstado)));

        foreach ($clavesGrupo as $claveGrupo) {
            $registrosLibro = isset($grupos[$claveGrupo])
                ? ingresos_semestre_ii_agrupar_diferencial_iva_concreto($grupos[$claveGrupo])
                : array();
            $bancoNombre = ingresos_semestre_ii_nombre_banco($claveGrupo);

            if (!isset($gruposEstado[$claveGrupo])) {
                $estadoFuente = 'sin_estado';
                $notaFuente = 'No hay un estado de cuenta disponible para esta cuenta y mes.';
                foreach ($fuentes as $fuente) {
                    if ($fuente['mes'] === $mes
                        && $fuente['clave'] === $claveGrupo
                        && $fuente['estado'] === 'error') {
                        $estadoFuente = 'error_estado';
                        $notaFuente = $fuente['detalle'];
                        break;
                    } elseif ($fuente['mes'] === $mes
                        && $fuente['clave'] === $claveGrupo
                        && $fuente['estado'] === 'sin_estado') {
                        $notaFuente = $fuente['detalle'];
                    }
                }
                foreach ($registrosLibro as $registro) {
                    $filaSinCruce = ingresos_semestre_ii_fila_sin_cruce(
                        $registro,
                        $estadoFuente,
                        $bancoNombre,
                        ''
                    );
                    $filaSinCruce['nota'] = $notaFuente;
                    $filas[] = $filaSinCruce;
                }
                continue;
            }

            $estadoCombinado = array(
                'movimientos' => $gruposEstado[$claveGrupo]['movimientos'],
            );
            try {
                $resultado = $configuracionMes['reconciliar']($registrosLibro, $estadoCombinado, $claveGrupo);
                if ($mes === '2026-05' && $claveGrupo === 'banesco') {
                    $resultado = ingresos_semestre_ii_aplicar_confirmaciones_usuario_banesco($resultado);
                }
            } catch (Exception $e) {
                $fuentes[] = array(
                    'mes' => $mes,
                    'clave' => $claveGrupo,
                    'cuenta' => $bancoNombre,
                    'estado' => 'error',
                    'detalle' => $e->getMessage(),
                    'movimientos' => 0,
                    'creditos' => 0,
                );
                foreach ($registrosLibro as $registro) {
                    $fila = ingresos_semestre_ii_fila_sin_cruce(
                        $registro,
                        'error_estado',
                        $bancoNombre,
                        implode(', ', array_unique($gruposEstado[$claveGrupo]['fuentes']))
                    );
                    $fila['nota'] = $e->getMessage();
                    $filas[] = $fila;
                }
                continue;
            }

            foreach ($resultado as $fila) {
                if ($claveGrupo === '100x100' && $fila['estado'] === 'solo_estado') {
                    $fila['estado'] = 'revisar_transferencia_interna';
                    $fila['nota'] = 'Puede ser un traspaso entre cuentas propias; no asumir que es una venta omitida.';
                }
                $fila['mes'] = $mes;
                $fila['banco'] = $bancoNombre;
                $fila['banco_key'] = $claveGrupo;
                $fila['banco_original'] = '';
                $fila['hoja'] = '';
                $area = ingresos_semestre_ii_areas_de_filas($fila['fila_libro']);
                $fila['areas'] = $area['claves'];
                $fila['area'] = $area['nombre'];
                $fila['fuente_estado'] = implode(', ', array_unique($gruposEstado[$claveGrupo]['fuentes']));
                if (!isset($fila['nota'])) {
                    $fila['nota'] = '';
                }
                $montosUsd = array();
                $filasLibro = array_map('trim', explode(',', (string) $fila['fila_libro']));
                foreach ($registrosLibro as $registro) {
                    $filasRegistro = array_map('trim', explode(',', (string) $registro['fila']));
                    if ($registro['monto_usd'] !== null
                        && count(array_diff($filasRegistro, $filasLibro)) === 0) {
                        $montosUsd[] = $registro['monto_usd'];
                    }
                }
                $fila['monto_usd'] = count($montosUsd) > 0 ? round(array_sum($montosUsd), 2) : null;
                $filas[] = $fila;
            }
        }
    }

    usort($filas, function ($izquierda, $derecha) {
        $fecha = strcmp($izquierda['fecha'], $derecha['fecha']);
        if ($fecha !== 0) {
            return $fecha;
        }

        return strcmp($izquierda['banco'], $derecha['banco']);
    });

    $resumen = array(
        'total' => count($filas),
        'coinciden' => 0,
        'revision' => 0,
        'solo_banco' => 0,
        'solo_ingresos' => 0,
        'sin_estado' => 0,
        'requiere_conversion' => 0,
        'fuera_rango' => 0,
    );
    foreach ($filas as $fila) {
        if (strpos($fila['estado'], 'coincide') === 0) {
            $resumen['coinciden']++;
        } elseif (strpos($fila['estado'], 'revisar_') === 0) {
            $resumen['revision']++;
        } elseif ($fila['estado'] === 'solo_estado') {
            $resumen['solo_banco']++;
        } elseif ($fila['estado'] === 'requiere_conversion') {
            $resumen['requiere_conversion']++;
        } elseif ($fila['estado'] === 'fuera_rango_visible') {
            $resumen['fuera_rango']++;
        } else {
            $resumen['solo_ingresos']++;
            if (in_array($fila['estado'], array('sin_estado', 'error_estado'), true)) {
                $resumen['sin_estado']++;
            }
        }
    }

    return array(
        'filas' => $filas,
        'fuentes' => $fuentes,
        'resumen' => $resumen,
        'archivo' => $rutaIngresos,
    );
}
