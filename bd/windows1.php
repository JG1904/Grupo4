
<?php

require_once "conexion.php";

class windows1
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function windows1()
  {
      $this->obj->connect();
      $query = "SELECT * FROM windows1 WHERE estado = 1 ORDER BY nombre_windows ASC";
      $result = $this->obj->select($query);
      if ($result->num_rows > 0) {
        $data = array();
        while ($row = $this->obj->siguiente($result)) {
               $data[] = $row;
        }
        $this->obj->cerrar();
       return $data;
        }else
        {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
           echo $alerta1;
        }
  }
}
?>