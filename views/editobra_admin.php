<?php
include "../bd/actualizar_obra.php";
include "../bd/cliente.php";
include "../bd/sesion.php";
include "../bd/obra_modulos.php";
$session = new sesion();
$session->sesion();

$updater = new actualizar_obra();
$editId = trim($_GET['editId'] ?? $_POST['id'] ?? '');
$obra = $editId !== '' ? $updater->obtener_obra($editId) : null;

$versionesObra = $obra !== null ? $updater->obtener_versiones_obra($editId) : array();
$versionObraId = '';
$versionObraNombre = '';

$versionSolicitada = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['version_id']) && is_string($_POST['version_id'])) {
  $versionSolicitada = trim($_POST['version_id']);
} elseif (isset($_GET['versionId']) && is_string($_GET['versionId'])) {
  $versionSolicitada = trim($_GET['versionId']);
}

$versionActiva = null;
foreach ($versionesObra as $version) {
  if (($versionSolicitada !== '' && (string) $version['id'] === $versionSolicitada) ||
      ($versionSolicitada === '' && $version['es_original'] === 't')) {
    $versionObraId = (string) $version['id'];
    $versionObraNombre = $version['nombre'];
    $versionActiva = $version;
    break;
  }
}

if ($versionActiva === null && !empty($versionesObra)) {
  $versionActiva = $versionesObra[0];
  $versionObraId = (string) $versionActiva['id'];
  $versionObraNombre = $versionActiva['nombre'];
}

$esAddendum = ($versionActiva !== null && ($versionActiva['es_original'] === 'f' || $versionActiva['es_original'] === false));

if (isset($_POST['actualizar'])) {
  $updater->actualizar_obra($_POST);
} elseif (isset($_POST['crear_addendum_obra'])) {
  $nombreAddendum = trim($_POST['nombre_addendum'] ?? '');
  $resultadoVersion = $updater->crear_addendum_obra($editId, $nombreAddendum, $versionObraId);

  if (ctype_digit((string) $resultadoVersion)) {
    header("Location: editobra_admin.php?editId=" . rawurlencode($editId) . "&versionId=" . rawurlencode((string) $resultadoVersion) . "&msg=success#seccion-addendums");
    exit();
  }

  $messageCode = $resultadoVersion;
}

$messages = array(
  'required' => 'Completa los campos obligatorios antes de guardar.',
  'success' => 'Addendum creado y registrado correctamente. Ahora puedes editar sus montos y fecha.',
  'updated' => 'Información actualizada correctamente.',
  'invalid' => 'Revisa los datos ingresados; alguno no tiene un formato válido.',
  'version_exists' => 'Ya existe un addendum con ese nombre en esta obra.',
  'version_invalid' => 'Ingresa un nombre válido para el addendum.',
  'duplicate' => 'Ya existe una obra con ese nombre.',
  'not_found' => 'No se encontró la obra solicitada.',
  'photo_upload' => 'No se pudo subir la foto. Inténtalo nuevamente.',
  'photo_size' => 'La foto supera el tamaño máximo permitido de 5 MB.',
  'photo_type' => 'El archivo debe ser una imagen JPG, PNG o WEBP.',
  'save' => 'No se pudo guardar la información. Revisa los datos e inténtalo nuevamente.'
);
$messageCode = $_GET['msg'] ?? ($messageCode ?? '');
$clients = $obra !== null ? (new cliente())->cliente() : array();
$formatAmount = function ($amount) {
  return str_replace('.', ',', (string) $amount);
};
$messageType = in_array($messageCode, array('success', 'updated'), true) ? 'success' : 'danger';

$fechaContratoValor = $esAddendum && !empty($versionActiva['fecha_contrato'])
  ? $versionActiva['fecha_contrato']
  : ($obra['fecha_contrato'] ?? '');

$montoGlobalValor = $esAddendum && isset($versionActiva['monto_global']) && $versionActiva['monto_global'] !== null
  ? $versionActiva['monto_global']
  : ($obra['monto_global'] ?? 0);

$tasaValor = $esAddendum && isset($versionActiva['tasa']) && $versionActiva['tasa'] !== null
  ? $versionActiva['tasa']
  : ($obra['tasa'] ?? 0);

$reconversionValor = (float) $montoGlobalValor * (float) $tasaValor;
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Editar obra - Ingeniería Grupo 4</title>
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
  <link rel="icon" type="image/png" href="../images/logopal.png">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../plugins/animate-css/animate.css">
  <link rel="stylesheet" href="../plugins/slick/slick.css">
  <link rel="stylesheet" href="../plugins/slick/slick-theme.css">
  <link rel="stylesheet" href="../plugins/colorbox/colorbox.css">
  <link rel="stylesheet" href="../css/style.css">
  <style>
    .obra-module-form { max-width: 820px; margin: 0 auto 36px; padding: 24px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; }
    .obra-projection-version-form { margin-bottom: 16px; }
    .obra-projection-version-form .form-group { margin-bottom: 12px; }
    .badge-addendum { font-size: 0.9rem; padding: 5px 10px; }
  </style>
</head>

<body>
  <?php include 'header.php'; ?>

  <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/banner.png)">
    <div class="banner-text">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <div class="banner-heading">
              <h1 class="banner-title">Editar obra</h1>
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
          <h3 class="section-sub-title">Actualizar información de obra</h3>
        </div>
      </div>

      <?php if ($obra === null) { ?>
        <div class="alert alert-danger" role="alert">No se encontró la obra solicitada.</div>
        <div class="text-center">
          <a href="obra_admin.php" class="btn btn-secondary">Volver al listado</a>
        </div>
      <?php } else { ?>
        <?php if (isset($messages[$messageCode])) { ?>
          <div class="alert alert-<?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>" role="alert">
            <?php echo htmlspecialchars($messages[$messageCode], ENT_QUOTES, 'UTF-8'); ?>
          </div>
        <?php } ?>

        <!-- Sección de gestión de versiones / addendums idéntica a los proyectados -->
        <section class="obra-module-form mb-4" id="seccion-addendums" aria-labelledby="version-obra-titulo">
          <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
            <h4 id="version-obra-titulo" class="mb-0"><i class="fas fa-file-contract text-primary" aria-hidden="true"></i> Versiones y Addendums del Contrato</h4>
            <span class="badge badge-<?php echo $esAddendum ? 'warning text-dark' : 'primary'; ?> badge-addendum">
              <?php echo $esAddendum ? 'Addéndum activo' : 'Contrato Original activo'; ?>
            </span>
          </div>
          <p class="text-muted">
            Versión activa en pantalla: <strong><?php echo htmlspecialchars($versionObraNombre, ENT_QUOTES, 'UTF-8'); ?></strong>.
            Selecciona una versión existente o crea un nuevo addendum para esta obra.
          </p>

          <div class="row">
            <div class="col-md-6 mb-3">
              <form class="obra-projection-version-form" method="GET" action="editobra_admin.php">
                <input type="hidden" name="editId" value="<?php echo htmlspecialchars($editId, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                  <label for="version_id"><strong>Seleccionar Versión / Addendum:</strong></label>
                  <select class="form-control" id="version_id" name="versionId" required>
                    <?php foreach ($versionesObra as $version) { ?>
                      <option value="<?php echo htmlspecialchars($version['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo (string) $version['id'] === $versionObraId ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($version['nombre'], ENT_QUOTES, 'UTF-8'); ?><?php echo $version['es_original'] === 't' ? ' (Original)' : ''; ?>
                      </option>
                    <?php } ?>
                  </select>
                </div>
                <button type="submit" class="btn btn-outline-primary"><i class="fas fa-eye" aria-hidden="true"></i> Cargar versión</button>
              </form>
            </div>

            <div class="col-md-6 mb-3">
              <form class="obra-projection-version-form" method="POST" action="editobra_admin.php?editId=<?php echo rawurlencode($editId); ?>&versionId=<?php echo rawurlencode($versionObraId); ?>">
                <div class="form-group">
                  <label for="nombre_addendum"><strong>Crear nuevo addendum:</strong></label>
                  <input class="form-control" type="text" id="nombre_addendum" name="nombre_addendum" maxlength="120" placeholder="Ej. Addendum 1" required>
                </div>
                <button type="submit" name="crear_addendum_obra" class="btn btn-success"><i class="fas fa-plus-circle" aria-hidden="true"></i> Crear y editar addendum</button>
              </form>
            </div>
          </div>
        </section>

        <!-- Formulario principal para actualizar datos de la obra -->
        <form action="editobra_admin.php?editId=<?php echo rawurlencode($editId); ?>&versionId=<?php echo rawurlencode($versionObraId); ?>" method="POST" enctype="multipart/form-data" class="obra-module-form">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($editId, ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="version_id" value="<?php echo htmlspecialchars($versionObraId, ENT_QUOTES, 'UTF-8'); ?>">

          <?php if ($esAddendum) { ?>
            <div class="alert alert-warning mb-3">
              <i class="fas fa-info-circle" aria-hidden="true"></i> <strong>Modificando valores de <?php echo htmlspecialchars($versionObraNombre, ENT_QUOTES, 'UTF-8'); ?>:</strong>
              Los cambios en <em>Fecha de contrato</em>, <em>Monto global</em> y <em>Tasa</em> se guardarán para este addendum. Los montos del contrato original se mantienen preservados.
            </div>
          <?php } else { ?>
            <div class="alert alert-light border mb-3">
              <i class="fas fa-file-signature text-primary" aria-hidden="true"></i> <strong>Modificando el Contrato Original</strong> de la obra.
            </div>
          <?php } ?>

          <div class="form-group">
            <label for="nombre">Nombre de la obra:</label>
            <input type="text" class="form-control" id="nombre" name="nombre" maxlength="150" value="<?php echo htmlspecialchars($obra['nombre'], ENT_QUOTES, 'UTF-8'); ?>" required>
          </div>

          <div class="form-group">
            <label for="cliente">Cliente de la obra:</label>
            <select class="form-control" id="cliente" name="cliente" required>
              <option value="" disabled>Seleccione</option>
              <?php foreach ($clients as $option) { ?>
                <option value="<?php echo htmlspecialchars($option['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo (string) $obra['cliente_id'] === (string) $option['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($option['cliente_ingresos'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
              <?php } ?>
            </select>
          </div>

          <div class="form-group">
            <label for="fecha_contrato"><?php echo $esAddendum ? 'Fecha del addendum / prórroga:' : 'Fecha de contrato:'; ?></label>
            <input type="date" class="form-control" id="fecha_contrato" name="fecha_contrato" value="<?php echo htmlspecialchars($fechaContratoValor, ENT_QUOTES, 'UTF-8'); ?>" required>
          </div>

          <div class="form-group">
            <label for="monto_global"><?php echo $esAddendum ? 'Monto global del addendum:' : 'Monto global:'; ?></label>
            <input type="text" inputmode="decimal" class="form-control" id="monto_global" name="monto_global" maxlength="16" pattern="[0-9]+([,][0-9]{1,2})?" value="<?php echo htmlspecialchars($formatAmount($montoGlobalValor), ENT_QUOTES, 'UTF-8'); ?>" required>
          </div>

          <div class="form-group">
            <label for="tasa"><?php echo $esAddendum ? 'Tasa BCV del addendum:' : 'Tasa:'; ?></label>
            <input type="text" inputmode="decimal" class="form-control" id="tasa" name="tasa" maxlength="16" pattern="[0-9]+([,][0-9]{1,2})?" value="<?php echo htmlspecialchars($formatAmount($tasaValor), ENT_QUOTES, 'UTF-8'); ?>" required>
          </div>

          <div class="form-group">
            <label for="reconversion">Reconversión:</label>
            <input type="text" class="form-control" id="reconversion" value="<?php echo htmlspecialchars($formatAmount(number_format((float) $reconversionValor, 2, '.', '')), ENT_QUOTES, 'UTF-8'); ?>" readonly aria-live="polite">
            <small class="form-text text-muted">Resultado de multiplicar el monto global por la tasa. Se calcula automáticamente.</small>
          </div>

          <div class="form-group form-check">
            <input type="checkbox" class="form-check-input" id="es_publico" name="es_publico" value="1" <?php echo $obra['es_publico'] === 't' ? 'checked' : ''; ?>>
            <label class="form-check-label" for="es_publico">Obra pública</label>
          </div>

          <div class="form-group form-check">
            <input type="checkbox" class="form-check-input" id="res_social_como_gasto" name="res_social_como_gasto" value="1" <?php echo $obra['res_social_como_gasto'] === 't' ? 'checked' : ''; ?>>
            <label class="form-check-label" for="res_social_como_gasto">Responsabilidad social como gasto</label>
          </div>

          <div class="form-group form-check">
            <input type="checkbox" class="form-check-input" id="aplica_timbre_fiscal" name="aplica_timbre_fiscal" value="1" <?php echo $obra['aplica_timbre_fiscal'] === 't' ? 'checked' : ''; ?>>
            <label class="form-check-label" for="aplica_timbre_fiscal">Aplica timbre fiscal</label>
          </div>

          <div class="form-group">
            <label for="foto">Cambiar foto (opcional):</label>
            <input type="file" class="form-control" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
            <small class="form-text text-muted">Formatos JPG, PNG o WEBP; máximo 5 MB. Si no seleccionas otra foto, se conservará la actual.</small>
            <?php if (!empty($obra['foto'])) { ?>
              <img id="foto-preview" src="<?php echo htmlspecialchars($obra['foto'], ENT_QUOTES, 'UTF-8'); ?>" data-original-photo="<?php echo htmlspecialchars($obra['foto'], ENT_QUOTES, 'UTF-8'); ?>" alt="Foto actual de la obra" style="display:block; max-width:100%; max-height:280px; margin-top:12px; border-radius:8px;">
            <?php } else { ?>
              <img id="foto-preview" alt="Vista previa de la nueva foto" style="display:none; max-width:100%; max-height:280px; margin-top:12px; border-radius:8px;">
            <?php } ?>
          </div>

          <div class="form-group text-center">
            <button type="submit" name="actualizar" class="btn btn-primary">
              <i class="fas fa-save" aria-hidden="true"></i> <?php echo $esAddendum ? 'Guardar cambios del addendum' : 'Actualizar obra'; ?>
            </button>
            <a href="obra_admin.php" class="btn btn-secondary">Volver al listado</a>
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
  <script src="../js/formulario_obra.js"></script>
</body>
</html>
