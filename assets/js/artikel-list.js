const keywordInput = document.getElementById('keyword');
const list = document.getElementById('article-list');
const pager = document.getElementById('pagination');
const statusEl = document.getElementById('status');
let debounceTimer = null;
let lastRequest = 0;

function cell(row, content) {
    const td = row.insertCell();
    td.append(content);
    return td;
}

function link(text, href) {
    const a = document.createElement('a');
    a.textContent = text;
    a.href = href;
    return a;
}

function button(text, disabled, page) {
    const b = document.createElement('button');
    b.textContent = text;
    b.disabled = disabled;
    b.addEventListener('click', () => loadArticles(page));
    return b;
}

async function loadArticles(page = 1) {
    const requestId = ++lastRequest;
    const params = new URLSearchParams({ q: keywordInput.value.trim(), page });
    statusEl.textContent = 'Memuat data...';

    try {
        const response = await fetch(`/lab12_oop/api/artikel-list.php?${params}`);
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const result = await response.json();
        if (requestId !== lastRequest) return; // abaikan respons lama

        const info = result.pagination;
        if (info.total_pages > 0 && info.current_page > info.total_pages) {
            return loadArticles(info.total_pages);
        }

        list.replaceChildren();
        result.data.forEach((item, i) => {
            const row = list.insertRow();
            cell(row, (info.current_page - 1) * info.per_page + i + 1);
            cell(row, item.judul);
            cell(row, item.kategori);
            cell(row, item.status);
            const aksi = cell(row, link('Ubah', `/lab12_oop/artikel/ubah?id=${item.id}`));
            if (list.dataset.admin === '1') {
                const hapus = link('Hapus', `/lab12_oop/artikel/hapus?id=${item.id}`);
                hapus.addEventListener('click', (e) => {
                    if (!confirm('Yakin ingin menghapus artikel?')) e.preventDefault();
                });
                aksi.append(' | ', hapus);
            }
        });
        statusEl.textContent = info.total ? `${info.total} data ditemukan.` : 'Data tidak ditemukan.';

        pager.replaceChildren();
        if (info.total_pages > 1) {
            pager.append(
                button('Sebelumnya', info.current_page <= 1, info.current_page - 1),
                ` Halaman ${info.current_page} dari ${info.total_pages} `,
                button('Berikutnya', info.current_page >= info.total_pages, info.current_page + 1)
            );
        }
    } catch (error) {
        if (requestId !== lastRequest) return;
        list.replaceChildren();
        pager.replaceChildren();
        statusEl.textContent = 'Terjadi kesalahan saat mengambil data.';
        console.error(error);
    }
}

keywordInput.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => loadArticles(1), 350);
});

loadArticles(1);
