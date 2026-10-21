<?php
include "../bd/sesion.php";
include "../bd/tipodeduccion.php";
$a = new sesion();
$b = $a->sesion();
$c = new tipodeduccion();
?>

<!DOCTYPE html>
<html lang="en">

<head>

  <!-- Basic Page Needs
   ================================================== -->
  <meta charset="utf-8">
  <title>Listado de tipos de deducciones registradas - Ingeniería Grupo 4</title>

  <!-- Mobile Specific Metas
   ================================================== -->
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="description" content="Construction Html5 Template">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
  <meta name=author content="Themefisher">
  <meta name=generator content="Themefisher Constra HTML Template v1.0">

  <!-- Favicon
   ================================================== -->
  <link rel="icon" type="image/png" href="../images/logopal.png">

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
  <link rel="stylesheet" href="../css/style.css?v=<?php echo filemtime(dirname(__DIR__) . '/css/style.css'); ?>">
  <script type="text/javascript" src="../js/sorttable.js"></script>
  <script type="text/javascript" src="../js/myinput.js"></script>
  <script type="text/javascript" src="../js/input.js"></script>

</head>

<body>

  <?php
  include 'header.php';
  ?>
  <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/banner.png)">
    <div class="banner-text">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <div class="banner-heading">
              <h1 class="banner-title">Listado de tipos de deducciones registradas</h1>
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
          <h3 class="section-sub-title">Tipos de deducciones registradas</h3>
        </div>
      </div>

      <?php
      if (isset($_GET['msg1']) == "insert") {
        echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
             Tipo de deducción agregado exitosamente
            </div>";
      }
      if (isset($_GET['msg2']) == "update") {
        echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Información de tipo de deducción actualizada exitosamente
            </div>";
      }
      if (isset($_GET['msg3']) == "warning") {
        echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              El tipo de deducción ya fue agregado previamente
            </div>";
      }
      ?>

      <!--/ Title row end -->
      <h2>
        <a href="addtipodeduccion_admin.php" class="btn btn-primary" style="float:right;">Añadir tipo de deducción</a>
      </h2>
      <br>
      <br>
      <input type="text" class="form-control search-input" data-table="customers-list" id="myInput" name="myInput" placeholder="Ingrese el nombre del tipo de deducción">
      <br>
      <div class="table-responsive category-records-table">
      <table class="table table-striped mt32 customers-list" id="myTable">
        <thead>
          <tr>
            <!-- <th onclick="sortTable(0)">N°</th> -->
            <th onclick="sortTable(1)">Nombre del tipo de deducción</th>
            <th onclick="sortTable(2)">Estado</th>
            <th onclick="sortTable(3)">Aplica para Obra Pública</th>
            <th>Acción</th>
          </tr>
        </thead>
        <tbody>
        <?php 
        $i = 1;
        $pruebas = $c->tipodeduccion();
        if (is_array($pruebas) || is_object($pruebas))
          foreach ($pruebas as $prueba) {
        ?>
          <tr>
              <!-- <td><?php echo $i++; ?></td> -->
              <td><?php echo htmlspecialchars($prueba['tipo_deduccion']); ?></td>

              <td>
                <?php 
                  echo ($prueba['activo'] == 't' || $prueba['activo'] == 1) ? 'Activo' : 'Inactivo'; 
                ?>
              </td>

              <td>
                <?php 
                  echo ($prueba['aplica_publico'] == 't' || $prueba['aplica_publico'] == 1) ? 'Sí' : 'No'; 
                ?>
              </td>

              <td>
                <a href="edittipodeduccion_admin.php?editId=<?php echo $prueba['id']; ?>" style="color:green">
                  <i class="fas fa-edit" title="Editar" aria-hidden="true"></i></a>
              </td>
          </tr>
        <?php } ?>
    </tbody>
      </table>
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