function funcion() {

    var marca = document.forms.formulario.marca.value;
    var oficina = document.forms.formulario.oficina.value;
    var nombre = document.forms.formulario.serial.value;
    var costo = document.forms.formulario.costo.value;
    var motivito = document.forms.formulario.motivo.value;
    var status = document.getElementById('estado').value;
    var camara = document.forms.formulario.camara.value;
    var costocamara = document.forms.formulario.costocamara.value;
    // Javascript reGex for Name validation


    if (marca == "") {
        event.preventDefault();
        swal("Por favor seleccione una marca.");
        marca.focus();
        return false;
    } else if (oficina == "") {
        event.preventDefault();
        swal("Por favor seleccione una oficina.");
        oficina.focus();
        return false;
    } else if (motivito == "" && status === '2' || status === '3') {
        event.preventDefault();
        swal("Por favor ingrese el motivo.");
        motivo.focus();
        return false;
    } else if (motivito.length > 50) {
        event.preventDefault();
        swal("El número de caracteres en el campo de motivo no puede ser mayor a 50");
        motivo.focus();
        return false;
    } else if (nombre.length > 50) {
        event.preventDefault();
        swal("El número de caracteres en el campo de número de serie no puede ser mayor a 50.");
        serial.focus();
        return false;
    } else if (camara == "") {
        event.preventDefault();
        swal("Por favor ingrese el número de cámaras.");
        camara.focus();
        return false;
    } else if (camara.length > 10) {
        event.preventDefault();
        swal("El número de caracteres en el campo de n° de cámaras no puede ser mayor a 10.");
        camara.focus();
        return false;
    } else if (costocamara == "") {
        event.preventDefault();
        swal("Por favor ingrese el costo de las cámaras.");
        costocamara.focus();
        return false;
    } else if (costocamara.length > 10) {
        event.preventDefault();
        swal("El número de caracteres en el campo de costo de cámaras no puede ser mayor a 10.");
        costocamara.focus();
        return false;
    } else if (costo == "") {
        event.preventDefault();
        swal("Por favor ingrese el costo de DVR.");
        costo.focus();
        return false;
    } else if (costo.length > 10) {
        event.preventDefault();
        swal("El número de caracteres en el campo de costo de DVR no puede ser mayor a 10.");
        costo.focus();
        return false;
    }


    return true;
}