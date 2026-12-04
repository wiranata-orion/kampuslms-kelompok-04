# Debugging

## Reset kata sandi dapat dilakukan tanpa verifikasi identitas

**Gejala:** Pengguna yang hanya mengetahui NIM/NIP atau email dapat mengirim
request tanpa autentikasi ke `POST /api/v1/auth/reset-password` dan mengganti
kata sandi akun tersebut. Endpoint `check-user` juga mengungkapkan apakah
identifier terdaftar.

**Cara ditemukan:** Riwayat repository menunjukkan feature test sebelumnya
mengirim request guest dengan NIM dan kata sandi baru, lalu memastikan kata
sandi akun berubah. Kode handler saat itu mencari akun berdasarkan identifier
dan langsung menyimpan kata sandi baru tanpa bukti verifikasi melalui email
atau faktor lain. Perubahan pengamanan ini tercatat pada commit
`ff420399` (`fix: tutup reset kata sandi tanpa verifikasi`).

**Perbaikan:** Route guest `check-user` dan `reset-password` dihapus. Alur
reset langsung dinonaktifkan sampai tersedia mekanisme verifikasi yang aman.
Saat ini kedua endpoint mengembalikan `404`.

**Pencegahan regresi:** `test_password_reset_endpoints_are_not_exposed_without_verification`
di `tests/Feature/ApiContractTest.php` memastikan endpoint guest tidak tersedia.

## Notifikasi tugas tidak muncul

**Gejala:** Tugas sudah dipublikasikan, tetapi notifikasi tidak terlihat pada
akun mahasiswa.

**Pemeriksaan:** Pastikan tugas berstatus `published`, mahasiswa terdaftar pada
course, dan koneksi queue di `.env` tersedia (`QUEUE_CONNECTION=database` pada
konfigurasi contoh). Listener `SendNewAssignmentNotifications` berjalan sebagai
queue job; pada lingkungan database jalankan worker dengan
`php artisan queue:work --tries=3`. Periksa job yang gagal dengan
`php artisan queue:failed` dan log aplikasi untuk pesan kegagalan listener.

**Pencegahan regresi:** `NewAssignmentNotificationTest` memeriksa dispatch
event, pengiriman ke mahasiswa terdaftar, penyimpanan notifikasi database,
jumlah percobaan, backoff, dan pencatatan kegagalan. Test tersebut tidak
membuktikan worker queue di server produksi berjalan; verifikasi worker tetap
perlu dilakukan pada deployment.

## Bukti disk publik tidak terisolasi pada feature test submission

**Gejala:** Test penyimpanan submission memiliki `Storage::fake('local')` dan
`assertMissing` pada disk `public`, tetapi disk publik tidak dibuat sebagai
fake secara eksplisit. Karena itu keberadaan berkas pada disk publik belum
benar-benar terisolasi dari kondisi filesystem lokal.

**Penyebab:** Langkah pengujian hanya mengganti perilaku disk `local` menjadi
storage sementara. Disk `public` tetap menggunakan konfigurasi normal dan test
tidak menjamin bahwa pemeriksaan dilakukan pada storage kosong.

**Cara menemukan masalah:** Pada pemeriksaan `tests/Feature/SubmissionUploadTest.php`,
diperhatikan bahwa test mengundang `Storage::fake('local')` tetapi tidak
memanggil `Storage::fake('public')` sebelum menguji lokasi berkas. Hal ini tidak
membuktikan dengan kuat bahwa file submission tidak dapat disimpan pada disk
publik.

**Solusi:** Test penyimpanan ditambahkan `Storage::fake('public')` bersama
`Storage::fake('local')`. Test juga memeriksa bahwa request dengan file
wajib, MIME tidak valid, atau ukuran terlalu besar tidak menghasilkan record
database maupun file pada disk `local`.

**Pencegahan:** `test_submission_upload_stores_in_private_disk_with_random_name_and_validates_mimes_and_size`
pada `tests/Feature/SubmissionUploadTest.php` menjaga penggunaan kedua fake disk,
lokasi path database, dan tidak adanya file pada disk publik. Selain itu,
test late dan non-member memverifikasi bahwa submission ditolak tanpa meninggalkan
berkas atau record database.
