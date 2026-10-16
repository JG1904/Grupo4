


<?php

require_once "conexion.php";

class videobeam
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function videobeam()
  {
    $this->obj->connect();
      $query = "SELECT videobeam.id, videobeam.motivo, videobeam.serial1, videobeam.marca, videobeam.oficina,videobeam.estado, videobeam.costo, marcavideobeam.marca, oficinas.nombre, estados.estado FROM videobeam INNER JOIN oficinas
      ON videobeam.oficina = oficinas.id INNER JOIN marcavideobeam ON videobeam.marca = marcavideobeam.id INNER JOIN  estados ON videobeam.estado = estados.codigo_estado ORDER BY marcavideobeam.marca ASC";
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
