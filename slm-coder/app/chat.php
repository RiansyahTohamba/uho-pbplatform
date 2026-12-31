<?php
// Proxy streaming ke Ollama (agar browser tidak perlu akses langsung & tidak ada masalah CORS).
require __DIR__ . '/config.php';
$in = json_decode(file_get_contents('php://input'), true);
$msgs = array_slice($in['messages'] ?? [], -10);
array_unshift($msgs, ['role' => 'system', 'content' => system_prompt()]);
$body = json_encode([
    'model' => getenv('SLM_MODEL') ?: 'qwen2.5-coder:1.5b',
    'messages' => $msgs,
    'stream' => true,
    'options' => ['temperature' => 0.2, 'num_ctx' => 4096],
]);
header('Content-Type: application/x-ndjson');
header('X-Accel-Buffering: no');
while (ob_get_level()) ob_end_flush();
$ch = curl_init((getenv('OLLAMA_URL') ?: 'http://ollama:11434') . '/api/chat');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT => 600,
    CURLOPT_WRITEFUNCTION => function ($c, $chunk) { echo $chunk; flush(); return strlen($chunk); },
]);
if (!curl_exec($ch)) {
    echo json_encode(['error' => 'Tidak bisa menghubungi Ollama: ' . curl_error($ch) . '. Model mungkin masih diunduh (docker compose logs -f model-pull).']) . "\n";
}
