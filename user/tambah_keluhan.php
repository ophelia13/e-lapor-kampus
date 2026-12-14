<?php
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
wajib_user();

$error = '';
$q_kategori = mysqli_query($conn, "SELECT id_kategori, nama_kategori, sifat, keterangan FROM kategori ORDER BY id_kategori ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user     = $_SESSION['id_user'];
    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $judul       = trim($_POST['judul'] ?? '');
    $isi_keluhan = trim($_POST['isi_keluhan'] ?? '');
    $is_anonim   = isset($_POST['is_anonim']) ? 1 : 0;

    // Filter kata terlarang di sisi server
    $kata_terlarang = ['anjing', 'bangsat', 'bajingan', 'tolol', 'goblok', 'babi', 'asu'];
    $teks_cek = strtolower($judul . ' ' . $isi_keluhan);
    $ada_kata_kasar = false;
    foreach ($kata_terlarang as $kata) {
        if (strpos($teks_cek, $kata) !== false) {
            $ada_kata_kasar = true;
            break;
        }
    }

    if ($id_kategori <= 0 || $judul === '' || $isi_keluhan === '') {
        $error = 'Kategori, judul, dan isi keluh kesah wajib diisi.';
    } elseif (strlen($judul) > 150) {
        $error = 'Judul keluhan maksimal 150 karakter.';
    } elseif (strlen($isi_keluhan) > 1000) {
        $error = 'Isi keluh kesah maksimal 1000 karakter.';
    } elseif ($ada_kata_kasar) {
        $error = 'Keluhan ditahan sistem karena terdeteksi kata yang tidak pantas. Mohon gunakan bahasa yang santun.';
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO keluh_kesah (id_user, id_kategori, judul, isi_keluhan, is_anonim, status) VALUES (?, ?, ?, ?, ?, 'Menunggu')");
        mysqli_stmt_bind_param($stmt, "iissi", $id_user, $id_kategori, $judul, $isi_keluhan, $is_anonim);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: riwayat.php?pesan=tambah_sukses");
            exit;
        } else {
            $error = 'Gagal mengirim keluh kesah. Silakan coba kembali.';
            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tulis Keluh Kesah — SuaraKampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="nav-brand">SuaraKampus <span>MAHASISWA</span></a>
        <div class="nav-links">
            <a href="dashboard.php">Papan Aspirasi</a>
            <a href="riwayat.php">Keluhan Saya</a>
            <a href="tambah_keluhan.php" class="active">+ Tulis Keluhan</a>
            <a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar dari akun?')">Keluar</a>
        </div>
    </nav>

    <main class="container" style="max-width: 760px;">
        <header class="page-hero">
            <div>
                <span class="kicker">FORMULIR ASPIRASI</span>
                <h1>Sampaikan <em>keluh kesahmu.</em></h1>
                <p>Pilih kategori yang sesuai. Kategori <strong>Publik</strong> akan tayang setelah disetujui Admin, sedangkan kategori <strong>Privat</strong> hanya dibaca oleh Admin.</p>
            </div>
        </header>

        <div class="card">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= e($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="formKeluhan">
                <div class="form-group">
                    <label for="id_kategori">Kelompok / Kategori Keluhan</label>
                    <select id="id_kategori" name="id_kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php while ($kat = mysqli_fetch_assoc($q_kategori)): ?>
                            <option value="<?= $kat['id_kategori']; ?>" <?= (($_POST['id_kategori'] ?? '') == $kat['id_kategori']) ? 'selected' : ''; ?>>
                                <?= e($kat['nama_kategori']); ?> — [<?= strtoupper(e($kat['sifat'])); ?>]
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="judul">Judul Singkat</label>
                    <input type="text" id="judul" name="judul" maxlength="150" placeholder="Contoh: Suara bising saat jam kuliah di Gedung C" value="<?= e($_POST['judul'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label for="isi_keluhan">Ceritakan Detail Keluhan</label>
                        <span id="charCount" style="font-family: var(--font-mono); font-size: 0.74rem; color: var(--muted);">0 / 1000 karakter</span>
                    </div>
                    <textarea id="isi_keluhan" name="isi_keluhan" rows="6" maxlength="1000" placeholder="Tuliskan keluhan secara jelas, sopan, dan tanpa fitnah..." required><?= e($_POST['isi_keluhan'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label class="checkbox-row" for="is_anonim" style="text-transform: none; font-family: var(--font-sans);">
                        <input type="checkbox" id="is_anonim" name="is_anonim" value="1" <?= isset($_POST['is_anonim']) ? 'checked' : ''; ?>>
                        <span><strong>Kirim sebagai Mahasiswa Anonim</strong> — Nama Anda akan disamarkan di papan publik, namun identitas tetap tercatat oleh Admin untuk mencegah penyalahgunaan.</span>
                    </label>
                </div>

                <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-top: 24px;">
                    <button type="submit" class="btn btn-primary">Kirim Keluh Kesah &rarr;</button>
                    <a href="riwayat.php" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </div>
    </main>

    <script src="../assets/js/script.js"></script>
</body>
</html>