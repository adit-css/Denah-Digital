
# PROJECT CONTEXT — DIGITAL SCHOOL MAP

Dokumen ini berisi konteks pengerjaan proyek Digital School Map dari percakapan ChatGPT sebelumnya.

Informasi di dalamnya merupakan catatan historis. Selalu periksa repository aktual sebelum melakukan perubahan.

---

# 1. INFORMASI PROYEK

Nama proyek:
Digital School Map

Sekolah:
SMP Negeri 2 Denpasar

Lokasi proyek:
D:\laragon\www\digital-school-map

Local domain:
digital-school-map.test

Teknologi:
- Laravel 13.33.0
- PHP 8.3.13
- Tailwind CSS 4
- Vite 8
- Node.js
- npm

Tujuan:
Membuat denah digital sekolah yang bisa diedit menggunakan elemen digital/vector-like.

Bukan hanya menampilkan foto denah sebagai background.

---

# 2. SISTEM DENAH

Proyek memiliki beberapa versi denah karena denah sekolah bisa mengalami perubahan.

Informasi historis:
- Denah 2021
- Denah versi berikutnya
- Denah 2026

Map yang pernah menjadi fokus pengerjaan:
- Map ID: 3
- Nama: Denah SMP Negeri 2 Denpasar
- Tahun: 2026
- Status: tidak aktif pada catatan terakhir

File gambar yang pernah digunakan:
maps/denah-2026-1790657839.jpeg

Periksa database dan file aktual sebelum menggunakan informasi tersebut.

---

# 3. PIPELINE AI

Pipeline utama:

ROOMS → WALLS → OPENINGS

## A. Room Analysis

Controller:
AiMapController

Route:
- /ai/analyze
- Route apply terkait analisis ruangan

Fungsi:
Mendeteksi area ruangan dari gambar denah.

Status:
SUDAH BERJALAN DENGAN BAIK.

Hasil historis:
- Akurasi hasil dinilai sekitar 90%+.
- Pengguna meminta agar fitur ini tidak diubah karena sudah cukup stabil.

ATURAN:
JANGAN MENGUBAH AiMapController ATAU ROOM ANALYSIS TANPA IZIN PENGGUNA.

## B. Wall Analysis

Controller:
AiWallController

Route:
- /ai/walls/analyze
- Route apply terkait wall analysis

Fungsi:
Mendeteksi dinding berdasarkan gambar denah dan data ruangan.

Status:
SUDAH PERNAH BERHASIL DIAPLIKASIKAN DAN DISIMPAN.

Riwayat debugging:
- Pernah mengalami error CSRF 419.
- Pernah mengalami JavaScript addEventListener pada elemen null.
- Pernah menghasilkan 177 wall mentah.
- Setelah pembersihan menjadi 156 wall.
- Sekitar 21 data duplikat/noise dibuang.
- Confidence pernah mencapai sekitar 90%.
- Pernah ada masalah tampilan overlay dan heading bertumpuk.

Jangan menganggap masalah lama masih terjadi. Periksa kode aktual.

## C. Opening Analysis

Controller:
AiOpeningController

Agent:
SchoolMapOpeningAnalyzer

Route:
- /ai/openings/analyze
- Route apply terkait opening analysis

Fungsi:
Mendeteksi:
- Pintu ruangan.
- Gerbang.
- Bukaan lainnya.

Analisis menggunakan:
- Gambar denah asli.
- Data ruangan.
- Data dinding yang sudah diterapkan.

Informasi historis:
- Pernah menggunakan Gemini gemini-3.5-flash-lite.
- Timeout pernah diatur 120 detik.
- Koordinat menggunakan normalisasi 0–100.
- Opening memiliki hubungan dengan Room dan Wall.
- Deduplikasi pernah menggunakan type/x/y dengan pembulatan 0.1.

Periksa implementasi aktual sebelum mengubahnya.

---

# 4. MASALAH TERAKHIR: OPENING ANALYSIS

Ini adalah fokus utama pengerjaan saat ini.

Pada 30 Oktober 2026, pengguna memberikan response:

{
  "success": true,
  "message": "2 opening berhasil dianalisis.",
  "batch_id": "373f86ee-07d5-41f0-90bd-626ae7cc90a0",
  "opening_count": 2
}

Hasilnya hanya mendeteksi dua gerbang:
- Gerbang barat.
- Gerbang timur.

Informasi hasil yang pernah terlihat:
- Room ID: 397 dan 398.
- Wall ID: 1192.
- Posisi X sekitar 18.2 dan 75.
- Side: bottom.
- Confidence sekitar 0.95.

MASALAH:
AI hanya menemukan dua gerbang tersebut, padahal masih ada banyak pintu dan bukaan lain yang seharusnya terdeteksi pada denah.

Pengguna ingin masalah ini diperbaiki sampai benar-benar bekerja.

Jangan menganggap proses berhasil hanya karena API mengembalikan success: true.

Target:
1. Mendeteksi pintu-pintu kecil.
2. Mendeteksi bukaan lainnya.
3. Menghasilkan koordinat yang akurat.
4. Menghubungkan opening dengan wall yang benar.
5. Menghubungkan opening dengan room yang benar.
6. Menghindari duplikasi.
7. Menampilkan preview dengan benar.
8. Menyimpan hasil dengan benar ke database.

---

# 5. ARAH INVESTIGASI OPENING

Salah satu hipotesis adalah gambar denah penuh membuat detail pintu terlalu kecil untuk dikenali AI.

Perlu dipertimbangkan:
- Membagi denah menjadi beberapa area/crop.
- Menggunakan overlap antar-crop agar tidak ada area terlewat.
- Memetakan koordinat hasil crop kembali ke koordinat gambar asli.
- Menghubungkan hasil deteksi dengan wall dan room.
- Menggabungkan hasil dari beberapa area.
- Melakukan deduplikasi secara akurat.

CATATAN:
Ini masih merupakan arah investigasi, bukan implementasi yang sudah terbukti benar.

Jangan langsung menerapkan pendekatan tersebut tanpa memeriksa arsitektur kode yang sekarang.

---

# 6. PROVIDER AI

Provider yang pernah dibahas:
- Groq sebagai provider utama.
- Gemini sebagai fallback.

Jangan menggunakan OpenRouter.

Periksa konfigurasi provider dan API key yang tersedia di proyek.

Jangan pernah menampilkan isi API key atau informasi rahasia dari .env.

---

# 7. FILE YANG PERLU DIPERIKSA

Cari dan periksa file berikut berdasarkan struktur repository aktual:

- app/Http/Controllers/Admin/AiOpeningController.php
- app/Ai/Agents/SchoolMapOpeningAnalyzer.php
- app/Http/Controllers/Admin/AiWallController.php
- app/Http/Controllers/Admin/AiMapController.php
- app/Models/Wall.php
- Model Opening
- Model Room
- Migration terkait Room, Wall, dan Opening
- routes/web.php
- Blade halaman denah
- JavaScript preview dan apply Opening
- File gambar denah 2026

Pernah terjadi parse error pada:

resources/views/.../rooms/index.blade.php

Error historis:
Unclosed '[' sekitar baris 1143 dan parse error sekitar baris 1165.

Masalah muncul saat menambahkan persisted wall/opening layer.

Periksa apakah masalah tersebut masih ada.

---

# 8. ATURAN PENTING

1. Jangan mengubah Room Analysis.
2. Jangan merusak Wall Analysis yang sudah berjalan.
3. Jangan menghapus data yang sudah tersimpan.
4. Jangan melakukan migration destruktif.
5. Jangan menggunakan OpenRouter.
6. Jangan langsung menulis ulang seluruh controller.
7. Periksa alur lengkap sebelum memperbaiki bug.
8. Berikan kode lengkap jika pengguna meminta implementasi.
9. Jangan mengarang hasil pengujian.
10. Pastikan preview dan data database konsisten.

Pengguna lebih mengutamakan hasil yang benar-benar berfungsi daripada sekadar penjelasan atau klaim bahwa kode sudah diperbaiki.

---

# 9. PROMPT AWAL UNTUK CODEX

Baca AGENTS.md dan PROJECT_CONTEXT.md sampai selesai.

Kita sedang melanjutkan proyek Digital School Map dari pengerjaan sebelumnya di ChatGPT.

Fokus pekerjaan saat ini adalah memperbaiki AI Opening karena hasil analisis terakhir hanya mendeteksi dua gerbang, padahal pintu dan bukaan lainnya pada denah juga harus terdeteksi.

Jangan langsung mengubah kode.

Lakukan AUDIT READ-ONLY terlebih dahulu:

1. Periksa git status.
2. Periksa struktur folder proyek.
3. Temukan AiOpeningController dan SchoolMapOpeningAnalyzer.
4. Periksa route analyze dan apply.
5. Periksa model serta migration Opening, Wall, dan Room.
6. Periksa Wall Analysis untuk memahami format koordinat dan relasinya.
7. Periksa JavaScript dan Blade yang menangani preview serta penyimpanan opening.
8. Periksa gambar denah asli yang digunakan.
9. Periksa log Laravel dan error terbaru jika tersedia.

Setelah itu, laporkan:

- Bagaimana alur Opening Analysis bekerja saat ini.
- Mengapa kemungkinan hanya dua gerbang yang terdeteksi.
- Bagian kode yang menjadi sumber masalah.
- File yang perlu diperbaiki.
- Rencana perbaikan bertahap.

JANGAN mengubah AiMapController atau Room Analysis.

JANGAN menggunakan OpenRouter.

JANGAN menghapus data database atau menjalankan migration destruktif.

Tunggu persetujuan pengguna sebelum melakukan perubahan besar.

Target akhir adalah AI Opening yang mampu mendeteksi pintu dan bukaan secara akurat, memiliki koordinat yang benar, terhubung ke wall dan room yang sesuai, tidak menghasilkan duplikasi, serta tampil dan tersimpan dengan benar.
