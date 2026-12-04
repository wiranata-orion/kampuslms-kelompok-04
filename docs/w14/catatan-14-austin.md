# Catatan Pengerjaan Build Week 14

## Identitas

- Nama: Jeshua Austin Daceka
- Proyek: KampusLMS
- Fokus pengerjaan: Submission, File Storage, Testing, Security Documentation, dan CI
- Minggu: 14

## A. File yang Diperiksa dan Diubah

| Nama file | Penjelasan perubahan |
|---|---|
| `tests/Feature/SubmissionUploadTest.php` | Menambahkan pemeriksaan storage terisolasi, request ditolak tanpa file/format/ukuran valid, disk publik, serta test deadline `allow_late=false` dan mahasiswa non-member. |
| `docs/keamanan.md` | Menambahkan pembahasan validasi file, pembatasan akses, kepemilikan, enrollment, penyimpanan privat, dan daftar Feature Test pembukti keamanan. |
| `docs/debugging.md` | Menambahkan satu kasus debugging terkait isolasi disk publik pada test submission dan cara mencegah regresinya. |
| `.github/workflows/ci.yml` | Menambahkan environment testing Laravel dan konfigurasi SQLite yang eksplisit untuk job CI. |
| `catatan_14_austin.md` | Membuat laporan pengerjaan Week 14. |

File implementasi submission yang sudah berjalan diperiksa, tetapi tidak diubah karena aturan dan alur yang tersedia sudah sesuai:
`app/Http/Requests/StoreSubmissionRequest.php`,
`app/Http/Controllers/Api/AssignmentController.php`,
`app/Models/Submission.php`,
`app/Policies/SubmissionPolicy.php`, dan `app/Support/PrivateFiles.php`.

## B. Submission Feature Test

Skenario dan nama test pada `tests/Feature/SubmissionUploadTest.php`:

| Skenario | Method test |
|---|---|
| Mahasiswa berhasil mengumpulkan tugas dan file tersimpan privat | `test_submission_upload_stores_in_private_disk_with_random_name_and_validates_mimes_and_size` |
| File wajib tidak disertakan ditolak dan tidak menyimpan data/file | `test_submission_upload_stores_in_private_disk_with_random_name_and_validates_mimes_and_size` |
| Format atau tipe file tidak valid ditolak | `test_submission_upload_stores_in_private_disk_with_random_name_and_validates_mimes_and_size` |
| Mahasiswa ditolak setelah deadline jika `allow_late=false` | `test_submission_after_deadline_is_rejected_when_allow_late_is_false` |
| Mahasiswa yang tidak terdaftar ditolak | `test_student_who_is_not_enrolled_cannot_submit` |
| `allow_late=true` menerima pengumpulan terlambat dengan `is_late=true` | `test_server_calculates_is_late_correctly` |
| Revisi submission menggunakan update dan membersihkan file lama | `test_resubmission_uses_update_or_create_and_removes_old_file` |

Test yang sudah tersedia pada file lain tetap dipertahankan, termasuk
`test_submission_cross_role_idor_draft_duplicate_and_no_revision_scenarios`
dan `test_submission_replacement_requires_an_ungraded_enrolled_owner`.

## C. File Storage Testing

Test submission menggunakan `Storage::fake('local')` dan
`Storage::fake('public')` untuk mengisolasi file. `UploadedFile::fake()`
dipakai untuk membuat file PDF, DOC/DOCX, dan file invalid. Test valid
memastikan `Storage::disk('local')->assertExists(...)`, path acak tersimpan
pada kolom `file_path`, dan disk publik tidak menerima path tersebut.

Request tanpa file, MIME invalid, atau ukuran melebihi batas memeriksa
`assertDatabaseMissing` serta `Storage::disk('local')->allFiles() === []`,
sehingga tidak ada record atau file hasil request ditolak. Test late
dan non-member juga memverifikasi kondisi yang sama.

## D. Security Documentation

`docs/keamanan.md` diperbarui dengan validasi MIME dan ukuran, pembatasan
disk privat, otorisasi pemilik/dosen/admin, pencegahan non-member,
serta aturan `allow_late`. Nama method test aktual dicantumkan pada tabel
`Pengamanan submission dan file storage (Minggu 14)`.

## E. CI / GitHub Actions

Workflow `.github/workflows/ci.yml` sudah menggunakan Ubuntu, PHP 8.4,
Composer, dependency JS, SQLite, migrasi, dan `php artisan test`.
Pemeriksaan ditambahkan environment `APP_ENV=testing`,
`DB_CONNECTION=sqlite`, `DB_DATABASE=database/database.sqlite`,
cache/session/queue array atau sync, dan disk lokal.

Pemeriksaan lokal dilakukan pada `SubmissionUploadTest`; seluruh 10 test
method dalam class tersebut lulus dengan 101 assertion, tetapi PHP 8.5
menampilkan pesan deprecation dari konfigurasi PDO bawaan Laravel karena
lingkungan lokal menggunakan PHP 8.5.10. CI berencana menggunakan PHP 8.4
sesuai workflow dan belum dijalankan pada GitHub oleh sesi ini, sehingga
keberhasilan eksekusi GitHub Actions tidak dapat diklaim.
Suite penuh `php artisan test` juga selesai dengan status lulus; hasil lokal
menampilkan 804 assertion dan pesan deprecation PHP 8.5 pada test lama maupun
test submission.

## F. Debugging

Kasus nyata pada pengerjaan ini adalah pemeriksaan storage publik yang
belum terisolasi: test hanya melakukan `Storage::fake('local')` tetapi
`assertMissing` juga menggunakan disk `public`. Solusinya menambahkan
`Storage::fake('public')` serta assertion request ditolak tanpa file atau
record. Pencegahannya adalah test storage yang mem-fake kedua disk
dan memeriksa respons, database, serta file.

## G. Checklist Pengerjaan

- [x] Submission Feature Test.
- [x] File Storage Testing.
- [x] Security Documentation.
- [x] GitHub Actions / CI.
- [x] Debugging Documentation.

## H. Kendala dan Catatan

- Lingkungan lokal menggunakan PHP 8.5.10, sedangkan workflow CI menetapkan
  PHP 8.4 yang kompatibel dengan Laravel 12.
- Pengujian lokal menghasilkan deprecation notice PHP 8.5 tetapi test
  tetap lulus.
- Tidak ada eksekusi GitHub Actions yang dapat diamati dari sesi ini,
  sehingga status CI belum diketahui.
- Repository memiliki perubahan dan satu file merge conflict `UU README.md`
  yang tidak disentuh. Perubahan kode submission dan file di luar scope
  yang sudah ada dipertahankan.
