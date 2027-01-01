<?php
// Endpoint chat: memilih teknik prompting lalu mengalirkan jawaban (NDJSON) ke browser.
require __DIR__ . '/config.php';
require __DIR__ . '/techniques.php';
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$hist = array_slice($in['messages'] ?? [], -10);
$t = $in['technique'] ?? 'zero';
if (!isset(TEKNIK[$t])) $t = 'zero';
header('Content-Type: application/x-ndjson');
header('X-Accel-Buffering: no');
while (ob_get_level()) ob_end_flush();
try {
    run_technique($t, system_prompt(), $hist);
} catch (Throwable $e) {
    emit(['error' => 'Gagal: ' . $e->getMessage() . '. Model mungkin masih diunduh (docker compose logs -f model-pull).']);
}
