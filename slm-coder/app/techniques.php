<?php
// Teknik prompting untuk meningkatkan akurasi code generation SLM.
const TEKNIK = [
    'zero'   => 'Zero-shot',
    'few'    => 'Few-shot',
    'cot'    => 'Chain of Thought',
    'plan'   => 'Plan-then-Code',
    'refine' => 'Self-Refine',
    'repair' => 'Verify & Repair (PHP lint)',
];

const TEKNIK_INFO = [
    'zero'   => 'Langsung meminta kode tanpa contoh. Tercepat, baseline pembanding.',
    'few'    => 'Menyisipkan 2 contoh tanya-jawab (CSS class/id & PHP foreach) agar format dan gaya kode konsisten.',
    'cot'    => 'Model diminta bernalar langkah demi langkah di blok <pikir> sebelum menulis kode.',
    'plan'   => '2 tahap: (1) model membuat rencana/spesifikasi tanpa kode, (2) rencana dipakai untuk menulis kode.',
    'refine' => '2 tahap: model membuat draft, lalu memeriksa dan memperbaiki drafnya sendiri (checklist tag tertutup, sintaks, dsb).',
    'repair' => 'Kode PHP dicek dengan `php -l`; jika ada syntax error, pesan error dikirim balik ke model untuk diperbaiki (maks 2x). Non-PHP diperlakukan seperti Few-shot.',
];

const FEWSHOT = [
    ['user' => 'Teori CSS class dan id: class dipakai banyak elemen (.nama), id unik (#nama). Buat contoh.',
     'assistant' => "Class dipakai berulang dengan titik (.), id unik per halaman dengan tanda pagar (#).\n```html\n<!DOCTYPE html>\n<html>\n<head>\n<style>\n  /* class: bisa banyak elemen */\n  .merah { color: red; }\n  /* id: hanya satu elemen */\n  #judul { text-align: center; }\n</style>\n</head>\n<body>\n  <h1 id=\"judul\">Judul Halaman</h1>\n  <p class=\"merah\">Paragraf 1 merah</p>\n  <p class=\"merah\">Paragraf 2 merah</p>\n</body>\n</html>\n```"],
    ['user' => 'Teori PHP array dan foreach: tampilkan daftar tim dalam <li>.',
     'assistant' => "Array menyimpan banyak nilai; foreach mengulang setiap elemennya.\n```php\n<?php\n\$team = array('Bill', 'Mary', 'Mike');\necho \"<ul>\";\nforeach (\$team as \$el) {\n    echo \"<li>\$el</li>\";\n}\necho \"</ul>\";\n```"],
];

function ollama_url(): string { return (getenv('OLLAMA_URL') ?: 'http://ollama:11434') . '/api/chat'; }
function ollama_model(): string { return getenv('SLM_MODEL') ?: 'qwen2.5-coder:1.5b'; }

/** Panggilan non-streaming; mengembalikan teks jawaban. */
function llm(array $messages, float $temp = 0.2): string {
    $ch = curl_init(ollama_url());
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 600,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['model' => ollama_model(), 'messages' => $messages,
            'stream' => false, 'options' => ['temperature' => $temp, 'num_ctx' => 4096]]),
    ]);
    $r = curl_exec($ch);
    if ($r === false) throw new RuntimeException(curl_error($ch));
    $j = json_decode($r, true);
    if (isset($j['error'])) throw new RuntimeException(is_array($j['error']) ? json_encode($j['error']) : $j['error']);
    return $j['message']['content'] ?? '';
}

/** Streaming; setiap chunk NDJSON diteruskan ke klien. */
function llm_stream(array $messages, float $temp = 0.2): void {
    $ch = curl_init(ollama_url());
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_TIMEOUT => 600,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['model' => ollama_model(), 'messages' => $messages,
            'stream' => true, 'options' => ['temperature' => $temp, 'num_ctx' => 4096]]),
        CURLOPT_WRITEFUNCTION => function ($c, $d) { echo $d; flush(); return strlen($d); },
    ]);
    if (!curl_exec($ch)) throw new RuntimeException(curl_error($ch));
}

function emit(array $o): void { echo json_encode($o) . "\n"; flush(); }
function emit_text(string $t): void { emit(['message' => ['content' => $t]]); }
function stage(string $s): void { emit(['stage' => $s]); }

function php_lint(string $code): ?string {
    if (strpos($code, '<?') === false) $code = "<?php\n" . $code;
    $f = tempnam(sys_get_temp_dir(), 'lint'); file_put_contents($f, $code);
    $out = shell_exec('php -l ' . escapeshellarg($f) . ' 2>&1'); @unlink($f);
    return strpos((string)$out, 'No syntax errors') !== false ? null : trim(str_replace($f, 'kode.php', (string)$out));
}

function first_block(string $text, string $lang): ?string {
    return preg_match('/```' . $lang . '\s*\n(.*?)```/s', $text, $m) ? $m[1] : null;
}

/** Menjalankan teknik terpilih. $sys = system prompt, $hist = riwayat chat. */
function run_technique(string $t, string $sys, array $hist): void {
    $S = [['role' => 'system', 'content' => $sys]];
    $fewshot = [];
    foreach (FEWSHOT as $e) { $fewshot[] = ['role' => 'user', 'content' => $e['user']]; $fewshot[] = ['role' => 'assistant', 'content' => $e['assistant']]; }
    $question = end($hist)['content'] ?? '';

    switch ($t) {
    case 'few':
        llm_stream(array_merge($S, $fewshot, $hist)); break;

    case 'cot':
        $S[0]['content'] .= "\nSebelum menulis kode, bernalarlah langkah demi langkah di dalam tag <pikir>...</pikir> (elemen/sintaks apa yang dibutuhkan, urutannya, potensi kesalahan). Setelah </pikir>, tulis penjelasan singkat dan satu blok kode final.";
        llm_stream(array_merge($S, $hist)); break;

    case 'plan':
        stage('Tahap 1/2: menyusun rencana...');
        $plan = llm(array_merge($S, array_slice($hist, 0, -1), [['role' => 'user',
            'content' => "Permintaan: $question\n\nBuat RENCANA singkat berupa poin-poin (maks 6): tag/sintaks yang dipakai, struktur, dan hasil yang diharapkan. JANGAN tulis kode."]]), 0.1);
        emit_text("<pikir>Rencana:\n" . trim($plan) . "</pikir>\n");
        stage('Tahap 2/2: menulis kode sesuai rencana...');
        llm_stream(array_merge($S, array_slice($hist, 0, -1), [['role' => 'user',
            'content' => "$question\n\nIkuti rencana ini secara tepat:\n$plan"]]));
        break;

    case 'refine':
        stage('Tahap 1/2: membuat draft...');
        $draft = llm(array_merge($S, $hist));
        stage('Tahap 2/2: memeriksa & memperbaiki draft...');
        llm_stream(array_merge($S, $hist, [['role' => 'assistant', 'content' => $draft], ['role' => 'user',
            'content' => "Periksa draft di atas: apakah semua tag/kurung/titik-koma sudah benar dan tertutup, apakah sesuai permintaan dan materi, apakah bisa langsung jalan? Perbaiki kesalahan lalu berikan versi FINAL (satu blok kode saja)."]]));
        break;

    case 'repair':
        stage('Membuat kode...');
        $msgs = array_merge($S, $fewshot, $hist);
        $ans = llm($msgs);
        for ($i = 1; $i <= 2; $i++) {
            $php = first_block($ans, 'php');
            if ($php === null || ($err = php_lint($php)) === null) break;
            stage("Syntax error terdeteksi, memperbaiki (percobaan $i/2)...");
            $msgs = array_merge($msgs, [['role' => 'assistant', 'content' => $ans], ['role' => 'user',
                'content' => "Kode PHP tadi gagal `php -l`:\n$err\nPerbaiki dan kirim ulang satu blok ```php final."]]);
            $ans = llm($msgs);
        }
        $php = first_block($ans, 'php');
        if ($php !== null) $ans .= php_lint($php) === null ? "\n\n✔ Lolos php -l (tidak ada syntax error)." : "\n\n✘ Masih ada syntax error setelah 2x perbaikan.";
        emit_text($ans);
        break;

    default: // zero
        llm_stream(array_merge($S, $hist));
    }
}
