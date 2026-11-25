# Digital School Map — Static Public Export

Fitur ini membuat salinan statis dari halaman pengunjung Laravel (`welcome.blade.php`) menggunakan data denah terkini dari database lokal. Hasilnya dapat diunggah ke Cloudflare Pages tanpa menjalankan Laravel di hosting publik.

## Prinsip kerja

- Laravel + MySQL lokal tetap menjadi tempat mengedit denah.
- Perintah ekspor memakai halaman pengunjung Laravel yang sama agar tampilan SVG, daftar ruangan, filter, zoom, pencarian, dan detail tetap konsisten.
- File HTML dirender pada saat ekspor. Karena itu, perubahan di database lokal **belum tampil online sampai ekspor dan deploy dilakukan kembali**.
- Hanya data publik denah dan file aset yang direferensikan oleh denah yang disalin. File `.env`, kredensial, akun admin, token, dan database tidak ikut diunggah.

## Persiapan lokal

Pastikan:

1. Laragon/MySQL berjalan.
2. `.env` menunjuk ke database `digital_school_map` yang benar.
3. Folder `vendor` sudah tersedia (`composer install` bila diperlukan).
4. `storage/app/public` dari instalasi lokal masih berisi file upload desain/foto yang dipakai denah.
5. Node.js dan npm tersedia.

Bangun asset frontend:

```powershell
npm run build
```

## Ekspor lokal untuk diperiksa

```powershell
php artisan map:export-public 3
```

Hasilnya berada di `public-map-export/`.

- Buka `public-map-export/index.html` langsung di browser untuk pemeriksaan awal. Beberapa browser dapat membatasi module script ketika file dibuka dengan `file://`; untuk pemeriksaan yang paling akurat jalankan server statis lokal dari folder export, misalnya `php -S 127.0.0.1:8088 -t public-map-export`, lalu buka `http://127.0.0.1:8088`.
- `map-data.json` berisi data denah publik yang sudah disaring.
- Jika ada desain yang sedang digunakan tetapi file aslinya tidak ditemukan di `storage/app/public`, proses ekspor dihentikan agar tidak mengunggah denah dengan desain rusak.
- Foto ruangan yang opsional dan tidak ditemukan akan dilaporkan sebagai peringatan.

## Buat Cloudflare Pages project (sekali saja)

1. Login ke https://dash.cloudflare.com/.
2. Buka **Workers & Pages**.
3. Klik **Create application** lalu pilih **Pages**.
4. Pilih **Direct Upload**.
5. Buat project dengan nama tepat: `digital-school-map-public`.
6. Selesaikan pembuatan project dengan upload file sementara atau folder hasil ekspor pertama.

Project Pages terpisah dari Worker/proyek Cloudflare yang sudah ada. Jangan hapus atau ubah project lama.

## Otorisasi Wrangler (sekali per komputer/profil)

Dari PowerShell pada folder proyek:

```powershell
npx --yes wrangler@latest login
npx --yes wrangler@latest whoami
```

Login akan membuka browser Cloudflare. Jangan masukkan API token atau Global API Key ke file proyek.

## Publikasi

Cara paling mudah di Windows: klik dua kali `PUBLISH-MAP.bat`.

Script ini menjalankan:

1. `npm run build`
2. `php artisan map:export-public 3 --output=public-map-export`
3. Memastikan sesi Wrangler sudah login.
4. Mengunggah folder ke project `digital-school-map-public` pada branch production `main`.

Untuk menjalankan manual:

```powershell
npm run build
php artisan map:export-public 3
npx --yes wrangler@latest pages deploy public-map-export --project-name digital-school-map-public --branch main
```

## Mengubah Map ID atau nama project

Edit variabel di bagian atas `PUBLISH-MAP.bat`:

```bat
set "MAP_ID=3"
set "PAGES_PROJECT=digital-school-map-public"
```

Perintah ekspor hanya menerima map yang sama dengan map yang sedang ditampilkan halaman publik (`MapController` memilih map aktif). Aktifkan map yang ingin diterbitkan terlebih dahulu.

## Hubungkan subdomain sekolah (nanti)

Setelah alamat `*.pages.dev` berhasil berfungsi:

1. Tambahkan Custom Domain dari project Pages di Cloudflare.
2. Ikuti target DNS yang diberikan Cloudflare.
3. Minta pengelola DNS domain sekolah membuat record khusus untuk subdomain peta.
4. Jangan mengganti nameserver atau record utama website/email sekolah.

## Catatan penting

- Ini adalah **website publik statis**, bukan salinan aplikasi admin Laravel.
- Admin, login, editor, AI analysis, penyimpanan database, dan API Laravel tetap lokal.
- Setelah mengedit denah, jalankan `PUBLISH-MAP.bat` untuk memperbarui website publik.
- Jalankan ekspor dan periksa hasilnya sebelum deploy jika ingin menghindari perubahan yang belum siap tayang.
- Folder `public-map-export/` akan dibuat ulang setiap kali ekspor. Jangan menyimpan file manual di dalam folder tersebut.
