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

public function crear_addendum_obra($obraId, $nombreAddendum, $versionActualId = null) {
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int) $obraId < 1 || trim($nombreAddendum) === '') {
      return 'version_invalid';
    }

    $nombreAddendum = trim($nombreAddendum);

    $original = pg_query_params(
      $this->con,
      "INSERT INTO obra_proyeccion_version (obra_id, nombre, es_original, monto_global, tasa, fecha_contrato)
      SELECT $1, 'Original', TRUE, monto_global, tasa, fecha_contrato 
      FROM obra WHERE id = $1
      ON CONFLICT (obra_id, nombre) DO NOTHING",
      array($obraId)
    );

    $chequear = pg_query_params(
      $this->con,
      "SELECT id FROM obra_proyeccion_version WHERE obra_id = $1 AND nombre = $2",
      array($obraId, $nombreAddendum)
    );
    if ($chequear && pg_num_rows($chequear) > 0) {
      return 'version_exists';
    }

    $montoClonar = 0;
    $tasaClonar = 0;
    $fechaClonar = null;

    if (!empty($versionActualId)) {
      $resVer = pg_query_params($this->con, "SELECT monto_global, tasa, fecha_contrato FROM obra_proyeccion_version WHERE id = $1", array($versionActualId));
      if ($resVer && $filaVer = pg_fetch_assoc($resVer)) {
        $montoClonar = $filaVer['monto_global'];
        $tasaClonar = $filaVer['tasa'];
        $fechaClonar = $filaVer['fecha_contrato'];
      }
    } else {
      $resObra = pg_query_params($this->con, "SELECT monto_global, tasa, fecha_contrato FROM obra WHERE id = $1", array($obraId));
      if ($resObra && $filaObra = pg_fetch_assoc($resObra)) {
        $montoClonar = $filaObra['monto_global'];
        $tasaClonar = $filaObra['tasa'];
        $fechaClonar = $filaObra['fecha_contrato'];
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
      return 'save';
    }

    $fila = pg_fetch_assoc($result);
    return (string) $fila['id'];
  }

  public function obtener_versiones_obra($obraId){
    if (filter_var($obraId, FILTER_VALIDATE_INT) === false || (int)$obraId < 1) {
      return array();
    }

    pg_query_params (
      $this->con,
      "INSERT INTO obra_proyeccion_version (obra_id, nombre, es_original)
      VALUES ($1, 'Original', TRUE)
      ON CONFLICT (obra_id, nombre) DO NOTHING",
      array($obraId)
    );

    $result = pg_query_params($this->con,
    "SELECT id, nombre, es_original, fecha_creacion
    FROM obra_proyeccion_version
    WHERE obra_id = $1
    ORDER BY es_original DESC, fecha_creacion, id",
    array($obraId));

    if (!$result){
      return array ();
    }

    $versiones = array();
    while ($version = pg_fetch_assoc($result)){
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
    $nombre = self::postString($postData, 'nombre');
    $clienteId = self::postString($postData, 'cliente');
    $fechaContrato = self::postString($postData, 'fecha_contrato');
    $montoGlobal = str_replace(',', '.', self::postString($postData, 'monto_global'));
    $tasa = str_replace(',', '.', self::postString($postData, 'tasa'));

    if ($id === '' || $nombre === '' || $clienteId === '' || $fechaContrato === '' ||
        $montoGlobal === '' || $tasa === '') {
      $this->redirigir($id, 'required');
    }

    if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1 ||
        preg_match('/^.{1,150}$/us', $nombre) !== 1 ||
        filter_var($clienteId, FILTER_VALIDATE_INT) === false || (int) $clienteId < 1 ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaContrato) ||
        !self::isValidDate($fechaContrato) ||
        !self::isValidAmount($montoGlobal) ||
        !self::isValidAmount($tasa)) {
      $this->redirigir($id, 'invalid');
    }

    $current = $this->obtener_obra($id);
    if ($current === null) {
      $this->redirigir($id, 'not_found');
    }

    $duplicate = pg_query_params(
      $this->con,
      "SELECT 1 FROM obra WHERE nombre = $1 AND id <> $2",
      array($nombre, $id)
    );

    if (!$duplicate) {
      error_log("No se pudo validar el nombre de la obra: " . pg_last_error($this->con));
      $this->redirigir($id, 'save');
    }

    if (pg_num_rows($duplicate) > 0) {
      $this->redirigir($id, 'duplicate');
    }

    $photoPath = $current['foto'] ?? '';
    $uploadedPath = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
      $photo = $_FILES['foto'];
      if ($photo['error'] !== UPLOAD_ERR_OK) {
        $message = in_array($photo['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE), true)
          ? 'photo_size'
          : 'photo_upload';
        $this->redirigir($id, $message);
      }

      if ($photo['size'] > 5 * 1024 * 1024) {
        $this->redirigir($id, 'photo_size');
      }

      $fileInfo = new finfo(FILEINFO_MIME_TYPE);
      $mimeType = $fileInfo->file($photo['tmp_name']);
      $allowedTypes = array(
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
      );

      if (!isset($allowedTypes[$mimeType]) || getimagesize($photo['tmp_name']) === false) {
        $this->redirigir($id, 'photo_type');
      }

      $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'obras';
      if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        error_log("No se pudo crear el directorio de fotos de obras: " . $uploadDirectory);
        $this->redirigir($id, 'photo_upload');
      }

      $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
      $uploadedPath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
      if (!move_uploaded_file($photo['tmp_name'], $uploadedPath)) {
        $this->redirigir($id, 'photo_upload');
      }

      $photoPath = '../uploads/obras/' . $fileName;
    }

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

    if (!$result) {
      if ($uploadedPath !== '') {
        unlink($uploadedPath);
      }
      error_log("No se pudo actualizar la obra: " . pg_last_error($this->con));
      $this->redirigir($id, 'save');
    }

    pg_close($this->con);
    header("Location: obra_admin.php?msg2=update");
    exit();
  }

  private function redirigir($id, $message)
  {
    pg_close($this->con);
    header("Location: editobra_admin.php?editId=" . rawurlencode($id) . "&msg=" . rawurlencode($message));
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
