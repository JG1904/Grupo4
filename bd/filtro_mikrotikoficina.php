<?php

require_once "conexion.php";

class filtro_mikrotikoficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_mikrotikoficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT mikrotik.id, mikrotik.motivo, mikrotik.serial1,mikrotik.marca, mikrotik.oficina,mikrotik.estado, mikrotik.costo, marcamikrotik.marca, oficinas.nombre,estados.estado FROM mikrotik INNER JOIN  estados ON mikrotik.estado = estados.codigo_estado INNER JOIN  oficinas
      ON mikrotik.oficina = oficinas.id INNER JOIN marcamikrotik
      ON mikrotik.marca = marcamikrotik.id WHERE mikrotik.oficina = '$filtrocargo' ORDER BY mikrotik.oficina");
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