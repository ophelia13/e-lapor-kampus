<?php
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
wajib_admin();

// Hitung statistik keluhan dan pengguna
$stat_menunggu  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM keluh_kesah WHERE status = 'Menunggu'"))['total'];
$stat_disetujui = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM keluh_kesah WHERE status = 'Disetujui'"))['total'];
$stat_ditolak   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM keluh_kesah WHERE status = 'Ditolak'"))['total'];
$stat_user      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"))['total'];

// Ambil 5 keluhan terbaru yang masih Menunggu moderasi
$sql_pending = "
    SELECT 
        k.id_keluhan,
        k.judul,
        k.isi_keluhan,
        k.is_anonim,
        k.tanggal_kirim,
        kat.nama_kategori,
        kat.sifat,
        u.nama_lengkap,
        u.nim_nip
    FROM keluh_kesah k
    JOIN kategori kat ON k.id_kategori = kat.id_kategori
    JOIN users u ON k.id_user = u.id_user
    WHERE k.status = 'Menunggu'
    ORDER BY k.tanggal_kirim ASC
    LIMIT 5
";
$res_pending = mysqli_query($conn, $sql_pending);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin — SuaraKampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="nav-brand">SuaraKampus <span>ADMIN</span></a>
        <div class="nav-links">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="keluhan.php">Moderasi Keluhan (<?= $stat_menunggu; ?>)</a>
            <a href="kategori.php">Kategori</a>
            <a href="users.php">Pengguna</a>
            <a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar dari panel Admin?')">Keluar</a>
        </div>
    </nav>

    <main class="container">
        <header class="page-hero">
            <div>
                <span class="kicker">PANEL ADMINISTRASI</span>
                <h1>Kendali moderasi &amp; <em>aspirasi.</em></h1>
                <p>Selamat bertugas, <strong><?= e($_SESSION['nama_lengkap']); ?></strong>. Tinjau keluhan masuk sebelum tayang dan berikan tanggapan resmi.</p>
            </div>
            <a href="keluhan.php?status=Menunggu" class="btn btn-primary">Buka Antrean Moderasi &rarr;</a>
        </header>

        <section class="stats-grid">
            <div class="stat-card">
                <span>MENUNGGU TINJAUAN</span>
                <h2 style="color: var(--warning);"><?= $stat_menunggu; ?></h2>
            </div>
            <div class="stat-card">
                <span>DISETUJUI / DITANGANI</span>
                <h2 style="color: var(--success);"><?= $stat_disetujui; ?></h2>
            </div>
            <div class="stat-card">
                <span>DITOLAK MODERASI</span>
                <h2 style="color: var(--danger);"><?= $stat_ditolak; ?></h2>
            </div>
            <div class="stat-card">
                <span>MAHASISWA TERDAFTAR</span>
                <h2><?= $stat_user; ?></h2>
            </div>
        </section>

        <section>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h2 style="font-family: var(--font-display); font-size: 1.4rem;">Antrean Menunggu Moderasi</h2>
                <a href="keluhan.php" style="font-family: var(--font-mono); font-size: 0.8rem;">Lihat Semua Keluhan &rarr;</a>
            </div>

            <?php if (mysqli_num_rows($res_pending) === 0): ?>
                <div class="card" style="text-align: center; padding: 40px 24px;">
                    <h3 style="font-family: var(--font-display); margin-bottom: 6px;">Semua antrean sudah tertangani.</h3>
                    <p style="color: var(--muted);">Tidak ada keluh kesah baru yang menunggu moderasi saat ini.</p>
                </div>
            <?php else: ?>
                <?php while ($row = mysqli_fetch_assoc($res_pending)): ?>
                    <article class="feed-card">
                        <div class="feed-meta">
                            <div>
                                <span class="badge <?= $row['sifat'] === 'privat' ? 'badge-privat' : 'badge-publik'; ?>">
                                    <?= e($row['nama_kategori']); ?> (<?= strtoupper(e($row['sifat'])); ?>)
                                </span>
                                <span class="badge badge-menunggu">Menunggu</span>
                            </div>
                            <span><?= date('d M Y • H:i', strtotime($row['tanggal_kirim'])); ?> WIB</span>
                        </div>

                        <h3 class="feed-title"><?= e($row['judul']); ?></h3>
                        <p class="feed-body"><?= nl2br(e($row['isi_keluhan'])); ?></p>

                        <div class="feed-author">
                            <span>
                                Pengirim Asli: <strong><?= e($row['nama_lengkap']); ?></strong> (<?= e($row['nim_nip']); ?>)
                                <?= $row['is_anonim'] ? '• <em>Meminta mode anonim</em>' : ''; ?>
                            </span>
                            <a href="keluhan.php?status=Menunggu" class="btn btn-primary btn-sm">Tinjau Sekarang</a>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>