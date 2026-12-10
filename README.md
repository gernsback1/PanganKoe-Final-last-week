# PanganKoe Web MVP

PanganKoe adalah aplikasi web berbahasa Indonesia untuk membantu keluarga menyusun rencana makan, memantau asupan, dan mengelola preferensi gizi.

## Menjalankan secara lokal

Persyaratan: PHP 8.1+ dengan `mysqli`, MySQL 8.0+ atau MariaDB 10.4+, dan Apache (contoh: XAMPP).

1. Jalankan Apache dan MySQL/MariaDB di XAMPP.
2. Impor `database/schema.sql` melalui phpMyAdmin atau MySQL CLI. Skema membuat database baru bernama `pangankoe_web`; database lama bernama `pangankoe` tidak diubah.
3. Impor `database/seed.sql` untuk menambahkan resep contoh.
4. Buka `http://localhost/PanganKoe%20Repo%20baru/PanganKoe-Final-last-week/home.html`.
5. Daftar akun, setujui penggunaan data kesehatan, lalu lengkapi profil untuk mulai memakai aplikasi.

Kredensial database lokal secara default memakai `localhost`, user `root`, tanpa password, dan database `pangankoe_web`. Untuk konfigurasi lain, atur environment variable `PANGANKOE_DB_HOST`, `PANGANKOE_DB_PORT`, `PANGANKOE_DB_USER`, `PANGANKOE_DB_PASSWORD`, dan `PANGANKOE_DB_NAME` pada Apache/PHP.

## Cakupan MVP

- Registrasi, login, logout, sesi, password hash, persetujuan data kesehatan, dan perlindungan CSRF.
- Onboarding profil utama, CRUD anggota keluarga, preferensi diet/alergi, budget mingguan, lokasi, dan estimasi BMR/TDEE dewasa.
- Rencana menu mingguan dari resep lokal dengan pilihan otomatis atau personalisasi manual per hari dan waktu makan; alergi dan diet menjadi filter, rekomendasi tersedia untuk tiap slot, dan estimasi pilihan manual dibatasi budget mingguan.
- Pencatatan menu selesai per anggota keluarga dan laporan harian/mingguan dengan grafik.
- Chat panduan dasar dengan riwayat dan kuota 10 pesan/hari.

## Batasan dan catatan penting

- Kredensial AI, Google OAuth, dan payment gateway belum tersedia. Chat menggunakan panduan deterministik lokal dan tidak mengirim profil pengguna ke penyedia eksternal.
- Nutrisi, resep, serta biaya pada seed adalah perkiraan internal untuk demo, belum diverifikasi terhadap TKPI atau harga lokal, dan bukan saran medis atau jaminan keamanan alergen. Periksa label dan kemungkinan kontaminasi silang secara langsung.
- Rekomendasi menu lokal bukan generator AI dan hanya tersedia untuk kombinasi diet/alergi yang memiliki resep cocok.
- Fitur katalog/checkout, pembayaran, notifikasi, premium, ekspor/penghapusan data, OAuth, dan dashboard mitra berada di fase lanjutan PRD, bukan bagian MVP ini.
- Data kesehatan dan keluarga bersifat sensitif. Gunakan HTTPS, kredensial database aman, kebijakan privasi yang sesuai, dan peninjauan keamanan sebelum deployment publik.
