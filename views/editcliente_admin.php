<?php
include "../bd/actualizar_cliente.php";
$a = new actualizar_cliente();
include "../bd/sesion.php";
include "../bd/consulta_cliente.php";

$d = new sesion();
$t = $d->sesion();
$g = new consulta_cliente();

$error_nombre = '';
$b = [];

$editId = $_GET['editId'] ?? $_POST['id'] ?? null;

if (!empty($editId)) {
    $resultado = $g->consulta_cliente($editId);
    if (is_array($resultado)) {
        $b = $resultado;
    }
}

if (isset($_POST['actualizar'])) {
    $nombre_modelo = trim($_POST["nombre_cliente"] ?? '');

    if (empty($nombre_modelo)) {
        $error_nombre = "<p>Ingrese el nombre del cliente</p>";
    } else if (strlen($nombre_modelo) < 2) {
        $error_nombre = "<p>El número de caracteres en el campo de nombre no puede ser menor a 2.</p>";
    } else if (strlen($nombre_modelo) > 100) {
        $error_nombre = "<p>El número de caracteres en el campo de nombre no puede ser mayor a 100.</p>";
    } else {
        $a->actualizar_cliente($_POST);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>Editar información del cliente - Ingeniería Grupo 4</title>
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">

  <!-- Favicon -->
  <link rel="icon" type="image/png" href="../images/logopal.png">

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

  <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/banner.png)">
    <div class="banner-text">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <div class="banner-heading">
              <h1 class="banner-title">Información del Cliente</h1>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <section id="main-container" class="main-container pb-4">
    <div class="container">

      <?php if (isset($_GET['error']) && $_GET['error'] == 'duplicado'): ?>
        <script>
          document.addEventListener("DOMContentLoaded", function() {
            swal("Error", "Ya existe otro cliente registrado con este mismo nombre.", "error");
          });
        </script>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>¡Atención!</strong> Ya existe otro cliente registrado con este mismo nombre.
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
      <?php endif; ?>

      <div class="row text-center">
        <div class="col-lg-12">
          <h3 class="section-sub-title">Editar información del cliente</h3>
        </div>
      </div>

      <div class="container">
        <form action="editcliente_admin.php?editId=<?php echo htmlspecialchars($editId); ?>" onsubmit="return validarCliente()" id="formulario" name="formulario" method="POST">

          <div class="form-group">
            <label for="nombre_cliente">Nombre del cliente:</label>
            <input type="text" class="form-control" name="nombre_cliente" id="nombre_cliente" value="<?php echo isset($b['cliente_ingresos']) ? htmlspecialchars($b['cliente_ingresos']) : ''; ?>">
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
  <script src="../js/validaciones_catalogo.js"></script>
</body>
</html>
