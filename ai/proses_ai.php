<?php
require_once __DIR__ . '/ai_helper.php';

// Analisis 1 artikel dan simpan hasilnya. Tidak pernah membuat simpan artikel gagal.
function prosesAIArtikel(mysqli $conn, int $id, string $judul, string $isi): bool {
    try {
        $hasil = analyzeJournal($judul . "\n\n" . $isi);

        if ($hasil === null) {
            $stmt = $conn->prepare("UPDATE article SET ai_status = 'gagal' WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();

            $status = 'gagal';
            $pesan  = 'API gagal atau respons AI tidak sesuai format';
            $stmt = $conn->prepare("INSERT INTO ai_logs (article_id, status, pesan) VALUES (?, ?, ?)");
            $stmt->bind_param('iss', $id, $status, $pesan);
            $stmt->execute();
            $stmt->close();
            return false;
        }

        $mood = $hasil['mood'];
        $suasana = $hasil['suasana'];
        $stmt = $conn->prepare("UPDATE article SET mood = ?, suasana = ?, ai_status = 'sukses' WHERE id = ?");
        $stmt->bind_param('ssi', $mood, $suasana, $id);
        $stmt->execute();
        $stmt->close();

        // Hapus tag lama (untuk kasus edit), lalu simpan tag baru
        $stmt = $conn->prepare("DELETE FROM article_tags WHERE article_id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();

        $insTag = $conn->prepare("INSERT INTO tags (nama) VALUES (?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)");
        $relasi = $conn->prepare("INSERT IGNORE INTO article_tags (article_id, tag_id) VALUES (?, ?)");
        foreach ($hasil['tags'] as $tag) {
            $insTag->bind_param('s', $tag);
            $insTag->execute();
            $tagId = $conn->insert_id;
            $relasi->bind_param('ii', $id, $tagId);
            $relasi->execute();
        }
        $insTag->close();
        $relasi->close();
        return true;
    } catch (Throwable $e) {
        error_log('AI error: ' . $e->getMessage());
        return false;
    }
}