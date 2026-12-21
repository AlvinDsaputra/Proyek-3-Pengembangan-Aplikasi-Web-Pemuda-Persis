(function () {
    'use strict';

    const form = document.getElementById('aset-filter-form');
    const wrapper = document.getElementById('aset-table-wrapper');
    const resetLink = document.getElementById('aset-filter-reset');
    const rekapLink = document.getElementById('aset-rekap-link');

    if (!form || !wrapper) {
        return;
    }

    const DEBOUNCE_MS = 400;
    let timer = null;
    let controller = null;

    // Isi filter saat ini sebagai query string, tanpa nilai kosong dan tanpa status bawaan
    function buildQuery() {
        const params = new URLSearchParams(new FormData(form));

        for (const key of Array.from(params.keys())) {
            const value = params.get(key);

            if (value === '' || (key === 'status' && value === 'Tercatat')) {
                params.delete(key);
            }
        }

        return params.toString();
    }

    function buildUrl() {
        const query = buildQuery();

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

    // Rekap: unduh Excel dari hasil filter yang sedang tampil, bukan dari alamat saat halaman dibuka
    if (rekapLink) {
        rekapLink.addEventListener('click', (event) => {
            event.preventDefault();

            const query = buildQuery();
            const base = rekapLink.dataset.base;

            globalThis.location.href = query ? `${base}?${query}` : base;
        });
    }
})();
