<?php 
      include "../bd/actualizar_cpu.php";
      $a = new actualizar_cpu();
      include "../bd/sesion.php";
      include "../bd/marcacpu1.php";
      include "../bd/oficinas1.php";
      include "../bd/estado.php";
      include "../bd/consulta_cpu.php";
      include "../bd/windows1.php";
      $d = new sesion();
      $t = $d->sesion(); 
      $c = new oficinas1();
      $e = new marcacpu1();
      $f = new estado();
      $g = new consulta_cpu();
      $h = new windows1();
$error_nombre = '';
  if(isset($_GET['editId']) && !empty($_GET['editId'])) 
  {
    $editId = $_GET['editId'];
    $b = $g->consulta_cpu($editId);
  }

  if (isset($_POST['actualizar'])) 
  {
    
          $insertar = $a->actualizar_cpu($_POST);
  }
?>
 <!DOCTYPE html>
   <html lang="en">
   <head>
   
     <!-- Basic Page Needs
   ================================================== -->
     <meta charset="utf-8">
     <title>Editar CPU - CAPUCLA</title>
   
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
     <script type="text/javascript" src="../js/texto.js"></script>
     <script type="text/javascript" src="../js/test.js"></script>
     <script type="text/javascript" src="../js/formulariocpu.js"></script>
     <script type="text/javascript" src="../js/isnumberkey.js"></script>
   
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
            <h1 class="banner-title">CPU</h1>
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
           <h3 class="section-sub-title">Editar información de CPU de CAPUCLA</h3>
         </div>
       </div>
       <!--/ Title row end -->
    <div class="form-group">

    <form action="editcpu_admin.php" onsubmit="return funcion()" name="formulario" id="formulario" method="POST">
    <div class="form-group">
      <label for="nombre">Marca del CPU:</label>
      <select class="form-control" value="<?php echo $b['marca'];?>" name="marca" id="marca">
        <?php
          $query = $e ->marcacpu1();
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
      <label for="nombre">Tamaño del procesador:</label>
      <input type="text" class="form-control" name="proc" id="proc" value="<?php echo $b['proce'];?>">
      <span class="text-danger"><?php echo $error_nombre; ?></span>
    </div>
    <div class="form-group">
      <label for="nombre">Capacidad de memoria:</label>
      <input type="text" class="form-control" name="memo" id="memo" value="<?php echo $b['memo'];?>">
      <span class="text-danger"><?php echo $error_nombre; ?></span>
    </div>
    <div class="form-group">
    <label for="">Sistema Operativo</label>
      <select class="form-control"   value="<?php echo $b['windows1'];?>" name="windows" id="windows">
                     <?php
                         $query = $h ->windows1();
                         foreach ($query as $fila) 
                         {
                            if ($b['windows1'] == $fila['id']) 
                            {
                              $cond = "selected=selected";
                            }
                            else 
                            {
                              $cond = "";  
                            }
                            echo "<option value='".$fila['id']."'$cond>" . $fila['nombre_windows']."</option>";
                         }
                     ?>
            </select>
            
    </div>
    <div class="form-group">
      <label for="nombre">Dirección IP:</label>
      <input type="text" class="form-control" name="ip" id="ip" maxlength=50 value="<?php echo $b['ip'];?>">
      <span class="text-danger"><?php echo $error_nombre; ?></span>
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
<input type="text" class="form-control" maxlength=10 value="<?php echo $b['costo']; ?>" id="costo" name="costo" onkeypress="return isNumberKey(event)" >
                            </div>
    <div class="form-group">
    <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
    <center> <input name="actualizar" type="submit"  class="btn btn-primary"  value="Actualizar"> </center>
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
     <!-- Template custom -->
     <script src="js/script.js"></script>
     <script src="https://cdn.rawgit.com/harvesthq/chosen/gh-pages/chosen.jquery.min.js"></script>
<link href="https://cdn.rawgit.com/harvesthq/chosen/gh-pages/chosen.min.css" rel="stylesheet"/>
     </div><!-- Body inner end -->
     </body>
   
     </html>