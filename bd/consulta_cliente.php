<?php

require_once "conexion.php";

class consulta_cliente{

  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function consulta_cliente($id)
  {

    $id_limpio = pg_escape_string($this->con, $id);

    $query = "SELECT * FROM cliente_ingresos WHERE id = '$id_limpio'";
    $result = pg_query($this->con, $query);

    if ($result && pg_num_rows($result) > 0) {

      $row = pg_fetch_assoc($result);
      return $row;

    } else {

      $alerta1 = "<script>swal('No hay registros encontrados');</script>";
      echo $alerta1;

      }
  }
}
?>