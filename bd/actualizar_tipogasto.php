<?php

require_once "conexion.php";

class actualizar_tipogasto
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_tipogasto($postData)
  {
    $id = $_POST['id'] ?? '';
    $tipogasto = $_POST['tipogasto'] ?? '';

    if (!empty($id) && !empty($postData)) {

      $tipogasto_limpia = pg_escape_string($this->con, $tipogasto);
      $id_limpio = pg_escape_string($this->con, $id);

      $sql_check = "SELECT * FROM tipo_gasto WHERE tipo_gasto = '$tipogasto_limpia' AND id != '$id_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE tipo_gasto SET tipo_gasto = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($tipogasto_limpia, $id));

        if ($result) {

          $alerta1 = "<script> window.location = 'tipogasto_admin.php?msg2=update';</script>";
          echo $alerta1;
          exit();

        } else {

          echo "Actualización falló. Intenta otra vez!";
        }
    
    } else {

        echo "<script> window.location = 'addtipogasto_admin.php?msg3=danger';</script>";

      }
    } else {

      echo "<script> window.location = 'tipogasto_admin.php?msg3=danger';</script>";
    
    }
    
  }

}
?>