
<?php

require_once "conexion.php";

class televisor
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function televisor()
  {
    $this->obj->connect();
      $query = "SELECT televisor.id, televisor.motivo, televisor.serial1, televisor.marca, televisor.oficina,televisor.estado, televisor.costo, marcatelevisor.marca, oficinas.nombre, estados.estado FROM televisor INNER JOIN oficinas
      ON televisor.oficina = oficinas.id INNER JOIN marcatelevisor ON televisor.marca = marcatelevisor.id INNER JOIN  estados ON televisor.estado = estados.codigo_estado ORDER BY marcatelevisor.marca ASC";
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
