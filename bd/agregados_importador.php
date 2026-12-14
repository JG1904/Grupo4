<?php

class agregados_importador
{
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

    public function importar($archivoMovimientos, $nombreMovimientos, $archivoApu, $nombreApu, $cedula)
    {
        $hayRutaMovimientos = is_string($archivoMovimientos) && trim($archivoMovimientos) !== '';
        $hayNombreMovimientos = is_string($nombreMovimientos) && trim($nombreMovimientos) !== '';
        $hayRutaApu = is_string($archivoApu) && trim($archivoApu) !== '';
        $hayNombreApu = is_string($nombreApu) && trim($nombreApu) !== '';

        if ($hayRutaMovimientos !== $hayNombreMovimientos || $hayRutaApu !== $hayNombreApu) {
            throw new InvalidArgumentException('Los datos de cada archivo deben enviarse completos.');
        }
        if (!$hayRutaMovimientos && !$hayRutaApu) {
            throw new InvalidArgumentException('Selecciona al menos el libro de movimientos o el APU.');
        }

        $movimientos = $hayRutaMovimientos ? $this->leerMovimientos($archivoMovimientos) : array();
        $apus = $hayRutaApu ? $this->leerApu($archivoApu) : array();

        if ($hayRutaMovimientos && count($movimientos) === 0) {
            throw new RuntimeException('El archivo de despachos no contiene movimientos para importar.');
        }

        if (!pg_query($this->con, 'BEGIN')) {
            throw new RuntimeException('No se pudo iniciar la transacción: ' . pg_last_error($this->con));
        }

        $batchResult = pg_query_params(
            $this->con,
            'INSERT INTO agregados_importacion
                (cargado_por, archivo_movimientos, archivo_apu, cantidad_registros)
             VALUES ($1, $2, $3, $4)
             RETURNING id',
            array(
                $cedula,
                $hayNombreMovimientos ? basename($nombreMovimientos) : null,
                $hayNombreApu ? basename($nombreApu) : null,
                count($movimientos)
            )
        );
        if (!$batchResult) {
            $this->rollback();
            throw new RuntimeException('No se pudo registrar la importación: ' . pg_last_error($this->con));
        }

        $importacionId = pg_fetch_result($batchResult, 0, 'id');

        foreach ($movimientos as $mov) {
            $insert = pg_query_params(
                $this->con,
                'INSERT INTO agregados_movimiento
                    (importacion_id, fila_origen, anio, fecha, mes, mes_nombre, boleta,
                     cliente, concepto, material, placas, tipo, cantidad, precio_unitario,
                     monto_despacho, monto_abono, por_cancelar, monto_bs, tasa, banco,
                     referencia, divisa, obra, observacion)
                 VALUES (
                    $1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12, $13,
                    $14, $15, $16, $17, $18, $19, $20, $21, $22, $23, $24
                 )',
                array(
                    $importacionId,
                    $mov['fila_origen'],
                    $mov['anio'],
                    $mov['fecha'],
                    $mov['mes'],
                    $mov['mes_nombre'],
                    $mov['boleta'],
                    $mov['cliente'],
                    $mov['concepto'],
                    $mov['material'],
                    $mov['placas'],
                    $mov['tipo'],
                    $mov['cantidad'],
                    $mov['precio_unitario'],
                    $mov['monto_despacho'],
                    $mov['monto_abono'],
                    $mov['por_cancelar'],
                    $mov['monto_bs'],
                    $mov['tasa'],
                    $mov['banco'],
                    $mov['referencia'],
                    $mov['divisa'],
                    $mov['obra'],
                    $mov['observacion']
                )
            );
            if (!$insert) {
                $this->rollback();
                throw new RuntimeException('No se pudo guardar la fila ' . $mov['fila_origen'] . ': ' . pg_last_error($this->con));
            }
        }

        foreach ($apus as $apu) {
            $insert = pg_query_params(
                $this->con,
                'INSERT INTO agregados_apu_referencia
                    (importacion_id, material, mes, mes_numero, precio_unitario,
                     costo_insumos, costo_maquinaria, costo_mano_obra, costo_fondos_operaciones,
                     costo_impuesto_explotacion, costo_guia_circulacion, costo_minas_lara,
                     costo_royalty_adelto, costo_transporte_granzon, costo_royalty_lavador,
                     costo_gasoil, costo_transporte_piedra_papa, costo_administracion,
                     costo_utilidad, costo_total_m3, volumen_m3, costo_produccion_total)
                 VALUES (
                    $1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12, $13,
                    $14, $15, $16, $17, $18, $19, $20, $21, $22
                 )',
                array(
                    $importacionId,
                    $apu['material'],
                    $apu['mes'],
                    $apu['mes_numero'],
                    $apu['precio_unitario'],
                    $apu['costo_insumos'],
                    $apu['costo_maquinaria'],
                    $apu['costo_mano_obra'],
                    $apu['costo_fondos_operaciones'],
                    $apu['costo_impuesto_explotacion'],
                    $apu['costo_guia_circulacion'],
                    $apu['costo_minas_lara'],
                    $apu['costo_royalty_adelto'],
                    $apu['costo_transporte_granzon'],
                    $apu['costo_royalty_lavador'],
                    $apu['costo_gasoil'],
                    $apu['costo_transporte_piedra_papa'],
                    $apu['costo_administracion'],
                    $apu['costo_utilidad'],
                    $apu['costo_total_m3'],
                    $apu['volumen_m3'],
                    $apu['costo_produccion_total']
                )
            );
            if (!$insert) {
                $this->rollback();
                throw new RuntimeException('No se pudo guardar una estructura de APU: ' . pg_last_error($this->con));
            }
        }

        if (!pg_query($this->con, 'COMMIT')) {
            $this->rollback();
            throw new RuntimeException('No se pudo confirmar la transacción: ' . pg_last_error($this->con));
        }

        return array(
            'id' => (int) $importacionId,
            'registros' => count($movimientos),
            'apus' => count($apus)
        );
    }

    public function obtenerImportaciones()
    {
        $result = pg_query(
            $this->con,
            'SELECT id, archivo_movimientos, archivo_apu, cantidad_registros, fecha_carga
             FROM agregados_importacion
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

    public function obtenerDatosImportacion($id, $filtros = array())
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new InvalidArgumentException('Selecciona una importación válida.');
        }

        $where = array('importacion_id = $1');
        $params = array($id);
        $idx = 2;

        if (!empty($filtros['mes'])) {
            $where[] = 'mes = $' . $idx;
            $params[] = (int) $filtros['mes'];
            $idx++;
        }
        if (!empty($filtros['material'])) {
            $where[] = 'LOWER(material) = LOWER($' . $idx . ')';
            $params[] = trim($filtros['material']);
            $idx++;
        }
        if (!empty($filtros['cliente'])) {
            $where[] = 'LOWER(cliente) LIKE LOWER($' . $idx . ')';
            $params[] = '%' . trim($filtros['cliente']) . '%';
            $idx++;
        }

        $sql = 'SELECT fila_origen, anio, fecha::text, mes, mes_nombre, boleta, cliente,
                       concepto, material, placas, tipo, cantidad::text, precio_unitario::text,
                       monto_despacho::text, monto_abono::text, por_cancelar::text,
                       monto_bs::text, tasa::text, banco, referencia, divisa, obra, observacion
                FROM agregados_movimiento
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY fecha DESC NULLS LAST, fila_origen ASC';

        $movResult = pg_query_params($this->con, $sql, $params);
        if (!$movResult) {
            throw new RuntimeException('No se pudieron consultar los movimientos de agregados: ' . pg_last_error($this->con));
        }
        $movimientos = array();
        while ($row = pg_fetch_assoc($movResult)) {
            $movimientos[] = $row;
        }

        $apuResult = pg_query_params(
            $this->con,
            'SELECT id, material, mes, mes_numero, precio_unitario::text, costo_insumos::text,
                    costo_maquinaria::text, costo_mano_obra::text, costo_fondos_operaciones::text,
                    costo_impuesto_explotacion::text, costo_guia_circulacion::text,
                    costo_minas_lara::text, costo_royalty_adelto::text, costo_transporte_granzon::text,
                    costo_royalty_lavador::text, costo_gasoil::text, costo_transporte_piedra_papa::text,
                    costo_administracion::text, costo_utilidad::text, costo_total_m3::text,
                    volumen_m3::text, costo_produccion_total::text
             FROM agregados_apu_referencia
             WHERE importacion_id = $1
             ORDER BY material ASC, mes_numero ASC NULLS LAST, id ASC',
            array($id)
        );
        if (!$apuResult) {
            throw new RuntimeException('No se pudieron consultar las referencias APU de agregados: ' . pg_last_error($this->con));
        }
        $apus = array();
        while ($row = pg_fetch_assoc($apuResult)) {
            $apus[] = $row;
        }

        return array(
            'movimientos' => $movimientos,
            'apus' => $apus
        );
    }

    public function guardarEstructuraApu($importacionId, $ids, $values)
    {
        $importacionId = filter_var($importacionId, FILTER_VALIDATE_INT);
        if ($importacionId === false || $importacionId < 1 || !is_array($ids) || !is_array($values)) {
            throw new InvalidArgumentException('La estructura APU seleccionada no es válida.');
        }

        $fields = array(
            'precio_unitario',
            'costo_insumos',
            'costo_maquinaria',
            'costo_mano_obra',
            'costo_fondos_operaciones',
            'costo_impuesto_explotacion',
            'costo_guia_circulacion',
            'costo_minas_lara',
            'costo_royalty_adelto',
            'costo_transporte_granzon',
            'costo_royalty_lavador',
            'costo_gasoil',
            'costo_transporte_piedra_papa',
            'costo_administracion',
            'costo_utilidad'
        );
        $maximum = 9999999999.9999;
        $normalizedValues = array();
        foreach ($fields as $field) {
            $value = $values[$field] ?? null;
            if (!is_scalar($value) || !is_numeric($value) || !is_finite((float) $value)
                || (float) $value < 0 || (float) $value > $maximum) {
                throw new InvalidArgumentException('Revisa los valores de la estructura: deben ser números no negativos.');
            }
            $normalizedValues[$field] = number_format((float) $value, 4, '.', '');
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (count($ids) === 0 || min($ids) < 1) {
            throw new InvalidArgumentException('No se recibieron filas válidas para guardar.');
        }

        $componentFields = array_slice($fields, 1);
        $total = 0.0;
        foreach ($componentFields as $field) {
            $total += (float) $normalizedValues[$field];
        }
        if (!is_finite($total) || $total > $maximum) {
            throw new InvalidArgumentException('La suma de los componentes supera el valor permitido.');
        }

        if (!pg_query($this->con, 'BEGIN')) {
            throw new RuntimeException('No se pudo iniciar el guardado de la estructura: ' . pg_last_error($this->con));
        }

        $idArray = '{' . implode(',', $ids) . '}';
        $existing = pg_query_params(
            $this->con,
            'SELECT COUNT(*) FROM agregados_apu_referencia
             WHERE importacion_id = $1 AND id = ANY($2::BIGINT[])',
            array($importacionId, $idArray)
        );
        if (!$existing || (int) pg_fetch_result($existing, 0, 0) !== count($ids)) {
            $this->rollback();
            throw new InvalidArgumentException('Una o más filas no pertenecen a la versión APU seleccionada.');
        }

        $params = array($importacionId, $idArray);
        $sets = array();
        foreach ($fields as $field) {
            $params[] = $normalizedValues[$field];
            $sets[] = $field . ' = $' . count($params);
        }
        $params[] = number_format($total, 4, '.', '');
        $sets[] = 'costo_total_m3 = $' . count($params);

        $updated = pg_query_params(
            $this->con,
            'UPDATE agregados_apu_referencia
             SET ' . implode(', ', $sets) . '
             WHERE importacion_id = $1 AND id = ANY($2::BIGINT[])',
            $params
        );
        if (!$updated || pg_affected_rows($updated) !== count($ids)) {
            $this->rollback();
            throw new RuntimeException('No se pudieron guardar todas las filas de la estructura APU: ' . pg_last_error($this->con));
        }

        if (!pg_query($this->con, 'COMMIT')) {
            $this->rollback();
            throw new RuntimeException('No se pudo confirmar el guardado de la estructura APU: ' . pg_last_error($this->con));
        }

        return count($ids);
    }

    public function leerMovimientos($path)
    {
        $rows = $this->leerHoja($path, 'MACRO');
        if ($rows === null) {
            $rows = $this->leerHoja($path, 'DESPACHOS-COBROS');
        }
        if ($rows === null) {
            $rows = $this->leerPrimeraHojaConPrefijo($path, 'DESPACHO');
        }
        if ($rows === null) {
            throw new RuntimeException('El archivo de despachos debe contener una hoja llamada MACRO o DESPACHOS-COBROS.');
        }

        // Buscar fila de encabezado (usualmente fila 7)
        $headerRow = 7;
        for ($r = 1; $r <= 12; $r++) {
            if (isset($rows[$r]['A']) && strpos(self::normalizarTexto($rows[$r]['A']), 'AÑO') !== false) {
                $headerRow = $r;
                break;
            }
        }

        $movements = array();
        $lastRow = max(array_keys($rows));
        if ($lastRow > 15000) {
            throw new RuntimeException('El archivo excede el máximo permitido de 15.000 filas.');
        }

        for ($row = $headerRow + 1; $row <= $lastRow; $row++) {
            $cells = $rows[$row] ?? array();
            if ($this->filaVacia($cells)) {
                continue;
            }

            // Mapeo canónico según estructura fija comprobada:
            // Col A: Año
            // Col B: Fecha
            // Col C: Mes
            // Col D: Cliente
            // Col E: Material
            // Col F: Concepto / Abono
            // Col G: Placas / Tipo Vehículo
            // Col H: Boleta
            // Col I: Cantidad (m3)
            // Col J: Precio Unitario ($)
            // Col K: Despacho Monto ($)
            // Col L: Abono Monto ($)
            $date = $this->parseDate($cells['B'] ?? null);
            $month = $date ? (int) $date->format('n') : self::mesNumero($cells['C'] ?? '');
            $year = $date ? (int) $date->format('Y') : $this->nullableInteger($cells['A'] ?? null);
            $monthName = $month ? self::mesNombre($month) : self::texto($cells['C'] ?? '');

            $cliente = self::nullableText($cells['D'] ?? null);
            $material = self::normalizarMaterial($cells['E'] ?? '');
            $concepto = self::nullableText($cells['F'] ?? null);
            $placas = self::nullableText($cells['G'] ?? null);
            $boleta = self::nullableText($cells['H'] ?? null);
            $cantidad = $this->nullableNumber($cells['I'] ?? null);
            $precioUnitario = $this->nullableNumber($cells['J'] ?? null);
            $montoDespacho = $this->nullableNumber($cells['K'] ?? null);
            $montoAbono = $this->nullableNumber($cells['L'] ?? null);

            // Calcular por cancelar
            $mDespachoNum = (float) ($montoDespacho ?? 0);
            $mAbonoNum = (float) ($montoAbono ?? 0);
            $porCancelar = $mDespachoNum - $mAbonoNum;

            // Resto de columnas (Moneda, Tasa, Banco, etc.)
            // En algunos archivos Col M es Tasa y N es Bs, en otros M es Bs y N es Tasa
            $valM = $this->nullableNumber($cells['M'] ?? null);
            $valN = $this->nullableNumber($cells['N'] ?? null);
            $montoBs = 0;
            $tasa = 0;
            if ($valM !== null && (float) $valM > 100) {
                $montoBs = $valM;
                $tasa = $valN ?? 0;
            } else {
                $tasa = $valM ?? 0;
                $montoBs = $valN ?? 0;
            }

            $banco = self::nullableText($cells['O'] ?? null);
            $referencia = self::nullableText($cells['P'] ?? null);
            $divisa = self::nullableText($cells['Q'] ?? ($cells['O'] ?? '$'));
            $obra = self::nullableText($cells['R'] ?? null);
            $observacion = self::nullableText($cells['S'] ?? ($cells['P'] ?? null));
            $contieneMarcaCruce = false;
            foreach ($cells as $cellValue) {
                if (strpos(self::normalizarTexto($cellValue), 'CRUCE') !== false) {
                    $contieneMarcaCruce = true;
                    break;
                }
            }
            if ($contieneMarcaCruce &&
                strpos(self::normalizarTexto($observacion), 'CRUCE') === false) {
                $observacion = trim((string) $observacion . ' CRUCE');
            }

            // Si no hay cliente ni material, no es una fila válida
            if ($cliente === null && $material === '') {
                continue;
            }

            $movements[] = array(
                'fila_origen' => $row,
                'anio' => $year ?: 2026,
                'fecha' => $date ? $date->format('Y-m-d') : null,
                'mes' => $month,
                'mes_nombre' => $monthName !== '' ? $monthName : null,
                'boleta' => $boleta,
                'cliente' => $cliente,
                'concepto' => $concepto,
                'material' => $material !== '' ? $material : 'VARIOS',
                'placas' => $placas,
                'tipo' => $placas,
                'cantidad' => $cantidad,
                'precio_unitario' => $precioUnitario,
                'monto_despacho' => $montoDespacho,
                'monto_abono' => $montoAbono,
                'por_cancelar' => $porCancelar,
                'monto_bs' => $montoBs,
                'tasa' => $tasa,
                'banco' => $banco,
                'referencia' => $referencia,
                'divisa' => $divisa ?: '$',
                'obra' => $obra,
                'observacion' => $observacion
            );
        }

        return $movements;
    }

    public function leerApu($path)
    {
        // Materiales estándar
        $materiales = array(
            'PIEDRA PICADA',
            'ARENA LAVADA',
            'ARENA CERNIDA',
            'RIPIO ASFALTICO',
            'ARROCILLO POLVILLO',
            'GRAVILLA'
        );

        $apus = array();

        // 1. Intentar leer desde las hojas de materiales
        foreach ($materiales as $matNombre) {
            $sheet = $this->leerHoja($path, $matNombre);
            if ($sheet === null) {
                $sheet = $this->leerHoja($path, $matNombre . ' ');
            }
            if ($sheet === null) {
                $sheet = $this->leerPrimeraHojaConPrefijo($path, $matNombre);
            }
            if ($sheet === null) {
                continue;
            }

            $currentMes = '';

            foreach ($sheet as $rowNum => $row) {
                $colA = self::normalizarTexto($row['A'] ?? '');
                if (strpos($colA, 'TOTALIZADO') === 0) {
                    break;
                }

                $mesDetectado = null;
                foreach ($row as $cellValue) {
                    $normalizedCell = self::normalizarTexto($cellValue);
                    foreach (self::$meses as $mNombre => $mNum) {
                        if (strpos($normalizedCell, $mNombre) !== false) {
                            $mesDetectado = $mNombre;
                            break 2;
                        }
                    }
                }
                if ($mesDetectado !== null) {
                    $currentMes = $mesDetectado;
                    continue;
                }

                $colB = self::normalizarTexto($row['B'] ?? '');
                if ($colB === 'TOTAL M3') {
                    continue;
                }

                if ($colA === 'ESTRUCTURA DE COSTOS' && $currentMes !== '') {
                    $estimateColumns = array();
                    foreach ($row as $column => $value) {
                        if (self::normalizarTexto($value) === 'ESTIMADO/M3') {
                            $estimateColumns[] = $column;
                        }
                    }

                    foreach ($estimateColumns as $estimateColumn) {
                        $volumeColumn = self::siguienteColumnaExcel($estimateColumn);
                        $componentFields = array(
                            'costo_insumos' => 0.0,
                            'costo_maquinaria' => 0.0,
                            'costo_mano_obra' => 0.0,
                            'costo_fondos_operaciones' => 0.0,
                            'costo_impuesto_explotacion' => 0.0,
                            'costo_guia_circulacion' => 0.0,
                            'costo_minas_lara' => 0.0,
                            'costo_royalty_adelto' => 0.0,
                            'costo_transporte_granzon' => 0.0,
                            'costo_royalty_lavador' => 0.0,
                            'costo_gasoil' => 0.0,
                            'costo_transporte_piedra_papa' => 0.0,
                            'costo_administracion' => 0.0,
                            'costo_utilidad' => 0.0
                        );
                        $componentCount = 0;
                        $precioUnitario = 0.0;
                        $costoProduccionTotal = 0.0;
                        $tieneCostosTotalizados = false;
                        $volume = (float) ($this->nullableNumber($row[$volumeColumn] ?? null) ?? 0);

                        for ($subRow = $rowNum + 1; $subRow <= $rowNum + 20; $subRow++) {
                            if (!isset($sheet[$subRow])) {
                                continue;
                            }
                            $label = self::normalizarTexto($sheet[$subRow]['A'] ?? '');
                            if ($label === 'ESTRUCTURA DE COSTOS' || strpos($label, 'TOTALIZADO') === 0 ||
                                self::mesNumero($label) !== null) {
                                break;
                            }

                            $rawUnit = $this->nullableNumber($sheet[$subRow][$estimateColumn] ?? null);
                            $rawTotal = $this->nullableNumber($sheet[$subRow][$volumeColumn] ?? null);
                            if ($label === '' && $rawUnit !== null && (float) $rawUnit > 0) {
                                $precioUnitario = (float) $rawUnit;
                                break;
                            }
                            if ($label === 'TOTAL' && $rawUnit !== null && (float) $rawUnit > 0) {
                                $precioUnitario = (float) $rawUnit;
                                break;
                            }

                            $field = null;
                            if (strpos($label, 'INSUMOS') !== false) $field = 'costo_insumos';
                            elseif (strpos($label, 'MAQUINARIA') !== false) $field = 'costo_maquinaria';
                            elseif (strpos($label, 'MANO DE OBRA') !== false) $field = 'costo_mano_obra';
                            elseif (strpos($label, 'FONDOS') !== false) $field = 'costo_fondos_operaciones';
                            elseif (strpos($label, 'EXPLOTACION') !== false) $field = 'costo_impuesto_explotacion';
                            elseif (strpos($label, 'CIRCULACION') !== false) $field = 'costo_guia_circulacion';
                            elseif (strpos($label, 'MINAS LARA') !== false) $field = 'costo_minas_lara';
                            elseif (strpos($label, 'ADELTO') !== false) $field = 'costo_royalty_adelto';
                            elseif (strpos($label, 'GRANZON') !== false) $field = 'costo_transporte_granzon';
                            elseif (strpos($label, 'LAVADOR') !== false) $field = 'costo_royalty_lavador';
                            elseif (strpos($label, 'GASOIL') !== false) $field = 'costo_gasoil';
                            elseif (strpos($label, 'PIEDRA PAPA') !== false) $field = 'costo_transporte_piedra_papa';
                            elseif (strpos($label, 'ADMINISTRACION') !== false) $field = 'costo_administracion';
                            elseif (strpos($label, 'UTILIDAD') !== false) $field = 'costo_utilidad';

                            if ($field !== null) {
                                $componentFields[$field] = (float) ($rawUnit ?? 0);
                                $componentCount++;
                                if ($rawTotal !== null) {
                                    $costoProduccionTotal += (float) $rawTotal;
                                    $tieneCostosTotalizados = true;
                                }
                            }
                        }

                        $totalM3Cost = array_sum($componentFields);
                        if ($precioUnitario <= 0) {
                            $precioUnitario = $totalM3Cost;
                        }
                        if ($componentCount === 0 || $totalM3Cost <= 0 || $precioUnitario <= 0) {
                            continue;
                        }
                        if (!$tieneCostosTotalizados) {
                            $costoProduccionTotal = $totalM3Cost * $volume;
                        }

                        $apus[] = array_merge(
                            array(
                                'material' => $matNombre,
                                'mes' => $currentMes,
                                'mes_numero' => self::$meses[$currentMes] ?? null,
                                'precio_unitario' => $precioUnitario,
                                'costo_total_m3' => $totalM3Cost,
                                'volumen_m3' => $volume,
                                'costo_produccion_total' => $costoProduccionTotal
                            ),
                            $componentFields
                        );
                    }
                }
            }
        }

        if (count($apus) === 0) {
            throw new RuntimeException('No se encontraron estructuras bajo “ESTIMADO/M³” en las hojas de materiales del APU.');
        }

        return $apus;
    }

    public function leerResumenSemestralApu($path)
    {
        $materiales = array(
            'PIEDRA PICADA',
            'ARENA LAVADA',
            'ARENA CERNIDA',
            'RIPIO ASFALTICO',
            'ARROCILLO POLVILLO',
            'GRAVILLA'
        );
        $resumen = array();
        foreach ($materiales as $material) {
            $sheet = $this->leerHoja($path, $material);
            if ($sheet === null) {
                $sheet = $this->leerPrimeraHojaConPrefijo($path, $material);
            }
            if ($sheet === null) {
                throw new RuntimeException('No se encontró la hoja APU de ' . $material . '.');
            }

            $filaTotalizada = null;
            foreach ($sheet as $rowNum => $row) {
                if (strpos(self::normalizarTexto($row['A'] ?? ''), 'TOTALIZADO') === 0) {
                    $filaTotalizada = $rowNum;
                    break;
                }
            }
            if ($filaTotalizada === null) {
                throw new RuntimeException('No se encontró el consolidado semestral de ' . $material . '.');
            }

            $enTablaMontos = false;
            $volumen = null;
            $monto = null;
            $filaTotal = null;
            foreach ($sheet as $rowNum => $row) {
                if ($rowNum <= $filaTotalizada) {
                    continue;
                }
                $etiqueta = self::normalizarTexto($row['A'] ?? '');
                if ($etiqueta === 'PRECIO UNITARIO') {
                    $enTablaMontos = true;
                    continue;
                }
                if ($enTablaMontos && $etiqueta === 'TOTAL') {
                    $volumen = $this->nullableNumber($row['B'] ?? null);
                    $monto = $this->nullableNumber($row['C'] ?? null);
                    $filaTotal = $rowNum;
                    break;
                }
            }
            if ($volumen === null || $monto === null || $filaTotal === null) {
                throw new RuntimeException('No se pudieron leer cantidad y monto totalizados de ' . $material . '.');
            }

            $resumen[$material] = array(
                'material' => $material,
                'volumen_m3' => (float) $volumen,
                'monto' => (float) $monto
            );
        }

        return $resumen;
    }

    public function leerResumenMensualApu($path)
    {
        return $this->leerResumenMensualApuDetallado($path)['mensual'];
    }

    public function leerResumenMensualApuDetallado($path)
    {
        $porMaterial = $this->leerResumenMensualApuPorMaterial($path);
        return array(
            'mensual' => $this->resumirApuMensualPorMaterial($porMaterial),
            'por_material' => $porMaterial
        );
    }

    public function leerResumenMensualApuPorMaterial($path)
    {
        $materiales = array(
            'PIEDRA PICADA',
            'ARENA LAVADA',
            'ARENA CERNIDA',
            'RIPIO ASFALTICO',
            'ARROCILLO POLVILLO',
            'GRAVILLA'
        );
        $mesesResumen = array_fill_keys(array(5, 6, 7, 8, 9, 10, 11), true);

        $volumenes = array();
        $montos = array();
        $tieneMonto = array();
        $montosGravillaEstimados = array();
        foreach ($materiales as $material) {
            $sheet = $this->leerHoja($path, $material);
            if ($sheet === null) {
                $sheet = $this->leerPrimeraHojaConPrefijo($path, $material);
            }
            if ($sheet === null) {
                throw new RuntimeException('No se encontró la hoja APU de ' . $material . '.');
            }

            $mesActual = 0;
            foreach ($sheet as $rowNum => $row) {
                $etiqueta = self::normalizarTexto($row['A'] ?? '');
                if (strpos($etiqueta, 'TOTALIZADO') === 0) {
                    break;
                }
                foreach (self::$meses as $nombreMes => $numeroMes) {
                    if (strpos($etiqueta, $nombreMes) !== false) {
                        $mesActual = $numeroMes;
                        break;
                    }
                }
                if (!isset($mesesResumen[$mesActual])) {
                    continue;
                }

                $etiquetaB = self::normalizarTexto($row['B'] ?? '');
                if ($etiquetaB === 'TOTAL M3') {
                    $volumen = $this->nullableNumber($row['C'] ?? null);
                    if ($volumen !== null) {
                        $volumenes[$material][$mesActual] = (float) $volumen;
                    }
                }
                if ($etiqueta === 'TOTAL') {
                    $monto = $this->nullableNumber($row['B'] ?? null);
                    if ($monto !== null) {
                        $montos[$material][$mesActual] = ($montos[$material][$mesActual] ?? 0.0) + (float) $monto;
                        $tieneMonto[$material][$mesActual] = true;
                    }
                }

                if ($material === 'GRAVILLA' && $etiqueta === 'ESTRUCTURA DE COSTOS' && $etiquetaB === 'ESTIMADO/M3') {
                    // This sheet uses quantity 1 for unit-cost templates, not monthly output.
                    $volumen = $this->nullableNumber($row['C'] ?? null);
                    if ($volumen === null || $volumen <= 1) {
                        continue;
                    }

                    $volumenes[$material][$mesActual] = ($volumenes[$material][$mesActual] ?? 0.0) + (float) $volumen;
                    for ($subRow = $rowNum + 1; $subRow <= $rowNum + 20; $subRow++) {
                        if (!isset($sheet[$subRow])) {
                            break;
                        }
                        $subEtiqueta = self::normalizarTexto($sheet[$subRow]['A'] ?? '');
                        if ($subEtiqueta === 'ESTRUCTURA DE COSTOS' || $subEtiqueta === 'TOTAL') {
                            break;
                        }
                        if ($subEtiqueta !== '') {
                            continue;
                        }
                        $montoEstimado = $this->nullableNumber($sheet[$subRow]['C'] ?? null);
                        if ($montoEstimado !== null && $montoEstimado > 0) {
                            $montosGravillaEstimados[$mesActual] = ($montosGravillaEstimados[$mesActual] ?? 0.0) + (float) $montoEstimado;
                            break;
                        }
                    }
                }
            }
        }

        $resumenPorMaterial = array();
        foreach ($materiales as $material) {
            foreach (array_keys($mesesResumen) as $mes) {
                $monto = $material === 'GRAVILLA' && !isset($tieneMonto[$material][$mes])
                    ? (float) ($montosGravillaEstimados[$mes] ?? 0)
                    : (float) ($montos[$material][$mes] ?? 0);
                $resumenPorMaterial[$material][$mes] = array(
                    'volumen_m3' => (float) ($volumenes[$material][$mes] ?? 0),
                    'monto' => $monto
                );
            }
        }

        return $resumenPorMaterial;
    }

    private function resumirApuMensualPorMaterial($resumenPorMaterial)
    {
        $mesesResumen = array();
        foreach (array(5, 6, 7, 8, 9, 10, 11) as $mes) {
            $mesesResumen[$mes] = array('volumen_m3' => 0.0, 'monto' => 0.0);
        }

        foreach ($mesesResumen as $mes => &$resumen) {
            foreach ($resumenPorMaterial as $mesesMaterial) {
                if (isset($mesesMaterial[$mes])) {
                    $resumen['volumen_m3'] += (float) $mesesMaterial[$mes]['volumen_m3'];
                    $resumen['monto'] += (float) $mesesMaterial[$mes]['monto'];
                }
            }
        }
        unset($resumen);

        return $mesesResumen;
    }

    private function leerPrimeraHojaConPrefijo($path, $prefix)
    {
        return $this->leerHojaPorNombre($path, $prefix, true);
    }

    private static function siguienteColumnaExcel($column)
    {
        $number = 0;
        foreach (str_split(strtoupper((string) $column)) as $letter) {
            $number = ($number * 26) + ord($letter) - ord('A') + 1;
        }
        $number++;
        $result = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $result = chr(ord('A') + $remainder) . $result;
            $number = (int) floor(($number - 1) / 26);
        }
        return $result;
    }

    private function leerHoja($path, $sheetName)
    {
        return $this->leerHojaPorNombre($path, $sheetName, false);
    }

    private function leerHojaPorNombre($path, $name, $prefix)
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo Excel: ' . basename($path));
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
        try {
            return new DateTimeImmutable($text);
        } catch (Throwable $exception) {
            return null;
        }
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

    public static function normalizarTexto($value)
    {
        $text = trim((string) $value);
        $text = strtr($text, array(
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n'
        ));
        if (function_exists('iconv')) {
            $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($converted !== false) {
                $text = $converted;
            }
        }
        return strtoupper(preg_replace('/\s+/', ' ', $text));
    }

    public static function esMovimientoCruce($movement)
    {
        $fields = array(
            'boleta', 'cliente', 'concepto', 'material', 'placas', 'tipo',
            'banco', 'referencia', 'divisa', 'obra', 'observacion'
        );
        $values = array();
        foreach ($fields as $field) {
            $values[] = (string) ($movement[$field] ?? '');
        }
        return strpos(self::normalizarTexto(implode(' ', $values)), 'CRUCE') !== false;
    }

    public static function normalizarMaterial($value)
    {
        $text = self::normalizarTexto($value);
        if (strpos($text, 'PIEDRA PICADA') !== false) return 'PIEDRA PICADA';
        if (strpos($text, 'PIEDRA BRUTA') !== false) return 'PIEDRA BRUTA';
        if (strpos($text, 'ARENA LAVADA') !== false) return 'ARENA LAVADA';
        if (strpos($text, 'ARENA CERNIDA') !== false) return 'ARENA CERNIDA';
        if (strpos($text, 'ARENA') !== false) return 'ARENA';
        if (strpos($text, 'RIPIO') !== false) return 'RIPIO ASFALTICO';
        if (strpos($text, 'ARROCILLO') !== false) return 'ARROCILLO POLVILLO';
        if (strpos($text, 'GRAVILLA') !== false) return 'GRAVILLA';
        if (strpos($text, 'GRANZON') !== false) return 'GRANZON';
        return $text;
    }

    public static function categoriaMovimientoAgregado($material)
    {
        $text = self::normalizarTexto($material);
        if (strpos($text, 'FLETE') !== false) {
            return 'transporte';
        }
        if (preg_match('/\bGAS\s*OIL\b|\bRC[\s-]*250\b|\bCEMENTO\s+TIPO\s+(?:I|1)\b/', $text)) {
            return 'no_agregado';
        }
        return 'agregado';
    }

    public static function esTipoAgregado($material)
    {
        return in_array(self::normalizarMaterial($material), self::tiposAgregado(), true);
    }

    public static function tiposAgregado()
    {
        return array(
            'PIEDRA PICADA',
            'PIEDRA BRUTA',
            'ARENA LAVADA',
            'ARENA CERNIDA',
            'ARENA',
            'RIPIO ASFALTICO',
            'ARROCILLO POLVILLO',
            'GRAVILLA',
            'GRANZON'
        );
    }

    public static function asociarFletesAMovimientosAgregado($movimientos)
    {
        $candidates = array();
        foreach ($movimientos as $movement) {
            $material = trim((string) ($movement['material'] ?? ''));
            $customer = self::normalizarTexto($movement['cliente'] ?? '');
            $date = trim((string) ($movement['fecha'] ?? ''));
            $rowNumber = (int) ($movement['fila_origen'] ?? 0);
            if (self::categoriaMovimientoAgregado($material) !== 'agregado'
                || !self::esTipoAgregado($material)
                || (float) ($movement['cantidad'] ?? 0) <= 0
                || $customer === ''
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
                || $rowNumber < 1
                || self::esMovimientoCruce($movement)) {
                continue;
            }

            if ($customer === 'ANULADA' || strpos($customer, 'GUAMASIRE SAQUE MATE GRUESO') !== false) {
                continue;
            }

            $candidates[] = array(
                'fila_origen' => $rowNumber,
                'fecha' => $date,
                'cliente' => trim((string) ($movement['cliente'] ?? '')),
                'material' => self::normalizarMaterial($material),
                'boleta' => trim((string) ($movement['boleta'] ?? '')),
                'cantidad' => $movement['cantidad'] ?? null,
                'precio_unitario' => $movement['precio_unitario'] ?? null,
                'monto_despacho' => $movement['monto_despacho'] ?? null
            );
        }

        $associations = array();
        foreach ($movimientos as $movement) {
            if (self::categoriaMovimientoAgregado($movement['material'] ?? '') !== 'transporte') {
                continue;
            }

            $rowNumber = (int) ($movement['fila_origen'] ?? 0);
            $customer = self::normalizarTexto($movement['cliente'] ?? '');
            $date = trim((string) ($movement['fecha'] ?? ''));
            $nearestDistance = null;
            $nearest = array();
            if ($rowNumber > 0 && $customer !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                foreach ($candidates as $candidate) {
                    if ($candidate['fecha'] !== $date
                        || self::normalizarTexto($candidate['cliente']) !== $customer) {
                        continue;
                    }

                    $distance = abs($candidate['fila_origen'] - $rowNumber);
                    if ($nearestDistance === null || $distance < $nearestDistance) {
                        $nearestDistance = $distance;
                        $nearest = array($candidate);
                    } elseif ($distance === $nearestDistance) {
                        $nearest[] = $candidate;
                    }
                }
            }

            $associations[$rowNumber] = array(
                'estado' => count($nearest) === 1 ? 'asociada' : (count($nearest) > 1 ? 'ambigua' : 'pendiente'),
                'movimiento' => count($nearest) === 1 ? $nearest[0] : null,
                'candidatos' => count($nearest)
            );
        }

        return $associations;
    }

    public static function clavePrecioUnitario($value)
    {
        return is_numeric($value) && (float) $value > 0
            ? number_format(round((float) $value, 2), 2, '.', '')
            : '';
    }

    public static function indexarEstructurasApu($apus)
    {
        $fields = array(
            'costo_insumos', 'costo_maquinaria', 'costo_mano_obra', 'costo_fondos_operaciones',
            'costo_impuesto_explotacion', 'costo_guia_circulacion', 'costo_minas_lara',
            'costo_royalty_adelto', 'costo_transporte_granzon', 'costo_royalty_lavador',
            'costo_gasoil', 'costo_transporte_piedra_papa', 'costo_administracion', 'costo_utilidad'
        );
        $index = array();
        foreach ($apus as $apu) {
            $sourceMaterial = $apu['material'] ?? '';
            if (self::categoriaMovimientoAgregado($sourceMaterial) !== 'agregado') {
                continue;
            }
            $material = self::normalizarMaterial($sourceMaterial);
            $price = self::clavePrecioUnitario($apu['precio_unitario'] ?? null);
            if ($material === '' || $price === '') {
                continue;
            }
            $fingerprintValues = array($price);
            foreach ($fields as $field) {
                $fingerprintValues[] = number_format((float) ($apu[$field] ?? 0), 4, '.', '');
            }
            $fingerprint = implode('|', $fingerprintValues);
            if (!isset($index[$material][$price][$fingerprint])) {
                $apu['ids'] = array();
                $index[$material][$price][$fingerprint] = $apu;
            }
            if (isset($apu['id'])) {
                $index[$material][$price][$fingerprint]['ids'][] = (int) $apu['id'];
            }
        }
        return $index;
    }

    public static function buscarEstructuraApu($index, $material, $price)
    {
        $material = self::normalizarMaterial($material);
        $priceKey = self::clavePrecioUnitario($price);
        $matches = $material !== '' && $priceKey !== ''
            ? array_values($index[$material][$priceKey] ?? array())
            : array();

        if (count($matches) !== 1) {
            return array(
                'estado' => count($matches) > 1 ? 'ambigua' : 'pendiente',
                'estructura' => null
            );
        }
        if ((float) ($matches[0]['costo_total_m3'] ?? 0) <= 0) {
            return array('estado' => 'sin_costo', 'estructura' => null);
        }
        return array('estado' => 'asignada', 'estructura' => $matches[0]);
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

    public static function mesNumero($value)
    {
        $name = self::normalizarTexto($value);
        foreach (self::$meses as $month => $number) {
            if (strpos($name, $month) === 0) {
                return $number;
            }
        }
        return null;
    }

    public static function mesNombre($month)
    {
        $names = array(
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        );
        return $names[(int) $month] ?? '';
    }
}
