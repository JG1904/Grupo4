<?php

require_once "conexion.php";

class insertar_tipodeduccion
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_tipodeduccion()
  {
    $tipo_deduccion = $_POST['tipo_deduccion'] ?? '';
    $activo = isset($_POST['activo']) ? 1 : 0;
    $obra_publica = isset($_POST['obra_publica']) ? 1 : 0;
    
    if (!empty($tipo_deduccion)) {

      $sql_check = "SELECT id FROM tipo_deduccion WHERE tipo_deduccion = $1";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($tipo_deduccion));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {

        $query = 'INSERT INTO tipo_deduccion (tipo_deduccion, activo, aplica_publico) VALUES ($1, $2, $3)';
        
        $result = pg_query_params($this->con, $query, array($tipo_deduccion, $obra_publica, $activo));

        if ($result) {
          pg_close($this->con);
          header("Location: tipodeduccion_admin.php?msg1=insert");
          exit();
        } else {
          echo "Registro falló. Intenta otra vez: " . pg_last_error($this->con);
        }

      } else {
        header("Location: addtipodeduccion_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>