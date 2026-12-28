<?php
session_start();
require_once __DIR__ . '/koneksi.php';

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Bulan yang ditampilkan, contoh: mood.php?bulan=2026-12
$bulanParam = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanParam)) $bulanParam = date('Y-m');

$awal = new DateTimeImmutable($bulanParam . '-01');
$akhir = $awal->modify('+1 month');
$bulanSebelum = $awal->modify('-1 month')->format('Y-m');
$bulanSesudah = $akhir->format('Y-m');

$namaBulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$judulBulan = $namaBulan[(int)$awal->format('n')] . ' ' . $awal->format('Y');

// Ambil mood semua jurnal di bulan ini
$perHari = [];   // 'Y-m-d' => ['positif'=>n, 'netral'=>n, 'negatif'=>n, 'judul'=>[...], 'terakhir'=>mood]
$total = ['positif' => 0, 'netral' => 0, 'negatif' => 0];
$adaError = false;

try {
    $mulai = $awal->format('Y-m-d 00:00:00');
    $selesai = $akhir->format('Y-m-d 00:00:00');
    $stmt = $conn->prepare("SELECT DATE(tanggal) AS tgl, mood, judul FROM article
                            WHERE tanggal >= ? AND tanggal < ? AND mood IS NOT NULL
                            ORDER BY tanggal");
    $stmt->bind_param('ss', $mulai, $selesai);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $tgl = $r['tgl'];
        $mood = $r['mood'];
        if (!isset($total[$mood])) continue;
        $perHari[$tgl] ??= ['positif' => 0, 'netral' => 0, 'negatif' => 0, 'judul' => []];
        $perHari[$tgl][$mood]++;
        $perHari[$tgl]['judul'][] = $r['judul'];
        $perHari[$tgl]['terakhir'] = $mood;
        $total[$mood]++;
    }
    $stmt->close();
} catch (Throwable $e) {
    error_log('Kalender mood error: ' . $e->getMessage());
    $adaError = true;
}

// Mood dominan per hari (kalau seri, pakai mood jurnal terakhir hari itu)
function moodDominan(array $hari): string
{
    $maks = max($hari['positif'], $hari['netral'], $hari['negatif']);
    $kandidat = array_keys(array_filter(
        ['positif' => $hari['positif'], 'netral' => $hari['netral'], 'negatif' => $hari['negatif']],
        fn($n) => $n === $maks
    ));
    return count($kandidat) === 1 ? $kandidat[0] : $hari['terakhir'];
}

$warna = ['positif' => 'mood-positif', 'netral' => 'mood-netral', 'negatif' => 'mood-negatif'];
$emoji = ['positif' => '😊', 'netral' => '😐', 'negatif' => '😟'];

// Susun grid kalender (mulai Senin)
$jumlahHari = (int)$awal->format('t');
$kosongAwal = (int)$awal->format('N') - 1;
$hariIni = date('Y-m-d');
$totalJurnal = array_sum($total);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kalender Mood <?= h($judulBulan) ?> — Ceritain</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Gabarito:wght@500;700&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="css/ceritain.css" rel="stylesheet">
</head>
<body>
<nav class="navbar bg-white border-bottom">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">cerit<span class="text-success">ain.</span></a>
    <a class="btn btn-outline-secondary btn-sm" href="index.php#jurnal">Kembali ke Jurnal</a>
  </div>
</nav>

<main class="container py-5" style="max-width:900px">
  <h1 class="fw-bold mb-4">Kalender Mood</h1>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <a class="btn btn-outline-success btn-sm" href="mood.php?bulan=<?= h($bulanSebelum) ?>">&larr; Sebelumnya</a>
    <h2 class="h4 fw-bold mb-0"><?= h($judulBulan) ?></h2>
    <a class="btn btn-outline-success btn-sm" href="mood.php?bulan=<?= h($bulanSesudah) ?>">Berikutnya &rarr;</a>
  </div>

  <?php if ($adaError): ?>
    <div class="alert alert-warning">Data mood belum tersedia saat ini. Jurnal tetap bisa dibaca di halaman utama.</div>
  <?php endif; ?>

  <div class="kalender mb-2">
    <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $nh): ?>
      <div class="nama-hari"><?= $nh ?></div>
    <?php endforeach; ?>

    <?php for ($i = 0; $i < $kosongAwal; $i++): ?>
      <div class="sel kosong"></div>
    <?php endfor; ?>

    <?php for ($d = 1; $d <= $jumlahHari; $d++):
      $tgl = $awal->format('Y-m-') . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
      $hari = $perHari[$tgl] ?? null;
      $mood = $hari ? moodDominan($hari) : null;
      $kelas = 'sel' . ($mood ? ' ' . $warna[$mood] : '') . ($tgl === $hariIni ? ' hari-ini' : '');
      $judulTooltip = $hari ? $mood . ': ' . implode(' | ', $hari['judul']) : '';
    ?>
      <div class="<?= $kelas ?>" <?= $hari ? 'title="' . h($judulTooltip) . '"' : '' ?>>
        <div class="tgl"><?= $d ?></div>
        <?php if ($hari): ?>
          <div class="jml text-secondary"><?= count($hari['judul']) ?> jurnal</div>
          <div class="emo" aria-label="<?= h($mood) ?>"><?= $emoji[$mood] ?></div>
        <?php endif; ?>
      </div>
    <?php endfor; ?>
  </div>

  <div class="legenda small text-secondary mt-3 mb-4">
    <span class="mood-positif border"></span>Positif &nbsp;
    <span class="mood-netral border"></span>Netral &nbsp;
    <span class="mood-negatif border"></span>Negatif
  </div>

  <div class="row g-3">
    <?php foreach ($total as $m => $n): ?>
      <div class="col-4">
        <div class="p-3 rounded-3 text-center <?= $warna[$m] ?> border">
          <div class="fs-3"><?= $emoji[$m] ?></div>
          <div class="fw-bold fs-4"><?= $n ?></div>
          <div class="small text-capitalize"><?= $m ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="text-secondary small mt-3 mb-0">Total <?= $totalJurnal ?> jurnal dengan mood di bulan <?= h($judulBulan) ?>. Arahkan kursor ke tanggal untuk melihat judul jurnalnya.</p>
</main>
</body>
</html>
