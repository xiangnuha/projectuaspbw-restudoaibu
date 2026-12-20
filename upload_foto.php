<?php
function upload_foto(array $file): array
{
    $hasil = ['status' => false, 'message' => ''];
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];

    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $hasil['message'] = 'Pilih gambar yang valid untuk diunggah.';
        return $hasil;
    }

    if ($file['size'] > 500000) {
        $hasil['message'] = 'Ukuran gambar maksimal 500 KB.';
        return $hasil;
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed, true)) {
        $hasil['message'] = 'Format gambar harus JPG, JPEG, PNG, atau GIF.';
        return $hasil;
    }

    $infoGambar = @getimagesize($file['tmp_name']);
    if ($infoGambar === false) {
        $hasil['message'] = 'File yang dipilih bukan gambar yang valid.';
        return $hasil;
    }

    $folderTujuan = __DIR__ . DIRECTORY_SEPARATOR . 'img';
    if (!is_dir($folderTujuan) && !mkdir($folderTujuan, 0755, true)) {
        $hasil['message'] = 'Folder penyimpanan gambar tidak dapat dibuat.';
        return $hasil;
    }

    $namaBaru = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $tujuan = $folderTujuan . DIRECTORY_SEPARATOR . $namaBaru;

    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        $hasil['message'] = 'Gagal memindahkan gambar ke folder img.';
        return $hasil;
    }

    return ['status' => true, 'message' => $namaBaru];
}
?>