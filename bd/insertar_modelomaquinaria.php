<?php

require_once "conexion.php";

class insertar_modelomaquinaria
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_modelomaquinaria()
  {
    $modelo_maquinaria = $_POST['modelo_maquinaria'] ?? '';

    if (!empty($modelo_maquinaria)) {

      $modelo_limpio = pg_escape_string($this->con, $modelo_maquinaria);

      $sql_check = "SELECT * FROM modelo_maquinaria WHERE modelo_maquinaria = '$modelo_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = 'INSERT INTO modelo_maquinaria (modelo_maquinaria) VALUES ($1)';
        $result = pg_query_params($this->con, $query, array($modelo_maquinaria));

        if ($result) {
          pg_close($this->con);
          header("Location: modelomaquinaria_admin.php?msg1=insert");
          exit();
        } else {
          echo "Registro falló. Intenta otra vez!";
        }

      } else {
        header("Location: addmodelomaquinaria_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>
