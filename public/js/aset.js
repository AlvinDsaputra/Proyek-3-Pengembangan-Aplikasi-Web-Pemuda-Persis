(function () {
    'use strict';

    const form = document.getElementById('aset-filter-form');
    const wrapper = document.getElementById('aset-table-wrapper');
    const resetLink = document.getElementById('aset-filter-reset');

    if (!form || !wrapper) {
        return;
    }

    const DEBOUNCE_MS = 400;
    let timer = null;
    let controller = null;

    function buildUrl() {
        const params = new URLSearchParams(new FormData(form));

        for (const key of Array.from(params.keys())) {
            const value = params.get(key);

            // Nilai kosong dan status bawaan (Tercatat) tidak perlu dikirim
            if (value === '' || (key === 'status' && value === 'Tercatat')) {
                params.delete(key);
            }
        }

        const query = params.toString();

        return query ? `${form.action}?${query}` : form.action;
    }

    function hasActiveFilter(url) {
        return new URL(url, globalThis.location.origin).search !== '';
    }

    async function loadTable(url) {
        if (controller) {
            controller.abort();
        }

        controller = new AbortController();

        const currentController = controller;

        wrapper.setAttribute('aria-busy', 'true');
        wrapper.style.opacity = '0.5';

        try {
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
                signal: currentController.signal,
            });

            // Sesi habis, isian tidak valid, atau diarahkan ke halaman lain:
            // muat halaman biasa.
            if (!response.ok || response.redirected) {
                globalThis.location.href = url;
                return;
            }

            wrapper.innerHTML = await response.text();
            history.replaceState(null, '', url);

            if (resetLink) {
                resetLink.classList.toggle(
                    'hidden',
                    !hasActiveFilter(url)
                );
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                globalThis.location.href = url;
            }
        } finally {
            if (controller === currentController) {
                wrapper.removeAttribute('aria-busy');
                wrapper.style.opacity = '';
                controller = null;
            }
        }
    }

    // Ketik di kolom pencarian: tunggu sebentar sebelum meminta data.
    const searchInput = form.elements.namedItem('search');

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(timer);

            timer = setTimeout(() => {
                void loadTable(buildUrl());
            }, DEBOUNCE_MS);
        });
    }

    // Ganti dropdown atau tanggal: langsung muat.
    form.querySelectorAll('select, input[type="date"]').forEach((field) => {
        field.addEventListener('change', () => {
            clearTimeout(timer);
            void loadTable(buildUrl());
        });
    });

    // Tombol Filter dan Enter.
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(timer);

        void loadTable(buildUrl());
    });

    // Pagination di dalam tabel.
    wrapper.addEventListener('click', (event) => {
        const link = event.target.closest('nav a[href]');

        if (link) {
            event.preventDefault();
            clearTimeout(timer);

            void loadTable(link.href);
        }
    });

    // Reset: kosongkan semua kolom lalu muat ulang.
    if (resetLink) {
        resetLink.addEventListener('click', (event) => {
            event.preventDefault();
            clearTimeout(timer);

            form.querySelectorAll('input[type="text"], input[type="date"], select').forEach((field) => {
                if (field.tagName === 'SELECT') {
                    field.selectedIndex = 0;
                } else {
                    field.value = '';
                }
            });

            void loadTable(form.action);
        });
    }
})();