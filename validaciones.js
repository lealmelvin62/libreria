document.addEventListener('DOMContentLoaded', () => {
  const passwordField = document.getElementById('password');
  const helpText = document.getElementById('passwordHelp');

  if (passwordField && helpText) {
    passwordField.addEventListener('input', function () {
      const password = this.value;
      const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\\d).{6,}$/;
      helpText.textContent = !regex.test(password)
        ? 'La contraseña debe tener al menos 6 caracteres, incluir una mayúscula, una minúscula y un número.'
        : '';
    });
  }
});
