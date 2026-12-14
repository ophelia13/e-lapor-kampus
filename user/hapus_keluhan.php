<?php
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
wajib_user();

$id_user    = $_SESSION['id_user'];
$id_keluhan = (int) ($_GET['id'] ?? 0);

if ($id_keluhan <= 0) {
    header("Location: riwayat.php");
    exit;
}

// Cek kepemilikan dan status sebelum menghapus
$cek = mysqli_prepare($conn, "SELECT status FROM keluh_kesah WHERE id_keluhan = ? AND id_user = ? LIMIT 1");
mysqli_stmt_bind_param($cek, "ii", $id_keluhan, $id_user);
mysqli_stmt_execute($cek);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
mysqli_stmt_close($cek);

if (!$data) {
    header("Location: riwayat.php");
    exit;
}

if ($data['status'] !== 'Menunggu') {
    header("Location: riwayat.php?pesan=terkunci");
    exit;
}

$del = mysqli_prepare($conn, "DELETE FROM keluh_kesah WHERE id_keluhan = ? AND id_user = ? AND status = 'Menunggu'");
mysqli_stmt_bind_param($del, "ii", $id_keluhan, $id_user);
mysqli_stmt_execute($del);
mysqli_stmt_close($del);

header("Location: riwayat.php?pesan=hapus_sukses");
exit;
?>