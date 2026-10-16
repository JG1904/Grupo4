<?php

require_once "conexion.php";

class filtro_routeroficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_routeroficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT router.id, router.motivo, router.serial1,router.marca, router.oficina,router.estado, router.costo, marcarouter.marca, oficinas.nombre,estados.estado FROM router INNER JOIN  estados ON router.estado = estados.codigo_estado INNER JOIN  oficinas
      ON router.oficina = oficinas.id INNER JOIN marcarouter
      ON router.marca = marcarouter.id WHERE router.oficina = '$filtrocargo' ORDER BY router.oficina");
         $result = $this->obj->select($sqlTrabajadores);
         if ($result->num_rows > 0) {
           $data = array();
           while ($row = $this->obj->siguiente($result)) {
                  $data[] = $row;
           }
           $this->obj->cerrar();
          return $data;
           }else
           {  echo "No hay registros encontrados";
           }
  }
}
?>