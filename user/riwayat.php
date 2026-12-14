<?php
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
wajib_user();

$id_user = $_SESSION['id_user'];
$pesan_sukses = '';
$pesan_error  = '';

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'tambah_sukses') {
        $pesan_sukses = 'Keluh kesah berhasil dikirim dan sedang menunggu tinjauan Admin.';
    } elseif ($_GET['pesan'] === 'edit_sukses') {
        $pesan_sukses = 'Perubahan keluh kesah berhasil disimpan.';
    } elseif ($_GET['pesan'] === 'hapus_sukses') {
        $pesan_sukses = 'Keluh kesah berhasil dihapus.';
    } elseif ($_GET['pesan'] === 'terkunci') {
        $pesan_error = 'Keluhan yang sudah diproses (Disetujui/Ditolak) tidak dapat diubah atau dihapus.';
    }
}

$sql = "
    SELECT 
        k.*,
        kat.nama_kategori,
        kat.sifat,
        t.isi_tanggapan,
        t.tanggal_tanggapan,
        adm.nama_lengkap AS nama_admin
    FROM keluh_kesah k
    JOIN kategori kat ON k.id_kategori = kat.id_kategori
    LEFT JOIN tanggapan t ON k.id_keluhan = t.id_keluhan
    LEFT JOIN users adm ON t.id_admin = adm.id_user
    WHERE k.id_user = ?
    ORDER BY k.tanggal_kirim DESC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keluhan Saya — SuaraKampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="nav-brand">SuaraKampus <span>MAHASISWA</span></a>
        <div class="nav-links">
            <a href="dashboard.php">Papan Aspirasi</a>
            <a href="riwayat.php" class="active">Keluhan Saya</a>
            <a href="tambah_keluhan.php">+ Tulis Keluhan</a>
            <a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar dari akun?')">Keluar</a>
        </div>
    </nav>

    <main class="container">
        <header class="page-hero">
            <div>
                <span class="kicker">ARSIP PRIBADI</span>
                <h1>Riwayat &amp; status <em>keluhanmu.</em></h1>
                <p>Pantau proses moderasi, baca alasan jika keluhan ditolak, dan lihat balasan privat maupun publik dari pihak kampus.</p>
            </div>
            <a href="tambah_keluhan.php" class="btn btn-primary">+ Tulis Keluhan Baru</a>
        </header>

        <?php if ($pesan_sukses !== ''): ?>
            <div class="alert alert-success"><?= e($pesan_sukses); ?></div>
        <?php endif; ?>

        <?php if ($pesan_error !== ''): ?>
            <div class="alert alert-danger"><?= e($pesan_error); ?></div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($result) === 0): ?>
            <div class="card" style="text-align: center; padding: 48px 24px;">
                <h3 style="font-family: var(--font-display); margin-bottom: 8px;">Kamu belum pernah mengirim keluh kesah.</h3>
                <p style="color: var(--muted); margin-bottom: 18px;">Punya unek-unek soal kelas, organisasi, lingkungan kampus, atau curhat pribadi?</p>
                <a href="tambah_keluhan.php" class="btn btn-primary">Mulai Menulis</a>
            </div>
        <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <?php
                    $badge_status = 'badge-menunggu';
                    if ($row['status'] === 'Disetujui') $badge_status = 'badge-disetujui';
                    if ($row['status'] === 'Ditolak')   $badge_status = 'badge-ditolak';
                ?>
                <article class="feed-card">
                    <div class="feed-meta">
                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                            <span class="badge <?= $row['sifat'] === 'privat' ? 'badge-privat' : 'badge-publik'; ?>">
                                <?= e($row['nama_kategori']); ?> (<?= strtoupper(e($row['sifat'])); ?>)
                            </span>
                            <span class="badge <?= $badge_status; ?>">Status: <?= e($row['status']); ?></span>
                            <?php if ($row['is_anonim']): ?>
                                <span class="badge" style="background: var(--surface-alt); color: var(--ink-soft);">Mode Anonim</span>
                            <?php endif; ?>
                        </div>
                        <span><?= date('d M Y • H:i', strtotime($row['tanggal_kirim'])); ?> WIB</span>
                    </div>

                    <h2 class="feed-title"><?= e($row['judul']); ?></h2>
                    <p class="feed-body"><?= nl2br(e($row['isi_keluhan'])); ?></p>

                    <?php if ($row['status'] === 'Ditolak' && !empty($row['alasan_penolakan'])): ?>
                        <div class="alert alert-danger" style="margin-top: 16px; margin-bottom: 0;">
                            <strong>Catatan Penolakan Admin:</strong><br>
                            <?= nl2br(e($row['alasan_penolakan'])); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($row['isi_tanggapan'])): ?>
                        <div class="reply-box">
                            <strong>Balasan Resmi • <?= e($row['nama_admin'] ?? 'Admin Kampus'); ?> (<?= date('d M Y', strtotime($row['tanggal_tanggapan'])); ?>)</strong>
                            <p><?= nl2br(e($row['isi_tanggapan'])); ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- Aksi CRUD hanya aktif jika status masih Menunggu -->
                    <?php if ($row['status'] === 'Menunggu'): ?>
                        <div class="feed-author">
                            <span>Menunggu tinjauan Admin (masih dapat diubah/dihapus)</span>
                            <div style="display: flex; gap: 8px;">
                                <a href="edit_keluhan.php?id=<?= $row['id_keluhan']; ?>" class="btn btn-outline btn-sm">Edit</a>
                                <a href="hapus_keluhan.php?id=<?= $row['id_keluhan']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus keluh kesah ini?')">Hapus</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endwhile; ?>
        <?php endif; ?>
    </main>

    <script src="../assets/js/script.js"></script>
</body>
</html>
<?php mysqli_stmt_close($stmt); ?>