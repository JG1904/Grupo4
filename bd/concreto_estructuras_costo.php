<?php

class concreto_estructuras_costo
{
    private $con;

    public function __construct($connection)
    {
        if (!$connection) {
            throw new InvalidArgumentException('Se requiere una conexión activa a PostgreSQL.');
        }
        $this->con = $connection;
    }

    public function obtenerUltimaImportacionMacro()
    {
        $result = pg_query(
            $this->con,
            'SELECT i.id, i.archivo_movimientos, i.cantidad_registros,
                    to_char(i.fecha_carga, \'DD/MM/YYYY HH24:MI\') AS fecha_carga
             FROM concreto_importacion i
             ORDER BY i.fecha_carga DESC, i.id DESC
             LIMIT 1'
        );
        if (!$result) {
            throw new RuntimeException('No se pudo consultar la última importación de Macro: ' . pg_last_error($this->con));
        }
        return pg_fetch_assoc($result) ?: null;
    }

    public function obtenerImportacionesMacro($limit = 100)
    {
        $result = pg_query_params(
            $this->con,
            "SELECT i.id, i.archivo_movimientos, i.cantidad_registros,
                    to_char(i.fecha_carga, 'DD/MM/YYYY HH24:MI') AS fecha_carga
             FROM concreto_importacion i
             ORDER BY i.fecha_carga DESC, i.id DESC
             LIMIT $1",
            array(max(1, min(500, (int) $limit)))
        );
        if (!$result) {
            throw new RuntimeException('No se pudieron consultar las importaciones de Macro: ' . pg_last_error($this->con));
        }
        return $this->recogerFilas($result);
    }

    public function obtenerMovimientosMacro($importacionId)
    {
        if (filter_var($importacionId, FILTER_VALIDATE_INT) === false || (int) $importacionId < 1) {
            throw new InvalidArgumentException('La importación de Macro seleccionada no es válida.');
        }
        $result = pg_query_params(
            $this->con,
            'SELECT fila_origen, anio, fecha::text, mes, mes_nombre, boleta, cliente,
                    concepto, tipo_concreto, tipo_abono, cantidad::text,
                    precio_unitario::text, monto_despacho::text, monto_abono::text,
                    monto_abono_bs::text, por_cancelar::text, tasa::text, banco,
                    referencia, divisa, obra, observacion, clasificacion
             FROM concreto_movimiento
             WHERE importacion_id = $1
             ORDER BY fecha NULLS LAST, fila_origen',
            array((int) $importacionId)
        );
        if (!$result) {
            throw new RuntimeException('No se pudieron consultar los movimientos de Macro: ' . pg_last_error($this->con));
        }
        return $this->recogerFilas($result);
    }

    public function obtenerReglasAsignacionEspeciales()
    {
        $result = pg_query(
            $this->con,
            'SELECT id, UPPER(BTRIM(cliente)) AS cliente,
                    UPPER(BTRIM(tipo_concreto)) AS tipo_concreto,
                    precio_facturado::text,
                    UPPER(BTRIM(estructura_codigo)) AS estructura_codigo,
                    vigente_desde::text
             FROM concreto_estructura_asignacion_especial
             ORDER BY vigente_desde, id'
        );
        if (!$result) {
            throw new RuntimeException('No se pudieron consultar las reglas especiales de asignación: ' . pg_last_error($this->con));
        }
        return $this->recogerFilas($result);
    }

    public function obtenerEstructurasParticulares($importacionId, $versionId)
    {
        if (filter_var($importacionId, FILTER_VALIDATE_INT) === false || (int) $importacionId < 1 ||
            filter_var($versionId, FILTER_VALIDATE_INT) === false || (int) $versionId < 1) {
            throw new InvalidArgumentException('La importación o versión de estructuras seleccionada no es válida.');
        }
        $result = pg_query_params(
            $this->con,
            "WITH referencias AS (
                SELECT latest.tipo_concreto AS codigo_estructura,
                       UPPER(REGEXP_REPLACE(
                           SUBSTRING(BTRIM(latest.tipo_concreto) FROM 4),
                           '[[:space:]]*\\([^)]*\\)', '', 'g'
                       )) AS tipo_base,
                       latest.valor_unitario
                FROM (
                    SELECT DISTINCT ON (tipo_concreto) tipo_concreto, valor_unitario
                    FROM concreto_estructura_costo
                    WHERE version_id = $2
                      AND tipo_registro = 'precio_unitario'
                      AND codigo = 'P_UNITARIO'
                    ORDER BY tipo_concreto, anio DESC, mes DESC
                ) latest
             ),
             referencias_base AS (
                SELECT DISTINCT ON (tipo_base) tipo_base, valor_unitario
                FROM referencias
                ORDER BY tipo_base, (codigo_estructura = 'RCC' || tipo_base) DESC, codigo_estructura
             ),
             reglas AS (
                SELECT id,
                       UPPER(BTRIM(cliente)) AS cliente_clave,
                       UPPER(BTRIM(tipo_concreto)) AS tipo_clave,
                       precio_facturado,
                       UPPER(BTRIM(estructura_codigo)) AS estructura_codigo,
                       vigente_desde
                FROM concreto_estructura_asignacion_especial
             ),
             adicionales AS (
                SELECT
                  COALESCE((SELECT precio_usd FROM concreto_adicional_precio WHERE codigo = 'ACELERANTE'), 0) AS acelerante,
                  COALESCE((SELECT precio_usd FROM concreto_adicional_precio WHERE codigo = 'MICROFIBRA'), 0) AS microfibra
             ),
             movimientos_tarifa AS (
                SELECT m.*,
                       regla.id AS regla_id,
                       regla.estructura_codigo AS regla_estructura_codigo
                FROM concreto_movimiento m
                LEFT JOIN LATERAL (
                    SELECT r.id, r.estructura_codigo
                    FROM reglas r
                    WHERE r.cliente_clave = UPPER(BTRIM(m.cliente))
                      AND r.tipo_clave = UPPER(BTRIM(m.tipo_concreto))
                      AND m.fecha >= r.vigente_desde
                      AND ROUND(
                            COALESCE(NULLIF(m.precio_unitario, 0), m.monto_despacho / NULLIF(m.cantidad, 0)),
                            2
                          ) = ROUND(r.precio_facturado, 2)
                    ORDER BY r.vigente_desde DESC, r.id DESC
                    LIMIT 1
                ) regla ON TRUE
                WHERE m.importacion_id = $1
                  AND UPPER(BTRIM(m.concepto)) = 'CONCRETO'
                  AND NULLIF(BTRIM(m.cliente), '') IS NOT NULL
                  AND NULLIF(BTRIM(m.tipo_concreto), '') IS NOT NULL
                  AND m.cantidad > 0
                  AND m.monto_despacho IS NOT NULL
                  AND UPPER(BTRIM(m.cliente)) NOT LIKE '%ACM VERAGACHA%'
             ),
             tarifas_cliente AS (
                SELECT UPPER(BTRIM(cliente)) AS cliente_clave,
                       MAX(BTRIM(cliente)) AS cliente,
                       UPPER(BTRIM(tipo_concreto)) AS tipo_clave,
                       MAX(BTRIM(tipo_concreto)) AS tipo_concreto,
                       COUNT(*) AS cantidad_movimientos,
                       SUM(cantidad) AS cantidad_total,
                       SUM(monto_despacho) AS despacho_total,
                       ROUND(SUM(monto_despacho) / NULLIF(SUM(cantidad), 0), 4) AS precio_particular,
                       BOOL_AND(regla_id IS NOT NULL) AS regla_aplica_a_todos,
                       MAX(regla_estructura_codigo) FILTER (WHERE regla_id IS NOT NULL) AS regla_estructura_codigo
                FROM movimientos_tarifa
                GROUP BY UPPER(BTRIM(cliente)), UPPER(BTRIM(tipo_concreto))
             )
             SELECT t.cliente, t.tipo_concreto, t.cantidad_movimientos,
                    t.cantidad_total::text, t.despacho_total::text,
                    t.precio_particular::text, rb.valor_unitario::text AS precio_referencia,
                    CASE
                      WHEN t.regla_aplica_a_todos AND referencia_regla.codigo_estructura IS NOT NULL
                        THEN 'asignacion_excepcional'
                      WHEN coincidencias.cantidad = 1 THEN 'coincidencia'
                      WHEN coincidencias.cantidad > 1 THEN 'ambigua'
                      WHEN rb.tipo_base IS NULL THEN 'sin_estructura'
                      ELSE 'sin_coincidencia'
                    END AS estado_coincidencia,
                    CASE WHEN t.regla_aplica_a_todos AND referencia_regla.codigo_estructura IS NOT NULL
                         THEN referencia_regla.codigo_estructura
                         WHEN coincidencias.cantidad = 1
                         THEN coincidencias.estructura_coincidente
                         ELSE NULL
                    END AS estructura_coincidente,
                    COALESCE(coincidencias.cantidad, 0)::text AS cantidad_coincidencias,
                    referencia_regla.valor_unitario::text AS precio_estructura_especial
             FROM tarifas_cliente t
             LEFT JOIN referencias_base rb
               ON rb.tipo_base = CASE
                    WHEN t.tipo_clave IN ('250AC', '250ACF') THEN '250N'
                    ELSE t.tipo_clave
                  END
             LEFT JOIN referencias referencia_regla
               ON referencia_regla.codigo_estructura = t.regla_estructura_codigo
              AND referencia_regla.tipo_base = CASE
                    WHEN t.tipo_clave IN ('250AC', '250ACF') THEN '250N'
                    ELSE t.tipo_clave
                  END
             CROSS JOIN adicionales a
             LEFT JOIN LATERAL (
                SELECT COUNT(*)::int AS cantidad,
                       MIN(r.codigo_estructura) AS estructura_coincidente
                FROM referencias r
                WHERE r.tipo_base = CASE
                        WHEN t.tipo_clave IN ('250AC', '250ACF') THEN '250N'
                        ELSE t.tipo_clave
                      END
                  AND ROUND(
                        r.valor_unitario +
                        CASE WHEN t.tipo_clave IN ('250AC', '250ACF') THEN a.acelerante ELSE 0 END +
                        CASE WHEN t.tipo_clave = '250ACF' THEN a.microfibra ELSE 0 END,
                        2
                      ) = ROUND(t.precio_particular, 2)
             ) coincidencias ON TRUE
             ORDER BY t.cliente, t.tipo_concreto",
            array((int) $importacionId, (int) $versionId)
        );
        if (!$result) {
            throw new RuntimeException('No se pudieron comparar las tarifas particulares con la estructura activa: ' . pg_last_error($this->con));
        }
        return $this->recogerFilas($result);
    }

    public function obtenerVersiones()
    {
        $result = pg_query(
            $this->con,
            'SELECT id, archivo_origen, cargado_por, activa,
                    to_char(fecha_carga, \'DD/MM/YYYY HH24:MI\') AS fecha_carga
             FROM concreto_estructura_version
             ORDER BY fecha_carga DESC, id DESC'
        );
        if (!$result) {
            throw new RuntimeException('No se pudieron consultar las versiones de estructuras: ' . pg_last_error($this->con));
        }
        return $this->recogerFilas($result);
    }

    public function obtenerPeriodos($versionId)
    {
        $result = pg_query_params(
            $this->con,
            'SELECT DISTINCT anio, mes
             FROM concreto_estructura_costo
             WHERE version_id = $1
             ORDER BY anio, mes',
            array($versionId)
        );
        if (!$result) {
            throw new RuntimeException('No se pudieron consultar los períodos de costo: ' . pg_last_error($this->con));
        }
        return $this->recogerFilas($result);
    }

    public function obtenerTipos($versionId, $year = null, $month = null)
    {
        $conditions = array('version_id = $1', "tipo_registro = 'precio_unitario'");
        $params = array($versionId);
        if ($year !== null) {
            $params[] = $year;
            $conditions[] = 'anio = $' . count($params);
        }
        if ($month !== null) {
            $params[] = $month;
            $conditions[] = 'mes = $' . count($params);
        }
        $result = pg_query_params(
            $this->con,
            'SELECT DISTINCT tipo_concreto
             FROM concreto_estructura_costo
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY tipo_concreto',
            $params
        );
        if (!$result) {
            throw new RuntimeException('No se pudieron consultar los tipos de concreto: ' . pg_last_error($this->con));
        }
        return $this->recogerFilas($result);
    }

    public function obtenerRegistros($versionId, $year, $month, $concreteType = '')
    {
        $conditions = array('version_id = $1');
        $params = array($versionId);
        if ($year !== null) {
            $params[] = $year;
            $conditions[] = 'anio = $' . count($params);
        }
        if ($month !== null) {
            $params[] = $month;
            $conditions[] = 'mes = $' . count($params);
        }
        if ($concreteType !== '') {
            $params[] = $concreteType;
            $conditions[] = 'tipo_concreto = $' . count($params);
        }
        $result = pg_query_params(
            $this->con,
            'SELECT id, version_id, anio, mes, tipo_concreto, codigo, nombre,
                    tipo_registro, valor_unitario::text, periodo_etiqueta
             FROM concreto_estructura_costo
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY anio, mes, tipo_concreto,
               CASE codigo
                 WHEN \'MATERIALES\' THEN 1
                 WHEN \'EQUIPOS\' THEN 2
                 WHEN \'MANO_OBRA\' THEN 3
                 WHEN \'ADM\' THEN 4
                 WHEN \'UTILIDAD\' THEN 5
                 WHEN \'IVA_MATER\' THEN 6
                 WHEN \'DIFERENCIAL_ADM\' THEN 7
                 WHEN \'P_UNITARIO\' THEN 8
                 ELSE 9
               END',
            $params
        );
        if (!$result) {
            throw new RuntimeException('No se pudieron consultar las estructuras de costo: ' . pg_last_error($this->con));
        }
        return $this->recogerFilas($result);
    }

    public function obtenerHistorial($versionId, $limit = 20)
    {
        $result = pg_query_params(
            $this->con,
            'SELECT h.valor_anterior::text, h.valor_nuevo::text, h.editado_por,
                    to_char(h.fecha_cambio, \'DD/MM/YYYY HH24:MI\') AS fecha_cambio,
                    c.anio, c.mes, c.tipo_concreto, c.nombre
             FROM concreto_estructura_costo_historial h
             INNER JOIN concreto_estructura_costo c ON c.id = h.registro_id
             WHERE c.version_id = $1
             ORDER BY h.fecha_cambio DESC, h.id DESC
             LIMIT $2',
            array($versionId, $limit)
        );
        if (!$result) {
            throw new RuntimeException('No se pudo consultar el historial de cambios: ' . pg_last_error($this->con));
        }
        return $this->recogerFilas($result);
    }

    public function obtenerPreciosAdicionales()
    {
        $result = pg_query(
            $this->con,
            "SELECT codigo, nombre, precio_usd::text, actualizado_por,
                    to_char(actualizado_en, 'DD/MM/YYYY HH24:MI') AS actualizado_en
             FROM concreto_adicional_precio
             ORDER BY CASE codigo
               WHEN 'HIDROFUGO' THEN 1
               WHEN 'MICROFIBRA' THEN 2
               WHEN 'MACROFIBRA' THEN 3
               WHEN 'SERVICIO_BOMBEO' THEN 4
               WHEN 'RECARGO_PEDIDO' THEN 5
               WHEN 'RECARGO_DISTANCIA' THEN 6
               WHEN 'ACELERANTE' THEN 7
               ELSE 8
             END, nombre"
        );
        if (!$result) {
            throw new RuntimeException('No se pudieron consultar los precios de adicionales: ' . pg_last_error($this->con));
        }
        return $this->recogerFilas($result);
    }

    public function obtenerHistorialPreciosAdicionales($limit = 50)
    {
        $result = pg_query_params(
            $this->con,
            "SELECT h.codigo, p.nombre, h.valor_anterior::text, h.valor_nuevo::text,
                    h.editado_por, to_char(h.fecha_cambio, 'DD/MM/YYYY HH24:MI') AS fecha_cambio
             FROM concreto_adicional_precio_historial h
             INNER JOIN concreto_adicional_precio p ON p.codigo = h.codigo
             ORDER BY h.fecha_cambio DESC, h.id DESC
             LIMIT $1",
            array(max(1, min(200, (int) $limit)))
        );
        if (!$result) {
            throw new RuntimeException('No se pudo consultar el historial de precios de adicionales: ' . pg_last_error($this->con));
        }
        return $this->recogerFilas($result);
    }

    public function guardarPreciosAdicionales($userId, $values)
    {
        $validCodes = array(
            'HIDROFUGO',
            'MICROFIBRA',
            'MACROFIBRA',
            'SERVICIO_BOMBEO',
            'RECARGO_PEDIDO',
            'RECARGO_DISTANCIA',
            'ACELERANTE'
        );
        if (!is_array($values) || count($values) !== count($validCodes)) {
            throw new InvalidArgumentException('Se deben enviar los siete precios de adicionales.');
        }

        $validated = array();
        foreach ($values as $code => $value) {
            if (!in_array($code, $validCodes, true)) {
                throw new InvalidArgumentException('Uno de los adicionales seleccionados no es válido.');
            }
            $value = trim((string) $value);
            if (!preg_match('/^\d+(?:[.,]\d{1,4})?$/', $value)) {
                throw new InvalidArgumentException('Los precios deben ser números no negativos con hasta cuatro decimales.');
            }
            $numericValue = (float) str_replace(',', '.', $value);
            if (!is_finite($numericValue) || $numericValue > 99999999999999.9999) {
                throw new InvalidArgumentException('Uno de los precios supera el rango admitido.');
            }
            $validated[$code] = number_format($numericValue, 4, '.', '');
        }
        foreach ($validCodes as $code) {
            if (!array_key_exists($code, $validated)) {
                throw new InvalidArgumentException('Falta el precio de uno de los adicionales.');
            }
        }

        if (!pg_query($this->con, 'BEGIN')) {
            throw new RuntimeException('No se pudo iniciar el guardado de precios: ' . pg_last_error($this->con));
        }

        try {
            $currentResult = pg_query(
                $this->con,
                'SELECT codigo, precio_usd::text
                 FROM concreto_adicional_precio
                 ORDER BY codigo
                 FOR UPDATE'
            );
            if (!$currentResult || pg_num_rows($currentResult) !== count($validCodes)) {
                throw new RuntimeException('El catálogo de adicionales no está completo. Aplica la migración de precios e inténtalo nuevamente.');
            }
            $currentPrices = array();
            foreach ($this->recogerFilas($currentResult) as $record) {
                $currentPrices[$record['codigo']] = number_format((float) $record['precio_usd'], 4, '.', '');
            }

            $changes = 0;
            foreach ($validated as $code => $newValue) {
                if (!isset($currentPrices[$code])) {
                    throw new RuntimeException('No se encontró el precio de ' . $code . ' en el catálogo.');
                }
                $oldValue = $currentPrices[$code];
                if ($oldValue === $newValue) {
                    continue;
                }

                $historyResult = pg_query_params(
                    $this->con,
                    'INSERT INTO concreto_adicional_precio_historial
                        (codigo, valor_anterior, valor_nuevo, editado_por)
                     VALUES ($1, $2, $3, $4)',
                    array($code, $oldValue, $newValue, (string) $userId)
                );
                if (!$historyResult) {
                    throw new RuntimeException('No se pudo registrar el historial de ' . $code . ': ' . pg_last_error($this->con));
                }
                $updateResult = pg_query_params(
                    $this->con,
                    'UPDATE concreto_adicional_precio
                     SET precio_usd = $1, actualizado_por = $2, actualizado_en = CURRENT_TIMESTAMP
                     WHERE codigo = $3',
                    array($newValue, (string) $userId, $code)
                );
                if (!$updateResult) {
                    throw new RuntimeException('No se pudo actualizar el precio de ' . $code . ': ' . pg_last_error($this->con));
                }
                $changes++;
            }

            if (!pg_query($this->con, 'COMMIT')) {
                throw new RuntimeException('No se pudieron confirmar los precios: ' . pg_last_error($this->con));
            }
            return $changes;
        } catch (Throwable $exception) {
            pg_query($this->con, 'ROLLBACK');
            throw $exception;
        }
    }

    public function importarVersion($rows, $sourceName, $userId)
    {
        $records = $this->prepararRegistros($rows);
        if (count($records) === 0) {
            throw new RuntimeException('El libro no contiene valores de estructura para importar.');
        }
        if (!pg_query($this->con, 'BEGIN')) {
            throw new RuntimeException('No se pudo iniciar la importación: ' . pg_last_error($this->con));
        }

        try {
            if (!pg_query($this->con, 'UPDATE concreto_estructura_version SET activa = FALSE WHERE activa = TRUE')) {
                throw new RuntimeException('No se pudo cerrar la versión anterior: ' . pg_last_error($this->con));
            }
            $versionResult = pg_query_params(
                $this->con,
                'INSERT INTO concreto_estructura_version (archivo_origen, cargado_por)
                 VALUES ($1, $2)
                 RETURNING id',
                array(basename($sourceName), (string) $userId)
            );
            if (!$versionResult) {
                throw new RuntimeException('No se pudo crear la versión de estructuras: ' . pg_last_error($this->con));
            }
            $versionId = (int) pg_fetch_result($versionResult, 0, 'id');

            foreach ($records as $record) {
                $values = array_merge(array($versionId), array_values($record));
                $insert = pg_query_params(
                    $this->con,
                    'INSERT INTO concreto_estructura_costo
                            (version_id, anio, mes, tipo_concreto, codigo, nombre, tipo_registro, valor_unitario, periodo_etiqueta)
                     VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9)',
                    $values
                );
                if (!$insert) {
                    throw new RuntimeException('No se pudo guardar una partida de costo: ' . pg_last_error($this->con));
                }
            }

            if (!pg_query_params(
                $this->con,
                'UPDATE concreto_estructura_version SET activa = TRUE WHERE id = $1',
                array($versionId)
            )) {
                throw new RuntimeException('No se pudo activar la versión importada: ' . pg_last_error($this->con));
            }
            if (!pg_query($this->con, 'COMMIT')) {
                throw new RuntimeException('No se pudo confirmar la importación: ' . pg_last_error($this->con));
            }
            return array('version_id' => $versionId, 'partidas' => count($records));
        } catch (Throwable $exception) {
            pg_query($this->con, 'ROLLBACK');
            throw $exception;
        }
    }

    public function guardarValores($versionId, $userId, $values)
    {
        if (!is_array($values) || count($values) === 0 || count($values) > 500) {
            throw new InvalidArgumentException('No se recibieron valores válidos para guardar.');
        }
        $validated = array();
        foreach ($values as $id => $value) {
            if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
                throw new InvalidArgumentException('Uno de los registros seleccionados no es válido.');
            }
            $value = trim((string) $value);
            if (!preg_match('/^\d+(?:[.,]\d{1,4})?$/', $value)) {
                throw new InvalidArgumentException('Los importes deben ser números no negativos con hasta cuatro decimales.');
            }
            $numericValue = (float) str_replace(',', '.', $value);
            if (!is_finite($numericValue) || $numericValue > 99999999999999.9999) {
                throw new InvalidArgumentException('El importe supera el rango admitido.');
            }
            $validated[(int) $id] = number_format($numericValue, 4, '.', '');
        }

        if (!pg_query($this->con, 'BEGIN')) {
            throw new RuntimeException('No se pudo iniciar el guardado: ' . pg_last_error($this->con));
        }

        try {
            $activeVersion = pg_query_params(
                $this->con,
                'SELECT id FROM concreto_estructura_version WHERE id = $1 AND activa = TRUE FOR UPDATE',
                array($versionId)
            );
            if (!$activeVersion || pg_num_rows($activeVersion) !== 1) {
                throw new RuntimeException('Solo se puede editar la versión activa de las estructuras.');
            }

            $changes = 0;
            foreach ($validated as $id => $newValue) {
                $currentResult = pg_query_params(
                    $this->con,
                    'SELECT valor_unitario::text
                     FROM concreto_estructura_costo
                     WHERE id = $1 AND version_id = $2
                     FOR UPDATE',
                    array($id, $versionId)
                );
                if (!$currentResult || pg_num_rows($currentResult) !== 1) {
                    throw new RuntimeException('Uno de los registros ya no pertenece a esta versión. Recarga la página.');
                }
                $oldValue = number_format((float) pg_fetch_result($currentResult, 0, 'valor_unitario'), 4, '.', '');
                if ($oldValue === $newValue) {
                    continue;
                }

                $historyResult = pg_query_params(
                    $this->con,
                    'INSERT INTO concreto_estructura_costo_historial
                        (registro_id, valor_anterior, valor_nuevo, editado_por)
                     VALUES ($1, $2, $3, $4)',
                    array($id, $oldValue, $newValue, (string) $userId)
                );
                if (!$historyResult) {
                    throw new RuntimeException('No se pudo registrar el historial de un cambio: ' . pg_last_error($this->con));
                }
                $updateResult = pg_query_params(
                    $this->con,
                    'UPDATE concreto_estructura_costo
                     SET valor_unitario = $1
                     WHERE id = $2 AND version_id = $3',
                    array($newValue, $id, $versionId)
                );
                if (!$updateResult) {
                    throw new RuntimeException('No se pudo actualizar una partida: ' . pg_last_error($this->con));
                }
                $changes++;
            }

            if (!pg_query($this->con, 'COMMIT')) {
                throw new RuntimeException('No se pudieron confirmar los cambios: ' . pg_last_error($this->con));
            }
            return $changes;
        } catch (Throwable $exception) {
            pg_query($this->con, 'ROLLBACK');
            throw $exception;
        }
    }

    public function marcarEstructuraAplicableTodosMeses($versionId, $year, $month, $type)
    {
        if (filter_var($versionId, FILTER_VALIDATE_INT) === false || (int) $versionId < 1 ||
            filter_var($year, FILTER_VALIDATE_INT) === false || (int) $year < 2000 || (int) $year > 9999 ||
            filter_var($month, FILTER_VALIDATE_INT) === false || (int) $month < 1 || (int) $month > 12 ||
            !is_string($type)) {
            throw new InvalidArgumentException('La versión o el tipo de estructura seleccionado no es válido.');
        }
        $year = (int) $year;
        $month = (int) $month;
        $type = strtoupper(trim($type));
        if (strlen($type) > 80 ||
            !preg_match('/^RCC\d{2,3}[A-Z0-9_]+(?:\(\$?\d+(?:\.\d{1,4})?\))?(?:\([A-Z0-9 ]+\))*$/', $type)) {
            throw new InvalidArgumentException('El tipo de estructura seleccionado no es válido.');
        }

        $codes = array(
            'MATERIALES',
            'EQUIPOS',
            'MANO_OBRA',
            'ADM',
            'UTILIDAD',
            'IVA_MATER',
            'DIFERENCIAL_ADM',
            'P_UNITARIO'
        );
        if (!pg_query($this->con, 'BEGIN')) {
            throw new RuntimeException('No se pudo iniciar la actualización de la estructura: ' . pg_last_error($this->con));
        }

        try {
            $activeVersion = pg_query_params(
                $this->con,
                'SELECT id FROM concreto_estructura_version WHERE id = $1 AND activa = TRUE FOR UPDATE',
                array((int) $versionId)
            );
            if (!$activeVersion || pg_num_rows($activeVersion) !== 1) {
                throw new InvalidArgumentException('Solo puedes marcar estructuras de la versión activa.');
            }

            $recordResult = pg_query_params(
                $this->con,
                'SELECT DISTINCT codigo
                 FROM concreto_estructura_costo
                 WHERE version_id = $1 AND anio = $2 AND mes = $3 AND tipo_concreto = $4',
                array((int) $versionId, $year, $month, $type)
            );
            if (!$recordResult) {
                throw new RuntimeException('No se pudieron comprobar las partidas de la estructura: ' . pg_last_error($this->con));
            }
            $storedCodes = array();
            while ($record = pg_fetch_assoc($recordResult)) {
                $storedCodes[] = $record['codigo'];
            }
            sort($storedCodes);
            $expectedCodes = $codes;
            sort($expectedCodes);
            if ($storedCodes !== $expectedCodes) {
                throw new InvalidArgumentException('La estructura debe tener sus siete componentes y el precio unitario para aplicarla a todos los meses.');
            }

            $updateResult = pg_query_params(
                $this->con,
                "UPDATE concreto_estructura_costo
                 SET periodo_etiqueta = 'Muestra aplicable a todos los meses'
                 WHERE version_id = $1 AND anio = $2 AND mes = $3 AND tipo_concreto = $4
                   AND periodo_etiqueta IS DISTINCT FROM 'Muestra aplicable a todos los meses'",
                array((int) $versionId, $year, $month, $type)
            );
            if (!$updateResult) {
                throw new RuntimeException('No se pudo marcar la estructura para todos los meses: ' . pg_last_error($this->con));
            }
            $updated = pg_affected_rows($updateResult);
            if (!pg_query($this->con, 'COMMIT')) {
                throw new RuntimeException('No se pudieron confirmar los cambios de alcance: ' . pg_last_error($this->con));
            }
            return $updated;
        } catch (Throwable $exception) {
            pg_query($this->con, 'ROLLBACK');
            throw $exception;
        }
    }

    public function agregarEstructura($versionId, $userId, $structure)
    {
        if (filter_var($versionId, FILTER_VALIDATE_INT) === false || (int) $versionId < 1 ||
            !is_array($structure)) {
            throw new InvalidArgumentException('La versión o los datos de la nueva estructura no son válidos.');
        }

        $type = strtoupper(trim((string) ($structure['tipo_concreto'] ?? '')));
        $type = preg_replace('/\s+/', '', $type);
        if (strlen($type) > 80 ||
            !preg_match('/^RCC\d{2,3}[A-Z0-9_]+(?:\(\$?\d+(?:\.\d{1,4})?\))?(?:\([A-Z0-9 ]+\))*$/', $type)) {
            throw new InvalidArgumentException('Ingresa un código válido, por ejemplo RCC280P o RCC210N($180).');
        }

        $codes = array(
            'MATERIALES',
            'EQUIPOS',
            'MANO_OBRA',
            'ADM',
            'UTILIDAD',
            'IVA_MATER',
            'DIFERENCIAL_ADM',
            'P_UNITARIO'
        );
        $names = array(
            'MATERIALES' => 'Materiales',
            'EQUIPOS' => 'Equipos',
            'MANO_OBRA' => 'Mano de obra',
            'ADM' => 'Administración (ADM)',
            'UTILIDAD' => 'Utilidad',
            'IVA_MATER' => 'IVA de materiales',
            'DIFERENCIAL_ADM' => 'Diferencial ADM',
            'P_UNITARIO' => 'P. Unitario'
        );
        $values = $structure['valores'] ?? null;
        if (!is_array($values) || count($values) !== count($codes)) {
            throw new InvalidArgumentException('Completa los siete componentes y el precio unitario.');
        }

        $validated = array();
        foreach ($codes as $code) {
            if (!array_key_exists($code, $values) || !is_scalar($values[$code])) {
                throw new InvalidArgumentException('Falta el valor de ' . $names[$code] . '.');
            }
            $value = trim((string) $values[$code]);
            if (!preg_match('/^\d+(?:[.,]\d{1,4})?$/', $value)) {
                throw new InvalidArgumentException('Los valores deben ser números no negativos con hasta cuatro decimales.');
            }
            $numericValue = (float) str_replace(',', '.', $value);
            if (!is_finite($numericValue) || $numericValue > 99999999999999.9999) {
                throw new InvalidArgumentException('El valor de ' . $names[$code] . ' supera el rango admitido.');
            }
            $validated[$code] = number_format($numericValue, 4, '.', '');
        }

        if (!pg_query($this->con, 'BEGIN')) {
            throw new RuntimeException('No se pudo iniciar el registro de la estructura: ' . pg_last_error($this->con));
        }

        try {
            $activeVersion = pg_query_params(
                $this->con,
                'SELECT id FROM concreto_estructura_version WHERE id = $1 AND activa = TRUE FOR UPDATE',
                array((int) $versionId)
            );
            if (!$activeVersion || pg_num_rows($activeVersion) !== 1) {
                throw new InvalidArgumentException('Solo puedes agregar estructuras a la versión activa.');
            }

            $periodResult = pg_query_params(
                $this->con,
                'SELECT anio, mes
                 FROM concreto_estructura_costo
                 WHERE version_id = $1
                 ORDER BY anio DESC, mes DESC
                 LIMIT 1',
                array((int) $versionId)
            );
            if (!$periodResult) {
                throw new RuntimeException('No se pudo determinar el período de referencia de la versión activa: ' . pg_last_error($this->con));
            }
            $period = pg_fetch_assoc($periodResult);
            if (!$period) {
                throw new InvalidArgumentException('La versión activa no tiene períodos para agregar la estructura.');
            }
            $year = (int) $period['anio'];
            $month = (int) $period['mes'];

            $duplicateResult = pg_query_params(
                $this->con,
                'SELECT 1
                 FROM concreto_estructura_costo
                 WHERE version_id = $1 AND tipo_concreto = $2
                 LIMIT 1',
                array((int) $versionId, $type)
            );
            if (!$duplicateResult) {
                throw new RuntimeException('No se pudo validar si la estructura ya existe: ' . pg_last_error($this->con));
            }
            if (pg_num_rows($duplicateResult) > 0) {
                throw new InvalidArgumentException('Ya existe una estructura de ese tipo en la versión activa.');
            }

            foreach ($codes as $code) {
                $recordType = $code === 'P_UNITARIO' ? 'precio_unitario' : 'componente';
                $insert = pg_query_params(
                    $this->con,
                    'INSERT INTO concreto_estructura_costo
                        (version_id, anio, mes, tipo_concreto, codigo, nombre, tipo_registro, valor_unitario, periodo_etiqueta)
                     VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9)',
                    array(
                        (int) $versionId,
                        $year,
                        $month,
                        $type,
                        $code,
                        $names[$code],
                        $recordType,
                        $validated[$code],
                        'Muestra aplicable a todos los meses'
                    )
                );
                if (!$insert) {
                    throw new RuntimeException('No se pudo guardar ' . $names[$code] . ': ' . pg_last_error($this->con));
                }
            }

            if (!pg_query($this->con, 'COMMIT')) {
                throw new RuntimeException('No se pudo confirmar la nueva estructura: ' . pg_last_error($this->con));
            }
            return array(
                'version_id' => (int) $versionId,
                'tipo_concreto' => $type,
                'partidas' => count($codes)
            );
        } catch (Throwable $exception) {
            pg_query($this->con, 'ROLLBACK');
            throw $exception;
        }
    }

    private function prepararRegistros($rows)
    {
        $records = array();
        foreach ($rows as $row) {
            if (($row['tipo'] ?? '') !== 'concreto') {
                continue;
            }
            $sourceCode = (string) ($row['codigo'] ?? '');
            if (strpos($sourceCode, 'COSTO|') === 0) {
                $parts = explode('|', $sourceCode, 3);
                if (count($parts) !== 3) {
                    throw new RuntimeException('El código de un componente de costo no es válido.');
                }
                $type = $parts[1];
                $code = $parts[2];
                $name = (string) ($row['nombre'] ?? '');
                $recordType = 'componente';
            } else {
                $type = $sourceCode;
                $code = 'P_UNITARIO';
                $name = 'P. Unitario';
                $recordType = 'precio_unitario';
            }
            $value = $row['precio_unitario'] ?? null;
            if ($type === '' || $code === '' || $name === '' ||
                !isset($row['anio'], $row['mes']) || !is_numeric($value)) {
                throw new RuntimeException('El libro contiene una partida de costo incompleta.');
            }
            $records[] = array(
                (int) $row['anio'],
                (int) $row['mes'],
                $type,
                $code,
                $name,
                $recordType,
                number_format((float) $value, 4, '.', ''),
                isset($row['periodo_etiqueta']) && $row['periodo_etiqueta'] !== ''
                    ? (string) $row['periodo_etiqueta']
                    : null
            );
        }
        return $records;
    }

    private function recogerFilas($result)
    {
        $rows = array();
        while ($row = pg_fetch_assoc($result)) {
            $rows[] = $row;
        }
        return $rows;
    }
}
