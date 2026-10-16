<?php

require_once "conexion.php";

class insertar_propiedadmaquinaria
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_propiedadmaquinaria()
  {
    $propiedad_maquinaria = $_POST['propiedad_maquinaria'] ?? '';

    if (!empty($propiedad_maquinaria)) {

      $propiedad_limpia = pg_escape_string($this->con, $propiedad_maquinaria);

      $sql_check = "SELECT * FROM propiedad_maquinaria WHERE propiedad_maquinaria = '$propiedad_limpia'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = 'INSERT INTO propiedad_maquinaria (propiedad_maquinaria) VALUES ($1)';
        $result = pg_query_params($this->con, $query, array($propiedad_maquinaria));

        if ($result) {
          pg_close($this->con);
          header("Location: propiedadmaquinaria_admin.php?msg1=insert");
          exit();
        } else {
          echo "Registro falló. Intenta otra vez!";
        }

      } else {
        header("Location: addpropiedadmaquinaria_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>
