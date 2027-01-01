<?php
header('Content-Type: application/json');
require __DIR__ . '/config.php';
require __DIR__ . '/techniques.php';
echo json_encode([
    'model' => ollama_model(),
    'teknik' => array_map(fn($k) => ['id' => $k, 'nama' => TEKNIK[$k], 'info' => TEKNIK_INFO[$k]], array_keys(TEKNIK)),
]);
