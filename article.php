<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}
 
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/upload_foto.php';
require_once __DIR__ . '/ai/proses_ai.php';
 
// Token CSRF untuk request AJAX ke ai/endpoint.php
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
 
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
 
function kembaliDenganStatus(string $status): void
{
    header('Location: article.php?status=' . rawurlencode($status));
    exit;
}
 
function hapusFileGambar(string $nama): void
{
    if ($nama === '') return;
    $namaAman = basename($nama);
    $path = __DIR__ . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . $namaAman;
    if (is_file($path)) unlink($path);
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['hapus'])) {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id) kembaliDenganStatus('gagal-hapus');
 
        $stmt = $conn->prepare('SELECT gambar FROM article WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $artikelLama = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$artikelLama) kembaliDenganStatus('gagal-hapus');
 
        $stmt = $conn->prepare('DELETE FROM article WHERE id = ?');
        $stmt->bind_param('i', $id);
        $berhasil = $stmt->execute();
        $stmt->close();
        if ($berhasil) {
            hapusFileGambar((string)$artikelLama['gambar']);
            kembaliDenganStatus('hapus-sukses');
        }
        kembaliDenganStatus('gagal-hapus');
    }
 
    if (isset($_POST['simpan'])) {
        $judul = trim($_POST['judul'] ?? '');
        $isi = trim($_POST['isi'] ?? '');
        $username = (string)$_SESSION['username'];
        $tanggal = date('Y-m-d H:i:s');
        $id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : null;
        $gambarBaru = '';
 
        if ($judul === '' || $isi === '') kembaliDenganStatus('form-kosong');
 
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $hasilUpload = upload_foto($_FILES['gambar']);
            if (!$hasilUpload['status']) {
                $_SESSION['pesan_artikel'] = $hasilUpload['message'];
                kembaliDenganStatus('upload-gagal');
            }
            $gambarBaru = $hasilUpload['message'];
        }
 
        if ($id) {
            $stmt = $conn->prepare('SELECT gambar FROM article WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $artikelLama = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$artikelLama) {
                hapusFileGambar($gambarBaru);
                kembaliDenganStatus('gagal-simpan');
            }
 
            $gambar = $gambarBaru !== '' ? $gambarBaru : (string)$artikelLama['gambar'];
            $stmt = $conn->prepare('UPDATE article SET judul = ?, isi = ?, gambar = ?, tanggal = ?, username = ? WHERE id = ?');
            $stmt->bind_param('sssssi', $judul, $isi, $gambar, $tanggal, $username, $id);
            $berhasil = $stmt->execute();
            $stmt->close();
            if ($berhasil) {
                if ($gambarBaru !== '') hapusFileGambar((string)$artikelLama['gambar']);
                prosesAIArtikel($conn, $id, $judul, $isi);
                kembaliDenganStatus('edit-sukses');
            }
            hapusFileGambar($gambarBaru);
            kembaliDenganStatus('gagal-simpan');
        }
 
        $gambar = $gambarBaru;
        $stmt = $conn->prepare('INSERT INTO article (judul, isi, gambar, tanggal, username) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssss', $judul, $isi, $gambar, $tanggal, $username);
        $berhasil = $stmt->execute();
        $idBaru = (int)$conn->insert_id;
        $stmt->close();
        if ($berhasil) {
            prosesAIArtikel($conn, $idBaru, $judul, $isi);
            kembaliDenganStatus('tambah-sukses');
        }
        hapusFileGambar($gambarBaru);
        kembaliDenganStatus('gagal-simpan');
    }
}
 
$hasilQuery = $conn->query('SELECT id, judul, isi, gambar, tanggal, username, mood, suasana, ai_status FROM article ORDER BY tanggal DESC, id DESC');
$artikel = $hasilQuery ? $hasilQuery->fetch_all(MYSQLI_ASSOC) : [];
 
// Tag per artikel
$tagPerArtikel = [];
$hasilTag = $conn->query('SELECT atg.article_id, t.nama FROM article_tags atg JOIN tags t ON t.id = atg.tag_id ORDER BY t.nama');
if ($hasilTag) {
    foreach ($hasilTag->fetch_all(MYSQLI_ASSOC) as $b) $tagPerArtikel[(int)$b['article_id']][] = $b['nama'];
}
$warnaMood = ['positif' => 'text-bg-success', 'netral' => 'text-bg-secondary', 'negatif' => 'text-bg-danger'];
$warnaStatus = ['sukses' => 'text-success', 'manual' => 'text-primary', 'gagal' => 'text-danger', 'belum' => 'text-secondary'];
$pesanStatus = [
    'tambah-sukses' => 'Artikel berhasil ditambahkan.',
    'edit-sukses' => 'Artikel berhasil diperbarui.',
    'hapus-sukses' => 'Artikel berhasil dihapus.',
    'gagal-hapus' => 'Artikel gagal dihapus.',
    'gagal-simpan' => 'Artikel gagal disimpan. Pastikan tabel article sudah dibuat.',
    'form-kosong' => 'Judul dan isi artikel wajib diisi.',
    'upload-gagal' => $_SESSION['pesan_artikel'] ?? 'Gambar gagal diunggah.'
];
$status = $_GET['status'] ?? '';
$pesan = $pesanStatus[$status] ?? '';
unset($_SESSION['pesan_artikel']);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kelola Artikel — Ceritain</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Gabarito:wght@500;700&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="css/ceritain.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">cerit<span class="text-success">ain.</span></a>
    <div class="ms-auto d-flex gap-2 align-items-center">
      <a class="btn btn-outline-secondary btn-sm" href="gallery.php">Kelola Galeri</a>
      <a class="btn btn-outline-secondary btn-sm" href="index.php">Kembali ke Beranda</a>
      <a class="btn btn-outline-danger btn-sm" href="logout.php">Logout</a>
    </div>
  </div>
</nav>
<main class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div><h1 class="h2 mb-0">Kelola Article</h1></div>
    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bi bi-plus-lg"></i> Tambah Article</button>
  </div>
  <?php if ($pesan !== ''): ?>
    <div class="alert <?= str_contains($status, 'gagal') || $status === 'form-kosong' ? 'alert-danger' : 'alert-success' ?> alert-dismissible fade show" role="alert">
      <?= h($pesan) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>
  <div class="card border-0 shadow-sm"><div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped table-hover align-middle mb-0">
        <thead><tr><th>No.</th><th>Gambar</th><th>Judul</th><th>Isi</th><th>Tanggal</th><th>Username</th><th>Hasil AI</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if (!$artikel): ?>
          <tr><td colspan="8" class="text-center text-secondary py-4">Belum ada artikel. Klik “Tambah Article” untuk membuat artikel pertama.</td></tr>
        <?php else: foreach ($artikel as $nomor => $row): $idArtikel = (int)$row['id']; ?>
          <tr>
            <td><?= $nomor + 1 ?></td>
            <td><?php if ($row['gambar'] !== '' && is_file(__DIR__ . '/img/' . basename($row['gambar']))): ?><img src="img/<?= rawurlencode(basename($row['gambar'])) ?>" alt="Gambar artikel" style="width:72px;height:54px;object-fit:cover" class="rounded"><?php else: ?><span class="text-secondary">—</span><?php endif; ?></td>
            <td class="fw-semibold"><?= h($row['judul']) ?></td><td><?= h(mb_strimwidth($row['isi'], 0, 90, '…')) ?></td><td><?= h($row['tanggal']) ?></td><td><?= h($row['username']) ?></td>
            <td id="ai<?= $idArtikel ?>" style="min-width:180px">
              <div class="ai-hasil">
                <?php if (!empty($row['mood'])): ?><span class="badge rounded-pill <?= $warnaMood[$row['mood']] ?? 'text-bg-secondary' ?>"><?= h($row['mood']) ?></span><?php endif; ?>
                <?php if (!empty($row['suasana'])): ?><span class="small text-secondary"><?= h($row['suasana']) ?></span><?php endif; ?>
                <div class="small mt-1"><?php foreach ($tagPerArtikel[$idArtikel] ?? [] as $tag): ?><span class="badge text-bg-light border me-1">#<?= h($tag) ?></span><?php endforeach; ?></div>
              </div>
              <div class="small fw-semibold ai-status <?= $warnaStatus[$row['ai_status']] ?? 'text-secondary' ?>">AI: <?= h($row['ai_status']) ?></div>
              <div class="ai-pesan small"></div>
              <div class="d-flex gap-1 mt-1">
                <button type="button" class="btn btn-outline-success btn-sm py-0 tombol-analisis" data-id="<?= $idArtikel ?>"><i class="bi bi-stars"></i> Analisis Ulang</button>
                <button type="button" class="btn btn-outline-primary btn-sm py-0" data-bs-toggle="modal" data-bs-target="#modalManual<?= $idArtikel ?>"><i class="bi bi-pencil-square"></i> Manual</button>
              </div>
            </td>
            <td class="text-nowrap">
              <button type="button" class="badge rounded-pill text-bg-success border-0" title="Edit" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $idArtikel ?>"><i class="bi bi-pencil"></i></button>
              <button type="button" class="badge rounded-pill text-bg-danger border-0" title="Hapus" data-bs-toggle="modal" data-bs-target="#modalHapus<?= $idArtikel ?>"><i class="bi bi-x-circle"></i></button>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div></div>
</main>
 
<div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="modalTambahLabel">Tambah Article</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <form method="post" action="" enctype="multipart/form-data">
      <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="judulTambah">Judul</label><input id="judulTambah" type="text" class="form-control" name="judul" placeholder="Tuliskan Judul Artikel" required></div>
        <div class="mb-3"><label class="form-label" for="isiTambah">Isi</label><textarea id="isiTambah" class="form-control" name="isi" rows="5" placeholder="Tuliskan Isi Artikel" required></textarea></div>
        <div class="mb-3"><label class="form-label" for="gambarTambah">Gambar (opsional, maks. 500 KB)</label><input id="gambarTambah" type="file" class="form-control" name="gambar" accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="simpan" value="1" class="btn btn-primary">Simpan</button></div>
    </form>
  </div></div>
</div>
 
<?php foreach ($artikel as $row): $idArtikel = (int)$row['id']; ?>
<div class="modal fade" id="modalEdit<?= $idArtikel ?>" tabindex="-1" aria-labelledby="modalEditLabel<?= $idArtikel ?>" aria-hidden="true">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="modalEditLabel<?= $idArtikel ?>">Edit Article</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <form method="post" action="" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="id" value="<?= $idArtikel ?>">
        <div class="mb-3"><label class="form-label" for="judulEdit<?= $idArtikel ?>">Judul</label><input id="judulEdit<?= $idArtikel ?>" type="text" class="form-control" name="judul" value="<?= h($row['judul']) ?>" required></div>
        <div class="mb-3"><label class="form-label" for="isiEdit<?= $idArtikel ?>">Isi</label><textarea id="isiEdit<?= $idArtikel ?>" class="form-control" name="isi" rows="5" required><?= h($row['isi']) ?></textarea></div>
        <div class="mb-3"><label class="form-label" for="gambarEdit<?= $idArtikel ?>">Ganti gambar (opsional, maks. 500 KB)</label><input id="gambarEdit<?= $idArtikel ?>" type="file" class="form-control" name="gambar" accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"></div>
        <?php if ($row['gambar'] !== '' && is_file(__DIR__ . '/img/' . basename($row['gambar']))): ?><div class="mb-2"><span class="form-label d-block">Gambar saat ini</span><img src="img/<?= rawurlencode(basename($row['gambar'])) ?>" alt="Gambar saat ini" class="img-thumbnail" style="max-height:140px"></div><?php endif; ?>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="simpan" value="1" class="btn btn-primary">Simpan Perubahan</button></div>
    </form>
  </div></div>
</div>
<div class="modal fade" id="modalHapus<?= $idArtikel ?>" tabindex="-1" aria-labelledby="modalHapusLabel<?= $idArtikel ?>" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="modalHapusLabel<?= $idArtikel ?>">Konfirmasi Hapus Article</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <form method="post" action="">
      <div class="modal-body">Yakin akan menghapus artikel “<strong><?= h($row['judul']) ?></strong>”?</div>
      <div class="modal-footer"><input type="hidden" name="id" value="<?= $idArtikel ?>"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="hapus" value="1" class="btn btn-danger">Hapus</button></div>
    </form>
  </div></div>
</div>
<div class="modal fade" id="modalManual<?= $idArtikel ?>" tabindex="-1" aria-labelledby="modalManualLabel<?= $idArtikel ?>" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="modalManualLabel<?= $idArtikel ?>">Isi Tag &amp; Mood Manual</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <form class="form-manual" data-id="<?= $idArtikel ?>">
      <div class="modal-body">
        <p class="small text-secondary">Jalur cadangan kalau AI gagal. Artikel: <strong><?= h($row['judul']) ?></strong></p>
        <div class="mb-3"><label class="form-label" for="tagsManual<?= $idArtikel ?>">Tag (pisahkan dengan koma, maks. 5)</label><input id="tagsManual<?= $idArtikel ?>" type="text" class="form-control" name="tags" value="<?= h(implode(', ', $tagPerArtikel[$idArtikel] ?? [])) ?>" placeholder="kuliah, olahraga, keluarga" required></div>
        <div class="mb-3"><label class="form-label" for="moodManual<?= $idArtikel ?>">Mood</label>
          <select id="moodManual<?= $idArtikel ?>" class="form-select" name="mood" required>
            <?php foreach (['positif', 'netral', 'negatif'] as $m): ?><option value="<?= $m ?>" <?= ($row['mood'] ?? '') === $m ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?>
          </select></div>
        <div class="mb-3"><label class="form-label" for="suasanaManual<?= $idArtikel ?>">Suasana (1 kata, opsional)</label><input id="suasanaManual<?= $idArtikel ?>" type="text" class="form-control" name="suasana" maxlength="30" value="<?= h($row['suasana'] ?? '') ?>"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
    </form>
  </div></div>
</div>
<?php endforeach; ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const CSRF = <?= json_encode($_SESSION['csrf']) ?>;
  const warnaMood = { positif: 'text-bg-success', netral: 'text-bg-secondary', negatif: 'text-bg-danger' };
  const warnaStatus = { sukses: 'text-success', manual: 'text-primary', gagal: 'text-danger', belum: 'text-secondary' };
 
  // Kirim request AJAX ke ai/endpoint.php
  
  async function kirimAI(data) { 
    data.append('csrf', CSRF);
    try {
      return await $.ajax({   
        url: 'ai/endpoint.php',    
        method: 'POST',
        data: data,
        dataType: 'json',
        processData: false,
        contentType: false
      });  
    } catch (err) { 
      return err.responseJSON || { ok: false, pesan: 'Respons server tidak valid.' };  
    }  
  }
 
  // Perbarui sel "Hasil AI" tanpa reload (pakai textContent supaya aman dari XSS)
  function tampilkanHasil(id, hasil) {
    const sel = document.getElementById('ai' + id);
    const pesan = sel.querySelector('.ai-pesan');
    pesan.textContent = hasil.pesan || '';
    pesan.className = 'ai-pesan small ' + (hasil.ok ? 'text-success' : 'text-danger');
 
    if (hasil.ai_status) {
      const st = sel.querySelector('.ai-status');
      st.textContent = 'AI: ' + hasil.ai_status;
      st.className = 'small fw-semibold ai-status ' + (warnaStatus[hasil.ai_status] || 'text-secondary');
    }
    if (!hasil.ok) return;
 
    const wadah = sel.querySelector('.ai-hasil');
    wadah.replaceChildren();
    if (hasil.mood) {
      const b = document.createElement('span');
      b.className = 'badge rounded-pill ' + (warnaMood[hasil.mood] || 'text-bg-secondary');
      b.textContent = hasil.mood;
      wadah.append(b, ' ');
    }
    if (hasil.suasana) {
      const s = document.createElement('span');
      s.className = 'small text-secondary';
      s.textContent = hasil.suasana;
      wadah.append(s);
    }
    const daftar = document.createElement('div');
    daftar.className = 'small mt-1';
    (hasil.tags || []).forEach(t => {
      const b = document.createElement('span');
      b.className = 'badge text-bg-light border me-1';
      b.textContent = '#' + t;
      daftar.append(b);
    });
    wadah.append(daftar);
  }
 
  // Tombol "Analisis Ulang"
  document.querySelectorAll('.tombol-analisis').forEach(tombol => {
    tombol.addEventListener('click', async () => {
      const id = tombol.dataset.id;
      const teksAsli = tombol.innerHTML;
      tombol.disabled = true;
      tombol.textContent = 'Menganalisis…';
      const data = new FormData();
      data.append('aksi', 'analisis');
      data.append('id', id);
      try {
        tampilkanHasil(id, await kirimAI(data));
      } catch {
        tampilkanHasil(id, { ok: false, pesan: 'Gagal menghubungi server.' });
      }
      tombol.disabled = false;
      tombol.innerHTML = teksAsli;
    });
  });
 
  // Form "Manual"
  document.querySelectorAll('.form-manual').forEach(form => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const id = form.dataset.id;
      const tombol = form.querySelector('button[type=submit]');
      tombol.disabled = true;
      const data = new FormData(form);
      data.append('aksi', 'manual');
      data.append('id', id);
      let hasil;
      try { hasil = await kirimAI(data); }
      catch { hasil = { ok: false, pesan: 'Gagal menghubungi server.' }; }
      tombol.disabled = false;
      tampilkanHasil(id, hasil);
      if (hasil.ok) bootstrap.Modal.getInstance(document.getElementById('modalManual' + id))?.hide();
      else alert(hasil.pesan);
    });
  });
</script>
</body>
</html>