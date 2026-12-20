<?php
require_once __DIR__ . '/../config.php';

// Mengembalikan ['tags'=>[], 'mood'=>'', 'suasana'=>''] atau null kalau gagal
function analyzeJournal(string $teks): ?array {
    $teks = mb_substr(trim($teks), 0, 4000);
    if ($teks === '') return null;

    $data = [
        "model" => "openai/gpt-oss-120b",
        "response_format" => ["type" => "json_object"],
        "messages" => [
            ["role" => "system", "content" => "Kamu menganalisis jurnal harian berbahasa Indonesia. Balas HANYA JSON: {\"tags\":[3-5 tag topik, huruf kecil, 1-2 kata],\"mood\":\"positif|netral|negatif\",\"suasana\":\"satu kata\"}"],
            ["role" => "user", "content" => $teks]
        ]
    ];

    $ch = curl_init("https://api.groq.com/openai/v1/chat/completions");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json", "Authorization: Bearer " . AI_API_KEY],
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_TIMEOUT => 20,
    ]);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($res === false || $code !== 200) return null;   // API mati, timeout, kuota habis

    $body = json_decode($res, true);
    $isi  = $body['choices'][0]['message']['content'] ?? '';
    return validasiHasil(json_decode($isi, true));
}

// Memastikan jawaban AI sesuai format, kalau aneh -> null
function validasiHasil($h): ?array {
    if (!is_array($h)) return null;

    $mood = strtolower(trim($h['mood'] ?? ''));
    if (!in_array($mood, ['positif', 'netral', 'negatif'], true)) return null;

    $tags = [];
    foreach (($h['tags'] ?? []) as $t) {
        if (!is_string($t)) continue;
        $t = strtolower(trim($t));
        if ($t !== '' && mb_strlen($t) <= 30) $tags[] = $t;
    }
    $tags = array_slice(array_values(array_unique($tags)), 0, 5);
    if (count($tags) === 0) return null;

    $suasana = mb_substr(trim((string)($h['suasana'] ?? '')), 0, 30);
    return ['tags' => $tags, 'mood' => $mood, 'suasana' => $suasana];
}