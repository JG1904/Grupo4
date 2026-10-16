function validateForm() {
  var fileInput = document.getElementById("fileInput");
  var allowedExtensions = /(\.txt|\.dvr)$/i; // Regular expression to match allowed file extensions

  if (fileInput.files.length === 0) {
    swal("Por favor, seleccione un archivo");
    return false; // Prevent form submission
  }

  var fileName = fileInput.files[0].name;
  if (!allowedExtensions.test(fileName)) {
    swal("Por favor, seleccione un archivo con extensión .txt o .dvr");
    return false; // Prevent form submission
  }

  return true; // Allow form submission
}