# Dokumentasi Aplikasi: SuaraKampus (Sistem Keluh Kesah & Aspirasi Kampus)

## 1. Deskripsi dan Tujuan Aplikasi
**SuaraKampus** adalah aplikasi web dinamis berbasis PHP dan MySQL murni (tanpa framework atau CMS) yang dirancang sebagai wadah bagi civitas akademika (khususnya mahasiswa) untuk menyampaikan keluh kesah seputar kehidupan kampus secara terstruktur, sopan, dan bertanggung jawab.

**Tujuan Aplikasi:**
1. Menyediakan saluran aspirasi terpusat yang terbagi menjadi empat kelompok masalah: **Lingkungan Kampus**, **Dalam Kelas**, **Organisasi**, dan **Pribadi**.
2. Menjaga kualitas ruang diskusi publik melalui mekanisme moderasi Admin (penyaringan kata kasar, penghinaan, fitnah, dan hoaks) serta filter kata terlarang otomatis di sisi client maupun server.
3. Memberikan perlindungan privasi bagi pelapor melalui fitur **Mode Anonim** untuk kategori publik dan saluran **Privat** khusus untuk keluhan personal.

---

## 2. Fitur-Fitur Aplikasi

### A. Autentikasi & Hak Akses Multi-User
- **Registrasi Mahasiswa:** Pendaftaran mandiri dengan validasi NIM dan Email unik serta enkripsi password (`password_hash`).
- **Login & Logout Berbasis Session:** Pembatasan halaman otomatis sesuai role (`admin` dan `user`).

### B. Fitur Pengguna (Mahasiswa / User)
- **Papan Aspirasi Publik:** Membaca seluruh keluhan berkategori publik yang telah lolos moderasi Admin beserta tanggapan resminya, dilengkapi fitur pencarian dan filter kategori berbasis JavaScript.
- **Kirim Keluh Kesah (Create):** Membuat keluhan baru, memilih kategori (Publik/Privat), penghitung sisa karakter real-time, filter kata terlarang, serta opsi kirim secara anonim.
- **Riwayat & Pemantauan Status (Read):** Memantau status keluhan pribadi (`Menunggu`, `Disetujui`, `Ditolak`), melihat catatan alasan jika keluhan ditolak Admin, dan membaca balasan resmi.
- **Ubah & Hapus Keluhan (Update & Delete):** Mengedit atau menghapus keluhan pribadi selama statusnya masih `Menunggu` tinjauan Admin.

### C. Fitur Administrator (Admin)
- **Dashboard Statistik:** Ringkasan jumlah aduan berdasarkan status dan daftar antrean terbaru yang menunggu moderasi.
- **Moderasi & Tanggapan Keluhan:** Meninjau identitas asli pengirim (termasuk pengirim anonim), menyetujui keluhan agar tayang di papan publik, menolak keluhan disertai alasan penolakan wajib, menulis/mengedit tanggapan resmi, serta menghapus aduan.
- **Manajemen Kategori (CRUD):** Menambah, melihat, mengubah, dan menghapus kelompok keluhan beserta sifat visibilitasnya (`publik` / `privat`).
- **Manajemen Pengguna (CRUD):** Menambah, melihat, mengubah role/profil, dan menghapus akun mahasiswa maupun admin.

---

## 3. Struktur Database (`db_keluh_kesah`)

Database terdiri dari **4 tabel** yang saling berelasi menggunakan *Foreign Key* (`InnoDB`):

1. **`users`** (`id_user` PK, `nama_lengkap`, `nim_nip`, `email`, `password`, `role`, `created_at`) — Menyimpan data akun admin dan mahasiswa.
2. **`kategori`** (`id_kategori` PK, `nama_kategori`, `sifat`, `keterangan`) — Menyimpan pengelompokan keluh kesah (`publik` / `privat`).
3. **`keluh_kesah`** (`id_keluhan` PK, `id_user` FK, `id_kategori` FK, `judul`, `isi_keluhan`, `is_anonim`, `status`, `alasan_penolakan`, `tanggal_kirim`) — Menyimpan data aduan yang terhubung ke tabel `users` dan `kategori`.
4. **`tanggapan`** (`id_tanggapan` PK, `id_keluhan` FK, `id_admin` FK, `isi_tanggapan`, `tanggal_tanggapan`) — Menyimpan balasan resmi Admin yang terhubung ke tabel `keluh_kesah` dan `users`.

---

## 4. Akun Login untuk Pengujian

| Role | Nama Pengguna | Email Login | Kata Sandi |
| :--- | :--- | :--- | :--- |
| **Admin** | Admin Kemahasiswaan | `admin@kampus.ac.id` | `password` |
| **User (Mahasiswa 1)** | Budi Santoso | `budi@mahasiswa.ac.id` | `password` |
| **User (Mahasiswa 2)** | Siti Aminah | `siti@mahasiswa.ac.id` | `password` |