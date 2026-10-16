<?php
include "../bd/insertar_info.php";
include "../bd/sesion.php";
include "../bd/estado.php";
$a =  new insertar_info();
$d = new sesion();
$b = $d->sesion();
$f = new estado();
if (isset($_POST['registrar'])) {
        $ciudad = $a->insertar_info();
    
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- Basic Page Needs
   ================================================== -->
    <meta charset="utf-8">
    <title>Añadir información de nómina (Retenciones) - CAPUCLA</title>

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
    <script type="text/javascript" src="../js/filtro_videobeam.js"></script>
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
    </div><!-- Banner area end -->
    <section id="main-container" class="main-container pb-4">
        <div class="container">
            <div class="row text-center">
                <div class="col-lg-12">
                    <h3 class="section-sub-title">Registrar información <br>
                        de nóminas (Retenciones)</h3>
                </div>
            </div>
            <!--/ Title row end -->
            <div class="container">
            <?php
    if (isset($_GET['msg1']) == "insert") {
      echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
             La información registrada ya fue agregada previamente en la Base de Datos
            </div>";
      } 
        ?>
                <div class="row">
                    <div class="col-md-12 text-center">
                        <div class="row">
                            <div class="col">
                                <h2>Subir archivo .DVR</h2>
                                <form action="addinfo_admin.php" method="post" method="POST" enctype="multipart/form-data">
                                <input class="btn btn-dark mb-2" type="file" name="userFiles[]" id="userFiles[]" accept=".dvr" multiple required onchange="leerArchivo(event)">

                                    <input type="submit" name="registrar"class="btn btn-danger mb-2" value="Registrar">
                                </form>
                                <script>
function leerArchivo(event) {
  var fileInput = event.target;
  var file = fileInput.files[0];
  var fileExtension = file.name.split('.').pop().toLowerCase();

  if (fileExtension !== "dvr") {
    alert("Solo se permiten archivos .dvr");
    fileInput.value = ""; // Clear the file input
  } else {
    var previewTableBody = document.getElementById('previewTableBody');
    previewTableBody.innerHTML = ''; // Clear the preview table

    var fileReader = new FileReader();
    fileReader.onload = function(event) {
      var fileContents = event.target.result;
      var lines = fileContents.split("\n");

      for (var i = 0; i < lines.length; i++) {
        var line = lines[i];
        var previewRow = document.createElement('tr');

        if (i % 2 == 0) {
          var cedulaCell = document.createElement('td');
          cedulaCell.textContent = substr(line, 14, 8);
          previewRow.appendChild(cedulaCell);

          var montoCell = document.createElement('td');
          montoCell.textContent = intval(substr(line, 64, 4)) + ' Bs.';
          previewRow.appendChild(montoCell);

          var fechaCell = document.createElement('td');
          fechaCell.textContent = date('d-m-Y', strtotime(substr(line, 49, 8)));
          previewRow.appendChild(fechaCell);
        } else {
          var nombreCell = document.createElement('td');
          nombreCell.textContent = substr(line, 30, 50);
          previewRow.appendChild(nombreCell);

          var rifCell = document.createElement('td');
          rifCell.textContent = substr(line, 4, 10);
          previewRow.appendChild(rifCell);

          var bancoCell = document.createElement('td');
          bancoCell.textContent = substr(line, 23, 30);
          previewRow.appendChild(bancoCell);

          var condCell = document.createElement('td');
          condCell.textContent = substr(line, 78, 28);
          previewRow.appendChild(condCell);
        }

        previewTableBody.appendChild(previewRow);
      }
    };

    fileReader.readAsText(file);
  }
}
</script>
                            </div>
                        </div>
                        </form>
                    </div>
                    <div class="col-md-12 text-center mt-5">
                        <span id="loaderFiltro"> </span>
                    </div>
                    <div class="table-responsive resultadoFiltro">

                    </div><!-- Container end -->
    </section><!-- Main container end -->
    <br>
    <br>
    <div class="table-responsive previewTable">
  <table class="table table-striped mt32 customers-list" id="previewTable">
    <thead>
      <tr>
        <th>Cédula</th>
        <th>Nombre</th>
        <th>Monto</th>
        <th>Condición</th>
        <th>Fecha</th>
      </tr>
    </thead>
    <tbody id="previewTableBody">
    </tbody>
  </table>
</div>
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