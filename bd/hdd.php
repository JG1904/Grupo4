


<?php

require_once "conexion.php";

class hdd
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function hdd()
  {
    $this->obj->connect();
      $query = "SELECT hdd.id, hdd.motivo, hdd.serial1, hdd.marca, hdd.oficina,hdd.estado, hdd.costo, marcahdd.marca, oficinas.nombre, estados.estado FROM hdd INNER JOIN oficinas
      ON hdd.oficina = oficinas.id INNER JOIN marcahdd ON hdd.marca = marcahdd.id INNER JOIN  estados ON hdd.estado = estados.codigo_estado ORDER BY marcahdd.marca ASC";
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