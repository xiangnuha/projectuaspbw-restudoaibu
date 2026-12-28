# Ceritain — Smart Daily Journal

**Ceritain** adalah aplikasi jurnal harian berbasis web dengan fitur AI. Setiap jurnal yang ditulis dianalisis oleh AI untuk diberi **tag topik** (3–5 tag) dan **mood** (positif / netral / negatif + satu kata suasana). Tag dipakai untuk memfilter jurnal di halaman publik, dan mood ditampilkan sebagai **kalender mood bulanan**.

Proyek Akhir mata kuliah **Pemrograman Berbasis Web 2026** — Dosen Pengampu: Danny Oka Ratmana, M.Kom.

🌐 **Demo online:** https://ISI-URL-HOSTING-DI-SINI
🔑 **Akun demo:** username `admin` · password `admin123`

---

## Anggota Kelompok

| Nama | NIM | Peran |
|---|---|---|
| Wishnu Hafit Budi Prasetyo | A11.2025.16174 | Backend AI |
| Kanaya Naila Sumitra | A11.2025.16578 | Backend & Database |
| Muhammad Rafi | A11.2025.16158 | Frontend & Dokumentasi |

---

## Fitur

### Fitur utama (tetap berjalan tanpa AI)
- Login admin (password disimpan dengan `password_hash()`)
- CRUD artikel/jurnal dengan upload gambar
- CRUD galeri foto
- Halaman publik: daftar jurnal, galeri, dan profil tim

### Fitur AI (Smart Journal)
- **Auto-tagging:** AI memberi 3–5 tag topik untuk setiap jurnal
- **Analisis mood:** positif / netral / negatif + satu kata suasana
- **Filter tag** di halaman publik
- **Kalender mood bulanan** (`mood.php`)
- **Analisis ulang via AJAX** dari halaman admin
- **Input manual** tag & mood sebagai jalur cadangan jika AI gagal

### Ketahanan & fallback
- Jika API AI gagal / timeout / respons tidak sesuai format, **artikel tetap tersimpan**
- Respons AI selalu divalidasi sebelum disimpan
- Setiap kegagalan dicatat di tabel `ai_logs`
- Admin bisa menjalankan analisis ulang atau mengisi tag & mood secara manual

---

## Teknologi

- HTML, CSS (Bootstrap 5), JavaScript, AJAX (Fetch API)
- PHP Native 8.x (mysqli + prepared statement)
- MySQL / MariaDB
- API AI: **Groq** (model `openai/gpt-oss-120b`, mode JSON)

---

## Struktur Folder

```
├── ai/
│   ├── ai_helper.php      # Pemanggilan API Groq + validasi respons
│   ├── proses_ai.php      # Simpan hasil AI ke database + logging
│   └── endpoint.php       # Endpoint AJAX (analisis ulang & input manual)
├── img/                   # Gambar artikel, galeri, dan foto tim
├── index.php              # Halaman publik (jurnal + filter tag, galeri, tim)
├── mood.php               # Kalender mood bulanan
├── article.php            # Kelola artikel (admin) + panel hasil AI
├── gallery.php            # Kelola galeri (admin)
├── login.php / logout.php
├── koneksi.php            # Koneksi database
├── upload_foto.php        # Validasi & upload gambar
├── config.example.php     # Contoh konfigurasi (salin jadi config.php)
├── database.sql           # Struktur + data awal database
├── INSTALL.md             # Panduan instalasi
└── README.md
```

> `config.php` (berisi API key & password database) **tidak disimpan di repo** — lihat `.gitignore`.

---

## Cara Menjalankan

Panduan lengkap ada di **[INSTALL.md](INSTALL.md)**. Ringkasnya:

1. Clone repo ke folder web server (`htdocs` / `www`)
2. Import `database.sql` lewat phpMyAdmin
3. Salin `config.example.php` menjadi `config.php`, isi data database dan API key Groq
4. Buka `http://localhost/<nama-folder>/` di browser
