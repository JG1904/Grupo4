<?php 
include "../bd/insertar_usuario.php";
include "../bd/sesion.php";
include "../bd/rol.php";
include "../bd/estado.php";
$a = new insertar_usuario();
$d = new sesion();
$b = $d->sesion(); 
$f = new estado();
$g = new rol();
$error_cedula = '';
$error_clave = '';
$error_rol = '';
$patron = "#.*^(?=.{8,20})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$#";
if (isset($_POST['update'])) 
{
  if(empty($_POST["cedula"])){
    $error_cedula="<p>Ingrese la cédula del usuario</p>";
    $code = 1;
  }else if(strlen($_POST["cedula"])<7){
    $error_cedula="<p>El número de caracteres en la cédula no puede ser menor a 7</p>";
    $code = 1;
  }else if(empty($_POST["clave"])){
    $error_clave="<p>Ingrese la clave del usuario</p>";
    $code = 1;
  }else if(strlen($_POST["clave"])<8){
    $error_clave="<p>El número de caracteres en el campo de la clave no puede ser menor a 8</p>";
    $code = 1;
  }else if(strlen($_POST["clave"])>10){
    $error_clave="<p>El número de caracteres en el campo de clave no puede ser mayor a 10</p>";
    $code = 1;
  }else if(!preg_match($patron, $_POST['clave'])){
    $error_clave="<p>La clave debe tener una letra mayúscula, una letra minúscula, un número y un caracter especial</p>";
    $code = 1;
  }else if(empty($_POST["rol"])){
    $error_rol="<p>Ingrese el rol del usuario</p>";
    $code = 1;
  }else{
      
      $insertar = $a->insertar_usuario($_POST);
  }
}

?>

   <!DOCTYPE html>
   <html lang="en">
   <head>
   
     <!-- Basic Page Needs
   ================================================== -->
     <meta charset="utf-8">
<<<<<<< HEAD
     <title>Añadir usuario - Ingeniería Grupo 4</title>
=======
     <title>Añadir usuario - CAPUCLA</title>
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
   
     <!-- Mobile Specific Metas
   ================================================== -->
     <meta http-equiv="X-UA-Compatible" content="IE=edge">
     <meta name="description" content="Construction Html5 Template">
     <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
     <meta name=author content="Themefisher">
     <meta name=generator content="Themefisher Constra HTML Template v1.0">
   
     <!-- Favicon
   ================================================== -->
<<<<<<< HEAD
     <link rel="icon" type="image/png" href="../images/logopal.png">
=======
     <link rel="icon" type="image/png" href="../images/logopal.jpg">
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
   
     <!-- CSS
   ================================================== -->
     <!-- Bootstrap -->
     <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
     <!-- FontAwesome -->
     <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
     <!-- Animation -->
     <link rel="stylesheet" href="../plugins/animate-css/animate.css">
     <!-- slick Carousel -->
     <link rel="stylesheet" href="../plugins/slick/slick.css">
     <link rel="stylesheet" href="../plugins/slick/slick-theme.css">
     <!-- Colorbox -->
     <link rel="stylesheet" href="../plugins/colorbox/colorbox.css">
     <!-- Template styles-->
     <link rel="stylesheet" href="../css/style.css">
     <script src="../js/sweetalert.js"></script>
     <script src="../js/myFunction.js"></script>
     <script src="../js/formulariousuario.js"></script>
     <script src="../js/isnumberkey.js"></script>
   
   </head>
   <body>
   
<?php
   include 'header.php';
?>
<<<<<<< HEAD
   <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/banner.png)">
=======
   <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/bombero2.jpg)">
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
<div class="banner-text">
<div class="container">
    <div class="row">
      <div class="col-lg-12">
          <div class="banner-heading">
            <h1 class="banner-title">Usuarios</h1>
          </div>
      </div><!-- Col end -->
    </div><!-- Row end -->
</div><!-- Container end -->
</div><!-- Banner text end -->
</div><!-- Banner area end --> 

   <section id="main-container" class="main-container pb-4">
     <div class="container">
       <div class="row text-center">
         <div class="col-lg-12">
           <h3 class="section-sub-title">Añadir usuario del sistema</h3>
         </div>
       </div>
       <div class='alert alert-warning alert-dismissible'>
            <button type='button' class='close'>&times;</button>
            Las claves deben tener al menos una letra mayúscula, un número y un caracter especial
          </div>
       <!--/ Title row end -->
       <div class="container">
       <?php
    if (isset($_GET['msg1']) == "insert") {
      echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              La cédula ingresada ya fue registrada previamente
            </div>";
      }
      if (isset($_GET['msg3']) == "danger") {
        echo "<div class='alert alert-danger alert-dismissible'>
                <button type='button' class='close' data-dismiss='alert'>&times;</button>
                La cuenta no se creó. Recuerda que la contraseña debe tener una letra mayúscula, un número y un caracter especial
              </div>";
      }  
        ?>

  <form action="addusuario_admin.php"  onsubmit="return funcion()" name="formulario" id="formulario" method="POST">
    <div class="form-group">
    <label> Cédula </label>
    <input  type="text" require="" onkeypress="return isNumberKey(event)" maxlength="8" name="cedula" class="form-control">
    <span class="text-danger"><?php echo $error_cedula; ?></span>  
    </div>
    <div class="form-group">
    <label>Clave </label>
    <input type="password" maxlength="10" name="clave" id="myInput" class="form-control">
    <span class="text-danger"><?php echo $error_clave; ?></span>  
    </div>
    <div class="form-group">
    <input type="checkbox" onclick="myFunction()"> Ver clave
    
    </div>
    <div class="form-group">
      <label for="">Rol</label>
      <select class="form-control" name="rol">
      <option value="" selected="true" disabled="disabled">Seleccione</option>
                     <?php
                         $query = $g ->rol();
                        foreach ($query as $valores) :
 
<<<<<<< HEAD
                            echo '<option  value="' . $valores['id'] . '">' . $valores["nombre"] . '</option>';
=======
                            echo '<option  value="' . $valores['id_rol'] . '">' . $valores["nombre"] . '</option>';
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
                             endforeach;
                     ?>
            </select>
            <span class="text-danger"><?php echo $error_rol; ?></span>  
    </div>
    <div class="form-group">
    <label hidden for="">Estatus</label>
      <select class="form-control" hidden name="sta">
                     <?php
                         $query = $f ->estado();
                        foreach ($query as $valores) :
 
<<<<<<< HEAD
                            echo '<option  value="' . $valores['id'] . '">' . $valores["nombre"] . '</option>';
=======
                            echo '<option  value="' . $valores['codigo_estado'] . '">' . $valores["estado"] . '</option>';
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
                             endforeach;
                     ?>
            </select>
    </div>
    <div class="form-group">
            <br>
      <Center><input type="submit" name="update" class="btn btn-primary" value="Registrar"></Center>
    </div>
    
  </form>
</div>
     </div><!-- Container end -->
   </section><!-- Main container end -->
<br>
<br>
<?php
include('footer.php');
?>
     <!-- Javascript Files
     ================================================== -->
   
     <!-- initialize jQuery Library -->
     <script src="../plugins/jQuery/jquery.min.js"></script>
     <!-- Bootstrap jQuery -->
     <script src="../plugins/bootstrap/bootstrap.min.js" defer></script>
     <!-- Slick Carousel -->
     <script src="../plugins/slick/slick.min.js"></script>
     <script src="../plugins/slick/slick-animation.min.js"></script>
     <!-- Color box -->
     <script src="../plugins/colorbox/jquery.colorbox.js"></script>
     <!-- shuffle -->
     <script src="../plugins/shuffle/shuffle.min.js" defer></script>
     <!-- Google Map API Key-->
     <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCcABaamniA6OL5YvYSpB3pFMNrXwXnLwU" defer></script>
     <!-- Google Map Plugin-->
     <script src="../plugins/google-map/map.js" defer></script>
   
     <!-- Template custom -->
     <script src="../js/script.js"></script>
   
     </div><!-- Body inner end -->
     </body>
   
     </html>