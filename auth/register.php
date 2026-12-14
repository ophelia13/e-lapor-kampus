<?php
require_once '../config/koneksi.php';

if (isset($_SESSION['id_user'])) {
    header("Location: ../index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $nim_nip      = trim($_POST['nim_nip'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $password     = $_POST['password'] ?? '';
    $konfirmasi   = $_POST['konfirmasi_password'] ?? '';

    if ($nama_lengkap === '' || $nim_nip === '' || $email === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal harus 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $cek = mysqli_prepare($conn, "SELECT id_user FROM users WHERE nim_nip = ? OR email = ? LIMIT 1");
        mysqli_stmt_bind_param($cek, "ss", $nim_nip, $email);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = 'NIM atau Email sudah terdaftar. Silakan gunakan akun lain atau login.';
            mysqli_stmt_close($cek);
        } else {
            mysqli_stmt_close($cek);
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user';

            $insert = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, nim_nip, email, password, role) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($insert, "sssss", $nama_lengkap, $nim_nip, $email, $hash, $role);

            if (mysqli_stmt_execute($insert)) {
                mysqli_stmt_close($insert);
                header("Location: login.php?pesan=registrasi_berhasil");
                exit;
            } else {
                $error = 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi.';
                mysqli_stmt_close($insert);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — SuaraKampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-split">
        <!-- Sisi Kiri: Editorial Typography -->
        <section class="auth-showcase">
            <div class="brand-tag">● SUARAKAMPUS / KEANGGOTAAN</div>

            <div class="showcase-copy">
                <h1>Satu akun untuk <em>bersuara</em> lebih bermakna.</h1>
                <p>Daftarkan NIM Anda untuk membaca papan aspirasi warga kampus, mengirim keluhan secara terbuka maupun anonim, serta memantau balasan resmi.</p>
            </div>

            <div class="showcase-quote">
                <span>TERVERIFIKASI NIM</span>
                <span>BEBAS KATA KASAR &amp; HOAKS</span>
            </div>
        </section>

        <!-- Sisi Kanan: Form Daftar -->
        <section class="auth-panel">
            <div class="auth-box">
                <div class="auth-box-header">
                    <span class="eyebrow">02 / REGISTRASI</span>
                    <h2>Buat akun baru.</h2>
                    <p>Lengkapi identitas mahasiswa Anda di bawah ini.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?= e($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="" id="formRegister" novalidate>
                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Nama sesuai KTM" value="<?= e($_POST['nama_lengkap'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="nim_nip">Nomor Induk Mahasiswa (NIM)</label>
                        <input type="text" id="nim_nip" name="nim_nip" placeholder="Contoh: 230101005" value="<?= e($_POST['nim_nip'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="nama@mahasiswa.ac.id" value="<?= e($_POST['email'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Kata Sandi (Min. 6 Karakter)</label>
                        <input type="password" id="password" name="password" placeholder="Buat kata sandi" required>
                    </div>

                    <div class="form-group">
                        <label for="konfirmasi_password">Ulangi Kata Sandi</label>
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ketik ulang kata sandi" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Daftarkan Akun &rarr;</button>
                </form>

                <div class="auth-footer">
                    Sudah terdaftar sebelumnya? <a href="login.php">Masuk di sini</a>
                </div>
            </div>
        </section>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>