document.getElementById("resetForm").addEventListener("submit", function(e) {
  e.preventDefault();
  
  let email = document.getElementById("email").value;
  
  if (email.trim() === "") {
    alert("Please enter your email.");
    return;
  }
  
  // Simulate email sending
  alert("A reset link has been sent to " + email);
  document.getElementById("resetForm").reset();
});
