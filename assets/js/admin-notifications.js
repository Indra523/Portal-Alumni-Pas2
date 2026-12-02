const closeNotificationPreview = document.getElementById('admin-notification-close');
closeNotificationPreview?.addEventListener('click', () => {
    requestAnimationFrame(() => document.getElementById('admin-notification-trigger')?.focus());
});
