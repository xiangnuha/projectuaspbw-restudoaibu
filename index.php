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
// --- Kalender mood kecil di hero (mood terbanyak per hari, bulan ini) ---
$moodHari = [];
try {
    $awalBulan = date("Y-m-01 00:00:00");
    $akhirBulan = date("Y-m-01 00:00:00", strtotime("first day of next month"));
    $stmt = $conn->prepare(
        "SELECT DAY(tanggal) AS hari, mood, COUNT(*) AS jumlah, MAX(tanggal) AS terakhir
         FROM article
         WHERE mood IS NOT NULL AND tanggal >= ? AND tanggal < ?
         GROUP BY DAY(tanggal), mood
         ORDER BY jumlah, terakhir"
    );
    $stmt->bind_param("ss", $awalBulan, $akhirBulan);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $b) {
        $moodHari[(int)$b["hari"]] = $b["mood"];
    }
    $stmt->close();
} catch (Throwable $e) {
    $moodHari = [];
}
$warnaMood = ["positif" => "text-bg-success", "netral" => "text-bg-secondary", "negatif" => "text-bg-danger"];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Ceritain harimu di jurnal harian online. AI otomatis memberi tag topik dan membaca mood setiap cerita, lengkap dengan kalender mood bulanan.">
  <meta name="theme-color" content="#2336a8">
  <title>Ceritain — Jurnal Harian Online dengan AI Mood Tracker</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Gabarito:wght@500;700&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="css/ceritain.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-expand-lg sticky-top border-bottom">
    <div class="container py-1">
      <a class="navbar-brand fw-bold fs-4" href="#beranda">cerit<span class="text-success">ain.</span></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama" aria-controls="menuUtama" aria-expanded="false" aria-label="Buka navigasi"><span class="navbar-toggler-icon"></span></button>
      <div class="collapse navbar-collapse" id="menuUtama">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
          <li class="nav-item"><a class="nav-link" href="#jurnal">Jurnal</a></li>
          <li class="nav-item"><a class="nav-link" href="mood.php">Mood</a></li>
          <li class="nav-item"><a class="nav-link" href="#galeri">Galeri</a></li>
          <li class="nav-item"><a class="nav-link" href="#profile">Tim</a></li>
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
    <section class="hero" id="beranda">
      <div class="container">
        <div class="row align-items-center gy-5 gx-lg-5">
          <div class="col-lg-7">
            <h1 class="mb-4">Hari ini gimana? Ceritain aja.</h1>
            <p class="hero-teks mb-4">Tulis ceritamu, lalu AI membaca topik dan suasana hatinya. Setiap hari dapat satu warna, jadi kamu bisa lihat bulanmu lebih banyak cerah atau mendungnya.</p>
            <a class="btn btn-success btn-lg" href="#jurnal">Baca jurnal</a>
            <p class="hero-waktu mt-4 mb-0"><span id="tanggal"></span>, <span id="jam"></span></p>
          </div>
          <div class="col-lg-5">
            <a class="bulan-ini" href="mood.php">
              <h2 class="h4 mb-0">Mood bulan ini</h2>
              <div class="bulan-grid">
                <?php for ($i = 1; $i < (int)date("N", strtotime(date("Y-m-01"))); $i++): ?><span></span><?php endfor; ?>
                <?php for ($d = 1; $d <= (int)date("t"); $d++): ?>
                  <span class="bulan-hari <?= isset($moodHari[$d]) ? "mood-" . h($moodHari[$d]) : "" ?> <?= $d === (int)date("j") ? "hari-ini" : "" ?>"><?= $d ?></span>
                <?php endfor; ?>
              </div>
              <span class="bulan-link">Buka kalender mood</span>
            </a>
          </div>
        </div>
      </div>
    </section>
 
    <!-- ===== JURNAL + FILTER TAG (hasil AI) ===== -->
    <section class="container bagian" id="jurnal">
      <h2 class="judul-bagian">Cerita terbaru</h2>
      <p class="text-secondary mb-0">Warna kartu mengikuti mood ceritanya: kuning positif, biru netral, merah muda negatif.</p>

      <?php if ($daftarTag): ?>
      <nav class="saring" aria-label="Saring jurnal menurut tag">
        <a href="index.php#jurnal" class="<?= $tagDipilih === "" ? "aktif" : "" ?>">Semua</a>
        <?php foreach ($daftarTag as $t): ?>
          <a href="index.php?tag=<?= rawurlencode($t["nama"]) ?>#jurnal" class="<?= $tagDipilih === $t["nama"] ? "aktif" : "" ?>">#<?= h($t["nama"]) ?> (<?= (int)$t["jumlah"] ?>)</a>
        <?php endforeach; ?>
      </nav>
      <?php endif; ?>

      <?php if (!$artikel): ?>
        <p class="mt-4">Belum ada jurnal<?= $tagDipilih !== "" ? " dengan tag ini" : "" ?>.</p>
      <?php else: ?>
      <div class="jurnal-grid mt-4">
        <?php foreach ($artikel as $a): $idA = (int)$a["id"]; ?>
        <article class="cerita <?= !empty($a["mood"]) ? "mood-" . h($a["mood"]) : "" ?>">
          <?php if (!empty($a["gambar"]) && is_file(__DIR__ . "/img/" . basename($a["gambar"]))): ?>
            <img class="cerita-foto" src="img/<?= rawurlencode(basename($a["gambar"])) ?>" alt="<?= h($a["judul"]) ?>" loading="lazy">
          <?php endif; ?>
          <div class="cerita-badan">
            <div class="cerita-info">
              <span><?= h(date("d/m/Y", strtotime($a["tanggal"]))) ?></span>
              <?php if (!empty($a["mood"])): ?><span><?= h($a["mood"]) ?><?= !empty($a["suasana"]) ? ", " . h($a["suasana"]) : "" ?></span><?php endif; ?>
            </div>
            <h3><?= h($a["judul"]) ?></h3>
            <p class="cerita-isi"><?= h(mb_strimwidth($a["isi"], 0, 220, "…")) ?></p>
            <?php if (!empty($tagPerArtikel[$idA])): ?>
            <div class="cerita-tag">
              <?php foreach ($tagPerArtikel[$idA] as $tag): ?><a href="index.php?tag=<?= rawurlencode($tag) ?>#jurnal">#<?= h($tag) ?></a><?php endforeach; ?>
            </div>
            <?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>
    
    <!-- ===== GALERI ===== -->
    <section class="container bagian" id="galeri">
      <h2 class="judul-bagian mb-4">Galeri</h2>
      <?php if (!$galeri): ?>
        <p>Belum ada foto di galeri.</p>
      <?php else: ?>
      <div class="galeri-kolom">
        <?php foreach ($galeri as $g): ?>
          <?php if (!is_file(__DIR__ . "/img/" . basename($g["gambar"]))) continue; ?>
          <figure>
            <img src="img/<?= rawurlencode(basename($g["gambar"])) ?>" alt="<?= h($g["judul"]) ?>" loading="lazy">
            <figcaption><?= h($g["judul"]) ?></figcaption>
          </figure>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>
 
    <section class="tim bagian" id="profile">
      <div class="container">
        <h2 class="judul-bagian">Yang bikin Ceritain</h2>
        <p class="mb-0">Tiga mahasiswa Teknik Informatika, proyek akhir Pemrograman Berbasis Web 2026.</p>
        <div class="tim-daftar">
          <?php foreach ($tim as $a): ?>
          <article>
            <img src="img/<?= rawurlencode($a["foto"]) ?>" alt="Foto <?= h($a["nama"]) ?>" loading="lazy">
            <div>
              <h3><?= h($a["nama"]) ?></h3>
              <p><?= h($a["peran"]) ?></p>
              <p><?= h($a["nim"]) ?></p>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
 
  </main>
  <button id="tombolAtas" type="button" aria-label="Kembali ke atas">
    ↑
  </button>
 
  <footer class="kaki">
    <div class="container">© 2026 Ceritain oleh Wishnu, Kanaya, dan Rafi</div>
  </footer>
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
 