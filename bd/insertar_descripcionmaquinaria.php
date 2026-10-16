<?php

require_once "conexion.php";

class insertar_descripcionmaquinaria
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_descripcionmaquinaria()
  {
    $descripcion_maquinaria = $_POST['descripcion_maquinaria'] ?? '';

    if (!empty($descripcion_maquinaria)) {

      $descripcion_limpia = pg_escape_string($this->con, $descripcion_maquinaria);

      $sql_check = "SELECT * FROM descripcion_maquinaria WHERE descripcion_maquinaria = '$descripcion_limpia'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = 'INSERT INTO descripcion_maquinaria (descripcion_maquinaria) VALUES ($1)';
        $result = pg_query_params($this->con, $query, array($descripcion_limpia));

        if ($result) {
          pg_close($this->con);
          header("Location: descripcionmaquinaria_admin.php?msg1=insert");
          exit();
        } else {
          echo "Registro falló. Intenta otra vez!";
        }

      } else {
        header("Location: adddescripcionmaquinaria_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>
