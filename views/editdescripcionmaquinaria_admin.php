<?php
include "../bd/actualizar_descripcionmaquinaria.php";
$a = new actualizar_descripcionmaquinaria();
include "../bd/sesion.php";
include "../bd/consulta_descripcionmaquinaria.php";

$d = new sesion();
$t = $d->sesion();
$g = new consulta_descripcionmaquinaria();

$error_nombre = '';
$b = []; 

$editId = $_GET['editId'] ?? $_POST['id'] ?? null;

if (!empty($editId)) {
    $resultado = $g->consulta_descripcionmaquinaria($editId);
    if (is_array($resultado)) {
        $b = $resultado;
    }
}

if (isset($_POST['actualizar'])) {
    $nombre_modelo = trim($_POST["descripcion_maquinaria"] ?? '');

    if (empty($nombre_modelo)) {
        $error_nombre = "<p>Ingrese la clasificación de la maquinaria</p>";
    } else if (strlen($nombre_modelo) < 2) {
        $error_nombre = "<p>El número de caracteres en el campo de clasificación no puede ser menor a 2.</p>";
    } else if (strlen($nombre_modelo) > 100) {
        $error_nombre = "<p>El número de caracteres en el campo de clasificación no puede ser mayor a 100.</p>";
    } else {
        $a->actualizar_descripcionmaquinaria($_POST);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>Editar clasificación de maquinaria - Ingeniería Grupo 4</title>
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">

  <!-- Favicon -->
<<<<<<< HEAD
  <link rel="icon" type="image/png" href="../images/logopal.png">
=======
  <link rel="icon" type="image/png" href="../images/logopal.jpg">
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf

  <!-- CSS -->
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../plugins/animate-css/animate.css">
  <link rel="stylesheet" href="../plugins/slick/slick.css">
  <link rel="stylesheet" href="../plugins/slick/slick-theme.css">
  <link rel="stylesheet" href="../plugins/colorbox/colorbox.css">
  <link rel="stylesheet" href="../css/style.css">

  <script src="../js/sweetalert.js"></script>
  <script type="text/javascript" src="../js/formulariomarca.js"></script>
</head>

<body>

  <?php include 'header.php'; ?>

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
              <h1 class="banner-title">Clasificación de Maquinaria</h1>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <section id="main-container" class="main-container pb-4">
    <div class="container">
<<<<<<< HEAD
      
      <?php if (isset($_GET['error']) && $_GET['error'] == 'duplicado'): ?>
        <script>
          document.addEventListener("DOMContentLoaded", function() {
            swal("Error", "Ya existe otra clasificación registrada con este mismo nombre.", "error");
          });
        </script>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>¡Atención!</strong> Ya existe otra clasificación registrada con este mismo nombre.
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
      <?php endif; ?>

=======
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
      <div class="row text-center">
        <div class="col-lg-12">
          <h3 class="section-sub-title">Editar información de clasificación de maquinaria</h3>
        </div>
      </div>

      <div class="container">
        <form action="editdescripcionmaquinaria_admin.php?editId=<?php echo htmlspecialchars($editId); ?>" onsubmit="return funcion()" id="formulario" name="formulario" method="POST">
          
          <div class="form-group">
            <label for="descripcion_maquinaria">Nombre de clasificación de maquinaria:</label>
            <input type="text" class="form-control" name="descripcion_maquinaria" id="descripcion_maquinaria" value="<?php echo isset($b['descripcion_maquinaria']) ? htmlspecialchars($b['descripcion_maquinaria']) : ''; ?>">
            <span class="text-danger"><?php echo $error_nombre; ?></span>
          </div>
          
          <div class="form-group">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($editId); ?>">
            <center>
              <input name="actualizar" type="submit" class="btn btn-primary" value="Actualizar">
            </center>
          </div>

        </form>
      </div>
    </div>
  </section>

  <br><br>
  <?php include('footer.php'); ?>

  <!-- Javascript Files -->
  <script src="../plugins/jQuery/jquery.min.js"></script>
  <script src="../plugins/bootstrap/bootstrap.min.js" defer></script>
  <script src="../plugins/slick/slick.min.js"></script>
  <script src="../plugins/slick/slick-animation.min.js"></script>
  <script src="../plugins/colorbox/jquery.colorbox.js"></script>
  <script src="../plugins/shuffle/shuffle.min.js" defer></script>
  <script src="../js/script.js"></script>

</body>
<<<<<<< HEAD
</html>
=======
</html>
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
