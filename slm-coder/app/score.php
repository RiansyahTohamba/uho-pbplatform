<?php
// Penilaian otomatis kode PHP: sintaks (php -l) dan eksekusi (tanpa Warning/Fatal/Notice).
require __DIR__ . '/techniques.php';
require __DIR__ . '/sandbox.php';
header('Content-Type: application/json');
$code = (string)($_POST['code'] ?? '');
if ($code === '' || strlen($code) > 20000) { echo json_encode(['error' => 'kode kosong']); exit; }
$lint = php_lint($code);
$res = ['syntax_ok' => $lint === null, 'syntax_msg' => $lint];
if ($lint === null) {
    $out = run_php_snippet($code);
    $bad = preg_match('/(Warning|Fatal error|Parse error|Notice|Deprecated|Uncaught)/', $out);
    $res += ['run_ok' => !$bad && trim($out) !== '', 'run_msg' => $bad ? trim(substr($out, 0, 200)) : (trim($out) === '' ? 'tidak ada output' : null)];
} else {
    $res += ['run_ok' => false, 'run_msg' => 'lewati (sintaks error)'];
}
echo json_encode($res);
