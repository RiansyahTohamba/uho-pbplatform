<?php
header('Content-Type: application/json');
require __DIR__ . '/config.php';
echo json_encode([
    'model' => getenv('SLM_MODEL') ?: 'qwen2.5-coder:1.5b',
    'system' => system_prompt(),
]);
