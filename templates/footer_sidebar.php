<?php
/**
 * Close sidebar layout - use at end of dashboard pages
 */
?>
        </div>
    </div>
</div>
<script>
(() => {
    const key = 'portalKeepScroll:' + window.location.pathname;
    try {
        const saved = sessionStorage.getItem(key);
        if (saved !== null) {
            sessionStorage.removeItem(key);
            const y = parseInt(saved, 10);
            if (!Number.isNaN(y) && y > 0) {
                requestAnimationFrame(() => window.scrollTo({ top: y, behavior: 'instant' }));
            }
        }
    } catch (e) {}

    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]');
        if (!a || a.target === '_blank' || a.hasAttribute('download')) return;
        if (a.closest('aside, .portal-dashboard-sidebar, .portal-dashboard-heading')) return;
        try {
            const url = new URL(a.href, window.location.href);
            if (url.origin === window.location.origin && url.pathname === window.location.pathname && url.searchParams.get('export') !== 'csv' && !url.hash) {
                sessionStorage.setItem(key, String(window.scrollY));
            }
        } catch (err) {}
    });

    document.addEventListener('submit', (e) => {
        const form = e.target.closest('form');
        if (!form) return;
        const method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method !== 'get') return;
        try {
            const url = new URL(form.getAttribute('action') || window.location.href, window.location.href);
            if (url.origin === window.location.origin && url.pathname === window.location.pathname) {
                sessionStorage.setItem(key, String(window.scrollY));
            }
        } catch (err) {}
    });
})();
</script>
