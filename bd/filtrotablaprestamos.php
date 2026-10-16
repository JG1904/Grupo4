<?php

require_once "conexion.php";

class filtrotablaprestamos
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtrotablaprestamos()
  {
    $fechaInit = date("d-m-Y", strtotime($_POST['f_ingreso']));
    $fechaFin  = date("d-m-Y", strtotime($_POST['f_fin']));
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT cedula,nombre,monto,codigo,cond, fecha FROM textoprestamos WHERE fecha BETWEEN '$fechaInit' AND '$fechaFin' ORDER BY fecha ASC");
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