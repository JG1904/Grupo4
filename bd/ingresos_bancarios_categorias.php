<?php

require_once __DIR__ . '/conciliacion_ingresos_semestre_ii.php';

function ingresos_bancarios_categorias_lista()
{
    return array(
        'planta_asfalto' => 'Planta de asfalto',
        'concreto' => 'Concreto',
        'agregados' => 'Agregados',
        'obras' => 'Obras',
        'alquiler_maquinaria' => 'Alquiler de maquinaria',
        'agregados_2' => 'Agregados 2',
        'comisiones' => 'Comisiones de venta',
        'iva' => 'Ingresos por IVA',
        'por_definir' => 'Por definir',
        'otros' => 'Otros conceptos / por revisar',
    );
}

function ingresos_bancarios_categorias_normalizar_tipo($tipo)
{
    $tipo = strtoupper(trim((string) $tipo));
    $tipo = strtr($tipo, array(
        'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
    ));
    $tipo = preg_replace('/[^A-Z0-9]+/u', ' ', $tipo);

    return trim(preg_replace('/\s+/u', ' ', $tipo));
}

function ingresos_bancarios_categorias_clasificar($tipo)
{
    $tipo = ingresos_bancarios_categorias_normalizar_tipo($tipo);

    if (in_array($tipo, array('ASFALTO', 'PLANTA ASFALTO', 'PLANTA DE ASFALTO'), true)) {
        return 'planta_asfalto';
    }
    if ($tipo === 'CONCRETO') {
        return 'concreto';
    }
    if (in_array($tipo, array('AGREGADOS', 'PIEDRA PICADA', 'ARENA', 'ARENA CERNIDA', 'GRAVILLA', 'GRANZON', 'RIPIO ASFALTICO'), true)) {
        return 'agregados';
    }
    if ($tipo === 'AGREGADOS 2') {
        return 'agregados_2';
    }
    if ($tipo === 'ALQUILER MAQUINARIA') {
        return 'alquiler_maquinaria';
    }
    if ($tipo === 'POR DEFINIR') {
        return 'por_definir';
    }
    if (strpos($tipo, 'COMISION') === 0) {
        return 'comisiones';
    }
    if (preg_match('/^(?:DIFERENCIAL )?IVA(?: VENTAS)?(?: \d+)?$/u', $tipo) === 1
        || strpos($tipo, 'DIFERENCIAL IVA VENTAS') === 0) {
        return 'iva';
    }

    $obras = array(
        'INGRESO OBRA IFE',
        'TAGUANES',
        'CIRCUNVALACION NORTE',
        'CARRETERA VIEJA',
        'LOMAS DE LEON',
        'LARA TRUJILLO',
        'AGUADA GRANDE',
        'CHABASQUEN',
        'CHIVACOA',
        'INGRESOS PUENTE',
        'VERTEDERO',
        'CORPOELEC MEDITERRANEO',
        'GALCONCRET',
    );
    if (in_array($tipo, $obras, true)
        || strpos($tipo, 'INGRESO OBRA ') === 0
        || strpos($tipo, 'OBRA ') === 0
        || strpos($tipo, 'OBRAS ') === 0) {
        return 'obras';
    }

    return 'otros';
}

function ingresos_bancarios_categorias_numero($valor)
{
    if ($valor === null || $valor === '') {
        return null;
    }
    if (is_numeric($valor)) {
        return (float) $valor;
    }

    return bancos_conciliacion_monto_es($valor);
}

function ingresos_bancarios_categorias_agregar_fila(&$filas, $mes, $mesNombre, $hoja, $fila, $fecha, $referencia, $descripcion, $montoBs, $montoUsd, $tipo, $cliente, $banco)
{
    $montoBs = ingresos_bancarios_categorias_numero($montoBs);
    $montoUsd = ingresos_bancarios_categorias_numero($montoUsd);
    if (($montoBs === null || $montoBs <= 0) && ($montoUsd === null || $montoUsd <= 0)) {
        return;
    }

    $tipo = trim((string) $tipo);
    $filas[] = array(
        'mes' => $mes,
        'mes_nombre' => $mesNombre,
        'fecha' => $fecha,
        'categoria' => ingresos_bancarios_categorias_clasificar($tipo),
        'tipo' => $tipo !== '' ? $tipo : 'Sin tipo asignado',
        'banco' => $banco,
        'referencia' => trim((string) $referencia),
        'descripcion' => trim((string) $descripcion),
        'cliente' => trim((string) $cliente),
        'monto_bs' => $montoBs,
        'monto_usd' => $montoUsd,
        'hoja' => $hoja,
        'fila' => $fila,
    );
}

function ingresos_bancarios_categorias_cargar()
{
    $meses = ingresos_semestre_ii_meses();
    $filas = array();

    foreach ($meses as $mes => $configuracionMes) {
        $ruta = __DIR__ . '/../storage/private/bancos_' . $configuracionMes['carpeta'] . '_2026' . DIRECTORY_SEPARATOR . $configuracionMes['libro'];
        if (!is_file($ruta) || !is_readable($ruta)) {
            throw new RuntimeException('No está disponible el libro bancario de ' . $configuracionMes['nombre'] . ' de 2026.');
        }

        $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
        $lector->setReadDataOnly(true);
        $libro = $lector->load($ruta);

        foreach ($libro->getWorksheetIterator() as $hoja) {
            $nombreHoja = trim($hoja->getTitle());
            $encabezados = array();
            foreach (array('A', 'B', 'C', 'D', 'E', 'F', 'G', 'H') as $columna) {
                $encabezados[] = strtoupper(trim((string) $hoja->getCell($columna . '1')->getValue()));
            }

            if ($encabezados[0] === 'FECHA'
                && $encabezados[1] === 'DESCRIPCION'
                && $encabezados[2] === 'MONTO $'
                && $encabezados[3] === 'TIPO DE INGRESO') {
                for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
                    $fecha = bancos_conciliacion_fecha($hoja->getCell('A' . $fila)->getValue());
                    if ($fecha === null || substr($fecha, 0, 7) !== $mes || ($mes === '2026-11' && $fecha > '2026-11-10')) {
                        continue;
                    }
                    ingresos_bancarios_categorias_agregar_fila(
                        $filas,
                        $mes,
                        $configuracionMes['nombre'],
                        $nombreHoja,
                        $fila,
                        $fecha,
                        '',
                        $hoja->getCell('B' . $fila)->getFormattedValue(),
                        null,
                        $hoja->getCell('C' . $fila)->getCalculatedValue(),
                        $hoja->getCell('D' . $fila)->getFormattedValue(),
                        $hoja->getCell('E' . $fila)->getFormattedValue(),
                        'Otros ingresos (sin cuenta individual)'
                    );
                }
                continue;
            }

            if ($encabezados[0] !== 'FECHA'
                || $encabezados[1] !== 'REFERENCIA'
                || $encabezados[2] !== 'DESCRIPCION'
                || $encabezados[3] !== 'MONTO'
                || $encabezados[6] !== 'TIPO DE INGRESO') {
                continue;
            }

            for ($fila = 2; $fila <= $hoja->getHighestDataRow(); $fila++) {
                $fecha = bancos_conciliacion_fecha($hoja->getCell('A' . $fila)->getValue());
                if ($fecha === null || substr($fecha, 0, 7) !== $mes || ($mes === '2026-11' && $fecha > '2026-11-10')) {
                    continue;
                }

                ingresos_bancarios_categorias_agregar_fila(
                    $filas,
                    $mes,
                    $configuracionMes['nombre'],
                    $nombreHoja,
                    $fila,
                    $fecha,
                    $hoja->getCell('B' . $fila)->getFormattedValue(),
                    $hoja->getCell('C' . $fila)->getFormattedValue(),
                    $hoja->getCell('D' . $fila)->getCalculatedValue(),
                    $hoja->getCell('F' . $fila)->getCalculatedValue(),
                    $hoja->getCell('G' . $fila)->getFormattedValue(),
                    $hoja->getCell('H' . $fila)->getFormattedValue(),
                    $nombreHoja
                );
            }
        }

        $libro->disconnectWorksheets();
        unset($libro);
    }

    usort($filas, function ($izquierda, $derecha) {
        $ordenFecha = strcmp($derecha['fecha'], $izquierda['fecha']);
        if ($ordenFecha !== 0) {
            return $ordenFecha;
        }

        return strcmp($izquierda['banco'], $derecha['banco']);
    });

    return array('meses' => $meses, 'filas' => $filas, 'categorias' => ingresos_bancarios_categorias_lista());
}
