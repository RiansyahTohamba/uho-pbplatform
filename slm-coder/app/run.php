<?php
// Preview PHP. HANYA UNTUK LATIHAN LOKAL (port terikat 127.0.0.1).
require __DIR__ . '/sandbox.php';
header('Content-Type: text/html; charset=utf-8');
$code = (string)($_POST['code'] ?? '');
if ($code === '' || strlen($code) > 20000) { http_response_code(400); exit('Kode kosong/terlalu panjang'); }
$out = run_php_snippet($code);
echo '<pre style="font:14px/1.5 monospace;margin:0;white-space:pre-wrap">' . ($out === '' ? '(tidak ada output)' : $out) . '</pre>';
