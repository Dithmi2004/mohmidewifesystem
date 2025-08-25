document.addEventListener("DOMContentLoaded", () => {
  const fadeEls = document.querySelectorAll('.fade-in, .slide-up');

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('show');
      }
    });
  }, { threshold: 0.2 });

  fadeEls.forEach(el => observer.observe(el));

  // Redirect buttons to sign-in page
  const signInButtons = document.querySelectorAll('.signin-btn');
  signInButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      window.location.href = 'signin.php'; // replace with your sign-in page path
    });
  });
});