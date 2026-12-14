<?php
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
wajib_admin();

$sukses = '';
$error  = '';

// Proses Hapus Kategori
if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    if ($id_hapus > 0) {
        try {
            $del = mysqli_prepare($conn, "DELETE FROM kategori WHERE id_kategori = ?");
            mysqli_stmt_bind_param($del, "i", $id_hapus);
            mysqli_stmt_execute($del);
            mysqli_stmt_close($del);
            $sukses = 'Kategori berhasil dihapus.';
        } catch (mysqli_sql_exception $e) {
            $error = 'Kategori tidak dapat dihapus karena masih memiliki data keluh kesah yang terhubung.';
        }
    }
}

// Proses Tambah / Edit Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kategori   = (int) ($_POST['id_kategori'] ?? 0);
    $nama_kategori = trim($_POST['nama_kategori'] ?? '');
    $sifat         = ($_POST['sifat'] ?? 'publik') === 'privat' ? 'privat' : 'publik';
    $keterangan    = trim($_POST['keterangan'] ?? '');

    if ($nama_kategori === '') {
        $error = 'Nama kategori wajib diisi.';
    } elseif ($id_kategori > 0) {
        $upd = mysqli_prepare($conn, "UPDATE kategori SET nama_kategori = ?, sifat = ?, keterangan = ? WHERE id_kategori = ?");
        mysqli_stmt_bind_param($upd, "sssi", $nama_kategori, $sifat, $keterangan, $id_kategori);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);
        $sukses = 'Perubahan kategori berhasil disimpan.';
    } else {
        $ins = mysqli_prepare($conn, "INSERT INTO kategori (nama_kategori, sifat, keterangan) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($ins, "sss", $nama_kategori, $sifat, $keterangan);
        mysqli_stmt_execute($ins);
        mysqli_stmt_close($ins);
        $sukses = 'Kategori baru berhasil ditambahkan.';
    }
}

// Ambil data jika sedang mode Edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM kategori WHERE id_kategori = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id_edit);
    mysqli_stmt_execute($stmt);
    $edit_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$q_list = mysqli_query($conn, "
    SELECT kat.*, COUNT(k.id_keluhan) AS jumlah_keluhan
    FROM kategori kat
    LEFT JOIN keluh_kesah k ON kat.id_kategori = k.id_kategori
    GROUP BY kat.id_kategori
    ORDER BY kat.id_kategori ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori — SuaraKampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="nav-brand">SuaraKampus <span>ADMIN</span></a>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="keluhan.php">Moderasi Keluhan</a>
            <a href="kategori.php" class="active">Kategori</a>
            <a href="users.php">Pengguna</a>
            <a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar dari panel Admin?')">Keluar</a>
        </div>
    </nav>

    <main class="container">
        <header class="page-hero">
            <div>
                <span class="kicker">MASTER DATA</span>
                <h1>Kelompok <em>keluh kesah.</em></h1>
                <p>Atur daftar kategori beserta sifat visibilitasnya (<strong>Publik</strong> tayang di papan aspirasi, <strong>Privat</strong> hanya antara pelapor dan Admin).</p>
            </div>
        </header>

        <?php if ($sukses !== ''): ?>
            <div class="alert alert-success"><?= e($sukses); ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error); ?></div>
        <?php endif; ?>

        <!-- Form Tambah / Edit -->
        <div class="card">
            <h3 style="font-family: var(--font-display); margin-bottom: 16px;">
                <?= $edit_data ? 'Edit Kategori: ' . e($edit_data['nama_kategori']) : '+ Tambah Kategori Baru'; ?>
            </h3>

            <form method="POST" action="kategori.php">
                <input type="hidden" name="id_kategori" value="<?= $edit_data['id_kategori'] ?? 0; ?>">

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="nama_kategori">Nama Kategori</label>
                        <input type="text" id="nama_kategori" name="nama_kategori" placeholder="Contoh: Akademik & KRS" value="<?= e($edit_data['nama_kategori'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="sifat">Sifat Visibilitas</label>
                        <select id="sifat" name="sifat">
                            <?php $sel_sifat = $edit_data['sifat'] ?? 'publik'; ?>
                            <option value="publik" <?= $sel_sifat === 'publik' ? 'selected' : ''; ?>>PUBLIK (Tayang di Papan Aspirasi)</option>
                            <option value="privat" <?= $sel_sifat === 'privat' ? 'selected' : ''; ?>>PRIVAT (Tertutup Hanya Admin &amp; Pelapor)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 16px;">
                    <label for="keterangan">Keterangan Singkat</label>
                    <input type="text" id="keterangan" name="keterangan" placeholder="Deskripsi ruang lingkup kategori ini..." value="<?= e($edit_data['keterangan'] ?? ''); ?>">
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary"><?= $edit_data ? 'Simpan Perubahan' : 'Tambah Kategori'; ?></button>
                    <?php if ($edit_data): ?>
                        <a href="kategori.php" class="btn btn-outline">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Tabel Daftar Kategori -->
        <div class="card">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Kategori</th>
                            <th>Sifat</th>
                            <th>Keterangan</th>
                            <th>Total Aduan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($q_list)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><strong><?= e($row['nama_kategori']); ?></strong></td>
                                <td>
                                    <span class="badge <?= $row['sifat'] === 'privat' ? 'badge-privat' : 'badge-publik'; ?>">
                                        <?= strtoupper(e($row['sifat'])); ?>
                                    </span>
                                </td>
                                <td><?= e($row['keterangan'] ?: '-'); ?></td>
                                <td><?= $row['jumlah_keluhan']; ?> data</td>
                                <td style="white-space: nowrap;">
                                    <a href="kategori.php?edit=<?= $row['id_kategori']; ?>" class="btn btn-outline btn-sm">Edit</a>
                                    <a href="kategori.php?hapus=<?= $row['id_kategori']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus kategori ini?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>