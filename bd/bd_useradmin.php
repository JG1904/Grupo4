<?php
require_once "conexion.php";

class bddatos 
{
    private $obj;

    public function __construct()
    {
        $this->obj = new cone();
        $this->obj->connect();
    }

    public function Postuser($username, $password = '')
    {
        $sql = "SELECT * FROM usuarios WHERE cedula = '$username' AND clave = '$password' AND estado_id = 1";
        
        if ($password === '') {
            $sql = "SELECT * FROM usuarios WHERE cedula = '$username' AND estado_id = 1";
        }
    
        $results = $this->obj->select($sql);
        
        if ($results == false || pg_num_rows($results) == 0) {
            return false;
        }
        
        $user = $this->obj->siguiente($results);
        if (isset($user['rol_id'])) {
            $user['rolName'] = $user['rol_id'];
        }

        return $user;
    }

    public function insertar_usuario()
    {
        $cedula = $_POST['cedula'] ?? '';
        $clave = $_POST['clave'] ?? '';
        $rol = $_POST['rol'] ?? '';
        
        $regex = "#.*^(?=.{8,20})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$#";
        
        if (!empty($cedula) && preg_match($regex, $clave)) 
        {
            $query = "SELECT * FROM usuarios WHERE cedula = '$cedula'";
            $resultset_1 = $this->obj->select($query);
            $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;
            
            if ($count == 0) {
                $insertQuery = "INSERT INTO usuarios(cedula, clave, rol_id, estado_id) VALUES('$cedula', '$clave', $rol, 1)";
                $sql = $this->obj->ejecutar($insertQuery);
                
                if ($sql !== false) { 
                    header("Location: usuario_admin.php?msg1=insert");
                    exit();
                } else {
                    echo "Registro falló. Intenta otra vez";
                }
            } else {
                header("Location: addusuario_admin.php?msg1=insert");
                exit();
            }
        } else {
            echo "<script> window.location = 'addusuario_admin.php?msg3=danger';</script>";
        }
    }

    public function actualizar_usuario($postData)
    {
        $usuario = $_POST['cedula'] ?? '';
        $clave = $_POST['clave'] ?? '';
        $rol = $_POST['rol'] ?? '';
        $estado = $_POST['sta'] ?? '';
        
        $regex = "#.*^(?=.{8,20})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$#";
        
        if (!empty($usuario) && !empty($postData) && preg_match($regex, $clave)) 
        {
            $query = "UPDATE usuarios SET clave = '$clave', rol_id = '$rol', estado_id = '$estado' WHERE cedula = '$usuario'";
            $this->obj->ejecutar($query);
            
            if (isset($_SESSION['user']['cedula'])) {
                $this->refreshDataSession($_SESSION['user']['cedula']);
            }
            
            header("Location: usuario_admin.php?msg2=update");
            exit();
        } else {
            echo "<script> window.location = 'usuario_admin.php?msg3=danger';</script>";
        }
    }

    function refreshDataSession($cedula)
    {
        try {
            $user = $this->Postuser($cedula);
            $_SESSION['user'] = $user;
            
            if ($user != false && !isset($user['cedula'])) {
                throw new Exception("Error ha ocurrido actualizando el usuario", 1);
            }          
            return true;
        } catch (Exception $e) {
            throw new Exception($e->getMessage(), 1);
        }
    }

    public function rol()
    {
        $query = "SELECT * FROM roles";
        $result = $this->obj->select($query);
        
        if ($result && pg_num_rows($result) > 0) {
            $data = array();
            while ($row = $this->obj->siguiente($result)) {
                $data[] = $row;
            }
            $this->obj->cerrar();
            return $data;
        } else { 
            echo "<script>alert('No hay registros encontrados');</script>";
            return [];
        }
    }
    
    public function sesion()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user'])) {
            header('Location: ../index.php');
            exit();
        }
    }
    
    public function estado()
    {
        $query = "SELECT * FROM estado";
        $result = $this->obj->select($query);
        
        if ($result && pg_num_rows($result) > 0) {
            $data = array();
            while ($row = $this->obj->siguiente($result)) {
                $data[] = $row;
            }
            $this->obj->cerrar();
            return $data;
        } else { 
            echo "<script>alert('No hay registros encontrados');</script>";
            return [];
        }
    }

    public function updateUser()
    {
        try {
            extract($_POST);
            
            if (isset($_SESSION['user']['cedula']) && $_SESSION['user']['cedula'] !== $cedula) {
                $user = $this->Postuser($cedula);
                if ($user != false && isset($user['cedula'])) {
                    throw new Exception("Usuario ya existe", 1);
                }
            }
            
            if (!isset($cedula)) {
                throw new Exception("Usuario no encontrado", 1);
            }
            
            $regex = "#.*^(?=.{8,20})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$#";
            
            if (preg_match($regex, $clave)) {
                $query = "UPDATE usuarios SET clave = '$clave' WHERE cedula = '$cedula'";
                $sql = $this->obj->ejecutar($query);
                
                if ($sql !== false) {
                    if (isset($_SESSION['user']['cedula'])) {
                        $this->refreshDataSession($_SESSION['user']['cedula']);
                    }
                    echo "<script> window.location = 'info_admin.php?msg1=insert';</script>";
                    return true;
                }
            } else {
                echo "<script> window.location = 'info_admin.php?msg2=danger';</script>";
            }
        } catch (Exception $e) {
            throw new Exception($e->getMessage(), 1);
        }
    }

    public function usuario()
    {
        $query = "SELECT u.*, e.nombre as estado_nombre, r.nombre as rol_nombre 
                  FROM usuarios u 
                  INNER JOIN estado e ON u.estado_id = e.id 
                  INNER JOIN roles r ON u.rol_id = r.id";
                  
        $result = $this->obj->select($query);
        
        if ($result && pg_num_rows($result) > 0) {
            $data = array();
            while ($row = $this->obj->siguiente($result)) {
                $data[] = $row;
            }
            $this->obj->cerrar();
            return $data;
        } else { 
            echo "<script>alert('No hay registros encontrados');</script>";
            return [];
        }
    }

    public function usuario1($id)
    { 
        $query = "SELECT * FROM usuarios WHERE cedula = '$id'";
        $result = $this->obj->select($query);
        
        if ($result && pg_num_rows($result) > 0) {
            $data = array();
            while ($row = $this->obj->siguiente($result)) {
                $data[] = $row;
            }
            $this->obj->cerrar();
            return $data;
        } else { 
            echo "<script>alert('No hay registros encontrados');</script>";
            return [];
        }
    }
}
?>