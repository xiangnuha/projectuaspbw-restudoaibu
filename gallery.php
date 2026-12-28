<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/upload_foto.php';

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function kembaliDenganStatus(string $status): void
{
    header('Location: gallery.php?status=' . rawurlencode($status));
    exit;
}

function hapusFileGambar(string $nama): void
{
    if ($nama === '') return;
    $path = __DIR__ . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . basename($nama);
    if (is_file($path)) unlink($path);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // HAPUS
    if (isset($_POST['hapus'])) {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id) kembaliDenganStatus('gagal-hapus');

        $stmt = $conn->prepare('SELECT gambar FROM gallery WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $lama = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$lama) kembaliDenganStatus('gagal-hapus');

        $stmt = $conn->prepare('DELETE FROM gallery WHERE id = ?');
        $stmt->bind_param('i', $id);
        $berhasil = $stmt->execute();
        $stmt->close();
        if ($berhasil) {
            hapusFileGambar((string)$lama['gambar']);
            kembaliDenganStatus('hapus-sukses');
        }
        kembaliDenganStatus('gagal-hapus');
    }

    // TAMBAH / EDIT
    if (isset($_POST['simpan'])) {
        $judul = trim($_POST['judul'] ?? '');
        $username = (string)$_SESSION['username'];
        $tanggal = date('Y-m-d H:i:s');
        $id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : null;
        $gambarBaru = '';

        if ($judul === '') kembaliDenganStatus('form-kosong');

        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $hasilUpload = upload_foto($_FILES['gambar']);
            if (!$hasilUpload['status']) {
                $_SESSION['pesan_galeri'] = $hasilUpload['message'];
                kembaliDenganStatus('upload-gagal');
            }
            $gambarBaru = $hasilUpload['message'];
        }

        if ($id) {
            // EDIT: gambar boleh tidak diganti
            $stmt = $conn->prepare('SELECT gambar FROM gallery WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $lama = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$lama) {
                hapusFileGambar($gambarBaru);
                kembaliDenganStatus('gagal-simpan');
            }

            $gambar = $gambarBaru !== '' ? $gambarBaru : (string)$lama['gambar'];
            $stmt = $conn->prepare('UPDATE gallery SET judul = ?, gambar = ?, tanggal = ?, username = ? WHERE id = ?');
            $stmt->bind_param('ssssi', $judul, $gambar, $tanggal, $username, $id);
            $berhasil = $stmt->execute();
            $stmt->close();
            if ($berhasil) {
                if ($gambarBaru !== '') hapusFileGambar((string)$lama['gambar']);
                kembaliDenganStatus('edit-sukses');
            }
            hapusFileGambar($gambarBaru);
            kembaliDenganStatus('gagal-simpan');
        }

        // TAMBAH: gambar wajib
        if ($gambarBaru === '') kembaliDenganStatus('gambar-kosong');

        $stmt = $conn->prepare('INSERT INTO gallery (judul, gambar, tanggal, username) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $judul, $gambarBaru, $tanggal, $username);
        $berhasil = $stmt->execute();
        $stmt->close();
        if ($berhasil) kembaliDenganStatus('tambah-sukses');
        hapusFileGambar($gambarBaru);
        kembaliDenganStatus('gagal-simpan');
    }
}

$hasilQuery = $conn->query('SELECT id, judul, gambar, tanggal, username FROM gallery ORDER BY tanggal DESC, id DESC');
$galeri = $hasilQuery ? $hasilQuery->fetch_all(MYSQLI_ASSOC) : [];

$pesanStatus = [
    'tambah-sukses' => 'Foto berhasil ditambahkan.',
    'edit-sukses'   => 'Foto berhasil diperbarui.',
    'hapus-sukses'  => 'Foto berhasil dihapus.',
    'gagal-hapus'   => 'Foto gagal dihapus.',
    'gagal-simpan'  => 'Foto gagal disimpan. Pastikan tabel gallery sudah dibuat.',
    'form-kosong'   => 'Judul foto wajib diisi.',
    'gambar-kosong' => 'Pilih gambar yang akan diunggah.',
    'upload-gagal'  => $_SESSION['pesan_galeri'] ?? 'Gambar gagal diunggah.',
];
$status = $_GET['status'] ?? '';
$pesan = $pesanStatus[$status] ?? '';
unset($_SESSION['pesan_galeri']);
$statusGagal = str_contains($status, 'gagal') || str_contains($status, 'kosong');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kelola Galeri — NuhaRoom</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Gabarito:wght@500;700&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="css/ceritain.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg bg-white border-bottom">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">cerit<span class="text-success">ain.</span></a>
    <div class="ms-auto d-flex gap-2 align-items-center">
      <a class="btn btn-outline-secondary btn-sm" href="article.php">Kelola Artikel</a>
      <a class="btn btn-outline-secondary btn-sm" href="index.php">Kembali ke Beranda</a>
      <a class="btn btn-outline-danger btn-sm" href="logout.php">Logout</a>
    </div>
  </div>
</nav>

<main class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
      <h1 class="h2 mb-0">Kelola Galeri</h1>
    </div>
    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="bi bi-plus-lg"></i> Tambah Foto
    </button>
  </div>

  <?php if ($pesan !== ''): ?>
    <div class="alert <?= $statusGagal ? 'alert-danger' : 'alert-success' ?> alert-dismissible fade show" role="alert">
      <?= h($pesan) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <?php if (!$galeri): ?>
    <div class="card border-0 shadow-sm"><div class="card-body text-center text-secondary py-5">
      Belum ada foto. Klik “Tambah Foto” untuk mengunggah foto pertama.
    </div></div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($galeri as $row): $idFoto = (int)$row['id']; ?>
        <div class="col-6 col-md-4 col-lg-3">
          <div class="card h-100 border-0 shadow-sm">
            <?php if (is_file(__DIR__ . '/img/' . basename($row['gambar']))): ?>
              <img src="img/<?= rawurlencode(basename($row['gambar'])) ?>" class="card-img-top" alt="<?= h($row['judul']) ?>" style="height:180px;object-fit:cover">
            <?php else: ?>
              <div class="bg-secondary-subtle d-flex align-items-center justify-content-center" style="height:180px"><span class="text-secondary">Gambar tidak ditemukan</span></div>
            <?php endif; ?>
            <div class="card-body">
              <h2 class="h6 mb-1"><?= h($row['judul']) ?></h2>
              <p class="small text-secondary mb-0"><?= h($row['tanggal']) ?> · <?= h($row['username']) ?></p>
            </div>
            <div class="card-footer bg-white border-0 d-flex gap-2">
              <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $idFoto ?>"><i class="bi bi-pencil"></i> Edit</button>
              <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalHapus<?= $idFoto ?>"><i class="bi bi-trash"></i> Hapus</button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="modalTambahLabel">Tambah Foto</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <form method="post" action="" enctype="multipart/form-data">
      <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="judulTambah">Judul</label><input id="judulTambah" type="text" class="form-control" name="judul" placeholder="Judul foto" required></div>
        <div class="mb-3"><label class="form-label" for="gambarTambah">Gambar (maks. 500 KB)</label><input id="gambarTambah" type="file" class="form-control" name="gambar" accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif" required></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="simpan" value="1" class="btn btn-primary">Simpan</button></div>
    </form>
  </div></div>
</div>

<?php foreach ($galeri as $row): $idFoto = (int)$row['id']; ?>
<!-- Modal Edit -->
<div class="modal fade" id="modalEdit<?= $idFoto ?>" tabindex="-1" aria-labelledby="modalEditLabel<?= $idFoto ?>" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="modalEditLabel<?= $idFoto ?>">Edit Foto</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <form method="post" action="" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="id" value="<?= $idFoto ?>">
        <div class="mb-3"><label class="form-label" for="judulEdit<?= $idFoto ?>">Judul</label><input id="judulEdit<?= $idFoto ?>" type="text" class="form-control" name="judul" value="<?= h($row['judul']) ?>" required></div>
        <div class="mb-3"><label class="form-label" for="gambarEdit<?= $idFoto ?>">Ganti gambar (opsional, maks. 500 KB)</label><input id="gambarEdit<?= $idFoto ?>" type="file" class="form-control" name="gambar" accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"></div>
        <?php if (is_file(__DIR__ . '/img/' . basename($row['gambar']))): ?>
          <div><span class="form-label d-block">Gambar saat ini</span><img src="img/<?= rawurlencode(basename($row['gambar'])) ?>" alt="Gambar saat ini" class="img-thumbnail" style="max-height:140px"></div>
        <?php endif; ?>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="simpan" value="1" class="btn btn-primary">Simpan Perubahan</button></div>
    </form>
  </div></div>
</div>

<!-- Modal Hapus -->
<div class="modal fade" id="modalHapus<?= $idFoto ?>" tabindex="-1" aria-labelledby="modalHapusLabel<?= $idFoto ?>" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="modalHapusLabel<?= $idFoto ?>">Konfirmasi Hapus Foto</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <form method="post" action="">
      <div class="modal-body">Yakin akan menghapus foto “<strong><?= h($row['judul']) ?></strong>”?</div>
      <div class="modal-footer"><input type="hidden" name="id" value="<?= $idFoto ?>"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="hapus" value="1" class="btn btn-danger">Hapus</button></div>
    </form>
  </div></div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
