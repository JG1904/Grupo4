<?php

require_once "conexion.php";

class insertar_tipogasto
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_tipogasto()
  {
    $tipo_gasto = $_POST['tipo_gasto'] ?? '';

    if (!empty($tipo_gasto)) {

      $tipo_gasto_limpio = pg_escape_string($this->con, $tipo_gasto);

      $sql_check = "SELECT * FROM tipo_gasto WHERE tipo_gasto = '$tipo_gasto_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = 'INSERT INTO tipo_gasto (tipo_gasto) VALUES ($1)';
        $result = pg_query_params($this->con, $query, array($tipo_gasto));

        if ($result) {
          pg_close($this->con);
          header("Location: tipogasto_admin.php?msg1=insert");
          exit();
        } else {
          echo "Registro falló. Intenta otra vez!";
        }

      } else {
        header("Location: addtipogasto_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>
