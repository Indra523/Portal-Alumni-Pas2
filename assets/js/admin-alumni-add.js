const passwordToggle = document.querySelector('.alumni-admin-password-toggle');

if (passwordToggle) {
    const password = document.getElementById(passwordToggle.getAttribute('aria-controls'));
    passwordToggle.hidden = false;

    passwordToggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(show));
    });
}

(document.querySelector('.alumni-admin-create [aria-invalid="true"]') ?? document.querySelector('.alumni-admin-create-error'))?.focus();
