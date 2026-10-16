
<?php

require_once "conexion.php";

class prestamos_info
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function prestamos_info()
  {
    $this->obj->connect();
      $query = "SELECT cedula, nombre, totalafiliado, fecha FROM prestamos_ahorros";
          $result = $this->obj->select($query);
          if ($result->num_rows > 0) {
            $data = array();
            while ($row = $this->obj->siguiente($result)) {
                   $data[] = $row;
            }
            
           return $data;
            }else
            {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
               echo $alerta1;
            }
  }
}
?>