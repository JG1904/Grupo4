<?php

require_once "conexion.php";

class insertar_addendum
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_addendum()
  {
    $nombre = self::postString('nombre');
    $clienteId = self::postString('cliente');
    $fechaContrato = self::postString('fecha_contrato');
    $montoGlobal = str_replace(',', '.', self::postString('monto_global'));
    $tasa = str_replace(',', '.', self::postString('tasa'));

    if ($nombre === '' || $clienteId === '' || $fechaContrato === '' || $montoGlobal === '' || $tasa === '') {
      header("Location: addaddendum_admin.php?msg=required");
      exit();
    }

    if (preg_match('/^.{1,150}$/us', $nombre) !== 1 ||
        filter_var($clienteId, FILTER_VALIDATE_INT) === false ||
        filter_var($clienteId, FILTER_VALIDATE_INT) < 1 ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaContrato) ||
        !self::isValidDate($fechaContrato) ||
        !self::isValidAmount($montoGlobal) ||
        !self::isValidAmount($tasa)) {
      header("Location: addaddendum_admin.php?msg=invalid");
      exit();
    }

    $duplicado = pg_query_params(
      $this->con,
      "SELECT 1 FROM obra WHERE nombre = $1",
      array($nombre)
    );

    if (!$duplicado) {
      error_log("No se pudo validar el nombre del addendum: " . pg_last_error($this->con));
      header("Location: addaddendum_admin.php?msg=save");
      exit();
    }

    if (pg_num_rows($duplicado) > 0) {
      header("Location: addaddendum_admin.php?msg=duplicate");
      exit();
    }

    $photoPath = null;
    $uploadedPath = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
      $photo = $_FILES['foto'];
      if ($photo['error'] !== UPLOAD_ERR_OK) {
        $uploadMessage = in_array($photo['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE), true)
          ? 'photo_size'
          : 'photo_upload';
        header("Location: addaddendum_admin.php?msg=" . $uploadMessage);
        exit();
      }

      if ($photo['size'] > 5 * 1024 * 1024) {
        header("Location: addaddendum_admin.php?msg=photo_size");
        exit();
      }

      $fileInfo = new finfo(FILEINFO_MIME_TYPE);
      $mimeType = $fileInfo->file($photo['tmp_name']);
      $allowedTypes = array(
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
      );

      if (!isset($allowedTypes[$mimeType]) || getimagesize($photo['tmp_name']) === false) {
        header("Location: addaddendum_admin.php?msg=photo_type");
        exit();
      }

      $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'obras';
      if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        error_log("No se pudo crear el directorio de fotos de obras: " . $uploadDirectory);
        header("Location: addaddendum_admin.php?msg=photo_upload");
        exit();
      }

      $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
      $uploadedPath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
      if (!move_uploaded_file($photo['tmp_name'], $uploadedPath)) {
        header("Location: addaddendum_admin.php?msg=photo_upload");
        exit();
      }

      $photoPath = '../uploads/obras/' . $fileName;
    }

    $result = pg_query_params(
      $this->con,
      "INSERT INTO obra_proyeccion_version
        (cliente_id, fecha_contrato, nombre, es_publico, monto_global, tasa, reconversion,
         res_social_como_gasto, aplica_timbre_fiscal, foto)
       VALUES ($1, $2, $3, $4, $5, $6, $5::numeric * $6::numeric, $7, $8,
         convert_to($9::text, 'UTF8'))",
      array(
        $clienteId,
        $fechaContrato,
        $nombre,
        isset($_POST['es_publico']) ? 'true' : 'false',
        $montoGlobal,
        $tasa,
        isset($_POST['res_social_como_gasto']) ? 'true' : 'false',
        isset($_POST['aplica_timbre_fiscal']) ? 'true' : 'false',
        $photoPath
      )
    );

    if (!$result) {
      if ($uploadedPath !== '') {
        unlink($uploadedPath);
      }
      error_log("No se pudo guardar la obra: " . pg_last_error($this->con));
      header("Location: addaddendum_admin.php?msg=save");
      exit();
    }

    pg_close($this->con);
    header("Location: obra_admin.php?msg1=insert");
    exit();
  }

  private static function isValidDate($date)
  {
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsedDate && $parsedDate->format('Y-m-d') === $date;
  }

  private static function postString($key)
  {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
  }

  private static function isValidAmount($amount)
  {
    return preg_match('/^\d{1,13}(?:\.\d{1,2})?$/', $amount) === 1;
  }
}

?>
