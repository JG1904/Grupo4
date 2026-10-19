
<?php
include "../bd/sesion.php";
$a = new sesion();
$b = $a->sesion();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- Basic Page Needs
   ================================================== -->
    <meta charset="utf-8">
    <title>Reportes de información de préstamos y ahorros por cobrar menores a 100 Bs. - CAPUCLA</title>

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
                            <h1 class="banner-title">Reportes</h1>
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
                    <h3 class="section-sub-title">Reporte de préstamos y ahorros por cobrar menores a 100 Bs. <br>
                      </h3>
                </div>
            </div>
            <!--/ Title row end -->
            <div class="container">
                <div class="row">
                    <div class="col-md-12 text-center">
                        <div class="row">
                            <div class="col">
                                <h2>Subir archivo .TXT</h2>
                                <form action="reportesahorro.php" method="post" target="_blank" enctype="multipart/form-data">
                                    <input class="btn btn-dark mb-2" type="file" name="userFiles[]" id="userFiles[]" accept=".txt" multiple required>
                                    <input type="submit" class="btn btn-danger mb-2" value="Convertir a PDF">
                                </form>
                                <script>
                                    document.getElementById('userFile').addEventListener('change', function() {
                                        var fileInput = this;
                                        var file = fileInput.files[0];
                                        var fileExtension = file.name.split('.').pop().toLowerCase();

                                        if (fileExtension !== "txt") {
                                            alert("Solo se permiten archivos .txt");
                                            fileInput.value = ""; // Clear the file input
                                        }
                                    });
                                </script>
                            </div>
                        </div>
                        </form>
                    </div>
                    <div class="col-md-12 text-center mt-5">
                        <span id="loaderFiltro"> </span>
                    </div>
                    <div class="table-responsive resultadoFiltro">
                   <!-- <center><a target = "_blank" href="https://pdfcandy.com/es/extract-text.html" class="btn btn-info">Conversor Online de PDF a TXT</a></center> -->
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
    <script>
        document.getElementById('userFiles').addEventListener('change', function() {
            var fileInput = this;
            var files = fileInput.files;

            // Create an array to store the names of the selected files
            var fileNames = [];

            // Loop through the selected files and store their names in the array
            for (var i = 0; i < files.length; i++) {
                fileNames.push(files[i].name);
            }

            // Check if there are any duplicate file names
            var duplicateFileNames = fileNames.filter(function(value, index, self) {
                return self.indexOf(value) !== index;
            });

            // If there are duplicate file names, show an alert and clear the file input
            if (duplicateFileNames.length > 0) {
                alert("You cannot upload the same file twice.");
                fileInput.value = ""; // Clear the file input
            }
        });
    </script>
    <!-- Template custom -->
    <script src="../js/script.js"></script>
    </div><!-- Body inner end -->
</body>

</html>