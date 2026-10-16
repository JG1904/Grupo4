
<?php

require_once "conexion.php";

class central
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function central()
  {
    $this->obj->connect();
      $query = "SELECT central.id, central.motivo, central.serial1, central.marca, central.oficina,central.estado, central.costo, marcacentral.marca, oficinas.nombre, estados.estado FROM central INNER JOIN oficinas
      ON central.oficina = oficinas.id INNER JOIN marcacentral ON central.marca = marcacentral.id INNER JOIN  estados ON central.estado = estados.codigo_estado ORDER BY marcacentral.marca ASC";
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
