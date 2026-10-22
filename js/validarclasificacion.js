function validarClasificacion() {
  var campo = document.getElementById('descripcion_maquinaria');
  var descripcion = campo.value.trim();

  if (descripcion === '') {
    swal('Campo obligatorio', 'Ingresa la clasificación de la maquinaria antes de continuar.', 'warning');
    campo.focus();
    return false;
  }

  if (descripcion.length < 2 || descripcion.length > 100) {
    swal('Revisa el campo', 'La clasificación debe tener entre 2 y 100 caracteres.', 'warning');
    campo.focus();
    return false;
  }

  campo.value = descripcion;
  return true;
}
