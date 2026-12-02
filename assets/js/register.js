const passwordToggle = document.querySelector('.registration-password-toggle');
if (passwordToggle) {
    const password = document.getElementById(passwordToggle.getAttribute('aria-controls'));
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(show));
    });
}

document.querySelector('[data-registration-errors]')?.focus();
