/**
 * =====================================================
 * CUSTOM JAVASCRIPT
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

// Back to top button visibility
document.addEventListener('DOMContentLoaded', function() {
    const backToTop = document.getElementById('backToTop');
    if (backToTop) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 300) {
                backToTop.classList.remove('opacity-0', 'translate-y-4');
                backToTop.classList.add('opacity-100', 'translate-y-0');
            } else {
                backToTop.classList.add('opacity-0', 'translate-y-4');
                backToTop.classList.remove('opacity-100', 'translate-y-0');
            }
        });
    }

    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('[class*="alert-"]');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 500);
        }, 5000);
    });

    // Confirm delete
    const deleteButtons = document.querySelectorAll('[data-confirm]');
    deleteButtons.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            const message = btn.getAttribute('data-confirm') || 'Apakah Anda yakin?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // File upload drag and drop
    const uploadZones = document.querySelectorAll('.upload-zone');
    uploadZones.forEach(function(zone) {
        zone.addEventListener('dragover', function(e) {
            e.preventDefault();
            zone.classList.add('dragover');
        });
        zone.addEventListener('dragleave', function(e) {
            e.preventDefault();
            zone.classList.remove('dragover');
        });
        zone.addEventListener('drop', function(e) {
            e.preventDefault();
            zone.classList.remove('dragover');
            const input = zone.querySelector('input[type="file"]');
            if (input && e.dataTransfer.files.length > 0) {
                input.files = e.dataTransfer.files;
                // Trigger change event
                input.dispatchEvent(new Event('change'));
            }
        });
    });

    // File input change - show filename
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(function(input) {
        input.addEventListener('change', function() {
            const fileName = input.files[0]?.name || '';
            const label = document.querySelector('[for="' + input.id + '"] .filename');
            if (label) {
                label.textContent = fileName || 'Pilih file...';
            }
            // Also update sibling text
            const sibling = input.parentElement?.querySelector('.file-name');
            if (sibling && fileName) {
                sibling.textContent = fileName;
            }
        });
    });

    // Character counter for textarea
    const textareas = document.querySelectorAll('[data-maxlength]');
    textareas.forEach(function(textarea) {
        const maxLength = parseInt(textarea.getAttribute('data-maxlength'));
        const counter = document.getElementById(textarea.id + '_counter');
        if (counter) {
            textarea.addEventListener('input', function() {
                const remaining = maxLength - textarea.value.length;
                counter.textContent = remaining + ' karakter tersisa';
                if (remaining < 50) {
                    counter.classList.add('text-red-500');
                } else {
                    counter.classList.remove('text-red-500');
                }
            });
        }
    });

    // CSRF token for all AJAX requests
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    // Helper function for AJAX
    window.apiFetch = async function(url, options = {}) {
        const defaultOptions = {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
            },
        };

        const mergedOptions = {
            ...defaultOptions,
            ...options,
            headers: {
                ...defaultOptions.headers,
                ...(options.headers || {}),
            },
        };

        try {
            const response = await fetch(url, mergedOptions);
            const data = await response.json();
            return { ok: response.ok, status: response.status, data };
        } catch (error) {
            return { ok: false, status: 0, data: { message: error.message } };
        }
    };

    // Chart.js default config
    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#64748b';
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.legend.labels.padding = 16;
    }

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
        anchor.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // Tab functionality (for tracer study)
    const tabTriggers = document.querySelectorAll('[data-tab]');
    tabTriggers.forEach(function(trigger) {
        trigger.addEventListener('click', function() {
            const tabId = this.getAttribute('data-tab');
            // Hide all tabs
            document.querySelectorAll('[data-tab-content]').forEach(function(tab) {
                tab.classList.add('hidden');
            });
            // Remove active from all triggers
            document.querySelectorAll('[data-tab]').forEach(function(t) {
                t.classList.remove('border-b-2', 'border-primary', 'text-primary');
            });
            // Show selected tab
            const selectedTab = document.querySelector('[data-tab-content="' + tabId + '"]');
            if (selectedTab) {
                selectedTab.classList.remove('hidden');
            }
            // Activate trigger
            this.classList.add('border-b-2', 'border-primary', 'text-primary');
        });
    });

    // Print function
    window.printPage = function() {
        window.print();
    };

    // Export table to CSV
    window.exportTableToCSV = function(tableId, filename) {
        const table = document.getElementById(tableId);
        if (!table) return;

        let csv = [];
        const rows = table.querySelectorAll('tr');

        rows.forEach(function(row) {
            const cols = row.querySelectorAll('td, th');
            const rowData = [];
            cols.forEach(function(col) {
                // Skip action columns
                if (!col.classList.contains('no-export')) {
                    rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
                }
            });
            if (rowData.length > 0) {
                csv.push(rowData.join(','));
            }
        });

        const csvContent = csv.join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filename + '.csv';
        link.click();
    };

    // Password visibility toggle
    const passwordToggles = document.querySelectorAll('[data-password-toggle]');
    passwordToggles.forEach(function(toggle) {
        toggle.addEventListener('click', function() {
            const target = document.querySelector(this.getAttribute('data-password-toggle'));
            if (target) {
                if (target.type === 'password') {
                    target.type = 'text';
                    this.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>';
                } else {
                    target.type = 'password';
                    this.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>';
                }
            }
        });
    });

});

// Initialize charts on page load
document.addEventListener('DOMContentLoaded', function() {
    // Charts will be initialized by page-specific scripts
    // This is a placeholder for global chart initialization
    window.initCharts = function() {
        if (typeof Chart !== 'undefined') {
            // Charts can be initialized here
        }
    };
});

// Form validation feedback
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = form.querySelectorAll('[required]');

            requiredFields.forEach(function(field) {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('border-red-500');
                    field.classList.add('ring-2');
                    field.classList.add('ring-red-200');
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('Mohon lengkapi semua field yang wajib diisi.');
            }
        });
    });
});

// Stagger animation for lists
document.addEventListener('DOMContentLoaded', function() {
    const staggerItems = document.querySelectorAll('.stagger-item');
    if (staggerItems.length > 0) {
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        staggerItems.forEach(function(item) {
            observer.observe(item);
        });
    }
});
