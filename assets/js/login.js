const passwordField = document.getElementById('password');
const passwordToggle = document.querySelector('.login-toggle');

passwordToggle.hidden = false;
passwordToggle.addEventListener('click', () => {
    const show = passwordField.type === 'password';
    passwordField.type = show ? 'text' : 'password';
    const action = show ? 'Sembunyikan' : 'Tampilkan';
    passwordToggle.textContent = action;
    passwordToggle.setAttribute('aria-label', action + ' kata sandi');
});

document.querySelector('[data-login-errors]')?.focus();
