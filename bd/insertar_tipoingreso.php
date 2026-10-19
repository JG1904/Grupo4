<?php

require_once "conexion.php";

class insertar_tipoingreso
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_tipoingreso()
  {
    $tipo_ingreso = $_POST['tipo_ingreso'] ?? '';

    if (!empty($tipo_ingreso)) {

      $tipo_ingreso_limpio = pg_escape_string($this->con, $tipo_ingreso);

      $sql_check = "SELECT * FROM tipo_ingresos WHERE tipo_ingresos = '$tipo_ingreso_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = 'INSERT INTO tipo_ingresos (tipo_ingresos) VALUES ($1)';
        $result = pg_query_params($this->con, $query, array($tipo_ingreso));

        if ($result) {
          pg_close($this->con);
          header("Location: tipoingreso_admin.php?msg1=insert");
          exit();
        } else {
          echo "Registro falló. Intenta otra vez!";
        }

      } else {
        header("Location: addtipoingreso_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>
