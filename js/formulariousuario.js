function funcion() {
    var cedula = document.forms.formulario.cedula.value;
    var clave = document.forms.formulario.clave.value;
    var rol= document.forms.formulario.rol.value;
                                   // Javascript reGex for Name validation
        
            if (cedula == "") {
              event.preventDefault();
                swal("Por favor ingrese una cédula.");
                cedula.focus();
                return false;
            } else if(cedula.length<7){
              event.preventDefault();
              swal("El número de caracteres en el campo de cédula no puede ser menor a 7.");
                cedula.focus();
                return false;
            }else if (clave == "") {
              event.preventDefault();
                swal("Por favor ingrese una clave.");
                clave.focus();
                return false;
            }else if(clave.length<8){
              event.preventDefault();
              swal("El número de caracteres en el campo de clave no puede ser menor a 8.");
                clave.focus();
                return false;
            } else if(clave.length>10){
              event.preventDefault();
              swal("El número de caracteres en el campo de clave no puede ser mayor a 10.");
                clave.focus();
                return false;
            }else if(!/^(?=.{8,10})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).+$/.test(clave)){
              event.preventDefault();
              swal("Tu contraseña no se actualizó. Recuerda que debe tener al menos una letra minúscula, una letra mayúscula, un número y un caracter especial.");
            clave.focus();
            return false;
            }else if (rol == "") {
              event.preventDefault();
                swal("Por favor establezca el rol del usuario.");
                rol.focus();
                return false;
            }
            return true;
        }

