<?php

require_once "conexion.php";

class insertar_tipodeduccion
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_tipodeduccion()
  {
    $tipo_deduccion = $_POST['tipo_deduccion'] ?? '';

    if (!empty($tipo_deduccion)) {

      $tipo_deduccion_limpio = pg_escape_string($this->con, $tipo_deduccion);

      $sql_check = "SELECT * FROM tipo_deduccion WHERE tipo_deduccion = '$tipo_deduccion_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = 'INSERT INTO tipo_deduccion (tipo_deduccion) VALUES ($1)';
        $result = pg_query_params($this->con, $query, array($tipo_deduccion));

        if ($result) {
          pg_close($this->con);
          header("Location: tipodeduccion_admin.php?msg1=insert");
          exit();
        } else {
          echo "Registro falló. Intenta otra vez!";
        }

      } else {
        header("Location: addtipodeduccion_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>
