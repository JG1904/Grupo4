<?php
include "../bd/sesion.php";
$a = new sesion();
$b = $a->sesion();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Panel de administración de obras, maquinarias, categorías y usuarios de Ingeniería Grupo 4.">
  <title>Panel de administración | Ingeniería Grupo 4</title>
  <link rel="icon" type="image/png" href="../images/logopal.png">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css?v=<?php echo filemtime(dirname(__DIR__) . '/css/style.css'); ?>">
  <link rel="stylesheet" href="../css/admin-dashboard.css?v=<?php echo filemtime(dirname(__DIR__) . '/css/admin-dashboard.css'); ?>">
  <script src="../plugins/jQuery/jquery.min.js"></script>
</head>
<body>
<?php include 'header.php'; ?>

<main class="admin-dashboard">
  <section class="admin-hero" aria-labelledby="admin-hero-title">
    <div class="container admin-hero-content">
      <p class="admin-hero-eyebrow"><i class="fas fa-hard-hat" aria-hidden="true"></i> Panel de administración</p>
      <h1 id="admin-hero-title">Gestión de obras y proyectos</h1>
      <p>Administra obras, consulta sus proyectados y organiza los recursos de Ingeniería Grupo 4 desde un solo lugar.</p>
      <a class="admin-hero-action" href="obra_admin.php">Ir al listado de obras <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
    </div>
  </section>

  <section class="admin-access container" aria-labelledby="admin-access-title">
    <div class="admin-access-heading">
      <div>
        <p class="admin-section-eyebrow">Espacio de trabajo</p>
        <h2 id="admin-access-title">Accesos del sistema</h2>
      </div>
      <p>Selecciona un módulo para continuar.</p>
    </div>

    <div class="admin-access-grid">
      <article class="admin-access-card admin-access-card--works">
        <div class="admin-card-heading">
          <span class="admin-card-icon" aria-hidden="true"><i class="fas fa-city"></i></span>
          <div>
            <p class="admin-card-kicker">Proyectos</p>
            <h3>Obras</h3>
            <p>Consulta las obras registradas y entra a sus áreas de gestión: ingresos, gastos y proyectados.</p>
          </div>
        </div>
        <a class="admin-card-primary" href="obra_admin.php">Ver listado de obras <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
      </article>

      <article class="admin-access-card">
        <div class="admin-card-heading">
          <span class="admin-card-icon" aria-hidden="true" style="color: #783e46;"><i class="fas fa-industry"></i></span>
          <div>
            <p class="admin-card-kicker">Empresa asociada</p>
            <h3>Espacio ACM</h3>
            <p>Accede al portal de Asfaltos-Concretos Manto 2016, C.A.: concreto premezclado, agregados de cantera, APU y control de cobranzas.</p>
          </div>
        </div>
        <a class="admin-card-primary" href="acm_portal.php">Ir al Espacio ACM <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
      </article>

      <article class="admin-access-card">
        <div class="admin-card-heading">
          <span class="admin-card-icon" aria-hidden="true"><i class="fas fa-truck-loading"></i></span>
          <div>
            <p class="admin-card-kicker">Recursos</p>
            <h3>Maquinarias</h3>
            <p>Organiza el inventario y los datos asociados a los equipos de trabajo.</p>
          </div>
        </div>
        <nav class="admin-card-links" aria-label="Opciones de maquinarias">
          <a href="maquinaria_admin.php">Listado de maquinarias</a>
          <a href="descripcionmaquinaria_admin.php">Clasificación de maquinarias</a>
          <a href="marcamaquinaria_admin.php">Marcas de maquinarias</a>
          <a href="modelomaquinaria_admin.php">Modelos de maquinarias</a>
          <a href="propiedadmaquinaria_admin.php">Empresas propietarias</a>
        </nav>
      </article>

      <article class="admin-access-card">
        <div class="admin-card-heading">
          <span class="admin-card-icon" aria-hidden="true"><i class="fas fa-tags"></i></span>
          <div>
            <p class="admin-card-kicker">Configuración</p>
            <h3>Categorías</h3>
            <p>Mantén actualizados los datos que se utilizan en los registros del sistema.</p>
          </div>
        </div>
        <nav class="admin-card-links" aria-label="Opciones de categorías">
          <a href="cliente_admin.php">Clientes</a>
          <a href="tipogasto_admin.php">Tipos de gastos</a>
          <a href="tipoingreso_admin.php">Tipos de ingresos</a>
          <a href="tipodeduccion_admin.php">Tipos de deducciones para ingresos</a>
          <a href="tipoetapa_admin.php">Tipos de etapas para proyectos</a>
          <a href="tipounidad_admin.php">Tipos de unidades para materiales</a>
        </nav>
      </article>

      <article class="admin-access-card">
        <div class="admin-card-heading">
          <span class="admin-card-icon" aria-hidden="true"><i class="fas fa-user-cog"></i></span>
          <div>
            <p class="admin-card-kicker">Acceso y soporte</p>
            <h3>Usuarios</h3>
            <p>Consulta la información de cuenta, administra usuarios y crea respaldos.</p>
          </div>
        </div>
        <nav class="admin-card-links" aria-label="Opciones de usuarios">
          <a href="info_admin.php">Información personal</a>
          <a href="usuario_admin.php">Listado de usuarios</a>
          <a href="backup.php">Crear respaldo de base de datos</a>
        </nav>
      </article>
    </div>
  </section>
</main>

<?php include 'footer.php'; ?>
<script src="../plugins/bootstrap/bootstrap.min.js" defer></script>
</body>
</html>
