<?php
           include "../bd/sesion.php";
           include "../bd/oficinas.php";
           $a = new sesion();
           $b = $a->sesion(); 
           $c = new oficinas();
      ?>

   <!DOCTYPE html>
   <html lang="en">
   <head>
   
     <!-- Basic Page Needs
   ================================================== -->
     <meta charset="utf-8">
     <title>Listado de oficinas - CAPUCLA</title>
   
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
     <script type="text/javascript" src="../js/sorttable.js"></script>
     <script type="text/javascript" src="../js/myinput.js"></script>
     <script type="text/javascript" src="../js/filtrofecha1.js"></script>

     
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
           <h3 class="section-sub-title">Oficinas de CAPUCLA </h3>       
         </div>
       </div>
       <?php
    if (isset($_GET['msg1']) == "insert") {
      echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Información de oficina agregada exitosamente
            </div>";
      } 
    if (isset($_GET['msg2']) == "update") {
      echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Información de oficina actualizada exitosamente
            </div>";
    }
    if (isset($_GET['msg3']) == "update") {
      echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Oficina ya existente. Solo se actualizó el número, el estado y/o el número de personal
            </div>";
    }
    if (isset($_GET['msg4']) == "update") {
      echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Número de oficina ya existente. Solo se actualizó el nombre, el estado y/o el número de personal
            </div>";
    }
    if (isset($_GET['msg5']) == "update") {
      echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Número y nombre de oficina ya existentes. Solo se actualizó el estado y/o el número de personal
            </div>";
    }
        
        ?>
       <!--/ Title row end -->
        <br>
        <div class="container">
            <div class="row">
              <div class="col-md-12 text-center">
                <form action="reportes1.php" method="post" accept-charset="utf-8">
                  <div class="row">
                    <div class="col">
                      
                    <div class="col">
                      <a href="addoficinas_admin.php" class="btn btn-primary" style="float:right;">Añadir información de oficina</a>
                      
                    </div>
                  </div>
                </form>
              </div>
              <div class="col-md-12 text-center mt-5">     
                <span id="loaderFiltro">  </span>
              </div>
              <input type = "text" class="form-control search-input" data-table="customers-list" id = "myInput" placeholder="Ingrese el nombre de la oficina">
              
              
            <div class="table-responsive resultadoFiltro">
  <table class="table table-striped mt32 customers-list" id="myTable">
    <thead>
    <tr>
        <th onclick="sortTable(0)">Nª de oficina</th>
        <th onclick="sortTable(1)">Nombre de oficina </th>
        <th onclick="sortTable(2)">Nª de personal de oficina</th>
        <th onclick="sortTable(3)">Estado de oficina</th>
        <th>Acción</th>
      </tr>
    </thead>
    <tbody>
      <?php 
      
          $deliverys = $c->oficinas();
          if (is_array($deliverys) || is_object($deliverys)) 
          foreach ($deliverys as $delivery) {
        ?>
        <tr>
         <td><?php echo $delivery['numero'] ?></td>
         <td><?php echo $delivery['nombre'] ?></td>
         <td><?php echo $delivery['personal'] ?></td>
         <td><?php echo $delivery['estado'] ?></td>
          <td>
            <a href="editoficina_admin.php?editId=<?php echo $delivery['id'];?>" style="color:green">
              <i class="fas fa-edit" title ="Editar" aria-hidden="true"></i></a>
          </td>
        </tr>
        <?php } ?>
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
     <!-- shuffle v-->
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