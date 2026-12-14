<?php
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
wajib_user();

$id_user    = $_SESSION['id_user'];
$id_keluhan = (int) ($_GET['id'] ?? 0);

// Pastikan data ada, milik user yang login, dan statusnya masih Menunggu
$stmt = mysqli_prepare($conn, "SELECT * FROM keluh_kesah WHERE id_keluhan = ? AND id_user = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ii", $id_keluhan, $id_user);
mysqli_stmt_execute($stmt);
$keluhan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$keluhan) {
    header("Location: riwayat.php");
    exit;
}

if ($keluhan['status'] !== 'Menunggu') {
    header("Location: riwayat.php?pesan=terkunci");
    exit;
}

$error = '';
$q_kategori = mysqli_query($conn, "SELECT id_kategori, nama_kategori, sifat FROM kategori ORDER BY id_kategori ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $judul       = trim($_POST['judul'] ?? '');
    $isi_keluhan = trim($_POST['isi_keluhan'] ?? '');
    $is_anonim   = isset($_POST['is_anonim']) ? 1 : 0;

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
    } elseif (strlen($judul) > 150 || strlen($isi_keluhan) > 1000) {
        $error = 'Panjang teks melebihi batas maksimal.';
    } elseif ($ada_kata_kasar) {
        $error = 'Perubahan ditolak karena terdeteksi kata yang tidak pantas.';
    } else {
        $upd = mysqli_prepare($conn, "UPDATE keluh_kesah SET id_kategori = ?, judul = ?, isi_keluhan = ?, is_anonim = ? WHERE id_keluhan = ? AND id_user = ? AND status = 'Menunggu'");
        mysqli_stmt_bind_param($upd, "issiii", $id_kategori, $judul, $isi_keluhan, $is_anonim, $id_keluhan, $id_user);

        if (mysqli_stmt_execute($upd)) {
            mysqli_stmt_close($upd);
            header("Location: riwayat.php?pesan=edit_sukses");
            exit;
        } else {
            $error = 'Gagal memperbarui keluh kesah.';
            mysqli_stmt_close($upd);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Keluh Kesah — SuaraKampus</title>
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

    <main class="container" style="max-width: 760px;">
        <header class="page-hero">
            <div>
                <span class="kicker">PERBARUI TULISAN</span>
                <h1>Edit <em>keluh kesah.</em></h1>
                <p>Perubahan hanya dapat dilakukan selama keluhan belum dimoderasi oleh Admin.</p>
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
                        <?php
                        $selected_kat = $_POST['id_kategori'] ?? $keluhan['id_kategori'];
                        while ($kat = mysqli_fetch_assoc($q_kategori)):
                        ?>
                            <option value="<?= $kat['id_kategori']; ?>" <?= ($selected_kat == $kat['id_kategori']) ? 'selected' : ''; ?>>
                                <?= e($kat['nama_kategori']); ?> — [<?= strtoupper(e($kat['sifat'])); ?>]
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="judul">Judul Singkat</label>
                    <input type="text" id="judul" name="judul" maxlength="150" value="<?= e($_POST['judul'] ?? $keluhan['judul']); ?>" required>
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label for="isi_keluhan">Detail Keluhan</label>
                        <span id="charCount" style="font-family: var(--font-mono); font-size: 0.74rem; color: var(--muted);">0 / 1000 karakter</span>
                    </div>
                    <textarea id="isi_keluhan" name="isi_keluhan" rows="6" maxlength="1000" required><?= e($_POST['isi_keluhan'] ?? $keluhan['isi_keluhan']); ?></textarea>
                </div>

                <div class="form-group">
                    <?php $checked_anonim = ($_SERVER['REQUEST_METHOD'] === 'POST') ? isset($_POST['is_anonim']) : ($keluhan['is_anonim'] == 1); ?>
                    <label class="checkbox-row" for="is_anonim" style="text-transform: none; font-family: var(--font-sans);">
                        <input type="checkbox" id="is_anonim" name="is_anonim" value="1" <?= $checked_anonim ? 'checked' : ''; ?>>
                        <span><strong>Kirim sebagai Mahasiswa Anonim</strong></span>
                    </label>
                </div>

                <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-top: 24px;">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="riwayat.php" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </div>
    </main>

    <script src="../assets/js/script.js"></script>
</body>
</html>