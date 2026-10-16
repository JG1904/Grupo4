function funcion() {
   
    var nombre =
        document.forms.formulario.windows.value;
                           // Javascript reGex for Name validation

    if (nombre == "") {
      event.preventDefault();
        swal("Por favor ingrese el nombre de una versiòn de Windows.");
        nombre.focus();
        return false;
    }else if(nombre.length<3){
      event.preventDefault();
      swal("El número de caracteres en el campo de nombre de la versiòn de Windows no puede ser menor a 3.");
        nombre.focus();
        return false;
    }else if(nombre.length>50){
      event.preventDefault();
      swal("El número de caracteres en el campo de nombre de la versiòn de Windows no puede ser mayor a 50.");
        nombre.focus();
        return false;
    }


    return true;
}