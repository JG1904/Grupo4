<?php

require_once "conexion.php";

class updateUser_usuario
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

  
    public function updateUser_usuario()
  {
    try {
        $this->__construct(); 
        extract($_POST);
        
        if($_SESSION['user']['cedula'] !== $cedula){
          # search username is free
          $user = $this->postUser($cedula);
          if($user != false && isset($user['cedula'])){
            throw new Exception("Usuario ya existe", 1);
          }
        }
        if(!isset($cedula)){
            throw new Exception("Usuario no encontrado", 1);
          }
    $regex = "#.*^(?=.{8,20})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$#";
    if (preg_match($regex, $_POST['clave'])){
    $stmt = $this->con->prepare("UPDATE usuario SET clave = ? WHERE cedula = ?");
    $stmt->bind_param('ss',$clave,$cedula);
    $stmt->execute();
    if($stmt==true){
        $this->refreshDataSession($_SESSION['user']['cedula']);
        $alerta = "<script> window.location = 'info_usuario.php?msg1=insert';</script>";
        echo $alerta;
        return true;
        }
        }else{
          $alerta1 = "<script> window.location = 'info_usuario.php?msg2=danger';</script>";
           echo $alerta1;
        }
      } catch (Exception $e) {
        throw new Exception($e->getMessage(), 1);
      }
    }
}
  

?>