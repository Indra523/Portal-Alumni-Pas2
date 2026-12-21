const passwordToggle = document.querySelector('.alumni-admin-password-toggle');
const passwordGenerate = document.querySelector('.alumni-admin-password-generate');

if (passwordToggle) {
    const password = document.getElementById(passwordToggle.getAttribute('aria-controls'));
    passwordToggle.hidden = false;

    passwordToggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(show));
        passwordToggle.textContent = show ? 'Sembunyikan' : 'Tampilkan';
    });
}

if (passwordGenerate) {
    const targetInput = document.getElementById(passwordGenerate.dataset.target);
    passwordGenerate.hidden = false;

    passwordGenerate.addEventListener('click', () => {
        if (!targetInput) return;
        const charset = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        const buf = new Uint32Array(10);
        crypto.getRandomValues(buf);
        let generated = 'Pas2-';
        for (let i = 0; i < 6; i++) {
            generated += charset[buf[i] % charset.length];
        }
        targetInput.value = generated;
        targetInput.type = 'text';
        if (passwordToggle) {
            passwordToggle.setAttribute('aria-pressed', 'true');
            passwordToggle.textContent = 'Sembunyikan';
        }
        targetInput.dispatchEvent(new Event('input', { bubbles: true }));
    });
}

const photoInput = document.getElementById('add-photo');
const photoPreview = document.getElementById('add-photo-preview');
if (photoInput && photoPreview) {
    photoInput.addEventListener('change', () => {
        const file = photoInput.files && photoInput.files[0];
        if (!file) {
            photoPreview.innerHTML = '<span>Foto</span>';
            return;
        }
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
            photoPreview.innerHTML = '<span>Invalid</span>';
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            const img = document.createElement('img');
            img.src = String(ev.target?.result || '');
            img.alt = '';
            photoPreview.innerHTML = '';
            photoPreview.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
}

const careerSelect = document.getElementById('add-career');
const careerGroups = document.querySelectorAll('[data-career-group]');
if (careerSelect && careerGroups.length) {
    const syncCareerGroups = () => {
        const selected = careerSelect.value;
        careerGroups.forEach((group) => {
            group.hidden = group.dataset.careerGroup !== selected;
        });
    };
    careerSelect.addEventListener('change', syncCareerGroups);
    syncCareerGroups();
}

(document.querySelector('.alumni-admin-create [aria-invalid="true"]') ?? document.querySelector('.alumni-admin-create-error'))?.focus();
