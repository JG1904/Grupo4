function funcion() {
   
    var nombre =
        document.forms.formulario.nombre.value;
    var numero = document.forms.formulario.numero.value;
    var personal = document.forms.formulario.personal.value;
                           // Javascript reGex for Name validation

    if (nombre == "") {
      event.preventDefault();
        swal("Por favor ingrese el nombre de una oficina.");
        nombre.focus();
        return false;
    }else if(nombre.length<3){
      event.preventDefault();
      swal("El número de caracteres en el campo de nombre de oficina no puede ser menor a 3.");
        nombre.focus();
        return false;
    }else if(nombre.length>50){
      event.preventDefault();
      swal("El número de caracteres en el campo de nombre de oficina no puede ser mayor a 50.");
        nombre.focus();
        return false;
    }else if (numero == "") {
        event.preventDefault();
          swal("Por favor ingrese el nùmero de oficina.");
          numero.focus();
          return false;
    }else if(numero.length<1){
        event.preventDefault();
        swal("El número de caracteres en el campo de nùmero de oficina no puede ser menor a 1.");
          numero.focus();
          return false;
    }else if(numero.length>10){
        event.preventDefault();
        swal("El número de caracteres en el campo de nùmero de oficina no puede ser mayor a 10.");
          numero.focus();
          return false;
      }else if (personal== "") {
        event.preventDefault();
          swal("Por favor ingrese la cantidad de personal.");
          personal.focus();
          return false;
      }else if(personal.length<1){
        event.preventDefault();
        swal("El número de caracteres en el campo de nùmero de personal no puede ser menor a 1.");
          personal.focus();
          return false;
    }else if(personal.length>10){
        event.preventDefault();
        swal("El número de caracteres en el campo de nùmero de personal no puede ser mayor a 10.");
          personal.focus();
          return false;
      }


    return true;
}