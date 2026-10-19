
<?php

require_once "conexion.php";

class usuario
{
  private $con;
<<<<<<< HEAD

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
=======
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
  }

  public function usuario()
  {
<<<<<<< HEAD
    $query = "SELECT usuarios.cedula, usuarios.clave, usuarios.rol_id, usuarios.estado_id, roles.nombre AS rol_nombre, estado.nombre AS estado_nombre FROM usuarios INNER JOIN estado ON usuarios.estado_id = estado.id INNER JOIN 
    roles ON usuarios.rol_id = roles.id ORDER BY usuarios ASC";
    $result = pg_query($this->con, $query);

    if ($result && pg_num_rows($result) > 0) {

       $data = array();
        while ($row = pg_fetch_assoc($result)) {
               $data[] = $row;
        }

       return $data;
    } else
=======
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
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
        {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
           echo $alerta1;
        }
  }
}
?>