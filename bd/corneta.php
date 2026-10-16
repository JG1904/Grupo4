
<?php

require_once "conexion.php";

class corneta
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function corneta()
  {
    $this->obj->connect();
      $query = "SELECT corneta.id, corneta.motivo, corneta.serial1, corneta.marca, corneta.oficina,corneta.estado, corneta.costo, marcacorneta.marca, oficinas.nombre, estados.estado FROM corneta INNER JOIN oficinas
      ON corneta.oficina = oficinas.id INNER JOIN marcacorneta ON corneta.marca = marcacorneta.id INNER JOIN  estados ON corneta.estado = estados.codigo_estado ORDER BY marcacorneta.marca ASC";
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