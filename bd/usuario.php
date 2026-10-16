
<?php

require_once "conexion.php";

class usuario
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function usuario()
  {
    $this->obj->connect();
    $query = "SELECT * FROM usuario INNER JOIN estados ON usuario.status1 = estados.codigo_estado INNER JOIN 
    roles ON usuario.rol = roles.id_rol ";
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