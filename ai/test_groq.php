<?php
require_once __DIR__ . '/../config.php';

$jurnal = "Hari ini capek banget, kuliah pagi lalu sore latihan futsal. Tapi senang karena tim menang.";

$data = [
  "model" => "openai/gpt-oss-120b",
  "response_format" => ["type" => "json_object"],
  "messages" => [
    ["role" => "system", "content" => "Kamu menganalisis jurnal harian. Balas HANYA JSON: {\"tags\":[3-5 tag huruf kecil],\"mood\":\"positif|netral|negatif\",\"suasana\":\"satu kata\"}"],
    ["role" => "user", "content" => $jurnal]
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
$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

header('Content-Type: text/plain');
if ($code !== 200) { echo "Gagal (HTTP $code):\n$res"; exit; }

$hasil = json_decode(json_decode($res, true)['choices'][0]['message']['content'], true);
print_r($hasil);