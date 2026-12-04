<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';

$sesion = new sesion();
$sesion->sesion();

$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/gastos_dashboard.php');
    exit;
}

$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';
$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$concretoUrl = $esAdministrador ? 'acm_dashboard.php' : '../views_usuario/acm_dashboard.php';
$agregadosUrl = $esAdministrador ? 'agregados_dashboard.php' : '../views_usuario/agregados_dashboard.php';
$asfaltoUrl = $esAdministrador ? 'asfalto_dashboard.php' : '../views_usuario/asfalto_dashboard.php';
$rutaPrivada = __DIR__ . '/../storage/private/gastos/';
$fuenteGastos = 'RELACION GASTOS PARA ENTREGAR SEMESTRE II 2026 BS.xlsx';
$fuenteNomina = 'RELACION DE SUELDOS Y SALARIOS SEMESTRE II AÑOS 2026.xlsx';
$fuenteClasificacionGlobal = 'RESUMEN SEMESTRE II GLOBAL 2026.xlsx';
$hojaClasificacionGlobal = 'RESUMEN SEMESTRE22026BS NOV';
$errorGastos = '';
$errorNomina = '';
$errorClasificacionGlobal = '';
$errorGastosOperativosPlanta = '';
$semanas = array();
$categoriasGastos = array();
$movimientosFinancieros = array();
$clasificacionGastosGlobal = array();
$clasificacionMovimientosGlobal = array();
$clasificacionNominaGlobal = array();
$gastosOperativosPlanta = array();
$totalClasificacionGastosGlobal = 0.0;
$totalClasificacionMovimientosGlobal = 0.0;
$totalClasificacionNominaGlobal = 0.0;
$totalGastosOperativosPlanta = 0.0;
$cantidadFilasObrasOmitidas = 0;
$totalCategorias = null;
$totalGastosReportado = null;
$otrosMovimientos = null;
$nominaDetalleGastos = null;
$nominaSemestral = null;
$componentesNomina = array();
$nominaDetalleAgrupado = array();
$nominaDetalleResumen = array();
$nominaDetalleIndividual = array();
$filtroDesde = isset($_GET['desde']) ? trim((string) $_GET['desde']) : '2026-05-11';
$filtroHasta = isset($_GET['hasta']) ? trim((string) $_GET['hasta']) : '2026-11-10';
$filtroDesde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $filtroDesde) ? $filtroDesde : '2026-05-11';
$filtroHasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $filtroHasta) ? $filtroHasta : '2026-11-10';
if ($filtroDesde > $filtroHasta) {
    $valorTemporal = $filtroDesde;
    $filtroDesde = $filtroHasta;
    $filtroHasta = $valorTemporal;
}

function gastos_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function gastos_clave_categoria($value)
{
    $normalizado = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $value);
    if ($normalizado === false) {
        $normalizado = (string) $value;
    }

    return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($normalizado)));
}

function gastos_bs($value, $decimales = 2)
{
    return 'Bs. ' . number_format((float) $value, $decimales, ',', '.');
}

function gastos_dolar($value, $decimales = 2)
{
    return '$ ' . number_format((float) $value, $decimales, ',', '.');
}

function gastos_num($value, $decimales = 2)
{
    return number_format((float) $value, $decimales, ',', '.');
}

function gastos_valor_numerico($hoja, $celda)
{
    $valor = $hoja->getCell($celda)->getCalculatedValue();
    if (!is_numeric($valor)) {
        throw new RuntimeException('El valor de ' . $celda . ' no es numérico.');
    }

    return (float) $valor;
}

function gastos_valor_numerico_o_cero($hoja, $celda)
{
    $valor = $hoja->getCell($celda)->getCalculatedValue();
    if ($valor === null || (is_string($valor) && trim($valor) === '')) {
        return 0.0;
    }
    if (!is_numeric($valor)) {
        throw new RuntimeException('El valor de ' . $celda . ' no es numérico.');
    }

    return (float) $valor;
}

function gastos_fila_marcada_en_rojo($hoja, $fila, $columnas)
{
    foreach ($columnas as $columna) {
        $celda = $hoja->getCell($columna . $fila);
        $colorFondo = strtoupper((string) $celda->getStyle()->getFill()->getStartColor()->getARGB());
        $colorTexto = strtoupper((string) $celda->getStyle()->getFont()->getColor()->getARGB());
        if ($colorFondo === 'FFFF0000' || $colorTexto === 'FFFF0000') {
            return true;
        }
    }

    return false;
}

function gastos_cargar_libro($ruta, $hojaNombre = null, $cargarEstilos = false)
{
    if (!is_file($ruta)) {
        throw new RuntimeException('No se encontró el documento privado requerido.');
    }

    $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
    $lector->setReadDataOnly(!$cargarEstilos);
    $libro = $lector->load($ruta);
    $hoja = $hojaNombre === null ? $libro->getSheet(0) : $libro->getSheetByName($hojaNombre);
    if ($hoja === null) {
        throw new RuntimeException('El documento no contiene la hoja esperada.');
    }

    return $hoja;
}

function gastos_semana_rango($periodo)
{
    $partes = preg_split('/-/', trim((string) $periodo));
    if (count($partes) !== 4) {
        return null;
    }

    $inicio = '2026-' . str_pad($partes[1], 2, '0', STR_PAD_LEFT) . '-' . str_pad($partes[0], 2, '0', STR_PAD_LEFT);
    $fin = '2026-' . str_pad($partes[3], 2, '0', STR_PAD_LEFT) . '-' . str_pad($partes[2], 2, '0', STR_PAD_LEFT);

    return array('inicio' => $inicio, 'fin' => $fin);
}

try {
    $hojaGastos = gastos_cargar_libro($rutaPrivada . $fuenteGastos, 'RESUMEN');
    $totalCategorias = gastos_valor_numerico($hojaGastos, 'AB104');
    $totalGastosReportado = gastos_valor_numerico($hojaGastos, 'AB118');
    if ($totalCategorias <= 0 || $totalGastosReportado < $totalCategorias) {
        throw new RuntimeException('Los totales reportados de gastos no tienen una relación válida.');
    }
    $otrosMovimientos = gastos_valor_numerico($hojaGastos, 'AB116');
    if (abs($totalGastosReportado - ($totalCategorias + $otrosMovimientos)) > 0.01) {
        throw new RuntimeException('El total reportado no coincide con el subtotal de categorías y los movimientos complementarios.');
    }

    for ($fila = 106; $fila <= 115; $fila++) {
        $nombreMovimiento = trim((string) $hojaGastos->getCell('A' . $fila)->getCalculatedValue());
        if ($nombreMovimiento === '') {
            throw new RuntimeException('Falta el nombre de un movimiento complementario en la fila ' . $fila . '.');
        }
        $movimientosFinancieros[] = array(
            'fila' => $fila,
            'nombre' => $nombreMovimiento,
            'total' => gastos_valor_numerico($hojaGastos, 'AB' . $fila),
            'semanales' => array()
        );
    }

    $sumaSemanalCategorias = 0.0;
    $sumaSemanalTotal = 0.0;
    $sumaSemanalMovimientos = 0.0;
    for ($columna = 2; $columna <= 27; $columna++) {
        $letra = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columna);
        $periodo = trim((string) $hojaGastos->getCell($letra . '1')->getCalculatedValue());
        $semana = trim((string) $hojaGastos->getCell($letra . '2')->getCalculatedValue());
        if ($periodo === '' || $semana === '') {
            throw new RuntimeException('Falta el período de una de las semanas del informe de gastos.');
        }
        $montoCategorias = gastos_valor_numerico($hojaGastos, $letra . '104');
        $montoTotal = gastos_valor_numerico($hojaGastos, $letra . '118');
        $montoOtrosMovimientos = gastos_valor_numerico($hojaGastos, $letra . '116');
        $sumaMovimientosSemana = 0.0;
        foreach ($movimientosFinancieros as &$movimiento) {
            $montoMovimiento = gastos_valor_numerico_o_cero($hojaGastos, $letra . $movimiento['fila']);
            $movimiento['semanales'][] = $montoMovimiento;
            $sumaMovimientosSemana += $montoMovimiento;
        }
        unset($movimiento);
        if (abs($sumaMovimientosSemana - $montoOtrosMovimientos) > 0.01) {
            throw new RuntimeException('El desglose de movimientos complementarios no coincide en ' . $semana . '.');
        }
        if (abs($montoTotal - ($montoCategorias + $montoOtrosMovimientos)) > 0.01) {
            throw new RuntimeException('El total reportado no concilia en ' . $semana . '.');
        }
        $semanas[] = array(
            'periodo' => $periodo,
            'semana' => $semana,
            'categorias' => $montoCategorias,
            'movimientos' => $montoOtrosMovimientos,
            'total' => $montoTotal
        );
        $sumaSemanalCategorias += $montoCategorias;
        $sumaSemanalTotal += $montoTotal;
        $sumaSemanalMovimientos += $montoOtrosMovimientos;
    }
    if (abs($sumaSemanalCategorias - $totalCategorias) > 0.01) {
        throw new RuntimeException('La suma semanal del detalle no coincide con la fila TOTALES.');
    }
    if (abs($sumaSemanalTotal - $totalGastosReportado) > 0.01) {
        throw new RuntimeException('La suma semanal no coincide con la fila TOTAL GASTOS.');
    }
    if (abs($sumaSemanalMovimientos - $otrosMovimientos) > 0.01) {
        throw new RuntimeException('La suma semanal de movimientos no coincide con el total complementario del informe.');
    }
    foreach ($movimientosFinancieros as $movimiento) {
        if (abs(array_sum($movimiento['semanales']) - $movimiento['total']) > 0.01) {
            throw new RuntimeException('La suma semanal de ' . $movimiento['nombre'] . ' no coincide con su total semestral.');
        }
    }
    usort($movimientosFinancieros, function ($a, $b) {
        return $b['total'] <=> $a['total'];
    });

    for ($fila = 3; $fila <= 103; $fila++) {
        $nombre = trim((string) $hojaGastos->getCell('A' . $fila)->getCalculatedValue());
        $monto = gastos_valor_numerico($hojaGastos, 'AB' . $fila);
        if ($nombre !== '' && $monto > 0) {
            $categoriasGastos[] = array('nombre' => $nombre, 'monto' => $monto);
        }
    }
    usort($categoriasGastos, function ($a, $b) {
        return $b['monto'] <=> $a['monto'];
    });
    $categoriasGastos = array_slice($categoriasGastos, 0, 10);
} catch (Throwable $e) {
    $errorGastos = $e->getMessage();
    $semanas = array();
    $categoriasGastos = array();
    $movimientosFinancieros = array();
    $totalCategorias = null;
    $totalGastosReportado = null;
    $otrosMovimientos = null;
}

$semanasFiltradas = array();
$indicesSemanalesFiltrados = array();
foreach ($semanas as $indice => $semana) {
    $rangoSemana = gastos_semana_rango($semana['periodo']);
    if ($rangoSemana === null) {
        continue;
    }
    if ($rangoSemana['fin'] >= $filtroDesde && $rangoSemana['inicio'] <= $filtroHasta) {
        $semanasFiltradas[] = $semana;
        $indicesSemanalesFiltrados[] = $indice;
    }
}

$totalCategoriasFiltrado = 0.0;
$totalGastosFiltrado = 0.0;
$otrosMovimientosFiltrado = 0.0;
foreach ($semanasFiltradas as $semana) {
    $totalCategoriasFiltrado += (float) $semana['categorias'];
    $totalGastosFiltrado += (float) $semana['total'];
    $otrosMovimientosFiltrado += (float) $semana['movimientos'];
}

if ($errorGastos === '' && count($indicesSemanalesFiltrados) > 0) {
    $categoriasGastos = array();
    $hojaGastosFiltro = gastos_cargar_libro($rutaPrivada . $fuenteGastos, 'RESUMEN');
    for ($fila = 3; $fila <= 103; $fila++) {
        $nombre = trim((string) $hojaGastosFiltro->getCell('A' . $fila)->getCalculatedValue());
        if ($nombre === '') {
            continue;
        }
        $monto = 0.0;
        foreach ($indicesSemanalesFiltrados as $indiceSemana) {
            $columna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($indiceSemana + 2);
            $monto += gastos_valor_numerico_o_cero($hojaGastosFiltro, $columna . $fila);
        }
        if ($monto > 0) {
            $categoriasGastos[] = array('nombre' => $nombre, 'monto' => $monto);
        }
    }
    usort($categoriasGastos, function ($a, $b) {
        return $b['monto'] <=> $a['monto'];
    });
    $categoriasGastos = array_slice($categoriasGastos, 0, 10);

    foreach ($movimientosFinancieros as &$movimiento) {
        $semanalesFiltrados = array();
        foreach ($indicesSemanalesFiltrados as $indiceSemana) {
            $semanalesFiltrados[] = isset($movimiento['semanales'][$indiceSemana])
                ? (float) $movimiento['semanales'][$indiceSemana]
                : 0.0;
        }
        $movimiento['semanales'] = $semanalesFiltrados;
        $movimiento['total'] = array_sum($semanalesFiltrados);
    }
    unset($movimiento);
    usort($movimientosFinancieros, function ($a, $b) {
        return $b['total'] <=> $a['total'];
    });
} elseif ($errorGastos === '') {
    $totalCategoriasFiltrado = 0.0;
    $totalGastosFiltrado = 0.0;
    $otrosMovimientosFiltrado = 0.0;
    $categoriasGastos = array();
    foreach ($movimientosFinancieros as &$movimiento) {
        $movimiento['semanales'] = array();
        $movimiento['total'] = 0.0;
    }
    unset($movimiento);
}

try {
    $hojaClasificacion = gastos_cargar_libro(
        $rutaPrivada . $fuenteClasificacionGlobal,
        $hojaClasificacionGlobal,
        true
    );
    $hojaGastosClasificacion = gastos_cargar_libro($rutaPrivada . $fuenteGastos, 'RESUMEN');
    $aliasCategorias = array(
        gastos_clave_categoria('SERVCV SEMESTRE I 2026') => gastos_clave_categoria('SERVCV SEMESTRE II 2026'),
        gastos_clave_categoria('ZAPATA TRANSERVICE SEMESTRE I 2026') => gastos_clave_categoria('ZAPATA TRANSERVICE SEMESTRE II 2026')
    );
    $categoriasBase = array();
    $clavesCategoriasOmitidas = array();
    for ($fila = 138; $fila <= 233; $fila++) {
        if (gastos_fila_marcada_en_rojo($hojaClasificacion, $fila, array('A', 'B', 'C'))) {
            $cantidadFilasObrasOmitidas++;
            $nombreOmitido = trim((string) $hojaClasificacion->getCell('A' . $fila)->getValue());
            if ($nombreOmitido !== '') {
                $clavesCategoriasOmitidas[gastos_clave_categoria($nombreOmitido)] = true;
            }
            continue;
        }

        $nombre = trim((string) $hojaClasificacion->getCell('A' . $fila)->getValue());
        if ($nombre === '') {
            continue;
        }

        $clave = gastos_clave_categoria($nombre);
        $claveFuente = isset($aliasCategorias[$clave]) ? $aliasCategorias[$clave] : $clave;
        $categoriasBase[] = array(
            'nombre' => $nombre,
            'claveFuente' => $claveFuente,
            'mostrarNombreFuente' => isset($aliasCategorias[$clave])
        );
    }

    $gastosPorCategoriaFuente = array();
    for ($fila = 3; $fila <= 103; $fila++) {
        $nombre = trim((string) $hojaGastosClasificacion->getCell('A' . $fila)->getCalculatedValue());
        if ($nombre === '') {
            continue;
        }

        $clave = gastos_clave_categoria($nombre);
        if (!isset($gastosPorCategoriaFuente[$clave])) {
            $gastosPorCategoriaFuente[$clave] = array(
                'nombre' => $nombre,
                'monto' => 0.0,
                'filas' => array()
            );
        }
        $gastosPorCategoriaFuente[$clave]['monto'] += gastos_valor_numerico_o_cero($hojaGastosClasificacion, 'AB' . $fila);
        $gastosPorCategoriaFuente[$clave]['filas'][] = $fila;
    }

    $categoriasIncluidasFuente = array();
    foreach ($categoriasBase as $categoriaBase) {
        $claveFuente = $categoriaBase['claveFuente'];
        if (!isset($gastosPorCategoriaFuente[$claveFuente])) {
            throw new RuntimeException('No se encontró la categoría "' . $categoriaBase['nombre'] . '" en el informe de gastos.');
        }

        $categoriaFuente = $gastosPorCategoriaFuente[$claveFuente];
        $clasificacionGastosGlobal[] = array(
            'nombre' => $categoriaBase['mostrarNombreFuente'] ? $categoriaFuente['nombre'] : $categoriaBase['nombre'],
            'monto' => $categoriaFuente['monto'],
            'filas' => $categoriaFuente['filas']
        );
        $categoriasIncluidasFuente[$claveFuente] = true;
    }
    foreach ($gastosPorCategoriaFuente as $clave => $categoriaFuente) {
        if (isset($categoriasIncluidasFuente[$clave]) || isset($clavesCategoriasOmitidas[$clave])) {
            continue;
        }
        $clasificacionGastosGlobal[] = array(
            'nombre' => $categoriaFuente['nombre'],
            'monto' => $categoriaFuente['monto'],
            'filas' => $categoriaFuente['filas']
        );
    }

    $totalFuenteGastos = gastos_valor_numerico($hojaGastosClasificacion, 'AB104');
    if (abs(array_sum(array_column($gastosPorCategoriaFuente, 'monto')) - $totalFuenteGastos) > 0.01) {
        throw new RuntimeException('Las categorías del informe de gastos no concilian con su total.');
    }
    $totalCategoriasOmitidas = 0.0;
    foreach ($clavesCategoriasOmitidas as $clave => $omitida) {
        if (isset($gastosPorCategoriaFuente[$clave])) {
            $totalCategoriasOmitidas += $gastosPorCategoriaFuente[$clave]['monto'];
        }
    }
    if (abs(array_sum(array_column($clasificacionGastosGlobal, 'monto')) - ($totalFuenteGastos - $totalCategoriasOmitidas)) > 0.01) {
        throw new RuntimeException('La clasificación de gastos no concilia con el informe fuente y las filas rojas excluidas.');
    }
    usort($clasificacionGastosGlobal, function ($a, $b) {
        return $b['monto'] <=> $a['monto'];
    });
    $totalClasificacionGastosGlobal = array_sum(array_column($clasificacionGastosGlobal, 'monto'));
    foreach ($clasificacionGastosGlobal as &$categoria) {
        $categoria['share'] = $totalClasificacionGastosGlobal > 0
            ? round(($categoria['monto'] / $totalClasificacionGastosGlobal) * 100, 2)
            : 0;
    }
    unset($categoria);

    $movimientosPorFuente = array();
    for ($fila = 106; $fila <= 115; $fila++) {
        $nombre = trim((string) $hojaGastosClasificacion->getCell('A' . $fila)->getCalculatedValue());
        if ($nombre === '') {
            throw new RuntimeException('Falta el nombre de un movimiento en la fila ' . $fila . ' del informe de gastos.');
        }
        $movimientosPorFuente[gastos_clave_categoria($nombre)] = array(
            'nombre' => $nombre,
            'monto' => gastos_valor_numerico_o_cero($hojaGastosClasificacion, 'AB' . $fila),
            'fila' => $fila
        );
    }
    $movimientosIncluidosFuente = array();
    for ($fila = 236; $fila <= 245; $fila++) {
        $nombre = trim((string) $hojaClasificacion->getCell('A' . $fila)->getValue());
        if ($nombre === '') {
            throw new RuntimeException('Falta el nombre de un movimiento en la fila ' . $fila . ' del bloque global.');
        }
        $clave = gastos_clave_categoria($nombre);
        if (!isset($movimientosPorFuente[$clave])) {
            throw new RuntimeException('No se encontró el movimiento "' . $nombre . '" en el informe de gastos.');
        }
        $clasificacionMovimientosGlobal[] = array(
            'nombre' => $movimientosPorFuente[$clave]['nombre'],
            'monto' => $movimientosPorFuente[$clave]['monto'],
            'fila' => $movimientosPorFuente[$clave]['fila']
        );
        $movimientosIncluidosFuente[$clave] = true;
    }
    foreach ($movimientosPorFuente as $clave => $movimientoFuente) {
        if (isset($movimientosIncluidosFuente[$clave])) {
            continue;
        }
        $clasificacionMovimientosGlobal[] = $movimientoFuente;
    }
    usort($clasificacionMovimientosGlobal, function ($a, $b) {
        return $b['monto'] <=> $a['monto'];
    });
    $totalClasificacionMovimientosGlobal = array_sum(array_column($clasificacionMovimientosGlobal, 'monto'));
    if (abs($totalClasificacionMovimientosGlobal - gastos_valor_numerico($hojaGastosClasificacion, 'AB116')) > 0.01) {
        throw new RuntimeException('Los movimientos clasificados no concilian con el informe de gastos.');
    }
    foreach ($clasificacionMovimientosGlobal as &$movimientoGlobal) {
        $movimientoGlobal['share'] = $totalClasificacionMovimientosGlobal > 0
            ? round(($movimientoGlobal['monto'] / $totalClasificacionMovimientosGlobal) * 100, 2)
            : 0;
    }
    unset($movimientoGlobal);

    $hojaNominaClasificacion = gastos_cargar_libro($rutaPrivada . $fuenteNomina);
    $gruposNominaGlobal = array(
        'Bonos de asistencia' => array('monto' => 0.0, 'detalles' => array()),
        'Bonos de guerra económica' => array('monto' => 0.0, 'detalles' => array()),
        'Cestatickets' => array('monto' => 0.0, 'detalles' => array()),
        'Honorarios' => array('monto' => 0.0, 'detalles' => array()),
        'Nómina' => array('monto' => 0.0, 'detalles' => array()),
        'Bonificación escolar' => array('monto' => 0.0, 'detalles' => array())
    );
    $rangosNominaGlobal = array(
        array('inicio' => 3, 'fin' => 18, 'subtotal' => 19, 'grupo' => 'Nómina'),
        array('inicio' => 21, 'fin' => 29, 'subtotal' => 30, 'grupo' => 'Cestatickets'),
        array('inicio' => 32, 'fin' => 33, 'subtotal' => 34, 'grupo' => 'Honorarios'),
        array('inicio' => 36, 'fin' => 43, 'subtotal' => 44, 'grupo' => 'Bonos de guerra económica'),
        array('inicio' => 46, 'fin' => 51, 'subtotal' => 52, 'grupo' => 'Bonos de asistencia'),
        array('inicio' => 54, 'fin' => 60, 'subtotal' => 61, 'grupo' => 'Bonificación escolar')
    );
    foreach ($rangosNominaGlobal as $rango) {
        $subtotalRango = 0.0;
        for ($fila = $rango['inicio']; $fila <= $rango['fin']; $fila++) {
            $nombre = trim((string) $hojaNominaClasificacion->getCell('A' . $fila)->getCalculatedValue());
            $valor = $hojaNominaClasificacion->getCell('B' . $fila)->getCalculatedValue();
            if ($nombre === '' && ($valor === null || (is_string($valor) && trim($valor) === ''))) {
                continue;
            }
            if ($nombre === '') {
                throw new RuntimeException('Hay un importe de nómina sin concepto en la fila ' . $fila . '.');
            }

            $monto = gastos_valor_numerico_o_cero($hojaNominaClasificacion, 'B' . $fila);
            $subtotalRango += $monto;
            $gruposNominaGlobal[$rango['grupo']]['monto'] += $monto;
            $gruposNominaGlobal[$rango['grupo']]['detalles'][] = array(
                'nombre' => $nombre,
                'monto' => $monto,
                'fila' => $fila
            );
        }
        if (abs($subtotalRango - gastos_valor_numerico($hojaNominaClasificacion, 'B' . $rango['subtotal'])) > 0.01) {
            throw new RuntimeException('El desglose de ' . $rango['grupo'] . ' no concilia con su subtotal en el informe de nómina.');
        }
    }
    if (abs(array_sum(array_column($gruposNominaGlobal, 'monto')) - gastos_valor_numerico($hojaNominaClasificacion, 'B62')) > 0.01) {
        throw new RuntimeException('La clasificación de nómina no concilia con el total del informe fuente.');
    }
    foreach ($gruposNominaGlobal as $nombre => $grupo) {
        $clasificacionNominaGlobal[] = array(
            'nombre' => $nombre,
            'monto' => $grupo['monto'],
            'share' => 0,
            'detalles' => $grupo['detalles']
        );
        $totalClasificacionNominaGlobal += $grupo['monto'];
    }
    foreach ($clasificacionNominaGlobal as &$grupoNomina) {
        $grupoNomina['share'] = $totalClasificacionNominaGlobal > 0
            ? round(($grupoNomina['monto'] / $totalClasificacionNominaGlobal) * 100, 2)
            : 0;
        foreach ($grupoNomina['detalles'] as &$detalleNomina) {
            $detalleNomina['share'] = $grupoNomina['monto'] > 0
                ? round(($detalleNomina['monto'] / $grupoNomina['monto']) * 100, 2)
                : 0;
        }
        unset($detalleNomina);
    }
    unset($grupoNomina);
} catch (Throwable $e) {
    $errorClasificacionGlobal = $e->getMessage();
    $clasificacionGastosGlobal = array();
    $clasificacionMovimientosGlobal = array();
    $clasificacionNominaGlobal = array();
    $totalClasificacionGastosGlobal = 0.0;
    $totalClasificacionMovimientosGlobal = 0.0;
    $totalClasificacionNominaGlobal = 0.0;
}

try {
    $hojaGastosOperativosPlanta = isset($hojaClasificacion)
        ? $hojaClasificacion
        : gastos_cargar_libro($rutaPrivada . $fuenteClasificacionGlobal, $hojaClasificacionGlobal, true);
    $sumaGastosOperativosPlanta = 0.0;
    for ($fila = 38; $fila <= 52; $fila++) {
        $nombre = trim((string) $hojaGastosOperativosPlanta->getCell('A' . $fila)->getValue());
        if ($nombre === '') {
            continue;
        }

        $celdaMonto = $hojaGastosOperativosPlanta->getCell('B' . $fila);
        $valorFuente = $celdaMonto->getValue();
        $formula = '';
        $monto = null;
        if (is_string($valorFuente) && isset($valorFuente[0]) && $valorFuente[0] === '=') {
            $formula = $valorFuente;
            $valorCalculado = $celdaMonto->getCalculatedValue();
            if (!is_numeric($valorCalculado)) {
                throw new RuntimeException('La fórmula de B' . $fila . ' no produjo un importe numérico.');
            }
            $monto = (float) $valorCalculado;
        } elseif (is_numeric($valorFuente)) {
            $formula = 'Importe fijo';
            $monto = (float) $valorFuente;
        } elseif ($valorFuente !== null && trim((string) $valorFuente) !== '') {
            throw new RuntimeException('El valor de B' . $fila . ' no es una fórmula ni un importe numérico.');
        }

        if ($monto !== null) {
            $sumaGastosOperativosPlanta += $monto;
        }
        $gastosOperativosPlanta[] = array(
            'nombre' => $nombre,
            'monto' => $monto,
            'share' => 0.0,
            'formula' => $formula,
            'observacion' => trim((string) $hojaGastosOperativosPlanta->getCell('C' . $fila)->getValue()),
            'fila' => $fila
        );
    }

    $totalGastosOperativosPlanta = gastos_valor_numerico($hojaGastosOperativosPlanta, 'B53');
    if (abs($sumaGastosOperativosPlanta - $totalGastosOperativosPlanta) > 0.01) {
        throw new RuntimeException('Las fórmulas de gastos operativos de planta no concilian con el subtotal de B53.');
    }
    foreach ($gastosOperativosPlanta as &$gastoOperativoPlanta) {
        if ($gastoOperativoPlanta['monto'] !== null && $totalGastosOperativosPlanta > 0) {
            $gastoOperativoPlanta['share'] = round(($gastoOperativoPlanta['monto'] / $totalGastosOperativosPlanta) * 100, 2);
        }
    }
    unset($gastoOperativoPlanta);
} catch (Throwable $e) {
    $errorGastosOperativosPlanta = $e->getMessage();
    $gastosOperativosPlanta = array();
    $totalGastosOperativosPlanta = 0.0;
}

try {
    $hojaNomina = gastos_cargar_libro($rutaPrivada . $fuenteNomina);
    $filasComponentes = array(
        array('inicio' => 3, 'fin' => 18, 'fila' => 19, 'nombre' => 'Nóminas', 'prefijo' => 'NOMINA '),
        array('inicio' => 21, 'fin' => 29, 'fila' => 30, 'nombre' => 'Cestatickets', 'prefijo' => null),
        array('inicio' => 32, 'fin' => 33, 'fila' => 34, 'nombre' => 'Honorarios', 'prefijo' => null),
        array('inicio' => 36, 'fin' => 43, 'fila' => 44, 'nombre' => 'Complemento de bono de alimentación', 'prefijo' => 'BONO DE GUERRA '),
        array('inicio' => 46, 'fin' => 51, 'fila' => 52, 'nombre' => 'Bono de asistencia', 'prefijo' => 'BONO DE ASISTENCIA '),
        array('inicio' => 54, 'fin' => 60, 'fila' => 61, 'nombre' => 'Bonificación escolar', 'prefijo' => 'BONIFICACION ESCOLAR ')
    );
    foreach ($filasComponentes as $componente) {
        $componente['monto'] = gastos_valor_numerico($hojaNomina, 'B' . $componente['fila']);
        $componentesNomina[] = $componente;
        if ($componente['prefijo'] === null) {
            $nominaDetalleAgrupado[$componente['fila']] = array();
            $cantidadRegistros = 0;
            $montoRegistros = 0.0;
            $detalleIndividual = array();
            for ($fila = $componente['inicio']; $fila <= $componente['fin']; $fila++) {
                $etiqueta = trim((string) $hojaNomina->getCell('A' . $fila)->getCalculatedValue());
                $valorDetalle = $hojaNomina->getCell('B' . $fila)->getCalculatedValue();
                if ($etiqueta === '' && ($valorDetalle === null || $valorDetalle === '')) {
                    continue;
                }
                if (!is_numeric($valorDetalle)) {
                    throw new RuntimeException('No se pudo validar la cantidad de registros de ' . $componente['nombre'] . '.');
                }
                $cantidadRegistros++;
                $montoRegistros += (float) $valorDetalle;
                if ($esAdministrador) {
                    $detalleIndividual[] = array(
                        'descripcion' => $etiqueta !== '' ? $etiqueta : 'Registro ' . $cantidadRegistros,
                        'monto' => (float) $valorDetalle
                    );
                }
            }
            if ($cantidadRegistros === 0 || abs($montoRegistros - (float) $componente['monto']) > 0.01) {
                throw new RuntimeException('Los registros de ' . $componente['nombre'] . ' no concilian con su subtotal.');
            }
            $nominaDetalleResumen[$componente['fila']] = array(
                'cantidad' => $cantidadRegistros,
                'promedio' => $montoRegistros / $cantidadRegistros
            );
            $nominaDetalleIndividual[$componente['fila']] = $detalleIndividual;
            continue;
        }

        $detallePorArea = array();
        $detalleTotal = 0.0;
        for ($fila = $componente['inicio']; $fila <= $componente['fin']; $fila++) {
            $etiqueta = trim((string) $hojaNomina->getCell('A' . $fila)->getCalculatedValue());
            $valorDetalle = $hojaNomina->getCell('B' . $fila)->getCalculatedValue();
            if ($etiqueta === '' && ($valorDetalle === null || $valorDetalle === '')) {
                continue;
            }
            if (!is_numeric($valorDetalle)) {
                throw new RuntimeException('No se pudo validar un importe del desglose agrupado de ' . $componente['nombre'] . '.');
            }

            $montoDetalle = (float) $valorDetalle;
            $detalleTotal += $montoDetalle;
            if (stripos($etiqueta, $componente['prefijo']) !== 0) {
                continue;
            }

            $area = trim(substr($etiqueta, strlen($componente['prefijo'])));
            if ($area === '') {
                continue;
            }
            if (!isset($detallePorArea[$area])) {
                $detallePorArea[$area] = 0.0;
            }
            $detallePorArea[$area] += $montoDetalle;
        }

        $sumaPorArea = array_sum($detallePorArea);
        if (abs($detalleTotal - (float) $componente['monto']) > 0.01
            || abs($sumaPorArea - (float) $componente['monto']) > 0.01) {
            throw new RuntimeException('El desglose agrupado de ' . $componente['nombre'] . ' no concilia con su subtotal.');
        }
        arsort($detallePorArea);
        $nominaDetalleAgrupado[$componente['fila']] = $detallePorArea;
    }
    $nominaSemestral = gastos_valor_numerico($hojaNomina, 'B62');
    $sumaComponentesNomina = array_sum(array_column($componentesNomina, 'monto'));
    if (abs($sumaComponentesNomina - $nominaSemestral) > 0.01) {
        throw new RuntimeException('Los componentes agregados de nómina no coinciden con el total general.');
    }
    if ($errorGastos === '') {
        $hojaGastos = gastos_cargar_libro($rutaPrivada . $fuenteGastos, 'RESUMEN');
        $nominaDetalleGastos = gastos_valor_numerico($hojaGastos, 'AB84');
    }
} catch (Throwable $e) {
    $errorNomina = $e->getMessage();
    $nominaSemestral = null;
    $componentesNomina = array();
    $nominaDetalleAgrupado = array();
    $nominaDetalleResumen = array();
    $nominaDetalleIndividual = array();
    $nominaDetalleGastos = null;
}

$topCategorias = array_slice($categoriasGastos, 0, 10);
$semanasEtiquetas = array_map(function ($fila) {
    return $fila['semana'] . ' · ' . $fila['periodo'];
}, $semanasFiltradas);
$montosSemanalesCategorias = array_map(function ($fila) {
    return round($fila['categorias'], 2);
}, $semanasFiltradas);
$montosSemanalesTotal = array_map(function ($fila) {
    return round($fila['total'], 2);
}, $semanasFiltradas);
$movimientosLabels = array_column($movimientosFinancieros, 'nombre');
$movimientosTotales = array_map(function ($movimiento) {
    return round($movimiento['total'], 2);
}, $movimientosFinancieros);
$movimientosChartData = array();
foreach ($movimientosFinancieros as $movimiento) {
    $movimientosChartData[(string) $movimiento['fila']] = array(
        'nombre' => $movimiento['nombre'],
        'semanales' => array_map(function ($monto) {
            return round($monto, 2);
        }, $movimiento['semanales'])
    );
}
$categoriasEtiquetas = array_column($topCategorias, 'nombre');
$categoriasMontos = array_map(function ($fila) {
    return round($fila['monto'], 2);
}, $topCategorias);
$nominaEtiquetas = array_column($componentesNomina, 'nombre');
$nominaMontos = array_map(function ($fila) {
    return round($fila['monto'], 2);
}, $componentesNomina);
$nominaOrigenChartData = array();
$nominaPdfData = array();
$clasificacionGastosGlobalTop = array_slice($clasificacionGastosGlobal, 0, 10);
$clasificacionGastosGlobalEtiquetas = array_column($clasificacionGastosGlobalTop, 'nombre');
$clasificacionGastosGlobalMontos = array_map(function ($categoria) {
    return round($categoria['monto'], 2);
}, $clasificacionGastosGlobalTop);
$clasificacionMovimientosGlobalEtiquetas = array_column($clasificacionMovimientosGlobal, 'nombre');
$clasificacionMovimientosGlobalMontos = array_map(function ($movimiento) {
    return round($movimiento['monto'], 2);
}, $clasificacionMovimientosGlobal);
$clasificacionNominaGlobalEtiquetas = array_column($clasificacionNominaGlobal, 'nombre');
$clasificacionNominaGlobalMontos = array_map(function ($grupo) {
    return round($grupo['monto'], 2);
}, $clasificacionNominaGlobal);
$gastosOperativosPlantaGrafico = array_values(array_filter($gastosOperativosPlanta, function ($gasto) {
    return $gasto['monto'] !== null;
}));
$gastosOperativosPlantaEtiquetas = array_column($gastosOperativosPlantaGrafico, 'nombre');
$gastosOperativosPlantaMontos = array_map(function ($gasto) {
    return round($gasto['monto'], 2);
}, $gastosOperativosPlantaGrafico);
foreach ($componentesNomina as $componente) {
    $componenteFila = $componente['fila'];
    $origenes = array();
    if (!empty($nominaDetalleAgrupado[$componenteFila])) {
        foreach ($nominaDetalleAgrupado[$componenteFila] as $area => $montoArea) {
            $origenes[] = array(
                'label' => $area,
                'amount' => round($montoArea, 2),
                'share' => round($componente['monto'] > 0 ? ($montoArea / $componente['monto']) * 100 : 0, 1)
            );
        }
    } elseif ($esAdministrador && !empty($nominaDetalleIndividual[$componenteFila])) {
        foreach ($nominaDetalleIndividual[$componenteFila] as $registro) {
            $origenes[] = array(
                'label' => $registro['descripcion'],
                'amount' => round($registro['monto'], 2),
                'share' => round($componente['monto'] > 0 ? ($registro['monto'] / $componente['monto']) * 100 : 0, 1)
            );
        }
    }

    if ($origenes) {
        $nominaOrigenChartData[(string) $componenteFila] = $origenes;
    }
    $nominaPdfData[] = array(
        'name' => $componente['nombre'],
        'amount' => round($componente['monto'], 2),
        'share' => round($nominaSemestral > 0 ? ($componente['monto'] / $nominaSemestral) * 100 : 0, 2),
        'start' => $componente['inicio'],
        'end' => $componente['fin'],
        'subtotalRow' => $componenteFila,
        'details' => $origenes,
        'summary' => isset($nominaDetalleResumen[$componenteFila]) ? array(
            'count' => (int) $nominaDetalleResumen[$componenteFila]['cantidad'],
            'average' => round($nominaDetalleResumen[$componenteFila]['promedio'], 2)
        ) : null
    );
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gastos y Nómina | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root { --finance-primary:#36566f; --finance-border:#e2e8f0; --finance-bg:#f4f6f8; }
    body { background:var(--finance-bg); }
    .finance-page { padding-top:24px; padding-bottom:30px; }
    .finance-hero { margin-bottom:22px; padding:30px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#36566f,#243746); box-shadow:0 10px 25px rgba(36,55,70,.18); }
    .finance-hero h1 { margin:5px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .finance-hero p { max-width:950px; margin:0; opacity:.94; }
    .finance-badge { display:inline-block; padding:4px 12px; border:1px solid rgba(255,255,255,.35); border-radius:20px; background:rgba(255,255,255,.16); font-size:11px; font-weight:700; letter-spacing:.5px; text-transform:uppercase; }
    .finance-nav { display:flex; flex-wrap:wrap; gap:7px; }
    .finance-nav .portal-nav-link.active { background:var(--finance-primary); }
    .finance-source,.finance-alert,.finance-panel { margin-bottom:20px; border:1px solid var(--finance-border); border-radius:10px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .finance-source { padding:14px 18px; color:#475569; font-size:12px; }
    .finance-date-filter { display:flex; align-items:flex-end; flex-wrap:wrap; gap:10px; margin-top:12px; padding-top:12px; border-top:1px solid var(--finance-border); }
    .finance-date-field { display:flex; min-width:170px; flex-direction:column; gap:4px; }
    .finance-date-field label { margin:0; color:#475569; font-size:11px; font-weight:700; }
    .finance-date-field input { height:38px; padding:7px 10px; border:1px solid #cbd5e1; border-radius:7px; background:#fff; }
    .finance-date-actions { display:flex; gap:7px; }
    .finance-alert { padding:14px 18px; border-color:#f1c5a5; background:#fff8f1; color:#713f12; font-size:13px; }
    .finance-alert.error { border-color:#f1b6b6; background:#fff1f1; color:#842029; }
    .finance-kpis { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:18px; margin-bottom:24px; }
    .finance-kpi { min-width:0; padding:20px; border:1px solid var(--finance-border); border-radius:12px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.05); }
    .finance-kpi-label { margin-bottom:4px; color:#64748b; font-size:11px; font-weight:700; letter-spacing:.4px; text-transform:uppercase; }
    .finance-kpi-value { color:#1e293b; font-size:20px; font-weight:800; line-height:1.25; overflow-wrap:anywhere; }
    .finance-kpi-note { margin:5px 0 0; color:#64748b; font-size:11px; }
    .finance-section { margin:0 0 28px; }
    .finance-section-title { margin:0 0 14px; color:#1e293b; font-size:21px; font-weight:800; }
    .finance-section-heading { display:flex; align-items:center; justify-content:space-between; gap:14px; margin-bottom:14px; }
    .finance-section-heading .finance-section-title { margin:0; }
    .finance-pdf-button { flex:none; }
    .finance-pdf-status { min-height:18px; margin:6px 0 0; color:#475569; font-size:12px; }
    .finance-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:20px; margin-bottom:20px; }
    .finance-panel { min-width:0; margin-bottom:0; padding:22px; }
    .finance-panel h3 { margin:0 0 4px; color:#1e293b; font-size:16px; font-weight:700; }
    .finance-payroll-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .finance-payroll-detail { min-width:0; border:1px solid var(--finance-border); border-radius:9px; background:#fff; }
    .finance-payroll-detail[open] { border-color:#9bb8ca; box-shadow:0 3px 12px rgba(36,55,70,.08); }
    .finance-payroll-detail summary { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:center; gap:2px 12px; padding:13px 15px; color:#1e293b; cursor:pointer; font-size:13px; font-weight:700; }
    .finance-payroll-detail summary::marker { color:var(--finance-primary); }
    .finance-payroll-summary-hint { grid-column:1; color:#64748b; font-size:11px; font-weight:400; }
    .finance-payroll-summary-amount { grid-column:2; grid-row:1 / span 2; white-space:nowrap; }
    .finance-payroll-detail summary:focus-visible { outline:3px solid #0072B2; outline-offset:2px; }
    .finance-payroll-detail-content { padding:0 14px 14px; }
    .finance-payroll-source { margin:0 0 8px; color:#64748b; font-size:11px; }
    .finance-payroll-area-list { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 16px; margin:0; padding:0; list-style:none; }
    .finance-payroll-area-item { display:flex; min-width:0; justify-content:space-between; gap:10px; padding:8px 0; border-bottom:1px solid #eef2f6; font-size:12px; }
    .finance-payroll-area-name { min-width:0; color:#475569; overflow-wrap:anywhere; }
    .finance-payroll-area-value { flex:none; color:#1e293b; text-align:right; font-weight:700; white-space:nowrap; }
    .finance-payroll-area-value small { display:block; color:#64748b; font-size:10px; font-weight:400; }
    .finance-payroll-stats { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
    .finance-payroll-stats > div { padding:11px 13px; border:1px solid #e8edf2; border-radius:7px; background:#f8fafc; }
    .finance-payroll-stats span,.finance-payroll-stats strong { display:block; }
    .finance-payroll-stats span { color:#64748b; font-size:11px; }
    .finance-payroll-stats strong { margin-top:3px; color:#1e293b; font-size:14px; }
    .finance-global-block { margin:0 0 12px; padding:0 18px; border:1px solid var(--finance-border); border-radius:10px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .finance-global-block > summary { display:flex; align-items:center; justify-content:space-between; gap:14px; padding:16px 0; color:#1e293b; cursor:pointer; font-size:14px; font-weight:700; }
    .finance-global-block > summary:focus-visible,.finance-global-payroll-detail summary:focus-visible { outline:3px solid #0072B2; outline-offset:3px; }
    .finance-global-block > summary strong { flex:none; white-space:nowrap; }
    .finance-global-block[open] > summary { border-bottom:1px solid var(--finance-border); }
    .finance-global-content { padding:18px 0; }
    .finance-global-table-detail { margin-top:14px; padding:12px 14px; border:1px solid var(--finance-border); border-radius:8px; background:#fff; }
    .finance-global-table-detail > summary { color:#36566f; cursor:pointer; font-size:12px; font-weight:700; }
    .finance-global-table-detail[open] > summary { margin-bottom:12px; }
    .finance-formula { color:#475569; font-size:11px; white-space:normal; overflow-wrap:anywhere; }
    .finance-formula-note { display:block; min-width:180px; margin-top:4px; color:#64748b; font-size:10px; white-space:normal; }
    .finance-global-payroll-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
    .finance-global-payroll-detail { min-width:0; border:1px solid var(--finance-border); border-radius:8px; background:#fff; }
    .finance-global-payroll-detail[open] { border-color:#9bb8ca; }
    .finance-global-payroll-detail summary { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:center; gap:2px 12px; padding:12px 14px; color:#1e293b; cursor:pointer; font-size:12px; font-weight:700; }
    .finance-global-payroll-detail summary small { grid-column:1; color:#64748b; font-size:10px; font-weight:400; }
    .finance-global-payroll-detail summary strong { grid-column:2; grid-row:1 / span 2; white-space:nowrap; }
    .finance-global-payroll-content { padding:0 14px 14px; }
    .finance-subtitle { margin:0 0 14px; color:#64748b; font-size:12px; }
    .finance-chart { position:relative; height:320px; }
    .finance-chart-tall { height:380px; }
    .finance-origin-controls { display:flex; align-items:center; gap:12px; max-width:620px; margin:0 0 14px; }
    .finance-origin-controls label { flex:none; margin:0; color:#475569; font-size:12px; font-weight:700; }
    .finance-origin-controls select { max-width:420px; }
    .finance-table-wrap { overflow-x:auto; }
    .finance-table { margin-bottom:0; font-size:13px; }
    .finance-table th { color:#475569; font-size:11px; text-transform:uppercase; white-space:nowrap; }
    .finance-table td,.finance-table th { vertical-align:middle; }
    .finance-sort-button { display:inline-flex; align-items:center; gap:5px; padding:0; border:0; background:transparent; color:inherit; font:inherit; letter-spacing:inherit; text-transform:inherit; cursor:pointer; }
    .finance-sort-button:focus-visible { outline:3px solid #0072B2; outline-offset:3px; border-radius:2px; }
    .finance-sort-indicator { color:#64748b; font-size:12px; }
    .finance-note { margin:12px 0 0; padding:13px 15px; border-left:4px solid #E69F00; border-radius:6px; background:#fff8e6; color:#5f4b1b; font-size:13px; }
    .finance-footer { padding:16px 0; color:#64748b; font-size:12px; }
    @media (max-width:767.98px) { .finance-kpis,.finance-grid,.finance-payroll-grid,.finance-global-payroll-grid { grid-template-columns:1fr; } }
    @media (max-width:575.98px) { .finance-section-heading,.finance-origin-controls { align-items:flex-start; flex-direction:column; } .finance-pdf-button { white-space:normal; } .finance-chart-tall { height:340px; } }
    @media (max-width:575.98px) { .finance-payroll-area-list { grid-template-columns:1fr; } }
    @media (max-width:575.98px) { .finance-hero { padding:22px; } .finance-hero h1 { font-size:22px; } .finance-kpi-value { font-size:18px; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo gastos_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Panel de Control ACM</strong><small>Gastos y nómina · Semestre II 2026</small></span>
    </a>
    <nav class="finance-nav" aria-label="Navegación Dashboard ACM">
      <a class="portal-nav-link" href="<?php echo gastos_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo gastos_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Períodos ACM</a>
      <a class="portal-nav-link" href="<?php echo gastos_esc($concretoUrl); ?>"><i class="fas fa-cube" aria-hidden="true"></i> Concreto</a>
      <a class="portal-nav-link" href="<?php echo gastos_esc($agregadosUrl); ?>"><i class="fas fa-layer-group" aria-hidden="true"></i> Agregados</a>
      <a class="portal-nav-link" href="<?php echo gastos_esc($asfaltoUrl); ?>"><i class="fas fa-road" aria-hidden="true"></i> Asfalto</a>
      <a class="portal-nav-link active" href="gastos_dashboard.php" aria-current="page"><i class="fas fa-money-bill-wave" aria-hidden="true"></i> Gastos y nómina</a>
      <a class="btn-return-group4" href="<?php echo gastos_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo gastos_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page finance-page">
  <section class="finance-hero">
    <span class="finance-badge"><i class="fas fa-chart-line mr-1" aria-hidden="true"></i> Resumen administrativo · Semestre II 2026</span>
    <h1>Gastos y nómina</h1>
    <p>Consulta los totales semanales y categorías del informe de gastos junto al resumen semestral de nómina. Las cifras se presentan por separado en bolívares.</p>
  </section>

  <?php if ($errorGastos !== ''): ?>
  <div class="finance-alert error" role="alert"><strong>No se pudieron cargar los datos de gastos.</strong><div><?php echo gastos_esc($errorGastos); ?></div></div>
  <?php else: ?>
  <div class="finance-source">
    <div><i class="fas fa-file-excel mr-2" aria-hidden="true"></i><strong>Fuente:</strong> <?php echo gastos_esc($fuenteGastos); ?> · Hoja “RESUMEN”.</div>
    <div class="mt-1"><i class="far fa-calendar-alt mr-2" aria-hidden="true"></i><strong>Período:</strong> 11 de mayo al 10 de noviembre de 2026 · 26 semanas. Importes según el documento, en bolívares.</div>
    <form class="finance-date-filter" method="get" action="">
      <div class="finance-date-field">
        <label for="gastosDesde">Desde</label>
        <input id="gastosDesde" name="desde" type="date" min="2026-05-11" max="2026-11-10" value="<?php echo gastos_esc($filtroDesde); ?>" required>
      </div>
      <div class="finance-date-field">
        <label for="gastosHasta">Hasta</label>
        <input id="gastosHasta" name="hasta" type="date" min="2026-05-11" max="2026-11-10" value="<?php echo gastos_esc($filtroHasta); ?>" required>
      </div>
      <div class="finance-date-actions">
        <button type="submit" class="btn btn-primary"><i class="fas fa-filter" aria-hidden="true"></i> Aplicar</button>
        <a class="btn btn-outline-secondary" href="gastos_dashboard.php"><i class="fas fa-undo" aria-hidden="true"></i> Restablecer</a>
      </div>
    </form>
  </div>

  <section class="finance-kpis" aria-label="Totales del informe de gastos">
    <article class="finance-kpi">
      <div class="finance-kpi-label">Total reportado en la hoja</div>
      <div class="finance-kpi-value"><?php echo gastos_bs($totalGastosFiltrado); ?></div>
      <p class="finance-kpi-note">Total de las semanas incluidas en el rango seleccionado.</p>
    </article>
    <article class="finance-kpi">
      <div class="finance-kpi-label">Subtotal de categorías</div>
      <div class="finance-kpi-value"><?php echo gastos_bs($totalCategoriasFiltrado); ?></div>
      <p class="finance-kpi-note">Suma de las categorías en el rango seleccionado.</p>
    </article>
    <article class="finance-kpi">
      <div class="finance-kpi-label">Movimientos complementarios</div>
      <div class="finance-kpi-value"><?php echo gastos_bs($otrosMovimientosFiltrado); ?></div>
      <p class="finance-kpi-note">Suma de las filas 106–115 dentro del rango seleccionado.</p>
    </article>
  </section>

  <section class="finance-section" aria-labelledby="gastos-title">
    <h2 class="finance-section-title" id="gastos-title">Gastos y movimientos reportados</h2>
    <div class="finance-grid">
      <article class="finance-panel">
        <h3>Evolución semanal del informe</h3>
        <p class="finance-subtitle">Importes en Bs. La línea punteada muestra el total reportado por la hoja (categorías + movimientos); la línea continua muestra el subtotal de categorías.</p>
        <div class="finance-chart"><canvas id="chartGastosSemanales" role="img" aria-label="Comparación semanal entre el subtotal de categorías y el total de gastos reportado"></canvas></div>
      </article>
      <article class="finance-panel">
        <h3>Principales categorías</h3>
        <p class="finance-subtitle">Diez categorías con mayor total dentro del rango de fechas seleccionado.</p>
        <div class="finance-chart"><canvas id="chartCategoriasGastos" role="img" aria-label="Gráfico de las diez categorías con mayor total de gastos en el rango seleccionado"></canvas></div>
      </article>
    </div>
    <div class="finance-grid">
      <article class="finance-panel">
        <h3>Detalle semanal conciliado</h3>
        <p class="finance-subtitle">Se muestran únicamente las semanas parcialmente o totalmente incluidas en el rango seleccionado.</p>
        <div class="finance-table-wrap">
          <table class="table table-bordered finance-table">
            <caption class="sr-only">Totales semanales de categorías y total reportado por la hoja en bolívares.</caption>
            <thead><tr><th scope="col">Semana / período</th><th scope="col">Subtotal de categorías</th><th scope="col">Total reportado por la hoja</th></tr></thead>
            <tbody>
              <?php foreach ($semanasFiltradas as $fila): ?>
              <tr><th scope="row"><?php echo gastos_esc($fila['semana'] . ' · ' . $fila['periodo']); ?></th><td><?php echo gastos_bs($fila['categorias']); ?></td><td><?php echo gastos_bs($fila['total']); ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </article>
      <article class="finance-panel">
        <h3>Diez categorías principales</h3>
        <p class="finance-subtitle">Montos acumulados tal como aparecen en la relación.</p>
        <div class="finance-table-wrap">
          <table class="table table-bordered finance-table">
            <caption class="sr-only">Categorías de gastos con mayor total semestral.</caption>
            <thead><tr><th scope="col">Categoría</th><th scope="col">Total (Bs.)</th></tr></thead>
            <tbody>
              <?php foreach ($topCategorias as $fila): ?>
              <tr><th scope="row"><?php echo gastos_esc($fila['nombre']); ?></th><td><?php echo gastos_bs($fila['monto']); ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </article>
    </div>
    <p class="finance-note"><strong>Importante:</strong> el total reportado por la hoja incluye movimientos complementarios, como fondos intercuentas, retenciones y movimientos revertidos. No debe interpretarse automáticamente como gasto operativo puro. El subtotal de categorías también refleja las líneas tal como fueron registradas; no se reclasifican ingresos, proyectos ni movimientos bancarios.</p>
  </section>
  <?php endif; ?>

  <?php if ($errorGastos === ''): ?>
  <section class="finance-section" aria-labelledby="movimientos-title">
    <h2 class="finance-section-title" id="movimientos-title">Movimientos que complementan “TOTAL GASTOS”</h2>
    <p class="finance-note"><strong>Cómo leer esta sección:</strong> estos importes provienen de las filas 106–115 de la hoja “RESUMEN” y suman la fila 116, que se añade al subtotal “TOTALES” para formar “TOTAL GASTOS”. Se muestran aparte porque incluyen transferencias y otros movimientos que no necesariamente son gastos operativos.</p>
    <div class="finance-grid">
      <article class="finance-panel">
        <h3>Total semestral por tipo de movimiento</h3>
        <p class="finance-subtitle">Importes de las filas 106–115, en bolívares.</p>
        <div class="finance-chart finance-chart-tall"><canvas id="chartTotalesMovimientos" role="img" aria-label="Totales semestrales por tipo de movimiento complementario"></canvas></div>
      </article>
      <article class="finance-panel">
        <h3>Evolución semanal del movimiento</h3>
        <p class="finance-subtitle">Selecciona un tipo para ver su aporte semana a semana.</p>
        <div class="finance-origin-controls">
          <label for="tipoMovimientoSelector">Tipo de movimiento</label>
          <select class="form-control" id="tipoMovimientoSelector">
            <?php foreach ($movimientosFinancieros as $indice => $movimiento): ?>
            <option value="<?php echo (int) $movimiento['fila']; ?>"<?php echo $movimiento['nombre'] === 'FONDOS INTERCUENTAS' ? ' selected' : ''; ?>><?php echo gastos_esc($movimiento['nombre']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="finance-chart"><canvas id="chartMovimientoSemanal" role="img" aria-label="Evolución semanal del tipo de movimiento seleccionado"></canvas></div>
      </article>
    </div>
  </section>
  <?php endif; ?>

  <section class="finance-section" aria-labelledby="nomina-title">
    <div class="finance-section-heading">
      <h2 class="finance-section-title" id="nomina-title">Resumen de nómina</h2>
      <?php if ($errorNomina === ''): ?>
      <button type="button" class="btn btn-primary finance-pdf-button" id="downloadPayrollPdf" aria-describedby="payrollPdfStatus">
        <i class="fas fa-file-pdf" aria-hidden="true"></i> Descargar informe de nómina (PDF)
      </button>
      <?php endif; ?>
    </div>
    <p class="finance-pdf-status" id="payrollPdfStatus" role="status" aria-live="polite"></p>
    <?php if ($errorNomina !== ''): ?>
    <div class="finance-alert error" role="alert"><strong>No se pudieron cargar los datos agregados de nómina.</strong><div><?php echo gastos_esc($errorNomina); ?></div></div>
    <?php else: ?>
    <div class="finance-source">
      <div><i class="fas fa-file-excel mr-2" aria-hidden="true"></i><strong>Fuente:</strong> <?php echo gastos_esc($fuenteNomina); ?> · Los registros individuales solo se muestran a administración.</div>
      <div class="mt-1"><strong>Total general semestral:</strong> <?php echo gastos_bs($nominaSemestral); ?></div>
    </div>
    <div class="finance-grid">
      <article class="finance-panel">
        <h3>Distribución por concepto</h3>
        <p class="finance-subtitle">Totales agregados del libro de sueldos y salarios (Bs.).</p>
        <div class="finance-chart"><canvas id="chartComponentesNomina" role="img" aria-label="Distribución de los importes de nómina por concepto, sin datos personales"></canvas></div>
      </article>
      <article class="finance-panel">
        <h3>Resumen por concepto</h3>
        <p class="finance-subtitle">Los seis subtotales suman el total general del documento.</p>
        <div class="finance-table-wrap">
          <table class="table table-bordered finance-table">
            <caption class="sr-only">Totales de nómina por concepto y porcentaje del total general.</caption>
            <thead><tr><th scope="col">Concepto</th><th scope="col">Total (Bs.)</th><th scope="col">Del total general</th></tr></thead>
            <tbody>
              <?php foreach ($componentesNomina as $fila): ?>
              <tr>
                <th scope="row"><?php echo gastos_esc($fila['nombre']); ?></th>
                <td><?php echo gastos_bs($fila['monto']); ?></td>
                <td><?php echo number_format($nominaSemestral > 0 ? ($fila['monto'] / $nominaSemestral) * 100 : 0, 2, ',', '.'); ?>%</td>
              </tr>
              <?php endforeach; ?>
              <tr><th scope="row">Total general · B62</th><td><strong><?php echo gastos_bs($nominaSemestral); ?></strong></td><td><strong>100,00%</strong></td></tr>
            </tbody>
          </table>
        </div>
      </article>
    </div>
    <article class="finance-panel">
      <h3>Origen del desglose</h3>
      <p class="finance-subtitle">Abre un concepto a la vez. Las áreas o registros se organizan en dos columnas; el detalle nominativo solo está disponible para administración.</p>
      <?php if ($nominaOrigenChartData): ?>
      <div class="finance-origin-controls">
        <label for="nominaOriginConcept">Concepto a desglosar</label>
        <select class="form-control" id="nominaOriginConcept">
          <?php foreach ($componentesNomina as $fila): ?>
          <?php if (isset($nominaOrigenChartData[(string) $fila['fila']])): ?>
          <option value="<?php echo (int) $fila['fila']; ?>"><?php echo gastos_esc($fila['nombre']); ?></option>
          <?php endif; ?>
          <?php endforeach; ?>
        </select>
      </div>
      <p class="finance-subtitle">Importes por área o registro y su porcentaje dentro del concepto seleccionado.</p>
      <div class="finance-chart"><canvas id="chartOrigenNomina" role="img" aria-label="Desglose de nómina por área o registro, con importes en bolívares"></canvas></div>
      <?php else: ?>
      <p class="finance-note">La fuente no contiene desglose por área disponible para graficar con el nivel de acceso actual.</p>
      <?php endif; ?>
      <div class="finance-payroll-grid">
        <?php foreach ($componentesNomina as $fila): ?>
        <?php $detalleDisponible = !empty($nominaDetalleAgrupado[$fila['fila']]); ?>
        <details class="finance-payroll-detail" name="nomina-componentes">
          <summary>
            <span><?php echo gastos_esc($fila['nombre']); ?></span>
            <span class="finance-payroll-summary-hint"><?php echo $detalleDisponible ? count($nominaDetalleAgrupado[$fila['fila']]) . ' áreas agrupadas' : (isset($nominaDetalleResumen[$fila['fila']]) ? $nominaDetalleResumen[$fila['fila']]['cantidad'] . ($esAdministrador ? ' registros detallados' : ' registros agrupados') : 'Subtotal sin detalle agrupado'); ?></span>
            <strong class="finance-payroll-summary-amount"><?php echo gastos_bs($fila['monto']); ?></strong>
          </summary>
          <div class="finance-payroll-detail-content">
            <p class="finance-payroll-source">
              Hoja “Hoja1”, filas <?php echo (int) $fila['inicio']; ?>–<?php echo (int) $fila['fin']; ?>;
              subtotal en B<?php echo (int) $fila['fila']; ?>.
            </p>
            <?php if ($detalleDisponible): ?>
            <ul class="finance-payroll-area-list" aria-label="Importes agrupados por área">
              <?php foreach ($nominaDetalleAgrupado[$fila['fila']] as $area => $montoArea): ?>
              <li class="finance-payroll-area-item">
                <span class="finance-payroll-area-name"><?php echo gastos_esc($area); ?></span>
                <span class="finance-payroll-area-value">
                  <?php echo gastos_bs($montoArea); ?>
                  <small><?php echo number_format($fila['monto'] > 0 ? ($montoArea / $fila['monto']) * 100 : 0, 1, ',', '.'); ?>% del concepto</small>
                </span>
              </li>
              <?php endforeach; ?>
            </ul>
            <?php elseif ($esAdministrador && !empty($nominaDetalleIndividual[$fila['fila']])): ?>
            <ul class="finance-payroll-area-list" aria-label="Importes detallados por registro">
              <?php foreach ($nominaDetalleIndividual[$fila['fila']] as $registro): ?>
              <li class="finance-payroll-area-item">
                <span class="finance-payroll-area-name"><?php echo gastos_esc($registro['descripcion']); ?></span>
                <span class="finance-payroll-area-value">
                  <?php echo gastos_bs($registro['monto']); ?>
                  <small><?php echo number_format($fila['monto'] > 0 ? ($registro['monto'] / $fila['monto']) * 100 : 0, 1, ',', '.'); ?>% del concepto</small>
                </span>
              </li>
              <?php endforeach; ?>
            </ul>
            <?php elseif (isset($nominaDetalleResumen[$fila['fila']])): ?>
            <div class="finance-payroll-stats" aria-label="Resumen agrupado del concepto">
              <div><span>Registros incluidos</span><strong><?php echo (int) $nominaDetalleResumen[$fila['fila']]['cantidad']; ?></strong></div>
              <div><span>Promedio por registro</span><strong><?php echo gastos_bs($nominaDetalleResumen[$fila['fila']]['promedio']); ?></strong></div>
            </div>
            <?php else: ?>
            <p class="finance-payroll-source mb-0">La fuente contiene líneas individuales; por privacidad, aquí se conserva solo el subtotal y su ubicación.</p>
            <?php endif; ?>
          </div>
        </details>
        <?php endforeach; ?>
      </div>
    </article>
    <?php if ($nominaDetalleGastos !== null): ?>
    <?php endif; ?>
    <?php endif; ?>
  </section>

  <section class="finance-section" aria-labelledby="clasificacion-global-title">
    <h2 class="finance-section-title" id="clasificacion-global-title">Clasificación global de gastos y nómina</h2>
    <p class="finance-subtitle">Clasificación base: <?php echo gastos_esc($fuenteClasificacionGlobal); ?> · Hoja “<?php echo gastos_esc($hojaClasificacionGlobal); ?>”. Los importes se calculan desde los informes de gastos y nómina; los bloques se presentan por separado.</p>
    <?php if ($errorClasificacionGlobal !== ''): ?>
    <div class="finance-alert error" role="alert"><strong>No se pudo cargar la clasificación global.</strong><div><?php echo gastos_esc($errorClasificacionGlobal); ?></div></div>
    <?php else: ?>
    <details class="finance-global-block">
      <summary>
        <span>Gastos globales por categoría <small>(<?php echo count($clasificacionGastosGlobal); ?> categorías; filas rojas excluidas)</small></span>
        <strong><?php echo gastos_bs($totalClasificacionGastosGlobal); ?></strong>
      </summary>
      <div class="finance-global-content">
        <p class="finance-subtitle">Importes del informe “<?php echo gastos_esc($fuenteGastos); ?>”, hoja RESUMEN (AB3:AB103). Se omitieron las categorías vinculadas a <?php echo (int) $cantidadFilasObrasOmitidas; ?> filas rojas de la clasificación base y se incorporaron las categorías nuevas del informe.</p>
        <article class="finance-panel">
          <h3>Principales categorías globales</h3>
          <p class="finance-subtitle">Diez categorías con mayor monto incluido.</p>
          <div class="finance-chart finance-chart-tall"><canvas id="chartClasificacionGastosGlobal" role="img" aria-label="Diez principales categorías globales de gastos, excluyendo filas rojas de obras"></canvas></div>
        </article>
        <details class="finance-global-table-detail">
          <summary>Ver todas las categorías incluidas</summary>
          <div class="finance-table-wrap">
            <table class="table table-bordered finance-table" id="tablaClasificacionGastosGlobal">
              <caption class="sr-only">Clasificación de gastos por categoría con importes del informe fuente y porcentaje del bloque.</caption>
              <thead><tr><th scope="col" aria-sort="none"><button type="button" class="finance-sort-button" id="ordenarCategoriasGlobal" aria-label="Ordenar categorías por nombre de A a Z"><span>Categoría</span><span class="finance-sort-indicator" id="indicadorOrdenCategoriasGlobal" aria-hidden="true">↕</span></button></th><th scope="col">Total (Bs.)</th><th scope="col">Del bloque</th><th scope="col">Fila(s) del informe</th></tr></thead>
              <tbody>
                <?php foreach ($clasificacionGastosGlobal as $categoria): ?>
                <tr>
                  <th scope="row"><?php echo gastos_esc($categoria['nombre']); ?></th>
                  <td><?php echo gastos_bs($categoria['monto']); ?></td>
                  <td><?php echo number_format($categoria['share'], 2, ',', '.'); ?>%</td>
                  <td><?php echo gastos_esc(implode(', ', $categoria['filas'])); ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="finance-global-total-row"><th scope="row">Total clasificado</th><td><strong><?php echo gastos_bs($totalClasificacionGastosGlobal); ?></strong></td><td><strong>100,00%</strong></td><td></td></tr>
              </tbody>
            </table>
          </div>
        </details>
      </div>
    </details>

    <details class="finance-global-block">
      <summary>
        <span>Movimientos de fondos <small>(filas 236–245)</small></span>
        <strong><?php echo gastos_bs($totalClasificacionMovimientosGlobal); ?></strong>
      </summary>
      <div class="finance-global-content">
        <p class="finance-subtitle">Importes del informe “<?php echo gastos_esc($fuenteGastos); ?>”, hoja RESUMEN (AB106:AB115). Incluye fondos intercuentas y otros movimientos; no se clasifican automáticamente como gastos.</p>
        <div class="finance-grid">
          <article class="finance-panel">
            <h3>Total por tipo de movimiento</h3>
            <div class="finance-chart"><canvas id="chartClasificacionMovimientosGlobal" role="img" aria-label="Importes globales por tipo de movimiento de fondos"></canvas></div>
          </article>
          <article class="finance-panel">
            <h3>Detalle del bloque</h3>
            <div class="finance-table-wrap">
              <table class="table table-bordered finance-table">
                <caption class="sr-only">Movimientos de fondos por concepto, monto y porcentaje del bloque.</caption>
                <thead><tr><th scope="col">Movimiento</th><th scope="col">Total (Bs.)</th><th scope="col">Del bloque</th></tr></thead>
                <tbody>
                  <?php foreach ($clasificacionMovimientosGlobal as $movimiento): ?>
                  <tr>
                    <th scope="row"><?php echo gastos_esc($movimiento['nombre']); ?></th>
                    <td><?php echo gastos_bs($movimiento['monto']); ?></td>
                    <td><?php echo number_format($movimiento['share'], 2, ',', '.'); ?>%</td>
                  </tr>
                  <?php endforeach; ?>
                  <tr><th scope="row">Total del bloque</th><td><strong><?php echo gastos_bs($totalClasificacionMovimientosGlobal); ?></strong></td><td><strong>100,00%</strong></td></tr>
                </tbody>
              </table>
            </div>
          </article>
        </div>
      </div>
    </details>

    <details class="finance-global-block">
      <summary>
        <span>Nómina global por concepto <small>(filas 157–183)</small></span>
        <strong><?php echo gastos_bs($totalClasificacionNominaGlobal); ?></strong>
      </summary>
      <div class="finance-global-content">
        <p class="finance-subtitle">Importes y detalles de “<?php echo gastos_esc($fuenteNomina); ?>”. Incluye los conceptos del informe, entre ellos las categorías nuevas de bonificación escolar y áreas adicionales.</p>
        <div class="finance-grid">
          <article class="finance-panel">
            <h3>Total por concepto</h3>
            <div class="finance-chart"><canvas id="chartClasificacionNominaGlobal" role="img" aria-label="Importes de nómina global agrupados por concepto"></canvas></div>
          </article>
          <article class="finance-panel">
            <h3>Resumen de nómina</h3>
            <div class="finance-table-wrap">
              <table class="table table-bordered finance-table">
                <caption class="sr-only">Nómina global por concepto, monto y porcentaje del bloque.</caption>
                <thead><tr><th scope="col">Concepto</th><th scope="col">Total (Bs.)</th><th scope="col">Del bloque</th></tr></thead>
                <tbody>
                  <?php foreach ($clasificacionNominaGlobal as $grupo): ?>
                  <tr>
                    <th scope="row"><?php echo gastos_esc($grupo['nombre']); ?></th>
                    <td><?php echo gastos_bs($grupo['monto']); ?></td>
                    <td><?php echo number_format($grupo['share'], 2, ',', '.'); ?>%</td>
                  </tr>
                  <?php endforeach; ?>
                  <tr><th scope="row">Total del bloque</th><td><strong><?php echo gastos_bs($totalClasificacionNominaGlobal); ?></strong></td><td><strong>100,00%</strong></td></tr>
                </tbody>
              </table>
            </div>
          </article>
        </div>
        <div class="finance-global-payroll-grid">
          <?php foreach ($clasificacionNominaGlobal as $grupo): ?>
          <?php $detalleRestringido = in_array($grupo['nombre'], array('Cestatickets', 'Honorarios'), true) && !$esAdministrador; ?>
          <details class="finance-global-payroll-detail">
            <summary>
              <span><?php echo gastos_esc($grupo['nombre']); ?></span>
              <small><?php echo count($grupo['detalles']); ?> registros fuente</small>
              <strong><?php echo gastos_bs($grupo['monto']); ?></strong>
            </summary>
            <div class="finance-global-payroll-content">
              <?php if ($detalleRestringido): ?>
              <div class="finance-payroll-stats" aria-label="Resumen agrupado del concepto">
                <div><span>Registros incluidos</span><strong><?php echo count($grupo['detalles']); ?></strong></div>
                <div><span>Promedio por registro</span><strong><?php echo gastos_bs($grupo['monto'] / max(1, count($grupo['detalles']))); ?></strong></div>
              </div>
              <?php else: ?>
              <ul class="finance-payroll-area-list" aria-label="Registros agrupados del concepto">
                <?php foreach ($grupo['detalles'] as $detalle): ?>
                <li class="finance-payroll-area-item">
                  <span class="finance-payroll-area-name"><?php echo gastos_esc($detalle['nombre']); ?></span>
                  <span class="finance-payroll-area-value">
                    <?php echo gastos_bs($detalle['monto']); ?>
                    <small><?php echo number_format($detalle['share'], 2, ',', '.'); ?>% del concepto</small>
                  </span>
                </li>
                <?php endforeach; ?>
              </ul>
              <?php endif; ?>
            </div>
          </details>
          <?php endforeach; ?>
        </div>
      </div>
    </details>
    <?php endif; ?>

    <details class="finance-global-block">
      <summary>
        <span>Gastos operativos de planta <small>Fórmulas del resumen global · filas 38–53</small></span>
        <strong><?php echo $errorGastosOperativosPlanta === '' ? gastos_dolar($totalGastosOperativosPlanta) : 'No disponible'; ?></strong>
      </summary>
      <div class="finance-global-content">
        <?php if ($errorGastosOperativosPlanta !== ''): ?>
        <div class="finance-alert error" role="alert"><strong>No se pudo calcular el bloque de gastos operativos de planta.</strong><div><?php echo gastos_esc($errorGastosOperativosPlanta); ?></div></div>
        <?php else: ?>
        <p class="finance-subtitle">Corte al 10 de noviembre de 2026. Importes calculados con las fórmulas de “<?php echo gastos_esc($fuenteClasificacionGlobal); ?>”, hoja “<?php echo gastos_esc($hojaClasificacionGlobal); ?>”, B38:B53. Se conserva el símbolo “$” de la fuente. Este subtotal reutiliza categorías y nómina de los otros bloques: no se suma nuevamente a ellos. Los renglones sin fórmula se dejan pendientes, no se asumen como cero.</p>
        <div class="finance-grid">
          <article class="finance-panel">
            <h3>Importe por rubro</h3>
            <div class="finance-chart"><canvas id="chartGastosOperativosPlanta" role="img" aria-label="Gastos operativos de planta calculados según las fórmulas del documento global"></canvas></div>
          </article>
          <article class="finance-panel">
            <h3>Desglose y fórmulas</h3>
            <div class="finance-table-wrap">
              <table class="table table-bordered finance-table">
                <caption class="sr-only">Gastos operativos de planta, importes calculados con las fórmulas de la hoja global y porcentaje del subtotal.</caption>
                <thead><tr><th scope="col">Concepto</th><th scope="col">Monto ($)</th><th scope="col">Del subtotal</th><th scope="col">Fórmula / nota del documento</th></tr></thead>
                <tbody>
                  <?php foreach ($gastosOperativosPlanta as $rubro): ?>
                  <tr>
                    <th scope="row"><?php echo gastos_esc($rubro['nombre']); ?></th>
                    <td><?php echo $rubro['monto'] === null ? 'Pendiente de desglose' : gastos_dolar($rubro['monto']); ?></td>
                    <td><?php echo $rubro['monto'] === null ? '&mdash;' : number_format($rubro['share'], 2, ',', '.') . '%'; ?></td>
                    <td>
                      <?php if ($rubro['formula'] !== ''): ?><code class="finance-formula"><?php echo gastos_esc($rubro['formula']); ?></code><?php else: ?><span>Sin fórmula asignada</span><?php endif; ?>
                      <?php if ($rubro['observacion'] !== ''): ?><small class="finance-formula-note"><?php echo gastos_esc($rubro['observacion']); ?></small><?php endif; ?>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                  <tr><th scope="row">Subtotal de planta</th><td><strong><?php echo gastos_dolar($totalGastosOperativosPlanta); ?></strong></td><td><strong>100,00%</strong></td><td><code class="finance-formula">=SUM(B38:B52)</code></td></tr>
                </tbody>
              </table>
            </div>
          </article>
        </div>
        <?php endif; ?>
      </div>
    </details>
  </section>
</main>

<footer class="finance-footer">
  <div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> · Información financiera agrupada y restringida a usuarios autenticados.</p></div>
</footer>

<script src="../plugins/bootstrap/bootstrap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script>
(function () {
  'use strict';
  var payrollDetails = Array.prototype.slice.call(document.querySelectorAll('.finance-payroll-detail'));
  payrollDetails.forEach(function (detail) {
    detail.addEventListener('toggle', function () {
      if (!detail.open) return;
      payrollDetails.forEach(function (otherDetail) {
        if (otherDetail !== detail) otherDetail.open = false;
      });
    });
  });

  var formatNumber = function (value) {
    return new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
  };
  var weekLabels = <?php echo json_encode($semanasEtiquetas, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var categoryAmounts = <?php echo json_encode($montosSemanalesCategorias, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var reportedAmounts = <?php echo json_encode($montosSemanalesTotal, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var categoryLabels = <?php echo json_encode($categoriasEtiquetas, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var categoryTotals = <?php echo json_encode($categoriasMontos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var globalExpenseLabels = <?php echo json_encode($clasificacionGastosGlobalEtiquetas, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var globalExpenseTotals = <?php echo json_encode($clasificacionGastosGlobalMontos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var globalMovementLabels = <?php echo json_encode($clasificacionMovimientosGlobalEtiquetas, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var globalMovementTotals = <?php echo json_encode($clasificacionMovimientosGlobalMontos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var globalPayrollLabels = <?php echo json_encode($clasificacionNominaGlobalEtiquetas, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var globalPayrollTotals = <?php echo json_encode($clasificacionNominaGlobalMontos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var movementLabels = <?php echo json_encode($movimientosLabels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var movementTotals = <?php echo json_encode($movimientosTotales, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var movementData = <?php echo json_encode($movimientosChartData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var payrollLabels = <?php echo json_encode($nominaEtiquetas, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var payrollTotals = <?php echo json_encode($nominaMontos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var payrollOriginData = <?php echo json_encode($nominaOrigenChartData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var payrollPdfData = <?php echo json_encode($nominaPdfData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  var categorySortButton = document.getElementById('ordenarCategoriasGlobal');
  var categorySortIndicator = document.getElementById('indicadorOrdenCategoriasGlobal');
  var categoryTable = document.getElementById('tablaClasificacionGastosGlobal');
  if (categorySortButton && categorySortIndicator && categoryTable) {
    var categorySortHeader = categorySortButton.closest('th');
    var categorySortAscending = true;
    categorySortButton.addEventListener('click', function () {
      var categoryTableBody = categoryTable.querySelector('tbody');
      if (!categoryTableBody) return;

      var totalRow = categoryTableBody.querySelector('.finance-global-total-row');
      var categoryRows = Array.prototype.slice.call(categoryTableBody.querySelectorAll('tr:not(.finance-global-total-row)'));
      categoryRows.sort(function (leftRow, rightRow) {
        var leftName = leftRow.querySelector('th[scope="row"]').textContent.trim();
        var rightName = rightRow.querySelector('th[scope="row"]').textContent.trim();
        var comparison = leftName.localeCompare(rightName, 'es', { sensitivity: 'base', numeric: true });
        return categorySortAscending ? comparison : -comparison;
      });
      categoryRows.forEach(function (row) {
        categoryTableBody.appendChild(row);
      });
      if (totalRow) categoryTableBody.appendChild(totalRow);

      categorySortHeader.setAttribute('aria-sort', categorySortAscending ? 'ascending' : 'descending');
      categorySortButton.setAttribute('aria-label', categorySortAscending
        ? 'Ordenar categorías por nombre de Z a A'
        : 'Ordenar categorías por nombre de A a Z');
      categorySortIndicator.textContent = categorySortAscending ? '↑' : '↓';
      categorySortAscending = !categorySortAscending;
    });
  }
  var formatTooltip = function (context) {
    return context.dataset.label + ': Bs. ' + formatNumber(context.raw);
  };
  var weeklyCanvas = document.getElementById('chartGastosSemanales');
  if (weeklyCanvas && weekLabels.length) {
    new Chart(weeklyCanvas, {
      type: 'line',
      data: {
        labels: weekLabels,
        datasets: [
          { label: 'Subtotal de categorías', data: categoryAmounts, borderColor: '#0072B2', backgroundColor: '#0072B233', borderWidth: 2, pointStyle: 'circle', pointRadius: 3, tension: 0.2 },
          { label: 'Total reportado en la hoja', data: reportedAmounts, borderColor: '#D55E00', backgroundColor: '#D55E0033', borderWidth: 2, borderDash: [6, 4], pointStyle: 'rectRot', pointRadius: 4, tension: 0.2 }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { position: 'bottom' },
          tooltip: { callbacks: { label: formatTooltip } }
        },
        scales: {
          y: { beginAtZero: true, ticks: { callback: function (value) { return 'Bs. ' + formatNumber(value); } }, grid: { color: '#edf0f3' } },
          x: { grid: { display: false }, ticks: { maxRotation: 55, minRotation: 35, autoSkip: true, maxTicksLimit: 13 } }
        }
      }
    });
  }

  function renderAmountBars(id, labels, values, color, label, currencyPrefix) {
    var canvas = document.getElementById(id);
    if (typeof Chart === 'undefined' || !canvas || !labels.length) return;
    if (Chart.getChart(canvas)) return;
    var amountPrefix = currencyPrefix || 'Bs. ';
    new Chart(canvas, {
      type: 'bar',
      data: { labels: labels, datasets: [{ label: label, data: values, backgroundColor: color + 'cc', borderColor: color, borderWidth: 1, borderRadius: 4 }] },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: { callbacks: { label: function (context) { return amountPrefix + formatNumber(context.raw); } } }
        },
        scales: {
          x: { beginAtZero: true, ticks: { callback: function (value) { return amountPrefix + formatNumber(value); } }, grid: { color: '#edf0f3' } },
          y: { grid: { display: false } }
        }
      }
    });
  }

  renderAmountBars('chartCategoriasGastos', categoryLabels, categoryTotals, '#0072B2', 'Total por categoría');
  renderAmountBars('chartTotalesMovimientos', movementLabels, movementTotals, '#7A5195', 'Total por movimiento complementario');
  renderAmountBars('chartComponentesNomina', payrollLabels, payrollTotals, '#009E73', 'Total por concepto');

  var globalClassificationBlocks = Array.prototype.slice.call(document.querySelectorAll('.finance-global-block'));
  globalClassificationBlocks.forEach(function (block) {
    block.addEventListener('toggle', function () {
      if (!block.open || typeof Chart === 'undefined') return;
      if (block.querySelector('#chartClasificacionGastosGlobal')) {
        renderAmountBars('chartClasificacionGastosGlobal', globalExpenseLabels, globalExpenseTotals, '#0072B2', 'Total clasificado');
      }
      if (block.querySelector('#chartClasificacionMovimientosGlobal')) {
        renderAmountBars('chartClasificacionMovimientosGlobal', globalMovementLabels, globalMovementTotals, '#7A5195', 'Total por movimiento');
      }
      if (block.querySelector('#chartClasificacionNominaGlobal')) {
        renderAmountBars('chartClasificacionNominaGlobal', globalPayrollLabels, globalPayrollTotals, '#009E73', 'Total por concepto');
      }
      if (block.querySelector('#chartGastosOperativosPlanta')) {
        renderAmountBars('chartGastosOperativosPlanta', gastosOperativosPlantaEtiquetas, gastosOperativosPlantaMontos, '#D55E00', 'Monto por rubro', '$ ');
      }
      block.querySelectorAll('canvas').forEach(function (canvas) {
        var chart = Chart.getChart(canvas);
        if (chart) chart.resize();
      });
    });
  });

  var movementSelector = document.getElementById('tipoMovimientoSelector');
  var movementCanvas = document.getElementById('chartMovimientoSemanal');
  var movementChart = null;
  function updateMovementChart() {
    if (typeof Chart === 'undefined' || !movementSelector || !movementCanvas) return;
    var movement = movementData[movementSelector.value];
    if (!movement) return;
    if (!movementChart) {
      movementChart = new Chart(movementCanvas, {
        type: 'line',
        data: {
          labels: weekLabels,
          datasets: [{
            label: movement.nombre,
            data: movement.semanales,
            borderColor: '#7A5195',
            backgroundColor: '#7A519533',
            borderWidth: 2,
            pointStyle: 'circle',
            pointRadius: 3,
            tension: 0.2
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { position: 'bottom' },
            tooltip: { callbacks: { label: formatTooltip } }
          },
          scales: {
            y: { beginAtZero: true, ticks: { callback: function (value) { return 'Bs. ' + formatNumber(value); } }, grid: { color: '#edf0f3' } },
            x: { grid: { display: false }, ticks: { maxRotation: 55, minRotation: 35, autoSkip: true, maxTicksLimit: 13 } }
          }
        }
      });
      return;
    }
    movementChart.data.datasets[0].label = movement.nombre;
    movementChart.data.datasets[0].data = movement.semanales;
    movementChart.update();
  }
  if (movementSelector) {
    movementSelector.addEventListener('change', updateMovementChart);
    updateMovementChart();
  }

  var originCanvas = document.getElementById('chartOrigenNomina');
  var originSelector = document.getElementById('nominaOriginConcept');
  var originChart = null;
  var currentOriginRows = [];
  function updateOriginChart() {
    if (typeof Chart === 'undefined' || !originCanvas || !originSelector) return;
    currentOriginRows = payrollOriginData[originSelector.value] || [];
    var chartData = {
      labels: currentOriginRows.map(function (row) { return row.label; }),
      datasets: [{
        label: 'Monto por área o registro',
        data: currentOriginRows.map(function (row) { return row.amount; }),
        backgroundColor: '#7A5195cc',
        borderColor: '#7A5195',
        borderWidth: 1,
        borderRadius: 4
      }]
    };
    if (!originChart) {
      originChart = new Chart(originCanvas, {
        type: 'bar',
        data: chartData,
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: function (context) {
                  return 'Bs. ' + formatNumber(context.raw);
                },
                afterLabel: function (context) {
                  return currentOriginRows[context.dataIndex].share.toFixed(1).replace('.', ',') + '% del concepto';
                }
              }
            }
          },
          scales: {
            x: { beginAtZero: true, ticks: { callback: function (value) { return 'Bs. ' + formatNumber(value); } }, grid: { color: '#edf0f3' } },
            y: { grid: { display: false } }
          }
        }
      });
      return;
    }
    originChart.data = chartData;
    originChart.update();
  }
  if (originSelector) {
    originSelector.addEventListener('change', updateOriginChart);
    updateOriginChart();
  }

  var pdfButton = document.getElementById('downloadPayrollPdf');
  var pdfStatus = document.getElementById('payrollPdfStatus');
  if (pdfButton && pdfStatus) {
    pdfButton.addEventListener('click', function () {
      if (!window.jspdf || typeof window.jspdf.jsPDF !== 'function') {
        pdfStatus.textContent = 'No se pudo cargar el generador de PDF. Verifica tu conexión e inténtalo de nuevo.';
        return;
      }
      if (typeof Chart === 'undefined') {
        pdfStatus.textContent = 'No se pudo cargar Chart.js para preparar los gráficos del informe.';
        return;
      }
      var logo = document.querySelector('.concrete-brand img');
      var summaryCanvas = document.getElementById('chartComponentesNomina');
      if (!logo || !logo.complete || logo.naturalWidth === 0) {
        pdfStatus.textContent = 'No se pudo cargar el logo de ACM para el PDF.';
        return;
      }
      if (!summaryCanvas || !Chart.getChart(summaryCanvas)) {
        pdfStatus.textContent = 'No se pudo preparar el gráfico del resumen por concepto.';
        return;
      }

      pdfButton.disabled = true;
      pdfStatus.textContent = 'Generando informe PDF...';
      try {
        var logoCanvas = document.createElement('canvas');
        logoCanvas.width = logo.naturalWidth;
        logoCanvas.height = logo.naturalHeight;
        var logoContext = logoCanvas.getContext('2d');
        if (!logoContext) throw new Error('No fue posible preparar el logo de ACM.');
        logoContext.drawImage(logo, 0, 0);
        var logoData = logoCanvas.toDataURL('image/jpeg', 0.92);
        var pdf = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
        var pageWidth = pdf.internal.pageSize.getWidth();
        var pageHeight = pdf.internal.pageSize.getHeight();
        var pageCount = payrollPdfData.length + 1;
        var margin = 12;

        function addPdfHeader(title, subtitle, pageNumber) {
          pdf.addImage(logoData, 'JPEG', margin, 9, 19, 19);
          pdf.setFont('helvetica', 'bold');
          pdf.setFontSize(13);
          pdf.setTextColor(30, 41, 59);
          pdf.text(pdf.splitTextToSize(title, pageWidth - 68), 36, 16);
          pdf.setFont('helvetica', 'normal');
          pdf.setFontSize(8);
          pdf.setTextColor(71, 85, 105);
          pdf.text(pdf.splitTextToSize(subtitle, pageWidth - 68), 36, 24);
          pdf.setFontSize(8);
          pdf.text('Página ' + pageNumber + ' de ' + pageCount, pageWidth - margin, 15, { align: 'right' });
          pdf.setDrawColor(203, 213, 225);
          pdf.line(margin, 33, pageWidth - margin, 33);
        }

        function addPdfFooter() {
          pdf.setFont('helvetica', 'normal');
          pdf.setFontSize(7);
          pdf.setTextColor(100, 116, 139);
          pdf.text('Asfaltos-Concretos Manto 2016, C.A. · Importes según la fuente en bolívares.', margin, pageHeight - 7);
        }

        function reportChartImage(rows) {
          var canvas = document.createElement('canvas');
          canvas.width = 1000;
          canvas.height = Math.max(430, rows.length * 38 + 100);
          var reportChart = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
              labels: rows.map(function (row) { return row.label; }),
              datasets: [{
                data: rows.map(function (row) { return row.amount; }),
                backgroundColor: '#7A5195cc',
                borderColor: '#7A5195',
                borderWidth: 1,
                borderRadius: 4
              }]
            },
            options: {
              indexAxis: 'y',
              responsive: false,
              animation: false,
              maintainAspectRatio: false,
              plugins: { legend: { display: false }, tooltip: { enabled: false } },
              scales: {
                x: { beginAtZero: true, ticks: { callback: function (value) { return 'Bs. ' + formatNumber(value); }, font: { size: 14 } }, grid: { color: '#edf0f3' } },
                y: { grid: { display: false }, ticks: { font: { size: 14 } } }
              }
            }
          });
          var image = canvas.toDataURL('image/png');
          reportChart.destroy();
          return { data: image, width: canvas.width, height: canvas.height };
        }

        function fitImage(image, x, y, maxWidth, maxHeight) {
          var scale = Math.min(maxWidth / image.width, maxHeight / image.height);
          var width = image.width * scale;
          var height = image.height * scale;
          pdf.addImage(image.data, 'PNG', x + (maxWidth - width) / 2, y + (maxHeight - height) / 2, width, height);
        }

        function drawPdfSummaryTable() {
          var x = 151;
          var y = 47;
          pdf.setFont('helvetica', 'bold');
          pdf.setFontSize(8);
          pdf.setTextColor(71, 85, 105);
          pdf.text('Concepto', x, y);
          pdf.text('Total (Bs.)', 263, y, { align: 'right' });
          pdf.text('%', 284, y, { align: 'right' });
          pdf.setDrawColor(203, 213, 225);
          pdf.line(x, y + 3, 285, y + 3);
          y += 10;

          pdf.setFont('helvetica', 'normal');
          pdf.setFontSize(8);
          pdf.setTextColor(30, 41, 59);
          payrollPdfData.forEach(function (item) {
            var nameLines = pdf.splitTextToSize(item.name, 67);
            pdf.text(nameLines, x, y);
            pdf.text(formatNumber(item.amount), 263, y, { align: 'right' });
            pdf.text(item.share.toFixed(2).replace('.', ',') + '%', 284, y, { align: 'right' });
            y += Math.max(8, nameLines.length * 4);
          });
          pdf.setDrawColor(203, 213, 225);
          pdf.line(x, y - 2, 285, y - 2);
          pdf.setFont('helvetica', 'bold');
          pdf.text('Total general', x, y + 4);
          pdf.text(formatNumber(<?php echo json_encode((float) $nominaSemestral); ?>), 263, y + 4, { align: 'right' });
          pdf.text('100,00%', 284, y + 4, { align: 'right' });
        }

        addPdfHeader('Informe de nómina · Semestre II 2026', 'Fuente: ' + <?php echo json_encode($fuenteNomina, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>, 1);
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(10);
        pdf.setTextColor(30, 41, 59);
        pdf.text('Distribución por concepto', margin, 42);
        fitImage({ data: summaryCanvas.toDataURL('image/png'), width: summaryCanvas.width, height: summaryCanvas.height }, margin, 46, 130, 113);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(8);
        pdf.setTextColor(71, 85, 105);
        pdf.text('Total general: Bs. ' + formatNumber(<?php echo json_encode((float) $nominaSemestral); ?>), margin, 168);
        pdf.text('Los porcentajes del cuadro corresponden a la participación en el total general.', margin, 174);
        drawPdfSummaryTable();
        addPdfFooter();

        payrollPdfData.forEach(function (item, index) {
          pdf.addPage();
          var sourceLine = 'Hoja1 · filas ' + item.start + '–' + item.end + ' · subtotal en B' + item.subtotalRow;
          addPdfHeader(item.name + ' · Origen del desglose', sourceLine, index + 2);
          pdf.setFont('helvetica', 'bold');
          pdf.setFontSize(9);
          pdf.setTextColor(30, 41, 59);
          pdf.text('Total: Bs. ' + formatNumber(item.amount) + ' · ' + item.share.toFixed(2).replace('.', ',') + '% del total general', margin, 41);

          if (item.details.length) {
            var image = reportChartImage(item.details);
            fitImage(image, margin, 45, 136, 137);
            var tableX = 155;
            var tableY = 49;
            pdf.setFont('helvetica', 'bold');
            pdf.setFontSize(7.5);
            pdf.setTextColor(71, 85, 105);
            pdf.text('Área / registro', tableX, tableY);
            pdf.text('Monto (Bs.)', 264, tableY, { align: 'right' });
            pdf.text('%', 284, tableY, { align: 'right' });
            pdf.setDrawColor(203, 213, 225);
            pdf.line(tableX, tableY + 3, 285, tableY + 3);
            tableY += 9;
            pdf.setFont('helvetica', 'normal');
            pdf.setFontSize(7.5);
            pdf.setTextColor(30, 41, 59);
            item.details.forEach(function (row) {
              var rowLines = pdf.splitTextToSize(row.label, 65);
              pdf.text(rowLines, tableX, tableY);
              pdf.text(formatNumber(row.amount), 264, tableY, { align: 'right' });
              pdf.text(row.share.toFixed(1).replace('.', ',') + '%', 284, tableY, { align: 'right' });
              tableY += Math.max(7, rowLines.length * 3.7);
            });
          } else if (item.summary) {
            pdf.setFillColor(248, 250, 252);
            pdf.roundedRect(margin + 14, 58, 105, 38, 2, 2, 'F');
            pdf.setFont('helvetica', 'normal');
            pdf.setFontSize(9);
            pdf.setTextColor(71, 85, 105);
            pdf.text('Registros incluidos', margin + 21, 72);
            pdf.text('Promedio por registro', margin + 21, 86);
            pdf.setFont('helvetica', 'bold');
            pdf.setTextColor(30, 41, 59);
            pdf.text(String(item.summary.count), margin + 112, 72, { align: 'right' });
            pdf.text('Bs. ' + formatNumber(item.summary.average), margin + 112, 86, { align: 'right' });
            pdf.setFont('helvetica', 'normal');
            pdf.setFontSize(8);
            pdf.setTextColor(100, 116, 139);
            pdf.text('El detalle individual se omite de este informe según el nivel de acceso.', margin + 14, 105);
          } else {
            pdf.setFont('helvetica', 'normal');
            pdf.setFontSize(9);
            pdf.setTextColor(100, 116, 139);
            pdf.text('La fuente no contiene un desglose por área disponible para este concepto.', margin + 14, 58);
          }
          addPdfFooter();
        });

        pdf.save('informe-nomina-semestre-II-2026.pdf');
        pdfStatus.textContent = 'Informe PDF descargado.';
      } catch (error) {
        console.error('No se pudo generar el informe de nómina en PDF.', error);
        pdfStatus.textContent = 'No se pudo generar el PDF. Inténtalo de nuevo.';
      } finally {
        pdfButton.disabled = false;
      }
    });
  }

  if (typeof Chart === 'undefined') {
    if (pdfButton && pdfStatus) {
      pdfStatus.textContent = 'No se pudieron cargar los gráficos. Verifica tu conexión e inténtalo de nuevo.';
    }
    return;
  }
})();
</script>
</body>
</html>
