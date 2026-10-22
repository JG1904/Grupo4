<div class="body-inner">
  <header id="header" class="header-one">
    <div class="bg-white">
      <div class="container">
        <div class="logo-area">
          <a class="admin-brand" href="index_admin.php">
            <img src="../images/grupo4.png" alt="Logo de Ingeniería Grupo 4">
            <span class="admin-brand-copy">
              <strong>Ingeniería Grupo 4</strong>
              <span>Gestión de obras y proyectos</span>
            </span>
          </a>
        </div>
      </div>
    </div>
 

    <div class="site-navigation">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <nav class="navbar navbar-expand-lg navbar-dark p-0">
              <button class="navbar-toggler" type="button" data-toggle="collapse" data-target=".navbar-collapse" aria-controls="navbar-collapse" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
              </button>

              <div id="navbar-collapse" class="collapse navbar-collapse">
                <ul class="nav navbar-nav mr-auto">
                  <li class="nav-item"><a class="nav-link" href="index_admin.php" style="font-size: x-small">Inicio</a></li>


                  <li class="nav-item dropdown">
                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Obras <i class="fa fa-angle-down"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li class="dropdown-submenu">
                         <li><a href="obra_admin.php">Listado de obras</a></li>
                      </li>
                    </ul>
                  </li>

                  <li class="nav-item dropdown">
                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Maquinarias <i class="fa fa-angle-down"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li class="dropdown-submenu">
                  <li><a href="maquinaria_admin.php">Listado de maquinarias</a></li>
                  <li><a href="descripcionmaquinaria_admin.php">Clasificación de maquinarias</a></li>
                  <li><a href="marcamaquinaria_admin.php">Marcas de maquinarias</a></li>
                  <li><a href="modelomaquinaria_admin.php">Modelos de maquinarias</a></li>
                  <li><a href="propiedadmaquinaria_admin.php">Empresas propietarias de maquinarias</a></li>
                      </li>
                    </ul>
                  </li>

                                    <li class="nav-item dropdown">
                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Categorías<i class="fa fa-angle-down"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li class="dropdown-submenu">
                  <li><a href="cliente_admin.php">Listado de clientes</a></li>
                  <li><a href="tipogasto_admin.php">Listado de tipos de gastos</a></li>
                  <li><a href="tipoingreso_admin.php">Listado de tipos de ingresos</a></li>
                  <li><a href="tipodeduccion_admin.php">Listado de tipos de deducciones para ingresos</a></li>
                  <li><a href="tipoetapa_admin.php">Listado de tipos de etapas para proyectos</a></li>
                  <li><a href="tipounidad_admin.php">Listado de tipos de unidades para materiales</a></li>
                      </li>
                    </ul>
                  </li>
                  
                  <li class="nav-item dropdown">
                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Usuarios <i class="fa fa-angle-down"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li><a href="info_admin.php">Información personal</a></li>
                      <li><a href="usuario_admin.php">Listado de usuarios</a></li>
                      <li><a href="backup.php">Crear respaldo de base de datos</a></li>
                    </ul>
                  </li>


                  <li class="nav-item"><a class="nav-link" style="font-size: x-small" href="logout.php">Cerrar sesión</a></li>

                </ul>
              </div>
            </nav>
          </div>

        </div>

      </div>


    </div>

  </header>

  <script>
    $(document).ready(function() {
      $('.dropdown-submenu a.test').on("click", function(e) {
        $(this).next('ul').toggle();
        e.stopPropagation();
        e.preventDefault();
      });
    });
  </script>