<?php
require_once __DIR__ . '/../vendor/autoload.php';

class concreto_importador
{
    private const PERIODO_INICIO = '2026-11-11';
    private const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const OFFICE_REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const PACKAGE_REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';
    private $con;

    private static $meses = array(
        'ENERO' => 1,
        'FEBRERO' => 2,
        'MARZO' => 3,
        'ABRIL' => 4,
        'MAYO' => 5,
        'JUNIO' => 6,
        'JULIO' => 7,
        'AGOSTO' => 8,
        'SEPTIEMBRE' => 9,
        'OCTUBRE' => 10,
        'NOVIEMBRE' => 11,
        'DICIEMBRE' => 12
    );

    public function __construct($connection)
    {
        $this->con = $connection;
    }

    public function leerEstructurasCosto($path)
    {
        $latestByType = array();
        foreach ($this->leerPrecios($path) as $row) {
            if (($row['tipo'] ?? '') !== 'concreto') {
                continue;
            }
            $sourceCode = (string) ($row['codigo'] ?? '');
            if (strpos($sourceCode, 'COSTO|') === 0) {
                $parts = explode('|', $sourceCode, 3);
                if (count($parts) !== 3) {
                    throw new RuntimeException('El código de un componente de costo no es válido.');
                }
                $sourceType = $parts[1];
                $normalizedCode = 'COSTO|' . preg_replace('/(OK|CORREGIDO)$/', '', $sourceType) . '|' . $parts[2];
            } else {
                $sourceType = $sourceCode;
                $normalizedCode = preg_replace('/(OK|CORREGIDO)$/', '', $sourceCode);
            }
            $type = preg_replace('/(OK|CORREGIDO)$/', '', $sourceType);
            $period = (int) $row['anio'] * 100 + (int) $row['mes'];
            if (!isset($latestByType[$type]) || $period > $latestByType[$type]['period']) {
                $latestByType[$type] = array('period' => $period, 'rows' => array());
            }
            if ($period !== $latestByType[$type]['period']) {
                continue;
            }
            if (isset($latestByType[$type]['rows'][$normalizedCode])) {
                throw new RuntimeException('El libro contiene componentes duplicados para ' . $type . '.');
            }
            $row['codigo'] = $normalizedCode;
            $latestByType[$type]['rows'][$normalizedCode] = $row;
        }

        if (count($latestByType) === 0) {
            throw new RuntimeException('El libro no contiene componentes de costo de concreto por tipo y período.');
        }

        $samplePeriod = max(array_column($latestByType, 'period'));
        $sampleYear = intdiv($samplePeriod, 100);
        $sampleMonth = $samplePeriod % 100;
        $structures = array();
        foreach ($latestByType as $typeData) {
            foreach ($typeData['rows'] as $row) {
                $row['anio'] = $sampleYear;
                $row['mes'] = $sampleMonth;
                $row['periodo_etiqueta'] = 'Muestra aplicable a todos los meses';
                $structures[] = $row;
            }
        }
        return $structures;
    }

    public function importar($archivoMovimientos, $nombreMovimientos, $archivoPrecios = null, $nombrePrecios = null, $cedula = '0')
    {
        $movimientosLeidos = $this->leerMovimientos($archivoMovimientos);
        $movimientos = array();
        $movimientosAnteriores = 0;
        $fechasInvalidas = 0;
        foreach ($movimientosLeidos as $movimiento) {
            if (empty($movimiento['fecha'])) {
                $fechasInvalidas++;
                continue;
            }
            if ($movimiento['fecha'] < self::PERIODO_INICIO) {
                $movimientosAnteriores++;
                continue;
            }
            $movimientos[] = $movimiento;
        }
        $precios = $archivoPrecios !== null && $archivoPrecios !== ''
            ? $this->leerPrecios($archivoPrecios)
            : array();

        if (count($movimientos) === 0) {
            throw new RuntimeException('La hoja MACRO no contiene movimientos con fecha válida desde el 11/11/2026.');
        }

        if (!pg_query($this->con, 'BEGIN')) {
            throw new RuntimeException('No se pudo iniciar la importación: ' . pg_last_error($this->con));
        }

        $batchResult = pg_query_params(
            $this->con,
            'INSERT INTO concreto_importacion
                (cargado_por, archivo_movimientos, archivo_precios, cantidad_registros,
                 movimientos_anteriores, fechas_invalidas)
             VALUES ($1, $2, $3, $4, $5, $6)
             RETURNING id',
            array(
                $cedula,
                basename($nombreMovimientos),
                $nombrePrecios !== null && $nombrePrecios !== '' ? basename($nombrePrecios) : null,
                count($movimientos),
                $movimientosAnteriores,
                $fechasInvalidas
            )
        );
        if (!$batchResult) {
            $this->rollback();
            throw new RuntimeException('No se pudo registrar la importación: ' . pg_last_error($this->con));
        }

        $importacionId = pg_fetch_result($batchResult, 0, 'id');
        foreach ($movimientos as $movimiento) {
            $values = array_merge(array($importacionId), array_values($movimiento));
            $insert = pg_query_params(
                $this->con,
                'INSERT INTO concreto_movimiento
                    (importacion_id, fila_origen, anio, fecha, mes, mes_nombre, boleta,
                     cliente, concepto, tipo_concreto, tipo_abono, cantidad, precio_unitario,
                     monto_despacho, monto_abono, monto_abono_bs, por_cancelar, tasa, banco, referencia,
                     divisa, obra, observacion, clasificacion)
                 VALUES (
                    $1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12,
                    $13, $14, $15, $16, $17, $18, $19, $20, $21, $22, $23, $24
                 )',
                $values
            );
            if (!$insert) {
                $this->rollback();
                throw new RuntimeException(
                    'No se pudo importar la fila ' . $movimiento['fila_origen'] . ': ' . pg_last_error($this->con)
                );
            }
        }

        foreach ($precios as $precio) {
            $insert = pg_query_params(
                $this->con,
                'INSERT INTO concreto_precio_referencia
                    (importacion_id, tipo, anio, mes, codigo, nombre, precio_unitario)
                 VALUES ($1, $2, $3, $4, $5, $6, $7)',
                array_merge(array($importacionId), array_values($precio))
            );
            if (!$insert) {
                $this->rollback();
                throw new RuntimeException('No se pudo guardar una referencia de precio: ' . pg_last_error($this->con));
            }
        }

        if (!pg_query($this->con, 'COMMIT')) {
            $this->rollback();
            throw new RuntimeException('No se pudo confirmar la importación: ' . pg_last_error($this->con));
        }

        return array(
            'id' => (int) $importacionId,
            'registros' => count($movimientos),
            'precios' => count($precios),
            'movimientos_anteriores' => $movimientosAnteriores,
            'fechas_invalidas' => $fechasInvalidas
        );
    }

    public function obtenerImportaciones($soloMovimientos = false)
    {
        $periodFilter = $soloMovimientos ? 'WHERE archivo_precios IS NULL' : '';
        $result = pg_query(
            $this->con,
            'SELECT id, archivo_movimientos, archivo_precios, cantidad_registros,
                    movimientos_anteriores, fechas_invalidas, fecha_carga
             FROM concreto_importacion
             ' . $periodFilter . '
             ORDER BY fecha_carga DESC, id DESC'
        );
        if (!$result) {
            throw new RuntimeException('No se pudieron consultar las importaciones: ' . pg_last_error($this->con));
        }

        $rows = array();
        while ($row = pg_fetch_assoc($result)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function obtenerDatosImportacion($id)
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new InvalidArgumentException('Selecciona una importación válida.');
        }

        $movementResult = pg_query_params(
            $this->con,
            'SELECT fila_origen, anio, fecha::text, mes, mes_nombre, boleta, cliente,
                    concepto, tipo_concreto, tipo_abono, cantidad::text,
                    precio_unitario::text, monto_despacho::text, monto_abono::text, monto_abono_bs::text,
                    por_cancelar::text, tasa::text, banco, referencia, divisa, obra,
                    observacion, clasificacion
             FROM concreto_movimiento
             WHERE importacion_id = $1
             ORDER BY fecha NULLS LAST, fila_origen',
            array($id)
        );
        if (!$movementResult) {
            throw new RuntimeException('No se pudieron consultar los movimientos: ' . pg_last_error($this->con));
        }

        $movements = array();
        while ($row = pg_fetch_assoc($movementResult)) {
            if (self::esClienteIncobrable($row['cliente'])) {
                $row['clasificacion'] = 'incobrable';
            }
            $movements[] = $row;
        }

        $priceResult = pg_query_params(
            $this->con,
            'SELECT tipo, anio, mes, codigo, nombre, precio_unitario::text
             FROM concreto_precio_referencia
             WHERE importacion_id = $1',
            array($id)
        );
        if (!$priceResult) {
            throw new RuntimeException('No se pudieron consultar los precios de referencia: ' . pg_last_error($this->con));
        }

        $prices = array();
        while ($row = pg_fetch_assoc($priceResult)) {
            $key = $row['tipo'] . ':' . (int) $row['anio'] . ':' . (int) $row['mes'] . ':' . $row['codigo'];
            $prices[$key] = (float) $row['precio_unitario'];
        }

        $costComponents = array();
        $componentResult = pg_query_params(
            $this->con,
            "SELECT anio, mes, codigo, nombre, precio_unitario::text
             FROM concreto_precio_referencia
             WHERE importacion_id = $1 AND tipo = 'concreto' AND codigo LIKE 'COSTO|%'",
            array($id)
        );
        if (!$componentResult) {
            throw new RuntimeException('No se pudieron consultar los componentes de costo: ' . pg_last_error($this->con));
        }
        while ($row = pg_fetch_assoc($componentResult)) {
            $parts = explode('|', $row['codigo'], 3);
            if (count($parts) !== 3) {
                continue;
            }
            $key = (int) $row['anio'] . ':' . (int) $row['mes'] . ':' . $parts[1];
            $costComponents[$key][] = array(
                'codigo' => $parts[2],
                'nombre' => $row['nombre'],
                'precio_unitario' => (float) $row['precio_unitario']
            );
        }

        return array('movimientos' => $movements, 'precios' => $prices, 'componentes_costo' => $costComponents);
    }

    private function leerMovimientos($path)
    {
        $rows = $this->leerHoja($path, 'MACRO');
        if ($rows === null) {
            throw new RuntimeException('El archivo de movimientos debe contener una hoja llamada MACRO.');
        }
        $tableEndRow = $this->obtenerUltimaFilaTabla($path, 'MACRO');

        $row7 = $rows[7] ?? array();
        $colMap = array();
        foreach ($row7 as $colLetter => $cellVal) {
            $norm = self::normalizarTexto($cellVal);
            if ($norm !== '') {
                $colMap[$norm] = $colLetter;
            }
        }

        $getCol = function($name, $fallback) use ($colMap) {
            return $colMap[$name] ?? $fallback;
        };

        $colAnio = $getCol('AÑO', $getCol('ANO', 'A'));
        $colFecha = $getCol('FECHA', 'B');
        $colMes = $getCol('MES', 'C');
        $colBoleta = $getCol('NUMERO DE BOLETA', $getCol('BOLETA', 'D'));
        $colCliente = $getCol('CLIENTE', 'E');
        $colConcepto = $getCol('CONCEPTO', 'F');
        $colTipo = $getCol('TIPO', 'G');
        $colAbono = $getCol('ABONO', 'H');
        $colCantidad = $colMap['CANTIDAD'] ?? $colMap['CANTIDAD '] ?? 'I';
        $colPU = $colMap['P.U ($)'] ?? $colMap['P.U'] ?? $colMap['PU ($)'] ?? 'J';
        $colDespacho = $colMap['DESPACHO MONTO ($)'] ?? $colMap['DESPACHO MONTO'] ?? 'K';
        $colMontoAbono = $colMap['ABONO MONTO ($)'] ?? $colMap['ABONO MONTO'] ?? 'L';
        $colMontoAbonoBs = $colMap['ABONO BS'] ?? $colMap['ABONO MONTO BS'] ?? $colMap['ABONO MONTO (BS)'] ?? null;
        $colPorCancelar = $colMap['POR CANCELAR'] ?? null;
        $colTasa = $getCol('TASA', 'N');
        $colBanco = $getCol('BANCO', 'O');
        $colRef = $getCol('REFERENCIA', 'P');
        $colDivisa = $getCol('DIVISA', 'Q');
        $colObra = $getCol('OBRA', 'R');
        $colObs = $getCol('OBSERVACION', 'S');

        $movements = array();
        $lastRow = max(array_keys($rows));
        if ($tableEndRow !== null) {
            $lastRow = min($lastRow, $tableEndRow);
        }
        if ($lastRow > 10000) {
            throw new RuntimeException('El archivo excede el máximo permitido de 10.000 filas.');
        }

        $formulaSpreadsheet = null;
        $formulaWorksheet = null;
        $getFormulaValue = function ($coordinate) use ($path, $colMap, &$formulaSpreadsheet, &$formulaWorksheet) {
            if ($formulaWorksheet === null) {
                $formulaSpreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
                $formulaWorksheet = $formulaSpreadsheet->getSheetByName('MACRO');
                if ($formulaWorksheet === null) {
                    throw new RuntimeException('No se pudo cargar la hoja MACRO para calcular fórmulas.');
                }
            }

            $cell = $formulaWorksheet->getCell($coordinate);
            if ($cell->getDataType() !== \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_FORMULA) {
                return null;
            }

            $formula = (string) $cell->getValue();
            if (strpos($formula, '[#This Row]') !== false) {
                preg_match('/^([A-Z]+)(\d+)$/', $coordinate, $coordinateParts);
                $rowNumber = isset($coordinateParts[2]) ? (int) $coordinateParts[2] : 0;
                $directFormula = preg_replace_callback(
                    '/[A-Za-z_][A-Za-z0-9_]*\[\[#This Row\],\[([^\]]+)\]\]/',
                    function ($matches) use ($colMap, $rowNumber) {
                        $header = self::normalizarTexto($matches[1]);
                        if (!isset($colMap[$header])) {
                            return $matches[0];
                        }
                        return $colMap[$header] . $rowNumber;
                    },
                    $formula
                );
                if ($directFormula !== $formula) {
                    $calculation = \PhpOffice\PhpSpreadsheet\Calculation\Calculation::getInstance($formulaSpreadsheet);
                    $value = $calculation->calculateFormula(
                        $directFormula,
                        $coordinate,
                        $formulaWorksheet->getCell($coordinate)
                    );
                    if (is_string($value) && preg_match('/^#/', $value)) {
                        throw new RuntimeException('No se pudo calcular la fórmula de la celda ' . $coordinate . ': ' . $value);
                    }
                    return $value;
                }
            }

            $value = $cell->getCalculatedValue();
            if (is_string($value) && preg_match('/^#/', $value)) {
                throw new RuntimeException('No se pudo calcular la fórmula de la celda ' . $coordinate . ': ' . $value);
            }
            return $value;
        };

        for ($row = 8; $row <= $lastRow; $row++) {
            $rData = $rows[$row] ?? array();
            $sourceColumns = array(
                'A' => $colAnio,
                'B' => $colFecha,
                'C' => $colMes,
                'D' => $colBoleta,
                'E' => $colCliente,
                'F' => $colConcepto,
                'G' => $colTipo,
                'H' => $colAbono,
                'I' => $colCantidad,
                'J' => $colPU,
                'K' => $colDespacho,
                'L' => $colMontoAbono,
                'M' => $colMontoAbonoBs,
                'N' => $colPorCancelar,
                'O' => $colTasa,
                'P' => $colBanco,
                'Q' => $colRef,
                'R' => $colDivisa,
                'S' => $colObra,
                'T' => $colObs
            );
            $values = array();
            foreach ($sourceColumns as $key => $column) {
                $value = $column !== null ? ($rData[$column] ?? null) : null;
                if ($column !== null) {
                    $formulaValue = $getFormulaValue($column . $row);
                    if ($formulaValue !== null) {
                        $value = $formulaValue;
                    }
                }
                $values[$key] = $value;
            }
            if ($this->filaVacia($values)) {
                continue;
            }

            $sourceYear = $this->nullableInteger($values['A']);
            $sourceMonth = self::mesNumero($values['C']);
            $date = $this->parseDate($values['B']);
            if ($date !== null &&
                (($sourceYear !== null && $sourceYear !== (int) $date->format('Y')) ||
                 ($sourceMonth !== null && $sourceMonth !== (int) $date->format('n')))) {
                $date = null;
            }
            $month = $date ? (int) $date->format('n') : $sourceMonth;
            $year = $date ? (int) $date->format('Y') : $sourceYear;
            $monthName = $month ? self::mesNombre($month) : self::texto($values['C']);
            $classification = self::clasificacionMovimiento($values['E'], $values['S']);

            $movements[] = array(
                'fila_origen' => $row,
                'anio' => $year,
                'fecha' => $date ? $date->format('Y-m-d') : null,
                'mes' => $month,
                'mes_nombre' => $monthName !== '' ? $monthName : null,
                'boleta' => self::nullableText($values['D']),
                'cliente' => self::nullableText($values['E']),
                'concepto' => self::nullableText($values['F']),
                'tipo_concreto' => self::nullableText($values['G']),
                'tipo_abono' => self::nullableText($values['H']),
                'cantidad' => $this->nullableNumber($values['I']),
                'precio_unitario' => $this->nullableNumber($values['J']),
                'monto_despacho' => $this->nullableNumber($values['K']),
                'monto_abono' => $this->nullableNumber($values['L']),
                'monto_abono_bs' => $this->nullableNumber($values['M']),
                'por_cancelar' => $this->nullableNumber($values['N']),
                'tasa' => $this->nullableNumber($values['O']),
                'banco' => self::nullableText($values['P']),
                'referencia' => self::nullableText($values['Q']),
                'divisa' => self::nullableText($values['R']),
                'obra' => self::nullableText($values['S']),
                'observacion' => self::nullableText($values['T']),
                'clasificacion' => $classification
            );
        }

        return $movements;
    }

    private function obtenerUltimaFilaTabla($path, $sheetName)
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo Excel.');
        }

        try {
            $workbook = $this->leerXmlZip($zip, 'xl/workbook.xml');
            $workbookRelationships = $this->leerXmlZip($zip, 'xl/_rels/workbook.xml.rels');
            if ($workbook === null || $workbookRelationships === null) {
                throw new RuntimeException('El archivo no contiene una estructura Excel válida.');
            }

            $sheetTargets = $this->mapearRelaciones($workbookRelationships);
            $worksheetPath = null;
            foreach ($workbook->getElementsByTagNameNS(self::MAIN_NS, 'sheet') as $sheet) {
                if (self::normalizarTexto($sheet->getAttribute('name')) !== self::normalizarTexto($sheetName)) {
                    continue;
                }
                $relationshipId = $sheet->getAttributeNS(self::OFFICE_REL_NS, 'id');
                if (!isset($sheetTargets[$relationshipId])) {
                    throw new RuntimeException('No se encontró la ubicación de la hoja MACRO.');
                }
                $worksheetPath = $sheetTargets[$relationshipId];
                break;
            }
            if ($worksheetPath === null) {
                return null;
            }

            $worksheet = $this->leerXmlZip($zip, $worksheetPath);
            if ($worksheet === null) {
                throw new RuntimeException('No se pudo leer la hoja MACRO.');
            }
            $tableParts = $worksheet->getElementsByTagNameNS(self::MAIN_NS, 'tablePart');
            if ($tableParts->length === 0) {
                return null;
            }

            $worksheetDirectory = dirname($worksheetPath);
            $worksheetRelationshipsPath = $worksheetDirectory . '/_rels/' . basename($worksheetPath) . '.rels';
            $worksheetRelationships = $this->leerXmlZip($zip, $worksheetRelationshipsPath);
            if ($worksheetRelationships === null) {
                throw new RuntimeException('No se encontraron las relaciones de la tabla de MACRO.');
            }

            $tableTargets = array();
            foreach ($worksheetRelationships->getElementsByTagNameNS(self::PACKAGE_REL_NS, 'Relationship') as $relation) {
                $tableTargets[$relation->getAttribute('Id')] = $this->resolverRutaZip(
                    $worksheetDirectory,
                    $relation->getAttribute('Target')
                );
            }

            foreach ($tableParts as $tablePart) {
                $relationshipId = $tablePart->getAttributeNS(self::OFFICE_REL_NS, 'id');
                if (!isset($tableTargets[$relationshipId])) {
                    throw new RuntimeException('No se encontró la definición de la tabla de MACRO.');
                }
                $table = $this->leerXmlZip($zip, $tableTargets[$relationshipId]);
                if ($table === null) {
                    throw new RuntimeException('No se pudo leer la definición de la tabla de MACRO.');
                }
                $tableNodes = $table->getElementsByTagNameNS(self::MAIN_NS, 'table');
                $tableNode = $tableNodes->length > 0 ? $tableNodes->item(0) : null;
                $reference = $tableNode !== null ? $tableNode->getAttribute('ref') : '';
                if (preg_match('/:\$?[A-Z]+\$?(\d+)$/i', $reference, $matches)) {
                    $lastRow = (int) $matches[1];
                    $totalsRowCount = (int) ($tableNode->getAttribute('totalsRowCount') ?: 0);
                    if ($totalsRowCount === 0 && $tableNode->getAttribute('totalsRowShown') === '1') {
                        $totalsRowCount = 1;
                    }
                    return max(1, $lastRow - $totalsRowCount);
                }
                throw new RuntimeException('El rango de la tabla de MACRO no es válido.');
            }

            return null;
        } finally {
            $zip->close();
        }
    }

    private function resolverRutaZip($baseDirectory, $target)
    {
        $target = str_replace('\\', '/', $target);
        $resolved = strpos($target, '/') === 0
            ? ltrim($target, '/')
            : $baseDirectory . '/' . $target;
        $segments = array();
        foreach (explode('/', $resolved) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }
        return implode('/', $segments);
    }

    private function leerPrecios($path)
    {
        $sheet = $this->leerPrimeraHojaConPrefijo($path, 'RESUMEN CONCRETO');
        if ($sheet === null) {
            throw new RuntimeException('El archivo de precios no contiene la hoja mensual RESUMEN CONCRETO.');
        }

        $lastColumn = 0;
        foreach ($sheet as $cells) {
            foreach (array_keys($cells) as $columnName) {
                $lastColumn = max($lastColumn, self::columnNumber($columnName));
            }
        }
        $periods = array();
        for ($column = 1; $column <= $lastColumn; $column++) {
            $columnName = self::columnName($column);
            $heading = self::texto($sheet[3][$columnName] ?? '');
            if (preg_match('/^([A-ZÁÉÍÓÚÑ]+)\s+(\d{4})$/u', self::normalizarTexto($heading), $matches)) {
                $month = self::mesNumero($matches[1]);
                if ($month) {
                    $periods[] = array('start' => $column, 'month' => $month, 'year' => (int) $matches[2]);
                }
            }
        }
        if (count($periods) === 0) {
            throw new RuntimeException('No se encontraron encabezados mensuales con año en la hoja de precios.');
        }

        $prices = array();
        foreach ($periods as $index => $period) {
            $end = isset($periods[$index + 1])
                ? $periods[$index + 1]['start'] - 1
                : min($lastColumn, $period['start'] + 17);
            for ($column = $period['start']; $column <= $end; $column++) {
                $columnName = self::columnName($column);
                $product = self::normalizarCemento($sheet[4][$columnName] ?? '');
                $priceHeader = self::normalizarTexto($sheet[5][$columnName] ?? '');
                $price = $this->nullableNumber($sheet[6][$columnName] ?? null);
                if ($product === '' || $price === null || strpos($priceHeader, 'P.U') === false) {
                    continue;
                }
                $prices[] = array(
                    'tipo' => 'concreto',
                    'anio' => $period['year'],
                    'mes' => $period['month'],
                    'codigo' => $product,
                    'nombre' => $product,
                    'precio_unitario' => $price
                );

                foreach (range(8, 14) as $componentRow) {
                    $componentName = self::normalizarTexto($sheet[$componentRow]['A'] ?? '');
                    if ($componentName === '') {
                        continue;
                    }
                    $componentPrice = $this->nullableNumber($sheet[$componentRow][$columnName] ?? null);
                    $componentCode = preg_replace('/[^A-Z0-9]+/', '_', $componentName);
                    $prices[] = array(
                        'tipo' => 'concreto',
                        'anio' => $period['year'],
                        'mes' => $period['month'],
                        'codigo' => 'COSTO|' . $product . '|' . trim($componentCode, '_'),
                        'nombre' => $componentName,
                        'precio_unitario' => $componentPrice ?? 0
                    );
                }
            }
        }

        $prices = array_merge($prices, $this->preciosAdicionales($sheet));
        return $prices;
    }

    private function preciosAdicionales($sheet)
    {
        $references = array();
        $fromWorkbook = array();
        foreach ($sheet as $row) {
            $label = self::normalizarTexto($row['A'] ?? '');
            $amount = $this->nullableNumber($row['D'] ?? null);
            if ($amount !== null && $label !== '') {
                $fromWorkbook[$label] = $amount;
            }
        }

        $addons = array(
            'HIDROFUGO' => array('HIDROFUGO', 18),
            'MACROFIBRA' => array('MACROFIBRA', 10),
            'MICROFIBRA' => array('MICROFIBRA', 15),
            'ACELERANTE' => array('ACELERANTE', 30),
            'SERVICIO_BOMBEO' => array('SERVICIO DE BOMBEO', $fromWorkbook['SERVICIO DE BOMBEO'] ?? 550),
            'RECARGO_PEDIDO' => array('RECARGO DE PEDIDO', $fromWorkbook['RECARGO DE PEDIDO'] ?? 20),
            'RECARGO_DISTANCIA' => array('RECARGO POR DISTANCIA', $fromWorkbook['RECARGO POR DISTANCIA'] ?? 12.5),
            'RECARGO_PEAJE' => array('RECARGO PEAJE', 10),
            'ADICIONAL_BOMBEADORA' => array('ADICIONAL BOMBEADORA', 333)
        );
        foreach ($addons as $code => $addon) {
            $references[] = array(
                'tipo' => 'adicional',
                'anio' => 0,
                'mes' => 0,
                'codigo' => $code,
                'nombre' => $addon[0],
                'precio_unitario' => $addon[1]
            );
        }

        return $references;
    }

    private function leerPrimeraHojaConPrefijo($path, $prefix)
    {
        return $this->leerHojaPorNombre($path, $prefix, true);
    }

    private function leerHoja($path, $sheetName)
    {
        return $this->leerHojaPorNombre($path, $sheetName, false);
    }

    private function leerHojaPorNombre($path, $name, $prefix)
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo Excel.');
        }

        try {
            $workbook = $this->leerXmlZip($zip, 'xl/workbook.xml');
            $relationships = $this->leerXmlZip($zip, 'xl/_rels/workbook.xml.rels');
            if ($workbook === null || $relationships === null) {
                throw new RuntimeException('El archivo no contiene una estructura Excel válida.');
            }

            $targets = $this->mapearRelaciones($relationships);
            $sharedStrings = $this->leerCadenasCompartidas($zip);
            foreach ($workbook->getElementsByTagNameNS(self::MAIN_NS, 'sheet') as $sheet) {
                $sheetName = self::normalizarTexto($sheet->getAttribute('name'));
                $wantedName = self::normalizarTexto($name);
                $matches = $prefix
                    ? strpos($sheetName, $wantedName) === 0
                    : $sheetName === $wantedName;
                if (!$matches) {
                    continue;
                }

                $relationshipId = $sheet->getAttributeNS(self::OFFICE_REL_NS, 'id');
                if (!isset($targets[$relationshipId])) {
                    throw new RuntimeException('No se encontró la ubicación de la hoja solicitada.');
                }
                return $this->leerHojaDesdeZip($zip, $targets[$relationshipId], $sharedStrings);
            }
            return null;
        } finally {
            $zip->close();
        }
    }

    private function leerHojaDesdeZip($zip, $target, $sharedStrings)
    {
        $document = $this->leerXmlZip($zip, $target);
        if ($document === null) {
            throw new RuntimeException('No se pudo leer una hoja del archivo Excel.');
        }

        $rows = array();
        foreach ($document->getElementsByTagNameNS(self::MAIN_NS, 'row') as $rowNode) {
            $rowNumber = (int) $rowNode->getAttribute('r');
            if ($rowNumber < 1) {
                continue;
            }
            foreach ($rowNode->getElementsByTagNameNS(self::MAIN_NS, 'c') as $cell) {
                $reference = strtoupper($cell->getAttribute('r'));
                if (!preg_match('/^([A-Z]+)(\d+)$/', $reference, $matches)) {
                    continue;
                }

                $type = $cell->getAttribute('t');
                if ($type === 'inlineStr') {
                    $value = '';
                    foreach ($cell->getElementsByTagNameNS(self::MAIN_NS, 't') as $textNode) {
                        $value .= $textNode->textContent;
                    }
                } else {
                    $valueNode = $cell->getElementsByTagNameNS(self::MAIN_NS, 'v')->item(0);
                    $value = $valueNode ? $valueNode->textContent : '';
                    if ($type === 's') {
                        $value = $sharedStrings[(int) $value] ?? '';
                    } elseif ($type === 'b') {
                        $value = $value === '1' ? '1' : '0';
                    }
                }
                $rows[$rowNumber][$matches[1]] = $value;
            }
        }
        ksort($rows);
        return $rows;
    }

    private function leerXmlZip($zip, $path)
    {
        $contents = $zip->getFromName($path);
        if ($contents === false) {
            return null;
        }

        $document = new DOMDocument();
        $previousErrorMode = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($contents, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);
        if (!$loaded) {
            throw new RuntimeException('El archivo Excel contiene XML inválido.');
        }
        return $document;
    }

    private function mapearRelaciones($relationships)
    {
        $targets = array();
        foreach ($relationships->getElementsByTagNameNS(self::PACKAGE_REL_NS, 'Relationship') as $relation) {
            $target = str_replace('\\', '/', $relation->getAttribute('Target'));
            if (strpos($target, '/') === 0) {
                $resolved = ltrim($target, '/');
            } elseif (strpos($target, 'xl/') === 0) {
                $resolved = $target;
            } else {
                $resolved = 'xl/' . $target;
            }

            $segments = array();
            foreach (explode('/', $resolved) as $segment) {
                if ($segment === '' || $segment === '.') {
                    continue;
                }
                if ($segment === '..') {
                    array_pop($segments);
                    continue;
                }
                $segments[] = $segment;
            }
            $targets[$relation->getAttribute('Id')] = implode('/', $segments);
        }
        return $targets;
    }

    private function leerCadenasCompartidas($zip)
    {
        $document = $this->leerXmlZip($zip, 'xl/sharedStrings.xml');
        if ($document === null) {
            return array();
        }

        $strings = array();
        foreach ($document->getElementsByTagNameNS(self::MAIN_NS, 'si') as $item) {
            $text = '';
            foreach ($item->getElementsByTagNameNS(self::MAIN_NS, 't') as $textNode) {
                $text .= $textNode->textContent;
            }
            $strings[] = $text;
        }
        return $strings;
    }

    private function parseDate($value)
    {
        if (is_numeric($value) && (float) $value > 0) {
            $days = (int) floor((float) $value);
            return (new DateTimeImmutable('1899-12-30'))->modify('+' . $days . ' days');
        }
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $text, $matches)) {
            $date = DateTimeImmutable::createFromFormat(
                '!Y-n-j',
                $matches[1] . '-' . (int) $matches[2] . '-' . (int) $matches[3]
            );
            $expected = $matches[1] . '-' . str_pad($matches[2], 2, '0', STR_PAD_LEFT) . '-' .
                str_pad($matches[3], 2, '0', STR_PAD_LEFT);
            return $date !== false && $date->format('Y-m-d') === $expected ? $date : null;
        }
        if (preg_match('/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/', $text, $matches)) {
            $date = DateTimeImmutable::createFromFormat(
                '!j-n-Y',
                (int) $matches[1] . '-' . (int) $matches[2] . '-' . $matches[3]
            );
            $expected = str_pad($matches[3], 4, '0', STR_PAD_LEFT) . '-' .
                str_pad($matches[2], 2, '0', STR_PAD_LEFT) . '-' .
                str_pad($matches[1], 2, '0', STR_PAD_LEFT);
            return $date !== false && $date->format('Y-m-d') === $expected ? $date : null;
        }
        return null;
    }

    private function nullableNumber($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (string) $value : null;
        }

        $number = trim(str_replace(array('$', ' ', "\xc2\xa0"), '', (string) $value));
        if ($number === '' || !preg_match('/^-?(?:\d+(?:[.,]\d+)*|[.,]\d+)$/', $number)) {
            return null;
        }
        if (strpos($number, ',') !== false && strpos($number, '.') !== false) {
            if (strrpos($number, ',') > strrpos($number, '.')) {
                $number = str_replace('.', '', $number);
                $number = str_replace(',', '.', $number);
            } else {
                $number = str_replace(',', '', $number);
            }
        } else {
            $number = str_replace(',', '.', $number);
        }
        return is_numeric($number) ? $number : null;
    }

    private static function columnNumber($column)
    {
        $number = 0;
        foreach (str_split(strtoupper($column)) as $character) {
            $number = $number * 26 + ord($character) - 64;
        }
        return $number;
    }

    private static function columnName($number)
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)) . $name;
            $number = intdiv($number, 26);
        }
        return $name;
    }

    private function nullableInteger($value)
    {
        $number = $this->nullableNumber($value);
        return $number !== null ? (int) $number : null;
    }

    private function filaVacia($values)
    {
        foreach ($values as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return false;
            }
        }
        return true;
    }

    private function rollback()
    {
        pg_query($this->con, 'ROLLBACK');
    }

    private static function normalizarCemento($value)
    {
        return preg_replace('/\s+/', '', self::normalizarTexto($value));
    }

    private static function normalizarTexto($value)
    {
        $text = trim((string) $value);
        if (function_exists('iconv')) {
            $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($converted !== false) {
                $text = $converted;
            }
        }
        return strtoupper(preg_replace('/\s+/', ' ', $text));
    }

    public static function esClienteIncobrable($cliente)
    {
        return strpos(self::normalizarTexto($cliente), 'ACM VERAGACHA') !== false;
    }

    public static function esClienteAbonosZelle($cliente)
    {
        return strpos(self::normalizarTexto($cliente), 'ZOILY DUNO') !== false;
    }

    private static function clasificacionMovimiento($cliente, $obra)
    {
        $statusText = self::normalizarTexto($obra);
        if (self::esClienteIncobrable($cliente) ||
            strpos($statusText, 'CUENTA INCOBRABLE') !== false) {
            return 'incobrable';
        }
        return strpos($statusText, 'CRUCE') !== false ? 'cruce' : 'normal';
    }

    private static function texto($value)
    {
        return trim((string) $value);
    }

    private static function nullableText($value)
    {
        $text = self::texto($value);
        return $text === '' ? null : $text;
    }

    private static function mesNumero($value)
    {
        $name = self::normalizarTexto($value);
        foreach (self::$meses as $month => $number) {
            if ($name !== '' && (strpos($name, $month) === 0 || strpos($month, $name) === 0)) {
                return $number;
            }
        }
        return null;
    }

    private static function mesNombre($month)
    {
        $names = array(
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        );
        return $names[(int) $month] ?? '';
    }
}
