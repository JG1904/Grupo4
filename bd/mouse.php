
<?php

require_once "conexion.php";

class mouse
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function mouse()
  {
    $this->obj->connect();
      $query = "SELECT mouse.id, mouse.motivo, mouse.serial1, mouse.marca, mouse.motivo,mouse.oficina,mouse.estado, mouse.costo, marcamouse.marca, oficinas.nombre, estados.estado FROM mouse  INNER JOIN oficinas
      ON mouse.oficina = oficinas.id INNER JOIN marcamouse ON mouse.marca = marcamouse.id INNER JOIN  estados ON mouse.estado = estados.codigo_estado ORDER BY marcamouse.marca ASC";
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