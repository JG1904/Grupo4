<?php

require_once "conexion.php";

class insertar_usuario
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_usuario()
  {
    $cedula = $_POST['cedula'] ?? '';
    $clave = $_POST['clave'] ?? '';
    $rol = $_POST['rol'] ?? '';
    $status = $_POST['sta'] ?? '';
    $regex = "#.*^(?=.{8,20})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$#";

    if (!empty($cedula)) 
    {

    $cedula_limpia = pg_escape_string($this->con, $cedula);
    $clave_limpia = pg_escape_string($this->con, $clave);
    $rol_limpia = pg_escape_string($this->con, $rol);
    $status_limpia = pg_escape_string($this->con, $status);
    $sql_check = "SELECT * FROM usuarios WHERE cedula = '$cedula_limpia'";
    $resultset_1 = pg_query($this->con, $sql_check);
    $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

    if($count == 0){

    $query = 'INSERT INTO usuarios(cedula, clave, rol_id, estado_id) VALUES ($1, $2, $3, $4)';
    $result = pg_query_params($this->con, $query, array($cedula_limpia, $clave_limpia, $rol_limpia, $status_limpia));

    if ($result) {

      pg_close($this->con);
      header("Location: usuario_admin.php?msg1=insert");
      exit();
      } else {
        echo "Registro falló. Intenta otra vez!";
      }

      } else {
        header("Location: addusuario_admin.php?msg1=insert");
        exit();
      }
    }
  }
}
?>


