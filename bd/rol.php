<<<<<<< HEAD
=======

>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
<?php

require_once "conexion.php";

class rol
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function rol()
  {
<<<<<<< HEAD
    $query = "SELECT * FROM roles";
    $result = pg_query($this->con, $query);
    if ($result && pg_num_rows($result) > 0) {
      $data = array();
      while ($row = pg_fetch_assoc($result)) {
             $data[] = $row;
      }

=======
    $this->obj->connect();
      $query = "SELECT * FROM roles";
      $result = $this->obj->select($query);
    if ($result->num_rows > 0) {
      $data = array();
      while ($row = $this->obj->siguiente($result)) {
             $data[] = $row;
      }
      $this->obj->cerrar();
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
     return $data;
      }else
      {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
         echo $alerta1;
      }
  }
}
?>