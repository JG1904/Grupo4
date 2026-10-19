<?php

require_once "conexion.php";

class actualizar_usuario
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function Postuser($username,$password='')
  {

    $sql = "SELECT * FROM usuario WHERE cedula = '$username' AND clave='$password'AND status1=1";
    if($password === ''){
      $sql = "SELECT * FROM usuario WHERE cedula = '$username' OR cedula='$username' AND status1=1";
    }
    $results = $this->con->query($sql);
    if ($results == false){
      return false;
    }
    
    $user = $results->fetch_assoc();
    if(isset($user['rol'])){
    $user['rolName'] = $user['rol'];
    }

    return $user;
  }
  function refreshDataSession($cedula){
      try {
        $user = $this->Postuser($cedula);
        $_SESSION['user'] = $user;
        
        if($user != false && !isset($user['cedula'])){
          throw new Exception("Error ha ocurrido actualizando el usuario", 1);
        }          
        return true;
  
      } catch (Exception $e) {
        throw new Exception($e->getMessage(), 1);
      }
    }

  public function actualizar_usuario($postData)
  {
    $cedula = trim((string)($postData['cedula'] ?? ''));
    $clave = trim((string)($postData['clave'] ?? ''));
    $rol = trim((string)($postData['rol'] ?? ''));
    $estado = trim((string)($postData['sta'] ?? ''));
    $regex = '/^(?=.{8,10}$)(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$/';

    if (
      $cedula === '' ||
      $rol === '' ||
      $estado === '' ||
      !ctype_digit($rol) ||
      !ctype_digit($estado) ||
      !preg_match($regex, $clave)
    ) {
      header("Location:usuario_admin.php?msg3=danger");
      exit();
    }

    $query = "UPDATE usuarios
              SET clave = $1, rol_id = $2, estado_id = $3
              WHERE cedula = $4";
    $result = pg_query_params($this->con, $query, array($clave, $rol, $estado, $cedula));

    if ($result === false || pg_affected_rows($result) === 0) {
      error_log("No se pudo actualizar el usuario: " . pg_last_error($this->con));
      header("Location:editusuario_admin.php?editId=" . rawurlencode($cedula) . "&msg2=danger");
      exit();
    }

    header("Location:usuario_admin.php?msg2=update");
    exit();
  }
}

?>

 
