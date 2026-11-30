# Sistem Inventory — BasicWeb

> Aplikasi web **Sistem Inventory** berbasis PHP & MySQL dengan autentikasi multi-level (*User*, *Admin*, *Super Admin*), registrasi akun dengan alur verifikasi admin, dan dashboard manajemen pengguna.

---

## 📋 Daftar Isi

- [Fitur](#-fitur)
- [Prasyarat](#-prasyarat)
- [Struktur Proyek](#-struktur-proyek)
- [Cara Menjalankan](#-cara-menjalankan)
- [Konfigurasi Database](#-konfigurasi-database)
- [Akun Default](#-akun-default)
- [Level Akses](#-level-akses)
- [Teknologi](#-teknologi)

---

## ✨ Fitur

- 🔐 **Login multi-level** — User, Admin, Super Admin
- 📝 **Registrasi akun** dengan validasi lengkap (email, NIM, No. HP, dsb.)
- ✅ **Verifikasi admin** — pendaftaran baru membutuhkan persetujuan Admin/Super Admin
- 🛡️ **Keamanan** — CSRF token, prepared statements, XSS escape
- 👤 **Profil pengguna** — foto profil, nama, NIM, email
- 📊 **Dashboard** — tampilan informasi pengguna yang sedang login
- 📱 **Responsif** — layout mobile-friendly dengan Bootstrap 5

---

## 🔧 Prasyarat

Pastikan kamu sudah menginstal:

| Perangkat Lunak | Versi Minimum |
|---|---|
| [XAMPP](https://www.apachefriends.org/) | 8.x |
| PHP | 8.0+ |
| MySQL / MariaDB | 5.7+ |
| Apache | 2.4+ |
| Browser modern | Chrome, Firefox, Edge |

---

## 📂 Struktur Proyek

```
web_dhede/
├── app/
│   ├── controllers/
│   │   └── AuthController.php      # Handler login & registrasi
│   ├── pages/
│   │   └── user_verification.php   # Halaman verifikasi user (admin)
│   ├── dashboard.php               # Layout utama setelah login
│   └── home.php                    # Konten halaman beranda dashboard
│
├── assets/
│   ├── css/
│   │   └── style.css               # Stylesheet halaman login
│   └── images/                     # Gambar statis (logo, maskot, default avatar)
│
├── config/
│   └── database.php                # Konfigurasi koneksi MySQL
│
├── database/
│   └── schema.sql                  # Skema database (CREATE TABLE)
│
├── public/
│   └── index.php                   # Entry point — halaman login & registrasi
│
├── .gitignore
└── README.md
```

---

## 🚀 Cara Menjalankan

### 1. Clone Repository

```bash
git clone https://github.com/Dhede16/basicweb.git
cd basicweb
```

### 2. Pindahkan ke Direktori XAMPP

Salin atau pindahkan folder proyek ke:

```
C:\xampp\htdocs\web_dhede\
```

Sehingga struktur menjadi:

```
C:\xampp\htdocs\web_dhede\public\index.php
```

### 3. Jalankan XAMPP

1. Buka **XAMPP Control Panel**
2. Klik **Start** pada modul **Apache**
3. Klik **Start** pada modul **MySQL**

### 4. Import Database

1. Buka browser, akses **http://localhost/phpmyadmin**
2. Klik **New** → buat database baru bernama `dbs3alatih`
3. Pilih database `dbs3alatih`, klik tab **Import**
4. Klik **Choose File** → pilih file `database/schema.sql`
5. Klik **Go / Impor**

### 5. Konfigurasi Koneksi Database

Buka file `config/database.php` dan sesuaikan:

```php
$servername = "localhost";
$username   = "root";      // username MySQL kamu
$password   = "";          // password MySQL kamu (kosong = default XAMPP)
$dbname     = "dbs3alatih";
```

### 6. Buka Aplikasi

Buka browser dan akses:

```
http://localhost/web_dhede/public/index.php
```

---

## 🗄️ Konfigurasi Database

File skema ada di [`database/schema.sql`](database/schema.sql). Terdapat dua tabel utama:

| Tabel | Keterangan |
|---|---|
| `user` | Akun yang sudah diverifikasi dan aktif |
| `registrasi` | Pendaftaran baru yang menunggu persetujuan admin |

---

## 👤 Akun Default

Setelah import database, tambahkan akun admin secara manual melalui phpMyAdmin ke tabel `user`:

| Kolom | Nilai |
|---|---|
| `level` | `2` (Admin) atau `3` (Super Admin) |
| `username` | bebas |
| `password` | isi sesuai password (plain text — lihat catatan keamanan) |
| `aktif` | `1` |
| `hapus` | `0` |

> [!WARNING]
> Password saat ini disimpan dalam **plain text**. Sangat disarankan untuk menggantinya dengan `password_hash()` sebelum digunakan di lingkungan produksi.

---

## 🔑 Level Akses

| Level | Peran | Akses |
|---|---|---|
| `1` | User | Dashboard, profil |
| `2` | Admin | + Verifikasi pendaftaran user |
| `3` | Super Admin | + Semua akses admin |

---

## 🛠️ Teknologi

| Teknologi | Versi | Keterangan |
|---|---|---|
| PHP | 8.0+ | Backend & server-side logic |
| MySQL / MariaDB | 5.7+ | Database |
| Bootstrap | 5.3.8 | CSS framework |
| Bootstrap Icons | 1.11.3 | Icon library |
| Apache | 2.4+ | Web server (via XAMPP) |

---

## 📄 Lisensi

Proyek ini dibuat untuk keperluan pembelajaran. Seluruh hak cipta © 2026 **Dhede Febrian Purnawiranto**.



## Database Level 
2 = Admin
1 = User