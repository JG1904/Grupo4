<?php
require_once "conexion.php";
class bddatos 
{
  private $con;

    public function __construct()
    {
      $conexion = new cone();
      $this->con = $conexion->connect();
    }


    

     public function insertar_usuario()
     {
          
          $cedula = $this->con->real_escape_string($_POST['cedula']);
          $clave = $this->con->real_escape_string($_POST['clave']);
          $rol = $this->con->real_escape_string($_POST['rol']);
          $regex = "#.*^(?=.{8,20})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$#";
          if (!empty($cedula) && (preg_match($regex, $_POST['clave']))) 
          {
            $resultset_1 = $this->con->query("select * from usuario where cedula='".$cedula."' ");
            $count = mysqli_num_rows($resultset_1);
            if($count == 0){
           $query ="INSERT INTO usuario(cedula,clave,rol) VALUES('$cedula','$clave','$rol')";
           $sql = $con->query($query);
               if ($sql==true) 
                  {   header("Location:usuario_admin.php?msg1=insert");
                  }
              else
              {
                 echo "Registro falló. Intenta otra vez";
              }
          }else{
            header("Location:addusuario_admin.php?msg1=insert"); 
    }
      }else{
        $alerta1 = "<script> window.location = 'addusuario_admin.php?msg3=danger';</script>";
         echo $alerta1;
    }
  }

  public function rol()
  {
      
      $query = "SELECT * FROM roles";
      $result = $this->con->query($query);
    if ($result->num_rows > 0) {
      $data = array();
      while ($row = $result->fetch_assoc()) {
             $data[] = $row;
      }
     return $data;
      }else
      {  $alerta1 = "<script>alert('No hay registros encontrados');</script>";
         echo $alerta1;
      }
  }
      public function sesion(){
        session_start();
        if (!isset($_SESSION['user'])) {
          header('Location:../index.php');
          die();
        }
      }
      
      public function estado()
      {
          
          $query = "SELECT * FROM estatadoss";
          $result = $this->con->query($query);
        if ($result->num_rows > 0) {
          $data = array();
          while ($row = $result->fetch_assoc()) {
                 $data[] = $row;
          }
         return $data;
          }else
          {  $alerta1 = "<script>alert('No hay registros encontrados');</script>";
             echo $alerta1;
          }
      }
      public function updateUser()
      {
        try {
    
          extract($_POST);
          
          if($_SESSION['user']['cedula'] !== $cedula){
            # search username is free
            $user = $this->Postuser($cedula);
            if($user != false && isset($user['cedula'])){
              throw new Exception("Usuario ya existe", 1);
            }
          }
          
          if(!isset($cedula)){
           throw new Exception("Usuario no encontrado", 1);
          }
          $regex = "#.*^(?=.{8,20})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$#";
          if (preg_match($regex, $_POST['clave'])){
          $stmt ="UPDATE usuario SET clave = '$clave' WHERE cedula = '$cedula'";
          $sql = $this->con->query($stmt);
          $this->refreshDataSession($_SESSION['user']['cedula']);
          $alerta = "<script> window.location = 'info_admin.php?msg1=insert';</script>";
          echo $alerta;
          return true;
          }else{
            $alerta1 = "<script> window.location = 'info_admin.php?msg2=danger';</script>";
             echo $alerta1;
          }
        } catch (Exception $e) {
          throw new Exception($e->getMessage(), 1);
        }
      }
      public function usuario()
      {
         
          $query = "SELECT * FROM usuario INNER JOIN estatadoss ON usuario.status1 = estatadoss.codigo_estado INNER JOIN 
          roles ON usuario.rol = roles.id_rol ";
          $result = $this->con->query($query);
        if ($result->num_rows > 0) {
          $data = array();
          while ($row = $result->fetch_assoc()) {
                 $data[] = $row;
          }
         return $data;
          }else
          {  $alerta1 = "<script>alert('No hay registros encontrados');</script>";
             echo $alerta1;
          }
      }
      public function usuario1($id)
      {  
        
         $query = "SELECT * FROM usuario  WHERE cedula = '$id'";
          $result = $this->con->query($query);
          if ($result->num_rows > 0)
           {
              $row = $result->fetch_assoc();
              return $row;
           }
           else
            {
                    $alerta1 = "<script>alert('Registro no encontrado');</script>";
                     echo $alerta1;
            }
       }

}
?>