# Pengujian Integrasi

## 1. Hasil Uji Autentikasi, Otorisasi, Enrollment, Submission, API, Notifikasi, dan Queue

### Bukti pengujian lokal

| Area | Bukti otomatis | Hasil |
|---|---|---|
| Autentikasi admin, dosen, dan mahasiswa | `ApiContractTest::test_admin_lecturer_and_student_can_authenticate`; `ApiContractTest::test_sanctum_login_me_and_logout_work_with_explicit_user_resource` | Lulus dalam suite lokal. |
| Otorisasi role, enrollment, dan akses submission | `AuthorizationPolicyTest`; `SubmissionUploadTest` | Lulus dalam suite lokal. |
| Komposisi pengumpulan 20 mahasiswa | `SubmissionUploadTest::test_twenty_student_integration_records_fifteen_on_time_three_late_and_two_missing` | Lulus lokal: 15 tepat waktu, 3 terlambat, 2 tanpa submission. |
| Format respons API untuk `401`, `403`, dan `422` | `ApiContractTest::test_unauthenticated_api_request_returns_json_401`; `ApiContractTest::test_forbidden_assignment_request_returns_the_contract_message`; `ApiContractTest::test_invalid_login_uses_the_api_validation_contract` | Lulus dalam suite lokal. |
| Event, listener, notifikasi database, dan database queue worker | `CourseMaterialGradeWorkflowTest`; `NewAssignmentNotificationTest::test_queued_assignment_notification_is_processed_by_database_worker`; `GradePublishedNotificationTest` | Lulus lokal, termasuk pemrosesan dua tahap job listener dan notifikasi. Worker produksi tetap perlu diperiksa di server. |

### Perintah dan hasil lokal

```shell
php artisan test
```

Hasil terbaru: **102 test lulus, 790 assertion lulus**.

Pemeriksaan CI tambahan yang dijalankan lokal:

| Perintah | Hasil |
|---|---|
| `vendor/bin/pint --test app routes/api.php` | Lulus. |
| `vendor/bin/pint --test app routes/api.php tests/Feature/ApiContractTest.php tests/Feature/SubmissionUploadTest.php tests/Feature/NewAssignmentNotificationTest.php` | Lulus setelah formatting backend diterapkan. |
| `npm ci --legacy-peer-deps` | Lulus; dependency dipulihkan dari lockfile. |
| `npm audit fix` | Lulus; memperbarui empat dependency dalam rentang semver yang diizinkan. |
| `npm audit` | Lulus; tidak ada advisori tersisa. |
| `npm run build` | Lulus dengan Vite 6.4.6. |
| `php artisan migrate:fresh --seed --force` | Lulus pada database SQLite sementara. |
| `php artisan migrate:refresh --force` | Lulus pada database SQLite sementara. |

## Skenario integrasi 20 mahasiswa

Skenario modul diverifikasi melalui Feature Test yang mengirim file pengumpulan
melalui endpoint API dengan 20 akun mahasiswa uji:

| Kondisi | Jumlah | Hasil |
|---|---:|---|
| Mengumpulkan tepat waktu | 15 | Lulus |
| Mengumpulkan terlambat | 3 | Lulus |
| Tidak mengumpulkan | 2 | Lulus; tidak ada baris submission |

Hasil tersebut membuktikan perilaku lokal, bukan data mahasiswa produksi.
Screenshot UI untuk skenario ini belum tersedia.

## Pemeriksaan produksi dan CI

- Pemeriksaan read-only pada `https://lacikampus-production.up.railway.app`:
  `GET /up` merespons `200`; `/dashboard` tersedia dan browser mengarahkan
  pengunjung tanpa sesi ke `/login`; `GET /api/v1/courses` tanpa autentikasi
  merespons `401` dengan `{"message":"Unauthenticated."}`. Tidak ada data yang
  dibuat atau diubah.
- Login per role, akses database produksi, dan worker queue Railway: belum
  diverifikasi karena belum tersedia akun uji dan akses observasi queue.
- GitHub Actions CI run [#126](https://github.com/wiranata-orion/kampuslms-kelompok-04/actions/runs/46647866088)
  pada commit `1c095dbb94c2ecebb2e1d73f7baac8a7ed73de66` berhasil, termasuk build,
  migrasi, dan test. Run tersebut mendahului perubahan lokal di working tree;
  perubahan ini belum di-push dan belum memiliki hasil CI remote sendiri.
- Screenshot UI untuk pengujian 20 mahasiswa belum tersedia.

### Gambar 1 — Hasil Feature Test skenario 20 mahasiswa

![Hasil Feature Test skenario 20 mahasiswa: 1 test lulus dan 40 assertions](Gambar_Markdown/image.png)

### Gambar 2 — Assertion jumlah dan status pengumpulan

![Assertion jumlah submission: 18 terkumpul, 15 tepat waktu, 3 terlambat, dan 2 tidak mengumpulkan](Gambar_Markdown/image-1.png)

### Gambar 3 — Kode skenario 20 mahasiswa

![Skenario test: 20 mahasiswa, 15 tepat waktu, dan 3 terlambat](Gambar_Markdown/image-2.png)

### Gambar 4 — Hasil AuthorizationPolicyTest

![AuthorizationPolicyTest: 12 test lulus dan 134 assertions](Gambar_Markdown/image-3.png)