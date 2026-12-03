# Read

1. Jalankan php artisan test. Catat berapa test yang ada dan berapa yang lolos.
2. Buat satu test sengaja gagal. Baca keluarannya: baris mana yang menyebut berkas Anda?
3. Buka storage/logs/laravel.log, cari satu exception lama. Telusuri stack trace-nya sampai menemukan baris pertama di app/.
4. Pasang DB::listen() di AppServiceProvider, buka halaman rekap nilai, baca log query-nya.

# Jawab

1. `php artisan test` menghasilkan **99 test lulus, 740 assertion lulus, dan
   0 test gagal** (durasi 22.95 detik).
   ![alt text](image.png)

2. Saya membuat test gagal sementara dengan assertion yang mengharapkan
   `'expected'` tetapi menerima `'actual'`. PHPUnit menunjuk langsung ke
   `tests/Feature/TemporaryIntentionalFailureTest.php:11`. Berkas sementara
   itu sudah dihapus setelah saya membaca hasilnya.

3. Dari `storage/logs/laravel.log`, saya menelusuri exception lama
   `ParseError` tanggal 16 Oktober 2026. Frame pertama yang menunjuk ke kode
   aplikasi adalah
   `app/Http/Controllers/Api/PortalController.php:224`. Saya tidak menyalin
   isi log karena berkasnya besar dan dapat memuat data sensitif.

4. Saya tidak meninggalkan listener debug di `AppServiceProvider`. Untuk
   menghindari pencatatan semua query aplikasi ke log lokal, saya memakai
   `DB::listen()` sementara dalam test terisolasi dan memanggil endpoint yang
   dipakai halaman rekap dosen: `/api/v1/courses/{course}/grade-summary`.
   Tercatat tujuh `SELECT`: lookup mata kuliah, hitung total nilai untuk
   pagination, daftar nilai, lalu eager loading submission, mahasiswa, tugas,
   dan mata kuliah. Semuanya tercatat 0 ms pada SQLite in-memory, sehingga
   angka waktunya bukan ukuran performa produksi. Ini menguji endpoint data
   halaman; saya tidak membuka UI browser.

