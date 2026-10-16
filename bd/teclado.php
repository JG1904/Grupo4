<?php

require_once "conexion.php";

class teclado
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function teclado()
  {
    $this->obj->connect();
      $query = "SELECT teclado.id, teclado.motivo, teclado.serial1, teclado.marca, teclado.oficina,teclado.estado, teclado.costo, marcateclado.marca, oficinas.nombre, estados.estado  FROM teclado INNER JOIN oficinas
      ON teclado.oficina = oficinas.id INNER JOIN marcateclado ON teclado.marca = marcateclado.id INNER JOIN estados ON teclado.estado = estados.codigo_estado ORDER BY marcateclado.marca ASC";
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