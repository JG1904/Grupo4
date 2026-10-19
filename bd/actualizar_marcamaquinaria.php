<?php

require_once "conexion.php";

class actualizar_marcamaquinaria
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_marcamaquinaria($postData)
  {
<<<<<<< HEAD
    $id = $postData['id'] ?? '';
    $marca_maquinaria = trim($postData['marca_maquinaria'] ?? '');

    if (!empty($id) && !empty($marca_maquinaria)) {

      $sql_check = "SELECT id FROM marca_maquinaria WHERE marca_maquinaria = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($marca_maquinaria, $id));
=======
    $id = $_POST['id'] ?? '';
    $marca_maquinaria = $_POST['marca_maquinaria'] ?? '';

    if (!empty($id) && !empty($postData)) {

      $marca_limpia = pg_escape_string($this->con, $marca_maquinaria);
      $id_limpio = pg_escape_string($this->con, $id);

      $sql_check = "SELECT * FROM marca_maquinaria WHERE marca_maquinaria = '$marca_limpia' AND id != '$id_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE marca_maquinaria SET marca_maquinaria = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($marca_maquinaria, $id));

        if ($result) {
<<<<<<< HEAD
          echo "<script> window.location = 'marcamaquinaria_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez!";
        }
    
      } else {
        echo "<script> window.location = 'editmarcamaquinaria_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'marcamaquinaria_admin.php?msg2=danger';</script>";
    }
  }
=======

          $alerta1 = "<script> window.location = 'marcamaquinaria_admin.php?msg2=update';</script>";
          echo $alerta1;
          exit();

        } else {

          echo "Actualización falló. Intenta otra vez!";
        }
    
    } else {

        echo "<script> window.location = 'addmarcamaquinaria_admin.php?msg3=danger';</script>";

      }
    } else {

      echo "<script> window.location = 'marcamaquinaria_admin.php?msg3=danger';</script>";
    
    }
    
  }

>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
}
?>