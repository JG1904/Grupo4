<?php
        include "../bd/insertar_oficinas_usuario.php";
        include "../bd/sesion.php";
        include "../bd/estado.php";
        $a = new insertar_oficinas_usuario();
        $d = new sesion();
        $b = $d->sesion(); 
        $f = new estado();
        $error_nombre = '';
        $error_numero = '';
        $error_personal = '';
        if (isset($_POST['registrar'])) 
        {
          if(empty($_POST["nombre"])){
            $error_nombre="<p>Ingrese el nombre de la oficina</p>";
            $code = 1;
          }else if(empty($_POST["numero"])){
            $error_numero="<p>Ingrese el nùmero de la oficina</p>";
            $code = 1;
          }else if(empty($_POST["personal"])){
            $error_personal="<p>Ingrese el nùmero de personal que labora en la oficina</p>";
            $code = 1;
          }else if(strlen($_POST["nombre"])<3){
            $error_nombre="<p>El número de caracteres en el campo de nombre no puede ser menor a 3.</p>";
            $code = 1;
          }else if(strlen($_POST["nombre"])>50){
            $error_nombre="<p>El número de caracteres en el campo de nombre no puede ser mayor a 50</p>";
            $code = 1;
          }else if(strlen($_POST["numero"])<1){
            $error_numero="<p>El número de caracteres en el campo de nùmero de oficina no puede ser menor a 1.</p>";
            $code = 1;
          }else if(strlen($_POST["numero"])>10){
            $error_numero="<p>El número de caracteres en el campo de nùmero de oficina no puede ser mayor a 10</p>";
            $code = 1;
          }else if(strlen($_POST["personal"])<1){
            $error_personal="<p>El número de caracteres en el campo de nùmero de personal no puede ser menor a 1.</p>";
            $code = 1;
          }else if(strlen($_POST["personal"])>10){
            $error_personal="<p>El número de caracteres en el campo de nùmero de personal no puede ser mayor a 10</p>";
            $code = 1;
          }else{
              $ciudad = $a-> insertar_oficinas_usuario();
  
          }
             
        }
          
        ?>

   <!DOCTYPE html>
   <html lang="en">
   <head>
   
     <!-- Basic Page Needs
   ================================================== -->
     <meta charset="utf-8">
     <title>Añadir oficinas - CAPUCLA</title>
   
     <!-- Mobile Specific Metas
   ================================================== -->
     <meta http-equiv="X-UA-Compatible" content="IE=edge">
     <meta name="description" content="Construction Html5 Template">
     <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
     <meta name=author content="Themefisher">
     <meta name=generator content="Themefisher Constra HTML Template v1.0">
   
     <!-- Favicon
   ================================================== -->
     <link rel="icon" type="image/png" href="../images/logopal.jpg">
   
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
     <script type="text/javascript" src="../js/lettersonly.js"></script>
     <script type="text/javascript" src="../js/isnumberkey.js"></script>
     <script type="text/javascript" src="../js/formulariooficinas.js"></script>
   
   </head>
   <body>
   
<?php
   include 'header1.php';
?>
   <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/bombero2.jpg)">
<div class="banner-text">
<div class="container">

    <div class="row">
      <div class="col-lg-12">
          <div class="banner-heading">
            <h1 class="banner-title">Oficinas</h1>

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
           <h3 class="section-sub-title">Añadir información de oficina</h3>
         </div>
       </div>
       <!--/ Title row end -->
       <div class="container">
       <?php
    if (isset($_GET['msg1']) == "insert") {
      echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              El nombre y/o nùmero de oficina ya fue agregado previamente
            </div>";
      } 
        ?>

  <form action="addoficinas_usuario.php" onsubmit="return funcion()"  id="formulario" name="formulario" method="POST">
    <div class="form-group">
      <label for="nombre">Nombre de oficina:</label>
     <input type="text" class="form-control" onkeydown="return /^[ a-zA-ZÀ-ÿ\u00f1\u00d1]*$/g.test(event.key)" name="nombre" id="nombre">
     <span class="text-danger"><?php echo $error_nombre; ?></span>
    </div>
    <div class="form-group">
      <label for="nombre">Nùmero de oficina:</label>
     <input type="text" class="form-control"  onkeypress="return isNumberKey(event)" name="numero" id="numero">
     <span class="text-danger"><?php echo $error_numero; ?></span>
    </div>
    <div class="form-group">
      <label for="nombre">Nùmero de personal en oficina:</label>
     <input type="text" class="form-control" onkeypress="return isNumberKey(event)" name="personal" id="personal">
     <span class="text-danger"><?php echo $error_personal; ?></span>
    </div>
    <div class="form-group">
    <label hidden for="">Estatus</label>
      <select class="form-control" hidden name="sta">
                     <?php
                         $query = $f ->estado();
                        foreach ($query as $valores) :
 
                            echo '<option  value="' . $valores['codigo_estado'] . '">' . $valores["estado"] . '</option>';
                             endforeach;
                     ?>
            </select>
    </div>
    <div class="form-group">
    <Center> <input name="registrar" type="submit" class="btn btn-primary"  value="Registrar"></Center>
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
     <script src="plugins/google-map/map.js" defer></script>
   
     <!-- Template custom -->
     <script src="js/script.js"></script>
   
     </div><!-- Body inner end -->
     </body>
   
     </html>