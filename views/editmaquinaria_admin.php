<?php
include "../bd/actualizar_maquinaria.php";
include "../bd/descripcionmaquinaria.php";
include "../bd/modelomaquinaria.php";
include "../bd/marcamaquinaria.php";
include "../bd/propiedadmaquinaria.php";
include "../bd/estado.php";
include "../bd/sesion.php";

$session = new sesion();
$session->sesion();

$updater = new actualizar_maquinaria();
$editId = trim($_GET['editId'] ?? $_POST['id'] ?? '');
$machinery = $editId !== '' ? $updater->obtener_maquinaria($editId) : null;

if (isset($_POST['actualizar'])) {
  $updater->actualizar_maquinaria($_POST);
}

$messages = array(
  'required' => 'Completa los campos obligatorios antes de guardar.',
  'duplicate' => 'Ya existe una maquinaria con esa clasificación y ese serial de motor.',
  'photo_upload' => 'No se pudo subir la foto. Inténtalo nuevamente.',
  'photo_size' => 'La foto supera el tamaño máximo permitido de 5 MB.',
  'photo_type' => 'El archivo debe ser una imagen JPG, PNG o WEBP.',
  'save' => 'No se pudo actualizar la maquinaria. Revisa los datos e inténtalo nuevamente.'
);
$messageCode = $_GET['msg'] ?? '';

if ($machinery !== null) {
  $descriptions = (new descripcionmaquinaria())->descripcionmaquinaria();
  $models = (new modelomaquinaria())->modelomaquinaria();
  $brands = (new marcamaquinaria())->marcamaquinaria();
  $owners = (new propiedadmaquinaria())->propiedadmaquinaria();
  $statuses = (new estado())->estado();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Editar maquinaria - Ingeniería Grupo 4</title>
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
<<<<<<< HEAD
  <link rel="icon" type="image/png" href="../images/logopal.png">
=======
  <link rel="icon" type="image/png" href="../images/logopal.jpg">
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../plugins/animate-css/animate.css">
  <link rel="stylesheet" href="../plugins/slick/slick.css">
  <link rel="stylesheet" href="../plugins/slick/slick-theme.css">
  <link rel="stylesheet" href="../plugins/colorbox/colorbox.css">
  <link rel="stylesheet" href="../css/style.css">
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
              <h1 class="banner-title">Editar maquinaria</h1>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <section id="main-container" class="main-container pb-4">
    <div class="container">
      <div class="row text-center">
        <div class="col-lg-12">
          <h3 class="section-sub-title">Actualizar información de maquinaria</h3>
        </div>
      </div>

      <?php if ($machinery === null) { ?>
        <div class="alert alert-danger" role="alert">No se encontró la maquinaria solicitada.</div>
        <a href="maquinaria_admin.php" class="btn btn-secondary">Volver al listado</a>
      <?php } else { ?>
        <?php if (isset($messages[$messageCode])) { ?>
          <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($messages[$messageCode], ENT_QUOTES, 'UTF-8'); ?></div>
        <?php } ?>

        <form action="editmaquinaria_admin.php?editId=<?php echo rawurlencode($editId); ?>" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($editId, ENT_QUOTES, 'UTF-8'); ?>">

          <div class="form-group">
            <label for="descripcion">Clasificación de la maquinaria:</label>
            <select class="form-control" id="descripcion" name="descripcion" required>
              <option value="">Seleccione</option>
              <?php foreach ($descriptions as $option) { ?>
                <option value="<?php echo htmlspecialchars($option['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo (string) $machinery['id_descripcion'] === (string) $option['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($option['descripcion_maquinaria'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
              <?php } ?>
            </select>
          </div>

          <div class="form-group">
            <label for="modelo">Modelo de la maquinaria:</label>
            <select class="form-control" id="modelo" name="modelo" required>
              <option value="">Seleccione</option>
              <?php foreach ($models as $option) { ?>
                <option value="<?php echo htmlspecialchars($option['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo (string) $machinery['id_modelo'] === (string) $option['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($option['modelo_maquinaria'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
              <?php } ?>
            </select>
          </div>

          <div class="form-group">
            <label for="marca">Marca de la maquinaria:</label>
            <select class="form-control" id="marca" name="marca" required>
              <option value="">Seleccione</option>
              <?php foreach ($brands as $option) { ?>
                <option value="<?php echo htmlspecialchars($option['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo (string) $machinery['id_marca'] === (string) $option['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($option['marca_maquinaria'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
              <?php } ?>
            </select>
          </div>

          <div class="form-group">
            <label for="serial_motor">Serial de motor:</label>
            <input type="text" class="form-control" id="serial_motor" name="serial_motor" maxlength="50" value="<?php echo htmlspecialchars($machinery['serial_motor'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
          </div>

          <div class="form-group">
            <label for="serial_chasis">Serial de chasis:</label>
            <input type="text" class="form-control" id="serial_chasis" name="serial_chasis" maxlength="50" value="<?php echo htmlspecialchars($machinery['serial_chasis'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
          </div>

          <div class="form-group">
            <label for="placa">Placa:</label>
            <input type="text" class="form-control" id="placa" name="placa" maxlength="50" value="<?php echo htmlspecialchars($machinery['placa'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
          </div>

          <div class="form-group">
            <label for="propietario">Empresa propietaria:</label>
            <select class="form-control" id="propietario" name="propietario" required>
              <option value="">Seleccione</option>
              <?php foreach ($owners as $option) { ?>
                <option value="<?php echo htmlspecialchars($option['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo (string) $machinery['id_propiedad'] === (string) $option['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($option['propiedad_maquinaria'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
              <?php } ?>
            </select>
          </div>

          <div class="form-group">
            <label for="operativa">Estatus de operatividad:</label>
            <select class="form-control" id="operativa" name="operativa" required>
              <option value="">Seleccione</option>
              <?php foreach ($statuses as $option) { ?>
                <option value="<?php echo htmlspecialchars($option['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo (string) $machinery['operativa'] === (string) $option['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($option['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
              <?php } ?>
            </select>
          </div>

          <div class="form-group">
            <label for="foto">Cambiar foto (opcional):</label>
            <input type="file" class="form-control" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
            <small class="form-text text-muted">Formatos JPG, PNG o WEBP; máximo 5 MB. Si no seleccionas otra foto, se conservará la actual.</small>
            <?php if (!empty($machinery['foto'])) { ?>
              <img id="foto-preview" src="<?php echo htmlspecialchars($machinery['foto'], ENT_QUOTES, 'UTF-8'); ?>" alt="Foto actual de la maquinaria" style="display:block; max-width:100%; max-height:280px; margin-top:12px; border-radius:8px;">
            <?php } else { ?>
              <img id="foto-preview" alt="Vista previa de la nueva foto" style="display:none; max-width:100%; max-height:280px; margin-top:12px; border-radius:8px;">
            <?php } ?>
          </div>

          <div class="form-group text-center">
            <button type="submit" name="actualizar" class="btn btn-primary">Actualizar maquinaria</button>
            <a href="maquinaria_admin.php" class="btn btn-secondary">Cancelar</a>
          </div>
        </form>
      <?php } ?>
    </div>
  </section>

  <?php include 'footer.php'; ?>

  <script src="../plugins/jQuery/jquery.min.js"></script>
  <script src="../plugins/bootstrap/bootstrap.min.js" defer></script>
  <script src="../plugins/slick/slick.min.js"></script>
  <script src="../plugins/slick/slick-animation.min.js"></script>
  <script src="../plugins/colorbox/jquery.colorbox.js"></script>
  <script src="../plugins/shuffle/shuffle.min.js" defer></script>
  <script src="../js/script.js"></script>
  <script>
    var photoInput = document.getElementById('foto');
    if (photoInput) {
      photoInput.addEventListener('change', function () {
        var preview = document.getElementById('foto-preview');
        if (this.files && this.files[0]) {
          preview.src = URL.createObjectURL(this.files[0]);
          preview.style.display = 'block';
        }
      });
    }
  </script>
</body>
</html>
