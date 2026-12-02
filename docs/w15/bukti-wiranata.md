# Bukti Verifikasi Minggu 15 — Wiranata

Tanggal pemeriksaan: 2 Desember 2026  
Branch: `feat/wiranata-build`  
HEAD lokal saat pemeriksaan: `16e85986937b2716639bbd1b7cfd7dd102d42a59` (`docs: hapus draf laporan Wiranata dari branch`, 1 Desember 2026)  
HEAD remote `origin/feat/wiranata-build`: `31df5b1a23372d62135e054862abaf1652c037e9`

Branch kerja sudah sesuai. Working tree berisi perubahan lokal yang tidak dibuat dalam pemeriksaan ini, termasuk aset build, dokumen Minggu 13/14/15, dan gambar. Karena itu tidak dilakukan `git pull`; HEAD lokal tercatat satu commit di depan remote. Berkas `.env` dan `database/database.sqlite` sudah ada dan tidak ditimpa.

## Fase 1 — Pemeriksaan lokal

| Perintah/pemeriksaan | Hasil |
|---|---|
| `composer install --no-interaction --prefer-dist` | Berhasil; lockfile sesuai, tidak ada dependency yang perlu dipasang/diubah. |
| `cp .env.example .env` | Tidak dijalankan: `.env` sudah ada; isinya tidak dibaca atau ditimpa. |
| `php artisan key:generate` | Tidak dijalankan: akan mengubah `APP_KEY` pada `.env` yang sudah ada. |
| `touch database/database.sqlite` | Tidak diperlukan: berkas database sudah ada. |
| `php artisan migrate:fresh --seed --force` | Berhasil pada SQLite sementara; seeder demo berhasil. Database kerja tidak disentuh. |
| `php artisan migrate:refresh --force` | Berhasil pada SQLite sementara. Berkas sementara dibersihkan sesudahnya. |
| `php artisan test` | **102 test lulus, 790 assertion.** |
| `php artisan test --filter='ApiContractTest\|AuthorizationPolicyTest\|SubmissionUploadTest\|NewAssignmentNotificationTest'` | **49 test lulus, 488 assertion.** |
| `vendor/bin/pint --test app routes/api.php tests/Feature/ApiContractTest.php tests/Feature/SubmissionUploadTest.php tests/Feature/NewAssignmentNotificationTest.php` | Awalnya menemukan isu format pada tiga file test. Setelah formatter diterapkan hanya pada tiga file tersebut, pemeriksaan lulus. |
| `vendor/bin/pint --test app` | Lulus. |
| `npm ci --legacy-peer-deps` | Berhasil; 135 paket ditambahkan. |
| `npm run build -- --outDir <direktori-temporer>` | Berhasil; Vite **6.4.6**, 195 modul ditransformasi. Output diarahkan ke luar repository agar aset build lokal yang telah berubah tidak tertimpa. |
| `npm audit` | **0 vulnerability.** |

Angka test sama dengan catatan sebelumnya: 102/790 dan 49/488. Versi Vite dan jumlah advisori npm juga sama dengan catatan sebelumnya.

## Fase 2 — Hitung commit dan README

Hitungan dari `git log origin/feat/wiranata-build`, identitas dikelompokkan berdasarkan email; bot dikecualikan:

| Anggota | README sebelum | Dengan merge | Tanpa merge | README sesudah |
|---|---:|---:|---:|---:|
| Hamzah Wiranata | 353 | 242 | 208 | 242 |
| Fitriyansyah Wicaksonoaji | 99 | 114 | 87 | 114 |
| Jeshua Austin Daceka | 53 | 53 | 35 | 53 |
| Feniria | 0 | 0 | 0 | 0 |

Kolom total pada README diperbarui dengan hitungan termasuk merge commit, beserta tanggal dan metode hitung.

## Fase 3 — Petunjuk test README

Bagian “Menjalankan Test” ditambahkan dengan perintah full suite, filter suite, smoke test lokal, Pint, dan peringatan konfigurasi cache yang sudah ada. `./scripts/test-authz.sh --local` berhasil: **12 test, 134 assertion**.

## Fase 4 — Pemeriksaan produksi read-only

| Request | Status |
|---|---:|
| `GET /up` | 200 |
| `GET /api/v1/courses` | 401 |
| `HEAD /.env` | 403 |

Body `/.env` tidak dibuka. Smoke script otorisasi produksi tidak dijalankan: setelah pemeriksaan publik, script mengirim `POST /auth/login` untuk tiga akun demo dan memperoleh token autentikasi, sehingga tidak memenuhi batas pemeriksaan produksi read-only. Login per role, database produksi, dan worker queue tetap belum terverifikasi.

## Fase 5 — CI

Run CI terbaru yang dapat diverifikasi adalah [#46675713613](https://github.com/wiranata-orion/kampuslms-kelompok-04/actions/runs/46675713613): **success**, workflow `CI`, event `pull_request`, pada commit `31df5b1a23372d62135e054862abaf1652c037e9`. SHA tersebut cocok dengan HEAD remote `origin/feat/wiranata-build` saat diperiksa.

HEAD lokal awal pemeriksaan, `16e85986937b2716639bbd1b7cfd7dd102d42a59`, satu commit di depan remote dan belum di-push. Karena run #46675713613 menguji commit remote `31df5b1`, run itu bukan bukti CI untuk HEAD lokal atau commit lokal yang dibuat setelahnya; CI untuk perubahan lokal tetap belum terverifikasi.

## Fase 6 — Celah jobdesk opsional

- Penanganan halaman 403 sudah ada: router memiliki route `/403` dan `usePageData.js` menangani respons 403. Tidak ada perubahan UI.
- Test empty state khusus untuk notifikasi, course/enrollment, dan submission tidak ditambahkan pada pemeriksaan ini.

## Belum terverifikasi

- Login akun demo per role di produksi dan smoke test otorisasi produksi: skrip mengirim POST login, dilarang oleh batas read-only.
- Akses database produksi dan status queue worker Railway: tidak ada akses observasi yang tersedia.
- CI untuk HEAD lokal dan commit hasil pemeriksaan: belum di-push; run sukses yang tersedia hanya untuk commit remote `31df5b1`.
- Test khusus empty state dan verifikasi tampilan UI skenario 20 mahasiswa: tidak dilakukan.
