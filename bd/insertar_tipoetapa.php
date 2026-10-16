<?php

require_once "conexion.php";

class insertar_tipoetapa
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_tipoetapa()
  {
    $tipo_etapa = $_POST['tipo_etapa'] ?? '';

    if (!empty($tipo_etapa)) {

      $tipo_etapa_limpio = pg_escape_string($this->con, $tipo_etapa);

      $sql_check = "SELECT * FROM tipo_etapa WHERE tipo_etapa = '$tipo_etapa_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = 'INSERT INTO tipo_etapa (tipo_etapa) VALUES ($1)';
        $result = pg_query_params($this->con, $query, array($tipo_etapa));

        if ($result) {
          pg_close($this->con);
          header("Location: tipoetapa_admin.php?msg1=insert");
          exit();
        } else {
          echo "Registro falló. Intenta otra vez!";
        }

      } else {
        header("Location: addtipoetapa_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>
