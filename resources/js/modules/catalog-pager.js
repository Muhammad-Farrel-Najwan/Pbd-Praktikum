const PER_PAGE = 10;

/**
 * Pagination + pencarian katalog barang di form pengadaan.
 *
 * Seluruh barang tetap ada di DOM (dikirim server sekaligus) lalu dipotong
 * PER_PAGE baris per halaman. Karena tidak ada request ulang, isi keranjang
 * tidak hilang saat berpindah halaman atau mengganti kata kunci.
 *
 * Pencarian sengaja tidak terikat pada Enter: Enter di kolom pencarian bisa
 * memicu submit form transaksi, jadi filter hanya berjalan lewat tombol Cari,
 * tombol bersihkan, atau saat pengguna berhenti mengetik.
 */
export const initCatalogPager = () => {
    document.querySelectorAll('[data-catalog-pager]').forEach((root) => {
        const rows = Array.from(root.querySelectorAll('[data-catalog-row]'));
        const input = root.querySelector('[data-catalog-search]');
        const submit = root.querySelector('[data-catalog-submit]');
        const clear = root.querySelector('[data-catalog-clear]');
        const count = root.querySelector('[data-catalog-count]');
        const nav = root.querySelector('[data-catalog-nav]');
        const emptyRow = root.querySelector('[data-catalog-empty]');

        if (! rows.length) {
            return;
        }

        let page = 1;
        let matched = rows;

        const keyword = () => (input?.value ?? '').trim().toLowerCase();

        const filterRows = () => {
            const terms = keyword().split(/\s+/).filter(Boolean);

            matched = rows.filter((row) => {
                if (! terms.length) {
                    return true;
                }

                const text = (row.dataset.catalogText ?? row.textContent ?? '').toLowerCase();

                return terms.every((term) => text.includes(term));
            });

            page = 1;
        };

        const renderNav = () => {
            if (! nav) {
                return;
            }

            const lastPage = Math.max(1, Math.ceil(matched.length / PER_PAGE));

            if (lastPage <= 1) {
                nav.hidden = true;
                nav.innerHTML = '';

                return;
            }

            nav.hidden = false;
            nav.innerHTML = '';

            const makeLink = (label, targetPage, { disabled = false, active = false } = {}) => {
                const element = document.createElement(disabled || active ? 'span' : 'button');
                element.className = active ? 'rs-page-number is-active' : 'rs-page-number';

                if (disabled) {
                    element.classList.add('is-disabled');
                }

                element.textContent = String(label);

                if (active) {
                    element.setAttribute('aria-current', 'page');
                }

                if (! disabled && ! active) {
                    element.type = 'button';
                    element.addEventListener('click', () => {
                        page = targetPage;
                        render();
                    });
                }

                return element;
            };

            const previous = document.createElement(page === 1 ? 'span' : 'button');
            previous.className = page === 1 ? 'rs-page-link is-disabled' : 'rs-page-link';

            if (page === 1) {
                previous.setAttribute('aria-disabled', 'true');
            } else {
                previous.type = 'button';
                previous.addEventListener('click', () => {
                    page -= 1;
                    render();
                });
            }

            previous.textContent = 'Sebelumnya';

            const next = document.createElement(page === lastPage ? 'span' : 'button');
            next.className = page === lastPage ? 'rs-page-link is-disabled' : 'rs-page-link';

            if (page === lastPage) {
                next.setAttribute('aria-disabled', 'true');
            } else {
                next.type = 'button';
                next.addEventListener('click', () => {
                    page += 1;
                    render();
                });
            }

            next.textContent = 'Berikutnya';

            const list = document.createElement('ol');
            list.className = 'rs-page-list';

            const from = Math.max(1, page - 2);
            const to = Math.min(lastPage, page + 2);

            for (let index = from; index <= to; index += 1) {
                const item = document.createElement('li');
                item.append(makeLink(index, index, { active: index === page }));
                list.append(item);
            }

            nav.append(previous, list, next);
        };

        const render = () => {
            const start = (page - 1) * PER_PAGE;
            const visible = new Set(matched.slice(start, start + PER_PAGE));

            rows.forEach((row) => {
                row.hidden = ! visible.has(row);
            });

            if (emptyRow) {
                emptyRow.hidden = matched.length !== 0;
            }

            if (count) {
                const total = rows.length;
                count.textContent = keyword()
                    ? `${matched.length} dari ${total} barang`
                    : `${total} barang`;
            }

            if (clear) {
                clear.hidden = keyword() === '';
            }

            renderNav();
        };

        const apply = () => {
            filterRows();
            render();
        };

        // Tombol Cari: satu-satunya pemicu pencarian lewat klik.
        submit?.addEventListener('click', (event) => {
            event.preventDefault();
            apply();
        });

        // Enter tidak boleh meneruskan submit ke form transaksi.
        input?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                apply();

                return;
            }

            if (event.key === 'Escape' && input.value !== '') {
                event.preventDefault();
                input.value = '';
                apply();
            }
        });

        // Ketik langsung memfilter tanpa menunggu tombol Cari.
        input?.addEventListener('input', () => {
            apply();
        });

        clear?.addEventListener('click', (event) => {
            event.preventDefault();

            if (input) {
                input.value = '';
                input.focus();
            }

            apply();
        });

        apply();
    });
};
