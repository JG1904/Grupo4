<?php

require_once "conexion.php";

class insertar_cliente
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_cliente()
  {
    $nombre_cliente = $_POST['nombre_cliente'] ?? '';

    if (!empty($nombre_cliente)) {

      $nombre_limpio = pg_escape_string($this->con, $nombre_cliente);

      $sql_check = "SELECT * FROM cliente_ingresos WHERE cliente_ingresos = '$nombre_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = 'INSERT INTO cliente_ingresos (cliente_ingresos) VALUES ($1)';
        $result = pg_query_params($this->con, $query, array($nombre_limpio));

        if ($result) {
          pg_close($this->con);
          header("Location: cliente_admin.php?msg1=insert");
          exit();
        } else {
          echo "Registro falló. Intenta otra vez!";
        }

      } else {
        header("Location: addcliente_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>
