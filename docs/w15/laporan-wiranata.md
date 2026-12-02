# Draf Laporan Akhir — Kontribusi Wiranata

Draf ini merangkum implementasi dan bukti yang dapat diverifikasi dari
repository. Hasil pengujian produksi tidak disamakan dengan pengujian lokal.

## BAB I — Pendahuluan

KampusLMS adalah aplikasi Learning Management System berbasis Laravel 12 dan
Vue 3 untuk mendukung interaksi admin, dosen, dan mahasiswa. Lingkup kontribusi
Wiranata pada backend mencakup autentikasi, otorisasi, perlindungan data
submission, notifikasi, pengujian keamanan, dan CI.

## BAB IV — Implementasi Core dan Authentication

API menggunakan Laravel dan Sanctum bearer token. Pengguna masuk melalui
`POST /api/v1/auth/login`; token dapat digunakan untuk mengakses profil
`/api/v1/me` dan dihapus melalui logout. Resource pengguna tidak mengekspos
hash kata sandi. Peran admin, dosen, dan mahasiswa diuji dapat login.

Otorisasi resource ditegakkan di server menggunakan Gate/Policy, bukan hanya
menyembunyikan tombol di frontend. Pembatasan meliputi kepemilikan course,
enrollment mahasiswa, publikasi tugas/nilai, serta akses ke submission pribadi.
File submission disimpan pada disk privat dan endpoint unduh melakukan
otorisasi terhadap pemilik, dosen pengampu, atau admin.

Publikasi tugas mengirim event yang diproses listener ber-queue. Listener
mengirim notifikasi kepada mahasiswa terdaftar; test integrasi lokal menjalankan
database queue worker hingga job listener dan notifikasi selesai diproses.

## BAB V — Pengujian dan CI

Validasi lokal terakhir:

| Perintah | Hasil |
|---|---|
| `php artisan test` | 102 test, 790 assertion lulus. |
| `vendor/bin/pint --test app routes/api.php tests/Feature/ApiContractTest.php tests/Feature/SubmissionUploadTest.php tests/Feature/NewAssignmentNotificationTest.php` | Lulus. |
| `npm audit` | Tidak ada advisori. |
| `npm run build` | Lulus. |
| `php artisan migrate:fresh --seed --force` dan `php artisan migrate:refresh --force` | Lulus pada SQLite sementara. |

Test integrasi `SubmissionUploadTest::test_twenty_student_integration_records_fifteen_on_time_three_late_and_two_missing`
memverifikasi 15 submission tepat waktu, 3 terlambat, dan 2 mahasiswa tanpa
submission menggunakan endpoint API dan database test.

GitHub Actions CI run [#126](https://github.com/wiranata-orion/kampuslms-kelompok-04/actions/runs/46647866088)
berhasil pada commit `1c095dbb94c2ecebb2e1d73f7baac8a7ed73de66`. Run itu
mendahului perubahan lokal pada branch ini; perubahan lokal belum dipush dan
belum memiliki hasil CI remote. Pemeriksaan produksi read-only hanya
membuktikan health endpoint, halaman login untuk pengunjung tanpa sesi, dan
respons `401` API.

Bukti tambahan dan batas pengujian dicatat di [catatan integrasi](../integrasi.md).

## BAB VI — Keamanan

- Respons guest API `401`, akses terlarang `403`, dan validasi `422`
  menggunakan kontrak pesan yang konsisten.
- Query dan policy membatasi akses lintas role/record, termasuk akses
  submission dan notifikasi.
- Reset kata sandi tanpa verifikasi identitas tidak tersedia. Controller
  reset langsung yang tidak memiliki route dan tidak digunakan telah dihapus.
- Unggahan submission divalidasi dan disimpan pada disk privat.
- Sisa risiko konfigurasi deployment yang berada di luar lingkup perubahan
  Wiranata dicatat untuk PIC deployment pada [dokumentasi keamanan](../keamanan.md).

## BAB VIII — Refleksi pribadi

Bagian ini perlu ditulis atau ditinjau langsung oleh Wiranata berdasarkan
pengalaman pribadi; draf ini tidak mengarang refleksi atas nama anggota.

## BAB IX — Kontribusi

Kontribusi yang diverifikasi untuk bagian ini: pengujian autentikasi dan
otorisasi, keamanan akses submission, test notifikasi/queue, dokumentasi
keamanan dan debugging, integrasi test, serta koordinasi pemeriksaan CI.
Kontribusi anggota lain perlu dikonfirmasi dengan masing-masing anggota dan
riwayat Git sebelum laporan kelompok difinalkan.

## Catatan BUILD 10 — Pemahaman kode Aji

Dashboard hanya menyimpan cache angka agregat per role; blok data profil
pengguna selalu dibaca langsung. Key cache dibersihkan melalui callback
`DB::afterCommit`, dan Feature Test mencakup invalidasi serta rollback. Catatan
benchmark/cache ada di `docs/performa.md`. Dokumentasi deployment dan
`Dockerfile` menunjukkan aplikasi Apache dan worker Supervisor untuk queue.
Laravel Telescope tidak ditemukan sebagai dependency aktif dan Composer
mengecualikannya dari package discovery; penggunaan Telescope saat runtime
belum terverifikasi.

## BAB X — Lampiran

Keluaran test tersimpan sebagai hasil perintah lokal, bukan lampiran screenshot.
Screenshot antarmuka untuk skenario 20 mahasiswa dan bukti autentikasi produksi
belum tersedia.
