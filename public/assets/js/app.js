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

    document.querySelectorAll('.sidebar-link').forEach(function (link) {
        link.addEventListener('click', function () {
            document.getElementById('sidebar')?.classList.remove('open');
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') document.getElementById('sidebar')?.classList.remove('open');
    });

    document.querySelectorAll('[data-confirm]').forEach(function (element) {
        element.addEventListener('click', function (event) {
            if (!window.confirm(element.dataset.confirm || 'Confirmar esta ação?')) event.preventDefault();
        });
    });

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    if (csrf && window.jQuery) {
        window.jQuery(document).ajaxSend(function (event, xhr) {
            xhr.setRequestHeader('X-CSRF-Token', csrf);
        });
    }
    if (csrf && window.fetch) {
        const fetchNativo = window.fetch.bind(window);
        window.fetch = function (input, init) {
            const opcoes = init || {};
            const headers = new Headers(opcoes.headers || {});
            if (!headers.has('X-CSRF-Token')) headers.set('X-CSRF-Token', csrf);
            return fetchNativo(input, Object.assign({}, opcoes, { headers: headers }));
        };
    }

    document.querySelectorAll('table.datatable').forEach(function (table) {
        if (window.jQuery && window.jQuery.fn.DataTable) {
            window.jQuery(table).DataTable({
                language: {
                    emptyTable: 'Nenhum dado disponível na tabela',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                    infoEmpty: 'Mostrando 0 a 0 de 0 registros',
                    infoFiltered: '(filtrado de _MAX_ registros no total)',
                    lengthMenu: 'Mostrar _MENU_ registros',
                    loadingRecords: 'Carregando...',
                    processing: 'Processando...',
                    search: 'Buscar:',
                    zeroRecords: 'Nenhum registro encontrado',
                    paginate: { first: 'Primeiro', last: 'Último', next: 'Próximo', previous: 'Anterior' },
                    aria: { sortAscending: ': ativar ordenação crescente', sortDescending: ': ativar ordenação decrescente' },
                },
                pageLength: 20,
                order: [],
            });
        }
    });
});
