function funcion() {
    var clave = document.forms.formulario.clave.value;
    var regex = /#.*^(?=.{8,20})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$#/
                 
                           // Javascript reGex for Name validation

    if (clave == "") {
      event.preventDefault();
        swal("Por favor ingrese algo en el campo de clave.");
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
    } else if(!/^(?=.{8,10})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).+$/.test(clave)){
      event.preventDefault();
      swal("Tu contraseña no se actualizó. Recuerda que debe tener una letra mayúscula, un número y un caracter especial.");
    clave.focus();
    return false;
    }
    return true;
}