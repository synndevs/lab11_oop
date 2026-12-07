# Praktikum 11 — Autentikasi dan Hak Akses (PHP OOP)

| | |
|---|---|
| **Nama** | Fachmi Amrullah|
| **Kelas** | I251B |
| **NIM** | 312510246 |
| **Mata Kuliah** | Pemrograman Web |

---

## 1. Deskripsi

Project ini adalah pengembangan aplikasi CRUD Artikel dari Praktikum 10 (`integrasi_oop`).
Ditambahkan sistem **registrasi, login, logout, session, dashboard, profil, dan hak akses berdasarkan role**
(`user` dan `admin`). Aplikasi tetap memakai struktur modular dengan satu pintu masuk (`index.php`).

## 2. Cara Menjalankan

1. Salin folder `lab11_oop` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL** di XAMPP.
3. Buka phpMyAdmin, lalu import file `database/lab11_artikel.sql`
   (otomatis membuat database `lab11_artikel`, tabel `artikel`, tabel `users`, dan 1 akun admin).
4. Buka `http://localhost/lab11_oop/`.

**Akun admin bawaan:** `admin@example.com` / `admin123` (disarankan diganti lewat menu Profil).

> Catatan: `mod_rewrite` harus aktif dan `AllowOverride All` diizinkan agar `.htaccess` bekerja.

## 3. Struktur Folder

```
lab11_oop/
├── .htaccess                  URL rewrite ke index.php
├── config.php                 Konfigurasi database (lab11_artikel)
├── index.php                  Front controller: routing + proteksi login
├── README.md
├── database/
│   └── lab11_artikel.sql      Skrip pembuatan database dan tabel
├── class/
│   ├── Database.php           Akses database (artikel + users)
│   ├── Form.php               Pembuat form (dari Praktikum 10)
│   └── Auth.php               Autentikasi, session, role
├── module/
│   ├── auth/                  login.php, register.php, logout.php
│   ├── dashboard/index.php    Halaman utama setelah login
│   ├── profil/index.php       Ubah nama, email, password
│   ├── user/index.php         Kelola role pengguna (admin)
│   ├── artikel/               CRUD artikel
│   └── kategori/              Halaman kategori
└── template/
    ├── header.php, sidebar.php, footer.php        Layout utama
    └── auth_header.php, auth_footer.php           Layout login/register
```

## 4. Database

Tabel `users`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT, PK, AUTO_INCREMENT | |
| nama | VARCHAR(100) | |
| email | VARCHAR(150), UNIQUE | Dipakai untuk login |
| password_hash | VARCHAR(255) | Hasil `password_hash()` |
| role | ENUM('user','admin') | Default `user` |
| created_at | TIMESTAMP | Waktu registrasi |

## 5. Penjelasan Kode

### 5.1 `index.php` — Front controller dan routing
- `ob_start()` dan `session_start()` dipanggil paling awal (tanpa spasi/baris kosong sebelum `<?php`)
  agar session dan `header()` tidak error.
- URL dibaca dari `PATH_INFO`, contoh `/artikel/index` → modul `artikel`, halaman `index`.
  Jika kosong, halaman default adalah `dashboard/index`.
- `$routes` adalah **whitelist** halaman yang diizinkan. Route di luar daftar menghasilkan 404,
  sehingga pengguna tidak bisa membuka file sembarangan.
- Halaman `auth/login`, `auth/register`, `auth/logout` ditampilkan **tanpa** header dan sidebar.
- Semua halaman lain memanggil `Auth::requireLogin()`. Belum login → diarahkan ke halaman login.
- Modul `user` dan route `artikel/hapus` memanggil `Auth::requireRole("admin")` **sebelum** ada output,
  sehingga pengguna biasa langsung mendapat respons 403.

### 5.2 `class/Auth.php` — Autentikasi
| Method | Fungsi |
|---|---|
| `check()` | Mengembalikan `true` jika session `user` ada |
| `user()` | Mengambil data pengguna dari session (id, nama, email, role) |
| `isAdmin()` | `true` jika role pengguna adalah `admin` |
| `login($user)` | Memanggil `session_regenerate_id(true)` (mencegah *session fixation*) lalu menyimpan data user ke session. Hash password **tidak** disimpan di session |
| `logout()` | Mengosongkan `$_SESSION`, menghapus cookie session, lalu `session_destroy()` |
| `redirect($route)` | Mengarahkan ke route di dalam aplikasi, lalu `exit` |
| `setFlash()` / `getFlash()` | Pesan sekali tampil (misal "Registrasi berhasil") |
| `requireLogin()` | Paksa login, jika belum diarahkan ke `auth/login` |
| `guest()` | Untuk login/register: jika sudah login diarahkan ke dashboard |
| `requireRole($role)` | Memastikan role sesuai, jika tidak muncul 403 |

### 5.3 `class/Database.php` — Method yang ditambahkan
Semua query memakai **prepared statement** (`prepare`, `bind_param`) untuk mencegah SQL Injection.

- `findUserByEmail($email)` dan `registerUser($nama, $email, $hash)` — dipakai login dan register.
- `findUserById($id)` — mengambil data profil.
- `updateProfile($id, $nama, $email)` dan `updatePassword($id, $hash)` — halaman profil.
- `getAllUsers()` dan `updateRole($id, $role)` — kelola pengguna (admin).
- `countArtikel()`, `countUsers()`, `getLatestArtikel($limit)` — statistik dashboard.

### 5.4 `module/auth/register.php`
1. `Auth::guest()` — pengguna yang sudah login tidak perlu mendaftar.
2. Validasi server: nama wajib, email valid (`filter_var`), password minimal 6 karakter, konfirmasi harus sama.
3. Cek email ganda dengan `findUserByEmail()`.
4. Password di-hash dengan `password_hash($password, PASSWORD_DEFAULT)` lalu disimpan; role otomatis `user`.
5. Berhasil → flash message dan redirect ke login. Semua output dilewatkan `htmlspecialchars()` (anti XSS).

### 5.5 `module/auth/login.php`
1. Mencari user berdasarkan email, lalu memverifikasi dengan `password_verify()`.
2. Pesan gagal dibuat sama ("Email atau password salah") agar tidak membocorkan email yang terdaftar.
3. Berhasil → `Auth::login()` lalu redirect ke dashboard.

### 5.6 `module/auth/logout.php`
Memanggil `Auth::logout()`, membuat session baru hanya untuk pesan "Anda telah logout", lalu redirect ke login.

### 5.7 `module/dashboard/index.php`
Menampilkan nama dan role pengguna, total artikel, 5 artikel terbaru, dan total pengguna (**hanya untuk admin**).

### 5.8 `module/profil/index.php`
Dua form dalam satu halaman, dibedakan oleh input tersembunyi `aksi`:
- `aksi=profil` — ubah nama dan email (email tidak boleh dipakai pengguna lain; session ikut diperbarui).
- `aksi=password` — wajib mengisi password lama (`password_verify`), password baru minimal 6 karakter.

### 5.9 `module/user/index.php` (khusus admin)
Tabel semua pengguna dan form untuk mengubah role `user` ↔ `admin`.
Admin tidak dapat mengubah role akunnya sendiri agar tidak terkunci dari hak admin.

### 5.10 Perubahan di modul artikel
- `hapus.php` — dibatasi dengan `Auth::requireRole("admin")`.
- `index.php` — tombol **Hapus** hanya muncul untuk admin; **Ubah** untuk semua pengguna yang login.
- Semua redirect dan link diganti dari `/lab10_php_oop/integrasi_oop/` ke `/lab11_oop/`.

### 5.11 Template
- `header.php` — menampilkan nama, role, dan link logout; menambah CSS untuk kartu, panel, dan pesan.
- `sidebar.php` — menu Dashboard, Artikel, Kategori, Profil, Logout. Menu **Kelola Pengguna** hanya tampil untuk admin.
- `auth_header.php` / `auth_footer.php` — layout sederhana tanpa sidebar untuk login dan register.

## 6. Hak Akses

| Halaman / Aksi | Tamu | User | Admin |
|---|:---:|:---:|:---:|
| Login, Register | ✔ | ✘ (ke dashboard) | ✘ (ke dashboard) |
| Dashboard, Artikel (lihat/tambah/ubah), Kategori, Profil | ✘ | ✔ | ✔ |
| Hapus artikel | ✘ | ✘ (403) | ✔ |
| Kelola pengguna | ✘ | ✘ (403) | ✔ |

## 7. Skenario Pengujian

| No | Skenario | Hasil yang diharapkan |
|---|---|---|
| 1 | Buka `/lab11_oop/` tanpa login | Redirect ke `/auth/login` |
| 2 | Buka `/artikel/index` tanpa login | Redirect ke `/auth/login` |
| 3 | Register dengan form kosong | Muncul pesan error validasi |
| 4 | Register data valid | Redirect ke login, data masuk tabel `users` dengan password ter-hash |
| 5 | Register email yang sama | "Email sudah terdaftar." |
| 6 | Login dengan password salah | "Email atau password salah." |
| 7 | Login benar | Masuk ke dashboard, nama tampil di header |
| 8 | Buka `/auth/login` saat sudah login | Redirect ke dashboard |
| 9 | User biasa membuka `/user/index` atau `/artikel/hapus?id=1` | 403 |
| 10 | Ubah profil dan ganti password | Berhasil; password lama salah ditolak |
| 11 | Logout lalu buka dashboard | Kembali ke login |
| 12 | Login admin, ubah role pengguna | Role berubah; tombol Hapus muncul untuk admin |

## 8. Screenshot
<img width="792" height="565" alt="Screenshot 2026-12-07 142430" src="https://github.com/user-attachments/assets/13b6a4c9-3f03-416f-9f0a-41853cb4d550" />
<img width="1915" height="1090" alt="Screenshot 2026-12-07 150019" src="https://github.com/user-attachments/assets/3462fd6d-11b0-42fb-8b21-7659b2e5cf24" />
<img width="1917" height="1091" alt="Screenshot 2026-12-07 150040" src="https://github.com/user-attachments/assets/0ec79ba0-c114-4088-af0d-9ce5cb1f2ed7" />
<img width="1917" height="1088" alt="Screenshot 2026-12-07 150100" src="https://github.com/user-attachments/assets/dd999583-2559-4cb5-9d96-698693d6627d" />


