<?php
// Menjalankan snippet PHP untuk preview. HANYA UNTUK LATIHAN LOKAL (port terikat 127.0.0.1).
// Dibatasi: timeout 5 detik, tanpa shell, dan fungsi berbahaya dinonaktifkan.
header('Content-Type: text/html; charset=utf-8');
$code = (string)($_POST['code'] ?? '');
if ($code === '' || strlen($code) > 20000) { http_response_code(400); exit('Kode kosong/terlalu panjang'); }
if (strpos($code, '<?') === false) $code = "<?php\n" . $code;
$dir = sys_get_temp_dir() . '/run_' . bin2hex(random_bytes(6));
mkdir($dir);
$file = "$dir/snippet.php";
file_put_contents($file, $code);
$disabled = 'exec,system,passthru,shell_exec,proc_open,popen,pcntl_exec,curl_exec,curl_multi_exec,fsockopen,mail,symlink,link';
$cmd = 'timeout 5 php -d disable_functions=' . escapeshellarg($disabled)
     . ' -d open_basedir=' . escapeshellarg($dir . ':/tmp')
     . ' -d display_errors=1 -d html_errors=0 ' . escapeshellarg($file) . ' 2>&1';
$out = shell_exec($cmd);
@unlink($file); @rmdir($dir);
echo '<pre style="font:14px/1.5 monospace;margin:0;white-space:pre-wrap">' . ($out === null || $out === '' ? '(tidak ada output)' : $out) . '</pre>';
