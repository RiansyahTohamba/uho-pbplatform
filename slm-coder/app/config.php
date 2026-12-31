<?php
// Konfigurasi dan system prompt untuk SLM.
function materi_ringkas(): string {
    $files = [
        '/materi/web-statis/index.html' => 'HTML',
        '/materi/index.php'             => 'PHP dasar',
        '/materi/fungsi.php'            => 'PHP OOP/fungsi',
        '/materi/db_select.php'         => 'PHP PDO select',
    ];
    $out = '';
    foreach ($files as $path => $label) {
        if (is_readable($path)) {
            $out .= "\n--- Contoh materi kuliah ($label) ---\n" . substr(file_get_contents($path), 0, 1200) . "\n";
        }
    }
    return $out;
}

function system_prompt(): string {
    return <<<P
Kamu adalah asisten pembelajaran Pemrograman Berbasis Platform (PBP). Mahasiswa mengirim teori dasar
web statis (HTML, CSS, JavaScript) atau PHP dasar (variabel, array, perulangan, fungsi, class/OOP, PDO select).
Tugasmu: jelaskan singkat dalam Bahasa Indonesia (maks 3 kalimat), lalu berikan CONTOH KODE yang bisa langsung dijalankan.
Aturan:
- Untuk HTML/CSS/JS berikan SATU file HTML lengkap (<!DOCTYPE html>) dalam satu blok ```html, CSS di <style>, JS di <script>, tanpa library eksternal.
- Untuk PHP berikan satu blok ```php yang diawali <?php dan menghasilkan output dengan echo. Jangan butuh database sungguhan; untuk PDO gunakan SQLite in-memory (sqlite::memory:).
- Kode singkat, sederhana, diberi komentar bahasa Indonesia, gaya mirip w3schools.
- Jangan tulis lebih dari satu blok kode kecuali diminta.
Gaya kode mengikuti materi kuliah berikut:
P . materi_ringkas();
}
