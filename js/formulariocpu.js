function funcion() {
   
    var nombre = document.forms.formulario.marca.value;
    var oficina = document.forms.formulario.oficina.value;
    var proc = document.forms.formulario.proc.value;
    var memo = document.forms.formulario.memo.value;
    var windows = document.forms.formulario.windows.value;
    var ip = document.forms.formulario.ip.value;
    var numero = document.forms.formulario.serial.value;
    var motivito = document.forms.formulario.motivo.value;
    var status = document.getElementById('estado').value;
    var costo = document.forms.formulario.costo.value;
                           // Javascript reGex for Name validation
 
    if (nombre == "") {
      event.preventDefault();
        swal("Por favor seleccione una marca.");
       marca.focus();
        return false;
     }else if (oficina == "") {
      event.preventDefault();
        swal("Por favor seleccione una oficina.");
       oficina.focus();
        return false;
    }else if (proc == "") {
        event.preventDefault();
          swal("Por favor llene el campo de tamaño del procesador.");
         proc.focus();
          return false;
      }else if(proc.length<3){
        event.preventDefault();
        swal("El número de caracteres en el campo de tamaño del procesador no puede ser menor a 3.");
          proc.focus();
          return false;
      }else if(proc.length>50){
        event.preventDefault();
        swal("El número de caracteres en el campo de tamaño del procesador no puede ser mayor a 50.");
          proc.focus();
          return false;
      }else if (memo == "") {
        event.preventDefault();
          swal("Por favor llene el campo de tamaño de la memoria.");
         memo.focus();
          return false;
      }else if(memo.length<3){
        event.preventDefault();
        swal("El número de caracteres en el campo de tamaño de la memoria no puede ser menor a 3.");
          memo.focus();
          return false;
      }else if(memo.length>50){
        event.preventDefault();
        swal("El número de caracteres en el campo de tamaño de la memoria no puede ser mayor a 50.");
          memo.focus();
          return false;
      }else if (windows == "") {
        event.preventDefault();
          swal("Por favor seleccione un sistema operativo.");
         windows.focus();
          return false;
      }else if (ip == "") {
        event.preventDefault();
          swal("Por favor escriba una dirección IP.");
         ip.focus();
          return false;
      }else if (ip.length>50) {
        event.preventDefault();
          swal("El número de caracteres en el campo de dirección IP no puede ser mayor a 50.");
         ip.focus();
          return false;
      }else if(motivito =="" && status === '2' || status === '3' ){
        event.preventDefault();
          swal("Por favor ingrese el motivo.");
          motivo.focus();
          return false;
      }else if(motivito.length >50 ){
        event.preventDefault();
          swal("El número de caracteres en el campo de motivo no puede ser mayor a 50");
          motivo.focus();
          return false;
      }else if (nombre.length>50) {
        event.preventDefault();
          swal("El número de caracteres en el campo de número de serie no puede ser mayor a 50.");
          serial.focus();
          return false;
      } else if (costo == "") {
        event.preventDefault();
          swal("Por favor ingrese el costo.");
          costo.focus();
          return false;
      } else if (costo.length>10) {
        event.preventDefault();
          swal("El número de caracteres en el campo de costo no puede ser mayor a 10.");
          costo.focus();
          return false;
      } 

 
 
    return true;
 }