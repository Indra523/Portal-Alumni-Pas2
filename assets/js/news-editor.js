const toolbar = document.querySelector('[data-news-toolbar]');
const body = document.getElementById('news-body');
toolbar.hidden = false;
toolbar.addEventListener('click', event => {
    const button = event.target.closest('button[data-news-format]');
    if (!button) return;
    const tag = button.dataset.newsFormat;
    const start = body.selectionStart;
    const end = body.selectionEnd;
    const selection = body.value.slice(start, end);
    body.setRangeText('<' + tag + '>' + selection + '</' + tag + '>', start, end);
    body.focus();
    body.setSelectionRange(start + tag.length + 2, end + tag.length + 2);
});

const file = document.getElementById('news-cover');
const preview = document.getElementById('news-cover-preview');
const placeholder = document.querySelector('[data-cover-empty]');
const removeCover = document.querySelector('[name="remove_cover"]');
const savedCover = preview.getAttribute('src');
let fileUrl = null;

function updateCover() {
    if (fileUrl) URL.revokeObjectURL(fileUrl);
    const picked = file.files[0];
    fileUrl = picked && picked.type.startsWith('image/') ? URL.createObjectURL(picked) : null;
    const source = fileUrl || (removeCover?.checked ? null : savedCover);
    preview.hidden = !source;
    if (source) preview.src = source;
    else preview.removeAttribute('src');
    if (placeholder) placeholder.hidden = Boolean(source);
}

file.addEventListener('change', updateCover);
removeCover?.addEventListener('change', updateCover);
updateCover();

const statusField = document.getElementById('news-status');
const featureToggle = document.querySelector('[name="is_featured"]');
const updateFeature = () => { featureToggle.disabled = statusField.value !== 'published'; };
statusField.addEventListener('change', updateFeature);
updateFeature();
