<?php
require_once __DIR__ . '/ai_helper.php';
 
const MOOD_VALID = ['positif', 'netral', 'negatif'];
 
// Simpan mood + tag ke database (dipakai oleh AI maupun input manual)
function simpanHasilAI(mysqli $conn, int $id, string $mood, string $suasana, array $tags, string $status): void
{
    $stmt = $conn->prepare("UPDATE article SET mood = ?, suasana = ?, ai_status = ? WHERE id = ?");
    $stmt->bind_param('sssi', $mood, $suasana, $status, $id);
    $stmt->execute();
    $stmt->close();
 
    // Hapus tag lama, lalu simpan tag baru
    $stmt = $conn->prepare("DELETE FROM article_tags WHERE article_id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
 
    $insTag = $conn->prepare("INSERT INTO tags (nama) VALUES (?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)");
    $relasi = $conn->prepare("INSERT IGNORE INTO article_tags (article_id, tag_id) VALUES (?, ?)");
    foreach ($tags as $tag) {
        $insTag->bind_param('s', $tag);
        $insTag->execute();
        $tagId = $conn->insert_id;
        $relasi->bind_param('ii', $id, $tagId);
        $relasi->execute();
    }
    $insTag->close();
    $relasi->close();
}
 
// Catat kegagalan AI ke ai_logs dan tandai artikel
function catatGagalAI(mysqli $conn, int $id, string $pesan): void
{
    $stmt = $conn->prepare("UPDATE article SET ai_status = 'gagal' WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
 
    $status = 'gagal';
    $stmt = $conn->prepare("INSERT INTO ai_logs (article_id, status, pesan) VALUES (?, ?, ?)");
    $stmt->bind_param('iss', $id, $status, $pesan);
    $stmt->execute();
    $stmt->close();
}
 
// Analisis 1 artikel dengan AI. Tidak pernah membuat simpan artikel gagal.
function prosesAIArtikel(mysqli $conn, int $id, string $judul, string $isi): bool
{
    try {
        $hasil = analyzeJournal($judul . "\n\n" . $isi);
        if ($hasil === null) {
            catatGagalAI($conn, $id, 'API gagal atau respons AI tidak sesuai format');
            return false;
        }
        simpanHasilAI($conn, $id, $hasil['mood'], $hasil['suasana'], $hasil['tags'], 'sukses');
        return true;
    } catch (Throwable $e) {
        error_log('AI error: ' . $e->getMessage());
        return false;
    }
}
 
// Ambil tag satu artikel (untuk dikirim balik ke halaman)
function ambilTagArtikel(mysqli $conn, int $id): array
{
    $stmt = $conn->prepare("SELECT t.nama FROM article_tags atg JOIN tags t ON t.id = atg.tag_id WHERE atg.article_id = ? ORDER BY t.nama");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return array_column($rows, 'nama');
}
 