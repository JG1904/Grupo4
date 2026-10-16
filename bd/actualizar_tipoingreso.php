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

  public function actualizar_tipoingreso($postData)
  {
    $id = $_POST['id'] ?? '';
    $tipoingreso = $_POST['tipoingreso'] ?? '';

    if (!empty($id) && !empty($postData)) {

      $tipoingreso_limpio = pg_escape_string($this->con, $tipoingreso);
      $id_limpio = pg_escape_string($this->con, $id);

      $sql_check = "SELECT * FROM tipo_ingreso WHERE tipo_ingreso = '$tipoingreso_limpio' AND id != '$id_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE tipo_ingreso SET tipo_ingreso = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($tipoingreso_limpio, $id));

        if ($result) {

          $alerta1 = "<script> window.location = 'tipoingreso_admin.php?msg2=update';</script>";
          echo $alerta1;
          exit();

        } else {

          echo "Actualización falló. Intenta otra vez!";
        }
    
    } else {

        echo "<script> window.location = 'addtipoingreso_admin.php?msg3=danger';</script>";

      }
    } else {

      echo "<script> window.location = 'tipoingreso_admin.php?msg3=danger';</script>";
    
    }
    
  }

}
?>