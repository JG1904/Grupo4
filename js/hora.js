function hora(){
  // Obtener los elementos de entrada de hora de salida y hora de llegada
  var salidaInput = document.getElementById("eventStart");
  var llegadaInput = document.getElementById("eventEnd");

  // Agregar un evento al cambio de la hora de salida
  salidaInput.addEventListener("change", function() {
    // Establecer la hora de salida como el valor mínimo de la hora de llegada
    llegadaInput.min = salidaInput.value;
  });

  // Agregar un evento al cambio de la hora de llegada
  llegadaInput.addEventListener("change", function() {
    // Verificar si la hora de llegada es anterior a la hora de salida
    if (llegadaInput.value < salidaInput.value) {
      swal("La hora de llegada tiene que ser inferior a la hora de salida");
      llegadaInput.value = salidaInput.value; // Establecer la hora de salida como la hora de llegada
    }
  });
}