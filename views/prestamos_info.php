<?php
           include "../bd/sesion.php";
           include "../bd/prestamos_info.php";
           $a = new sesion();
           $b = $a->sesion(); 
           $c = new prestamos_info();
      ?>

   <!DOCTYPE html>
   <html lang="en">
   <head>
   
     <!-- Basic Page Needs
   ================================================== -->
     <meta charset="utf-8">
     <title>Listado de información de cuotas de ahorros y prestamos pendientes por cobrar - CAPUCLA</title>
   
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

     <script src="https://cdn.jsdelivr.net/npm/jquery.pjax@2.0.1/jquery.pjax.min.js"></script>
 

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
            <h1 class="banner-title">Nóminas</h1>
          
          </div>
      </div><!-- Col end -->
    </div><!-- Row end -->
</div><!-- Container end -->
</div><!-- Banner text end -->
</div><!-- Banner area end --> <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.pjax/2.0.1/jquery.pjax.min.js"></script>
<script>
  $(document).pjax('a.page-link', '#main-container', {
    container: '#main-container',
    fragment: '#main-container',
    scrollTo: false,
    timeout: 2500
  });

  $(document).on('pjax:send', function() {
    // show loading indicator
    $('#loaderFiltro').show();
  });

  $(document).on('pjax:complete', function() {
    // initialize Webflow interactions
    Webflow.require('ix2').init();

    // hide loading indicator
    $('#loaderFiltro').hide();

    // reinitialize pagination
    $('.page-link').click(function(event) {
      event.preventDefault();

      $(this).tab('show');
    });
  });

  $(document).on('pjax:timeout', function() {
    // show error message
    $('#loaderFiltro').text('An error occurred while loading the page. Please try again.');
  });
</script>

   <section id="main-container" class="main-container pb-4 seamless-replace">
     <div class="container">
       <div class="row text-center">
         <div class="col-lg-12">
           <h3 class="section-sub-title">Información de cuotas de ahorros y prestamos pendientes por cobrar </h3>       
         </div>
       </div>
       <?php
    if (isset($_GET['msg1']) == "insert") {
      echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Información de cuotas de ahorros y prestamos pendientes por cobrar agregada exitosamente
            </div>";
      } 
    if (isset($_GET['msg2']) == "update") {
      echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Información de cuotas de ahorros y prestamos pendientes por cobrar actualizada exitosamente
            </div>";
    }
    if (isset($_GET['msg3']) == "warning") {
      echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              La marca de mikrotik ya fue agregada previamente
            </div>";
    }

    if (isset($_GET['msg4']) == "update") {
      echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              El número de serie ingresado ya está asociado con una marca previamente registrada. Se actualizaron el estado, la oficina y/o el costo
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
                      <a href="prestamos.php" class="btn btn-primary" style="float:right;">Añadir información de cuotas de ahorros y prestamos pendientes por cobrar</a>
                      
                    </div>
                  </div>
                </form>
              </div>
              <div class="col-md-12 text-center mt-5">     
                <span id="loaderFiltro">  </span>
              </div>
              <input type = "text" class="form-control search-input" data-table="customers-list" id = "myInput" placeholder="Ingrese el nombre del usuario que desee consultar">
              
              
            <div class="table-responsive resultadoFiltro">
              <br>
              <table class="table table-striped mt32 customers-list" id="myTable">
  <thead>
    <tr>
      <th onclick="sortTable(0)">Cédula </th>
      <th onclick="sortTable(1)">Nombre</th>
      <th onclick="sortTable(2)">Total afiliado</th>
      <th onclick="sortTable(3)">Fecha</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $deliverys = $c->prestamos_info();
    $entries_per_page = 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $start = ($page - 1) * $entries_per_page;
    $total_pages = ceil(count($deliverys) / $entries_per_page);

    $deliverys_page = array_slice($deliverys, $start, $entries_per_page);
    foreach ($deliverys_page as $delivery) {
    ?>
    <tr>
      <td><?php echo htmlspecialchars($delivery['cedula']) ?></td>
      <td><?php echo htmlspecialchars($delivery['nombre']) ?></td>
      <td><?php echo htmlspecialchars($delivery['totalafiliado'] . ' Bs.') ?></td>
      <td><?php echo htmlspecialchars($delivery['fecha']) ?></td>
    </tr>
    <?php } ?>
  </tbody>
</table>
<?php
if ($page > 3) {
  $start = $page - 2;
} else {
  $start = 1;
}

$end = $start + 4;

if ($end > $total_pages) {
  $end = $total_pages;
  $start = $end - 4;
}

if ($start <= 1) {
  $start = 1;
}
?>
<div name ="pagination" id="page-container">
<div name ="pagination" class="pagination">


  <?php if ($page > 3): ?>
    <a href="?page=1">1</a>
  <?php endif; ?>



  <?php for ($i = $start; $i <= $end; $i++): ?>
    <a href="?page=<?= $i ?>" class="<?= $i == $page ? 'active' : ''; ?>"><?= $i ?></a>
  <?php endfor; ?>



  <?php if ($page < $total_pages - 2): ?>
    <a href="?page=<?= $total_pages ?>"><?= $total_pages ?></a>
  <?php endif; ?>


</div>
</div>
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