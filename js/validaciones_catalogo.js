function validarTextoCatalogo(idCampo, etiqueta) {
  var campo = document.getElementById(idCampo);
  var valor = campo.value.trim();

  if (valor === '') {
    swal('Campo obligatorio', 'Ingresa ' + etiqueta + ' antes de continuar.', 'warning');
    campo.focus();
    return false;
  }

  if (valor.length < 2 || valor.length > 100) {
    swal('Revisa el campo', etiqueta.charAt(0).toUpperCase() + etiqueta.slice(1) + ' debe tener entre 2 y 100 caracteres.', 'warning');
    campo.focus();
    return false;
  }

  campo.value = valor;
  return true;
}

function validarCliente() {
  return validarTextoCatalogo('nombre_cliente', 'el nombre del cliente');
}

function validarModelo() {
  return validarTextoCatalogo('modelo_maquinaria', 'el modelo de la maquinaria');
}

function validarMaquinaria() {
  return validarTextoCatalogo('marca_maquinaria', 'la marca de la maquinaria');
}

function validarPropiedad() {
  return validarTextoCatalogo('propiedad_maquinaria', 'la empresa propietaria de la maquinaria');
}

function validarTipoGasto() {
  return validarTextoCatalogo('tipo_gasto', 'el tipo de gasto');
}

function validarTipoDeduccion() {
  return validarTextoCatalogo('tipo_deduccion', 'el tipo de deducción');
}

function validarTipoEtapa() {
  return validarTextoCatalogo('tipo_etapa', 'el tipo de etapa de proyecto');
}

function validarTipoUnidad() {
  return validarTextoCatalogo('tipo_unidad', 'el tipo de unidad');
}

function validarTipoIngreso() {
  return validarTextoCatalogo('tipo_ingreso', 'el tipo de ingreso');
}
