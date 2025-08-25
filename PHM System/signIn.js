document.addEventListener("DOMContentLoaded", () => {
  // Fade in effect
  const fadeElement = document.querySelector('.fade-in');
  if (fadeElement) {
    setTimeout(() => fadeElement.classList.add('show'), 100);
  }

  // Toggle password visibility
  const togglePassword = document.getElementById('togglePassword');
  const passwordField = document.getElementById('password');

  if (togglePassword && passwordField) {
    togglePassword.addEventListener('click', () => {
      const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
      passwordField.setAttribute('type', type);
      togglePassword.textContent = type === 'password' ? '👁️' : '🙈';
    });
  }
});
