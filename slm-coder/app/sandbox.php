<?php
// Menjalankan snippet PHP secara terbatas (timeout 5 dtk, fungsi shell dimatikan). Hanya untuk latihan lokal.
function run_php_snippet(string $code): string {
    if (strpos($code, '<?') === false) $code = "<?php\n" . $code;
    $dir = sys_get_temp_dir() . '/run_' . bin2hex(random_bytes(6));
    mkdir($dir);
    $file = "$dir/snippet.php";
    file_put_contents($file, $code);
    $disabled = 'exec,system,passthru,shell_exec,proc_open,popen,pcntl_exec,curl_exec,curl_multi_exec,fsockopen,mail,symlink,link';
    $cmd = 'timeout 5 php -d disable_functions=' . escapeshellarg($disabled)
         . ' -d open_basedir=' . escapeshellarg($dir . ':/tmp')
         . ' -d error_reporting=32767 -d display_errors=1 -d html_errors=0 ' . escapeshellarg($file) . ' 2>&1';
    $out = shell_exec($cmd);
    @unlink($file); @rmdir($dir);
    return (string)$out;
}
