<?php
// Endpoint AJAX untuk halaman admin: analisis ulang dengan AI, atau simpan tag/mood manual.
// Selalu membalas JSON.
session_start();
header('Content-Type: application/json; charset=utf-8');
 
function balas(array $data, int $kode = 200): void
{
    http_response_code($kode);
    echo json_encode($data);
    exit;
}
 
if (!isset($_SESSION['username'])) balas(['ok' => false, 'pesan' => 'Silakan login dulu.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') balas(['ok' => false, 'pesan' => 'Metode tidak diizinkan.'], 405);
if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) balas(['ok' => false, 'pesan' => 'Token tidak valid, muat ulang halaman.'], 403);
 
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/proses_ai.php';
 
$aksi = $_POST['aksi'] ?? '';
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) balas(['ok' => false, 'pesan' => 'ID artikel tidak valid.'], 400);
 
try {
    $stmt = $conn->prepare('SELECT judul, isi FROM article WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $artikel = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$artikel) balas(['ok' => false, 'pesan' => 'Artikel tidak ditemukan.'], 404);
 
    if ($aksi === 'analisis') {
        $berhasil = prosesAIArtikel($conn, $id, $artikel['judul'], $artikel['isi']);
        if (!$berhasil) {
            balas(['ok' => false, 'ai_status' => 'gagal', 'pesan' => 'AI gagal menganalisis. Coba lagi nanti atau isi manual.']);
        }
    } elseif ($aksi === 'manual') {
        $mood = strtolower(trim($_POST['mood'] ?? ''));
        if (!in_array($mood, MOOD_VALID, true)) balas(['ok' => false, 'pesan' => 'Pilih mood yang valid.'], 400);
 
        $suasana = mb_substr(trim($_POST['suasana'] ?? ''), 0, 30);
 
        $tags = [];
        foreach (explode(',', $_POST['tags'] ?? '') as $t) {
            $t = mb_strtolower(trim($t));
            if ($t !== '' && mb_strlen($t) <= 30) $tags[] = $t;
        }
        $tags = array_slice(array_values(array_unique($tags)), 0, 5);
        if (!$tags) balas(['ok' => false, 'pesan' => 'Isi minimal 1 tag (pisahkan dengan koma).'], 400);
 
        simpanHasilAI($conn, $id, $mood, $suasana, $tags, 'manual');
    } else {
        balas(['ok' => false, 'pesan' => 'Aksi tidak dikenal.'], 400);
    }
 
    $stmt = $conn->prepare('SELECT mood, suasana, ai_status FROM article WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $baru = $stmt->get_result()->fetch_assoc();
    $stmt->close();
 
    balas([
        'ok' => true,
        'pesan' => $aksi === 'manual' ? 'Tag dan mood manual tersimpan.' : 'Analisis AI berhasil.',
        'mood' => $baru['mood'],
        'suasana' => $baru['suasana'],
        'ai_status' => $baru['ai_status'],
        'tags' => ambilTagArtikel($conn, $id),
    ]);
} catch (Throwable $e) {
    error_log('Endpoint AI error: ' . $e->getMessage());
    balas(['ok' => false, 'pesan' => 'Terjadi kesalahan di server.'], 500);
}
 