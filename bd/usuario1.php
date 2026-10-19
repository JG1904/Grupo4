<<<<<<< HEAD
=======
<!DOCTYPE html>
   <html lang="en">
   <head>
<script src="../js/sweetalert.js"></script>
</head>
</html>

>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
<?php

require_once "conexion.php";

class usuario1
{
  private $con;
<<<<<<< HEAD

  public function __construct()
  {
      $conexion = new cone();
      $this->con = $conexion->connect();
=======
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
  }

  public function usuario1($id)
  {
<<<<<<< HEAD
       if (empty($id) || !is_numeric($id)) {
           return [];
       }

       $id_limpio = pg_escape_string($this->con, $id);
       
       $query = "SELECT * FROM usuarios WHERE cedula = '$id_limpio'";
       $result = pg_query($this->con, $query);
       
       if ($result && pg_num_rows($result) > 0) {
            return pg_fetch_assoc($result);
       } else { 

            return [];
       }
  }
}
=======

      $this->obj->connect();
       $query = "SELECT * FROM usuario  WHERE cedula = '$id'";
       $result = $this->obj->select($query);
       if ($result->num_rows > 0) {
        $row = $this->obj->siguiente($result);
        $this->obj->cerrar();
       return $row;
        }else
        {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
           echo $alerta1;
        }
     }
  }

>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
?>