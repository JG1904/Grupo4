<?php
      include "../bd/actualizar_marcacentral.php";
      $a = new actualizar_marcacentral();
      include "../bd/sesion.php";
      include "../bd/estado.php";
      include "../bd/consulta_marcacentral.php";
      $d = new sesion();
      $t = $d->sesion(); 
      $f = new estado();
      $g = new consulta_marcacentral();
        $error_nombre = '';
        if(isset($_GET['editId']) && !empty($_GET['editId'])) 
        {
         $editId = $_GET['editId'];
          $b = $g->consulta_marcacentral($editId);
       }
       if (isset($_POST['actualizar'])) 
       {

        if(empty($_POST["marca"])){
          $error_nombre="<p>Ingrese el nombre de la marca</p>";
          $code = 1;
        }else if(strlen($_POST["marca"])<2){
          $error_nombre="<p>El número de caracteres en el campo de nombre no puede ser menor a 2.</p>";
          $code = 1;
        }else if(strlen($_POST["marca"])>50){
          $error_nombre="<p>El número de caracteres en el campo de nombre no puede ser mayor a 50</p>";
          $code = 1;
        }else{
               $insertar = $a->actualizar_marcacentral($_POST);
        }

       }
        
?>

   <!DOCTYPE html>
   <html lang="en">
   <head>
   
     <!-- Basic Page Needs
   ================================================== -->
     <meta charset="utf-8">
     <title>Editar marca de central telefónica - CAPUCLA</title>
   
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
     <script type="text/javascript" src="../js/formulariomarca.js"></script>
   
   </head>
   <body>
   
<?php
   include 'header.php';
?>
   <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/bombero2.jpg)">
<div class="banner-text">
<div class="container">
    <div class="row">
      <div class="col-lg-12">
          <div class="banner-heading">
            <h1 class="banner-title">Centrales telefónicas</h1>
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
           <h3 class="section-sub-title">Editar información de marca de central telefónica</h3>
         </div>
       </div>
       <!--/ Title row end -->
       <div class="container">
        <?php
            if (isset($_GET['msg1']) == "insert") {
              echo "<div class='alert alert-success alert-dismissible'>
                      <button type='button' class='close' data-dismiss='alert'>&times;</button>
                      La marca de central telefónica ya fue agregada previamente
                    </div>";
              } 

        ?>
  <form action="editmarcacentral_admin.php" onsubmit="return funcion()"  id="formulario" name="formulario" method="POST">
    <div class="form-group">
      <label for="nombre">Nombre de marca de central telefónica:</label>
      <input type="text" class="form-control" name="marca" id="marca" value="<?php echo $b['marca'];?>">
      <span class="text-danger"><?php echo $error_nombre; ?></span>
    </div>
    <div class="form-group">

    <label for="">Estatus</label>
<select class="form-control" value="<?php echo $b['estado'];?>" name="sta">
    <?php
    $query = $f->estado();
    $count = count($query); // Get the total number of options
    $index = 0; // Initialize an index variable
    
    foreach ($query as $fila) {
        $index++; // Increment the index
        
        // Exclude the last option
        if ($index != $count) {
            if ($b['estado'] == $fila['codigo_estado']) {
                $cond = "selected=selected";
            } else {
                $cond = "";
            }
            echo "<option value='" . $fila['codigo_estado'] . "' $cond>" . $fila['estado'] . "</option>";
        }
    }
    ?>
</select>
            <br>
    </div>
    <div class="form-group">
      <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
      <center> <input name="actualizar" type="submit" class="btn btn-primary"  value="Actualizar"></center>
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