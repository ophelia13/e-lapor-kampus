<?php
require_once '../config/koneksi.php';

if (isset($_SESSION['id_user']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../user/dashboard.php");
    }
    exit;
}

$error = '';
$sukses = '';

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'registrasi_berhasil') {
        $sukses = 'Akun berhasil dibuat. Silakan masuk menggunakan email kampus Anda.';
    } elseif ($_GET['pesan'] === 'logout') {
        $sukses = 'Anda telah keluar dari sesi.';
    } elseif ($_GET['pesan'] === 'belum_login') {
        $error = 'Silakan masuk terlebih dahulu untuk membuka halaman tersebut.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id_user, nama_lengkap, nim_nip, email, password, role FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['id_user']      = $user['id_user'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['nim_nip']      = $user['nim_nip'];
            $_SESSION['role']         = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                header("Location: ../user/dashboard.php");
            }
            exit;
        } else {
            $error = 'Email atau kata sandi tidak cocok.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SuaraKampus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-split">
        <!-- Sisi Kiri: Editorial Typography -->
        <section class="auth-showcase">
            <div class="brand-tag">● SUARAKAMPUS / PORTAL ASPIRASI</div>

            <div class="showcase-copy">
                <h1>Ruang <em>jujur</em> untuk keluh kesah warga kampus.</h1>
                <p>Sampaikan keresahan seputar lingkungan kampus, dinamika kelas, organisasi, hingga curhat pribadi secara tertib, terkurasi, dan ditanggapi langsung oleh pihak kampus.</p>
            </div>

            <div class="showcase-quote">
                <span>PUBLIK &amp; PRIVAT MODE</span>
                <span>OPSI ANONIM TERSEDIA</span>
            </div>
        </section>

        <!-- Sisi Kanan: Form Masuk -->
        <section class="auth-panel">
            <div class="auth-box">
                <div class="auth-box-header">
                    <span class="eyebrow">01 / AUTENTIKASI</span>
                    <h2>Selamat datang kembali.</h2>
                    <p>Masuk ke akun mahasiswa atau administrator Anda.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?= e($error); ?></div>
                <?php endif; ?>

                <?php if ($sukses !== ''): ?>
                    <div class="alert alert-success"><?= e($sukses); ?></div>
                <?php endif; ?>

                <form method="POST" action="" id="formLogin" novalidate>
                    <div class="form-group">
                        <label for="email">Email Kampus</label>
                        <input type="email" id="email" name="email" placeholder="budi@mahasiswa.ac.id" value="<?= e($_POST['email'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Kata Sandi</label>
                        <input type="password" id="password" name="password" placeholder="••••••••" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Masuk ke Portal &rarr;</button>
                </form>

                <div class="auth-footer">
                    Belum punya akun mahasiswa? <a href="register.php">Buat akun baru</a>
                </div>
            </div>
        </section>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>