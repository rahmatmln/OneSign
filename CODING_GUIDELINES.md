# Coding Guidelines OneSign

Panduan ringkas penulisan dan pemeliharaan kode proyek **OneSign** (PHP 8.1+ Native, PDO, MySQL/MariaDB, Composer) — Jurusan TIK, Politeknik Negeri Jakarta.

---

## 1. Prinsip Desain & Paradigma

* **SRP:** Satu berkas atau fungsi memiliki satu tanggung jawab utama (`actions/` memproses request & transaksi, `helpers/` menyimpan fungsi bersama, `views/` merender antarmuka).
* **DRY, KISS, & YAGNI:** Pindahkan logika berulang ke `helpers/`, pilih alur paling sederhana yang aman, dan jangan menambah abstraksi/fitur sebelum dibutuhkan.
* **Paradigma Pemrograman:** Gunakan gaya **prosedural terstruktur/modular** sebagai pola utama, fungsi murni (*functional*) secara lokal untuk helper tanpa efek samping tersembunyi, serta **OOP selektif** hanya untuk komponen ber-state/tanggung jawab khusus (`Database`, `OneSignPdfEngine`).

---

## 2. Struktur Direktori

| Lokasi | Tanggung Jawab |
| :--- | :--- |
| `index.php` | Front controller & pengalihan dashboard berdasarkan peran |
| `actions/` | Validasi metode HTTP, RBAC, CSRF, input/berkas, transaksi DB, dan redirect/respons |
| `config/` | Koneksi PDO (`database.php`) & konstanta/path global (`constants.php`) |
| `helpers/` | Utilitas lintas fitur: autentikasi/CSRF/audit (`auth_helper.php`) & PDF/QR (`pdf_helper.php`) |
| `views/` | Antarmuka per peran (`pemohon/`, `penandatangan/`, `admin/`), `auth/`, `layouts/`, dan publik (`verify.php`, `scan.php`) |
| `database.sql` | Skema tabel, indeks, dan *seed data* |
| `uploads/` | Berkas runtime (`originals/`, `signatures/`, `signed/`); jangan menyimpan kode atau kredensial |
| `vendor/` | Dependensi Composer (jangan diedit manual, tidak dilacak Git) |

> Selalu gunakan `require_once __DIR__ . '/...'` agar pemuatan berkas tidak bergantung pada *working directory*.

---

## 3. Format Kode & Konvensi Penamaan

* **Indentasi & Kurung:** Gunakan **4 spasi** (tanpa tab). Wajib pakai kurung kurawal `{ ... }` untuk semua blok kontrol dengan `{` di baris yang sama.
* **Spasi & Tag PHP:** Beri spasi setelah koma dan di sekitar operator (`$stmt->execute([':id' => $id]);`). File murni PHP **tidak** memakai tag penutup `?>`.
* **Bahasa:** Gunakan bahasa Inggris untuk *identifier* kode (`$docId`, `validateCsrfToken()`), dan bahasa Indonesia untuk pesan UI serta dokumentasi/komentar bisnis.

| Elemen | Konvensi | Contoh di OneSign |
| :--- | :--- | :--- |
| Variabel & parameter | `camelCase` | `$docId`, `$fileSize`, `$signerId` |
| Fungsi & method baru | `camelCase` (diawali kata kerja) | `getActiveUser()`, `stampSignature()` |
| Class | `PascalCase` | `Database`, `OneSignPdfEngine` |
| Konstanta | `UPPER_SNAKE_CASE` | `BASE_URL`, `MAX_UPLOAD_SIZE` |
| Tabel & kolom DB | `snake_case` | `document_signers`, `signed_file_hash` |
| Berkas & direktori | `snake_case` deskriptif | `upload_action.php`, `auth_helper.php` |

*(Catatan: method warisan FPDF di `OneSignPdfEngine` seperti `Rotate()` dan `SetAlpha()` mengikuti penamaan bawaan library.)*

---

## 4. Alur Fungsi & Penanganan Galat

* **Alur Jelas:** Hindari `goto`, hindari memakai ulang satu variabel untuk arti berbeda, gunakan *early return*, dan selalu panggil `exit` setelah `header('Location: ...')`.
* **Transaksi & Cleanup:** Bungkus perubahan multi-tabel dalam `$pdo->beginTransaction()` / `commit()`. Pada blok `catch`, lakukan `rollBack()` jika transaksi aktif serta hapus berkas sementara/gagal (`unlink()`).
* **Kontrak Return & Error Handling:** Gunakan tipe balik yang jelas (`bool`, `?array`, `RuntimeException`, `PDOException`), bukan kode generik `0`/`1`.
* **Status HTTP & Logging:** Gunakan status HTTP yang tepat (`400`, `403`, `404`, `409`, `500`), catat detail teknis ke `error_log()`, dan tampilkan hanya pesan umum yang aman kepada pengguna (tanpa *stack trace*, query SQL, atau path server).
* **Jenis Galat PHP:** Perbaiki akar masalah pada *Parse/Syntax Error*, *Fatal/Runtime Error*, maupun *Warning/Notice* (jangan sekadar menyembunyikan pesan galat).

---

## 5. Keamanan & Basis Data

* **Otorisasi & CSRF:** Terapkan `requireRole([...])` dan validasi kepemilikan data di setiap *action handler* (menyembunyikan tombol di view bukan proteksi). Wajib validasi `validateCsrfToken()` pada permintaan mutasi `POST`.
* **Query Aman:** Selalu gunakan **PDO Prepared Statements** (`$pdo->prepare()` + `$stmt->execute([...])`); jangan menyisipkan input langsung ke SQL.
* **Validasi Input & Upload:** Anggap semua data `$_GET`, `$_POST`, `$_FILES`, dan header tidak tepercaya. Untuk unggahan PDF/PNG, periksa kode error upload, batas ukuran (`MAX_UPLOAD_SIZE`), ekstensi, MIME via `finfo`, serta *magic bytes* (`%PDF-` atau header PNG).
* **Output & Path:** Escape seluruh output HTML dengan `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`. Gunakan nama file acak buatan server dan selesaikan path melalui `resolveUploadPath()`.
* **Audit & Kredensial:** Catat aksi penting via `writeAuditLog()`, ambil IP klien lewat `getClientIp()` (hanya percaya header proxy dari loopback), dan jangan pernah menyimpan kredensial produksi ke Git.
* **Skema & Dependensi:** Jika mengubah struktur tabel, perbarui `database.sql`. Jika mengubah library, perbarui `composer.json` dan `composer.lock` melalui Composer.

---

## 6. Checklist Sebelum Commit / Review

1. Berkas berada di direktori sesuai tanggung jawabnya (`actions/`, `helpers/`, `views/`, `config/`).
2. Penamaan, format, `requireRole()`, CSRF, prepared statement, *output escaping*, dan *error handling* sudah diperiksa.
3. Tidak ada berkas runtime (`uploads/*`), kredensial produksi, atau komentar sementara/`TODO` usang yang ikut masuk ke Git.
4. Alur sukses & gagal telah diuji (terutama otorisasi peran, unggahan PDF, penandatanganan, *watermarking*, dan verifikasi QR).
5. `database.sql` dan `README.md` ikut diperbarui bila ada perubahan skema, konfigurasi, atau dependensi.
