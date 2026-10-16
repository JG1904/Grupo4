function funcion() {

    var fechaini = document.forms.formulario.fechaini.value;
    var cantini = document.forms.formulario.cantini.value;
    var fechaactual = document.forms.formulario.fechaactual.value;
    var cantactual = document.forms.formulario.cantactual.value;
    var dineroini = document.forms.formulario.dineroini.value;
    var dineroactual = document.forms.formulario.dineroactual.value;
    // Javascript reGex for Name validation
  
  
    if (fechaini == "") {
      event.preventDefault();
      swal("Por favor seleccione una fecha de reporte inicial.");
      fechaini.focus();
      return false;
    } else if (cantini == "") {
      event.preventDefault();
      swal("Por favor, escriba la cantidad inicial de asociados.");
      cantini.focus();
      return false;
    } else if (dineroini == "") {
      event.preventDefault();
      swal("Por favor ingrese la cantidad pagada en el reporte inicial.");
      dineroini.focus();
      return false;
    }  else if (fechaactual == "") {
        event.preventDefault();
        swal("Por favor seleccione una fecha de reporte actual.");
        fechaactual.focus();
        return false;
      } else if (cantactual == "") {
        event.preventDefault();
        swal("Por favor, escriba la cantidad actual de asociados.");
        cantactual.focus();
        return false;
      } else if (dineroactual == "") {
        event.preventDefault();
        swal("Por favor ingrese la cantidad pagada en el reporte actual.");
        dineroactual.focus();
        return false;
      }  else if (cantini.length > 10) {
      event.preventDefault();
      swal("El número de caracteres en el campo de cantidad inicial de asociados no puede ser mayor a 10");
      cantini.focus();
      return false;
    } else if (cantactual.length > 10) {
        event.preventDefault();
        swal("El número de caracteres en el campo de cantidad actual de asociados no puede ser mayor a 10");
        cantactual.focus();
        return false;
      } else if (dineroini.length > 20) {
        event.preventDefault();
        swal("El número de caracteres en el campo de cantidad inicial pagada no puede ser mayor a 20");
        dineroini.focus();
        return false;
      } else if (dineroactual.length > 20) {
        event.preventDefault();
        swal("El número de caracteres en el campo de cantidad actual pagada no puede ser mayor a 20");
        dineroactual.focus();
        return false;
      } else if (parseInt(cantactual) > parseInt(cantini)) {
        event.preventDefault();
        swal("La cantidad actual de asociados no puede ser mayor que la cantidad inicial.");
        cantactual.focus();
        return false;
    } else if (parseInt(dineroactual) > parseInt(dineroini)) {
        event.preventDefault();
        swal("La cantidad actual de dinero pagado no puede ser mayor que la cantidad inicial.");
        dineroactual.focus();
        return false;
    }
  
  
    return true;
  }