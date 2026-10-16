<?php

require_once "conexion.php";

class actualizar_tipodeduccion
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_tipodeduccion($postData)
  {
    $id = $_POST['id'] ?? '';
    $tipodeduccion = $_POST['tipodeduccion'] ?? '';

    if (!empty($id) && !empty($postData)) {

      $tipodeduccion_limpia = pg_escape_string($this->con, $tipodeduccion);
      $id_limpio = pg_escape_string($this->con, $id);

      $sql_check = "SELECT * FROM tipo_deduccion WHERE tipo_deduccion = '$tipodeduccion_limpia' AND id != '$id_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE tipo_deduccion SET tipo_deduccion = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($tipodeduccion_limpia, $id));

        if ($result) {

          $alerta1 = "<script> window.location = 'tipodeduccion_admin.php?msg2=update';</script>";
          echo $alerta1;
          exit();

        } else {

          echo "Actualización falló. Intenta otra vez!";
        }
    
    } else {

        echo "<script> window.location = 'addtipodeduccion_admin.php?msg3=danger';</script>";

      }
    } else {

      echo "<script> window.location = 'tipounidad_admin.php?msg3=danger';</script>";
    
    }
    
  }

}
?>