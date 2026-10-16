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
    # If user not exist return false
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
    $this->__construct();
    $usuario = $this->con->real_escape_string($_POST['cedula']);
    $clave = $this->con->real_escape_string($_POST['clave']);
    $rol = $this->con->real_escape_string($_POST['rol']);
    $estado = $this->con->real_escape_string($_POST['sta']);
    $regex = "#.*^(?=.{8,20})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$#";
    if (!empty($usuario) && !empty($postData) && (preg_match($regex, $_POST['clave']))) 
    {

        $stmt = $this->con->prepare("UPDATE usuario SET clave = ?, rol = ?, status1 =?
        WHERE cedula = ?");
     $stmt->bind_param('siii',$clave,$rol,$estado,$usuario);
     $stmt->execute();
           if ($stmt==true) 
     {
        $this->refreshDataSession($_SESSION['user']['cedula']);
        header("Location:usuario_admin.php?msg2=update"); 
        return true;
           }
     else
     {
             echo "Registro falló. Intenta otra vez";
     }
       
    }else{
        $alerta1 = "<script> window.location = 'usuario_admin.php?msg3=danger';</script>";
         echo $alerta1;
      }
  }
  
}

?>