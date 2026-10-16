<?php

require_once "conexion.php";

class insertar_tipounidad
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_tipounidad()
  {
    $tipo_unidad = $_POST['tipo_unidad'] ?? '';

    if (!empty($tipo_unidad)) {

      $tipo_unidad_limpio = pg_escape_string($this->con, $tipo_unidad);

      $sql_check = "SELECT * FROM tipo_unidad WHERE tipo_unidad = '$tipo_unidad_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = 'INSERT INTO tipo_unidad (tipo_unidad) VALUES ($1)';
        $result = pg_query_params($this->con, $query, array($tipo_unidad));

        if ($result) {
          pg_close($this->con);
          header("Location: tipounidad_admin.php?msg1=insert");
          exit();
        } else {
          echo "Registro falló. Intenta otra vez!";
        }

      } else {
        header("Location: addtipounidad_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>
