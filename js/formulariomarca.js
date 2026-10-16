function funcion() {
   
    var inputNombre = document.forms.formulario.marca_maquinaria;

    var nombre = inputNombre.value;

    if (nombre == "") {

      swal("Por favor, ingrese el nombre de una marca.");
      inputNombre.focus();
      return false;

    } else if(nombre.length<2) {

      swal("El número de caracteres en el campo de nombre de marca no puede ser menor a 2.");
      inputNombre.focus();
      return false;

    } else if(nombre.length>100) {

      swal("El número de caracteres en el campo de nombre de marca no puede ser mayor a 100.");
      inputNombre.focus();
      return false;

    }

    return true;
}
