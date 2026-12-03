# READ

1. Berapa commit atas nama Anda? Bandingkan dengan anggota lain.
2. Adakah minggu di mana Anda tidak punya commit sama sekali?
3. Berapa persen pesan commit yang mengikuti Conventional Commits?
4. Temukan satu commit Anda sendiri yang pesannya buruk. Tulis ulang seharusnya bagaimana.
5. git log --stat — temukan commit terbesar Anda. Apakah seharusnya dipecah?

# Jawab
1. Pada branch `dev` saat ini, terdapat **205 commit** atas nama saya setelah
   menggabungkan nama Git yang saya gunakan (`Winata` 148,
   `Hamzah Wiranata` 48, dan `wiranata-orion` 9). Sebagai perbandingan, Aji
   memiliki **114 commit** dan Austin **53 commit** pada branch yang sama.
   Angka ini berdasarkan `git shortlog -sne HEAD`

2. Pada Minggu Modul 11, saya tidak mengerjakan BUILD di repo KampusLMS.
   Saya mengerjakan seluruh bagian FIX pada repo latihan
   `kampuslms-broken`, branch `w11`. jadi tidak tercatat sebagai commit di `git log` repo

3. Dengan memakai tipe Conventional Commits yang umum (`feat`, `fix`, `docs`,
   `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, dan `revert`),
   **106 dari 205 pesan (51,7%)** mengikuti format `type: deskripsi` atau
   `type(scope): deskripsi`. Ini terjadi karena kami baru sadar perlu menggunakan Conventional Commits pada minggu 7

4. Contoh pesan yang buruk adalah commit `0f9e6b2`:
   `refector: menghapus function updateMine, fuction tersebut sudah ada di controller AsignmentApiController sebagai function submit`.
   Pesan ini mengandung salah ketik dan kurang ringkas. Perbaikannya:
   `refactor(submission): hapus aksi updateMine yang sudah tercakup oleh submit`.

5. Commit terbesar adalah `2bd05dd` (`Inisialisasi Laravel 12 + README`), dengan
   **57 file dan 10.692 baris ditambahkan**. Memecah perubahan berdasarkan
   bagian yang berbeda akan memudahkan peninjauan. Namun, sebagai commit inisialisasi proyek, satu
   commit besar masih dapat diterima bila seluruh isinya memang satu baseline
   yang saling terkait.