<?php
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
wajib_admin();

$id_admin = $_SESSION['id_user'];
$sukses   = '';
$error    = '';

// Proses Aksi Moderasi, Tanggapan, atau Hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi       = $_POST['aksi'] ?? '';
    $id_keluhan = (int) ($_POST['id_keluhan'] ?? 0);

    if ($id_keluhan > 0) {
        if ($aksi === 'setujui') {
            $stmt = mysqli_prepare($conn, "UPDATE keluh_kesah SET status = 'Disetujui', alasan_penolakan = NULL WHERE id_keluhan = ?");
            mysqli_stmt_bind_param($stmt, "i", $id_keluhan);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $sukses = 'Keluh kesah berhasil disetujui.';

        } elseif ($aksi === 'tolak') {
            $alasan = trim($_POST['alasan_penolakan'] ?? '');
            if ($alasan === '') {
                $error = 'Alasan penolakan wajib diisi agar mahasiswa mengetahui penyebabnya.';
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE keluh_kesah SET status = 'Ditolak', alasan_penolakan = ? WHERE id_keluhan = ?");
                mysqli_stmt_bind_param($stmt, "si", $alasan, $id_keluhan);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $sukses = 'Keluh kesah ditolak dan catatan telah dikirimkan ke pelapor.';
            }

        } elseif ($aksi === 'tanggapi') {
            $isi_tanggapan = trim($_POST['isi_tanggapan'] ?? '');
            if ($isi_tanggapan === '') {
                $error = 'Isi tanggapan resmi tidak boleh kosong.';
            } else {
                // Cek apakah sudah pernah ditanggapi sebelumnya
                $cek = mysqli_prepare($conn, "SELECT id_tanggapan FROM tanggapan WHERE id_keluhan = ? LIMIT 1");
                mysqli_stmt_bind_param($cek, "i", $id_keluhan);
                mysqli_stmt_execute($cek);
                $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
                mysqli_stmt_close($cek);

                if ($existing) {
                    $upd = mysqli_prepare($conn, "UPDATE tanggapan SET id_admin = ?, isi_tanggapan = ?, tanggal_tanggapan = NOW() WHERE id_keluhan = ?");
                    mysqli_stmt_bind_param($upd, "isi", $id_admin, $isi_tanggapan, $id_keluhan);
                    mysqli_stmt_execute($upd);
                    mysqli_stmt_close($upd);
                    $sukses = 'Tanggapan resmi berhasil diperbarui.';
                } else {
                    $ins = mysqli_prepare($conn, "INSERT INTO tanggapan (id_keluhan, id_admin, isi_tanggapan) VALUES (?, ?, ?)");
                    mysqli_stmt_bind_param($ins, "iis", $id_keluhan, $id_admin, $isi_tanggapan);
                    mysqli_stmt_execute($ins);
                    mysqli_stmt_close($ins);
                    $sukses = 'Tanggapan resmi berhasil dikirim.';
                }
            }

        } elseif ($aksi === 'hapus') {
            $del = mysqli_prepare($conn, "DELETE FROM keluh_kesah WHERE id_keluhan = ?");
            mysqli_stmt_bind_param($del, "i", $id_keluhan);
            mysqli_stmt_execute($del);
            mysqli_stmt_close($del);
            $sukses = 'Data keluh kesah berhasil dihapus permanen.';
        }
    }
}

// Filter berdasarkan status dari URL
$filter_status = $_GET['status'] ?? 'all';
$allowed_status = ['all', 'Menunggu', 'Disetujui', 'Ditolak'];
if (!in_array($filter_status, $allowed_status, true)) {
    $filter_status = 'all';
}

$sql = "
    SELECT 
        k.*,
        kat.nama_kategori,
        kat.sifat,
        u.nama_lengkap,
        u.nim_nip,
        t.isi_tanggapan,
        t.tanggal_tanggapan,
        adm.nama_lengkap AS nama_admin
    FROM keluh_kesah k
    JOIN kategori kat ON k.id_kategori = kat.id_kategori
    JOIN users u ON k.id_user = u.id_user
    LEFT JOIN tanggapan t ON k.id_keluhan = t.id_keluhan
    LEFT JOIN users adm ON t.id_admin = adm.id_user
";

if ($filter_status !== 'all') {
    $sql .= " WHERE k.status = ? ORDER BY k.tanggal_kirim DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $filter_status);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $sql .= " ORDER BY FIELD(k.status, 'Menunggu', 'Disetujui', 'Ditolak'), k.tanggal_kirim DESC";
    $result = mysqli_query($conn, $sql);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderasi Keluhan — SuaraKampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="nav-brand">SuaraKampus <span>ADMIN</span></a>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="keluhan.php" class="active">Moderasi Keluhan</a>
            <a href="kategori.php">Kategori</a>
            <a href="users.php">Pengguna</a>
            <a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar dari panel Admin?')">Keluar</a>
        </div>
    </nav>

    <main class="container">
        <header class="page-hero">
            <div>
                <span class="kicker">MODERASI &amp; TINDAK LANJUT</span>
                <h1>Kelola seluruh <em>keluh kesah.</em></h1>
                <p>Saring konten dari unsur SARA, kata kotor, maupun fitnah. Kategori <strong>Privat</strong> tetap tertutup bagi publik meski disetujui.</p>
            </div>
        </header>

        <?php if ($sukses !== ''): ?>
            <div class="alert alert-success"><?= e($sukses); ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error); ?></div>
        <?php endif; ?>

        <!-- Filter Pills & Pencarian -->
        <section class="filter-bar">
            <div class="filter-pills">
                <a href="keluhan.php?status=all" class="pill-btn <?= $filter_status === 'all' ? 'active' : ''; ?>" style="text-decoration: none;">SEMUA</a>
                <a href="keluhan.php?status=Menunggu" class="pill-btn <?= $filter_status === 'Menunggu' ? 'active' : ''; ?>" style="text-decoration: none;">MENUNGGU</a>
                <a href="keluhan.php?status=Disetujui" class="pill-btn <?= $filter_status === 'Disetujui' ? 'active' : ''; ?>" style="text-decoration: none;">DISETUJUI</a>
                <a href="keluhan.php?status=Ditolak" class="pill-btn <?= $filter_status === 'Ditolak' ? 'active' : ''; ?>" style="text-decoration: none;">DITOLAK</a>
            </div>

            <div style="flex: 1; min-width: 240px; max-width: 360px;">
                <input type="text" id="searchKeluhan" placeholder="Cari judul, isi, atau nama pengirim..." style="width: 100%; padding: 10px 16px; border-radius: 999px; border: 1px solid var(--border); background: var(--surface); font-size: 0.9rem;">
            </div>
        </section>

        <!-- Daftar Keluh Kesah -->
        <section>
            <?php if (mysqli_num_rows($result) === 0): ?>
                <div class="card" style="text-align: center; padding: 44px 24px;">
                    <h3 style="font-family: var(--font-display);">Tidak ada data keluh kesah pada filter ini.</h3>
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
                                    <span class="badge" style="background: var(--surface-alt); color: var(--ink-soft);">Anonim di Publik</span>
                                <?php endif; ?>
                            </div>
                            <span><?= date('d M Y • H:i', strtotime($row['tanggal_kirim'])); ?> WIB</span>
                        </div>

                        <h2 class="feed-title"><?= e($row['judul']); ?></h2>
                        <p class="feed-body"><?= nl2br(e($row['isi_keluhan'])); ?></p>

                        <?php if ($row['status'] === 'Ditolak' && !empty($row['alasan_penolakan'])): ?>
                            <div class="alert alert-danger" style="margin-top: 14px; margin-bottom: 0;">
                                <strong>Alasan Penolakan:</strong> <?= nl2br(e($row['alasan_penolakan'])); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($row['isi_tanggapan'])): ?>
                            <div class="reply-box">
                                <strong>Tanggapan Resmi • <?= e($row['nama_admin'] ?? 'Admin'); ?> (<?= date('d M Y', strtotime($row['tanggal_tanggapan'])); ?>)</strong>
                                <p><?= nl2br(e($row['isi_tanggapan'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="feed-author">
                            <span>
                                Identitas Pengirim: <strong><?= e($row['nama_lengkap']); ?></strong> (NIM: <?= e($row['nim_nip']); ?>)
                            </span>

                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <?php if ($row['status'] !== 'Disetujui'): ?>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="aksi" value="setujui">
                                        <input type="hidden" name="id_keluhan" value="<?= $row['id_keluhan']; ?>">
                                        <button type="submit" class="btn btn-success btn-sm">Setujui</button>
                                    </form>
                                <?php endif; ?>

                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Hapus keluh kesah ini secara permanen?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_keluhan" value="<?= $row['id_keluhan']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </div>

                        <!-- Panel Lipat untuk Menulis Tanggapan atau Menolak dengan Alasan -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; margin-top: 16px;">
                            <details style="background: var(--surface-alt); padding: 12px 14px; border-radius: 9px;">
                                <summary style="cursor: pointer; font-family: var(--font-mono); font-size: 0.78rem; font-weight: 600;">
                                    <?= !empty($row['isi_tanggapan']) ? '✎ EDIT TANGGAPAN RESMI' : '+ TULIS TANGGAPAN RESMI'; ?>
                                </summary>
                                <form method="POST" action="" style="margin-top: 12px;">
                                    <input type="hidden" name="aksi" value="tanggapi">
                                    <input type="hidden" name="id_keluhan" value="<?= $row['id_keluhan']; ?>">
                                    <div class="form-group" style="margin-bottom: 10px;">
                                        <textarea name="isi_tanggapan" rows="3" placeholder="Tuliskan respons resmi dari pihak kampus..." required><?= e($row['isi_tanggapan'] ?? ''); ?></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-accent btn-sm">Simpan Tanggapan</button>
                                </form>
                            </details>

                            <details style="background: #FEF2F2; padding: 12px 14px; border-radius: 9px; border: 1px solid #FECACA;">
                                <summary style="cursor: pointer; font-family: var(--font-mono); font-size: 0.78rem; font-weight: 600; color: #991B1B;">
                                    ✕ TOLAK KELUHAN (SERTAKAN ALASAN)
                                </summary>
                                <form method="POST" action="" style="margin-top: 12px;">
                                    <input type="hidden" name="aksi" value="tolak">
                                    <input type="hidden" name="id_keluhan" value="<?= $row['id_keluhan']; ?>">
                                    <div class="form-group" style="margin-bottom: 10px;">
                                        <textarea name="alasan_penolakan" rows="3" placeholder="Jelaskan alasan penolakan (misal: mengandung ujaran kebencian/fitnah)..." required><?= e($row['alasan_penolakan'] ?? ''); ?></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-danger btn-sm">Konfirmasi Tolak</button>
                                </form>
                            </details>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php endif; ?>
        </section>
    </main>

    <script src="../assets/js/script.js"></script>
</body>
</html>