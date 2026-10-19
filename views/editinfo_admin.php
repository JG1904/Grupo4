
<?php

include "../bd/bd.php";


if(isset($_GET['editId']) && !empty($_GET['editId'])) 
  {
    $editId = $_GET['editId'];
    $a = new bddatos();
    $b = $a->usuario1($editId);
  }

if (isset($_POST['update'])) 
{
  if (!empty($_POST['cedula'])) 
  {
      $a = new bddatos();
      $insertar = $a->actualizar_usuario($_POST);
  }
}

?>
 <!DOCTYPE html>
   <html lang="en">
   <head>
   
     <!-- Basic Page Needs
   ================================================== -->
     <meta charset="utf-8">
<<<<<<< HEAD
     <title>Editar información personal - Ingeniería Grupo 4</title>
=======
     <title>Editar información personal - CAPUCLA</title>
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
            <h1 class="banner-title">Usuarios</h1>
            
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
           <h3 class="section-sub-title">Editar información personal</h3>
         </div>
       </div>
       <!--/ Title row end -->
       <div class="container">


  <form action="editinfo_admin.php" method="POST">
    <div class="form-group">
    <label> Cédula </label>
    <input readonly="" value="<?php echo $b['cedula'];?>" type="text" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)" onkeypress="return isNumberKey(event)" name="cedula" class="form-control">
    </div>
    <div class="form-group">
    <label>Clave </label>
    <input type="password"  value="<?php echo $b['clave'];?>" minlength="8" maxlength="10" name="clave" class="form-control" required="">
    </div>
    <div class="form-group">
      <label for="">Rol</label>
      <select class="form-control"   value="<?php echo $b['rol'];?>" name="rol">
                     <?php
                         $query = $a ->rol();
                         foreach ($query as $fila) 
                         {
                            if ($b['rol'] == $fila['id_rol']) 
                            {
                              $cond = "selected=selected";
                            }
                            else 
                            {
                              $cond = "";  
                            }
                            echo "<option value='".$fila['id_rol']."'$cond>".$fila['nombre']."</option>";
                         }
                     ?>
            </select>
    </div>
    <div class="form-group">
      <label for="">Estatus</label>
      <select class="form-control"   value="<?php echo $b['estatus1'];?>" name="sta">
                     <?php
                         $query = $a ->estado();
                         foreach ($query as $fila) 
                         {
                            if ($b['estatus1'] == $fila['codigo_estado']) 
                            {
                              $cond = "selected=selected";
                            }
                            else 
                            {
                              $cond = "";  
                            }
                            echo "<option value='".$fila['codigo_estado']."'$cond>" . $fila['estado']."</option>";
                         }
                     ?>
            </select>
            <br>
      <Center><input type="submit" name="update" class="btn btn-primary" value="Actualizar"></Center>
    </div>
    
  </form>
</div>
     </div><!-- Container end -->
   </section><!-- Main container end -->
<br>
<br>
   <footer>
       <div class="copyright">
         <div class="container">
           <div class="row align-items-center">
             <div class="col-md-6">
               <div class="copyright-info">
                 <span>Copyright &copy; <script>
                     document.write(new Date().getFullYear())
                   </script>, Derechos reservados</span>
               </div>
             </div>
   
             <!-- <div class="col-md-6">
               <div class="footer-menu text-center text-md-right">
                 <ul class="list-unstyled">
                   <li><a href="about.html">About</a></li>
                   <li><a href="team.html">Our people</a></li>
                   <li><a href="faq.html">Faq</a></li>
                   <li><a href="news-left-sidebar.html">Blog</a></li>
                   <li><a href="pricing.html">Pricing</a></li>
                 </ul>
               </div>
             </div> -->
           </div><!-- Row end -->
   
           <div id="back-to-top" data-spy="affix" data-offset-top="10" class="back-to-top position-fixed">
             <button class="btn btn-primary" title="Back to Top">
               <i class="fa fa-angle-double-up"></i>
             </button>
           </div>
   
         </div><!-- Container end -->
       </div><!-- Copyright end -->
     </footer><!-- Footer end -->
   
   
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
   
     <script>
        (function(document) {
            'use strict';

            var TableFilter = (function(myArray) {
                var search_input;

                function _onInputSearch(e) {
                    search_input = e.target;
                    var tables = document.getElementsByClassName(search_input.getAttribute('data-table'));
                    myArray.forEach.call(tables, function(table) {
                        myArray.forEach.call(table.tBodies, function(tbody) {
                            myArray.forEach.call(tbody.rows, function(row) {
                                var text_content = row.textContent.toLowerCase();
                                var search_val = search_input.value.toLowerCase();
                                row.style.display = text_content.indexOf(search_val) > -1 ? '' : 'none';
                            });
                        });
                    });
                }

                return {
                    init: function() {
                        var inputs = document.getElementsByClassName('search-input');
                        myArray.forEach.call(inputs, function(input) {
                            input.oninput = _onInputSearch;
                        });
                    }
                };
            })(Array.prototype);

            document.addEventListener('readystatechange', function() {
                if (document.readyState === 'complete') {
                    TableFilter.init();
                }
            });

        })(document);
    </script>
     <!-- Google Map API Key-->
     <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCcABaamniA6OL5YvYSpB3pFMNrXwXnLwU" defer></script>
     <!-- Google Map Plugin-->
     <script src="../plugins/google-map/map.js" defer></script>
   
     <!-- Template custom -->
     <script src="../js/script.js"></script>
   
     </div><!-- Body inner end -->
     </body>
   
     </html>