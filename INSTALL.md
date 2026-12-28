# Panduan Instalasi — Ceritain

Panduan ini menjelaskan cara menjalankan Ceritain di komputer lokal (Laragon / XAMPP) maupun di hosting.

## Kebutuhan

- PHP **8.x** dengan ekstensi **cURL** dan **mysqli** aktif
- MySQL / MariaDB
- phpMyAdmin
- API key **Groq** (gratis)

---

## 1. Ambil source code

```bash
git clone https://github.com/xiangnuha/projectuaspbw-restudoaibu.git
```

Letakkan folder hasil clone di:
- **Laragon:** `C:\laragon\www\`
- **XAMPP:** `C:\xampp\htdocs\`

---

## 2. Import database

1. Jalankan Apache dan MySQL (Laragon: **Start All** · XAMPP: **Start** Apache & MySQL)
2. Buka **http://localhost/phpmyadmin**
3. Klik **New**, buat database bernama **`webdailyjurnal`** (collation `utf8mb4_unicode_ci`)
4. Pilih database tersebut → tab **Import** → pilih file **`database.sql`** → klik **Import**

Tabel yang akan terbentuk: `user`, `article`, `tags`, `article_tags`, `ai_logs`, `gallery`.

---

## 3. Buat API key Groq

1. Buka **https://console.groq.com** dan login
2. Menu **API Keys** → **Create API Key**
3. Salin key-nya (diawali `gsk_`) — key hanya ditampilkan sekali

---

## 4. Buat file `config.php`

`config.php` **tidak ada di repo** karena berisi data rahasia. Buat sendiri:

1. Salin `config.example.php` → ubah namanya menjadi **`config.php`**
2. Isi sesuai komputer/hosting Anda:

```php
<?php
define('AI_API_KEY', 'gsk_isi_api_key_groq_anda');

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'webdailyjurnal');
```

> ⚠️ Jangan pernah meng-commit `config.php` atau menuliskan API key di file lain.

---

## 5. Jalankan aplikasi

Buka di browser:

```
http://localhost/projectuaspbw-restudoaibu/
```

Login admin:
- **Username:** `admin`
- **Password:** `admin123`

---

## 6. Uji fitur AI

1. Login → menu **Kelola Artikel** → **Tambah Article**
2. Isi judul dan isi jurnal → **Simpan**
3. Di kolom **Hasil AI** akan muncul mood dan tag
4. Buka halaman utama → klik salah satu tag untuk memfilter jurnal
5. Buka **Mood** di navbar untuk melihat kalender mood bulanan

**Uji tanpa AI (fallback):** ubah sementara `AI_API_KEY` menjadi salah, lalu tambah artikel.
Artikel tetap tersimpan dengan status AI `gagal`, dan tercatat di tabel `ai_logs`.
Admin bisa mengisi tag & mood lewat tombol **Manual** atau mencoba lagi dengan **Analisis Ulang**.

---

## 7. Deploy ke hosting (contoh: InfinityFree)

1. Buat akun hosting dan database MySQL baru dari Control Panel. Catat: **hostname**, **username**, **password**, **nama database**
2. Buka phpMyAdmin hosting → **Import** `database.sql`
3. Upload semua file ke folder **`htdocs`** (kecuali folder `.git`)
4. Buat `config.php` langsung di File Manager hosting dengan data database hosting + API key
5. Aktifkan **SSL/HTTPS** gratis dari panel hosting
6. Pastikan folder `img/` bisa ditulis (untuk upload gambar)

> Catatan: hosting gratis membatasi waktu eksekusi PHP (±10 detik), karena itu timeout cURL di `ai/ai_helper.php` diset 8 detik.

---

## Troubleshooting

| Masalah | Solusi |
|---|---|
| `Unknown database` | Nama di `DB_NAME` tidak sama dengan database di phpMyAdmin |
| `Invalid API Key` (HTTP 401) | API key salah/terhapus; buat key baru di console.groq.com |
| `model_not_found` (HTTP 404) | Model sudah tidak tersedia; ganti nama model di `ai/ai_helper.php` sesuai daftar di console.groq.com/docs/models |
| Login gagal | Pastikan `database.sql` terbaru sudah di-import (password admin memakai `password_hash`) |
| Gambar tidak muncul | Pastikan file ada di folder `img/` |
