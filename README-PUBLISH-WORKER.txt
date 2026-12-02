DIGITAL SCHOOL MAP - PUBLISH KE CLOUDFLARE WORKER YANG SUDAH ADA

PENTING
- URL yang diberikan pengguna adalah:
  https://digital-school-map-public.adits.workers.dev/
- Itu adalah endpoint Cloudflare Workers (workers.dev), bukan Pages (pages.dev).
- Karena itu PUBLISH-MAP.bat tidak lagi menjalankan `wrangler pages deploy`.
- Script memakai Workers Static Assets melalui `wrangler deploy` dan config
  `wrangler-public-map.jsonc`.

APA YANG DILAKUKAN PUBLISH-MAP.BAT
1. Memakai Node.js 24.21.0 melalui FNM jika tersedia.
2. Menjalankan `npm run build`.
3. Mengekspor Map ID 3 dari database Laravel lokal ke public-map-export.
4. Memeriksa autentikasi Wrangler.
5. Meminta konfirmasi eksplisit sebelum mengganti aset Worker.
6. Mengunggah folder public-map-export ke Worker bernama
   digital-school-map-public.

TIDAK PERLU MENJALANKAN EXPORT-MAP-ONLY.BAT TERLEBIH DAHULU.
PUBLISH-MAP.BAT SUDAH MELAKUKAN BUILD DAN EKSPOR SECARA OTOMATIS.

CARA MEMASANG
1. Ekstrak isi ZIP ke root proyek Laravel:
   D:\laragon\www\digital-school-map
2. Timpa PUBLISH-MAP.bat.
3. Letakkan wrangler-public-map.jsonc di root proyek yang sama.
4. Jangan menghapus project Cloudflare yang sudah ada.
5. Pastikan `npx wrangler whoami` mengarah ke akun Cloudflare yang memiliki
   Worker digital-school-map-public.
6. Periksa dahulu folder public-map-export/index.html melalui preview.
7. Jalankan PUBLISH-MAP.bat dan ketik Y hanya jika siap mengganti deployment
   statis Worker yang sekarang.

PERINGATAN
Perintah deploy memperbarui Worker dengan nama digital-school-map-public.
Jika Worker saat ini menjalankan kode khusus selain menyajikan file statis,
konfigurasi statis ini akan menggantikan deployment tersebut. URL workers.dev
akan tetap menggunakan nama Worker yang sama, tetapi konten aset akan menjadi
hasil ekspor terbaru. Jangan lanjutkan jika Worker dipakai untuk fungsi lain.

TENTANG EXPORT-MAP-ONLY.BAT
File itu hanya diperlukan jika ingin memperbarui folder ekspor tanpa upload.
Untuk workflow normal cukup jalankan PUBLISH-MAP.bat saja.

Tidak ada migration atau perubahan database pada patch ini.
