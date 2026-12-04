<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../bd/bancos_conciliacion_septiembre.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/conciliacion_bancos_septiembre.php');
    exit;
}

$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$concretoUrl = $esAdministrador ? 'acm_dashboard.php' : '../views_usuario/acm_dashboard.php';
$agregadosUrl = $esAdministrador ? 'agregados_dashboard.php' : '../views_usuario/agregados_dashboard.php';
$asfaltoUrl = $esAdministrador ? 'asfalto_dashboard.php' : '../views_usuario/asfalto_dashboard.php';
$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';

function conciliacion_septiembre_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function conciliacion_septiembre_bs($value)
{
    return 'Bs. ' . number_format((float) $value, 2, ',', '.');
}

function conciliacion_septiembre_fecha($value)
{
    if ($value === '') {
        return '—';
    }

    $fecha = DateTime::createFromFormat('!Y-m-d', (string) $value);

    return $fecha instanceof DateTime ? $fecha->format('d/m/Y') : (string) $value;
}

function conciliacion_septiembre_estado_nombre($estado)
{
    $nombres = array(
        'coincide' => 'Coincide',
        'coincide_revision_usuario' => 'Coincide (revisión del usuario)',
        'coincide_comprobante' => 'Coincide (comprobante)',
        'coincide_agrupado' => 'Coincide agrupado',
        'revisar_referencia' => 'Revisar referencia',
        'revisar_monto' => 'Revisar diferencia de monto',
        'revisar_fecha' => 'Monto coincide; revisar fecha',
        'sin_egreso' => 'Sin egreso coincidente',
        'egreso_ambiguo' => 'Egreso ambiguo; revisar',
        'solo_estado' => 'Solo en el estado',
        'solo_libro' => 'Solo en BANCOS SEPTIEMBRE',
        'fuera_rango_visible' => 'Fuera del rango visible',
        'sin_estado' => 'Sin estado de cuenta',
    );

    return isset($nombres[$estado]) ? $nombres[$estado] : (string) $estado;
}

$configuraciones = bancos_septiembre_configuracion();
$bancoSeleccionado = isset($_GET['banco']) && is_string($_GET['banco']) ? $_GET['banco'] : 'todos';
$estadoSeleccionado = isset($_GET['estado']) && is_string($_GET['estado']) ? $_GET['estado'] : 'todos';
$estadosPermitidos = array(
    'todos', 'coincide', 'coincide_revision_usuario', 'coincide_comprobante', 'coincide_agrupado', 'revisar_referencia', 'revisar_monto',
    'revisar_fecha', 'sin_egreso', 'egreso_ambiguo', 'solo_estado', 'solo_libro',
    'fuera_rango_visible', 'sin_estado',
);
if ($bancoSeleccionado !== 'todos' && !isset($configuraciones[$bancoSeleccionado])) {
    $bancoSeleccionado = 'todos';
}
if (!in_array($estadoSeleccionado, $estadosPermitidos, true)) {
    $estadoSeleccionado = 'todos';
}

$errorConciliacion = '';
$resumenes = array();
$movimientos = array();
$totalLibro = 0.0;
$totalEstados = 0.0;
$totalCoincidente = 0;
$totalRevisionMonto = 0;
$totalRevisionFecha = 0;
$totalRevisionReferencia = 0;
$totalPendiente = 0;
$totalFueraRango = 0;
$basePrivada = __DIR__ . '/../storage/private/bancos_septiembre_2026';

try {
    $rutaLibro = $basePrivada . DIRECTORY_SEPARATOR . 'BANCOS SEPTIEMBRE 2026.xlsx';
    if (!is_file($rutaLibro) || !is_readable($rutaLibro)) {
        throw new RuntimeException('No está disponible el libro BANCOS SEPTIEMBRE 2026.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($rutaLibro);
    $lector->setReadDataOnly(true);
    $libro = $lector->load($rutaLibro);

    $registrosLibroPorBanco = array();
    $estadosLeidos = array();
    $egresosOtrosBancos = array();
    foreach ($configuraciones as $claveBanco => $configuracion) {
        $registrosLibroPorBanco[$claveBanco] = bancos_septiembre_cargar_libro($libro, $configuracion);
        if ($configuracion['formato'] === 'sin_estado') {
            continue;
        }

        $rutaEstado = $basePrivada . DIRECTORY_SEPARATOR . $configuracion['archivo'];
        $estadoLeido = bancos_septiembre_cargar_estado($rutaEstado, $configuracion);
        $estadosLeidos[$claveBanco] = $estadoLeido;
        foreach ($estadoLeido['movimientos'] as $movimiento) {
            if ($movimiento['debito'] <= 0) {
                continue;
            }
            $egresosOtrosBancos[] = array(
                'id' => $claveBanco . ':' . count($egresosOtrosBancos),
                'orden' => count($egresosOtrosBancos),
                'fecha' => $movimiento['fecha'],
                'monto' => $movimiento['debito'],
                'banco' => $configuracion['nombre'],
                'referencia' => $movimiento['referencia'],
                'descripcion' => $movimiento['descripcion'],
            );
        }
    }

    $confirmacionesUsuario100x100 = array(
        '100x100_tarjeta:2' => array('fecha' => '2026-09-02', 'monto' => 50000.00, 'tipo' => 'FONDOS PROPIOS'),
        '100x100_tarjeta:3' => array('fecha' => '2026-09-03', 'monto' => 100000.00, 'tipo' => 'FONDOS PROPIOS'),
        '100x100_tarjeta:5' => array('fecha' => '2026-09-07', 'monto' => 100000.00, 'tipo' => 'FONDOS PROPIOS'),
        '100x100_tarjeta:11' => array('fecha' => '2026-09-17', 'monto' => 100000.00, 'tipo' => 'FONDOS PROPIOS'),
        '100x100_tarjeta:13' => array('fecha' => '2026-09-21', 'monto' => 50000.00, 'tipo' => 'FONDOS PROPIOS'),
        '100x100_tarjeta:17' => array('fecha' => '2026-09-30', 'monto' => 239.47, 'tipo' => 'OTROS INGRESOS'),
        '100x100_transferencia:3' => array('fecha' => '2026-09-30', 'monto' => 11230.28, 'tipo' => 'OTROS INGRESOS'),
    );
    $confirmacionesUsuarioAplicadas = array();
    $ingresos100x100 = array();
    foreach (array('100x100_tarjeta', '100x100_transferencia') as $claveCuenta100x100) {
        foreach ($registrosLibroPorBanco[$claveCuenta100x100] as $registro) {
            $idIngreso = $claveCuenta100x100 . ':' . $registro['fila'];
            if (isset($confirmacionesUsuario100x100[$idIngreso])) {
                $confirmacion = $confirmacionesUsuario100x100[$idIngreso];
                if ($registro['fecha'] !== $confirmacion['fecha']
                    || (int) round($registro['monto'] * 100) !== (int) round($confirmacion['monto'] * 100)
                    || strtoupper(trim($registro['tipo'])) !== $confirmacion['tipo']) {
                    throw new RuntimeException('La confirmación del usuario ya no coincide con el movimiento de 100% Banco esperado.');
                }
                $confirmacionesUsuarioAplicadas[$idIngreso] = $confirmacion;
                continue;
            }
            $ingresos100x100[] = array(
                'id' => $idIngreso,
                'cuenta' => $claveCuenta100x100,
                'registro' => $registro,
                'fecha' => $registro['fecha'],
                'monto' => $registro['monto'],
            );
        }
    }
    if (count($confirmacionesUsuarioAplicadas) !== count($confirmacionesUsuario100x100)) {
        throw new RuntimeException('No se encontraron todos los movimientos de 100% Banco confirmados por el usuario.');
    }
    $validacionEgresos100x100 = bancos_conciliacion_cruzar_egresos($ingresos100x100, $egresosOtrosBancos, 3);
    $egresosAsignados100x100 = array();
    foreach ($validacionEgresos100x100['coincidencias'] as $egreso) {
        $egresosAsignados100x100[$egreso['id']] = true;
    }
    $ambiguosSinEgresoDisponible = array();
    foreach ($ingresos100x100 as $ingreso) {
        $idIngreso = $ingreso['id'];
        if (!isset($validacionEgresos100x100['ambiguos'][$idIngreso])) {
            continue;
        }

        $candidatosDisponibles = array_values(array_filter(
            $validacionEgresos100x100['ambiguos'][$idIngreso],
            function ($egreso) use ($egresosAsignados100x100) {
                return !isset($egresosAsignados100x100[$egreso['id']]);
            }
        ));
        if (count($candidatosDisponibles) === 0) {
            $ambiguosSinEgresoDisponible[$idIngreso] = true;
            continue;
        }
        usort($candidatosDisponibles, function ($izquierda, $derecha) use ($ingreso) {
            $diasIzquierda = abs((int) ((strtotime($ingreso['fecha']) - strtotime($izquierda['fecha'])) / 86400));
            $diasDerecha = abs((int) ((strtotime($ingreso['fecha']) - strtotime($derecha['fecha'])) / 86400));
            if ($diasIzquierda !== $diasDerecha) {
                return $diasIzquierda <=> $diasDerecha;
            }

            return $izquierda['orden'] <=> $derecha['orden'];
        });

        $egresoElegido = $candidatosDisponibles[0];
        $validacionEgresos100x100['coincidencias'][$idIngreso] = $egresoElegido;
        unset($validacionEgresos100x100['ambiguos'][$idIngreso]);
        $egresosAsignados100x100[$egresoElegido['id']] = true;
    }

    $comprobantesFotoSeptiembre = array(
        'venezuela_linda' => array(
            array(
                'registros' => array(
                    array('fila' => 2, 'fecha' => '2026-09-28', 'monto' => 2108234.27, 'referencia' => '38202160', 'tipo' => 'ASFALTO'),
                ),
                'fecha' => '2026-09-28',
                'monto' => 2108234.27,
                'referencia' => '38202160',
                'descripcion' => 'Foto 2: transferencia BDV exitosa a Linda Narvaez, ref. 38202160.',
            ),
            array(
                'registros' => array(
                    array('fila' => 3, 'fecha' => '2026-09-28', 'monto' => 3290902.28, 'referencia' => '31471', 'tipo' => 'ASFALTO'),
                    array('fila' => 4, 'fecha' => '2026-09-28', 'monto' => 25710.17, 'referencia' => '6465454', 'tipo' => 'DEVOLUCION'),
                ),
                'fecha' => '2026-09-28',
                'monto' => 3316612.45,
                'referencia' => '059130131471',
                'descripcion' => 'Fotos 4-5: transferencia BDV exitosa a Linda Narvaez, operación 059130131471. Incluye la línea DEVOLUCION de Bs. 25.710,17 indicada como diferencia de $30 en el cuadro.',
            ),
        ),
        'venezuela_jv' => array(
            array(
                'registros' => array(
                    array('fila' => 2, 'fecha' => '2026-09-28', 'monto' => 2142514.50, 'referencia' => '', 'tipo' => 'ASFALTO'),
                ),
                'fecha' => '2026-09-28',
                'monto' => 2142514.50,
                'referencia' => '38200749',
                'descripcion' => 'Foto 1: transferencia BDV exitosa a Jose Vasquez, ref. 38200749.',
            ),
            array(
                'registros' => array(
                    array('fila' => 3, 'fecha' => '2026-09-28', 'monto' => 1645451.13, 'referencia' => '', 'tipo' => 'ASFALTO'),
                    array('fila' => 4, 'fecha' => '2026-09-28', 'monto' => 137120.93, 'referencia' => '', 'tipo' => 'ADMINISTRATIVOS'),
                ),
                'fecha' => '2026-09-28',
                'monto' => 1782572.06,
                'referencia' => '059130119905',
                'descripcion' => 'Fotos 3 y 5: transferencia BDV exitosa a Jose Francisco Vazquez Sereno, operación 059130119905.',
            ),
        ),
        'provincial_andrea' => array(
            array(
                'registros' => array(
                    array('fila' => 3, 'fecha' => '2026-09-23', 'monto' => 1941710.91, 'referencia' => '0329253830839', 'tipo' => 'ASFALTO'),
                ),
                'fecha' => '2026-09-23',
                'monto' => 1941710.91,
                'referencia' => '53830918',
                'descripcion' => 'Fotos 6-7: transferencia BDV ref. 38041141 y crédito exitoso en cuenta Provincial de Andrea Lucena, abono 53830918.',
            ),
        ),
    );

    $filasLibroExcluidasSeptiembre = array(
        'provincial_andrea' => array(2, 4),
    );
    foreach ($configuraciones as $claveBanco => $configuracion) {
        $registrosLibro = $registrosLibroPorBanco[$claveBanco];
        if (isset($filasLibroExcluidasSeptiembre[$claveBanco])) {
            $filasExcluidas = $filasLibroExcluidasSeptiembre[$claveBanco];
            $registrosLibro = array_values(array_filter($registrosLibro, function ($registro) use ($filasExcluidas) {
                return !in_array($registro['fila'], $filasExcluidas, true);
            }));
        }
        $sumaLibroCompleta = array_sum(array_column($registrosLibro, 'monto'));
        $esCuenta100x100 = in_array($claveBanco, array('100x100_tarjeta', '100x100_transferencia'), true);

        if ($configuracion['formato'] === 'sin_estado') {
            $registrosCubiertos = $registrosLibro;
            $fueraRango = array();
            $creditos = array();
            $estadoLeido = null;
            $filasBanco = array();
            $filasComprobanteUsadas = array();
            if (isset($comprobantesFotoSeptiembre[$claveBanco])) {
                foreach ($comprobantesFotoSeptiembre[$claveBanco] as $comprobante) {
                    $registrosComprobante = array();
                    foreach ($comprobante['registros'] as $esperado) {
                        $encontrados = array_values(array_filter($registrosLibro, function ($registro) use ($esperado) {
                            return $registro['fila'] === $esperado['fila'];
                        }));
                        if (count($encontrados) !== 1) {
                            throw new RuntimeException('No se encontró exactamente una fila del libro para el comprobante de septiembre esperado.');
                        }
                        $registro = $encontrados[0];
                        if ($registro['fecha'] !== $esperado['fecha']
                            || (int) round($registro['monto'] * 100) !== (int) round($esperado['monto'] * 100)
                            || $registro['referencia'] !== $esperado['referencia']
                            || strtoupper(trim($registro['tipo'])) !== $esperado['tipo']) {
                            throw new RuntimeException('El comprobante de septiembre ya no coincide con los datos del libro esperados.');
                        }
                        if (isset($filasComprobanteUsadas[$registro['fila']])) {
                            throw new RuntimeException('Una fila del libro de septiembre fue asignada a más de un comprobante.');
                        }
                        $filasComprobanteUsadas[$registro['fila']] = true;
                        $registrosComprobante[] = $registro;
                    }

                    $montoLibroComprobante = round(array_sum(array_column($registrosComprobante, 'monto')), 2);
                    if ((int) round($montoLibroComprobante * 100) !== (int) round($comprobante['monto'] * 100)) {
                        throw new RuntimeException('El total de las filas de septiembre no coincide con el comprobante aportado.');
                    }

                    $referenciasLibro = array_values(array_unique(array_filter(array_column($registrosComprobante, 'referencia'))));
                    $descripcionesLibro = array_values(array_unique(array_filter(array_column($registrosComprobante, 'descripcion'))));
                    $tiposLibro = array_values(array_unique(array_filter(array_column($registrosComprobante, 'tipo'))));
                    $clientesLibro = array_values(array_unique(array_filter(array_column($registrosComprobante, 'cliente'))));
                    $filasLibro = array_column($registrosComprobante, 'fila');
                    $filasBanco[] = array(
                        'fecha' => $comprobante['fecha'],
                        'fecha_libro' => $comprobante['fecha'],
                        'fecha_estado' => $comprobante['fecha'],
                        'referencia_libro' => implode(', ', $referenciasLibro),
                        'referencia_estado' => $comprobante['referencia'],
                        'descripcion_libro' => implode('; ', $descripcionesLibro),
                        'descripcion_estado' => $comprobante['descripcion'],
                        'tipo' => implode(' / ', $tiposLibro),
                        'cliente' => implode(', ', $clientesLibro),
                        'monto_libro' => $montoLibroComprobante,
                        'monto_estado' => $comprobante['monto'],
                        'estado' => 'coincide_comprobante',
                        'fila_libro' => implode(', ', $filasLibro),
                        'referencia_revision' => false,
                        'diferencia_monto' => false,
                    );
                    $creditos[] = array(
                        'fecha' => $comprobante['fecha'],
                        'credito' => $comprobante['monto'],
                    );
                }
            }
            foreach ($registrosLibro as $registro) {
                if (isset($filasComprobanteUsadas[$registro['fila']])) {
                    continue;
                }
                $idIngreso = $claveBanco . ':' . $registro['fila'];
                if ($esCuenta100x100) {
                    $confirmacionUsuario = isset($confirmacionesUsuario100x100[$idIngreso])
                        ? $confirmacionesUsuario100x100[$idIngreso]
                        : null;
                    $egreso = isset($validacionEgresos100x100['coincidencias'][$idIngreso])
                        ? $validacionEgresos100x100['coincidencias'][$idIngreso]
                        : null;
                    $ambiguos = isset($validacionEgresos100x100['ambiguos'][$idIngreso])
                        ? $validacionEgresos100x100['ambiguos'][$idIngreso]
                        : array();

                    if ($confirmacionUsuario !== null) {
                        $estadoMovimiento = 'coincide_revision_usuario';
                        $fechaEstado = $registro['fecha'];
                        $referenciaEstado = 'Revisión del usuario';
                        $descripcionEstado = 'Transferencia interna entre cuentas de 100% Banco, confirmada por revisión del usuario.';
                        $montoEstado = $registro['monto'];
                        $creditos[] = array(
                            'fecha' => $registro['fecha'],
                            'credito' => $registro['monto'],
                            'confirmado_por_usuario' => true,
                        );
                    } elseif ($egreso !== null) {
                        $estadoMovimiento = 'coincide';
                        $fechaEstado = $egreso['fecha'];
                        $referenciaEstado = $egreso['referencia'];
                        $descripcionEstado = 'Egreso el ' . conciliacion_septiembre_fecha($egreso['fecha'])
                            . ' en ' . $egreso['banco'] . ': ' . $egreso['descripcion'];
                        $montoEstado = $egreso['monto'];
                        $creditos[] = array('fecha' => $egreso['fecha'], 'credito' => $egreso['monto']);
                    } elseif (count($ambiguos) > 0) {
                        $estadoMovimiento = 'egreso_ambiguo';
                        $fechaEstado = '';
                        $referenciaEstado = '';
                        if (isset($ambiguosSinEgresoDisponible[$idIngreso])) {
                            $descripcionEstado = 'El egreso coincidente disponible ya se asignó a otro ingreso de igual fecha e importe; requiere revisión.';
                        } else {
                            $opciones = array();
                            foreach (array_slice($ambiguos, 0, 3) as $posibleEgreso) {
                                $opciones[] = $posibleEgreso['banco'] . ' '
                                    . conciliacion_septiembre_fecha($posibleEgreso['fecha'])
                                    . ($posibleEgreso['referencia'] !== '' ? ' (ref. ' . $posibleEgreso['referencia'] . ')' : '');
                            }
                            $descripcionEstado = 'Posibles egresos exactos: ' . implode('; ', $opciones);
                        }
                        $montoEstado = null;
                    } else {
                        $estadoMovimiento = 'sin_egreso';
                        $fechaEstado = '';
                        $referenciaEstado = '';
                        $descripcionEstado = 'No se encontró un débito exacto dentro del rango de fechas permitido.';
                        $montoEstado = null;
                    }
                } else {
                    $estadoMovimiento = 'sin_estado';
                    $fechaEstado = '';
                    $referenciaEstado = '';
                    $descripcionEstado = '';
                    $montoEstado = null;
                }

                $filasBanco[] = array(
                    'fecha' => $registro['fecha'],
                    'fecha_libro' => $registro['fecha'],
                    'fecha_estado' => $fechaEstado,
                    'referencia_libro' => $registro['referencia'],
                    'referencia_estado' => $referenciaEstado,
                    'descripcion_libro' => $registro['descripcion'],
                    'descripcion_estado' => $descripcionEstado,
                    'tipo' => $registro['tipo'],
                    'cliente' => $registro['cliente'],
                    'monto_libro' => $registro['monto'],
                    'monto_estado' => $montoEstado,
                    'estado' => $estadoMovimiento,
                    'fila_libro' => $registro['fila'],
                    'referencia_revision' => false,
                    'diferencia_monto' => false,
                );
            }
        } else {
            $estadoLeido = $estadosLeidos[$claveBanco];
            $creditos = array_values(array_filter($estadoLeido['movimientos'], function ($movimiento) {
                return $movimiento['credito'] > 0;
            }));
            $registrosCubiertos = array_values(array_filter($registrosLibro, function ($registro) use ($estadoLeido) {
                return $registro['fecha'] >= $estadoLeido['desde'] && $registro['fecha'] <= $estadoLeido['hasta'];
            }));
            $fueraRango = array_values(array_filter($registrosLibro, function ($registro) use ($estadoLeido) {
                return $registro['fecha'] < $estadoLeido['desde'] || $registro['fecha'] > $estadoLeido['hasta'];
            }));
            $filasBanco = bancos_septiembre_reconciliar($registrosCubiertos, $estadoLeido, $claveBanco);
            if ($claveBanco === 'banplus') {
                foreach ($filasBanco as &$fila) {
                    if ($fila['estado'] !== 'solo_libro'
                        || $fila['fecha_libro'] !== '2026-09-10'
                        || $fila['referencia_libro'] !== '3600387625'
                        || !in_array(round((float) $fila['monto_libro'], 2), array(74251434.41, 68294834.84), true)) {
                        continue;
                    }

                    $fila['estado'] = 'coincide';
                    $fila['fecha_estado'] = $fila['fecha_libro'];
                    $fila['referencia_estado'] = $fila['referencia_libro'];
                    $fila['monto_estado'] = $fila['monto_libro'];
                    $fila['descripcion_estado'] = 'Ingreso confirmado por cruce entre cuentas';
                    $creditos[] = array(
                        'fecha' => $fila['fecha_libro'],
                        'credito' => round((float) $fila['monto_libro'], 2),
                        'confirmado_por_cruce' => true,
                    );
                }
                unset($fila);
            }
            if ($claveBanco === 'venezuela') {
                $comprobantesFotoEncontrados = 0;
                foreach ($filasBanco as &$fila) {
                    if ($fila['estado'] !== 'revisar_monto'
                        || $fila['fecha_libro'] !== '2026-09-23'
                        || round((float) $fila['monto_libro'], 2) !== 17582759.34
                        || round((float) $fila['monto_estado'], 2) !== 17582759.33) {
                        continue;
                    }

                    $fila['referencia_estado'] = '53830839';
                    $fila['descripcion_estado'] .= ' · Foto 8 confirma el crédito; el libro suma Bs. 0,01 más que el comprobante, por lo que se conserva en revisión de monto.';
                    $comprobantesFotoEncontrados++;
                }
                unset($fila);
                if ($comprobantesFotoEncontrados !== 1) {
                    throw new RuntimeException('No se pudo asociar de forma única la foto 8 con el crédito de Venezuela del 23/09.');
                }
            }
        }
        foreach ($fueraRango as $registro) {
            $filasBanco[] = array(
                'fecha' => $registro['fecha'],
                'fecha_libro' => $registro['fecha'],
                'fecha_estado' => '',
                'referencia_libro' => $registro['referencia'],
                'referencia_estado' => '',
                'descripcion_libro' => $registro['descripcion'],
                'descripcion_estado' => '',
                'tipo' => $registro['tipo'],
                'cliente' => $registro['cliente'],
                'monto_libro' => $registro['monto'],
                'monto_estado' => null,
                'estado' => 'fuera_rango_visible',
                'fila_libro' => $registro['fila'],
                'referencia_revision' => false,
                'diferencia_monto' => false,
            );
        }
        $conteos = array_count_values(array_column($filasBanco, 'estado'));
        $tieneComprobantesFoto = isset($comprobantesFotoSeptiembre[$claveBanco]);
        $sumaLibro = $estadoLeido === null && !$esCuenta100x100 && !$tieneComprobantesFoto
            ? 0.0
            : array_sum(array_column($registrosCubiertos, 'monto'));
        $sumaEstado = $estadoLeido === null && !$esCuenta100x100 && !$tieneComprobantesFoto
            ? null
            : array_sum(array_column($creditos, 'credito'));
        $fechasComprobantes = array_column($creditos, 'fecha');
        $desde = $estadoLeido === null
            ? ($tieneComprobantesFoto && count($fechasComprobantes) > 0 ? min($fechasComprobantes) : '')
            : $estadoLeido['desde'];
        $hasta = $estadoLeido === null
            ? ($tieneComprobantesFoto && count($fechasComprobantes) > 0 ? max($fechasComprobantes) : '')
            : $estadoLeido['hasta'];

        $revisionesReferencia = count(array_filter($filasBanco, function ($fila) {
            return !empty($fila['referencia_revision']);
        }));
        $resumenes[$claveBanco] = array(
            'nombre' => $configuracion['nombre'],
            'desde' => $desde,
            'hasta' => $hasta,
            'movimientos_libro' => count($registrosCubiertos),
            'creditos_estado' => count($creditos),
            'total_libro' => round($sumaLibro, 2),
            'total_libro_completo' => round($sumaLibroCompleta, 2),
            'total_estado' => $sumaEstado === null ? null : round($sumaEstado, 2),
            'diferencia' => $sumaEstado === null ? null : round($sumaLibro - $sumaEstado, 2),
            'coincidentes' => (int) (isset($conteos['coincide']) ? $conteos['coincide'] : 0)
                + (int) (isset($conteos['coincide_revision_usuario']) ? $conteos['coincide_revision_usuario'] : 0)
                + (int) (isset($conteos['coincide_comprobante']) ? $conteos['coincide_comprobante'] : 0)
                + (int) (isset($conteos['coincide_agrupado']) ? $conteos['coincide_agrupado'] : 0)
                + (int) (isset($conteos['revisar_referencia']) ? $conteos['revisar_referencia'] : 0)
                + (int) (isset($conteos['revisar_monto']) ? $conteos['revisar_monto'] : 0)
                + (int) (isset($conteos['revisar_fecha']) ? $conteos['revisar_fecha'] : 0),
            'montos_revision' => (int) (isset($conteos['revisar_monto']) ? $conteos['revisar_monto'] : 0),
            'fechas_revision' => (int) (isset($conteos['revisar_fecha']) ? $conteos['revisar_fecha'] : 0),
            'referencias_revision' => $revisionesReferencia,
            'pendientes' => (int) (isset($conteos['solo_estado']) ? $conteos['solo_estado'] : 0)
                + (int) (isset($conteos['solo_libro']) ? $conteos['solo_libro'] : 0)
                + (int) (isset($conteos['sin_egreso']) ? $conteos['sin_egreso'] : 0)
                + (int) (isset($conteos['egreso_ambiguo']) ? $conteos['egreso_ambiguo'] : 0),
            'sin_estado' => (int) (isset($conteos['sin_estado']) ? $conteos['sin_estado'] : 0),
            'fuera_rango' => count($fueraRango),
            'total_fuera_rango' => round(array_sum(array_column($fueraRango, 'monto')), 2),
            'movimientos' => $filasBanco,
        );

        if ($bancoSeleccionado === 'todos' || $bancoSeleccionado === $claveBanco) {
            foreach ($filasBanco as $fila) {
                if ($estadoSeleccionado === 'todos' || $estadoSeleccionado === $fila['estado']) {
                    $fila['banco'] = $configuracion['nombre'];
                    $movimientos[] = $fila;
                }
            }
            $totalLibro += $sumaLibro;
            if ($sumaEstado !== null) {
                $totalEstados += $sumaEstado;
            }
            $totalCoincidente += $resumenes[$claveBanco]['coincidentes'];
            $totalRevisionMonto += $resumenes[$claveBanco]['montos_revision'];
            $totalRevisionFecha += $resumenes[$claveBanco]['fechas_revision'];
            $totalRevisionReferencia += $resumenes[$claveBanco]['referencias_revision'];
            $totalPendiente += $resumenes[$claveBanco]['pendientes'];
            $totalFueraRango += $resumenes[$claveBanco]['fuera_rango'];
        }
    }
} catch (Throwable $e) {
    $errorConciliacion = $e->getMessage();
}

$diferenciaTotal = round($totalLibro - $totalEstados, 2);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Conciliación de ingresos | Septiembre 2026 | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root { --bank-primary:#36566f; --bank-border:#e2e8f0; --bank-bg:#f4f6f8; }
    body { background:var(--bank-bg); }
    .bank-page { padding-top:24px; padding-bottom:30px; }
    .bank-hero { margin-bottom:22px; padding:30px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#36566f,#243746); box-shadow:0 10px 25px rgba(36,55,70,.18); }
    .bank-hero h1 { margin:5px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .bank-hero p { max-width:900px; margin:0; opacity:.94; }
    .bank-nav { display:flex; flex-wrap:wrap; gap:7px; }
    .bank-filters,.bank-kpi,.bank-panel { border:1px solid var(--bank-border); border-radius:10px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .bank-filters { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)) auto; align-items:end; gap:14px; margin-bottom:18px; padding:18px; }
    .bank-filters label { display:block; margin-bottom:5px; color:#475569; font-size:12px; font-weight:700; }
    .bank-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:18px; }
    .bank-kpi { min-width:0; padding:15px 16px; }
    .bank-kpi-label { margin-bottom:5px; color:#64748b; font-size:10px; font-weight:700; letter-spacing:.4px; text-transform:uppercase; }
    .bank-kpi-value { color:#1e293b; font-size:19px; font-weight:800; overflow-wrap:anywhere; }
    .bank-panel { margin-bottom:18px; padding:18px; }
    .bank-panel h2 { margin:0 0 13px; color:#1e293b; font-size:17px; font-weight:800; }
    .bank-table-wrap { overflow-x:auto; }
    .bank-table { margin-bottom:0; font-size:12px; }
    .bank-table th { color:#475569; font-size:10px; text-transform:uppercase; white-space:nowrap; }
    .bank-table td,.bank-table th { vertical-align:middle; }
    .bank-detail { min-width:220px; max-width:440px; overflow-wrap:anywhere; }
    .bank-detail small { display:block; margin-top:3px; color:#64748b; }
    .bank-status { display:inline-block; padding:4px 7px; border-radius:12px; font-size:10px; font-weight:700; white-space:normal; }
    .bank-status--matched { background:#dcfce7; color:#166534; }
    .bank-status--review { background:#fef3c7; color:#92400e; }
    .bank-status--missing { background:#fee2e2; color:#991b1b; }
    .bank-status--pending { background:#e0f2fe; color:#075985; }
    .bank-note { margin:0 0 18px; padding:13px 15px; border-left:4px solid #E69F00; border-radius:6px; background:#fff8e6; color:#5f4b1b; font-size:13px; }
    .bank-empty { padding:28px 16px; color:#64748b; text-align:center; }
    .bank-footer { padding:16px 0; color:#64748b; font-size:12px; }
    @media (max-width:1199.98px) { .bank-kpis { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    @media (max-width:767.98px) { .bank-filters { grid-template-columns:1fr 1fr; } .bank-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:575.98px) { .bank-hero { padding:22px; } .bank-hero h1 { font-size:22px; } .bank-filters,.bank-kpis { grid-template-columns:1fr; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo conciliacion_septiembre_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Espacio Empresarial ACM</strong><small>Conciliación de ingresos</small></span>
    </a>
    <nav class="bank-nav" aria-label="Navegación ACM">
      <a class="portal-nav-link" href="<?php echo conciliacion_septiembre_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_septiembre_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Períodos ACM</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_septiembre_esc($concretoUrl); ?>"><i class="fas fa-cube" aria-hidden="true"></i> Concreto</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_septiembre_esc($agregadosUrl); ?>"><i class="fas fa-layer-group" aria-hidden="true"></i> Agregados</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_septiembre_esc($asfaltoUrl); ?>"><i class="fas fa-road" aria-hidden="true"></i> Asfalto</a>
      <a class="btn-return-group4" href="<?php echo conciliacion_septiembre_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo conciliacion_septiembre_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page bank-page">
  <section class="bank-hero">
    <span class="badge badge-light">ACM · Septiembre 2026</span>
    <h1>Conciliación de ingresos bancarios</h1>
    <p>Compara los ingresos de BANCOS SEPTIEMBRE 2026 con los estados disponibles de Banesco, Banplus, Bancamiga, Plaza y Venezuela.</p>
  </section>

  <?php if ($errorConciliacion !== ''): ?>
  <div class="alert alert-danger" role="alert"><strong>No se pudo completar la conciliación.</strong><div><?php echo conciliacion_septiembre_esc($errorConciliacion); ?></div></div>
  <?php else: ?>
  <p class="bank-note"><strong>Criterio:</strong> el cruce considera créditos por fecha, monto y referencia; también reconoce depósitos agrupados. Para 100% Banco se comparan los ingresos contra débitos exactos de los otros estados, priorizando el mismo día. Cuando hay varios egresos del mismo importe y fecha, se asignan una sola vez a ingresos distintos; no se reutiliza un egreso. El margen de hasta tres días naturales se usa solo para cruces únicos. Si no hay suficientes egresos para los ingresos candidatos, el caso restante queda pendiente.</p>
  <p class="bank-note"><strong>Alcance:</strong> no se adjuntó el estado de cuenta de 100% Banco; las partidas con egreso en otro banco se validan con ese soporte y las restantes se marcan coincidentes por revisión del usuario, quien confirmó que son transferencias internas entre cuentas de 100% Banco. La pestaña ZELLE-EFEC está expresada en dólares y no se incluye en los totales en bolívares.</p>
  <p class="bank-note"><strong>Comprobantes de septiembre:</strong> las fotos 1–5 respaldan los ingresos del 28/09 de Venezuela · Linda y Venezuela · JV; las fotos 6–7 respaldan Provincial · Andrea, fila 3. Las filas 2 y 4 de Provincial se excluyeron de este apartado por indicación del usuario. La foto 8 confirma el crédito de Venezuela del 23/09; se conserva la diferencia de Bs. 0,01 entre el comprobante y el libro para revisión.</p>
  <p class="bank-note"><strong>Validación Banplus:</strong> el PDF presenta fechas y descripciones partidas entre líneas. La extracción reconoce esos fragmentos y valida que los débitos y créditos netos reproduzcan los saldos inicial y final del estado.</p>
  <p class="bank-note"><strong>Cruces Banplus confirmados:</strong> los ingresos del 10/09 por Bs. 74.251.434,41 y Bs. 68.294.834,84 se aceptan como recibidos y se incluyen en los créditos conciliados.</p>
  <p class="bank-note"><strong>Plaza:</strong> el soporte confirma Bs. 7.142,43 de intereses el 30/09; el libro los registra el 28/09. Se vinculan para revisar la diferencia de fecha, sin tratarlos como dos ingresos distintos.</p>

  <form class="bank-filters" method="get" action="conciliacion_bancos_septiembre.php">
    <div>
      <label for="filtro-banco">Banco / cuenta</label>
      <select class="form-control" id="filtro-banco" name="banco">
        <option value="todos"<?php echo $bancoSeleccionado === 'todos' ? ' selected' : ''; ?>>Todos</option>
        <?php foreach ($configuraciones as $clave => $configuracion): ?>
        <option value="<?php echo conciliacion_septiembre_esc($clave); ?>"<?php echo $bancoSeleccionado === $clave ? ' selected' : ''; ?>><?php echo conciliacion_septiembre_esc($configuracion['nombre']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="filtro-estado">Estado de conciliación</label>
      <select class="form-control" id="filtro-estado" name="estado">
        <option value="todos"<?php echo $estadoSeleccionado === 'todos' ? ' selected' : ''; ?>>Todos</option>
        <option value="coincide"<?php echo $estadoSeleccionado === 'coincide' ? ' selected' : ''; ?>>Coincide</option>
        <option value="coincide_revision_usuario"<?php echo $estadoSeleccionado === 'coincide_revision_usuario' ? ' selected' : ''; ?>>Coincide (revisión del usuario)</option>
        <option value="coincide_comprobante"<?php echo $estadoSeleccionado === 'coincide_comprobante' ? ' selected' : ''; ?>>Coincide (comprobante)</option>
        <option value="coincide_agrupado"<?php echo $estadoSeleccionado === 'coincide_agrupado' ? ' selected' : ''; ?>>Coincide agrupado</option>
        <option value="revisar_referencia"<?php echo $estadoSeleccionado === 'revisar_referencia' ? ' selected' : ''; ?>>Revisar referencia</option>
        <option value="revisar_monto"<?php echo $estadoSeleccionado === 'revisar_monto' ? ' selected' : ''; ?>>Revisar diferencia de monto</option>
        <option value="revisar_fecha"<?php echo $estadoSeleccionado === 'revisar_fecha' ? ' selected' : ''; ?>>Revisar fecha</option>
        <option value="sin_egreso"<?php echo $estadoSeleccionado === 'sin_egreso' ? ' selected' : ''; ?>>Sin egreso coincidente</option>
        <option value="egreso_ambiguo"<?php echo $estadoSeleccionado === 'egreso_ambiguo' ? ' selected' : ''; ?>>Egreso ambiguo; revisar</option>
        <option value="solo_estado"<?php echo $estadoSeleccionado === 'solo_estado' ? ' selected' : ''; ?>>Solo en el estado</option>
        <option value="solo_libro"<?php echo $estadoSeleccionado === 'solo_libro' ? ' selected' : ''; ?>>Solo en BANCOS SEPTIEMBRE</option>
        <option value="sin_estado"<?php echo $estadoSeleccionado === 'sin_estado' ? ' selected' : ''; ?>>Sin estado de cuenta</option>
        <option value="fuera_rango_visible"<?php echo $estadoSeleccionado === 'fuera_rango_visible' ? ' selected' : ''; ?>>Fuera del rango visible</option>
      </select>
    </div>
    <button class="btn btn-primary" type="submit"><i class="fas fa-filter" aria-hidden="true"></i> Filtrar</button>
  </form>

  <section class="bank-kpis" aria-label="Resumen general">
    <article class="bank-kpi"><div class="bank-kpi-label">Ingresos del libro comparables</div><div class="bank-kpi-value"><?php echo conciliacion_septiembre_bs($totalLibro); ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Créditos / egresos de soporte</div><div class="bank-kpi-value"><?php echo conciliacion_septiembre_bs($totalEstados); ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Diferencia neta</div><div class="bank-kpi-value"><?php echo conciliacion_septiembre_bs($diferenciaTotal); ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Movimientos relacionados</div><div class="bank-kpi-value"><?php echo (int) $totalCoincidente; ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Montos / fechas por revisar</div><div class="bank-kpi-value"><?php echo (int) $totalRevisionMonto; ?> / <?php echo (int) $totalRevisionFecha; ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Pendientes / referencias por revisar</div><div class="bank-kpi-value"><?php echo (int) $totalPendiente; ?> / <?php echo (int) $totalRevisionReferencia; ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Fuera del rango visible</div><div class="bank-kpi-value"><?php echo (int) $totalFueraRango; ?></div></article>
  </section>

  <section class="bank-panel" aria-labelledby="bank-summary-title">
    <h2 id="bank-summary-title">Resumen por banco y cuenta</h2>
    <div class="bank-table-wrap">
      <table class="table table-bordered bank-table">
        <caption class="sr-only">Totales registrados y créditos o egresos de soporte por banco o cuenta.</caption>
        <thead><tr><th scope="col">Banco / cuenta</th><th scope="col">Fechas con movimientos visibles</th><th scope="col">Ingresos del libro</th><th scope="col">Créditos / egresos comprobados</th><th scope="col">Diferencia</th><th scope="col">Relacionados</th><th scope="col">Monto / fecha por revisar</th><th scope="col">Pendientes dentro del rango</th><th scope="col">Sin estado</th><th scope="col">Fuera del rango</th></tr></thead>
        <tbody>
          <?php foreach ($resumenes as $clave => $resumen): ?>
          <?php if ($bancoSeleccionado !== 'todos' && $bancoSeleccionado !== $clave) { continue; } ?>
          <tr>
            <th scope="row"><?php echo conciliacion_septiembre_esc($resumen['nombre']); ?></th>
            <td><?php echo $resumen['desde'] === '' ? '—' : conciliacion_septiembre_fecha($resumen['desde']) . '–' . conciliacion_septiembre_fecha($resumen['hasta']); ?></td>
            <td><?php echo conciliacion_septiembre_bs($resumen['total_libro_completo']); ?> <small>(<?php echo (int) $resumen['movimientos_libro']; ?>)</small></td>
            <td><?php echo $resumen['total_estado'] === null ? '—' : conciliacion_septiembre_bs($resumen['total_estado']) . ' (' . (int) $resumen['creditos_estado'] . ')'; ?></td>
            <td><?php echo $resumen['diferencia'] === null ? '—' : conciliacion_septiembre_bs($resumen['diferencia']); ?></td>
            <td><?php echo (int) $resumen['coincidentes']; ?></td>
            <td><?php echo (int) $resumen['montos_revision']; ?> / <?php echo (int) $resumen['fechas_revision']; ?></td>
            <td><?php echo (int) $resumen['pendientes']; ?></td>
            <td><?php echo (int) $resumen['sin_estado']; ?></td>
            <td><?php echo (int) $resumen['fuera_rango']; ?> <small>(<?php echo conciliacion_septiembre_bs($resumen['total_fuera_rango']); ?>)</small></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="bank-panel" aria-labelledby="bank-detail-title">
    <h2 id="bank-detail-title">Detalle de movimientos · <?php echo count($movimientos); ?></h2>
    <?php if (count($movimientos) === 0): ?>
    <div class="bank-empty">No hay movimientos para los filtros seleccionados.</div>
    <?php else: ?>
    <div class="bank-table-wrap">
      <table class="table table-bordered bank-table">
        <caption class="sr-only">Detalle de conciliación de septiembre por fecha, monto y referencia.</caption>
        <thead><tr><th scope="col">Banco / cuenta</th><th scope="col">Estado</th><th scope="col">Fecha libro</th><th scope="col">Fecha estado</th><th scope="col">Ingreso en el libro</th><th scope="col">Crédito / egreso de soporte</th><th scope="col">Detalle</th><th scope="col">Referencia y fila del libro</th></tr></thead>
        <tbody>
          <?php foreach ($movimientos as $movimiento): ?>
          <?php
            $claseEstado = in_array($movimiento['estado'], array('coincide', 'coincide_revision_usuario', 'coincide_comprobante', 'coincide_agrupado'), true)
                ? 'matched'
                : (in_array($movimiento['estado'], array('solo_estado', 'solo_libro', 'sin_egreso'), true)
                    ? 'missing'
                    : ($movimiento['estado'] === 'sin_estado' ? 'pending' : 'review'));
          ?>
          <tr>
            <td><?php echo conciliacion_septiembre_esc($movimiento['banco']); ?></td>
            <td><span class="bank-status bank-status--<?php echo conciliacion_septiembre_esc($claseEstado); ?>"><?php echo conciliacion_septiembre_esc(conciliacion_septiembre_estado_nombre($movimiento['estado'])); ?></span></td>
            <td><?php echo conciliacion_septiembre_esc(conciliacion_septiembre_fecha(isset($movimiento['fecha_libro']) ? $movimiento['fecha_libro'] : $movimiento['fecha'])); ?></td>
            <td><?php echo conciliacion_septiembre_esc(conciliacion_septiembre_fecha(isset($movimiento['fecha_estado']) ? $movimiento['fecha_estado'] : '')); ?></td>
            <td><?php echo $movimiento['monto_libro'] === null ? '&mdash;' : conciliacion_septiembre_bs($movimiento['monto_libro']); ?></td>
            <td><?php echo $movimiento['monto_estado'] === null ? '&mdash;' : conciliacion_septiembre_bs($movimiento['monto_estado']); ?></td>
            <td class="bank-detail">
              <?php if ($movimiento['descripcion_libro'] !== ''): ?><strong><?php echo conciliacion_septiembre_esc($movimiento['tipo'] !== '' ? $movimiento['tipo'] : 'Registro del libro'); ?></strong><?php if ($movimiento['cliente'] !== ''): ?> · <?php echo conciliacion_septiembre_esc($movimiento['cliente']); ?><?php endif; ?><small><?php echo conciliacion_septiembre_esc($movimiento['descripcion_libro']); ?></small><?php endif; ?>
              <?php if ($movimiento['descripcion_estado'] !== ''): ?><small><?php echo conciliacion_septiembre_esc($movimiento['descripcion_estado']); ?></small><?php endif; ?>
            </td>
            <td class="bank-detail">
              <?php if ($movimiento['referencia_libro'] !== ''): ?>Libro: <?php echo conciliacion_septiembre_esc($movimiento['referencia_libro']); ?><?php endif; ?>
              <?php if ($movimiento['referencia_estado'] !== ''): ?><small>Estado: <?php echo conciliacion_septiembre_esc($movimiento['referencia_estado']); ?></small><?php endif; ?>
              <?php if ($movimiento['fila_libro'] !== null && $movimiento['fila_libro'] !== ''): ?><small>Fila(s) del libro: <?php echo conciliacion_septiembre_esc($movimiento['fila_libro']); ?></small><?php endif; ?>
              <?php if ($movimiento['referencia_libro'] === '' && $movimiento['referencia_estado'] === ''): ?>&mdash;<?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</main>

<footer class="bank-footer"><div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> · Conciliación de ingresos según documentos de septiembre de 2026.</p></div></footer>
</body>
</html>
