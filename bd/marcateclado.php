
<?php

require_once "conexion.php";

class marcateclado
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function marcateclado()
  {
      $this->obj->connect();
      $query = "SELECT * FROM marcateclado  INNER JOIN  estados ON marcateclado.estado = estados.codigo_estado ORDER BY marca ASC";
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