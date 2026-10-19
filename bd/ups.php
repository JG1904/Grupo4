<?php

require_once "conexion.php";

class ups
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function ups()
  {
    $this->obj->connect();
      $query = "SELECT ups.id, ups.motivo, ups.serial1, ups.marca, ups.oficina,ups.estado, ups.costo, marcaups.marca, oficinas.nombre, estados.estado FROM ups INNER JOIN oficinas
      ON ups.oficina = oficinas.id INNER JOIN marcaups ON ups.marca = marcaups.id INNER JOIN  estados ON ups.estado = estados.codigo_estado ORDER BY marcaups.marca ASC";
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