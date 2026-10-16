<div class="body-inner">

  <div id="top-bar" class="top-bar">
    <div class="container">
      <div class="row">
        <div class="col-lg-8 col-md-8">
          <ul class="top-info text-center text-md-left">
            <li><i class="fas fa-map-marker-alt"></i>
              <p class="info-text">Carrera 23 entre calles 23 y 24, Barquisimeto 3001, Lara</p>
            </li>
          </ul>
        </div>
        <!--/ Top info end -->
        <div class="col-lg-4 col-md-4 top-social text-center text-md-right">
          <ul class="list-unstyled">
            <li>
              <a title="Facebook" href="#">
                <span class="social-icon"><i class="fab fa-facebook-f"></i></span>
              </a>
              <a title="Twitter" href="https://twitter.com/CAPUCLA">
                <span class="social-icon"><i class="fab fa-twitter"></i></span>
              </a>
            </li>
          </ul>
        </div>
        <!--/ Top social end -->
      </div>
      <!--/ Content row end -->
    </div>

    <!--/ Container end -->
  </div>
  <!--/ Topbar end -->
  <!-- Header start -->
  <header id="header" class="header-one">
    <div class="bg-white">
      <div class="container">
        <div class="logo-area">
          <div class="row align-items-center">
            <div class="logo col-lg-3 text-center text-lg-left mb-3 mb-md-5 mb-lg-0">
              <a class="d-block" href="index_admin.php">
                <img loading="lazy" src="../images/grupo4.png" alt="Constra">
              </a>
            </div><!-- logo end -->

            <div class="col-lg-9 header-right">
              <ul class="top-info-box">
                <li>
                  <div class="info-box">
                    <div class="info-box-content">
                      <p class="info-box-title">N° telefónico</p>
                      <p class="info-box-subtitle">0412-0521278</p>
                    </div>
                  </div>
                </li>
                <li>
                  <div class="info-box">
                    <div class="info-box-content">
                      <p class="info-box-title">Correo electrónico</p>
                      <p class="info-box-subtitle">ingenieriagrupo4ca@gmail.com</p>
                    </div>
                  </div>
                </li>

              </ul>
            </div>
          </div>

        </div><!-- Row end -->
      </div><!-- Container end -->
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
                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Usuarios <i class="fa fa-angle-down"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li><a style="font-size: x-small" href="info_admin.php">Información personal</a></li>
                      <li><a style="font-size: x-small" href="usuario_admin.php">Listado de usuarios</a></li>
                      <li><a style="font-size: x-small" href="backup.php">Crear respaldo de base de datos</a></li>
                      <!-- <li><a href="restore.php">Restaurar base de datos</a></li> -->
                    </ul>
                  </li>

                  <!--li class="nav-item dropdown">
                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Fuente de energía <i class="fa fa-angle-down"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">CPU </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="cpu_admin.php">Listado de CPU</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcacpu_admin.php">Listado de marcas de CPU</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="windows_admin.php">Listado de sistemas operativos</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de CPU </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreportecpu_admin.php">Reportes de marca de CPU</a></li>
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreportecpuoficina_admin.php">Reportes de CPU según oficina</a></li>
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreportecpuestado_admin.php">Reportes de CPU según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Baterías</a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="bateria_admin.php">Listado de baterías</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcabateria_admin.php">Listado de marcas de baterías</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de baterías </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportebateria_admin.php">Reportes de marca de baterías</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportebateriaoficina_admin.php">Reportes de baterías según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportebateriaestado_admin.php">Reportes de baterías según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Laptops </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="laptop_admin.php">Listado de laptops</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcalaptop_admin.php">Listado de marcas de laptops</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de laptops </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportelaptop_admin.php">Reportes de marca de laptops</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportelaptopoficina_admin.php">Reportes de laptops según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportelaptopestado_admin.php">Reportes de laptops según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Central Telefónica </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="central_admin.php">Listado de centrales telefónicas</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcacentral_admin.php">Listado de marcas de centrales telefónicas</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de centrales telefónicas </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportecentral_admin.php">Reportes de marca de centrales telefónicas</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportecentraloficina_admin.php">Reportes de centrales telefónicas según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportecentralestado_admin.php">Reportes de centrales telefónicas según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">HDD </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="hdd_admin.php">Listado de HDDs</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcahdd_admin.php">Listado de marcas de HDDs</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de HDDs </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportehdd_admin.php">Reportes de marca de HDDs</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportehddoficina_admin.php">Reportes de HDDs según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportehddestado_admin.php">Reportes de HDDs según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                    </ul>
                  </li>

                  <li class="nav-item dropdown">
                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Respaldo de energía <i class="fa fa-angle-down"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">UPS </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="ups_admin.php">Listado de UPS</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcaups_admin.php">Listado de marcas de UPS</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de UPS </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreporteups_admin.php">Reportes de marca de UPS</a></li>
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreporteupsoficina_admin.php">Reportes de UPS según oficina</a></li>
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreporteupsestado_admin.php">Reportes de UPS según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Patch Panel </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="patchpanel_admin.php">Listado de patch panels</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcapatchpanel_admin.php">Listado de marcas de patch panels</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de Patch Panels </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportepatchpanel_admin.php">Reportes de marca de Patch Panels</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportepatchpaneloficina_admin.php">Reportes de Patch Panel según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportepatchpanelestado_admin.php">Reportes de Patch Panel según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                    </ul>
                  </li>
                  <li class="nav-item dropdown">
                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Disp. de salida <i class="fa fa-angle-down"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Impresoras </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="impre_admin.php">Listado de impresoras</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcaimpre_admin.php">Listado de marcas de impresoras</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de impresora </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreporteimpre_admin.php">Reportes de marca de impresoras</a></li>
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreporteimpreoficina_admin.php">Reportes de impresora según oficina</a></li>
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreporteimpreestado_admin.php">Reportes de impresora según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Monitores </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="monitor_admin.php">Listado de monitores</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcamonitor_admin.php">Listado de marcas de monitores</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de monitores </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportemonitor_admin.php">Reportes de marca de monitores</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportemonitoroficina_admin.php">Reportes de monitor según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportemonitorestado_admin.php">Reportes de monitor según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Cornetas </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="corneta_admin.php">Listado de cornetas</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcacorneta_admin.php">Listado de marcas de cornetas</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de cornetas </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportecorneta_admin.php">Reportes de marca de cornetas</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportecornetaoficina_admin.php">Reportes de cornetas según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportecornetaestado_admin.php">Reportes de corneta según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Videobeams </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="videobeam_admin.php">Listado de videobeams</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcavideobeam_admin.php">Listado de marcas de videobeams</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de videobeams </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportevideobeam_admin.php">Reportes de marca de videobeams</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportevideobeamoficina_admin.php">Reportes de videobeams según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportevideobeamestado_admin.php">Reportes de videobeams según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Televisores </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="televisor_admin.php">Listado de TVs</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcatelevisor_admin.php">Listado de marcas de TVs</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de TVs </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportetelevisor_admin.php">Reportes de marca de TVs</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportetelevisoroficina_admin.php">Reportes de TVs según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportetelevisorestado_admin.php">Reportes de TVs según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">DVRs </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="dvr_admin.php">Listado de DVRs</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcadvr_admin.php">Listado de marcas de DVRs</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de DVRs </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportedvr_admin.php">Reportes de marca de DVRs</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportedvroficina_admin.php">Reportes de DVRs según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportedvrestado_admin.php">Reportes de DVRs según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                    </ul>
                  </li>
                  <li class="nav-item dropdown">
                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Disp. de entrada <i class="fa fa-angle-down"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Mouse </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="mouse_admin.php">Listado de mouses</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcamouse_admin.php">Listado de marcas de mouses</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de mouses </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreportemouse_admin.php">Reportes de marca de mouses</a></li>
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreportemouseoficina_admin.php">Reportes de mouse según oficina</a></li>
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreportemouseestado_admin.php">Reportes de mouse según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Teclados </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="teclado_admin.php">Listado de teclados</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcateclado_admin.php">Listado de marcas de teclados</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de teclados </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreporteteclado_admin.php">Reportes de marca de teclados</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportetecladooficina_admin.php">Reportes de teclados según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportetecladoestado_admin.php">Reportes de teclado según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                    </ul>
                  </li>

                  <li class="nav-item dropdown">
                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Equipos de red <i class="fa fa-angle-down"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Módem </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="modem_admin.php">Listado de módems</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcamodem_admin.php">Listado de marcas de módems</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de módem </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreportemodem_admin.php">Reportes de marca de módems</a></li>
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreportemodemoficina_admin.php">Reportes de módem según oficina</a></li>
                              <li><a tabindex="-1" style="font-size: x-small" href="crearreportemodemestado_admin.php">Reportes de módem según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Routers </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="router_admin.php">Listado de routers</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcarouter_admin.php">Listado de marcas de routers</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de routers </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreporterouter_admin.php">Reportes de marca de routers</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreporterouteroficina_admin.php">Reportes de router según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreporterouterestado_admin.php">Reportes de router según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Switches </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="switch_admin.php">Listado de switches</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcaswitch_admin.php">Listado de marcas de switches</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de switches </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreporteswitch_admin.php">Reportes de marca de switches</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreporteswitchoficina_admin.php">Reportes de switch según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreporteswitchestado_admin.php">Reportes de switch según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Mikrotik </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="mikrotik_admin.php">Listado de mikrotiks</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="marcamikrotik_admin.php">Listado de marcas de mikrotiks</a></li>
                          <li class="dropdown-submenu">
                            <a class="test" style="font-size: x-small" tabindex="0">Reportes de mikrotiks </a>
                            <ul class="dropdown-submenu">
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportemikrotik_admin.php">Reportes de marca de mikrotiks</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportemikrotikoficina_admin.php">Reportes de mikrotik según oficina</a></li>
                              <li><a tabindex="-2" style="font-size: x-small" href="crearreportemikrotikestado_admin.php">Reportes de mikrotik según estado</a></li>
                            </ul>
                          </li>
                        </ul>
                      </li>
                    </ul>
                  </li>

                  <li class="nav-item dropdown">
                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Nóminas <i class="fa fa-angle-down"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Retenciones </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="info.php">Información de Nóminas (Retenciones)</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="prueba.php">Reporte de Información de Nóminas (Retenciones)</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="crearreporteinfo_admin.php">Filtro de Información de Nóminas (Retenciones)</a></li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Comisiones </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="infocomision.php">Información de Nóminas (Comisiones)</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="pruebacomision.php">Reporte de Información de Nóminas (Comisiones)</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="crearreporteinfocomisiones_admin.php">Filtro de Información de Nóminas (Comisiones)</a></li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Préstamos</a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="infoprestamos.php">Información de Nóminas (Préstamos)</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="pruebaprestamos.php">Reporte de Información de Nóminas (Préstamos)</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="crearreporteinfoprestamos_admin.php">Filtro de Información de Nóminas (Préstamos)</a></li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Ahorros y préstamos </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="prestamos_info.php">Información de Cuotas de Ahorros y Préstamos Pendientes por Cobrar</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="crearreporteprestamos_admin.php">Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar menores a 101 Bs.</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="crearreporteprestamos5_admin.php">Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar entre 101 Bs. y 500 Bs.</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="crearreporteprestamos6_admin.php">Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar entre 501 Bs. y 1000 Bs.</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="crearreporteprestamos7_admin.php">Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar mayores a 1000 Bs.</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="crearreporteprestamos3_admin.php">Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar en forma de cuadros</a></li>
                          <li><a tabindex="-1" style="font-size: x-small" href="crearreporteprestamos4_admin.php">Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar en forma de cuadros (Versión 2)</a></li>

                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Calculadora </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="cuota.php">Calculadora de Préstamos</a></li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Profesores </a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="profesores_admin.php">Listado de afiliados</a></li>
                        </ul>
                      </li>
                      <li class="dropdown-submenu">
                        <a class="test" style="font-size: x-small" tabindex="-1">Reportes de CAPUCLA</a>
                        <ul class="dropdown-menu">
                          <li><a tabindex="-1" style="font-size: x-small" href="cantidad_admin.php">Comparación de reportes de CAPUCLA</a></li>
                        </ul>
                      </li>
                    </ul>
                  </li>-->

                  <li class="nav-item dropdown">
                  <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Maquinarias <i class="fa fa-angle-down"></i></a>
                  <ul class="dropdown-menu" role="menu">
                    <li><a style="font-size: x-small" href="maquinaria_admin.php">Listado de maquinarias</a></li>
                    <li><a style="font-size: x-small" href="descripcionmaquinaria_admin.php">Clasificación de maquinarias</a></li>
                    <li><a style="font-size: x-small" href="marcamaquinaria_admin.php">Marcas de maquinarias</a></li>
                    <li><a style="font-size: x-small" href="modelomaquinaria_admin.php">Modelos de maquinarias</a></li>
                    <li><a style="font-size: x-small" href="propiedadmaquinaria_admin.php">Empresas propietarias de maquinarias</a></li>
                  </ul>
                </li>

                  <li class="nav-item dropdown">
                  <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">Categorías <i class="fa fa-angle-down"></i></a>
                  <ul class="dropdown-menu" role="menu">
                    <li><a style="font-size: x-small" href="tipogasto_admin.php">Listado de tipos de gastos</a></li>
                    <li><a style="font-size: x-small" href="tipoingreso_admin.php">Listado de tipos de ingresos</a></li>
                    <li><a style="font-size: x-small" href="tipodeduccion_admin.php">Listado de tipos de deducciones para ingresos</a></li>
                    <li><a style="font-size: x-small" href="tipoetapa_admin.php">Listado de tipos de etapas para proyectos</a></li>
                    <li><a style="font-size: x-small" href="tipounidad_admin.php">Listado de tipos de unidades para materiales</a></li>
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