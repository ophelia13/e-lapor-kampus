<?php
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
wajib_user();

$id_user = $_SESSION['id_user'];

// Ambil statistik ringkas untuk mahasiswa yang login
$q_total_publik = mysqli_query($conn, "SELECT COUNT(*) AS total FROM keluh_kesah k JOIN kategori kat ON k.id_kategori = kat.id_kategori WHERE kat.sifat = 'publik' AND k.status = 'Disetujui'");
$total_publik   = mysqli_fetch_assoc($q_total_publik)['total'];

$stmt_saya = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM keluh_kesah WHERE id_user = ?");
mysqli_stmt_bind_param($stmt_saya, "i", $id_user);
mysqli_stmt_execute($stmt_saya);
$total_saya = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_saya))['total'];
mysqli_stmt_close($stmt_saya);

// Ambil daftar kategori publik untuk dropdown filter
$q_kategori = mysqli_query($conn, "SELECT id_kategori, nama_kategori FROM kategori WHERE sifat = 'publik' ORDER BY nama_kategori ASC");

// Ambil semua keluh kesah publik yang sudah disetujui Admin beserta tanggapannya
$sql_feed = "
    SELECT 
        k.id_keluhan,
        k.judul,
        k.isi_keluhan,
        k.is_anonim,
        k.tanggal_kirim,
        kat.nama_kategori,
        u.nama_lengkap,
        t.isi_tanggapan,
        t.tanggal_tanggapan,
        adm.nama_lengkap AS nama_admin
    FROM keluh_kesah k
    JOIN kategori kat ON k.id_kategori = kat.id_kategori
    JOIN users u ON k.id_user = u.id_user
    LEFT JOIN tanggapan t ON k.id_keluhan = t.id_keluhan
    LEFT JOIN users adm ON t.id_admin = adm.id_user
    WHERE kat.sifat = 'publik' AND k.status = 'Disetujui'
    ORDER BY k.tanggal_kirim DESC
";
$result_feed = mysqli_query($conn, $sql_feed);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Aspirasi — SuaraKampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="nav-brand">SuaraKampus <span>MAHASISWA</span></a>
        <div class="nav-links">
            <a href="dashboard.php" class="active">Papan Aspirasi</a>
            <a href="riwayat.php">Keluhan Saya (<?= $total_saya; ?>)</a>
            <a href="tambah_keluhan.php">+ Tulis Keluhan</a>
            <a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar dari akun?')">Keluar</a>
        </div>
    </nav>

    <main class="container">
        <header class="page-hero">
            <div>
                <span class="kicker">HALO, <?= strtoupper(e($_SESSION['nama_lengkap'])); ?></span>
                <h1>Suara warga kampus, <em>terkurasi.</em></h1>
                <p>Baca keresahan sesama mahasiswa seputar lingkungan kampus, perkuliahan, dan organisasi yang telah lolos moderasi.</p>
            </div>
            <a href="tambah_keluhan.php" class="btn btn-primary">+ Sampaikan Keluhan</a>
        </header>

        <section class="stats-grid">
            <div class="stat-card">
                <span>ASPIRASI PUBLIK TAYANG</span>
                <h2><?= $total_publik; ?></h2>
            </div>
            <div class="stat-card">
                <span>TOTAL KELUHAN SAYA</span>
                <h2><?= $total_saya; ?></h2>
            </div>
            <div class="stat-card">
                <span>NIM TERDAFTAR</span>
                <h2 style="font-size: 1.5rem; margin-top: 16px;"><?= e($_SESSION['nim_nip']); ?></h2>
            </div>
        </section>

        <!-- Filter & Pencarian JavaScript -->
        <section class="filter-bar">
            <div style="min-width: 220px;">
                <select id="filterKategori" style="width: 100%; padding: 10px 14px; border-radius: 999px; border: 1px solid var(--border); background: var(--surface); font-family: var(--font-mono); font-size: 0.8rem;">
                    <option value="all">SEMUA KATEGORI PUBLIK</option>
                    <?php while ($kat = mysqli_fetch_assoc($q_kategori)): ?>
                        <option value="<?= e($kat['nama_kategori']); ?>"><?= strtoupper(e($kat['nama_kategori'])); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div style="flex: 1; min-width: 240px; max-width: 380px;">
                <input type="text" id="searchKeluhan" placeholder="Cari kata kunci keluhan..." style="width: 100%; padding: 10px 16px; border-radius: 999px; border: 1px solid var(--border); background: var(--surface); font-size: 0.9rem;">
            </div>
        </section>

        <!-- Daftar Aspirasi Publik -->
        <section>
            <?php if (mysqli_num_rows($result_feed) === 0): ?>
                <div class="card" style="text-align: center; padding: 48px 24px;">
                    <h3 style="font-family: var(--font-display); margin-bottom: 8px;">Belum ada aspirasi publik yang tayang.</h3>
                    <p style="color: var(--muted); margin-bottom: 18px;">Jadilah mahasiswa pertama yang menyuarakan masukan untuk kampus.</p>
                    <a href="tambah_keluhan.php" class="btn btn-primary">Tulis Keluhan Pertama</a>
                </div>
            <?php else: ?>
                <?php while ($row = mysqli_fetch_assoc($result_feed)): ?>
                    <article class="feed-card" data-kategori="<?= e($row['nama_kategori']); ?>">
                        <div class="feed-meta">
                            <div>
                                <span class="badge badge-publik"><?= e($row['nama_kategori']); ?></span>
                            </div>
                            <span><?= date('d M Y • H:i', strtotime($row['tanggal_kirim'])); ?> WIB</span>
                        </div>

                        <h2 class="feed-title"><?= e($row['judul']); ?></h2>
                        <p class="feed-body"><?= nl2br(e($row['isi_keluhan'])); ?></p>

                        <div class="feed-author">
                            <span>
                                Oleh: <strong><?= $row['is_anonim'] ? 'Mahasiswa (Anonim)' : e($row['nama_lengkap']); ?></strong>
                            </span>
                            <span class="badge badge-disetujui">Terverifikasi</span>
                        </div>

                        <?php if (!empty($row['isi_tanggapan'])): ?>
                            <div class="reply-box">
                                <strong>Tanggapan Resmi • <?= e($row['nama_admin'] ?? 'Admin Kampus'); ?> (<?= date('d M Y', strtotime($row['tanggal_tanggapan'])); ?>)</strong>
                                <p><?= nl2br(e($row['isi_tanggapan'])); ?></p>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endwhile; ?>
            <?php endif; ?>
        </section>
    </main>

    <script src="../assets/js/script.js"></script>
</body>
</html>