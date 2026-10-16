<?php

require_once "conexion.php";

class filtro_patchpaneloficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_patchpaneloficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT patchpanel.id, patchpanel.motivo, patchpanel.serial1, patchpanel.marca, patchpanel.oficina, patchpanel.estado, patchpanel.costo, marcapatchpanel.marca, oficinas.nombre,estados.estado FROM patchpanel INNER JOIN  estados ON patchpanel.estado = estados.codigo_estado INNER JOIN  oficinas
      ON patchpanel.oficina = oficinas.id INNER JOIN marcapatchpanel
      ON patchpanel.marca = marcapatchpanel.id WHERE patchpanel.oficina = '$filtrocargo' ORDER BY patchpanel.oficina");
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