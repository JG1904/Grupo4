
<?php

require_once "conexion.php";

class switch1
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function switch1()
  {
    $this->obj->connect();
      $query = "SELECT switch.id, switch.motivo, switch.serial1, switch.marca, switch.oficina,switch.estado, switch.costo, marcaswitch.marca, oficinas.nombre, estados.estado  FROM switch INNER JOIN oficinas
      ON switch.oficina = oficinas.id INNER JOIN marcaswitch ON switch.marca = marcaswitch.id INNER JOIN estados ON switch.estado = estados.codigo_estado ORDER BY marcaswitch.marca ASC";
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