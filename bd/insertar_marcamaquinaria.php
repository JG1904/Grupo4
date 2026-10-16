<?php

require_once "conexion.php";

class insertar_marcamaquinaria
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_marcamaquinaria()
  {
    $marca_maquinaria = $_POST['marca_maquinaria'] ?? '';

    if (!empty($marca_maquinaria)) {

      $marca_limpia = pg_escape_string($this->con, $marca_maquinaria);

      $sql_check = "SELECT * FROM marca_maquinaria WHERE marca_maquinaria = '$marca_limpia'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = 'INSERT INTO marca_maquinaria (marca_maquinaria) VALUES ($1)';
        $result = pg_query_params($this->con, $query, array($marca_maquinaria));

        if ($result) {
          pg_close($this->con);
          header("Location: marcamaquinaria_admin.php?msg1=insert");
          exit();
        } else {
          echo "Registro falló. Intenta otra vez!";
        }

      } else {
        header("Location: addmarcamaquinaria_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>
