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
    <title>Calculadora de Préstamos - CAPUCLA</title>

    <!-- Mobile Specific Metas
   ================================================== -->
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Construction Html5 Template">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name=author content="Themefisher">
    <meta name=generator content="Themefisher Constra HTML Template v1.0">

    <!-- Favicon
   ================================================== -->
    <link rel="icon" type="image/png" href="../images/logopal.jpg">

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
    <script type="text/javascript" src="../js/sorttable.js"></script>
    <script type="text/javascript" src="../js/myinput.js"></script>
    <script type="text/javascript" src="../js/filtrofecha1.js"></script>
    <script>
        function enviarFormulario() {

            var monto = document.getElementById('monto').value;
            var interes = document.getElementById('interes').value;
            var cuotas = document.getElementById('cuotas').value;
            var resultado = document.getElementById('resultado').innerText; // Obtener el contenido de texto del elemento
            var resultado1 = document.getElementById('resultado1').innerText; // Obtener el contenido de texto del elemento
            var resultado2 = document.getElementById('resultado2').innerText;
            var resultado3 = document.getElementById('resultado3').innerText;
            var resultado4 = document.getElementById('resultado4').innerText;
            var resultado5 = document.getElementById('resultado5').innerText;
            var resultado6 = document.getElementById('resultado6').innerText;
            var resultado7 = document.getElementById('resultado7').innerText;
            var resultado8 = document.getElementById('resultado8').innerText;
            // Modificar el formato de los datos para enviar al servidor
            var interesIndex = resultado2.indexOf('Interés'); // Obtener el índice de la palabra "Interés"
            var datosDespuesInteres = resultado2.substring(interesIndex + 7); // Obtener los datos después de "Interés"
            

            // Crear un objeto con los datos necesarios
            var data = {
                monto: monto,
                interes: interes,
                cuotas: cuotas,
                resultado: resultado,
                resultado1: resultado1,
                resultado2: resultado2,
                resultado3: resultado3,
                resultado4: resultado4,
                resultado5: resultado5,
                resultado6: resultado6,
                resultado7: resultado7,
                resultado8: resultado8
            };

            // Verificar que el valor de datosDespuesInteres sea correcto
            console.log("datosDespuesInteres: " + datosDespuesInteres);

            // Verificar que el valor de data sea correcto
            console.log("data: " + JSON.stringify(data));

            // Enviar los datos al servidor-side PHP script
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'cuotareporte.php', true);
            xhr.setRequestHeader('Content-type', 'application/json'); // Establecer el tipo de contenido como JSON
            xhr.responseType = 'blob'; // Establecer el tipo de respuesta como blob
            xhr.send(JSON.stringify(data)); // Convertir el objeto a JSON y enviarlo al servidor

            // Manejar la respuesta del servidor
            xhr.onload = function() {
                if (xhr.status === 200) {
                    // Crear una URL de blob para el PDF
                    var blob = new Blob([xhr.response], {
                        type: 'application/pdf'
                    });
                    var url = URL.createObjectURL(blob);

                    // Abrir el PDF en una nueva ventana
                    window.open(url, '_blank');
                } else {
                    // Manejar cualquier error del servidor
                    alert('Error al generar el PDF');
                }
            };
        }
    </script>
    <script>
function calcularCuota() {
    
    var montoPrestamo = document.getElementById("monto").value;
    var interesAnual = document.getElementById("interes").value;
    var numeroCuotas = document.getElementById("cuotas").value;
    interesAnual = interesAnual / 100;
    interesMensual = interesAnual / 12;

    // Deducting 6% from the loan amount
    var cgo = montoPrestamo * 0.06;

    montoPrestamo = montoPrestamo - (montoPrestamo * 0.06);

    var cuota = montoPrestamo * (interesMensual / (1 - Math.pow((1 + interesMensual), -numeroCuotas)));


    var interesTotal = 0;
    var capitalTotal = 0;
    var cuotasArray = [];
  
    for (var i = 0; i < numeroCuotas - 1; i++) { // Adjusted the loop condition to exclude the last month
        var interesMensualPago = montoPrestamo * interesMensual;
        var interesBancario = cuota * 0.05;
        var interescapucla = cuota * 0.01; // 5% of the installment as bank interest
        interesTotal += interesMensualPago;
        capitalTotal += (cuota - interesMensualPago - interesBancario);
        montoPrestamo -= (cuota - interesMensualPago - interesBancario);
        if (i == numeroCuotas - 1) {
            var userCuota = cuota - interesBancario - interescapucla + montoPrestamo;
        } else {
            var userCuota = cuota - interesBancario - interescapucla;
        }

        cuotasArray.push({
            interes: interesMensualPago.toFixed(2),
            interesBancario: interesBancario.toFixed(2),
            capital: (cuota - interesMensualPago - interesBancario).toFixed(2),
            saldo: montoPrestamo.toFixed(2),
            interescapucla: interescapucla.toFixed(2),
            userCuota: userCuota.toFixed(2)
        });
    }

    // Last month's installment with remaining balance
    var interesMensualPago = montoPrestamo * interesMensual;
    var interesBancario = cuota * 0.05;
    var interescapucla = cuota * 0.01; // 5% of the installment as bank interest
    interesTotal += interesMensualPago;
    var capital = montoPrestamo;
    capitalTotal += capital;
    montoPrestamo = 0;
    total = interesTotal + capitalTotal;




    var cashUtility = cgo - totalInteresBancario; // Calculate Utilidad de Caja

    cuotasArray.push({
        interes: interesMensualPago.toFixed(2),
        interesBancario: interesBancario.toFixed(2),
        capital: capital.toFixed(2),
        saldo: montoPrestamo.toFixed(2),
        interescapucla: interescapucla.toFixed(2),
        userCuota: userCuota.toFixed(2)
    });
    var totalInteresBancario = cuotasArray.reduce((total, cuota) => total + parseFloat(cuota.interesBancario), 0);
    var totalInterescapucla = cuotasArray.reduce((total, cuota) => total + parseFloat(cuota.interescapucla), 0);
    var cashUtility = cgo - totalInteresBancario;

    document.getElementById("resultado7").innerHTML = "Utilidad de Caja (equivalente a " + cgo.toFixed(2) + " " + "Bs." + " - " + totalInteresBancario.toFixed(2) + " " + "Bs." + "): " + cashUtility.toFixed(2) + " Bs." + "<br>";
    document.getElementById("resultado5").innerHTML = "Total de comisión bancaria: " + totalInteresBancario.toFixed(2) + " " + " Bs." + "<br>";
    document.getElementById("resultado8").innerHTML = "Total de comisión de CAPUCLA: " + totalInterescapucla.toFixed(2) + " " + " Bs." + "<br>";
    document.getElementById("resultado").innerHTML = "Cuota mensual: " + cuota.toFixed(2) + " Bs. ";

    document.getElementById("resultado1").innerHTML = "Interés total: " + interesTotal.toFixed(2) + " " + " Bs." + "<br>";

    document.getElementById("resultado3").innerHTML = "Capital total: " + capitalTotal.toFixed(2) + " " + " Bs." + "<br>";
    
    document.getElementById("resultado4").innerHTML = "Total del monto de cuotas: " + total.toFixed(2) + " " + " Bs." + "<br>";
       document.getElementById("resultado6").innerHTML = "Total de CGO (equivalente a " + document.getElementById('monto').value + " Bs. x 6%): " + cgo.toFixed(2) + " " + " Bs." + "<br>";
       document.getElementById("resultado2").innerHTML = cuotasArray.map((cuota, index) => "<b>Mes " + (index + 1) + "</b>: Interés " + cuota.interes + " " + "Bs." + ", Interés-Bancario " + cuota.interesBancario + " " + "Bs." + ", Comisión-CAPUCLA " + cuota.interescapucla + " " + "Bs." + ", Capital " + cuota.capital + " " + "Bs." + ", Cuota a pagar " + cuota.userCuota + " " + "Bs." + ", Saldo " + cuota.saldo + " " + "Bs.").join("<br> ");
}
    </script>
    <script>
        function validarCampos() {
            var monto = document.getElementById("monto").value;
            var interes = document.getElementById("interes").value;
            var cuotas = document.getElementById("cuotas").value;

            if (monto === "" || interes === "" || cuotas === "") {
                alert("Por favor, complete todos los campos antes de calcular la cuota.");
                return false;
            }
            return true;
        }
    </script>

</head>

<body>
    <?php
    include 'header.php';
    ?>
    <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/bombero2.jpg)">
        <div class="banner-text">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="banner-heading">
                            <h1 class="banner-title">Nóminas</h1>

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
                    <div style="max-width: 700px; margin: 0 auto; background-color: #fff; padding: 20px; border-radius: 5px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);">
                        <h2>Calculadora de Préstamos</h2>
                        <br>
                        <label for="monto">Monto del préstamo:</label>
                        <input type="number" id="monto">
                        <br>
                        <br>
                        <label for="interes">Tasa de interés anual (%):</label>
                        <input type="number" id="interes">
                        <br>
                        <br>
                        <label for="cuotas">Número de cuotas:</label>
                        <input type="number" id="cuotas">
                        <br>
                        <br>
                        <button class="btn btn-primary" onclick="if(validarCampos()) calcularCuota()">Calcular cuota</button>
                        <button class="btn btn-primary" onclick="enviarFormulario()">Generar Reporte</button>
                        <br>
                        <br>
                        <a target = "_blank" href="https://docs.google.com/spreadsheets/d/1HLRfBt8NwGvEDN9Rau6TDm1pG-UyUqB_/edit?usp=drive_link&ouid=100923594526365765578&rtpof=true&sd=true" class="btn btn-info">Cálculo de Préstamos (Documento de Excel)</a>
                    </div>
                    <p id="resultado"></p>
                    <p id="resultado1"></p>
                    <p id="resultado3"></p>
                    <p id="resultado4"></p>
                    <p id="resultado5"></p>
                    <p id="resultado6"></p>
                    <p id="resultado7"></p>
                    <p id="resultado8"></p>
                    <p id="resultado2"></p>
                </div>
            </div>
        </div>
    </section><!-- Main container end -->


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
    <!-- shuffle v-->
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