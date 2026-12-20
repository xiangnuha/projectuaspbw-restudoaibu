<?php
require_once __DIR__ . '/ai_helper.php';
header('Content-Type: text/plain');

echo "TES 1 - jurnal normal:\n";
print_r(analyzeJournal("Hari ini presentasi kelompok lancar, dosen memuji slide kami."));

echo "\n\nTES 2 - jawaban AI rusak (harus NULL):\n";
var_dump(validasiHasil(['mood' => 'bahagia sekali', 'tags' => []]));