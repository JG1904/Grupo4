<?php

require_once "conexion.php";

class insertar_maquinaria
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_maquinaria()
  {
    $descripcion = trim($_POST['descripcion'] ?? '');
    $modelo = trim($_POST['modelo'] ?? '');
    $marca = trim($_POST['marca'] ?? '');
    $serial_motor = trim($_POST['serial_motor'] ?? '');
    $serial_chasis = trim($_POST['serial_chasis'] ?? '');
    $placa = trim($_POST['placa'] ?? '');
    $propietario = trim($_POST['propietario'] ?? '');
    $operativa = trim($_POST['operativa'] ?? '');
    if ($descripcion === '' || $modelo === '' || $marca === '' || $serial_motor === '' ||
        $serial_chasis === '' || $propietario === '' || $operativa === '') {
      header("Location: addmaquinaria_admin.php?msg=required");
      exit();
    }

    $duplicado = pg_query_params(
      $this->con,
      "SELECT 1 FROM maquinaria WHERE id_descripcion = $1 AND serial_motor = $2",
      array($descripcion, $serial_motor)
    );

    if (!$duplicado) {
      error_log("No se pudo validar el serial de la maquinaria: " . pg_last_error($this->con));
      header("Location: addmaquinaria_admin.php?msg=save");
      exit();
    }

    if (pg_num_rows($duplicado) > 0) {
      header("Location: addmaquinaria_admin.php?msg=duplicate");
      exit();
    }

    $photoPath = '';
    $uploadedPath = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
      $photo = $_FILES['foto'];
      if ($photo['error'] !== UPLOAD_ERR_OK) {
        $uploadMessage = in_array($photo['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE), true)
          ? 'photo_size'
          : 'photo_upload';
        header("Location: addmaquinaria_admin.php?msg=" . $uploadMessage);
        exit();
      }

      if ($photo['size'] > 5 * 1024 * 1024) {
        header("Location: addmaquinaria_admin.php?msg=photo_size");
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
        header("Location: addmaquinaria_admin.php?msg=photo_type");
        exit();
      }

      $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'maquinaria';
      if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        error_log("No se pudo crear el directorio de fotos de maquinaria: " . $uploadDirectory);
        header("Location: addmaquinaria_admin.php?msg=photo_upload");
        exit();
      }

      $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
      $uploadedPath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
      if (!move_uploaded_file($photo['tmp_name'], $uploadedPath)) {
        header("Location: addmaquinaria_admin.php?msg=photo_upload");
        exit();
      }

      $photoPath = '../uploads/maquinaria/' . $fileName;
    }

    $result = pg_query_params(
      $this->con,
      'INSERT INTO maquinaria (id_descripcion, id_modelo, id_marca, serial_motor, serial_chasis, placa, id_propiedad, operativa, foto)
       VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9)',
      array($descripcion, $modelo, $marca, $serial_motor, $serial_chasis, $placa, $propietario, $operativa, $photoPath)
    );

    if (!$result) {
      if ($uploadedPath !== '') {
        unlink($uploadedPath);
      }
      error_log("No se pudo guardar la maquinaria: " . pg_last_error($this->con));
      header("Location: addmaquinaria_admin.php?msg=save");
      exit();
    }

    pg_close($this->con);
    header("Location: maquinaria_admin.php?msg1=insert");
    exit();
  }
}

?>
