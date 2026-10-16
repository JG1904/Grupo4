<?php
      include "../bd/actualizar_patchpanel.php";
      $a = new actualizar_patchpanel();
      include "../bd/sesion.php";
      include "../bd/estado.php";
      include "../bd/consulta_patchpanel.php";
      include "../bd/oficinas1.php";
      include "../bd/marcapatchpanel1.php";
      $d = new sesion();
      $t = $d->sesion(); 
      $f = new estado();
      $c = new oficinas1();
      $e = new marcapatchpanel1();
      $g = new consulta_patchpanel();
       $error_nombre = '';
if(isset($_GET['editId']) && !empty($_GET['editId'])) 
  {
    $Id = $_GET['editId'];
    $b = $g->consulta_patchpanel($Id);
  }



if (isset($_POST['actualizar'])) 
{
  
        $insertar = $a->actualizar_patchpanel($_POST);
}
       ?>
   <!DOCTYPE html>
   <html lang="en">
   <head>
   
     <!-- Basic Page Needs
   ================================================== -->
     <meta charset="utf-8">
     <title>Editar información de patch panels - CAPUCLA</title>
   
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
     <script type="text/javascript" src="../js/formulariomouse.js"></script>
     <script type="text/javascript" src="../js/isnumberkey.js"></script>
     <script type="text/javascript" src="../js/test.js"></script>
   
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
            <h1 class="banner-title">Patch Panels</h1>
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
           <h3 class="section-sub-title">Editar información de patch panel</h3>
         </div>
       </div>
       <!--/ Title row end -->
       <div class="container">
  <form action="editpatchpanel_admin.php" onsubmit="return funcion()" id="formulario" name="formulario" method="POST">
  <div class="form-group">
    <label for="">Marca del patch panel</label>
      <select class="form-control"   value="<?php echo $b['marca'];?>" name="marca">
                     <?php
                         $query = $e ->marcapatchpanel1();
                         foreach ($query as $fila) 
                         {
                            if ($b['marca'] == $fila['id']) 
                            {
                              $cond = "selected=selected";
                            }
                            else 
                            {
                              $cond = "";  
                            }
                            echo "<option value='".$fila['id']."'$cond>" . $fila['marca']."</option>";
                         }
                     ?>
            </select>     
            <span class="text-danger"><?php echo $error_nombre; ?></span>  
    </div>
    <div class="form-group">
    <label for="">Nombre de oficina</label>
      <select class="form-control"   value="<?php echo $b['oficina'];?>" name="oficina">
                     <?php
                         $query = $c ->oficinas1();
                         foreach ($query as $fila) 
                         {
                            if ($b['oficina'] == $fila['id']) 
                            {
                              $cond = "selected=selected";
                            }
                            else 
                            {
                              $cond = "";  
                            }
                            echo "<option value='".$fila['id']."'$cond>" . $fila['nombre']."</option>";
                         }
                     ?>
            </select>    
    </div>
    <div class="form-group">
      <label for="nombre">Serial :</label>
      <input type="text" class="form-control" name="serial" id="serial" value="<?php echo $b['serial1'];?>">
      <span class="text-danger"><?php echo $error_nombre; ?></span>
    </div>
    <div class="form-group">
      <label for="">Estatus</label>
      <select class="form-control"   onchange="yesnoCheck(this);" value="<?php echo $b['estado'];?>" id="estado" name="estado">
                     <?php
                         $query = $f ->estado();
                         foreach ($query as $fila) 
                         {
                            if ($b['estado'] == $fila['codigo_estado']) 
                            {
                              $cond = "selected=selected";
                            }
                            else 
                            {
                              $cond = "";  
                            }
                            echo "<option value='".$fila['codigo_estado']."'$cond>" . $fila['estado']."</option>";
                         }
                     ?>
                     
            </select>
            </div>
            
            <div id="ifYes" <?php if ($b['estado'] === '1') { echo 'style="display: none;"'; } ?>>
    <label for="car">Motivo de inactividad/salida</label>
    <input type="text" value="<?php echo $b['motivo'];?>" class="form-control" id="motivo" name="motivo" /><br />
</div>
    <div class="form-group">
    <label for="form-control">Costo en dólares ($):</label>
<input type="text" class="form-control" value="<?php echo $b['costo']; ?>" id="costo" name="costo" onkeypress="return isNumberKey(event)" >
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