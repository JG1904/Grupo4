function filtro() {
    setTimeout(function () {
      $('body').addClass('loaded');
    }, 1000);
  
  
    //FILTRANDO REGISTROS
    $("#filtro").on("click", function (e) {
      e.preventDefault();
  
      loaderF(true);
  
      var carguito = $('select[name=prueba]').val();
      console.log(carguito);
  
      if (carguito != "") {
        $.post("filtrohdd.php", { carguito }, function (data) {
          $("#registro").hide();
          $(".resultadoFiltro").html(data);
          loaderF(false);
        });
      } else {
        $("#loaderFiltro").html('<p style="color:red;  font-weight:bold;">Debe seleccionar un cargo</p>');
      }
    });
  
  
    function loaderF(statusLoader) {
      console.log(statusLoader);
      if (statusLoader) {
        $("#loaderFiltro").show();
        $("#loaderFiltro").html('<img class="img-fluid" src="../images/cargando.svg" style="left:50%; right: 50%; width:50px;">');
      } else {
        $("#loaderFiltro").hide();
      }
    }
  };