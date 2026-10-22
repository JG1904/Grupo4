<?php

require_once "conexion.php";

class actualizar_maquinaria
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function obtener_maquinaria($id)
  {
    $result = pg_query_params(
      $this->con,
      "SELECT id, id_descripcion, id_modelo, id_marca, serial_motor, serial_chasis, placa, id_propiedad, operativa,
              CASE WHEN foto IS NULL THEN '' ELSE convert_from(foto, 'UTF8') END AS foto
       FROM maquinaria
       WHERE id = $1",
      array($id)
    );

    if (!$result) {
      error_log("No se pudo consultar la maquinaria para editar: " . pg_last_error($this->con));
      return null;
    }

    return pg_fetch_assoc($result) ?: null;
  }

  public function actualizar_maquinaria($postData)
  {
    $id = trim($postData['id'] ?? '');
    $descripcion = trim($postData['descripcion'] ?? '');
    $modelo = trim($postData['modelo'] ?? '');
    $marca = trim($postData['marca'] ?? '');
    $serialmotor = trim($postData['serial_motor'] ?? '');
    $serialchasis = trim($postData['serial_chasis'] ?? '');
    $placa = trim($postData['placa'] ?? '');
    $propietario = trim($postData['propietario'] ?? '');
    $operativa = trim($postData['operativa'] ?? '');
    $foto = trim($postData['foto'] ?? '');

    if ($id === '' || $descripcion === '' || $modelo === '' || $marca === '' ||
        $serialmotor === '' || $serialchasis === '' || $propietario === '' || $operativa === '') {
      $this->redirigir($id, 'required');
    }

    $current = $this->obtener_maquinaria($id);
    if ($current === null) {
      $this->redirigir($id, 'save');
    }

    $duplicate = pg_query_params(
      $this->con,
      "SELECT 1 FROM maquinaria
       WHERE id_descripcion = $1 AND serial_motor = $2 AND id <> $3",
      array($descripcion, $serialMotor, $id)
    );

    if (!$duplicate) {
      error_log("No se pudo validar el serial de la maquinaria: " . pg_last_error($this->con));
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

      $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'maquinaria';
      if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        error_log("No se pudo crear el directorio de fotos de maquinaria: " . $uploadDirectory);
        $this->redirigir($id, 'photo_upload');
      }

      $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
      $uploadedPath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
      if (!move_uploaded_file($photo['tmp_name'], $uploadedPath)) {
        $this->redirigir($id, 'photo_upload');
      }

      $photoPath = '../uploads/maquinaria/' . $fileName;
    }

    $result = pg_query_params(
      $this->con,
      'UPDATE maquinaria
       SET id_descripcion = $1, id_modelo = $2, id_marca = $3, serial_motor = $4,
           serial_chasis = $5, placa = $6, id_propiedad = $7, operativa = $8, foto = $9
       WHERE id = $10',
      array($descripcion, $modelo, $marca, $serialmotor, $serialchasis, $placa, $propietario, $operativa, $photoPath, $id)
    );

    if (!$result) {
      if ($uploadedPath !== '') {
        unlink($uploadedPath);
      }
      error_log("No se pudo actualizar la maquinaria: " . pg_last_error($this->con));
      $this->redirigir($id, 'save');
    }

    pg_close($this->con);
    header("Location: maquinaria_admin.php?msg2=update");
    exit();
  }

  private function redirigir($id, $message)
  {
    pg_close($this->con);
    header("Location: editmaquinaria_admin.php?editId=" . rawurlencode($id) . "&msg=" . rawurlencode($message));
    exit();
  }
}

?>
