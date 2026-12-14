<?php
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
wajib_admin();

$sukses = '';
$error  = '';

// Proses Hapus Akun Pengguna
if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    if ($id_hapus === (int) $_SESSION['id_user']) {
        $error = 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.';
    } elseif ($id_hapus > 0) {
        $del = mysqli_prepare($conn, "DELETE FROM users WHERE id_user = ?");
        mysqli_stmt_bind_param($del, "i", $id_hapus);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);
        $sukses = 'Akun pengguna berhasil dihapus.';
    }
}

// Proses Tambah / Edit Akun Pengguna
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user      = (int) ($_POST['id_user'] ?? 0);
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $nim_nip      = trim($_POST['nim_nip'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $role         = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
    $password     = $_POST['password'] ?? '';

    if ($nama_lengkap === '' || $nim_nip === '' || $email === '') {
        $error = 'Nama lengkap, NIM/NIP, dan Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif ($id_user === 0 && strlen($password) < 6) {
        $error = 'Untuk pengguna baru, kata sandi wajib diisi minimal 6 karakter.';
    } elseif ($id_user > 0 && $password !== '' && strlen($password) < 6) {
        $error = 'Kata sandi baru minimal 6 karakter.';
    } else {
        try {
            if ($id_user > 0) {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $upd = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, nim_nip = ?, email = ?, role = ?, password = ? WHERE id_user = ?");
                    mysqli_stmt_bind_param($upd, "sssssi", $nama_lengkap, $nim_nip, $email, $role, $hash, $id_user);
                } else {
                    $upd = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, nim_nip = ?, email = ?, role = ? WHERE id_user = ?");
                    mysqli_stmt_bind_param($upd, "ssssi", $nama_lengkap, $nim_nip, $email, $role, $id_user);
                }
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);
                $sukses = 'Data akun pengguna berhasil diperbarui.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, nim_nip, email, password, role) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($ins, "sssss", $nama_lengkap, $nim_nip, $email, $hash, $role);
                mysqli_stmt_execute($ins);
                mysqli_stmt_close($ins);
                $sukses = 'Akun pengguna baru berhasil ditambahkan.';
            }
        } catch (mysqli_sql_exception $e) {
            $error = 'NIM/NIP atau Email sudah digunakan oleh akun lain.';
        }
    }
}

// Ambil data jika sedang mode Edit
$edit_user = null;
if (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT id_user, nama_lengkap, nim_nip, email, role FROM users WHERE id_user = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id_edit);
    mysqli_stmt_execute($stmt);
    $edit_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$q_users = mysqli_query($conn, "SELECT id_user, nama_lengkap, nim_nip, email, role, created_at FROM users ORDER BY role ASC, created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna — SuaraKampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="nav-brand">SuaraKampus <span>ADMIN</span></a>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="keluhan.php">Moderasi Keluhan</a>
            <a href="kategori.php">Kategori</a>
            <a href="users.php" class="active">Pengguna</a>
            <a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar dari panel Admin?')">Keluar</a>
        </div>
    </nav>

    <main class="container">
        <header class="page-hero">
            <div>
                <span class="kicker">MANAJEMEN AKSES</span>
                <h1>Data akun <em>pengguna.</em></h1>
                <p>Kelola akun mahasiswa dan administrator, atur hak akses (role), atau tambahkan akun baru secara manual.</p>
            </div>
        </header>

        <?php if ($sukses !== ''): ?>
            <div class="alert alert-success"><?= e($sukses); ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error); ?></div>
        <?php endif; ?>

        <!-- Form Tambah / Edit Pengguna -->
        <div class="card">
            <h3 style="font-family: var(--font-display); margin-bottom: 16px;">
                <?= $edit_user ? 'Edit Akun: ' . e($edit_user['nama_lengkap']) : '+ Tambah Akun Baru'; ?>
            </h3>

            <form method="POST" action="users.php">
                <input type="hidden" name="id_user" value="<?= $edit_user['id_user'] ?? 0; ?>">

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= e($edit_user['nama_lengkap'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="nim_nip">NIM / NIP</label>
                        <input type="text" id="nim_nip" name="nim_nip" value="<?= e($edit_user['nim_nip'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= e($edit_user['email'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="role">Hak Akses (Role)</label>
                        <select id="role" name="role">
                            <?php $sel_role = $edit_user['role'] ?? 'user'; ?>
                            <option value="user" <?= $sel_role === 'user' ? 'selected' : ''; ?>>USER (Mahasiswa)</option>
                            <option value="admin" <?= $sel_role === 'admin' ? 'selected' : ''; ?>>ADMIN (Pengelola)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 16px;">
                    <label for="password">
                        Kata Sandi <?= $edit_user ? '(Kosongkan jika tidak ingin mengganti password)' : '(Minimal 6 karakter)'; ?>
                    </label>
                    <input type="password" id="password" name="password" placeholder="<?= $edit_user ? 'Biarkan kosong jika tetap' : 'Masukkan kata sandi'; ?>">
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary"><?= $edit_user ? 'Simpan Perubahan' : 'Buat Akun'; ?></button>
                    <?php if ($edit_user): ?>
                        <a href="users.php" class="btn btn-outline">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Tabel Daftar Pengguna -->
        <div class="card">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Lengkap</th>
                            <th>NIM / NIP</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Terdaftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($u = mysqli_fetch_assoc($q_users)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><strong><?= e($u['nama_lengkap']); ?></strong></td>
                                <td><?= e($u['nim_nip']); ?></td>
                                <td><?= e($u['email']); ?></td>
                                <td>
                                    <span class="badge <?= $u['role'] === 'admin' ? 'badge-privat' : 'badge-publik'; ?>">
                                        <?= strtoupper(e($u['role'])); ?>
                                    </span>
                                </td>
                                <td><?= date('d M Y', strtotime($u['created_at'])); ?></td>
                                <td style="white-space: nowrap;">
                                    <a href="users.php?edit=<?= $u['id_user']; ?>" class="btn btn-outline btn-sm">Edit</a>
                                    <?php if ((int) $u['id_user'] !== (int) $_SESSION['id_user']): ?>
                                        <a href="users.php?hapus=<?= $u['id_user']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus akun ini beserta seluruh riwayat keluhannya?')">Hapus</a>
                                    <?php endif; ?>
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