<?php

require_once "conexion.php";

class patchpanel
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function patchpanel()
  {
    $this->obj->connect();
      $query = "SELECT patchpanel.id, patchpanel.motivo, patchpanel.serial1, patchpanel.marca, patchpanel.oficina, patchpanel.estado, patchpanel.costo, marcapatchpanel.marca, oficinas.nombre, estados.estado FROM patchpanel INNER JOIN oficinas
      ON patchpanel.oficina = oficinas.id INNER JOIN marcapatchpanel ON patchpanel.marca = marcapatchpanel.id INNER JOIN  estados ON patchpanel.estado = estados.codigo_estado ORDER BY marcapatchpanel.marca ASC";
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