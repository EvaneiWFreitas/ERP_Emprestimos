document.addEventListener('DOMContentLoaded', function () {
    const root = document.documentElement;
    const stored = localStorage.getItem('erp-theme');
    if (stored) root.setAttribute('data-bs-theme', stored);

    document.getElementById('themeToggle')?.addEventListener('click', function () {
        const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-bs-theme', next);
        localStorage.setItem('erp-theme', next);
    });

    document.getElementById('menuToggle')?.addEventListener('click', function () {
        document.getElementById('sidebar')?.classList.toggle('open');
    });

    document.querySelectorAll('[data-confirm]').forEach(function (element) {
        element.addEventListener('click', function (event) {
            if (!window.confirm(element.dataset.confirm || 'Confirmar esta ação?')) event.preventDefault();
        });
    });

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    document.addEventListener('ajaxSend', function (event, xhr) {
        if (csrf) xhr.setRequestHeader('X-CSRF-Token', csrf);
    });

    document.querySelectorAll('table.datatable').forEach(function (table) {
        if (window.jQuery && window.jQuery.fn.DataTable) {
            window.jQuery(table).DataTable({
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/pt-BR.json',
                },
                pageLength: 20,
                order: [],
            });
        }
    });
});
