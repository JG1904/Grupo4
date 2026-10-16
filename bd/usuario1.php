<!DOCTYPE html>
   <html lang="en">
   <head>
<script src="../js/sweetalert.js"></script>
</head>
</html>

<?php

require_once "conexion.php";

class usuario1
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function usuario1($id)
  {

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

?>