<?php

require_once "conexion.php";

class actualizar_cliente
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_cliente($postData)
  {
    $id = $postData['id'] ?? '';
    $nombre_cliente = trim($postData['nombre_cliente'] ?? '');

    if (!empty($id) && !empty($nombre_cliente)) {

      $sql_check = "SELECT id FROM cliente_ingresos WHERE cliente_INGRESOS = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($nombre_cliente, $id));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = "UPDATE cliente_ingresos SET cliente_INGRESOS = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($nombre_cliente, $id));

        if ($result) {
          echo "<script> window.location = 'cliente_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez!";
        }

      } else {
        echo "<script> window.location = 'editcliente_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'cliente_admin.php?msg2=danger';</script>";
    }
  }
}
?>