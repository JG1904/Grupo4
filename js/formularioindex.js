function funcion() {
   
    var cedula = document.forms.formulario.cedula.value;
    var pass = document.forms.formulario.pass.value;
    var final = document.forms.formulario.final.value;
    var motivo = document.forms.formulario.motivo.value;
                           // Javascript reGex for Name validation
 
    if (cedula == "") {
      event.preventDefault();
        swal("Por favor escriba la cédula.");
       cedula.focus();
        return false;
    }else if(!/^[0-9]+$/.test(cedula)){
     event.preventDefault();
        swal("Solo puede escribir números en el campo de cédula.");
       cedula.focus();
        return false;
    }else if (cedula.length>8) {
      event.preventDefault();
        swal("El número de caracteres en el campo de cédula no puede ser mayor a 8.");
       cedula.focus();
        return false;
    }  else if(cedula.length<7){
      event.preventDefault();
      swal("El número de caracteres en el campo de cédula no puede ser menor a 7.");
        cedula.focus();
        return false;
    } else if (pass == "") {
      event.preventDefault();
        window.alert("Por favor escriba la clave.");
       pass.focus();
        return false;
    }
 
 
    return true;
 }