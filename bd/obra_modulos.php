<?php

require_once "conexion.php";
require_once __DIR__ . "/tasa_historica.php";

class obra_modulos
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function obtener_obra($id)
  {
    if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
      return null;
    }

    $result = pg_query_params(
      $this->con,
      "SELECT id, nombre, es_publico, res_social_como_gasto, aplica_timbre_fiscal
       FROM obra WHERE id = $1",
      array($id)
    );

    if (!$result) {
      error_log("No se pudo consultar la obra: " . pg_last_error($this->con));
      return null;
    }

    return pg_fetch_assoc($result) ?: null;
  }

  public function obtener_versiones_proyeccion($obraId)
  {
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1) {
      return false;
    }

    $original = pg_query_params(
      $this->con,
      "INSERT INTO obra_proyeccion_version (obra_id, nombre, es_original)
       VALUES ($1, 'Original', TRUE)
       ON CONFLICT (obra_id, nombre) DO NOTHING",
      array($obraId)
    );
    if (!$original) {
      error_log("No se pudo asegurar la versión original de la obra " . $obraId . ": " . pg_last_error($this->con));
      return false;
    }

    $result = pg_query_params(
      $this->con,
      "SELECT id, nombre, es_original, fecha_creacion
       FROM obra_proyeccion_version
       WHERE obra_id = $1
       ORDER BY es_original DESC, fecha_creacion, id",
      array($obraId)
    );
    if (!$result) {
      error_log("No se pudieron consultar las versiones proyectadas de la obra " . $obraId . ": " . pg_last_error($this->con));
      return false;
    }

    $versiones = array();
    while ($version = pg_fetch_assoc($result)) {
      $versiones[] = $version;
    }
    return $versiones;
  }

  public function crear_version_proyeccion($obraId, $nombre)
  {
    $nombre = trim((string) $nombre);
    $longitudNombre = function_exists('mb_strlen') ? mb_strlen($nombre, 'UTF-8') : strlen($nombre);
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1 ||
        $nombre === '' || $longitudNombre > 120 || self::normalizarTexto($nombre) === 'original') {
      return 'invalid';
    }

    $result = pg_query_params(
      $this->con,
      "INSERT INTO obra_proyeccion_version (obra_id, nombre, es_original)
       VALUES ($1, $2, FALSE)
       ON CONFLICT DO NOTHING
       RETURNING id",
      array($obraId, $nombre)
    );
    if (!$result) {
      error_log("No se pudo crear la versión proyectada de la obra " . $obraId . ": " . pg_last_error($this->con));
      return 'save';
    }

    if (pg_num_rows($result) === 0) {
      return 'version_exists';
    }

    $versionId = pg_fetch_result($result, 0, 'id');
    return $versionId === false ? 'save' : $versionId;
  }

  private function version_proyeccion_pertenece($obraId, $versionId)
  {
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1 ||
        filter_var($versionId, FILTER_VALIDATE_INT) === false || (int) $versionId < 1) {
      return false;
    }

    $result = pg_query_params(
      $this->con,
      "SELECT 1 FROM obra_proyeccion_version WHERE obra_id = $1 AND id = $2",
      array($obraId, $versionId)
    );
    if (!$result) {
      error_log("No se pudo validar la versión " . $versionId . " de la obra " . $obraId . ": " . pg_last_error($this->con));
      return false;
    }
    return pg_num_rows($result) === 1;
  }

  public function obtener_opciones($tipo)
  {
    $consultas = array(
      'tipo_ingresos' => "SELECT id, tipo_ingresos AS nombre FROM tipo_ingresos ORDER BY tipo_ingresos",
      'tipo_gasto' => "SELECT id, tipo_gasto AS nombre FROM tipo_gasto ORDER BY tipo_gasto",
      'tipo_unidad' => "SELECT id, tipo_unidad AS nombre FROM tipo_unidad ORDER BY tipo_unidad"
    );

    if (!isset($consultas[$tipo])) {
      return array();
    }

    $result = pg_query($this->con, $consultas[$tipo]);
    if (!$result) {
      error_log("No se pudieron consultar las opciones de " . $tipo . ": " . pg_last_error($this->con));
      return false;
    }

    $opciones = array();
    while ($row = pg_fetch_assoc($result)) {
      $opciones[] = $row;
    }
    return $opciones;
  }

  public function obtener_tipos_deduccion($obra)
  {
    if (!is_array($obra) || !isset($obra['es_publico'])) {
      return false;
    }

    $result = pg_query($this->con, "SELECT id, tipo_deduccion, activo, aplica_publico FROM tipo_deduccion ORDER BY tipo_deduccion");
    if (!$result) {
      error_log("No se pudieron consultar los tipos de deducción: " . pg_last_error($this->con));
      return false;
    }

    $tipos = array();
    while ($tipo = pg_fetch_assoc($result)) {
      if ($tipo['activo'] !== 't' ||
          ($obra['es_publico'] === 't' && $tipo['aplica_publico'] !== 't') ||
          ($obra['es_publico'] !== 't' && $tipo['aplica_publico'] === 't')) {
        continue;
      }

      $nombre = self::normalizarTexto($tipo['tipo_deduccion']);
      if ($obra['res_social_como_gasto'] === 't' && self::esTipoDeduccion($nombre, 'responsabilidad social')) {
        continue;
      }
      if ($obra['aplica_timbre_fiscal'] !== 't' && self::esTipoDeduccion($nombre, 'timbre fiscal')) {
        continue;
      }

      $tipos[] = $tipo;
    }

    return $tipos;
  }

  public function obtener_deducciones_ingreso($obraId)
  {
    $result = pg_query_params(
      $this->con,
      "SELECT ingreso_deducciones.id, ingreso_deducciones.ingreso_id,
              ingresos.fecha_ingreso, ingresos.monto_bruto,
              tipo_ingresos.tipo_ingresos AS tipo_ingreso,
              tipo_deduccion.id AS tipo_deduccion_id, tipo_deduccion.tipo_deduccion,
              ingreso_deducciones.porcentaje, ingreso_deducciones.monto_divisa,
              ingreso_deducciones.monto_deducciones_bs
       FROM ingreso_deducciones
       INNER JOIN ingresos ON ingresos.id = ingreso_deducciones.ingreso_id
       INNER JOIN tipo_ingresos ON tipo_ingresos.id = ingresos.tipo_ingresos_id
       INNER JOIN tipo_deduccion ON tipo_deduccion.id = ingreso_deducciones.tipo_deduccion
       WHERE ingresos.obra_id = $1
       ORDER BY ingresos.fecha_ingreso DESC, ingreso_deducciones.id DESC",
      array($obraId)
    );
    if (!$result) {
      error_log("No se pudieron consultar las deducciones de la obra " . $obraId . ": " . pg_last_error($this->con));
      return false;
    }

    $deducciones = array();
    while ($row = pg_fetch_assoc($result)) {
      $deducciones[] = $row;
    }
    return $deducciones;
  }

  public function obtener_deduccion_ingreso($obraId, $deduccionId)
  {
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1 ||
        filter_var($deduccionId, FILTER_VALIDATE_INT) === false || (int) $deduccionId < 1) {
      return null;
    }

    $result = pg_query_params(
      $this->con,
      "SELECT ingreso_deducciones.id, ingreso_deducciones.ingreso_id,
              ingreso_deducciones.tipo_deduccion, ingreso_deducciones.porcentaje,
              ingreso_deducciones.monto_divisa
       FROM ingreso_deducciones
       INNER JOIN ingresos ON ingresos.id = ingreso_deducciones.ingreso_id
       WHERE ingreso_deducciones.id = $1 AND ingresos.obra_id = $2",
      array($deduccionId, $obraId)
    );
    if (!$result) {
      error_log("No se pudo consultar la deducción " . $deduccionId . ": " . pg_last_error($this->con));
      return false;
    }

    return pg_fetch_assoc($result) ?: null;
  }

  public function registrar_deduccion_ingreso($obraId, $ingresoId, $tipoDeduccionId, $porcentaje, $montoDivisa)
  {
    return $this->guardar_deduccion_ingreso($obraId, $ingresoId, $tipoDeduccionId, $porcentaje, $montoDivisa, '');
  }

  public function actualizar_deduccion_ingreso($obraId, $deduccionId, $ingresoId, $tipoDeduccionId, $porcentaje, $montoDivisa)
  {
    return $this->guardar_deduccion_ingreso($obraId, $ingresoId, $tipoDeduccionId, $porcentaje, $montoDivisa, $deduccionId);
  }

  private function guardar_deduccion_ingreso($obraId, $ingresoId, $tipoDeduccionId, $porcentaje, $montoDivisa, $deduccionId)
  {
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1 ||
        filter_var($ingresoId, FILTER_VALIDATE_INT) === false || (int) $ingresoId < 1 ||
        filter_var($tipoDeduccionId, FILTER_VALIDATE_INT) === false || (int) $tipoDeduccionId < 1) {
      return 'invalid';
    }

    if ($deduccionId !== '') {
      $deduccionActual = $this->obtener_deduccion_ingreso($obraId, $deduccionId);
      if ($deduccionActual === false) {
        return 'save';
      }
      if ($deduccionActual === null) {
        return 'not_found';
      }
    }

    $porcentajeTexto = trim((string) $porcentaje);
    $montoDivisaTexto = trim((string) $montoDivisa);
    if (($porcentajeTexto === '') === ($montoDivisaTexto === '')) {
      return $porcentajeTexto === '' ? 'required' : 'invalid';
    }

    $porcentajeNormalizado = null;
    $montoDivisaNormalizado = null;
    if ($porcentajeTexto !== '') {
      $porcentajeNormalizado = self::normalizeAmount($porcentajeTexto, 3, 4);
      if ($porcentajeNormalizado === false || (float) $porcentajeNormalizado > 100) {
        return 'invalid';
      }
    } else {
      $montoDivisaNormalizado = self::normalizeAmount($montoDivisaTexto, 13, 8);
      if ($montoDivisaNormalizado === false) {
        return 'invalid';
      }
    }

    $obra = $this->obtener_obra($obraId);
    if ($obra === null) {
      return 'not_found';
    }
    if ($obra === false) {
      return 'save';
    }

    $tiposDeduccion = $this->obtener_tipos_deduccion($obra);
    if ($tiposDeduccion === false) {
      return 'save';
    }
    $tipoPermitido = false;
    foreach ($tiposDeduccion as $tipo) {
      if ((string) $tipo['id'] === (string) $tipoDeduccionId) {
        $tipoPermitido = true;
        break;
      }
    }
    if (!$tipoPermitido) {
      return 'invalid';
    }

    $ingresoResult = pg_query_params(
      $this->con,
      "SELECT monto_bruto, tasa_bcv
       FROM ingresos WHERE id = $1 AND obra_id = $2",
      array($ingresoId, $obraId)
    );
    if (!$ingresoResult) {
      error_log("No se pudo validar el ingreso " . $ingresoId . " para su deducción: " . pg_last_error($this->con));
      return 'save';
    }
    $ingreso = pg_fetch_assoc($ingresoResult);
    if (!$ingreso) {
      return 'not_found';
    }

    $montoIngresoBs = (float) $ingreso['monto_bruto'];
    $tasa = (float) $ingreso['tasa_bcv'];
    if ($tasa <= 0) {
      return 'invalid';
    }
    $montoIngresoDivisa = $montoIngresoBs / $tasa;

    if ($porcentajeNormalizado !== null) {
      $porcentajeCalculado = (float) $porcentajeNormalizado;
      $montoDeduccionDivisa = $montoIngresoDivisa * $porcentajeCalculado / 100;
      $montoDeduccionBs = $montoIngresoBs * $porcentajeCalculado / 100;
    } else {
      $montoDeduccionDivisa = (float) $montoDivisaNormalizado;
      if ($montoIngresoDivisa <= 0 || $montoDeduccionDivisa > $montoIngresoDivisa) {
        return 'invalid';
      }
      $porcentajeCalculado = $montoDeduccionDivisa / $montoIngresoDivisa * 100;
      $montoDeduccionBs = $montoDeduccionDivisa * $tasa;
    }

    if ($deduccionId !== '') {
      $result = pg_query_params(
        $this->con,
        "UPDATE ingreso_deducciones
         SET ingreso_id = $1, tipo_deduccion = $2, porcentaje = $3::double precision,
             monto_divisa = $4::double precision, monto_deducciones_bs = $5::double precision
         WHERE id = $6 AND ingreso_id IN (SELECT id FROM ingresos WHERE obra_id = $7)",
        array(
          $ingresoId,
          $tipoDeduccionId,
          sprintf('%.10F', $porcentajeCalculado),
          sprintf('%.12F', $montoDeduccionDivisa),
          sprintf('%.8F', $montoDeduccionBs),
          $deduccionId,
          $obraId
        )
      );
    } else {
      $result = pg_query_params(
        $this->con,
        "INSERT INTO ingreso_deducciones
           (ingreso_id, tipo_deduccion, porcentaje, monto_divisa, monto_deducciones_bs)
         VALUES ($1, $2, $3::double precision, $4::double precision, $5::double precision)",
        array(
          $ingresoId,
          $tipoDeduccionId,
          sprintf('%.10F', $porcentajeCalculado),
          sprintf('%.12F', $montoDeduccionDivisa),
          sprintf('%.8F', $montoDeduccionBs)
        )
      );
    }

    if (!$result) {
      error_log("No se pudo guardar la deducción del ingreso " . $ingresoId . ": " . pg_last_error($this->con));
      return 'save';
    }

    if (pg_affected_rows($result) !== 1) {
      return 'not_found';
    }
    return $deduccionId !== '' ? 'deduction_updated' : 'deduction_saved';
  }

  public function obtener_registros($obraId, $modulo, $versionId = null)
  {
    $consultas = array(
      'ingresos' => "SELECT ingresos.id, ingresos.fecha_ingreso, ingresos.tipo_ingresos_id, tipo_ingresos.tipo_ingresos AS tipo, ingresos.monto_bruto, ingresos.tasa_bcv, ingresos.reconversion
                     FROM ingresos INNER JOIN tipo_ingresos ON ingresos.tipo_ingresos_id = tipo_ingresos.id
                     WHERE ingresos.obra_id = $1 ORDER BY ingresos.fecha_ingreso DESC, ingresos.id DESC",
      'gastos' => "SELECT gastos.id, gastos.fecha_gasto, gastos.tipo_gasto_id, tipo_gasto.tipo_gasto AS tipo, gastos.monto_bruto_bs, gastos.monto_bruto_dolares, gastos.fiscal
                   FROM gastos INNER JOIN tipo_gasto ON gastos.tipo_gasto_id = tipo_gasto.id
                   WHERE gastos.obra_id = $1 ORDER BY gastos.fecha_gasto DESC, gastos.id DESC",
      'materiales' => "SELECT materiales_proyectados.descripcion, materiales_proyectados.cantidad, tipo_unidad.tipo_unidad AS unidad, materiales_proyectados.costo_proyectado
                       FROM materiales_proyectados INNER JOIN tipo_unidad ON materiales_proyectados.tipo_unidad_id = tipo_unidad.id
                       WHERE materiales_proyectados.obra_id = $1 AND materiales_proyectados.version_id = $2 ORDER BY materiales_proyectados.id DESC",
      'mano_obra' => "SELECT cargo, dias_estimados, costo_dia
                      FROM mano_obra_proyectados WHERE obra_id = $1 AND version_id = $2 ORDER BY id DESC",
      'equipos' => "SELECT descripcion, horas_estimadas, tarifa_hora
                    FROM equipos_proyectados WHERE obra_id = $1 AND version_id = $2 ORDER BY id DESC",
      'admin_proyectado' => "SELECT id, costo_proyectado
                             FROM admin_proyectado WHERE obra_id = $1 AND version_id = $2 ORDER BY id DESC",
      'utilidad_proyectado' => "SELECT id, costo_proyectado
                                FROM utilidad_proyectado WHERE obra_id = $1 AND version_id = $2 ORDER BY id DESC"
    );

    if (!isset($consultas[$modulo])) {
      return false;
    }

    $esProyectado = in_array($modulo, array('materiales', 'mano_obra', 'equipos', 'admin_proyectado', 'utilidad_proyectado'), true);
    if ($esProyectado && !$this->version_proyeccion_pertenece($obraId, $versionId)) {
      return false;
    }
    $parametros = $esProyectado ? array($obraId, $versionId) : array($obraId);
    $result = pg_query_params($this->con, $consultas[$modulo], $parametros);
    if (!$result) {
      error_log("No se pudieron consultar los registros de " . $modulo . ": " . pg_last_error($this->con));
      return false;
    }

    $registros = array();
    while ($row = pg_fetch_assoc($result)) {
      $registros[] = $row;
    }
    return $registros;
  }

  public function registrar($obraId, $modulo, $postData, $versionId = null)
  {
    $esProyectado = in_array($modulo, array('materiales', 'mano_obra', 'equipos', 'admin_proyectado', 'utilidad_proyectado'), true);
    $configuraciones = array(
      'ingresos' => array(
        'sql' => "INSERT INTO ingresos (obra_id, fecha_ingreso, tipo_ingresos_id, monto_bruto, tasa_bcv, reconversion)
                  VALUES ($1, $2, $3, $4, $5, $4::numeric / $5::numeric)",
        'campos' => array('fecha_ingreso', 'tipo_ingresos_id', 'monto_bruto')
      ),
      'gastos' => array(
        'sql' => "INSERT INTO gastos (obra_id, tipo_gasto_id, fecha_gasto, monto_bruto_bs, monto_bruto_dolares, fiscal)
                  VALUES ($1, $2, $3, $4, $4::numeric / $6::numeric, $5)",
        'campos' => array('tipo_gasto_id', 'fecha_gasto', 'monto_bruto_bs', 'fiscal')
      ),
      'materiales' => array(
        'sql' => "INSERT INTO materiales_proyectados (obra_id, version_id, descripcion, cantidad, tipo_unidad_id, costo_proyectado)
                  VALUES ($1, $2, $3, $4, $5, $6)",
        'campos' => array('descripcion', 'cantidad', 'tipo_unidad_id', 'costo_proyectado')
      ),
      'mano_obra' => array(
        'sql' => "INSERT INTO mano_obra_proyectados (obra_id, version_id, cargo, dias_estimados, costo_dia)
                  VALUES ($1, $2, $3, $4, $5)",
        'campos' => array('cargo', 'dias_estimados', 'costo_dia')
      ),
      'equipos' => array(
        'sql' => "INSERT INTO equipos_proyectados (obra_id, version_id, descripcion, horas_estimadas, tarifa_hora)
                  VALUES ($1, $2, $3, $4, $5)",
        'campos' => array('descripcion', 'horas_estimadas', 'tarifa_hora')
      ),
      'admin_proyectado' => array(
        'sql' => "INSERT INTO admin_proyectado (obra_id, version_id, costo_proyectado) VALUES ($1, $2, $3)",
        'campos' => array('costo_proyectado')
      ),
      'utilidad_proyectado' => array(
        'sql' => "INSERT INTO utilidad_proyectado (obra_id, version_id, costo_proyectado) VALUES ($1, $2, $3)",
        'campos' => array('costo_proyectado')
      )
    );

    if (!isset($configuraciones[$modulo])) {
      return 'invalid';
    }
    if ($esProyectado && !$this->version_proyeccion_pertenece($obraId, $versionId)) {
      return 'invalid';
    }

    $camposObligatorios = array(
      'ingresos' => array('fecha_ingreso', 'tipo_ingresos_id', 'monto_bruto'),
      'gastos' => array('tipo_gasto_id', 'fecha_gasto', 'monto_bruto_bs'),
      'materiales' => array('descripcion', 'cantidad', 'tipo_unidad_id', 'costo_proyectado'),
      'mano_obra' => array('cargo', 'dias_estimados', 'costo_dia'),
      'equipos' => array('descripcion', 'horas_estimadas', 'tarifa_hora'),
      'admin_proyectado' => array('costo_proyectado'),
      'utilidad_proyectado' => array('costo_proyectado')
    );

    foreach ($camposObligatorios[$modulo] as $campo) {
      if (self::postString($postData, $campo) === '') {
        return 'required';
      }
    }

    if ($modulo === 'ingresos' && !self::isValidDate(self::postString($postData, 'fecha_ingreso'))) {
      return 'invalid';
    }
    if ($modulo === 'gastos' && !self::isValidDate(self::postString($postData, 'fecha_gasto'))) {
      return 'invalid';
    }

    $tasaHistorica = null;
    if ($modulo === 'gastos' || $modulo === 'ingresos') {
      $fechaTasa = self::postString($postData, $modulo === 'gastos' ? 'fecha_gasto' : 'fecha_ingreso');
      $consultaTasa = consultar_tasa_bcv_historica($fechaTasa);
      if (!$consultaTasa['ok']) {
        return 'rate_unavailable';
      }
      $tasaHistorica = $consultaTasa['tasa'];
    }

    $valores = array((string) $obraId);
    if ($esProyectado) {
      $valores[] = (string) $versionId;
    }
    foreach ($configuraciones[$modulo]['campos'] as $campo) {
      $valor = self::postString($postData, $campo);

      if ($modulo === 'gastos' && $campo === 'fiscal') {
        $valores[] = isset($postData['fiscal']) ? 'true' : 'false';
      } elseif (in_array($campo, array('tipo_ingresos_id', 'tipo_gasto_id', 'tipo_unidad_id'), true)) {
        if (filter_var($valor, FILTER_VALIDATE_INT) === false || (int) $valor < 1) {
          return 'invalid';
        } else {
          $valores[] = $valor;
        }
      } elseif (in_array($campo, array('fecha_ingreso', 'fecha_gasto'), true)) {
        if (!self::isValidDate($valor)) {
          return 'invalid';
        }
        $valores[] = $valor;
      } elseif (in_array($campo, array('monto_bruto', 'tasa_bcv', 'reconversion', 'monto_bruto_bs', 'monto_bruto_dolares', 'costo_unitario', 'costo_proyectado', 'costo_dia', 'tarifa_hora'), true)) {
        $amount = self::normalizeAmount($valor, 13, 2);
        if ($amount === false) {
          return 'invalid';
        }
        $valores[] = $amount;
      } elseif (in_array($campo, array('cantidad'), true)) {
        $amount = self::normalizeAmount($valor, 8, 4);
        if ($amount === false) {
          return 'invalid';
        }
        $valores[] = $amount;
      } elseif (in_array($campo, array('horas_trabajadas', 'horas_estimadas', 'dias_estimados'), true)) {
        $integerDigits = $campo === 'dias_estimados' ? 6 : 8;
        $amount = self::normalizeAmount($valor, $integerDigits, 2);
        if ($amount === false) {
          return 'invalid';
        }
        $valores[] = $amount;
      } elseif (in_array($campo, array('descripcion', 'cargo'), true)) {
        $longitudMaxima = $campo === 'cargo' ? 100 : 2000;
        if ($valor === '' || strlen($valor) > $longitudMaxima) {
          return 'invalid';
        }
        $valores[] = $valor;
      } else {
        $valores[] = $valor;
      }
    }

    if ($modulo === 'gastos' || $modulo === 'ingresos') {
      $valores[] = $tasaHistorica;
    }

    $result = pg_query_params($this->con, $configuraciones[$modulo]['sql'], $valores);
    if (!$result) {
      error_log("No se pudo registrar " . $modulo . " en la obra " . $obraId . ": " . pg_last_error($this->con));
      return 'save';
    }

    return 'ok';
  }

  public function registrar_lote($obraId, $modulo, $registros, $versionId)
  {
    if (!in_array($modulo, array('materiales', 'mano_obra', 'equipos', 'admin_proyectado', 'utilidad_proyectado'), true) ||
        !is_array($registros) || count($registros) < 1 || count($registros) > 250 ||
        !$this->version_proyeccion_pertenece($obraId, $versionId)) {
      return 'invalid';
    }

    if (!pg_query($this->con, 'BEGIN')) {
      error_log("No se pudo iniciar la importación de " . $modulo . ": " . pg_last_error($this->con));
      return 'save';
    }

    foreach ($registros as $registro) {
      if (!is_array($registro)) {
        pg_query($this->con, 'ROLLBACK');
        return 'invalid';
      }

      if ($modulo === 'materiales') {
        $unidadId = $this->obtener_id_unidad_importada(self::unidad_documento(self::postString($registro, 'unidad_texto')));
        if ($unidadId === false) {
          pg_query($this->con, 'ROLLBACK');
          return 'save';
        }
        $registro['tipo_unidad_id'] = $unidadId;
      }

      $resultado = $this->registrar($obraId, $modulo, $registro, $versionId);
      if ($resultado !== 'ok') {
        if (!pg_query($this->con, 'ROLLBACK')) {
          error_log("No se pudo revertir la importación de " . $modulo . ": " . pg_last_error($this->con));
        }
        return $resultado;
      }
    }

    if (!pg_query($this->con, 'COMMIT')) {
      error_log("No se pudo confirmar la importación de " . $modulo . ": " . pg_last_error($this->con));
      pg_query($this->con, 'ROLLBACK');
      return 'save';
    }

    return 'ok';
  }

  public static function unidad_documento($unidad)
  {
    $unidad = self::normalizarTexto(trim((string) $unidad));
    $equivalencias = array(
      'kgs' => array('kg', 'kgs', 'kilogramo', 'kilogramos'),
      'kgf' => array('kgf', 'kilogramo fuerza'),
      'lts' => array('lt', 'lts', 'litro', 'litros'),
      'ton' => array('ton', 'tons', 'tonelada', 'toneladas'),
      'und' => array('und', 'unidad', 'unidades'),
      'pza' => array('pza', 'pieza', 'piezas'),
      'rollo' => array('rollo', 'rollos'),
      'kms' => array('km', 'kms', 'kilometro', 'kilometros'),
      'm3' => array('m3', 'metro cubico', 'metros cubicos'),
      'm3xkm' => array('m3xkm', 'm3 x km'),
      'metros' => array('ml', 'metro lineal', 'metros lineales', 'metro', 'metros'),
      'galon' => array('gl', 'galon', 'galones'),
      'juego' => array('juego', 'juegos')
    );

    foreach ($equivalencias as $nombre => $alias) {
      if (in_array($unidad, $alias, true)) {
        if ($nombre === 'm3xkm') {
          return 'M3xKm';
        }
        return $nombre === 'kgs' ? 'Kgs' : ucfirst($nombre);
      }
    }

    return false;
  }

  private function obtener_id_unidad_importada($nombreUnidad)
  {
    if (!is_string($nombreUnidad) || $nombreUnidad === '') {
      return false;
    }

    $result = pg_query_params(
      $this->con,
      "SELECT id FROM tipo_unidad WHERE LOWER(tipo_unidad) = LOWER($1) ORDER BY id LIMIT 1",
      array($nombreUnidad)
    );
    if (!$result) {
      error_log("No se pudo consultar la unidad importada " . $nombreUnidad . ": " . pg_last_error($this->con));
      return false;
    }
    $unidad = pg_fetch_assoc($result);
    if ($unidad) {
      return $unidad['id'];
    }

    $result = pg_query_params(
      $this->con,
      "INSERT INTO tipo_unidad (tipo_unidad) VALUES ($1) RETURNING id",
      array($nombreUnidad)
    );
    if (!$result) {
      error_log("No se pudo registrar la unidad importada " . $nombreUnidad . ": " . pg_last_error($this->con));
      return false;
    }

    $unidad = pg_fetch_assoc($result);
    return $unidad ? $unidad['id'] : false;
  }

  public function obtener_gasto($obraId, $gastoId)
  {
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1 ||
        filter_var($gastoId, FILTER_VALIDATE_INT) === false || (int) $gastoId < 1) {
      return null;
    }

    $result = pg_query_params(
      $this->con,
      "SELECT id, tipo_gasto_id, fecha_gasto, monto_bruto_bs, fiscal
       FROM gastos WHERE id = $1 AND obra_id = $2",
      array($gastoId, $obraId)
    );
    if (!$result) {
      error_log("No se pudo consultar el gasto " . $gastoId . ": " . pg_last_error($this->con));
      return false;
    }

    return pg_fetch_assoc($result) ?: null;
  }

  public function actualizar_gasto($obraId, $gastoId, $postData)
  {
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1 ||
        filter_var($gastoId, FILTER_VALIDATE_INT) === false || (int) $gastoId < 1) {
      return 'invalid';
    }

    $actual = $this->obtener_gasto($obraId, $gastoId);
    if ($actual === false) {
      return 'save';
    }
    if ($actual === null) {
      return 'not_found';
    }

    $tipoGastoId = self::postString($postData, 'tipo_gasto_id');
    $fecha = self::postString($postData, 'fecha_gasto');
    $montoBs = self::normalizeAmount(self::postString($postData, 'monto_bruto_bs'), 13, 2);
    if (filter_var($tipoGastoId, FILTER_VALIDATE_INT) === false || (int) $tipoGastoId < 1 ||
        !self::isValidDate($fecha) || $montoBs === false) {
      return 'invalid';
    }

    $consultaTasa = consultar_tasa_bcv_historica($fecha);
    if (!$consultaTasa['ok']) {
      return 'rate_unavailable';
    }

    $result = pg_query_params(
      $this->con,
      "UPDATE gastos
       SET tipo_gasto_id = $1,
           fecha_gasto = $2,
           monto_bruto_bs = $3,
           monto_bruto_dolares = $3::numeric / $5::numeric,
           fiscal = $4
       WHERE id = $6 AND obra_id = $7",
      array(
        $tipoGastoId,
        $fecha,
        $montoBs,
        isset($postData['fiscal']) ? 'true' : 'false',
        $consultaTasa['tasa'],
        $gastoId,
        $obraId
      )
    );

    if (!$result) {
      error_log("No se pudo actualizar el gasto " . $gastoId . " de la obra " . $obraId . ": " . pg_last_error($this->con));
      return 'save';
    }

    return pg_affected_rows($result) === 1 ? 'updated' : 'not_found';
  }

  public function obtener_ingreso($obraId, $ingresoId)
  {
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1 ||
        filter_var($ingresoId, FILTER_VALIDATE_INT) === false || (int) $ingresoId < 1) {
      return null;
    }

    $result = pg_query_params(
      $this->con,
      "SELECT id, tipo_ingresos_id, fecha_ingreso, monto_bruto
       FROM ingresos WHERE id = $1 AND obra_id = $2",
      array($ingresoId, $obraId)
    );
    if (!$result) {
      error_log("No se pudo consultar el ingreso " . $ingresoId . ": " . pg_last_error($this->con));
      return false;
    }

    return pg_fetch_assoc($result) ?: null;
  }

  public function actualizar_ingreso($obraId, $ingresoId, $postData)
  {
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1 ||
        filter_var($ingresoId, FILTER_VALIDATE_INT) === false || (int) $ingresoId < 1) {
      return 'invalid';
    }

    $actual = $this->obtener_ingreso($obraId, $ingresoId);
    if ($actual === false) {
      return 'save';
    }
    if ($actual === null) {
      return 'not_found';
    }

    $tipoIngresoId = self::postString($postData, 'tipo_ingresos_id');
    $fecha = self::postString($postData, 'fecha_ingreso');
    $monto = self::normalizeAmount(self::postString($postData, 'monto_bruto'), 13, 2);
    if (filter_var($tipoIngresoId, FILTER_VALIDATE_INT) === false || (int) $tipoIngresoId < 1 ||
        !self::isValidDate($fecha) || $monto === false) {
      return 'invalid';
    }

    $consultaTasa = consultar_tasa_bcv_historica($fecha);
    if (!$consultaTasa['ok']) {
      return 'rate_unavailable';
    }

    $result = pg_query_params(
      $this->con,
      "UPDATE ingresos
       SET tipo_ingresos_id = $1,
           fecha_ingreso = $2,
           monto_bruto = $3,
           tasa_bcv = $4,
           reconversion = $3::numeric / $4::numeric
       WHERE id = $5 AND obra_id = $6",
      array($tipoIngresoId, $fecha, $monto, $consultaTasa['tasa'], $ingresoId, $obraId)
    );

    if (!$result) {
      error_log("No se pudo actualizar el ingreso " . $ingresoId . " de la obra " . $obraId . ": " . pg_last_error($this->con));
      return 'save';
    }

    return pg_affected_rows($result) === 1 ? 'income_updated' : 'not_found';
  }

  private static function postString($postData, $key)
  {
    return isset($postData[$key]) && is_string($postData[$key]) ? trim($postData[$key]) : '';
  }

  private static function isValidDate($date)
  {
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsedDate &&
      $parsedDate->format('Y-m-d') === $date &&
      $date <= date('Y-m-d');
  }

  private static function normalizeAmount($value, $integerDigits, $decimalDigits)
  {
    $value = str_replace(',', '.', trim((string) $value));
    $pattern = '/^\d{1,' . $integerDigits . '}(?:\.\d{1,' . $decimalDigits . '})?$/';
    if (preg_match($pattern, $value) !== 1 || (float) $value < 0) {
      return false;
    }
    return $value;
  }

  private static function normalizarTexto($texto)
  {
    $texto = function_exists('mb_strtolower')
      ? mb_strtolower((string) $texto, 'UTF-8')
      : strtolower((string) $texto);
    return strtr($texto, array(
      'á' => 'a',
      'é' => 'e',
      'í' => 'i',
      'ó' => 'o',
      'ú' => 'u',
      'ü' => 'u'
    ));
  }

  private static function esTipoDeduccion($nombre, $concepto)
  {
    return strpos($nombre, $concepto) !== false;
  }

}
