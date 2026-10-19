<?php
include "../bd/sesion.php";
include "../bd/usuario.php";
$a = new sesion();
$b = $a->sesion();
$deliveryObj = new usuario(); 
$cedula = $_SESSION['user']['cedula'];

 ?>
   <!DOCTYPE html>
   <html lang="en">
   <head>
   
     <!-- Basic Page Needs
   ================================================== -->
     <meta charset="utf-8">
<<<<<<< HEAD
     <title>Listado de usuarios - Ingeniería Grupo 4</title>
=======
     <title>Listado de usuarios - CAPUCLA</title>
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
     <script type="text/javascript" src="../js/sorttable.js"></script>
     <script type="text/javascript" src="../js/myinput.js"></script>
     <script type="text/javascript" src="../js/isnumberkey.js"></script>
   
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
           <h3 class="section-sub-title">Usuarios del sistema</h3>
         </div>
       </div>
       <?php
    if (isset($_GET['msg1']) == "insert") {
      echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Usuario agregado exitosamente
            </div>";
      }
      if (isset($_GET['msg2']) == "update") {
        echo "<div class='alert alert-success alert-dismissible'>
                <button type='button' class='close' data-dismiss='alert'>&times;</button>
                Información de usuario actualizada exitosamente
              </div>";
        } 
        if (isset($_GET['msg3']) == "danger") {
          echo "<div class='alert alert-danger alert-dismissible'>
                  <button type='button' class='close' data-dismiss='alert'>&times;</button>
                  Tu contraseña no se actualizó. Recuerda que debe tener una letra mayúscula, un número y un caracter especial
                </div>";
        } 
        ?>
       <!--/ Title row end -->
       <h2>
        <a href="addusuario_admin.php" class="btn btn-primary" style="float:right;">Añadir información de usuario</a>
        </h2>
        <br>
        <br>
        <input type = "text" onkeypress="return isNumberKey(event)" class="form-control search-input" data-table="customers-list" id = "myInput" placeholder="Ingrese la cédula del usuario">
        <br>
  <table class="table table-striped mt32 customers-list" id="myTable">
    <thead>
      <tr>
        <th onclick="sortTable(0)">N°</th>
        <th onclick="sortTable(1)">CI de usuario</th>
        <th onclick="sortTable(2)">Clave de ingreso</th>
        <th onclick="sortTable(3)">Estado</th>
        <th onclick="sortTable(4)">Rol</th>
        <th>Acción</th>
      </tr>
    </thead>
    <tbody>
        
          <?php 
         
<<<<<<< HEAD
          $pruebaObj = new usuario();
          $i=1;
          $pruebas = $pruebaObj->usuario(); 
          $idadmin=1;
          foreach ($pruebas as $prueba) {
            $esadmin=($prueba['rol_id']==$idadmin);
        echo"<tr>";
        echo"<td>". $i++."</td>";
        echo"<td>". $prueba['cedula']."</td>";
        echo"<td>". $prueba['clave']."</td>";
        echo"<td>". $prueba['estado_nombre']."</td>";
        echo"<td>". $prueba['rol_nombre']."</td>";

          echo"<td>";
            if($prueba['cedula']!=$cedula){
            echo"<a href='editusuario_admin.php?editId=". $prueba['cedula'] ."' style='color:green'>";
=======
          $deliveryObj = new usuario();
          $i=1;
          $deliverys = $deliveryObj->usuario(); 
          $idadmin=1;
          foreach ($deliverys as $delivery) {
            $esadmin=($delivery['rol']==$idadmin);
        echo"<tr>";
        echo"<td>". $i++."</td>";
        echo"<td>". $delivery['cedula']."</td>";
        echo"<td>". $delivery['clave']."</td>";
        echo"<td>". $delivery['estado']."</td>";
        echo"<td>". $delivery['nombre']."</td>";

          echo"<td>";
            if($delivery['cedula']!=$cedula){
            echo"<a href='editusuario_admin.php?editId=". $delivery['cedula'] ."' style='color:green'>";
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
            echo"<i class='fas fa-edit' title ='Editar' aria-hidden='true'></i>";echo"</a>";
            }
          echo"</td>";
        echo"</tr>";
         } ?>
    </tbody>
  </table>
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