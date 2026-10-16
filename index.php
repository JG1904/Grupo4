<?php
      $error_cedula = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<title>Bienvenido</title>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
<!--===============================================================================================-->	
	<link rel="icon" type="image/png" href="theme/images/logopal.jpg"/>
	<link rel="icon" type="image/png" href="images/logopal.jpg">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="vendor/bootstrap/css/bootstrap.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="fonts/font-awesome-4.7.0/css/font-awesome.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="fonts/Linearicons-Free-v1.0.0/icon-font.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="vendor/animate/animate.css">
<!--===============================================================================================-->	
	<link rel="stylesheet" type="text/css" href="vendor/css-hamburgers/hamburgers.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="vendor/animsition/css/animsition.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="vendor/select2/select2.min.css">
<!--===============================================================================================-->	
	<link rel="stylesheet" type="text/css" href="vendor/daterangepicker/daterangepicker.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="css/util.css">
	<link rel="stylesheet" type="text/css" href="css/main.css">
	<script src="js/sweetalert.js"></script>
	<script src="js/isnumberkey.js"></script>
	<script src="js/MyFunction.js"></script>
<!--===============================================================================================-->
</head>
<body style="background-color: #666666;">
	
	<div class="limiter">
		<div class="container-login100">
			<div class="wrap-login100">
				<form action="controller/inicio.php" autocomplete="off" onsubmit="return funcion()" name="formulario" id="formulario" method="Post" class="login100-form validate-form">
					<span class="login100-form-title p-b-43">
						Iniciar sesión
					</span>
					<?php
  if (isset($_GET['msg3']) == "danger") {
    echo "<div class='alert alert-danger alert-dismissible'>
            <button type='button' class='close' data-dismiss='alert'>&times;</button>
           El usuario ingresado no existe
          </div>";
    } 
  ?>				<div>
					<div class="form-group">Cédula de identidad</div>
</div>
					<div class="wrap-input100 validate-input" data-validate = "Coloque su cédula de identidad">
						<input class="input100" maxlength="8" onkeypress="return isNumberKey(event)" type="text" name="cedula">
						<span class="focus-input100"></span>
						<span class="text-danger"><?php echo $error_cedula; ?></span>  
						
					</div>
					
					<br>
					<div>
					<div class="form-group">Contraseña</div>
</div>
					<div class="wrap-input100 validate-input" autocomplete="off" data-validate="Se requiere una clave">
						<input class="input100" minlength="8" autocomplete="off" id="myInput" maxlength="10" type="password" name="pass">
						<span class="focus-input100"></span>
					</div>
					<div class="form-group">
    <input type="checkbox" onclick="myFunction()"> Ver clave
    </div>
					
			
					<br>
					<br>
					<div class="container-login100-form-btn">
						<input type="submit" class="login100-form-btn" value="Ingresar" name="ingresar">
					</div>
					
					
				</form>

				<div class="login100-more" style="background-image: url('1.jpg');">
				</div>
			</div>
		</div>
	</div>
		
<!--===============================================================================================-->
	<script src="vendor/jquery/jquery-3.2.1.min.js"></script>
<!--===============================================================================================-->
	<script src="vendor/animsition/js/animsition.min.js"></script>
<!--===============================================================================================-->
	<script src="vendor/bootstrap/js/popper.js"></script>
	<script src="vendor/bootstrap/js/bootstrap.min.js"></script>
<!--===============================================================================================-->
	<script src="vendor/select2/select2.min.js"></script>
<!--===============================================================================================-->
	<script src="vendor/daterangepicker/moment.min.js"></script>
	<script src="vendor/daterangepicker/daterangepicker.js"></script>
<!--===============================================================================================-->
	<script src="vendor/countdowntime/countdowntime.js"></script>
<!--===============================================================================================-->
	<script src="js/main.js"></script>

</body>
</html>