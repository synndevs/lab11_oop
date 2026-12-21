<h2>Daftar Artikel</h2>

<a href="/lab12_oop/artikel/tambah">
    <button>Tambah Artikel</button>
</a>

<br><br>

<label for="keyword">Cari artikel</label>
<input type="search" id="keyword" placeholder="Ketik judul artikel..." autocomplete="off">
<p id="status" aria-live="polite"></p>

<table>
    <thead>
        <tr><th>No</th><th>Judul</th><th>Kategori</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody id="article-list" data-admin="<?= Auth::isAdmin() ? '1' : '0' ?>"></tbody>
</table>

<nav id="pagination" aria-label="Navigasi halaman" style="width:auto;background:none;padding:15px 0"></nav>

<script src="/lab12_oop/assets/js/artikel-list.js"></script>
