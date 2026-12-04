<?php

require_once "conexion.php";

class actualizar_obra
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function crear_addendum_obra($obraId, $nombreAddendum, $versionActualId = null)
  {
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1 || trim($nombreAddendum) === '') {
      return 'version_invalid';
    }

    $nombreAddendum = trim($nombreAddendum);

    // Asegurar que la versión Original existe
    pg_query_params(
      $this->con,
      "INSERT INTO obra_proyeccion_version (obra_id, nombre, es_original, monto_global, tasa, fecha_contrato)
       SELECT id, 'Original', TRUE, monto_global, tasa, fecha_contrato
       FROM obra WHERE id = $1
       ON CONFLICT (obra_id, nombre) DO NOTHING",
      array($obraId)
    );

    // Verificar si ya existe un addendum con ese nombre
    $chequear = pg_query_params(
      $this->con,
      "SELECT id FROM obra_proyeccion_version WHERE obra_id = $1 AND LOWER(nombre) = LOWER($2)",
      array($obraId, $nombreAddendum)
    );
    if ($chequear && pg_num_rows($chequear) > 0) {
      return 'version_exists';
    }

    $montoClonar = null;
    $tasaClonar = null;
    $fechaClonar = null;

    if (!empty($versionActualId) && filter_var($versionActualId, FILTER_VALIDATE_INT) !== false) {
      $resVer = pg_query_params(
        $this->con,
        "SELECT monto_global, tasa, fecha_contrato FROM obra_proyeccion_version WHERE id = $1 AND obra_id = $2",
        array($versionActualId, $obraId)
      );
      if ($resVer && $filaVer = pg_fetch_assoc($resVer)) {
        $montoClonar = $filaVer['monto_global'];
        $tasaClonar = $filaVer['tasa'];
        $fechaClonar = $filaVer['fecha_contrato'];
      }
    }

    if ($montoClonar === null || $montoClonar === '' || $fechaClonar === null || $fechaClonar === '') {
      $resObra = pg_query_params(
        $this->con,
        "SELECT monto_global, tasa, fecha_contrato FROM obra WHERE id = $1",
        array($obraId)
      );
      if ($resObra && $filaObra = pg_fetch_assoc($resObra)) {
        if ($montoClonar === null || $montoClonar === '') {
          $montoClonar = $filaObra['monto_global'];
          $tasaClonar = $filaObra['tasa'];
        }
        if ($fechaClonar === null || $fechaClonar === '') {
          $fechaClonar = $filaObra['fecha_contrato'];
        }
      }
    }

    $result = pg_query_params(
      $this->con,
      "INSERT INTO obra_proyeccion_version (obra_id, nombre, es_original, monto_global, tasa, fecha_contrato)
       VALUES ($1, $2, FALSE, $3, $4, $5)
       RETURNING id",
      array($obraId, $nombreAddendum, $montoClonar, $tasaClonar, $fechaClonar)
    );

    if (!$result || pg_num_rows($result) === 0) {
      error_log("No se pudo crear el addendum de obra: " . pg_last_error($this->con));
      return 'save';
    }

    $fila = pg_fetch_assoc($result);
    return (string) $fila['id'];
  }

  public function obtener_versiones_obra($obraId)
  {
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1) {
      return array();
    }

    pg_query_params(
      $this->con,
      "INSERT INTO obra_proyeccion_version (obra_id, nombre, es_original, monto_global, tasa, fecha_contrato)
       SELECT id, 'Original', TRUE, monto_global, tasa, fecha_contrato
       FROM obra WHERE id = $1
       ON CONFLICT (obra_id, nombre) DO UPDATE
       SET monto_global = CASE WHEN obra_proyeccion_version.monto_global IS NULL OR obra_proyeccion_version.monto_global = 0 THEN EXCLUDED.monto_global ELSE obra_proyeccion_version.monto_global END,
           tasa = CASE WHEN obra_proyeccion_version.tasa IS NULL OR obra_proyeccion_version.tasa = 0 THEN EXCLUDED.tasa ELSE obra_proyeccion_version.tasa END,
           fecha_contrato = CASE WHEN obra_proyeccion_version.fecha_contrato IS NULL THEN EXCLUDED.fecha_contrato ELSE obra_proyeccion_version.fecha_contrato END
       WHERE obra_proyeccion_version.es_original = TRUE",
      array($obraId)
    );

    $result = pg_query_params(
      $this->con,
      "SELECT id, nombre, es_original, fecha_creacion, monto_global, tasa, fecha_contrato
       FROM obra_proyeccion_version
       WHERE obra_id = $1
       ORDER BY es_original DESC, fecha_creacion ASC, id ASC",
      array($obraId)
    );

    if (!$result) {
      return array();
    }

    $versiones = array();
    while ($version = pg_fetch_assoc($result)) {
      $versiones[] = $version;
    }
    return $versiones;
  }

  public function obtener_obra($id)
  {
    if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
      return null;
    }

    $result = pg_query_params(
      $this->con,
      "SELECT id, cliente_id, fecha_contrato, nombre, es_publico, monto_global, tasa,
              reconversion, res_social_como_gasto, aplica_timbre_fiscal,
              CASE WHEN foto IS NULL THEN '' ELSE convert_from(foto, 'UTF8') END AS foto
       FROM obra
       WHERE id = $1",
      array($id)
    );

    if (!$result) {
      error_log("No se pudo consultar la obra para editar: " . pg_last_error($this->con));
      return null;
    }

    return pg_fetch_assoc($result) ?: null;
  }

  public function actualizar_obra($postData)
  {
    $id = self::postString($postData, 'id');
    $versionId = self::postString($postData, 'version_id');
    $nombre = self::postString($postData, 'nombre');
    $clienteId = self::postString($postData, 'cliente');
    $fechaContrato = self::postString($postData, 'fecha_contrato');
    $montoGlobal = str_replace(',', '.', self::postString($postData, 'monto_global'));
    $tasa = str_replace(',', '.', self::postString($postData, 'tasa'));

    if ($id === '' || $nombre === '' || $clienteId === '' || $fechaContrato === '' ||
        $montoGlobal === '' || $tasa === '') {
      $this->redirigir($id, 'required', $versionId);
    }

    if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1 ||
        preg_match('/^.{1,150}$/us', $nombre) !== 1 ||
        filter_var($clienteId, FILTER_VALIDATE_INT) === false || (int) $clienteId < 1 ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaContrato) ||
        !self::isValidDate($fechaContrato) ||
        !self::isValidAmount($montoGlobal) ||
        !self::isValidAmount($tasa)) {
      $this->redirigir($id, 'invalid', $versionId);
    }

    $current = $this->obtener_obra($id);
    if ($current === null) {
      $this->redirigir($id, 'not_found', $versionId);
    }

    $duplicate = pg_query_params(
      $this->con,
      "SELECT 1 FROM obra WHERE nombre = $1 AND id <> $2",
      array($nombre, $id)
    );

    if (!$duplicate) {
      error_log("No se pudo validar el nombre de la obra: " . pg_last_error($this->con));
      $this->redirigir($id, 'save', $versionId);
    }

    if (pg_num_rows($duplicate) > 0) {
      $this->redirigir($id, 'duplicate', $versionId);
    }

    $photoPath = $current['foto'] ?? '';
    $uploadedPath = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
      $photo = $_FILES['foto'];
      if ($photo['error'] !== UPLOAD_ERR_OK) {
        $message = in_array($photo['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE), true)
          ? 'photo_size'
          : 'photo_upload';
        $this->redirigir($id, $message, $versionId);
      }

      if ($photo['size'] > 5 * 1024 * 1024) {
        $this->redirigir($id, 'photo_size', $versionId);
      }

      $fileInfo = new finfo(FILEINFO_MIME_TYPE);
      $mimeType = $fileInfo->file($photo['tmp_name']);
      $allowedTypes = array(
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
      );

      if (!isset($allowedTypes[$mimeType]) || getimagesize($photo['tmp_name']) === false) {
        $this->redirigir($id, 'photo_type', $versionId);
      }

      $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'obras';
      if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        error_log("No se pudo crear el directorio de fotos de obras: " . $uploadDirectory);
        $this->redirigir($id, 'photo_upload', $versionId);
      }

      $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
      $uploadedPath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
      if (!move_uploaded_file($photo['tmp_name'], $uploadedPath)) {
        $this->redirigir($id, 'photo_upload', $versionId);
      }

      $photoPath = '../uploads/obras/' . $fileName;
    }

    // Determinar si la versión seleccionada es un addendum
    $esAddendum = false;
    if ($versionId !== '' && filter_var($versionId, FILTER_VALIDATE_INT) !== false) {
      $resVer = pg_query_params(
        $this->con,
        "SELECT es_original FROM obra_proyeccion_version WHERE id = $1 AND obra_id = $2",
        array($versionId, $id)
      );
      if ($resVer && $filaVer = pg_fetch_assoc($resVer)) {
        $esAddendum = ($filaVer['es_original'] === 'f' || $filaVer['es_original'] === false);
      }
    }

    if ($esAddendum) {
      // 1. Guardar los datos específicos del addendum en obra_proyeccion_version
      pg_query_params(
        $this->con,
        "UPDATE obra_proyeccion_version
         SET monto_global = $1, tasa = $2, fecha_contrato = $3
         WHERE id = $4 AND obra_id = $5",
        array($montoGlobal, $tasa, $fechaContrato, $versionId, $id)
      );

      // 2. Actualizar los datos compartidos de la obra (sin sobreescribir montos del contrato original)
      $result = pg_query_params(
        $this->con,
        "UPDATE obra
         SET cliente_id = $1, nombre = $2, es_publico = $3,
             res_social_como_gasto = $4, aplica_timbre_fiscal = $5,
             foto = CASE WHEN $6::text = '' THEN foto ELSE convert_to($6::text, 'UTF8') END
         WHERE id = $7",
        array(
          $clienteId,
          $nombre,
          isset($postData['es_publico']) ? 'true' : 'false',
          isset($postData['res_social_como_gasto']) ? 'true' : 'false',
          isset($postData['aplica_timbre_fiscal']) ? 'true' : 'false',
          $photoPath,
          $id
        )
      );
    } else {
      // Actualizar datos del contrato original en obra
      $result = pg_query_params(
        $this->con,
        "UPDATE obra
         SET cliente_id = $1, fecha_contrato = $2, nombre = $3, es_publico = $4,
             monto_global = $5, tasa = $6, reconversion = $5::numeric * $6::numeric,
             res_social_como_gasto = $7, aplica_timbre_fiscal = $8,
             foto = CASE WHEN $9::text = '' THEN foto ELSE convert_to($9::text, 'UTF8') END
         WHERE id = $10",
        array(
          $clienteId,
          $fechaContrato,
          $nombre,
          isset($postData['es_publico']) ? 'true' : 'false',
          $montoGlobal,
          $tasa,
          isset($postData['res_social_como_gasto']) ? 'true' : 'false',
          isset($postData['aplica_timbre_fiscal']) ? 'true' : 'false',
          $photoPath,
          $id
        )
      );

      // Sincronizar la versión Original
      pg_query_params(
        $this->con,
        "UPDATE obra_proyeccion_version
         SET monto_global = $1, tasa = $2, fecha_contrato = $3
         WHERE obra_id = $4 AND es_original = TRUE",
        array($montoGlobal, $tasa, $fechaContrato, $id)
      );
    }

    if (!$result) {
      if ($uploadedPath !== '') {
        unlink($uploadedPath);
      }
      error_log("No se pudo actualizar la obra: " . pg_last_error($this->con));
      $this->redirigir($id, 'save', $versionId);
    }

    pg_close($this->con);
    header("Location: editobra_admin.php?editId=" . rawurlencode($id) . ($versionId !== '' ? "&versionId=" . rawurlencode($versionId) : "") . "&msg=updated");
    exit();
  }

  private function redirigir($id, $message, $versionId = '')
  {
    pg_close($this->con);
    $url = "editobra_admin.php?editId=" . rawurlencode($id) . ($versionId !== '' ? "&versionId=" . rawurlencode($versionId) : "") . "&msg=" . rawurlencode($message);
    header("Location: " . $url);
    exit();
  }

  private static function postString($postData, $key)
  {
    return isset($postData[$key]) && is_string($postData[$key]) ? trim($postData[$key]) : '';
  }

  private static function isValidDate($date)
  {
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsedDate && $parsedDate->format('Y-m-d') === $date;
  }

  private static function isValidAmount($amount)
  {
    return preg_match('/^\d{1,13}(?:\.\d{1,2})?$/', $amount) === 1;
  }
}
