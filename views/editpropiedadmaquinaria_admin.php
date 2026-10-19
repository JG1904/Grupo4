<?php
include "../bd/actualizar_propiedadmaquinaria.php";
$a = new actualizar_propiedadmaquinaria();
include "../bd/sesion.php";
include "../bd/consulta_propiedadmaquinaria.php";

$d = new sesion();
$t = $d->sesion();
$g = new consulta_propiedadmaquinaria();

$error_nombre = '';
$b = []; 

$editId = $_GET['editId'] ?? $_POST['id'] ?? null;

if (!empty($editId)) {
    $resultado = $g->consulta_propiedadmaquinaria($editId);
    if (is_array($resultado)) {
        $b = $resultado;
    }
}

if (isset($_POST['actualizar'])) {
    $nombre_propiedad = trim($_POST["propiedad_maquinaria"] ?? '');

    if (empty($nombre_propiedad)) {
        $error_nombre = "<p>Ingrese el nombre de la propiedad de la maquinaria</p>";
    } else if (strlen($nombre_propiedad) < 2) {
        $error_nombre = "<p>El número de caracteres en el campo de nombre de propiedad no puede ser menor a 2.</p>";
    } else if (strlen($nombre_propiedad) > 100) {
        $error_nombre = "<p>El número de caracteres en el campo de nombre de propiedad no puede ser mayor a 100.</p>";
    } else {
        $a->actualizar_propiedadmaquinaria($_POST);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>Editar empresa propietaria de maquinaria - Ingeniería Grupo 4</title>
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
              <h1 class="banner-title">Empresas Propietarias de Maquinaria</h1>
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
            swal("Error", "Ya existe otra empresa propietaria registrada con este mismo nombre.", "error");
          });
        </script>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>¡Atención!</strong> Ya existe otra empresa propietaria registrada con este mismo nombre.
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
    <?php endif; ?>
=======
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
      <div class="row text-center">
        <div class="col-lg-12">
          <h3 class="section-sub-title">Editar información de empresa propietaria de maquinaria</h3>
        </div>
      </div>

      <div class="container">
        <form action="editpropiedadmaquinaria_admin.php?editId=<?php echo htmlspecialchars($editId); ?>" onsubmit="return funcion()" id="formulario" name="formulario" method="POST">
          
          <div class="form-group">
            <label for="propiedad_maquinaria">Nombre de empresa propietaria de maquinaria:</label>
            <input type="text" class="form-control" name="propiedad_maquinaria" id="propiedad_maquinaria" value="<?php echo isset($b['propiedad_maquinaria']) ? htmlspecialchars($b['propiedad_maquinaria']) : ''; ?>">
<<<<<<< HEAD
            <span class="text-danger"><?php echo $error_nombre; ?></span>
=======
            <span class="text-danger"><?php echo $error_propiedad; ?></span>
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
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
</html>
