<?php

require_once "conexion.php";

class filtrotablacantidad
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtrotablacantidad()
  {
    $fechaInit = date("Y-m-d", strtotime($_POST['f_ingreso']));
    $fechaFin  = date("Y-m-d", strtotime($_POST['f_fin']));
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT * FROM cantidad  WHERE `fechaactual` BETWEEN '$fechaInit' AND '$fechaFin' ORDER BY fechaactual ASC");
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