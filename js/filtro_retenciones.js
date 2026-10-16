function filtro() {
    setTimeout(function(){
      $('body').addClass('loaded');
    }, 1000);


//FILTRANDO REGISTROS
$("#filtro").on("click", function(e){ 
e.preventDefault();

loaderF(true);

var f_ingreso = $('input[name=inicio]').val();
var f_fin = $('input[name=final]').val();
console.log(f_ingreso + '' + f_fin);

if(f_ingreso !="" && f_fin !=""){
  $.post("filtroretencionesadmin.php", {f_ingreso, f_fin}, function (data) {
    $("#registro").hide();
    $(".resultadoFiltro").html(data);
    loaderF(false);
  });  
}else{
  $("#loaderFiltro").html('<p style="color:red;  font-weight:bold;">Debe seleccionar ambas fechas</p>');
}
} );


function loaderF(statusLoader){
  console.log(statusLoader);
  if(statusLoader){
    $("#loaderFiltro").show();
    $("#loaderFiltro").html('<img class="img-fluid" src="../images/cargando.svg" style="left:50%; right: 50%; width:50px;">');
  }else{
    $("#loaderFiltro").hide();
  }
}
};
