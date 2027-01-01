# SLM Code Generator (Docker Compose)

Chat dengan Small Language Model lokal (Ollama + `qwen2.5-coder:1.5b`) untuk membuat contoh kode
dari teori dasar **HTML/CSS/JS** (folder `web-statis`) dan **PHP dasar** (`index.php`, `fungsi.php`, `db_select.php`),
lengkap dengan **preview** gaya w3schools.

## Menjalankan
```bash
cd slm-coder
docker compose up -d --build
docker compose logs -f model-pull   # tunggu unduhan model selesai (~1 GB)
```
Buka http://localhost:8080, klik salah satu rekomendasi prompt (mis. *Teori CSS class dan id*), kirim.
Bot membalas dengan penjelasan singkat + kode; tombol **▶ Preview** menampilkan hasilnya
(kode bisa diedit di kotak lalu di-preview ulang).

## Ganti model
`SLM_MODEL=qwen2.5-coder:3b docker compose up -d` (alternatif: `llama3.2:3b`, `deepseek-coder:1.3b`).
GPU NVIDIA: aktifkan blok `deploy` di `docker-compose.yml`.

## Catatan keamanan
- Port hanya terikat ke `127.0.0.1`. `run.php` menjalankan PHP hasil generate dengan timeout & fungsi shell dinonaktifkan,
  tetapi tetap **hanya untuk latihan lokal**, jangan diekspos ke internet.
- Preview HTML/JS berjalan di iframe `sandbox` tanpa `allow-same-origin`.

## Teknik prompting (pilih di pojok kanan atas)
| Teknik | Cara kerja |
|---|---|
| Zero-shot | Langsung minta kode (baseline). |
| Few-shot | 2 contoh tanya-jawab disisipkan sebelum pertanyaan. |
| Chain of Thought | Model bernalar di `<pikir>` dulu, lalu menulis kode. |
| Plan-then-Code | Tahap 1 rencana tanpa kode, tahap 2 kode mengikuti rencana. |
| Self-Refine | Draft, lalu model memeriksa & memperbaiki drafnya sendiri. |
| Verify & Repair | Kode PHP di-`php -l`; error dikirim balik ke model (maks 2x). |

Untuk membandingkan akurasi, kirim prompt yang sama dengan tiap teknik lalu bandingkan preview-nya.
Teknik multi-tahap lebih lambat (2-3x panggilan model). Contoh few-shot ada di `app/techniques.php` (`FEWSHOT`).

## Mode "Bandingkan semua"
Tulis prompt lalu klik **Bandingkan semua** (di samping Kirim). Prompt yang sama dijalankan ke keenam teknik
secara berurutan (model lokal memproses satu per satu). Hasilnya tampil berdampingan dalam kartu:
penjelasan, kode yang bisa diedit, preview, dan waktu pemrosesan tiap teknik.
Hasil mode ini tidak masuk riwayat chat. Total waktu kira-kira jumlah semua teknik, jadi di CPU bisa beberapa menit.

## Skor otomatis (0-100)
Setiap jawaban dinilai otomatis (klik "Skor otomatis" untuk rincian). Ini **heuristik**, bukan jaminan benar:

| Kriteria | Bobot | Cara menilai |
|---|---|---|
| Ada blok kode | 10 | Ada blok ```` ``` ```` |
| Satu blok kode | 10 | Sesuai instruksi system prompt |
| Sintaks valid | 30 | PHP: `php -l`; HTML: tag seimbang + CSS/JS di dalamnya; CSS: kurung & aturan; JS: parser (tanpa dieksekusi) |
| Bisa dijalankan/tampil | 20 | PHP dieksekusi tanpa Warning/Fatal/output kosong; HTML punya konten terlihat |
| Sesuai kata kunci materi | 30 | Istilah di prompt (mis. `foreach`, `flex`, `prepare`) muncul di kode; daftar di `KEYS` pada `app/index.html` |

Kriteria yang tidak berlaku (mis. "bisa dijalankan" untuk JS/CSS murni) dikeluarkan dari perhitungan.
Mode **Bandingkan semua** menambah tabel peringkat (skor, lalu waktu) dan menandai kartu terbaik.
