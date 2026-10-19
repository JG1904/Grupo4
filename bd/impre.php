

<?php

require_once "conexion.php";

class impre
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function impre()
  {
    $this->obj->connect();
      $query = "SELECT impre.id, impre.motivo, impre.serial1, impre.marca, impre.oficina,impre.estado, impre.costo, marcaimpre.marca, oficinas.nombre, estados.estado FROM impre INNER JOIN oficinas
      ON impre.oficina = oficinas.id INNER JOIN marcaimpre ON impre.marca = marcaimpre.id INNER JOIN  estados ON impre.estado = estados.codigo_estado ORDER BY marcaimpre.marca ASC";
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