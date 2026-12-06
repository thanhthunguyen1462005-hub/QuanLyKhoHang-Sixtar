/**
 * SMART-WMS Reusable Client-Side Table Pagination
 * Tự động phân trang các bảng danh sách dữ liệu trên toàn hệ thống.
 *
 * Tự động bỏ qua:
 *  - Bảng nằm trong <form> (form nhập liệu) hoặc .modal
 *  - Bảng có data-paginate="false" hoặc class .no-paginate
 *  - Bảng trống (chỉ có 1 dòng thông báo colspan)
 *  - Bảng có số dòng <= ngưỡng mặc định (mặc định 10 dòng/trang)
 */
(function () {
    'use strict';

    const DEFAULT_PAGE_SIZE = 10;
    const BASE_SIZE_OPTIONS = [10, 20, 50];
    const HIDDEN_CLASS = 'wms-page-hidden';
    const controllers = new WeakMap();

    function shouldPaginate(table) {
        if (!(table instanceof HTMLTableElement)) return false;
        if (!table.tBodies || table.tBodies.length === 0) return false;
        if (table.classList.contains('no-paginate')) return false;
        if (table.getAttribute('data-paginate') === 'false') return false;
        if (table.closest('[data-paginate="false"]')) return false;
        if (table.closest('form')) return false;
        if (table.closest('.modal')) return false;
        return true;
    }

    function getDataRows(tbody) {
        const rows = Array.from(tbody.children).filter(function (el) {
            return el.tagName === 'TR';
        });
        if (rows.length === 1) {
            const firstRow = rows[0];
            if (firstRow.cells.length === 1 && firstRow.cells[0].colSpan > 1) {
                return [];
            }
        }
        return rows;
    }

    function buildPageList(current, total) {
        if (total <= 7) {
            const all = [];
            for (let p = 1; p <= total; p++) all.push(p);
            return all;
        }
        const pages = [1];
        let start = Math.max(2, current - 1);
        let end = Math.min(total - 1, current + 1);

        if (current <= 3) {
            start = 2;
            end = 4;
        } else if (current >= total - 2) {
            start = total - 3;
            end = total - 1;
        }

        if (start > 2) pages.push('ellipsis-left');
        for (let p = start; p <= end; p++) pages.push(p);
        if (end < total - 1) pages.push('ellipsis-right');
        pages.push(total);
        return pages;
    }

    function buildSizeOptions(defaultSize) {
        const set = new Set(BASE_SIZE_OPTIONS);
        if (defaultSize > 0) set.add(defaultSize);
        return Array.from(set).sort(function (a, b) {
            return a - b;
        });
    }

    function createController(table) {
        const tbody = table.tBodies[0];
        const parsedSize = parseInt(table.getAttribute('data-page-size') || '', 10);
        const defaultPageSize = Number.isFinite(parsedSize) && parsedSize > 0 ? parsedSize : DEFAULT_PAGE_SIZE;
        const sizeOptions = buildSizeOptions(defaultPageSize);

        const state = {
            currentPage: 1,
            pageSize: defaultPageSize,
            defaultPageSize: defaultPageSize,
            table: table,
            tbody: tbody,
            bar: null,
            observer: null
        };

        const responsiveWrapper = table.closest('.table-responsive');
        const mountAnchor = responsiveWrapper && responsiveWrapper.contains(table) ? responsiveWrapper : table;
        const parentEl = mountAnchor.parentElement;
        const isAttached = !!(
            parentEl &&
            (parentEl.classList.contains('card') || parentEl.classList.contains('custom-table'))
        );

        const bar = document.createElement('div');
        bar.className = 'wms-pagination-bar d-print-none ' + (isAttached ? 'wms-pagination-bar--attached' : 'wms-pagination-bar--standalone');
        bar.setAttribute('role', 'navigation');
        bar.setAttribute('aria-label', 'Phân trang bảng dữ liệu');
        bar.hidden = true;
        bar.classList.add('d-none');
        mountAnchor.insertAdjacentElement('afterend', bar);
        state.bar = bar;

        function setRowVisible(row, visible) {
            row.hidden = !visible;
            if (visible) {
                row.classList.remove(HIDDEN_CLASS, 'd-none', 'd-print-table-row');
            } else {
                row.classList.add(HIDDEN_CLASS, 'd-none', 'd-print-table-row');
            }
        }

        function setBarVisible(visible) {
            state.bar.hidden = !visible;
            if (visible) {
                state.bar.classList.remove('d-none');
                state.bar.classList.add('d-flex', 'flex-wrap', 'align-items-center', 'justify-content-between', 'gap-2');
            } else {
                state.bar.classList.add('d-none');
                state.bar.classList.remove('d-flex', 'flex-wrap', 'align-items-center', 'justify-content-between', 'gap-2');
            }
        }

        function scrollToTableTop() {
            const rect = mountAnchor.getBoundingClientRect();
            if (rect.top < 80) {
                const targetTop = Math.max(0, window.scrollY + rect.top - 88);
                window.scrollTo({ top: targetTop, behavior: 'smooth' });
            }
        }

        function createPageButton(label, targetPage, options) {
            const opts = options || {};
            const li = document.createElement('li');
            li.className = 'page-item';
            if (opts.active) li.classList.add('active');
            if (opts.disabled) li.classList.add('disabled');

            if (opts.ellipsis) {
                const span = document.createElement('span');
                span.className = 'page-link wms-page-ellipsis';
                span.textContent = '…';
                span.setAttribute('aria-hidden', 'true');
                li.classList.add('disabled');
                li.appendChild(span);
                return li;
            }

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'page-link';
            btn.textContent = label;
            if (opts.ariaLabel) btn.setAttribute('aria-label', opts.ariaLabel);
            if (opts.active) btn.setAttribute('aria-current', 'page');
            if (opts.disabled) {
                btn.disabled = true;
            } else {
                btn.addEventListener('click', function () {
                    if (targetPage === state.currentPage) return;
                    state.currentPage = targetPage;
                    render(true);
                });
            }
            li.appendChild(btn);
            return li;
        }

        function render(shouldScroll) {
            const rows = getDataRows(state.tbody);
            const totalRows = rows.length;

            // Nếu bảng rỗng hoặc mặc định đã vừa gọn trong 1 trang: ẩn thanh phân trang & hiện đủ dòng
            if (totalRows === 0 || (totalRows <= state.defaultPageSize && state.pageSize === state.defaultPageSize)) {
                rows.forEach(function (row) {
                    setRowVisible(row, true);
                });
                state.currentPage = 1;
                setBarVisible(false);
                state.bar.innerHTML = '';
                return;
            }

            const showAll = state.pageSize === 0;
            const totalPages = showAll ? 1 : Math.max(1, Math.ceil(totalRows / state.pageSize));
            if (state.currentPage > totalPages) state.currentPage = totalPages;
            if (state.currentPage < 1) state.currentPage = 1;

            const startIdx = showAll ? 0 : (state.currentPage - 1) * state.pageSize;
            const endIdx = showAll ? totalRows : Math.min(startIdx + state.pageSize, totalRows);

            rows.forEach(function (row, idx) {
                setRowVisible(row, idx >= startIdx && idx < endIdx);
            });

            // Xây dựng thanh phân trang
            setBarVisible(true);
            state.bar.innerHTML = '';

            // Khối trái: thông tin số bản ghi + chọn số dòng/trang (căn ngang hàng)
            const leftGroup = document.createElement('div');
            leftGroup.className = 'wms-pagination-meta d-flex flex-wrap align-items-center gap-3';

            const infoSpan = document.createElement('span');
            infoSpan.className = 'wms-pagination-info text-nowrap';
            infoSpan.textContent = 'Hiển thị ' + (startIdx + 1) + '–' + endIdx + ' / ' + totalRows + ' bản ghi';
            leftGroup.appendChild(infoSpan);

            const sizeWrap = document.createElement('div');
            sizeWrap.className = 'wms-pagination-size d-inline-flex flex-nowrap align-items-center gap-2 text-nowrap';

            const prefixSpan = document.createElement('span');
            prefixSpan.className = 'text-muted';
            prefixSpan.textContent = 'Mỗi trang:';

            const select = document.createElement('select');
            select.className = 'form-select form-select-sm w-auto d-inline-block flex-shrink-0 wms-page-size-select';
            select.setAttribute('aria-label', 'Số dòng mỗi trang');

            sizeOptions.forEach(function (optVal) {
                const opt = document.createElement('option');
                opt.value = String(optVal);
                opt.textContent = String(optVal);
                if (state.pageSize === optVal) opt.selected = true;
                select.appendChild(opt);
            });

            const allOpt = document.createElement('option');
            allOpt.value = '0';
            allOpt.textContent = 'Tất cả';
            if (state.pageSize === 0) allOpt.selected = true;
            select.appendChild(allOpt);

            select.addEventListener('change', function () {
                state.pageSize = parseInt(select.value, 10) || 0;
                state.currentPage = 1;
                render(false);
            });

            const unitSpan = document.createElement('span');
            unitSpan.className = 'text-muted';
            unitSpan.textContent = 'dòng';

            sizeWrap.appendChild(prefixSpan);
            sizeWrap.appendChild(select);
            sizeWrap.appendChild(unitSpan);
            leftGroup.appendChild(sizeWrap);
            state.bar.appendChild(leftGroup);

            // Khối phải: nút chuyển trang (chỉ hiển thị khi có từ 2 trang trở lên)
            if (totalPages > 1) {
                const ul = document.createElement('ul');
                ul.className = 'pagination pagination-sm mb-0 wms-pagination-list';

                ul.appendChild(createPageButton('«', 1, {
                    disabled: state.currentPage === 1,
                    ariaLabel: 'Trang đầu'
                }));
                ul.appendChild(createPageButton('‹', state.currentPage - 1, {
                    disabled: state.currentPage === 1,
                    ariaLabel: 'Trang trước'
                }));

                buildPageList(state.currentPage, totalPages).forEach(function (item) {
                    if (typeof item === 'string') {
                        ul.appendChild(createPageButton('…', 0, { ellipsis: true }));
                    } else {
                        ul.appendChild(createPageButton(String(item), item, {
                            active: item === state.currentPage,
                            ariaLabel: 'Trang ' + item
                        }));
                    }
                });

                ul.appendChild(createPageButton('›', state.currentPage + 1, {
                    disabled: state.currentPage === totalPages,
                    ariaLabel: 'Trang sau'
                }));
                ul.appendChild(createPageButton('»', totalPages, {
                    disabled: state.currentPage === totalPages,
                    ariaLabel: 'Trang cuối'
                }));

                state.bar.appendChild(ul);
            }

            if (shouldScroll) {
                scrollToTableTop();
            }
        }

        // Theo dõi các bảng nạp dữ liệu động bằng JS/AJAX (ví dụ Kế hoạch sản xuất)
        if (typeof MutationObserver !== 'undefined') {
            let rafId = null;
            state.observer = new MutationObserver(function () {
                if (rafId !== null) cancelAnimationFrame(rafId);
                rafId = requestAnimationFrame(function () {
                    rafId = null;
                    render(false);
                });
            });
            state.observer.observe(tbody, { childList: true });
        }

        render(false);

        return {
            refresh: function () {
                render(false);
            },
            goToPage: function (page) {
                state.currentPage = page;
                render(false);
            },
            setPageSize: function (size) {
                state.pageSize = size;
                state.currentPage = 1;
                render(false);
            }
        };
    }

    function initTable(table) {
        if (!shouldPaginate(table)) return null;
        if (controllers.has(table)) {
            const existing = controllers.get(table);
            existing.refresh();
            return existing;
        }
        const ctrl = createController(table);
        controllers.set(table, ctrl);
        return ctrl;
    }

    function initAll(root) {
        const container = root || document;
        const tables = container.querySelectorAll('table');
        tables.forEach(function (table) {
            initTable(table);
        });
    }

    window.WmsTablePagination = {
        init: initAll,
        refresh: function (table) {
            if (table) {
                initTable(table);
            } else {
                initAll(document);
            }
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initAll(document);
        });
    } else {
        initAll(document);
    }
})();
