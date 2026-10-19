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
<<<<<<< HEAD
     <title>Página principal - Ingeniería Grupo 4, C.A.</title>
=======
     <title>Página principal - CAPUCLA</title>
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
   
     <!-- Mobile Specific Metas
   ================================================== -->
     <meta http-equiv="X-UA-Compatible" content="IE=edge">
     <meta name="description" content="Construction Html5 Template">
     <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
     <meta name=author content="Themefisher">
     <meta name=generator content="Themefisher Constra HTML Template v1.0">
   
     <!-- Favicon
   ================================================== -->
<<<<<<< HEAD
     <link rel="icon" type="image/png" href="../images/logopal.png">
=======
     <link rel="icon" type="image/png" href="../images/logopal.jpg">
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
   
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
   
   </head>
   <body>
   <?php
   include 'header.php';
?>
   
   <div class="banner-carousel banner-carousel-1 mb-0">
     <div class="banner-carousel-item" style="background-image:url(../images/slider-main/capucla1.png)">
       <div class="slider-content">
           <div class="container h-100">
             <div class="row align-items-center h-100">
                 <div class="col-md-12 text-center">
                   <h2 class="slide-title" data-animation-in="slideInLeft">desde 1973 </h2>
                   <h3 class="slide-sub-title" data-animation-in="slideInRight">Trabajando por los profesores de la UCLA</h3>
                   <p data-animation-in="slideInLeft" data-duration-in="1.2">
                       <!-- <a href="services.html" class="slider btn btn-primary">Our Services</a>
                       <a href="contact.html" class="slider btn btn-primary border">Contact Now</a> -->
                   </p>
                 </div>
             </div>
           </div>
       </div>
     </div>
   
     <div class="banner-carousel-item" style="background-image:url(../images/slider-main/capucla2.png)">
       <div class="slider-content text-left">
           <div class="container h-100">
             <div class="row align-items-center h-100">
                 <div class="col-md-12">
                   <h2 class="slide-title-box" data-animation-in="slideInDown">Por los docentes</h2>
                   <h3 class="slide-title" data-animation-in="fadeIn">Todos unidos</h3>
                   <h3 class="slide-sub-title" data-animation-in="slideInLeft">para brindar soluciones</h3>
                   <!-- <p data-animation-in="slideInRight">
                       <a href="services.html" class="slider btn btn-primary border">Our Services</a>
                   </p> -->
                 </div>
             </div>
           </div>
       </div>
     </div>
   
     <div class="banner-carousel-item" style="background-image:url(../images/slider-main/capucla3.png)">
       <div class="slider-content text-right">
           <div class="container h-100">
             <div class="row align-items-center h-100">
                 <div class="col-md-12">
                   <h2 class="slide-title" data-animation-in="slideInDown">Dedicados</h2>
                   <h3 class="slide-sub-title" data-animation-in="fadeIn">Estamos trabajando</h3>
                   <p class="slider-description lead" data-animation-in="slideInRight">para colaborar con los docentes uclaistas.</p>
                   <!-- <div data-animation-in="slideInLeft">
                       <a href="contact.html" class="slider btn btn-primary" aria-label="contact-with-us">Get Free Quote</a>
                       <a href="about.html" class="slider btn btn-primary border" aria-label="learn-more-about-us">Learn more</a>
                   </div> -->
                 </div>
             </div>
           </div>
       </div>
     </div>
   </div>
   
   <section class="call-to-action-box no-padding">
     <div class="container">
       <div class="action-style-box">
           
       </div><!-- Action style box -->
     </div><!-- Container end -->
   </section><!-- Action end -->
   
  
   <section id="ts-service-area" class="ts-service-area pb-0">
     <div class="container">
       <div class="row text-center">
           <div class="col-12">
             <h3 class="section-title">Nuestra serie de principios</h3>
             <h3 class="section-sub-title">al brindarle nuestros servicios al personal uclaista</h3>
           </div>
       </div>
       <!--/ Title row end -->
   
       <div class="row">
           <div class="col-lg-4">
             <div class="ts-service-box d-flex">
                 <div class="ts-service-box-img">
                   <img loading="lazy" src="../images/icon-image/dinero.png" alt="service-icon">
                 </div>
                 <div class="ts-service-box-info">
                   <h3 class="service-box-title"><a href="#">Fomento de ahorro</a></h3>
                   <p>Estimulamos la formación del hábito de previsión social entre nuestros afiliados</p>
                 </div>
             </div><!-- Service 1 end -->
   
             <div class="ts-service-box d-flex">
                 <div class="ts-service-box-img">
                   <img loading="lazy" src="../images/icon-image/prestamo.png" alt="service-icon">
                 </div>
                 <div class="ts-service-box-info">
                   <h3 class="service-box-title"><a href="#">Concesión de préstamos a bajo interés</a></h3>
                   <p>Todo ello en beneficio de nuestros afiliados.</p>
                 </div>
             </div><!-- Service 2 end -->
   
           </div><!-- Col end -->
   
           <div class="col-lg-4 text-center">
             <img loading="lazy" class="img-fluid" src="../images/services/capucla.png" alt="service-avater-image">
           </div><!-- Col end -->
   
           <div class="col-lg-4 mt-5 mt-lg-0 mb-4 mb-lg-0">
             <div class="ts-service-box d-flex">
                 <div class="ts-service-box-img">
                   <img loading="lazy" src="../images/icon-image/union.png" alt="service-icon">
                 </div>
                 <div class="ts-service-box-info">
                   <h3 class="service-box-title"><a href="#">Formación de nexos</a></h3>
                   <p>Establecemos servicios de auxilio mutuo en beneficio de nuestros asociados</p>
                 </div>
             </div><!-- Service 4 end -->
   
             <div class="ts-service-box d-flex">
                 <div class="ts-service-box-img">
                   <img loading="lazy" src="../images/icon-image/vivienda.png" alt="service-icon">
                 </div>
                 <div class="ts-service-box-info">
                   <h3 class="service-box-title"><a href="#">Procurar la adquisición de vivienda propia y vehículo</a></h3>
                   <p>Todo con el fin de mejorar la calidad de vida de nuestros afiliados</p>
                 </div>
             </div><!-- Service 5 end -->
   
     </div>
     <!--/ Container end -->
   </section><!-- Service end -->
   
   <section id="project-area" class="project-area solid-bg">
     <div class="container">
       <div class="row text-center">
         <div class="col-lg-12">
           <h1 class="section-title">Decanatos de la UCLA</h1>
           <h3 class="section-sub-title">Instituciones a los que les brindamos nuestros servicios</h3>
         </div>
       </div>
       <!--/ Title row end -->
   
       <div class="row">
         <div class="col-12">
 <!--           <div class="shuffle-btn-group">
             <label class="active" for="all">
               <input type="radio" name="shuffle-filter" id="all" value="all" checked="checked">Show All
             </label>
             <label for="commercial">
               <input type="radio" name="shuffle-filter" id="commercial" value="commercial">Commercial
             </label>
             <label for="education">
               <input type="radio" name="shuffle-filter" id="education" value="education">Education
             </label>
             <label for="government">
               <input type="radio" name="shuffle-filter" id="government" value="government">Government
             </label>
             <label for="infrastructure">
               <input type="radio" name="shuffle-filter" id="infrastructure" value="infrastructure">Infrastructure
             </label>
             <label for="residential">
               <input type="radio" name="shuffle-filter" id="residential" value="residential">Residential
             </label>
             <label for="healthcare">
               <input type="radio" name="shuffle-filter" id="healthcare" value="healthcare">Healthcare
             </label>
           </div> --> <!-- project filter end -->
   
   
           <div class="row shuffle-wrapper">
             <div class="col-1 shuffle-sizer"></div>
   
             <div class="col-lg-4 col-md-6 shuffle-item" data-groups="[&quot;government&quot;,&quot;healthcare&quot;]">
               <div class="project-img-container">
                 <a class="gallery-popup" href="../images/projects/agro.jpg" aria-label="project-img">
                   <img class="img-fluid" src="../images/projects/agro.jpg" alt="project-img">
                   <span class="gallery-icon"><i class="fa fa-plus"></i></span>
                 </a>
                 <div class="project-item-info">
                   <div class="project-item-info-content">
                     <h3 class="project-item-title">
                       <center><a>Decanato de Agronomía</a></center>
                     </h3>
                     <center><p class="project-cat">Sembrando las semillas del mañana</p> </center>
                   </div>
                 </div>
               </div>
             </div><!-- shuffle item 1 end -->
   
             <div class="col-lg-4 col-md-6 shuffle-item" data-groups="[&quot;healthcare&quot;]">
               <div class="project-img-container">
                 <a class="gallery-popup" href="../images/projects/vet.jpg" aria-label="project-img">
                   <img class="img-fluid" src="../images/projects/vet.jpg" alt="project-img">
                   <span class="gallery-icon"><i class="fa fa-plus"></i></span>
                 </a>
                 <div class="project-item-info">
                   <div class="project-item-info-content">
                     <h3 class="project-item-title">
                       <center><a>Decanato de Ciencias Veterinarias</a>
                     </h3>
                     <center><p class="project-cat">Brindando ayuda a todo tipo de criaturas</p>
                   </div>
                 </div>
               </div>
             </div><!-- shuffle item 2 end -->
   
             <div class="col-lg-4 col-md-6 shuffle-item" data-groups="[&quot;infrastructure&quot;,&quot;commercial&quot;]">
               <div class="project-img-container">
                 <a class="gallery-popup" href="../images/projects/tecno.png" aria-label="project-img">
                   <img class="img-fluid" src="../images/projects/tecno.png" alt="project-img">
                   <span class="gallery-icon"><i class="fa fa-plus"></i></span>
                 </a>
                 <div class="project-item-info">
                   <div class="project-item-info-content">
                     <h3 class="project-item-title">
                       <center><a>Decanato de Ciencias y Tecnología</a>
                     </h3>
                     <center><p class="project-cat">Donde se forma la tecnología del mañana</p>
                   </div>
                 </div>
               </div>
             </div><!-- shuffle item 3 end -->
   
             <div class="col-lg-4 col-md-6 shuffle-item" data-groups="[&quot;education&quot;,&quot;infrastructure&quot;]">
               <div class="project-img-container">
                 <a class="gallery-popup" href="../images/projects/salud.jpg" aria-label="project-img">
                   <img class="img-fluid" src="../images/projects/salud.jpg" alt="project-img">
                   <span class="gallery-icon"><i class="fa fa-plus"></i></span>
                 </a>
                 <div class="project-item-info">
                   <div class="project-item-info-content">
                     <h3 class="project-item-title">
                       <center><a>Decanato de Ciencias de la Salud</a>
                     </h3>
                     <center><p class="project-cat">Preparando a los médicos y enfermeras de Venezuela</p>
                   </div>
                 </div>
               </div>
             </div><!-- shuffle item 4 end -->
   
             <div class="col-lg-4 col-md-6 shuffle-item" data-groups="[&quot;infrastructure&quot;,&quot;education&quot;]">
               <div class="project-img-container">
                 <a class="gallery-popup" href="../images/projects/econ.jpg" aria-label="project-img">
                   <img class="img-fluid" src="../images/projects/econ.jpg" alt="project-img">
                   <span class="gallery-icon"><i class="fa fa-plus"></i></span>
                 </a>
                 <div class="project-item-info">
                   <div class="project-item-info-content">
                     <h3 class="project-item-title">
                      <center> <a>Decanato de Ciencias Económicas y Empresariales</a>
                     </h3>
                     <center><p class="project-cat">Creando a los líderes de la siguiente generación</p>
                   </div>
                 </div>
               </div>
             </div><!-- shuffle item 5 end -->
   
             <div class="col-lg-4 col-md-6 shuffle-item" data-groups="[&quot;residential&quot;]">
               <div class="project-img-container">
                 <a class="gallery-popup" href="../images/projects/civil.jpg" aria-label="project-img">
                   <img class="img-fluid" src="../images/projects/civil.jpg" alt="project-img">
                   <span class="gallery-icon"><i class="fa fa-plus"></i></span>
                 </a>
                 <div class="project-item-info">
                   <div class="project-item-info-content">
                     <h3 class="project-item-title">
                       <center><a>Decanato de Ingeniería Civil</a>
                     </h3>
                     <center><p class="project-cat">Construyendo el camino hacia los sueños</p>
                   </div>
                 </div>
               </div>
             </div><!-- shuffle item 6 end -->
           </div><!-- shuffle end -->
         </div>
   
         <!-- <div class="col-12">
           <div class="general-btn text-center">
             <a class="btn btn-primary" href="projects.html">View All Projects</a>
           </div>
         </div> -->
   
       </div><!-- Content row end -->
     </div>
     <!--/ Container end -->
   </section><!-- Project area end -->
   <section class="call-to-action-box no-padding">
     <div class="container">
       <div class="action-style-box">
           
       </div><!-- Action style box -->
     </div><!-- Container end -->
   </section><!-- Action end -->
   <section id="project-area" class="project-area solid-bg">
     <div class="container">
       <div class="row text-center">
         <div class="col-lg-12">
           <h1 class="section-title">Menú de Funciones</h1>
           <h3 class="section-sub-title">Ventanas diseñadas para contribuir con el funcionamiento de la Institución</h3>
<!-- Improved code with CSS classes for styling and grouping buttons -->
<div class="button-group">
<a href="info.php" aria-label="Información de Nóminas (Retenciones)">
  <button class="button-7" role="button">Información de Nóminas (Retenciones)</button>
</a>
<a href="prueba.php" aria-label="Reporte de Información de Nóminas (Retenciones)">
  <button class="button-7" role="button">Reporte de Información de Nóminas (Retenciones)</button>
</a>
<a href="infocomision.php" aria-label="Información de Nóminas (Comisiones)">
  <button class="button-7" role="button">Información de Nóminas (Comisiones)</button>
</a>
<a href="pruebacomision.php" aria-label="Reporte de Información de Nóminas (Comisiones)">
  <button class="button-7" role="button">Reporte de Información de Nóminas (Comisiones)</button>
</a>
<a href="infoprestamos.php" aria-label="Información de Nóminas (Préstamos)">
  <button class="button-7" role="button">Información de Nóminas (Préstamos)</button>
</a>
<a href="pruebaprestamos.php" aria-label="Reporte de Información de Nóminas (Préstamos)">
  <button class="button-7" role="button">Reporte de Información de Nóminas (Préstamos)</button>
</a>
<a href="prestamos_info.php" aria-label="Información de Cuotas de Ahorros y Préstamos Pendientes por Cobrar">
  <button class="button-7" role="button">Información de Cuotas de Ahorros y Préstamos Pendientes por Cobrar</button>
</a>
<a href="crearreporteprestamos_admin.php" aria-label="Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar Menores a 101 Bs.">
  <button class="button-7" role="button">Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar Menores a 101 Bs.</button>
</a>
<a href="crearreporteprestamos5_admin.php" aria-label="Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar Menores a 101 Bs.">
  <button class="button-7" role="button">Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar Entre 101 Bs. y 500 Bs.</button>
</a>
<a href="crearreporteprestamos6_admin.php" aria-label="Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar Menores a 101 Bs.">
  <button class="button-7" role="button">Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar Entre 501 Bs. y 1000 Bs.</button>
</a>
<a href="crearreporteprestamos7_admin.php" aria-label="Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar Menores a 101 Bs.">
  <button class="button-7" role="button">Reporte de Cuotas de Ahorros y Préstamos Pendientes por Cobrar Mayores a 1000 Bs.</button>
</a>
<a href="cuota.php" aria-label="Calculadora de Préstamos">
  <button class="button-7" role="button">Calculadora de Préstamos</button>
</a>
<a href="profesores_admin.php" aria-label="Listado de afiliados">
  <button class="button-7" role="button">Listado de afiliados</button>
</a>
<a href="cantidad_admin.php" aria-label="Comparación de Reportes de CAPUCLA">
  <button class="button-7" role="button">Comparación de Reportes de CAPUCLA</button>
</a>
  
</div>

<div class="button-group inline-buttons">

</div>


<style>.button-group {
  margin-bottom: 20px; /* add some space between groups */
}

.inline-buttons {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
}

.inline-buttons button {
  margin: 0 10px; /* add some space between inline buttons */
}
.button-7 {
  background-color: #0095ff;
  border: 1px solid transparent;
  border-radius: 3px;
  box-shadow: rgba(255, 255, 255, .4) 0 1px 0 0 inset;
  box-sizing: border-box;
  color: #fff;
  cursor: pointer;
  display: inline-block;
  font-family: -apple-system,system-ui,"Segoe UI","Liberation Sans",sans-serif;
  font-size: 13px;
  font-weight: 400;
  line-height: 1.15385;
  margin: 0;
  margin-bottom: 10px;
  outline: none;
  padding: 8px .8em;
  position: relative;
  text-align: center;
  text-decoration: none;
  user-select: none;
  -webkit-user-select: none;
  touch-action: manipulation;
  vertical-align: baseline;
  white-space: nowrap;
}

.button-7:hover,
.button-7:focus {
  background-color: #07c;
}

.button-7:focus {
  box-shadow: 0 0 0 4px rgba(0, 149, 255, .15);
}

.button-7:active {
  background-color: #0064bd;
  box-shadow: none;
}</style>
          </div>
       </div>
       <!--/ Title row end -->
   
       <div class="row">
         <div class="col-12">
 <!--           <div class="shuffle-btn-group">
             <label class="active" for="all">
               <input type="radio" name="shuffle-filter" id="all" value="all" checked="checked">Show All
             </label>
             <label for="commercial">
               <input type="radio" name="shuffle-filter" id="commercial" value="commercial">Commercial
             </label>
             <label for="education">
               <input type="radio" name="shuffle-filter" id="education" value="education">Education
             </label>
             <label for="government">
               <input type="radio" name="shuffle-filter" id="government" value="government">Government
             </label>
             <label for="infrastructure">
               <input type="radio" name="shuffle-filter" id="infrastructure" value="infrastructure">Infrastructure
             </label>
             <label for="residential">
               <input type="radio" name="shuffle-filter" id="residential" value="residential">Residential
             </label>
             <label for="healthcare">
               <input type="radio" name="shuffle-filter" id="healthcare" value="healthcare">Healthcare
             </label>
           </div> --> <!-- project filter end -->
   
   
           <div class="row shuffle-wrapper">
             <div class="col-1 shuffle-sizer"></div>
   
            
   
         <!-- <div class="col-12">
           <div class="general-btn text-center">
             <a class="btn btn-primary" href="projects.html">View All Projects</a>
           </div>
         </div> -->
   
       </div><!-- Content row end -->
     </div>
     <!--/ Container end -->
   </section><!-- Project area end -->
   <section class="call-to-action-box no-padding">
     <div class="container">
       <div class="action-style-box">
           
       </div><!-- Action style box -->
     </div><!-- Container end -->
   </section><!-- Action end -->
   <section id="ts-team" class="ts-team">
  <div class="container">
    <div class="row text-center">
        <div class="col-lg-12">
          <h2 class="section-title">Un servicio de calidad</h2>
          <h3 class="section-sub-title">Brindado por un equipo de profesionales</h3>
          <!-- HTML !-->


        </div>
    </div><!--/ Title row end -->

    <div class="row">
        <div class="col-lg-12">
          <div id="team-slide" class="team-slide">
              <div class="item">
                <div class="ts-team-wrapper">
                    <div class="team-img-wrapper">
                      <img loading="lazy" class="w-100" src="../images/team/heraclio.jpg" alt="team-img">
                    </div>
                    <div class="ts-team-content">
                      <h3 class="ts-name">Yelitza Vega</h3>
                      <p class="ts-designation">CONSEJO DE ADMINISTRACIÓN</p>
                      <p class="ts-description">"Tenemos que trabajar por la comunidad docente"</p>
                      <div class="team-social-icons">
                          <!-- <a target="_blank" href="#"><i class="fab fa-facebook-f"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-twitter"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-google-plus"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-linkedin"></i></a> -->
                      </div><!--/ social-icons-->
                    </div>
                </div><!--/ Team wrapper end -->
              </div><!-- Team 1 end -->

              <div class="item">
                <div class="ts-team-wrapper">
                    <div class="team-img-wrapper">
                      <img loading="lazy" class="w-100" src="../images/team/viviano.png" alt="team-img">
                    </div>
                    <div class="ts-team-content">
                      <h3 class="ts-name">Viviano Salas</h3>
                      <p class="ts-designation">PRESIDENTE</p>
                      <p class="ts-description">"Estamos aquí por siempre para los docentes de la UCLA"</p>
                      <div class="team-social-icons">
                          <!-- <a target="_blank" href="#"><i class="fab fa-facebook-f"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-twitter"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-linkedin"></i></a> -->
                      </div><!--/ social-icons-->
                    </div>
                </div><!--/ Team wrapper end -->
              </div><!-- Team 2 end -->

              <div class="item">
                <div class="ts-team-wrapper">
                    <div class="team-img-wrapper">
                      <img loading="lazy" class="w-100" src="../images/team/albert.jpg" alt="team-img">
                    </div>
                    <div class="ts-team-content">
                      <h3 class="ts-name">Carmen Perdomo</h3>
                      <p class="ts-designation">TESORERO</p>
                      <p class="ts-description">"La lucha por los docentes uclaistas es eterna"</p>
                      <div class="team-social-icons">
                          <!-- <a target="_blank" href="#"><i class="fab fa-twitter"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-google-plus"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-linkedin"></i></a> -->
                      </div><!--/ social-icons-->
                    </div>
                </div><!--/ Team wrapper end -->
              </div><!-- Team 3 end -->

              <div class="item">
                <div class="ts-team-wrapper">
                    <div class="team-img-wrapper">
                      <img loading="lazy" class="w-100" src="../images/team/juan.jpg" alt="team-img">
                    </div>
                    <div class="ts-team-content">
                      <h3 class="ts-name">Pablo Altuve</h3>
                      <p class="ts-designation">SECRETARIO</p>
                      <p class="ts-description">"Si estamos juntos, podemos resolver cualquier problema"</p>
                      <div class="team-social-icons">
                          <!-- <a target="_blank" href="#"><i class="fab fa-facebook-f"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-twitter"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-google-plus"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-linkedin"></i></a> -->
                      </div><!--/ social-icons-->
                    </div>
                </div><!--/ Team wrapper end -->
              </div><!-- Team 4 end -->

              <div class="item">
                <div class="ts-team-wrapper">
                    <div class="team-img-wrapper">
                      <img loading="lazy" class="w-100" src="../images/team/susana.jpg" alt="team-img">
                    </div>
                    <div class="ts-team-content">
                      <h3 class="ts-name">Jorge Caldera</h3>
                      <p class="ts-designation">SUPLENTE DE PRESIDENCIA</p>
                      <p class="ts-description">"Para nosotros es un placer ayudar a los docentes"</p>
                      <div class="team-social-icons">
                          <!-- <a target="_blank" href="#"><i class="fab fa-twitter"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-google-plus"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-linkedin"></i></a> -->
                      </div><!--/ social-icons-->
                    </div>
                </div><!--/ Team wrapper end -->
              </div><!-- Team 5 end -->

              <div class="item">
                <div class="ts-team-wrapper">
                    <div class="team-img-wrapper">
                      <img loading="lazy" class="w-100" src="../images/team/jose.jpg" alt="team-img">
                    </div>
                    <div class="ts-team-content">
                      <h3 class="ts-name">Martha García</h3>
                      <p class="ts-designation">SUPLENTE DE TESORERO</p>
                      <p class="ts-description">"Estamos completamente dedicados al personal uclaista"</p>
                      <div class="team-social-icons">
                          <!-- <a target="_blank" href="#"><i class="fab fa-facebook-f"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-twitter"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-google-plus"></i></a>
                          <a target="_blank" href="#"><i class="fab fa-linkedin"></i></a> -->
                      </div><!--/ social-icons-->
                    </div>
                </div><!--/ Team wrapper end -->
              </div><!-- Team 6 end -->

          </div><!-- Team slide end -->
        </div>
    </div><!--/ Content row end -->
  </div><!--/ Container end -->
</section><!--/ Team end -->
   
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
     <!-- shuffle -->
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