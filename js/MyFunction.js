
function myFunction() {
var myInput = document.getElementById("myInput");
var length = document.getElementById("length");
if (myInput.type === "password") {
myInput.type = "text";
} else {
myInput.type = "password";
}
}
