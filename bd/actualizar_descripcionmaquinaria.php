<?php

require_once "conexion.php";

class actualizar_descripcionmaquinaria
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_descripcionmaquinaria($postData)
  {
<<<<<<< HEAD
    $id = $postData['id'] ?? '';
    $descripcion_maquinaria = trim($postData['descripcion_maquinaria'] ?? '');

    if (!empty($id) && !empty($descripcion_maquinaria)) {

      $sql_check = "SELECT id FROM descripcion_maquinaria WHERE descripcion_maquinaria = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($descripcion_maquinaria, $id));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {
=======
    $id = $_POST['id'] ?? '';
    $descripcion_maquinaria = $_POST['descripcion_maquinaria'] ?? '';

    if (!empty($id) && !empty($postData)) {

      $descripcion_limpia = pg_escape_string($this->con, $descripcion_maquinaria);
      $id_limpio = pg_escape_string($this->con, $id);

      $sql_check = "SELECT * FROM descripcion_maquinaria WHERE descripcion_maquinaria = '$descripcion_limpia' AND id != '$id_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
      
        $query = "UPDATE descripcion_maquinaria SET descripcion_maquinaria = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($descripcion_maquinaria, $id));

        if ($result) {
<<<<<<< HEAD
          echo "<script> window.location = 'descripcionmaquinaria_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez!";
        }
    
      } else {
        echo "<script> window.location = 'editdescripcionmaquinaria_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'descripcionmaquinaria_admin.php?msg2=danger';</script>";
    }
  }
=======

          $alerta1 = "<script> window.location = 'descripcionmaquinaria_admin.php?msg2=update';</script>";
          echo $alerta1;
          exit();

        } else {

          echo "Actualización falló. Intenta otra vez!";
        }
    
    } else {

        echo "<script> window.location = 'adddescripcionmaquinaria_admin.php?msg3=danger';</script>";

      }
    } else {

      echo "<script> window.location = 'descripcionmaquinaria_admin.php?msg3=danger';</script>";
    
    }
    
  }

>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
}
?>