<nav>

    <h3>Menu</h3>

    <a href="/lab11_oop/dashboard/index">
        Dashboard
    </a>

    <a href="/lab11_oop/artikel/index">
        Daftar Artikel
    </a>

    <a href="/lab11_oop/artikel/tambah">
        Tambah Artikel
    </a>

    <a href="/lab11_oop/kategori/index">
        Daftar Kategori
    </a>

    <a href="/lab11_oop/kategori/tambah">
        Tambah Kategori
    </a>

    <hr>

    <a href="/lab11_oop/profil/index">
        Profil Saya
    </a>

    <?php if (Auth::isAdmin()): ?>
    <a href="/lab11_oop/user/index">
        Kelola Pengguna
    </a>
    <?php endif; ?>

    <a href="/lab11_oop/auth/logout">
        Logout
    </a>

</nav>
