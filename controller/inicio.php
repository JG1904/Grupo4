<?php 
require "../bd/funciones.php";
?>
<script src="../js/sweetalert.js"></script>
<?php 

if (isset($_POST['ingresar'])) 
{
    $username = $_POST['cedula'];
    $password = $_POST['pass'];

    $Model = new funciones(); 
    $user = $Model->Postuser($username, $password);
    
    if($user == false)
    {
        $alerta1 = "<script> window.location = '../index.php?msg3=danger';</script>";
        echo $alerta1;
    } 
    else 
    {
        session_start();
        $_SESSION['user'] = $user;
        
        if(isset($user['rol_id']))
        {
            switch((int)$user['rol_id'])
            {
                case 1: // Administrador
                    header('Location: ../views/index_admin.php');
                    exit();
                case 0: // Usuario regular (ID 0 en la tabla roles)
                    header('Location: ../views_usuario/index_usuario.php');
                    exit();
                default:
                    header('Location: ../index.php');
                    exit();
            }
        } 
        else 
        {
            header('Location: ../index.php');
        }
    }
}
else 
{
    $alerta1 = "<script>alert('Ups, ha ocurrido un Error');</script>";
    echo $alerta1;
    $alerta = "<script> window.location = '../index.php';</script>";
    echo $alerta;
}
?>

<script>
   function funcion() {
   var cedula = document.forms.formulario.cedula.value;
   var pass = document.forms.formulario.pass.value;
   var final = document.forms.formulario.final.value;
   var motivo = document.forms.formulario.motivo.value;

   if (cedula == "") {
     event.preventDefault();
       swal("Por favor escriba la cédula.");
     cedula.focus();
       return false;
   } else if(!/^[0-9]+$/.test(cedula)){
     event.preventDefault();
       swal("Solo puede escribir números en el campo de cédula.");
     cedula.focus();
       return false;
   } else if (cedula.length > 8) {
     event.preventDefault();
       swal("El número de caracteres en el campo de cédula no puede ser mayor a 8.");
     cedula.focus();
       return false;
   } else if (cedula.length < 7) {
     event.preventDefault();
     swal("El número de caracteres en el campo de cédula no puede ser menor a 7.");
       cedula.focus();
       return false;
   } else if (pass == "") {
     event.preventDefault();
       window.alert("Por favor escriba la clave.");
     pass.focus();
       return false;
   }
   return true;
}
</script>