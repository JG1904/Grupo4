<?php

require_once "conexion.php";

class marcapatchpanel
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function marcapatchpanel()
  {
      $this->obj->connect();
      $query = "SELECT * FROM marcapatchpanel  INNER JOIN  estados ON marcapatchpanel.estado = estados.codigo_estado ORDER BY marca ASC";
      $result = $this->obj->select($query);
      if ($result->num_rows > 0) {
        $data = array();
        while ($row = $this->obj->siguiente($result)) {
               $data[] = $row;
        }
        $this->obj->cerrar();
       return $data;
        }else
        {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
           echo $alerta1;
        }
  }
}
?>