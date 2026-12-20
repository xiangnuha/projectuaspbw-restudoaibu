<?php
session_start();
 
// Halaman publik: boleh dibuka tanpa login. Menu admin hanya muncul kalau sudah login.
$sudahLogin = isset($_SESSION["username"]);
 
require_once __DIR__ . "/koneksi.php";
 
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
 
// Tag yang dipilih dari URL, contoh: index.php?tag=futsal
$tagDipilih = trim($_GET["tag"] ?? "");
 
$artikel = [];
$daftarTag = [];
$tagPerArtikel = [];
$galeri = [];
 
// --- Artikel + hasil AI ---
// Dibungkus try/catch: kalau tabel AI bermasalah, halaman tetap tampil (artikel tanpa tag).
try {
    if ($tagDipilih !== "") {
        $stmt = $conn->prepare(
            "SELECT a.id, a.judul, a.isi, a.gambar, a.tanggal, a.mood, a.suasana
             FROM article a
             JOIN article_tags atg ON atg.article_id = a.id
             JOIN tags t ON t.id = atg.tag_id
             WHERE t.nama = ?
             ORDER BY a.tanggal DESC"
        );
        $stmt->bind_param("s", $tagDipilih);
        $stmt->execute();
        $artikel = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        $hasil = $conn->query("SELECT id, judul, isi, gambar, tanggal, mood, suasana FROM article ORDER BY tanggal DESC LIMIT 12");
        $artikel = $hasil ? $hasil->fetch_all(MYSQLI_ASSOC) : [];
    }
 
    $hasil = $conn->query(
        "SELECT t.nama, COUNT(*) AS jumlah
         FROM tags t JOIN article_tags atg ON atg.tag_id = t.id
         GROUP BY t.id, t.nama
         ORDER BY jumlah DESC, t.nama
         LIMIT 20"
    );
    $daftarTag = $hasil ? $hasil->fetch_all(MYSQLI_ASSOC) : [];
 
    $hasil = $conn->query("SELECT atg.article_id, t.nama FROM article_tags atg JOIN tags t ON t.id = atg.tag_id ORDER BY t.nama");
    if ($hasil) {
        foreach ($hasil->fetch_all(MYSQLI_ASSOC) as $baris) {
            $tagPerArtikel[(int)$baris["article_id"]][] = $baris["nama"];
        }
    }
} catch (Throwable $e) {
    // Fallback tanpa fitur AI: tampilkan artikel saja
    $daftarTag = [];
    $tagPerArtikel = [];
    if (!$artikel) {
        $hasil = $conn->query("SELECT id, judul, isi, gambar, tanggal FROM article ORDER BY tanggal DESC LIMIT 12");
        $artikel = $hasil ? $hasil->fetch_all(MYSQLI_ASSOC) : [];
    }
}
 
// --- Galeri ---
try {
    $hasil = $conn->query("SELECT id, judul, gambar, tanggal FROM gallery ORDER BY tanggal DESC LIMIT 12");
    $galeri = $hasil ? $hasil->fetch_all(MYSQLI_ASSOC) : [];
} catch (Throwable $e) {
    $galeri = [];
}

$tim = [
  ['nama' => 'Wishnu Hafit Budi Prasetyo', 'nim' => 'A11.2025.16174', 'peran' => 'Backend AI',             'foto' => 'A11.2025.16174.jpg'],
  ['nama' => 'Kanaya Naila Sumitra',       'nim' => 'A11.2025.16578', 'peran' => 'Backend & Database',     'foto' => 'A11.2025.16578.jpeg'],
  ['nama' => 'Muhammad Rafi',              'nim' => 'A11.2025.16158', 'peran' => 'Frontend & Dokumentasi', 'foto' => 'A11.2025.16158.jpg'],
];
 
$warnaMood = ["positif" => "text-bg-success", "netral" => "text-bg-secondary", "negatif" => "text-bg-danger"];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Ceritain harimu di jurnal harian online. AI otomatis memberi tag topik dan membaca mood setiap cerita, lengkap dengan kalender mood bulanan.">
  <meta name="theme-color" content="#f6f3ed">
  <title>Ceritain — Jurnal Harian Online dengan AI Mood Tracker</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root { --ink:#20352d; --green:#416b55; --sage:#dce8d9; --cream:#f6f3ed; --muted:#718078; --line:#e5e9e3; }
    body.tema-gelap {
      --ink: #f1f5f2;
      --green: #9dc9aa;
      --sage: #304638;
      --cream: #18211c;
      --muted: #b3c0b8;
      --line: #3c4a41;
    }
 
    body.tema-gelap .navbar,
    body.tema-gelap .day-card,
    body.tema-gelap .profile-card,
    body.tema-gelap footer {
      background: #202c25;
      color: var(--ink);
    }
 
    body.tema-gelap .hero {
      background: var(--cream);
    }
 
    body.tema-gelap .schedule-wrap,
    body.tema-gelap .profile-section {
      background: #25332a;
      color: var(--ink);
    }
 
    body.tema-gelap .nav-link,
    body.tema-gelap .navbar-brand {
      color: var(--ink);
    }
 
    body.tema-gelap .text-secondary,
    body.tema-gelap footer {
      color: var(--muted) !important;
    }
    html { scroll-behavior:smooth; scroll-padding-top:82px; }
    body { background:var(--cream); color:var(--ink); font-family:system-ui,-apple-system,"Segoe UI",sans-serif; }
    .navbar { background:rgba(255,255,255,.94); backdrop-filter:blur(12px); }
    .navbar-brand { letter-spacing:-.04em; color:var(--ink); }
    .nav-link { color:#53645b; font-weight:600; }
    .nav-link:hover,.nav-link:focus { color:var(--green); }
    .eyebrow { color:var(--green); letter-spacing:.14em; font-size:.75rem; font-weight:800; text-transform:uppercase; }
    .hero { min-height:510px; background:radial-gradient(ellipse at 82% 40%,#e1eadb 0,transparent 32%),var(--cream); }
    .hero h1 { letter-spacing:-.065em; line-height:.98; }
    .hero-note { max-width:560px; color:var(--muted); }
    .hero-stamp img {
      width: 300px;
      height: 300px;
      object-fit: cover;
      border-radius: 50%;
    }
    .section-kicker { color:var(--green); font-size:.75rem; text-transform:uppercase; letter-spacing:.14em; font-weight:800; }
    .section-title { letter-spacing:-.045em; }
    .moment-card { border:0; border-radius:1.1rem; overflow:hidden; box-shadow:0 12px 34px rgba(33,52,42,.07); }
    .moment-art {
      height: 300px;
      overflow: hidden;
    }
    @media (min-width: 992px) {
      .hero-photo-col {
        transform: translateX(-20px);
      }
    }
    .moment-art img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }
    .art-one { background:#e3ecdf; } .art-two { background:#e4edf0; } .art-three { background:#f1e8d5; }
    .schedule-wrap { background:#fff; border-top:1px solid var(--line); border-bottom:1px solid var(--line); }
    .day-card { height:100%; border:1px solid var(--line); border-radius:1rem; background:#fff; padding:1.2rem; transition:transform .2s,box-shadow .2s; }
    .day-card:hover { transform:translateY(-4px); box-shadow:0 14px 30px rgba(33,52,42,.08); }
    .day-name { font-size:.8rem; letter-spacing:.1em; color:var(--green); font-weight:800; text-transform:uppercase; }
    .class-item { border-top:1px solid var(--line); padding-top:.9rem; margin-top:.9rem; }
    .class-time { color:var(--muted); font-size:.84rem; }
    .room { background:#eef3eb; color:var(--green); }
    .profile-section { background:#e9eee5; }
    .profile-photo { width:clamp(190px,24vw,270px); aspect-ratio:1; object-fit:cover; border-radius:50%; border:8px solid #fff; box-shadow:0 16px 36px rgba(33,52,42,.12); }
    .profile-card { border:0; border-radius:1.25rem; box-shadow:0 12px 34px rgba(33,52,42,.07); }
    .profile-card .table { --bs-table-bg:transparent; margin:0; }
    .profile-card th { width:34%; color:#728078; font-weight:600; }
    .profile-card td { color:var(--ink); font-weight:600; }
    footer { color:#718078; }
    @media (max-width:767.98px) {
      .hero { min-height:auto; }
      .hero-stamp { width:116px; height:116px; font-size:.8rem; margin:1.5rem auto 0; }
      .profile-layout { text-align:center; }
      .profile-card { text-align:left; }
    }
    #tombolAtas {
      position: fixed;
      right: 1.25rem;
      bottom: 1.25rem;
      z-index: 1000;
      display: none;
      width: 3rem;
      height: 3rem;
      border: 0;
      border-radius: 50%;
      background: var(--green);
      color: white;
      font-size: 1.5rem;
      cursor: pointer;
    }
    body.tema-gelap .hero {
      background: #18211c;
    }
 
    body.tema-gelap .moment-card,
    body.tema-gelap .moment-card .card-body {
      background: #202c25;
      color: var(--ink);
    }
 
    body.tema-gelap .profile-photo {
      border-color: #202c25;
    }
    body.tema-gelap #tombolLight {
      color: #fff;
      border-color: #fff;
    }
 
    body.tema-gelap #tombolLight:hover {
      color: #18211c;
      background: #fff;
    }
    </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg sticky-top border-bottom">
    <div class="container py-1">
      <a class="navbar-brand fw-bold fs-4" href="#beranda">cerit<span class="text-success">ain.</span></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama" aria-controls="menuUtama" aria-expanded="false" aria-label="Buka navigasi"><span class="navbar-toggler-icon"></span></button>
      <div class="collapse navbar-collapse" id="menuUtama">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
          <li class="nav-item"><a class="nav-link" href="#momen">Moment</a></li>
          <li class="nav-item"><a class="nav-link" href="#schedule">Schedule</a></li>
          <li class="nav-item"><a class="nav-link" href="#jurnal">Jurnal</a></li>
          <li class="nav-item"><a class="nav-link" href="#galeri">Galeri</a></li>
          <li class="nav-item"><a class="nav-link" href="#profile">Profile</a></li>
          <?php if ($sudahLogin): ?>
          <li class="nav-item"><a class="nav-link" href="article.php">Kelola Artikel</a></li>
          <li class="nav-item"><a class="nav-link" href="gallery.php">Kelola Galeri</a></li>
          <li class="nav-item"><a class="nav-link" href="mood.php">Mood</a></li>
          <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
          <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
          <?php endif; ?>
          <li class="nav-item">
            <button id="tombolDark" class="btn btn-sm btn-dark">Dark</button>
          </li>
          <li class="nav-item">
            <button id="tombolLight" class="btn btn-sm btn-outline-dark">Light</button>
          </li>
        </ul>
      </div>
    </div>
  </nav>
 
  <main>
    <section class="hero d-flex align-items-center" id="beranda">
      <div class="container py-5">
        <div class="row align-items-center g-4">
          <div class="col-lg-8 py-lg-5">
            <p class="eyebrow mb-3">Daily journal · 2026</p>
            <h1 class="display-1 fw-bold mb-4">Menyimpan<br>hari, satu cerita.</h1>
            <p class="hero-note fs-5">Ruang bersama untuk menyimpan cerita harian kami bertiga, dengan dukungan doa ibu dan ayah sehingga kami bisa mengerjakan Tugas Akhir mata kuliah Pemrograman Berbasis Web.</p>
            <div class="journal-clock mt-3">
              <div id="tanggal"></div>
              <div id="jam"></div>
            </div>
            <a class="btn btn-success rounded-pill px-4 py-2 mt-3" href="#momen">Jelajahi momen <span aria-hidden="true"></span></a>
          </div>
          <div class="col-lg-4 d-none d-lg-flex justify-content-center hero-photo-col"><div class="hero-stamp text-center"><div><span class="d-block fs-1"><img src="img/curug lawe.jpeg"></span><span class="small fw-bold"></span></div></div></div>
        </div>
      </div>
    </section>
 
    <section class="container py-5" id="momen">
      <div class="row align-items-end mb-4">
        <div class="col-md-8"><p class="section-kicker mb-2">Potongan cerita</p><h2 class="section-title display-5 fw-bold mb-0">Momen yang kusimpan</h2></div>
        <p class="col-md-4 text-secondary mb-1 mt-3 mt-md-0">Hal sederhana sering menjadi bagian paling berkesan dari sebuah hari.</p>
      </div>
      <div class="row g-4">
        <div class="col-md-6 col-lg-4"><article class="card moment-card h-100"><div class="moment-art art-one" aria-hidden="true"><img src="img/rawa pening.jpeg"></div><div class="card-body p-4"><p class="section-kicker mb-2">Waktu luang</p><h3 class="h4 fw-bold">Sudut yang hijau</h3><p class="text-secondary mb-0">Menyempatkan diri melihat keindahan alam dan menikmati jeda di tengah rutinitas.</p></div></article></div>
        <div class="col-md-6 col-lg-4"><article class="card moment-card h-100"><div class="moment-art art-two" aria-hidden="true"><img src="img/mencoba css.jpeg"></div><div class="card-body p-4"><p class="section-kicker mb-2">Proses belajar</p><h3 class="h4 fw-bold">Mencoba hal baru</h3><p class="text-secondary mb-0">Sedikit demi sedikit belajar merancang halaman web yang nyaman digunakan.</p></div></article></div>
        <div class="col-md-6 col-lg-4"><article class="card moment-card h-100"><div class="moment-art art-three" aria-hidden="true"><img src="img/jalma.jpeg"></div><div class="card-body p-4"><p class="section-kicker mb-2">Inspirasi</p><h3 class="h4 fw-bold">Ruang untuk tumbuh</h3><p class="text-secondary mb-0">Mengumpulkan ide dari buku, musik, dan percakapan sehari-hari.</p></div></article></div>
      </div>
    </section>
 
    <!-- ===== JURNAL + FILTER TAG (hasil AI) ===== -->
    <section class="container py-5" id="jurnal">
      <div class="row align-items-end mb-4">
        <div class="col-md-8"><p class="section-kicker mb-2">Catatan harian</p><h2 class="section-title display-5 fw-bold mb-0">Jurnal terbaru</h2></div>
        <p class="col-md-4 text-secondary mb-1 mt-3 mt-md-0">Tag dan mood setiap jurnal diberikan otomatis oleh AI.</p>
      </div>
 
      <?php if ($daftarTag): ?>
      <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="index.php#jurnal" class="btn btn-sm rounded-pill <?= $tagDipilih === "" ? "btn-success" : "btn-outline-success" ?>">Semua</a>
        <?php foreach ($daftarTag as $t): ?>
          <a href="index.php?tag=<?= rawurlencode($t["nama"]) ?>#jurnal"
             class="btn btn-sm rounded-pill <?= $tagDipilih === $t["nama"] ? "btn-success" : "btn-outline-success" ?>">
            #<?= h($t["nama"]) ?> <span class="opacity-75">(<?= (int)$t["jumlah"] ?>)</span>
          </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
 
      <?php if ($tagDipilih !== ""): ?>
        <p class="text-secondary">Menampilkan jurnal dengan tag <strong>#<?= h($tagDipilih) ?></strong>.</p>
      <?php endif; ?>
 
      <?php if (!$artikel): ?>
        <p class="text-secondary">Belum ada jurnal<?= $tagDipilih !== "" ? " dengan tag ini" : "" ?>.</p>
      <?php else: ?>
      <div class="row g-4">
        <?php foreach ($artikel as $a): $idA = (int)$a["id"]; ?>
        <div class="col-md-6 col-lg-4">
          <article class="card moment-card h-100">
            <?php if (!empty($a["gambar"]) && is_file(__DIR__ . "/img/" . basename($a["gambar"]))): ?>
              <div class="moment-art"><img src="img/<?= rawurlencode(basename($a["gambar"])) ?>" alt="<?= h($a["judul"]) ?>"></div>
            <?php endif; ?>
            <div class="card-body p-4">
              <p class="section-kicker mb-2"><?= h(date("d M Y", strtotime($a["tanggal"]))) ?></p>
              <h3 class="h4 fw-bold"><?= h($a["judul"]) ?></h3>
              <?php if (!empty($a["mood"])): ?>
                <p class="mb-2">
                  <span class="badge rounded-pill <?= $warnaMood[$a["mood"]] ?? "text-bg-secondary" ?>"><?= h($a["mood"]) ?></span>
                  <?php if (!empty($a["suasana"])): ?><span class="small text-secondary">· <?= h($a["suasana"]) ?></span><?php endif; ?>
                </p>
              <?php endif; ?>
              <p class="text-secondary"><?= h(mb_strimwidth($a["isi"], 0, 160, "…")) ?></p>
              <?php if (!empty($tagPerArtikel[$idA])): ?>
                <div class="d-flex flex-wrap gap-1">
                  <?php foreach ($tagPerArtikel[$idA] as $tag): ?>
                    <a href="index.php?tag=<?= rawurlencode($tag) ?>#jurnal" class="badge rounded-pill room text-decoration-none">#<?= h($tag) ?></a>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </article>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>
 
    <!-- ===== GALERI ===== -->
    <section class="container py-5" id="galeri">
      <div class="row align-items-end mb-4">
        <div class="col-md-8"><p class="section-kicker mb-2">Album</p><h2 class="section-title display-5 fw-bold mb-0">Galeri</h2></div>
      </div>
      <?php if (!$galeri): ?>
        <p class="text-secondary">Belum ada foto di galeri.</p>
      <?php else: ?>
      <div class="row g-3">
        <?php foreach ($galeri as $g): ?>
          <?php if (!is_file(__DIR__ . "/img/" . basename($g["gambar"]))) continue; ?>
          <div class="col-6 col-md-4 col-lg-3">
            <figure class="card moment-card h-100 mb-0">
              <div class="moment-art" style="height:200px"><img src="img/<?= rawurlencode(basename($g["gambar"])) ?>" alt="<?= h($g["judul"]) ?>"></div>
              <figcaption class="card-body p-3"><h3 class="h6 fw-bold mb-0"><?= h($g["judul"]) ?></h3></figcaption>
            </figure>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>
 
    <section class="schedule-wrap py-5" id="schedule">
      <div class="container py-lg-3">
        <div class="text-center mb-4 mb-lg-5">
          <p class="section-kicker mb-2">Jadwal  mingguan</p>
          <h2 class="section-title display-5 fw-bold">Schedule kuliah</h2>
          <p class="text-secondary mb-0">Jadwal kuliah Senin sampai Jumat.</p>
        </div>
 
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-5 g-3 justify-content-center">
          <div class="col">
            <article class="day-card">
              <p class="day-name mb-0">Senin</p>
 
              <div class="class-item">
                <h3 class="h6 fw-bold mb-1">Logika Informatika</h3>
                <p class="class-time mb-2">07.00 – 09.30</p>
                <span class="badge rounded-pill room">H.3.8</span>
              </div>
 
              <div class="class-item">
                <h3 class="h6 fw-bold mb-1">Probabilitas dan Statistik</h3>
                <p class="class-time mb-2">09.30 – 12.00</p>
                <span class="badge rounded-pill room">H.4.1</span>
              </div>
 
              <div class="class-item">
                <h3 class="h6 fw-bold mb-1">Basis Data</h3>
                <p class="class-time mb-2">16.20 – 18.00</p>
                <span class="badge rounded-pill room">H.4.9</span>
              </div>
            </article>
          </div>
 
          <div class="col">
            <article class="day-card">
              <p class="day-name mb-0">Selasa</p>
 
              <div class="class-item">
                <h3 class="h6 fw-bold mb-1">Pemrograman Berbasis Web</h3>
                <p class="class-time mb-2">14.10 – 15.50</p>
                <span class="badge rounded-pill room">H.7.1</span>
              </div>
            </article>
          </div>
 
          <div class="col">
            <article class="day-card">
              <p class="day-name mb-0">Rabu</p>
 
              <div class="class-item">
                <h3 class="h6 fw-bold mb-1">Rekayasa Perangkat Lunak</h3>
                <p class="class-time mb-2">09.30 – 12.00</p>
                <span class="badge rounded-pill room">H.5.10</span>
              </div>
 
              <div class="class-item">
                <h3 class="h6 fw-bold mb-1">Kriptografi</h3>
                <p class="class-time mb-2">12.30 – 15.00</p>
                <span class="badge rounded-pill room">Kulino</span>
              </div>
            </article>
          </div>
 
          <div class="col">
            <article class="day-card">
              <p class="day-name mb-0">Kamis</p>
 
              <div class="class-item">
                <h3 class="h6 fw-bold mb-1">Basis Data</h3>
                <p class="class-time mb-2">08.40 – 10.20</p>
                <span class="badge rounded-pill room">H.7.1</span>
              </div>
            </article>
          </div>
 
          <div class="col">
            <article class="day-card">
              <p class="day-name mb-0">Jumat</p>
 
              <div class="class-item">
                <h3 class="h6 fw-bold mb-1">Data Mining</h3>
                <p class="class-time mb-2">09.30 – 12.00</p>
                <span class="badge rounded-pill room">Kulino</span>
              </div>
            </article>
          </div>
        </div>
      </div>
    </section>
 
    <section class="profile-section py-5" id="profile">
      <div class="container py-lg-4">
        <div class="text-center mb-4 mb-lg-5">
          <p class="section-kicker mb-2">Di balik jurnal ini</p>
          <h2 class="section-title display-5 fw-bold">Tim Kami</h2>
          <p class="text-secondary mb-0">Teknik Informatika · Pemrograman Berbasis Web 2026</p>
        </div>
        <div class="row g-4 justify-content-center">
          <?php foreach ($tim as $a): ?>
          <div class="col-md-6 col-lg-4">
            <article class="card profile-card h-100 text-center">
              <div class="card-body p-4">
                <img class="profile-photo mb-3" style="width:160px" src="img/<?= rawurlencode($a['foto']) ?>" alt="Foto <?= h($a['nama']) ?>" loading="lazy">
                <p class="section-kicker mb-1"><?= h($a['peran']) ?></p>
                <h3 class="h5 fw-bold mb-1"><?= h($a['nama']) ?></h3>
                <p class="text-secondary mb-0"><?= h($a['nim']) ?></p>
              </div>
            </article>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
 
  </main>
  <button id="tombolAtas" type="button" aria-label="Kembali ke atas">
    ↑
  </button>
 
  <footer class="bg-white border-top py-4"><div class="container d-flex flex-column flex-sm-row justify-content-between gap-2"><span>© 2026 nuharoom · Wishnu Prasetyo</span><span>Dirangkai dengan Bootstrap 5</span></div></footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function perbaruiWaktu() {
      const sekarang = new Date();
 
      const tanggal = sekarang.toLocaleDateString("id-ID", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric"
      });
 
      const jam = sekarang.toLocaleTimeString("id-ID");
 
      document.getElementById("tanggal").textContent = tanggal;
      document.getElementById("jam").textContent = jam;
    }
 
    perbaruiWaktu();
    setInterval(perbaruiWaktu, 1000);
    const tombolAtas = document.getElementById("tombolAtas");
 
    window.addEventListener("scroll", function () {
      if (window.scrollY > 300) {
        tombolAtas.style.display = "block";
      } else {
        tombolAtas.style.display = "none";
      }
    });
 
    tombolAtas.addEventListener("click", function () {
      window.scrollTo({
        top: 0,
        behavior: "smooth"
      });
    });
    document.getElementById("tombolDark").addEventListener("click", function () {
      document.body.classList.add("tema-gelap");
    });
 
    document.getElementById("tombolLight").addEventListener("click", function () {
      document.body.classList.remove("tema-gelap");
    });
  </script>
</body>
</html>
 